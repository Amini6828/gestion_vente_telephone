<?php
// On démarre la session pour pouvoir utiliser $_SESSION
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';

// 1. Vérification de l'ID (Accepte GET via le lien <a> ou POST via un formulaire)
$id = 0;
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
} elseif (isset($_POST['id'])) {
    $id = (int)$_POST['id'];
}

// Si aucun ID valide n'est fourni, on redirige
if ($id === 0) {
    header('Location: index.php');
    exit;
}

// 2. Récupération des infos du produit depuis la base de données
$stmt = $pdo->prepare("SELECT * FROM produits WHERE id = ?");
$stmt->execute([$id]);
$produit = $stmt->fetch(PDO::FETCH_ASSOC);

// Si le produit n'existe pas dans la BDD
if (!$produit) {
    $_SESSION['flash'] = [
        'type'    => 'erreur',
        'message' => 'Produit introuvable.'
    ];
    header('Location: index.php');
    exit;
}

// 3. Vérification du stock disponible
$qteActuelle = $_SESSION['panier'][$id]['quantite'] ?? 0;

if ($qteActuelle >= (int)$produit['stock']) {
    $_SESSION['flash'] = [
        'type'    => 'erreur',
        'message' => 'Stock maximum atteint pour ce produit.'
    ];
    header('Location: index.php');
    exit;
}

// 4. Ajout au panier / Incrémentation
if (isset($_SESSION['panier'][$id])) {
    // Le produit est déjà dans le panier, on augmente la quantité
    $_SESSION['panier'][$id]['quantite']++;
} else {
    // Le produit n'est pas encore dans le panier, on l'ajoute
    $_SESSION['panier'][$id] = [
        'id'       => (int)$produit['id'],
        'nom'      => $produit['nom'],
        'marque'   => $produit['marque'] ?? '', // Sécurité si la colonne marque est vide
        'prix'     => (float)$produit['prix'],
        'quantite' => 1,
        'image'    => $produit['image'] // Nom du fichier image
    ];
}

// 5. Préparation du message flash de succès pour l'affichage de la notification (Toast)
$_SESSION['flash'] = [
    'type'    => 'succes',
    'message' => $produit['nom'] . ' ajouté au panier !',
    'produit' => [
        'nom'      => $produit['nom'],
        'marque'   => $produit['marque'] ?? '',
        'prix'     => (float)$produit['prix'],
        'quantite' => $_SESSION['panier'][$id]['quantite'], // On récupère la quantité mise à jour
        'image'    => $produit['image']
    ]
];

// 6. Redirection vers la page d'accueil (ou la boutique)
header('Location: index.php');
exit;