
<?php

// =============================================
// 1. CONFIGURATION ET SESSION
// =============================================

require_once __DIR__ . "/authentification/config.php";

// Vérifier la connexion
if (!isset($_SESSION["user_id"]) || empty($_SESSION["user_id"])) {
    header("Location: authentification/login.php");
    exit;
}

// =============================================
// 2. RÉCUPÉRATION DES PRODUITS
// =============================================

try {

    $stmt = $pdo->query("SELECT * FROM produits ORDER BY id DESC");
    $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Statistiques
    $totalProduits = count($produits);

    $totalStock = $pdo->query(
        "SELECT COALESCE(SUM(stock), 0) FROM produits"
    )->fetchColumn();

} catch (PDOException $e) {

    error_log($e->getMessage());

    die("Erreur lors du chargement des produits.");

}

// =============================================
// 3. MESSAGES
// =============================================

$message = $_SESSION['message'] ?? '';
$typeMessage = $_SESSION['type_message'] ?? 'success';

unset($_SESSION['message'], $_SESSION['type_message']);

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Administration - Boutique Téléphones</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>

        body {
            background: #f4f6f9;
            font-family: Arial, sans-serif;
        }

        .sidebar {
            background: #172033;
            min-height: 100vh;
            padding: 25px 15px;
            color: white;
        }

        .sidebar a {
            display: block;
            color: #ddd;
            text-decoration: none;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 8px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #0d6efd;
            color: white;
        }

        .main-content {
            padding: 25px;
        }

        .stat-card {
            border: none;
            border-radius: 12px;
            color: white;
        }

        .product-image {
            width: 65px;
            height: 65px;
            object-fit: cover;
            border-radius: 8px;
        }

        .card {
            border: none;
            border-radius: 12px;
        }

        @media(max-width: 768px) {

            .sidebar {
                min-height: auto;
            }

            .main-content {
                padding: 15px;
            }

        }

    </style>

</head>

<body>

