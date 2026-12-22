<?php
// On sécurise le démarrage de la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "config/database.php";

// Récupérer les produits depuis la base de données
$stmt = $pdo->query("SELECT * FROM produits ORDER BY id DESC");
$produits = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Message flash (Notification)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']); // On le supprime pour qu'il ne s'affiche qu'une seule fois

// Variables pour le header
$pageTitre  = 'Nos Téléphones';
$pageActive = 'accueil';

// Inclusion du header
include 'header.php';
?>

<!-- CONTENU PRINCIPAL -->
<div class="container py-5">

    <div class="text-center mb-5">
        <h1 class="fw-bold">
            <i class="bi bi-phone-vibrate"></i>
            Nos Téléphones
        </h1>

        <p class="text-muted">
            Découvrez nos téléphones disponibles dans notre boutique.
        </p>
    </div>

    <div class="row g-4">

        <?php if (!empty($produits)): ?>

            <?php foreach ($produits as $produit): ?>

                <div class="col-md-4 col-lg-3">

                    <div class="card h-100 shadow-sm">

                        <!-- Image du produit (avec vérification si l'image existe) -->
                        <?php if (!empty($produit['image'])): ?>
                            <img
                                src="image/<?= htmlspecialchars(basename($produit['image'])) ?>"
                                class="card-img-top"
                                alt="<?= htmlspecialchars($produit['nom'] ?? '') ?>"
                                style="height:220px; object-fit:contain; padding:10px;">
                        <?php else: ?>
                            <div class="card-img-top d-flex align-items-center justify-content-center bg-light" style="height:220px;">
                                <i class="bi bi-phone text-secondary" style="font-size: 4rem;"></i>
                            </div>
                        <?php endif; ?>

                        <div class="card-body d-flex flex-column">

                            <h5 class="card-title">
                                <?= htmlspecialchars($produit['nom']) ?>
                            </h5>

                            <p class="text-muted mb-1">
                                <small><?= htmlspecialchars($produit['marque'] ?? '') ?></small>
                            </p>

                            <p class="small text-truncate">
                                <?= htmlspecialchars($produit['description'] ?? '') ?>
                            </p>

                            <h5 class="text-primary mt-auto">
                                <?= number_format((float)$produit['prix'], 2, ',', ' ') ?> €
                            </h5>

                            <?php if ((int)$produit['stock'] > 0): ?>

                                <span class="badge bg-success mb-2 align-self-start">
                                    En stock (<?= (int)$produit['stock'] ?>)
                                </span>

                                <!-- Lien GET qui va fonctionner avec le nouveau ajouter_panier.php -->
                                <a href="ajouter_panier.php?id=<?= (int)$produit['id'] ?>"
                                   class="btn btn-primary w-100 mt-auto">
                                    <i class="bi bi-cart-plus"></i>
                                    Ajouter au panier
                                </a>

                            <?php else: ?>

                                <span class="badge bg-danger mb-2 align-self-start">
                                    Rupture de stock
                                </span>

                                <button class="btn btn-secondary w-100 mt-auto" disabled>
                                    Indisponible
                                </button>

                            <?php endif; ?>

                        </div>
                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="col-12">
                <div class="alert alert-info text-center">
                    <i class="bi bi-info-circle"></i>
                    Aucun téléphone disponible pour le moment.
                </div>
            </div>

        <?php endif; ?>

    </div>
</div>

<!-- NOTIFICATION (TOAST) -->
<?php if ($flash): ?>

<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1100;">

    <?php if (($flash['type'] ?? '') === 'succes'): ?>

        <div id="toastFlash" class="toast toast-panier" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header">
                <i class="bi bi-check-circle-fill me-2 text-success"></i>
                <strong class="me-auto">Ajouté au panier</strong>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
            </div>

            <div class="toast-body d-flex align-items-center gap-2">
                <!-- Gestion de l'image pour la notification -->
                <?php 
                $flashImage = $flash['produit']['image'] ?? '';
                $imageSrc = '';
                if (!empty($flashImage)) {
                    if (strpos($flashImage, 'http') === 0) {
                        $imageSrc = htmlspecialchars($flashImage);
                    } else {
                        $imageSrc = 'image/' . htmlspecialchars(basename($flashImage));
                    }
                }
                ?>

                <?php if ($imageSrc): ?>
                    <img src="<?= $imageSrc ?>" alt="" style="width:45px;height:45px;object-fit:cover;border-radius:5px;">
                <?php else: ?>
                    <i class="bi bi-phone fs-3"></i>
                <?php endif; ?>

                <div class="flex-grow-1">
                    <div class="fw-bold"><?= htmlspecialchars($flash['produit']['nom'] ?? '') ?></div>
                    <small class="text-white-50"><?= htmlspecialchars($flash['produit']['marque'] ?? '') ?></small>
                    
                    <div class="mt-1">
                        <span class="text-success fw-bold">
                            <?= number_format((float)($flash['produit']['prix'] ?? 0), 2, ',', ' ') ?> €
                        </span>
                        <span class="badge bg-info ms-2">
                            Qté : <?= (int)($flash['produit']['quantite'] ?? 0) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>

        <!-- Notification d'erreur (ex: stock épuisé) -->
        <div id="toastFlash" class="toast" role="alert" style="background:#dc3545;color:#fff;border-radius:10px;">
            <div class="toast-body d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <span class="flex-grow-1">
                    <?= htmlspecialchars($flash['message'] ?? 'Une erreur est survenue.') ?>
                </span>
                <button type="button" class="btn-close btn-close-white ms-2" data-bs-dismiss="toast"></button>
            </div>
        </div>

    <?php endif; ?>

</div>

<!-- Script pour déclencher l'animation de la notification -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const toastEl = document.getElementById('toastFlash');
    if (toastEl) {
        const toast = new bootstrap.Toast(toastEl, { delay: 4000 });
        toast.show();
    }
});
</script>

<?php endif; ?>

<?php include 'footer.php'; ?>