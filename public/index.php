<?php
require_once '../config/database.php';

// Récupérer les paramètres de recherche et filtres
$search = $_GET['search'] ?? '';
$category_id = $_GET['category'] ?? '';
$featured = $_GET['featured'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Construire la requête SQL
$sql = "SELECT p.*, c.name as category_name FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category_id) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category_id;
}

if ($featured) {
    $sql .= " AND p.featured = 1";
}

// Compter le total
$count_sql = "SELECT COUNT(*) as total FROM products p WHERE 1=1";
$count_params = [];

if ($search) {
    $count_sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $count_params[] = "%$search%";
    $count_params[] = "%$search%";
}

if ($category_id) {
    $count_sql .= " AND p.category_id = ?";
    $count_params[] = $category_id;
}

if ($featured) {
    $count_sql .= " AND p.featured = 1";
}

$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($count_params);
$total_products = $count_stmt->fetch()['total'];
$total_pages = ceil($total_products / $per_page);

// Récupérer les produits
$sql .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
$params[] = $per_page;
$params[] = $offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Récupérer les produits en vedette pour le slider
$featured_stmt = $pdo->query("SELECT * FROM products WHERE featured = 1 LIMIT 5");
$featured_products = $featured_stmt->fetchAll();

// Récupérer les catégories
$categories_stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $categories_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil - E-Commerce</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main>
        <!-- Hero Section / Slider -->
        <?php if (!$search && !$category_id && $page == 1): ?>
        <section class="hero-slider" style="background-image: url('assets/img/stade.jpg');">
            <div class="hero-overlay"></div>
            <div class="container">
                <div class="slider-content">
                    <h2>Bienvenue sur notre boutique en ligne</h2>
                    <p>Découvrez nos produits de qualité à des prix imbattables</p>
                    <a href="#products" class="btn btn-primary btn-large">Voir nos produits</a>
                </div>
            </div>
        </section>
        
        <!-- Featured Products -->
        <?php if (count($featured_products) > 0): ?>
        <section class="featured-section">
            <div class="container">
                <h2 class="section-title">Produits en vedette</h2>
                <div class="products-grid">
                    <?php foreach ($featured_products as $product): ?>
                    <div class="product-card featured">
                        <div class="product-badge">⭐ En vedette</div>
                        <div class="product-image">
                            <img src="assets/img/<?php echo htmlspecialchars($product['image'] ?? 'placeholder.jpg'); ?>"
                                 alt="<?php echo htmlspecialchars($product['name']); ?>">
                        </div>
                        <div class="product-info">
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p class="product-category"><?php echo htmlspecialchars($product['category_name'] ?? 'Divers'); ?></p>
                            <p class="product-description">
                                <?php echo htmlspecialchars(substr($product['description'], 0, 100)); ?>...
                            </p>
                            <div class="product-footer">
                                <span class="product-price"><?php echo number_format($product['price'], 2, ',', ' '); ?> €</span>
                                <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-primary">Voir détails</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>
        
        <!-- Categories -->
        <section class="categories-section">
            <div class="container">
                <h2 class="section-title">Nos catégories</h2>
                <div class="categories-grid">
                    <?php foreach ($categories as $cat): ?>
                    <a href="?category=<?php echo $cat['id']; ?>" class="category-card">
                        <div class="category-icon">📦</div>
                        <h3><?php echo htmlspecialchars($cat['name']); ?></h3>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>
        
        <!-- Products List -->
        <section id="products" class="products-section">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title">
                        <?php 
                        if ($search) {
                            echo "Résultats pour : " . htmlspecialchars($search);
                        } elseif ($category_id) {
                            $cat_stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
                            $cat_stmt->execute([$category_id]);
                            $cat = $cat_stmt->fetch();
                            echo htmlspecialchars($cat['name'] ?? 'Catégorie');
                        } elseif ($featured) {
                            echo "Produits en promotion";
                        } else {
                            echo "Tous nos produits";
                        }
                        ?>
                    </h2>
                    <p><?php echo $total_products; ?> produit<?php echo $total_products > 1 ? 's' : ''; ?> trouvé<?php echo $total_products > 1 ? 's' : ''; ?></p>
                </div>
                
                <?php if (count($products) > 0): ?>
                <div class="products-grid">
                    <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <?php if ($product['stock'] <= 0): ?>
                        <div class="product-badge out-of-stock">Rupture de stock</div>
                        <?php elseif ($product['featured']): ?>
                        <div class="product-badge">⭐ Promo</div>
                        <?php endif; ?>
                        
                        <div class="product-image">
                            <img src="assets/img/<?php echo htmlspecialchars($product['image'] ?? 'placeholder.jpg'); ?>"
                                 alt="<?php echo htmlspecialchars($product['name']); ?>">
                        </div>
                        <div class="product-info">
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p class="product-category"><?php echo htmlspecialchars($product['category_name'] ?? 'Divers'); ?></p>
                            <p class="product-description">
                                <?php echo htmlspecialchars(substr($product['description'], 0, 80)); ?>...
                            </p>
                            <div class="product-footer">
                                <span class="product-price"><?php echo number_format($product['price'], 2, ',', ' '); ?> €</span>
                                <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-primary">Voir détails</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $category_id ? '&category=' . $category_id : ''; ?><?php echo $featured ? '&featured=1' : ''; ?>" 
                       class="btn btn-secondary">← Précédent</a>
                    <?php endif; ?>
                    
                    <span class="pagination-info">Page <?php echo $page; ?> sur <?php echo $total_pages; ?></span>
                    
                    <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $category_id ? '&category=' . $category_id : ''; ?><?php echo $featured ? '&featured=1' : ''; ?>" 
                       class="btn btn-secondary">Suivant →</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <?php else: ?>
                <div class="no-products">
                    <p>Aucun produit trouvé.</p>
                    <a href="index.php" class="btn btn-primary">Voir tous les produits</a>
                </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>