<div class="container-fluid">

    <div class="row">

        <!-- MENU LATÉRAL -->

        <aside class="col-md-2 sidebar">

            <h4 class="mb-4">
                <i class="bi bi-phone"></i> Admin Boutique
            </h4>

            <a href="admin.php" class="active">
                <i class="bi bi-speedometer2"></i> Tableau de bord
            </a>

            <a href="#ajouter">
                <i class="bi bi-plus-circle"></i> Ajouter un téléphone
            </a>

            <a href="#liste">
                <i class="bi bi-phone"></i> Liste des téléphones
            </a>

            <a href="index.php" target="_blank">
                <i class="bi bi-shop"></i> Voir la boutique
            </a>

            <a href="admin.php">
                <i class="bi bi-arrow-clockwise"></i> Actualiser
            </a>

            <a href="authentification/logout.php"
               onclick="return confirm('Voulez-vous vous déconnecter ?');">

                <i class="bi bi-box-arrow-right"></i> Déconnexion

            </a>

        </aside>

        <!-- CONTENU PRINCIPAL -->

        <main class="col-md-10 main-content">

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

                <div>

                    <h2>Tableau de bord</h2>

                    <p class="text-muted">
                        Bienvenue
                        <?= htmlspecialchars($_SESSION['username'] ?? 'Administrateur', ENT_QUOTES, 'UTF-8') ?>
                    </p>

                </div>

                <a href="index.php" target="_blank" class="btn btn-success">

                    <i class="bi bi-eye"></i> Ouvrir la boutique

                </a>

            </div>

            <!-- MESSAGES -->

            <?php if ($message !== ''): ?>

                <div class="alert alert-<?= htmlspecialchars($typeMessage, ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show">

                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>

                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

                </div>

            <?php endif; ?>

            <!-- STATISTIQUES -->

            <div class="row g-3 mb-4">

                <div class="col-md-4">

                    <div class="card stat-card bg-primary p-3">

                        <h6>Nombre de téléphones</h6>

                        <h2><?= (int)$totalProduits ?></h2>

                        <i class="bi bi-phone fs-2"></i>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="card stat-card bg-success p-3">

                        <h6>Stock total disponible</h6>

                        <h2><?= (int)$totalStock ?></h2>

                        <i class="bi bi-box-seam fs-2"></i>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="card stat-card bg-dark p-3">

                        <h6>Administration</h6>

                        <h2>Active</h2>

                        <i class="bi bi-shield-check fs-2"></i>

                    </div>

                </div>

            </div>

            <!-- FORMULAIRE D'AJOUT -->

            <div class="card shadow-sm mb-4" id="ajouter">

                <div class="card-header bg-primary text-white">

                    <h4 class="mb-0">
                        <i class="bi bi-plus-circle"></i>
                        Ajouter un nouveau téléphone
                    </h4>

                </div>

                <div class="card-body">

                    <form action="ajouter_produit.php"
                          method="POST"
                          enctype="multipart/form-data">

                        <div class="mb-3">

                            <label class="form-label">Nom du téléphone</label>

                            <input type="text"
                                   name="nom"
                                   class="form-control"
                                   required>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">Marque</label>

                            <input type="text"
                                   name="marque"
                                   class="form-control"
                                   required>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">Description</label>

                            <textarea name="description"
                                      class="form-control"
                                      rows="3"></textarea>

                        </div>

                        <div class="row">

                            <div class="col-md-6 mb-3">

                                <label class="form-label">Prix (€)</label>

                                <input type="number"
                                       name="prix"
                                       class="form-control"
                                       min="0"
                                       step="0.01"
                                       required>

                            </div>

                            <div class="col-md-6 mb-3">

                                <label class="form-label">Stock</label>

                                <input type="number"
                                       name="stock"
                                       class="form-control"
                                       min="0"
                                       step="1"
                                       required>

                            </div>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">Photo du téléphone</label>

                            <input type="file"
                                   name="image"
                                   class="form-control"
                                   accept="image/jpeg,image/png,image/webp"
                                   required>

                            <small class="text-muted">
                                Formats acceptés : JPG, PNG, WEBP. Maximum 5 Mo.
                            </small>

                        </div>

                        <button type="submit" class="btn btn-primary">

                            <i class="bi bi-save"></i>
                            Enregistrer le téléphone

                        </button>

                        <button type="reset" class="btn btn-secondary">

                            <i class="bi bi-eraser"></i>
                            Vider le formulaire

                        </button>

                    </form>

                </div>

            </div>

            <!-- LISTE DES PRODUITS -->

            <div class="card shadow-sm" id="liste">

                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">

                    <h4 class="mb-0">Téléphones enregistrés</h4>

                    <span class="badge bg-light text-dark">
                        <?= (int)$totalProduits ?> produit(s)
                    </span>

                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-bordered table-hover align-middle">

                            <thead class="table-light">

                                <tr>
                                    <th>ID</th>
                                    <th>Photo</th>
                                    <th>Nom</th>
                                    <th>Marque</th>
                                    <th>Prix</th>
                                    <th>Stock</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php if (!empty($produits)): ?>

                                    <?php foreach ($produits as $produit): ?>

                                        <tr>

                                            <td>
                                                <?= (int)$produit['id'] ?>
                                            </td>

                                            <td>

                                                <?php if (!empty($produit['image'])): ?>

                                                    <img
                                                        src="image/<?= htmlspecialchars($produit['image'], ENT_QUOTES, 'UTF-8') ?>"
                                                        class="product-image"
                                                        alt="Photo du téléphone">

                                                <?php else: ?>

                                                    <span class="text-muted">
                                                        Sans photo
                                                    </span>

                                                <?php endif; ?>

                                            </td>

                                            <td>
                                                <?= htmlspecialchars($produit['nom'], ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($produit['marque'], ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= number_format((float)$produit['prix'], 2, ',', ' ') ?> €
                                            </td>

                                            <td>

                                                <?php if ((int)$produit['stock'] > 0): ?>

                                                    <span class="badge bg-success">
                                                        <?= (int)$produit['stock'] ?> disponible(s)
                                                    </span>

                                                <?php else: ?>

                                                    <span class="badge bg-danger">
                                                        Rupture de stock
                                                    </span>

                                                <?php endif; ?>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>

                                        <td colspan="6" class="text-center text-muted">
                                            Aucun téléphone enregistré pour le moment.
                                        </td>

                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

            <!-- PIED DE PAGE -->

            <footer class="text-center text-muted mt-4">

                © <?= date('Y') ?> - Administration Boutique Téléphones

            </footer>

        </main>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
