<?php
require_once "config.php";

$message = "";
$type = "";
$redirection = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    // 1. Vérifications de base
    if (empty($username) || empty($password) || empty($confirm_password)) {
        $message = "Veuillez remplir tous les champs.";
        $type = "danger";
    } elseif ($password !== $confirm_password) {
        $message = "Les mots de passe ne correspondent pas.";
        $type = "danger";
    } elseif (strlen($password) < 4) {
        $message = "Le mot de passe doit contenir au moins 4 caractères.";
        $type = "danger";
    } else {
        // 2. Vérifier si l'utilisateur existe déjà
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $check->execute([$username]);

        if ($check->fetch()) {
            $message = "Ce nom d'utilisateur existe déjà.";
            $type = "danger";
        } else {
            // 3. Insertion dans la base de données SANS HACHAGE
            $sql = "INSERT INTO users (username, password) VALUES (?, ?)";
            $stmt = $pdo->prepare($sql);

            // On enregistre le mot de passe en clair (sans password_hash)
            if ($stmt->execute([$username, $password])) {
                $message = "Inscription réussie ! Redirection vers la connexion...";
                $type = "success";
                $redirection = true;
            } else {
                $message = "Erreur lors de l'inscription.";
                $type = "danger";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription utilisateur</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="login-container">
    <div class="login-card">
        <div class="text-center mb-4">
            <h2>Créer un compte</h2>
            <p>Inscription d'un nouvel utilisateur</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?= $type ?> text-center">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if (!$redirection): ?>
            <!-- FORMULAIRE D'INSCRIPTION -->
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Nom d'utilisateur</label>
                    <input type="text" name="username" class="form-control" placeholder="Entrez votre nom" maxlength="50" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Mot de passe</label>
                    <input type="password" name="password" class="form-control" placeholder="Entrez votre mot de passe" required>
                </div>

                <div class="mb-4">
                    <label class="form-label">Confirmer le mot de passe</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Confirmez votre mot de passe" required>
                </div>

                <button type="submit" class="btn btn-login w-100">
                    S'inscrire
                </button>
            </form>
            <div class="text-center mt-3">
                <small>Déjà un compte ? <a href="login.php">Se connecter</a></small>
            </div>
        <?php else: ?>
            <!-- REDIRECTION VERS LOGIN.PHP -->
            <a href="login.php" class="btn btn-success w-100 text-white mt-3">
                Aller à la page de connexion
            </a>
            <script>
                setTimeout(function() {
                    window.location.href = 'login.php';
                }, 2000);
            </script>
        <?php endif; ?>
    </div>
</div>

</body>
</html>