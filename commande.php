<?php
require_once 'config/database.php';

// Si panier vide → redirection
if (empty($_SESSION['panier'])) {
    header('Location: panier.php');
    exit;
}

$erreurs    = [];
$commandeId = null;

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom     = trim($_POST['nom'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $tel     = trim($_POST['telephone'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');

    // Validation
    if (strlen($nom) < 2) {
        $erreurs[] = "Le nom doit contenir au moins 2 caractères.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "L'adresse email est invalide.";
    }
    if (!preg_match('/^[0-9 +]{8,20}$/', $tel)) {
        $erreurs[] = "Le numéro de téléphone est invalide (8 à 20 chiffres).";
    }
    if (strlen($adresse) < 5) {
        $erreurs[] = "L'adresse doit contenir au moins 5 caractères.";
    }

    if (empty($erreurs)) {
        try {
            $pdo->beginTransaction();

            // Calcul du total + vérification du stock
            $total = 0;
            $produitsVerifies = [];

            foreach ($_SESSION['panier'] as $id => $item) {
                $stmt = $pdo->prepare("SELECT * FROM produits WHERE id = ? FOR UPDATE");
                $stmt->execute([$id]);
                $produit = $stmt->fetch();

                if (!$produit) {
                    throw new Exception("Produit #$id introuvable.");
                }
                if ($produit['stock'] < $item['quantite']) {
                    throw new Exception("Stock insuffisant pour « {$produit['nom']} » (reste {$produit['stock']}).");
                }

                $total += $item['prix'] * $item['quantite'];
                $produitsVerifies[$id] = $produit;
            }

            // 1) Créer la commande
            $stmt = $pdo->prepare("
                INSERT INTO commandes (nom_client, email, telephone, adresse, total)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$nom, $email, $tel, $adresse, $total]);
            $commandeId = $pdo->lastInsertId();

            // 2) Insérer les détails + décrémenter le stock
            $stmtDetail = $pdo->prepare("
                INSERT INTO commande_details (commande_id, produit_id, nom_produit, quantite, prix_unitaire)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmtStock = $pdo->prepare("UPDATE produits SET stock = stock - ? WHERE id = ?");

            foreach ($_SESSION['panier'] as $id => $item) {
                $stmtDetail->execute([
                    $commandeId,
                    $id,
                    $item['nom'],
                    $item['quantite'],
                    $item['prix']
                ]);
                $stmtStock->execute([$item['quantite'], $id]);
            }

            $pdo->commit();

            // Vider le panier
            $_SESSION['panier'] = [];
            $_SESSION['flash'] = [
                'type'    => 'succes',
                'message' => "Commande #$commandeId enregistrée avec succès !"
            ];

            // Redirection vers page de confirmation
            header('Location: confirmation_commande.php?id=' . $commandeId);
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $erreurs[] = $e->getMessage();
        }
    }
}

// Calcul du total pour l'affichage
$total = 0;
$nbArticles = 0;
foreach ($_SESSION['panier'] as $item) {
    $total += $item['prix'] * $item['quantite'];
    $nbArticles += $item['quantite'];
}

// Variables pour le header
$pageTitre  = 'Passer commande';
$pageActive = 'panier';

// Inclusion du header
include 'header.php';
?>

<!-- CONTENU PRINCIPAL -->
<div class="container py-5">
    <div class="text-center mb-4">
        <h1 class="fw-bold">
            <i class="bi bi-credit-card"></i> Finaliser ma commande
        </h1>
        <p class="text-muted">Vérifiez vos informations avant de valider.</p>
    </div>

    <?php if (!empty($erreurs)): ?>
        <div class="alert alert-danger">
            <h6 class="fw-bold"><i class="bi bi-exclamation-triangle"></i> Erreurs :</h6>
            <ul class="mb-0">
                <?php foreach ($erreurs as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- FORMULAIRE CLIENT -->
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header card-header-custom">
                    <h5 class="mb-0">
                        <i class="bi bi-person"></i> Informations de livraison
                    </h5>
                </div>
                <div class="card-body">
                    <form method="post" novalidate>
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Nom complet <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   name="nom"
                                   class="form-control"
                                   placeholder="Ex : Jean Dupont"
                                   value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>"
                                   required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">
                                    Email <span class="text-danger">*</span>
                                </label>
                                <input type="email"
                                       name="email"
                                       class="form-control"
                                       placeholder="jean@exemple.com"
                                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                       required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">
                                    Téléphone <span class="text-danger">*</span>
                                </label>
                                <input type="tel"
                                       name="telephone"
                                       class="form-control"
                                       placeholder="+243 XX XXX XX XX"
                                       value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>"
                                       required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Adresse de livraison <span class="text-danger">*</span>
                            </label>
                            <textarea name="adresse"
                                      class="form-control"
                                      rows="3"
                                      placeholder="Ex : Avenue X, n°12, Quartier Y, Kinshasa"
                                      required><?= htmlspecialchars($_POST['adresse'] ?? '') ?></textarea>
                        </div>

                        <div class="alert alert-info small">
                            <i class="bi bi-info-circle"></i>
                            Tous les champs marqués d'une <span class="text-danger">*</span> sont obligatoires.
                        </div>

                        <div class="d-flex justify-content-between flex-wrap gap-2">
                            <a href="panier.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left"></i> Retour au panier
                            </a>
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="bi bi-check-circle"></i> Valider la commande
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- RÉCAPITULATIF -->
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header card-header-custom">
                    <h5 class="mb-0">
                        <i class="bi bi-bag-check"></i> Récapitulatif
                    </h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <?php foreach ($_SESSION['panier'] as $item): ?>
                            <li class="list-group-item d-flex align-items-center gap-2 px-0">
                                <?php if (!empty($item['image'])): ?>
                                    <img src="image/<?= htmlspecialchars(basename($item['image'])) ?>"
                                         class="img-recap" alt="">
                                <?php else: ?>
                                    <div class="img-recap d-flex align-items-center justify-content-center">
                                        <i class="bi bi-phone text-secondary"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="flex-grow-1">
                                    <div class="fw-bold small"><?= htmlspecialchars($item['nom']) ?></div>
                                    <small class="text-muted">
                                        <?= (int)$item['quantite'] ?> ×
                                        <?= number_format($item['prix'], 2, ',', ' ') ?> €
                                    </small>
                                </div>
                                <strong class="text-success">
                                    <?= number_format($item['prix'] * $item['quantite'], 2, ',', ' ') ?> €
                                </strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <hr>

                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold">Total (<?= $nbArticles ?> article<?= $nbArticles > 1 ? 's' : '' ?>)</span>
                        <span class="recap-total">
                            <?= number_format($total, 2, ',', ' ') ?> €
                        </span>
                    </div>

                    <div class="mt-3 p-3 bg-light rounded">
                        <small class="text-muted">
                            <i class="bi bi-shield-check text-success"></i>
                            Paiement à la livraison disponible.<br>
                            <i class="bi bi-truck text-primary"></i>
                            Livraison sous 2 à 5 jours ouvrés.
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>