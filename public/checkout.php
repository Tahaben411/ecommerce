<?php
require_once '../config/database.php';

// Vérifier si l'utilisateur est connecté
if (!is_logged_in()) {
    header('Location: login.php?redirect=checkout.php');
    exit;
}

// Récupérer les articles du panier
$stmt = $pdo->prepare("
    SELECT c.id as cart_id, c.quantity, p.*, 
           (p.price * c.quantity) as subtotal
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll();

// Vérifier si le panier est vide
if (count($cart_items) == 0) {
    header('Location: cart.php');
    exit;
}

// Calculer les totaux
$subtotal = 0;
$total_items = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['subtotal'];
    $total_items += $item['quantity'];
}

$shipping = $subtotal >= 50 ? 0 : 5.99;
$total = $subtotal + $shipping;

// Récupérer les adresses de l'utilisateur
$addr_stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
$addr_stmt->execute([$_SESSION['user_id']]);
$addresses = $addr_stmt->fetchAll();

$message = '';
$message_type = '';

// Traiter la commande
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['place_order'])) {
    $address_id = intval($_POST['address_id'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? '';
    
    // Validation
    if (!$address_id) {
        $message = 'Veuillez sélectionner une adresse de livraison';
        $message_type = 'error';
    } elseif (!$payment_method) {
        $message = 'Veuillez sélectionner un mode de paiement';
        $message_type = 'error';
    } else {
        // Vérifier le stock
        $stock_error = false;
        foreach ($cart_items as $item) {
            if ($item['stock'] < $item['quantity']) {
                $stock_error = true;
                $message = "Stock insuffisant pour {$item['name']}";
                $message_type = 'error';
                break;
            }
        }
        
        if (!$stock_error) {
            try {
                $pdo->beginTransaction();
                
                // Créer la commande
                $order_stmt = $pdo->prepare("INSERT INTO orders (user_id, address_id, total_amount, status, payment_method) VALUES (?, ?, ?, 'pending', ?)");
                $order_stmt->execute([$_SESSION['user_id'], $address_id, $total, $payment_method]);
                $order_id = $pdo->lastInsertId();
                
                // Ajouter les articles de la commande
                $item_stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                
                foreach ($cart_items as $item) {
                    $item_stmt->execute([$order_id, $item['id'], $item['quantity'], $item['price']]);
                    
                    // Mettre à jour le stock
                    $stock_stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                    $stock_stmt->execute([$item['quantity'], $item['id']]);
                }
                
                // Vider le panier
                $clear_stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
                $clear_stmt->execute([$_SESSION['user_id']]);
                
                $pdo->commit();
                
                // Rediriger vers la page de confirmation
                header("Location: order-confirmation.php?order_id=$order_id");
                exit;
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $message = 'Une erreur est survenue lors du traitement de votre commande';
                $message_type = 'error';
            }
        }
    }
}

// Ajouter une nouvelle adresse
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_address'])) {
    $address_line1 = trim($_POST['address_line1'] ?? '');
    $address_line2 = trim($_POST['address_line2'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $country = trim($_POST['country'] ?? 'France');
    $is_default = isset($_POST['is_default']) ? 1 : 0;
    
    if (empty($address_line1) || empty($city) || empty($postal_code)) {
        $message = 'Veuillez remplir tous les champs obligatoires de l\'adresse';
        $message_type = 'error';
    } else {
        // Si c'est l'adresse par défaut, retirer le flag des autres
        if ($is_default) {
            $pdo->prepare("UPDATE addresses SET is_default = 0 WHERE user_id = ?")->execute([$_SESSION['user_id']]);
        }
        
        $stmt = $pdo->prepare("INSERT INTO addresses (user_id, address_line1, address_line2, city, postal_code, country, is_default) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$_SESSION['user_id'], $address_line1, $address_line2, $city, $postal_code, $country, $is_default])) {
            $message = 'Adresse ajoutée avec succès';
            $message_type = 'success';
            
            // Recharger les adresses
            $addr_stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
            $addr_stmt->execute([$_SESSION['user_id']]);
            $addresses = $addr_stmt->fetchAll();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement - E-Commerce</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main>
        <div class="container">
            <div class="page-header">
                <h1>💳 Finaliser ma commande</h1>
            </div>
            
            <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>
            
            <div class="checkout-layout">
                <div class="checkout-main">
                    <form method="POST" id="checkout-form">
                        <!-- Section Adresse de livraison -->
                        <div class="checkout-section">
                            <h2>📍 Adresse de livraison</h2>
                            
                            <?php if (count($addresses) > 0): ?>
                            <div class="addresses-list">
                                <?php foreach ($addresses as $addr): ?>
                                <label class="address-card">
                                    <input type="radio" name="address_id" value="<?php echo $addr['id']; ?>" 
                                           <?php echo $addr['is_default'] ? 'checked' : ''; ?> required>
                                    <div class="address-content">
                                        <div class="address-header">
                                            <?php if ($addr['is_default']): ?>
                                            <span class="default-badge">Par défaut</span>
                                            <?php endif; ?>
                                        </div>
                                        <p><strong><?php echo htmlspecialchars($addr['address_line1']); ?></strong></p>
                                        <?php if ($addr['address_line2']): ?>
                                        <p><?php echo htmlspecialchars($addr['address_line2']); ?></p>
                                        <?php endif; ?>
                                        <p><?php echo htmlspecialchars($addr['postal_code'] . ' ' . $addr['city']); ?></p>
                                        <p><?php echo htmlspecialchars($addr['country']); ?></p>
                                    </div>
                                </label>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                            
                            <button type="button" class="btn btn-secondary" onclick="toggleAddressForm()">
                                + Ajouter une nouvelle adresse
                            </button>
                            
                            <div id="address-form" class="address-form" style="display: none;">
                                <h3>Nouvelle adresse</h3>
                                <div class="form-group">
                                    <label for="address_line1">Adresse *</label>
                                    <input type="text" id="address_line1" name="address_line1" 
                                           placeholder="Numéro et nom de rue">
                                </div>
                                
                                <div class="form-group">
                                    <label for="address_line2">Complément d'adresse</label>
                                    <input type="text" id="address_line2" name="address_line2" 
                                           placeholder="Bâtiment, appartement, etc.">
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="postal_code">Code postal *</label>
                                        <input type="text" id="postal_code" name="postal_code">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="city">Ville *</label>
                                        <input type="text" id="city" name="city">
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="country">Pays</label>
                                    <input type="text" id="country" name="country" value="France">
                                </div>
                                
                                <div class="form-group">
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="is_default">
                                        Définir comme adresse par défaut
                                    </label>
                                </div>
                                
                                <button type="submit" name="add_address" class="btn btn-primary">
                                    Enregistrer l'adresse
                                </button>
                            </div>
                        </div>
                        
                        <!-- Section Mode de paiement -->
                        <div class="checkout-section">
                            <h2>💳 Mode de paiement</h2>
                            
                            <div class="payment-methods">
                                <label class="payment-card">
                                    <input type="radio" name="payment_method" value="carte_bancaire" required>
                                    <div class="payment-content">
                                        <span class="payment-icon">💳</span>
                                        <div>
                                            <strong>Carte bancaire</strong>
                                            <p>Visa, Mastercard, Amex</p>
                                        </div>
                                    </div>
                                </label>
                                
                                <label class="payment-card">
                                    <input type="radio" name="payment_method" value="paypal">
                                    <div class="payment-content">
                                        <span class="payment-icon">🅿️</span>
                                        <div>
                                            <strong>PayPal</strong>
                                            <p>Paiement sécurisé via PayPal</p>
                                        </div>
                                    </div>
                                </label>
                                
                                <label class="payment-card">
                                    <input type="radio" name="payment_method" value="virement">
                                    <div class="payment-content">
                                        <span class="payment-icon">🏦</span>
                                        <div>
                                            <strong>Virement bancaire</strong>
                                            <p>Paiement par virement</p>
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>
                        
                        <div class="checkout-submit">
                            <button type="submit" name="place_order" class="btn btn-primary btn-large btn-block">
                                Valider et payer <?php echo number_format($total, 2, ',', ' '); ?> €
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Résumé de la commande -->
                <div class="checkout-summary">
                    <h2>Récapitulatif</h2>
                    
                    <div class="order-items">
                        <?php foreach ($cart_items as $item): ?>
                        <div class="order-item">
                            <img src="assets/img/<?php echo htmlspecialchars($item['image'] ?? 'placeholder.jpg'); ?>"
                                 alt="<?php echo htmlspecialchars($item['name']); ?>">
                            <div class="item-info">
                                <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                <p>Qté: <?php echo $item['quantity']; ?></p>
                            </div>
                            <span class="item-price"><?php echo number_format($item['subtotal'], 2, ',', ' '); ?> €</span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="summary-totals">
                        <div class="summary-line">
                            <span>Sous-total</span>
                            <span><?php echo number_format($subtotal, 2, ',', ' '); ?> €</span>
                        </div>
                        
                        <div class="summary-line">
                            <span>Livraison</span>
                            <span>
                                <?php if ($shipping == 0): ?>
                                    <span class="free-shipping">GRATUIT ✓</span>
                                <?php else: ?>
                                    <?php echo number_format($shipping, 2, ',', ' '); ?> €
                                <?php endif; ?>
                            </span>
                        </div>
                        
                        <div class="summary-line total">
                            <span><strong>Total</strong></span>
                            <span><strong><?php echo number_format($total, 2, ',', ' '); ?> €</strong></span>
                        </div>
                    </div>
                    
                    <div class="trust-badges">
                        <div class="badge">🔒 Paiement sécurisé SSL</div>
                        <div class="badge">✓ Satisfaction garantie</div>
                        <div class="badge">📦 Livraison suivie</div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <?php include '../includes/footer.php'; ?>
    
    <script>
        function toggleAddressForm() {
            const form = document.getElementById('address-form');
            form.style.display = form.style.display === 'none' ? 'block' : 'none';
        }
    </script>
</body>
</html>