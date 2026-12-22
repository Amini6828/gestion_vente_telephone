
<?php
require_once "authentification/config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: authentification/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: admin.php");
    exit;
}

try {
    $nom = trim($_POST['nom'] ?? '');
    $marque = trim($_POST['marque'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $prix = $_POST['prix'] ?? '';
    $stock = $_POST['stock'] ?? '';

    if ($nom === '' || $marque === '' || $prix === '' || $stock === '') {
        throw new Exception("Veuillez remplir tous les champs obligatoires.");
    }

    if (!is_numeric($prix) || $prix < 0 || filter_var($stock, FILTER_VALIDATE_INT) === false || $stock < 0) {
        throw new Exception("Le prix ou le stock est invalide.");
    }

    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Veuillez sélectionner une photo valide.");
    }

    $dossier = __DIR__ . "/image/";

    if (!is_dir($dossier) && !mkdir($dossier, 0755, true)) {
        throw new Exception("Impossible de créer le dossier image.");
    }

    $tmp = $_FILES['image']['tmp_name'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);

    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($extensions[$mime]) || getimagesize($tmp) === false) {
        throw new Exception("Format de photo non accepté. Utilisez JPG, PNG ou WEBP.");
    }

    if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
        throw new Exception("La photo ne doit pas dépasser 5 Mo.");
    }

    $nomImage = bin2hex(random_bytes(16)) . "." . $extensions[$mime];
    $destination = $dossier . $nomImage;

    if (!move_uploaded_file($tmp, $destination)) {
        throw new Exception("Erreur lors de l'enregistrement de la photo.");
    }

    $sql = "INSERT INTO produits
            (nom, marque, description, prix, stock, image)
            VALUES (:nom, :marque, :description, :prix, :stock, :image)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':nom' => $nom,
        ':marque' => $marque,
        ':description' => $description,
        ':prix' => $prix,
        ':stock' => $stock,
        ':image' => $nomImage
    ]);

    $_SESSION['message'] = "Le téléphone a été ajouté avec succès !";
    $_SESSION['type_message'] = "success";

} catch (Throwable $e) {
    if (isset($destination) && is_file($destination)) {
        unlink($destination);
    }

    $_SESSION['message'] = $e->getMessage();
    $_SESSION['type_message'] = "danger";
}

header("Location: admin.php");
exit;
