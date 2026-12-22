<?php
// 1. Démarrage de la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';

// Variables pour le header
$pageTitre  = 'Confirmation de commande';
$pageActive = '';

// 2. Vérification de l'ID de la commande
$commandeId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($commandeId === 0) {
    // Si aucun ID n'est fourni, on redirige vers l'accueil
    header('Location: index.php');
    exit;
}

try {
    // 3. Récupération des informations de la commande
    $stmt = $pdo->prepare("SELECT * FROM commandes WHERE id = ?");
    $stmt->execute([$commandeId]);
    $commande = $stmt->fetch(PDO::FETCH_ASSOC);

    // Si la commande n'existe pas
    if (!$commande) {
        $_SESSION['flash'] = [
            'type'    => 'erreur',
            'message' => 'Commande introuvable.'
        ];
        header('Location: index.php');
        exit;
    }

    // 4. Récupération des détails de la commande (les produits)
    $stmtDetails = $pdo->prepare("SELECT * FROM commande_details WHERE commande_id = ?");
    $stmtDetails->execute([$commandeId]);
    $details = $stmtDetails->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Erreur de base de données : " . $e->getMessage());
}

// Inclusion du header
include 'header.php';
?>

<!-- CONTENU PRINCIPAL -->
<div class="container py-5">
    
    <!-- Message de succès -->
    <div class="text-center mb-5">
        <div class="mb-3">
            <i class="bi bi-check-circle-fill text-success" style="font-size: 5rem;"></i>
        </div>
        <h1 class="fw-bold">Merci pour votre commande !</h1>
        <p class="lead text-muted">
            Votre commande <strong>#<?= $commandeId ?></strong> a bien été enregistrée.
        </p>
        <p class="text-muted small">
            Un email de confirmation vous sera envoyé à l'adresse : <strong><?= htmlspecialchars($commande['email']) ?></strong>
        </p>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="bi bi-receipt"></i> Reçu de commande</h5>
                </div>
                <div class="card-body">
                    
                    <!-- Informations Client et Livraison -->
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <h6 class="fw-bold text-uppercase text-muted">Informations Client</h6>
                            <p class="mb-1"><strong><?= htmlspecialchars($commande['nom_client']) ?></strong></p>
                            <p class="mb-1"><i class="bi bi-envelope"></i> <?= htmlspecialchars($commande['email']) ?></p>
                            <p class="mb-0"><i class="bi bi-telephone"></i> <?= htmlspecialchars($commande['telephone']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-bold text-uppercase text-muted">Adresse de livraison</h6>
                            <p class="mb-0"><?= nl2br(htmlspecialchars($commande['adresse'])) ?></p>
                        </div>
                    </div>

                    <hr>

                    <!-- Détails des produits -->
                    <h6 class="fw-bold text-uppercase text-muted mb-3">Détails de la commande</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Produit</th>
                                    <th class="text-center">Quantité</th>
                                    <th class="text-end">Prix Unitaire</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($details as $item): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($item['nom_produit']) ?></td>
                                        <td class="text-center"><?= (int)$item['quantite'] ?></td>
                                        <td class="text-end"><?= number_format((float)$item['prix_unitaire'], 2, ',', ' ') ?> €</td>
                                        <td class="text-end fw-bold"><?= number_format((float)$item['prix_unitaire'] * (int)$item['quantite'], 2, ',', ' ') ?> €</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-end fw-bold fs-5">Total à payer :</td>
                                    <td class="text-end fw-bold fs-5 text-success">
                                        <?= number_format((float)$commande['total'], 2, ',', ' ') ?> €
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <!-- Options de paiement et livraison -->
                    <div class="alert alert-info mt-4 mb-0">
                        <i class="bi bi-info-circle-fill"></i>
                        <strong>Paiement :</strong> À la livraison.<br>
                        <i class="bi bi-truck"></i>
                        <strong>Livraison :</strong> Sous 2 à 5 jours ouvrés.
                    </div>

                </div>
                <div class="card-footer bg-white text-center py-4">
                    <a href="index.php" class="btn btn-primary btn-lg">
                        <i class="bi bi-shop"></i> Continuer mes achats
                    </a>
                    <button onclick="window.print()" class="btn btn-outline-secondary btn-lg ms-2">
                        <i class="bi bi-printer"></i> Imprimer le reçu
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>