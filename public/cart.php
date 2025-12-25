<?php
require_once '../config/database.php';

// Traiter les actions du panier
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_cart'])) {
        // Mettre à jour les quantités
        foreach ($_POST['quantity'] as $cart_id => $quantity) {
            $quantity = max(1, intval($quantity));
            $stmt = $pdo->prepare("UPDATE cart SET quantity = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$quantity, $cart_id]);
        }
        $message = 'Panier mis à jour';
        $message_type = 'success';
    }
    
    if (isset($_POST['remove_item'])) {
        // Supprimer un article
        $cart_id = intval($_POST['cart_id']);
        $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ?");
        $stmt->execute([$cart_id]);
        $message = 'Article supprimé du panier';
        $message_type = 'success';
    }
    
    if (isset($_POST['clear_cart'])) {
        // Vider le panier
        if (isset($_SESSION['user_id'])) {
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
        } else {
            $stmt = $pdo->prepare("DELETE FROM cart WHERE session_id = ?");
            $stmt->execute([$_SESSION['session_id']]);
        }
        $message = 'Panier vidé';
        $message_type = 'success';
    }
}

// Récupérer les articles du panier
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("
        SELECT c.id as cart_id, c.quantity, p.*, 
               (p.price * c.quantity) as subtotal
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
} else {
    $stmt = $pdo->prepare("
        SELECT c.id as cart_id, c.quantity, p.*, 
               (p.price * c.quantity) as subtotal
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.session_id = ?
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$_SESSION['session_id']]);
}

$cart_items = $stmt->fetchAll();

// Calculer les totaux
$subtotal = 0;
$total_items = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['subtotal'];
    $total_items += $item['quantity'];
}

$shipping = $subtotal >= 50 ? 0 : 5.99;
$total = $subtotal + $shipping;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panier - E-Commerce</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main>
        <div class="container">
            <div class="page-header">
                <h1>🛒 Mon Panier</h1>
                <p><?php echo $total_items; ?> article<?php echo $total_items > 1 ? 's' : ''; ?> dans votre panier</p>
            </div>
            
            <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>
            
            <?php if (count($cart_items) > 0): ?>
            <div class="cart-layout">
                <div class="cart-items">
                    <form method="POST" id="cart-form">
                        <table class="cart-table">
                            <thead>
                                <tr>
                                    <th>Produit</th>
                                    <th>Prix unitaire</th>
                                    <th>Quantité</th>
                                    <th>Sous-total</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart_items as $item): ?>
                                <tr>
                                    <td class="cart-product">
                                        <div class="product-mini">
                                            <img src="assets/img/<?php echo htmlspecialchars($item['image'] ?? 'placeholder.jpg'); ?>"
                                                 alt="<?php echo htmlspecialchars($item['name']); ?>">
                                            <div class="product-mini-info">
                                                <h4><a href="product.php?id=<?php echo $item['id']; ?>">
                                                    <?php echo htmlspecialchars($item['name']); ?>
                                                </a></h4>
                                                <p class="stock-status">
                                                    <?php if ($item['stock'] >= $item['quantity']): ?>
                                                        ✅ En stock
                                                    <?php else: ?>
                                                        ⚠️ Stock limité (<?php echo $item['stock']; ?> disponible<?php echo $item['stock'] > 1 ? 's' : ''; ?>)
                                                    <?php endif; ?>
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="cart-price">
                                        <?php echo number_format($item['price'], 2, ',', ' '); ?> €
                                    </td>
                                    <td class="cart-quantity">
                                        <input type="number" 
                                               name="quantity[<?php echo $item['cart_id']; ?>]" 
                                               value="<?php echo $item['quantity']; ?>" 
                                               min="1" 
                                               max="<?php echo $item['stock']; ?>"
                                               class="quantity-input">
                                    </td>
                                    <td class="cart-subtotal">
                                        <strong><?php echo number_format($item['subtotal'], 2, ',', ' '); ?> €</strong>
                                    </td>
                                    <td class="cart-actions">
                                        <button type="submit" 
                                                name="remove_item" 
                                                value="1"
                                                onclick="document.getElementById('cart_id_input').value = '<?php echo $item['cart_id']; ?>'"
                                                class="btn-remove" 
                                                title="Supprimer">
                                            🗑️
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <input type="hidden" name="cart_id" id="cart_id_input" value="">
                        
                        <div class="cart-actions-buttons">
                            <button type="submit" name="update_cart" class="btn btn-secondary">
                                Mettre à jour le panier
                            </button>
                            <button type="submit" name="clear_cart" class="btn btn-danger" 
                                    onclick="return confirm('Êtes-vous sûr de vouloir vider votre panier ?')">
                                Vider le panier
                            </button>
                        </div>
                    </form>
                </div>
                
                <div class="cart-summary">
                    <h2>Récapitulatif</h2>
                    
                    <div class="summary-line">
                        <span>Sous-total (<?php echo $total_items; ?> article<?php echo $total_items > 1 ? 's' : ''; ?>)</span>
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
                    
                    <?php if ($subtotal < 50 && $shipping > 0): ?>
                    <div class="shipping-notice">
                        <small>Livraison gratuite à partir de 50€<br>
                        Plus que <?php echo number_format(50 - $subtotal, 2, ',', ' '); ?> € pour en bénéficier !</small>
                    </div>
                    <?php endif; ?>
                    
                    <div class="summary-line total">
                        <span><strong>Total</strong></span>
                        <span><strong><?php echo number_format($total, 2, ',', ' '); ?> €</strong></span>
                    </div>
                    
                    <div class="summary-actions">
                        <?php if (is_logged_in()): ?>
                            <a href="checkout.php" class="btn btn-primary btn-block btn-large">
                                Passer la commande
                            </a>
                        <?php else: ?>
                            <a href="login.php?redirect=checkout.php" class="btn btn-primary btn-block btn-large">
                                Se connecter pour commander
                            </a>
                            <p class="text-center"><small>ou</small></p>
                            <a href="register.php" class="btn btn-secondary btn-block">
                                Créer un compte
                            </a>
                        <?php endif; ?>
                        
                        <a href="index.php" class="btn btn-outline btn-block">
                            Continuer mes achats
                        </a>
                    </div>
                    
                    <div class="trust-badges">
                        <div class="badge">✓ Paiement sécurisé</div>
                        <div class="badge">✓ Livraison rapide</div>
                        <div class="badge">✓ Retours gratuits</div>
                    </div>
                </div>
            </div>
            
            <?php else: ?>
            <div class="empty-cart">
                <div class="empty-cart-icon">🛒</div>
                <h2>Votre panier est vide</h2>
                <p>Découvrez nos produits et commencez vos achats</p>
                <a href="index.php" class="btn btn-primary btn-large">
                    Voir nos produits
                </a>
            </div>
            <?php endif; ?>
        </div>
    </main>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>