<?php
require_once '../config/database.php';

// Récupérer l'ID du produit
$product_id = $_GET['id'] ?? 0;

if (!$product_id) {
    header('Location: index.php');
    exit;
}

// Récupérer les détails du produit
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p 
                       LEFT JOIN categories c ON p.category_id = c.id 
                       WHERE p.id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: index.php');
    exit;
}

// Ajouter au panier
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_to_cart'])) {
    $quantity = max(1, intval($_POST['quantity'] ?? 1));
    
    if ($product['stock'] < $quantity) {
        $message = 'Stock insuffisant';
        $message_type = 'error';
    } else {
        // Vérifier si le produit est déjà dans le panier
        if (isset($_SESSION['user_id'])) {
            $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$_SESSION['user_id'], $product_id]);
        } else {
            $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE session_id = ? AND product_id = ?");
            $stmt->execute([$_SESSION['session_id'], $product_id]);
        }
        
        $cart_item = $stmt->fetch();
        
        if ($cart_item) {
            // Mettre à jour la quantité
            $new_quantity = $cart_item['quantity'] + $quantity;
            $update_stmt = $pdo->prepare("UPDATE cart SET quantity = ?, updated_at = NOW() WHERE id = ?");
            $update_stmt->execute([$new_quantity, $cart_item['id']]);
        } else {
            // Ajouter un nouvel article
            if (isset($_SESSION['user_id'])) {
                $insert_stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                $insert_stmt->execute([$_SESSION['user_id'], $product_id, $quantity]);
            } else {
                $insert_stmt = $pdo->prepare("INSERT INTO cart (session_id, product_id, quantity) VALUES (?, ?, ?)");
                $insert_stmt->execute([$_SESSION['session_id'], $product_id, $quantity]);
            }
        }
        
        $message = 'Produit ajouté au panier !';
        $message_type = 'success';
    }
}

// Récupérer les produits similaires
$related_stmt = $pdo->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? LIMIT 4");
$related_stmt->execute([$product['category_id'], $product_id]);
$related_products = $related_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - E-Commerce</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main>
        <div class="container">
            <!-- Breadcrumb -->
            <nav class="breadcrumb">
                <a href="index.php">Accueil</a>
                <span>/</span>
                <?php if ($product['category_id']): ?>
                <a href="index.php?category=<?php echo $product['category_id']; ?>">
                    <?php echo htmlspecialchars($product['category_name']); ?>
                </a>
                <span>/</span>
                <?php endif; ?>
                <span><?php echo htmlspecialchars($product['name']); ?></span>
            </nav>
            
            <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
                <?php if ($message_type == 'success'): ?>
                <a href="cart.php" class="btn btn-sm btn-primary">Voir le panier</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <!-- Product Details -->
            <div class="product-details">
                <div class="product-gallery">
                    <div class="main-image">
                        <img src="assets/img/<?php echo htmlspecialchars($product['image'] ?? 'placeholder.jpg'); ?>"
                             alt="<?php echo htmlspecialchars($product['name']); ?>">
                    </div>
                </div>
                
                <div class="product-info-detail">
                    <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                    
                    <div class="product-meta">
                        <span class="product-category">
                            📦 <?php echo htmlspecialchars($product['category_name'] ?? 'Divers'); ?>
                        </span>
                        <span class="product-stock <?php echo $product['stock'] > 0 ? 'in-stock' : 'out-of-stock'; ?>">
                            <?php if ($product['stock'] > 0): ?>
                                ✅ En stock (<?php echo $product['stock']; ?> disponible<?php echo $product['stock'] > 1 ? 's' : ''; ?>)
                            <?php else: ?>
                                ❌ Rupture de stock
                            <?php endif; ?>
                        </span>
                    </div>
                    
                    <div class="product-price-detail">
                        <span class="price"><?php echo number_format($product['price'], 2, ',', ' '); ?> €</span>
                        <?php if ($product['featured']): ?>
                        <span class="featured-badge">⭐ En promotion</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="product-description">
                        <h3>Description</h3>
                        <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                    </div>
                    
                    <?php if ($product['stock'] > 0): ?>
                    <form method="POST" class="add-to-cart-form">
                        <div class="quantity-selector">
                            <label for="quantity">Quantité :</label>
                            <input type="number" id="quantity" name="quantity" value="1" 
                                   min="1" max="<?php echo $product['stock']; ?>" required>
                        </div>
                        
                        <button type="submit" name="add_to_cart" class="btn btn-primary btn-large">
                            🛒 Ajouter au panier
                        </button>
                    </form>
                    <?php else: ?>
                    <button class="btn btn-secondary btn-large" disabled>
                        Produit indisponible
                    </button>
                    <?php endif; ?>
                    
                    <div class="product-features">
                        <h3>Informations</h3>
                        <ul>
                            <li>✓ Livraison gratuite à partir de 50€</li>
                            <li>✓ Retours gratuits sous 30 jours</li>
                            <li>✓ Garantie constructeur</li>
                            <li>✓ Paiement sécurisé</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Related Products -->
            <?php if (count($related_products) > 0): ?>
            <section class="related-products">
                <h2>Produits similaires</h2>
                <div class="products-grid">
                    <?php foreach ($related_products as $related): ?>
                    <div class="product-card">
                        <?php if ($related['featured']): ?>
                        <div class="product-badge">⭐ Promo</div>
                        <?php endif; ?>
                        
                        <div class="product-image">
                            <img src="assets/img/<?php echo htmlspecialchars($related['image'] ?? 'placeholder.jpg'); ?>"
                                 alt="<?php echo htmlspecialchars($related['name']); ?>">
                        </div>
                        <div class="product-info">
                            <h3><?php echo htmlspecialchars($related['name']); ?></h3>
                            <p class="product-description">
                                <?php echo htmlspecialchars(substr($related['description'], 0, 80)); ?>...
                            </p>
                            <div class="product-footer">
                                <span class="product-price"><?php echo number_format($related['price'], 2, ',', ' '); ?> €</span>
                                <a href="product.php?id=<?php echo $related['id']; ?>" class="btn btn-primary">Voir détails</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
        </div>
    </main>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>