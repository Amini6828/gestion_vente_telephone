<?php
require_once 'config/database.php';

// Suppression d'un article
if (isset($_GET['supprimer'])) {
    $id = (int)$_GET['supprimer'];
    unset($_SESSION['panier'][$id]);
    header('Location: panier.php');
    exit;
}

// Modification quantité
if (isset($_GET['action'], $_GET['id'])) {
    $id = (int)$_GET['id'];
    if (isset($_SESSION['panier'][$id])) {
        if ($_GET['action'] === 'plus') {
            // Vérifie le stock avant d'incrémenter
            $stmt = $pdo->prepare("SELECT stock FROM produits WHERE id = ?");
            $stmt->execute([$id]);
            $stock = (int)$stmt->fetchColumn();

            if ($_SESSION['panier'][$id]['quantite'] < $stock) {
                $_SESSION['panier'][$id]['quantite']++;
            } else {
                $_SESSION['flash'] = [
                    'type'    => 'erreur',
                    'message' => 'Stock maximum atteint pour ce produit.'
                ];
            }
        } elseif ($_GET['action'] === 'moins') {
            $_SESSION['panier'][$id]['quantite']--;
            if ($_SESSION['panier'][$id]['quantite'] <= 0) {
                unset($_SESSION['panier'][$id]);
            }
        }
    }
    header('Location: panier.php');
    exit;
}

// Calcul du total
$total = 0;
$nbArticles = 0;
foreach ($_SESSION['panier'] as $item) {
    $total += $item['prix'] * $item['quantite'];
    $nbArticles += $item['quantite'];
}

// Message flash (puis suppression)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Variables pour le header
$pageTitre  = 'Mon Panier';
$pageActive = 'panier';

// Inclusion du header
include 'header.php';
?>

<!-- CONTENU PRINCIPAL -->
<div class="container py-5">
    <h1 class="fw-bold mb-4">
        <i class="bi bi-cart3"></i> Mon Panier
    </h1>

    <?php if (empty($_SESSION['panier'])): ?>
        <div class="alert alert-info text-center py-4">
            <i class="bi bi-cart-x display-4 d-block mb-3"></i>
            <h5>Votre panier est vide</h5>
            <a href="index.php" class="btn btn-primary mt-2">
                <i class="bi bi-shop"></i> Voir les téléphones
            </a>
        </div>
    <?php else: ?>
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Produit</th>
                                <th class="text-center">Prix</th>
                                <th class="text-center">Quantité</th>
                                <th class="text-center">Sous-total</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($_SESSION['panier'] as $id => $item): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <?php if (!empty($item['image'])): ?>
                                            <!-- Affichage de l'image corrigé (identique à index.php) -->
                                            <img src="<?= (strpos($item['image'], 'http') === 0) ? htmlspecialchars($item['image']) : 'image/' . htmlspecialchars($item['image']) ?>"
                                                 class="img-panier" alt=""
                                                 style="object-fit: cover;">
                                        <?php else: ?>
                                            <div class="img-panier d-flex align-items-center justify-content-center">
                                                <i class="bi bi-phone fs-3 text-secondary"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <div class="fw-bold"><?= htmlspecialchars($item['nom']) ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($item['marque']) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <?= number_format($item['prix'], 2, ',', ' ') ?> €
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <a href="panier.php?action=moins&id=<?= $id ?>"
                                           class="btn btn-outline-secondary">
                                            <i class="bi bi-dash"></i>
                                        </a>
                                        <span class="btn btn-outline-dark disabled">
                                            <?= (int)$item['quantite'] ?>
                                        </span>
                                        <a href="panier.php?action=plus&id=<?= $id ?>"
                                           class="btn btn-outline-secondary">
                                            <i class="bi bi-plus"></i>
                                        </a>
                                    </div>
                                </td>
                                <td class="text-center fw-bold text-success">
                                    <?= number_format($item['prix'] * $item['quantite'], 2, ',', ' ') ?> €
                                </td>
                                <td class="text-center">
                                    <a href="panier.php?supprimer=<?= $id ?>"
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Supprimer cet article ?');">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-light">
                                <td colspan="3" class="text-end fw-bold fs-5">TOTAL :</td>
                                <td colspan="2" class="fw-bold fs-5 text-success">
                                    <?= number_format($total, 2, ',', ' ') ?> €
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between mt-4 flex-wrap gap-2">
            <a href="index.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Continuer mes achats
            </a>
            <!-- Lien corrigé vers commander.php -->
            <a href="commande.php" class="btn btn-primary btn-lg">
                <i class="bi bi-check-circle"></i> Passer commande
            </a>
        </div>
    <?php endif; ?>
</div>

<!-- NOTIFICATION (TOAST) -->
<?php if ($flash): ?>
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1100;">
    <?php if ($flash['type'] === 'succes'): ?>
        <div id="toastFlash" class="toast toast-panier" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header">
                <i class="bi bi-check-circle-fill me-2"></i>
                <strong class="me-auto">Succès</strong>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
            </div>
            <div class="toast-body">
                <?= htmlspecialchars($flash['message']) ?>
            </div>
        </div>
    <?php else: ?>
        <div id="toastFlash" class="toast" role="alert"
             style="background:#dc3545;color:#fff;border-radius:10px;">
            <div class="toast-body d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <span class="flex-grow-1"><?= htmlspecialchars($flash['message']) ?></span>
                <button type="button" class="btn-close btn-close-white ms-2" data-bs-dismiss="toast"></button>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const toastEl = document.getElementById('toastFlash');
        if (toastEl) {
            new bootstrap.Toast(toastEl, { delay: 4000 }).show();
        }
    });
</script>
<?php endif; ?>

<?php include 'footer.php'; ?>