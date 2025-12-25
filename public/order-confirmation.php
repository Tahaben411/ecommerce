<?php
require_once '../config/database.php';

// Vérifier si l'utilisateur est connecté
if (!is_logged_in()) {
    header('Location: login.php');
    exit;
}

$order_id = $_GET['order_id'] ?? 0;

if (!$order_id) {
    header('Location: index.php');
    exit;
}

// Récupérer les détails de la commande
$stmt = $pdo->prepare("
    SELECT o.*, a.address_line1, a.address_line2, a.city, a.postal_code, a.country
    FROM orders o
    LEFT JOIN addresses a ON o.address_id = a.id
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: index.php');
    exit;
}

// Récupérer les articles de la commande
$items_stmt = $pdo->prepare("
    SELECT oi.*, p.name, p.image
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$items_stmt->execute([$order_id]);
$order_items = $items_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation de commande - E-Commerce</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main>
        <div class="container">
            <div class="confirmation-container">
                <div class="confirmation-icon">✅</div>
                <h1>Commande confirmée !</h1>
                <p class="confirmation-message">
                    Merci pour votre commande. Nous avons bien reçu votre demande.
                </p>
                
                <div class="order-number">
                    <strong>Numéro de commande :</strong> #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?>
                </div>
                
                <div class="order-details-box">
                    <div class="order-section">
                        <h2>Détails de la commande</h2>
                        <div class="order-info">
                            <div class="info-row">
                                <span>Date :</span>
                                <span><?php echo date('d/m/Y à H:i', strtotime($order['created_at'])); ?></span>
                            </div>
                            <div class="info-row">
                                <span>Statut :</span>
                                <span class="status-badge status-<?php echo $order['status']; ?>">
                                    <?php 
                                    $status_labels = [
                                        'pending' => 'En attente',
                                        'processing' => 'En cours de traitement',
                                        'shipped' => 'Expédiée',
                                        'delivered' => 'Livrée',
                                        'cancelled' => 'Annulée'
                                    ];
                                    echo $status_labels[$order['status']] ?? $order['status'];
                                    ?>
                                </span>
                            </div>
                            <div class="info-row">
                                <span>Mode de paiement :</span>
                                <span><?php echo htmlspecialchars($order['payment_method']); ?></span>
                            </div>
                            <div class="info-row total">
                                <span><strong>Total :</strong></span>
                                <span><strong><?php echo number_format($order['total_amount'], 2, ',', ' '); ?> €</strong></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="order-section">
                        <h2>Adresse de livraison</h2>
                        <div class="address-box">
                            <p><?php echo htmlspecialchars($order['address_line1']); ?></p>
                            <?php if ($order['address_line2']): ?>
                            <p><?php echo htmlspecialchars($order['address_line2']); ?></p>
                            <?php endif; ?>
                            <p><?php echo htmlspecialchars($order['postal_code'] . ' ' . $order['city']); ?></p>
                            <p><?php echo htmlspecialchars($order['country']); ?></p>
                        </div>
                    </div>
                    
                    <div class="order-section">
                        <h2>Articles commandés</h2>
                        <div class="order-items-list">
                            <?php foreach ($order_items as $item): ?>
                            <div class="order-item-row">
                                <img src="assets/img/<?php echo htmlspecialchars($item['image'] ?? 'placeholder.jpg'); ?>"
                                     alt="<?php echo htmlspecialchars($item['name']); ?>">
                                <div class="item-details">
                                    <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                    <p>Quantité : <?php echo $item['quantity']; ?></p>
                                    <p>Prix unitaire : <?php echo number_format($item['price'], 2, ',', ' '); ?> €</p>
                                </div>
                                <div class="item-total">
                                    <?php echo number_format($item['price'] * $item['quantity'], 2, ',', ' '); ?> €
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <div class="confirmation-actions">
                    <a href="index.php" class="btn btn-primary btn-large">
                        Continuer mes achats
                    </a>
                    <button onclick="window.print()" class="btn btn-secondary">
                        📄 Imprimer la commande
                    </button>
                </div>
                
                <div class="confirmation-info">
                    <h3>Et maintenant ?</h3>
                    <ul>
                        <li>📧 Vous allez recevoir un email de confirmation à l'adresse <strong><?php echo htmlspecialchars($_SESSION['email']); ?></strong></li>
                        <li>📦 Votre commande sera préparée et expédiée dans les plus brefs délais</li>
                        <li>🔔 Vous recevrez un email avec le numéro de suivi dès l'expédition</li>
                        <li>❓ Pour toute question, contactez-nous à contact@ecommerce.fr</li>
                    </ul>
                </div>
            </div>
        </div>
    </main>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>