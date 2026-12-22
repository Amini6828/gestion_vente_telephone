<?php
// Sécurité : évite les inclusions multiples
if (!defined('HEADER_LOADED')) {
    define('HEADER_LOADED', true);

    // Charger la connexion si pas encore faite
    if (!isset($pdo)) {
        require_once __DIR__ . '/config/database.php';
    }

    // Compteur du panier
    $nbArticlesHeader = 0;
    if (!empty($_SESSION['panier'])) {
        foreach ($_SESSION['panier'] as $item) {
            $nbArticlesHeader += $item['quantite'];
        }
    }

    // Titre de page (modifiable avant inclusion)
    $pageTitre = $pageTitre ?? 'Téléphone Store';
    $pageActive = $pageActive ?? 'accueil'; // accueil | panier | admin
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitre) ?> - Téléphone Store</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="style.css">
</head>
<body>

<!-- NAVIGATION -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">

        <!-- LOGO -->
        <a class="navbar-brand" href="index.php">
            <i class="bi bi-phone"></i> Téléphone Store
        </a>

        <!-- BOUTON TOGGLE (mobile) -->
        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#menuNavigation"
                aria-controls="menuNavigation"
                aria-expanded="false"
                aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- MENU -->
        <div class="collapse navbar-collapse" id="menuNavigation">
            <ul class="navbar-nav ms-auto">

                <!-- ACCUEIL -->
                <li class="nav-item">
                    <a class="nav-link <?= $pageActive === 'accueil' ? 'active' : '' ?>"
                       href="index.php">
                        <i class="bi bi-house"></i> Accueil
                    </a>
                </li>

                <!-- PANIER -->
                <li class="nav-item">
                    <a class="nav-link position-relative <?= $pageActive === 'panier' ? 'active' : '' ?>"
                       href="panier.php">
                        <i class="bi bi-cart"></i> Mon panier
                        <?php if ($nbArticlesHeader > 0): ?>
                            <span class="badge bg-danger rounded-pill"
                                  style="position:absolute;top:-4px;right:-8px;font-size:.7rem;">
                                <?= $nbArticlesHeader ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>

                <!-- ADMINISTRATION -->
                <li class="nav-item">
                    <a class="nav-link <?= $pageActive === 'admin' ? 'active' : '' ?>"
                       href="authentification/login.php">
                        <i class="bi bi-person-lock"></i> Administration
                    </a>
                </li>

            </ul>
        </div>

    </div>
</nav>