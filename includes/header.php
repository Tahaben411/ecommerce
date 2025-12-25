<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../config/database.php';
}

// Récupérer le nombre d'articles dans le panier
$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $result = $stmt->fetch();
    $cart_count = $result['total'] ?? 0;
} elseif (isset($_SESSION['session_id'])) {
    $stmt = $pdo->prepare("SELECT SUM(quantity) as total FROM cart WHERE session_id = ?");
    $stmt->execute([$_SESSION['session_id']]);
    $result = $stmt->fetch();
    $cart_count = $result['total'] ?? 0;
}

// Créer un session_id si n'existe pas
if (!isset($_SESSION['session_id'])) {
    $_SESSION['session_id'] = session_id();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <header class="main-header">
        <div class="header-top">
            <div class="container">
                <div class="header-top-content">
                    <div class="header-contact">
                        <span>📞 +216 71 123 456</span>
                        <span>✉️ boutique@clubafricain.com.tn</span>
                    </div>
                    <div class="header-links">
                        <?php if (is_logged_in()): ?>
                            <span>Bienvenue, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                            <?php if (is_admin()): ?>
                                <a href="admin/">Admin</a>
                            <?php endif; ?>
                            <a href="logout.php">Déconnexion</a>
                        <?php else: ?>
                            <a href="login.php">Connexion</a>
                            <a href="register.php">Inscription</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="header-main">
            <div class="container">
                <div class="header-content">
                    <div class="logo">
                        <a href="index.php">
                            <img src="/assets/img/Logo_Club_africain.png" alt="Club Africain" style="height: 80px;">
                        </a>
                    </div>
                    
                    <nav class="main-nav">
                        <ul>
                            <li><a href="index.php">Accueil</a></li>
                            <li><a href="index.php?featured=1">Promotions</a></li>
                            <li><a href="#contact">Contact</a></li>
                        </ul>
                    </nav>
                    
                    <div class="header-actions">
                        <div class="search-box">
                            <form action="index.php" method="GET">
                                <input type="text" name="search" placeholder="Rechercher un article..."
                                       value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                                <button type="submit">🔍</button>
                            </form>
                        </div>
                        
                        <a href="cart.php" class="cart-icon">
                            🛒 
                            <span class="cart-badge"><?php echo $cart_count; ?></span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>