
<?php

// =============================================
// 1. CHARGEMENT DE LA CONFIGURATION
// =============================================

require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$message = "";
$type = "";

// =============================================
// 2. TRAITEMENT DU FORMULAIRE
// =============================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {

        $message = "Veuillez remplir tous les champs.";
        $type = "danger";

    } else {

        try {

            // Recherche de l'utilisateur
            $sql = "SELECT * FROM users
                    WHERE username = :username
                    LIMIT 1";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ":username" => $username
            ]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            $connexionValide = false;

            // =============================================
            // 3. VÉRIFICATION DU MOT DE PASSE
            // =============================================

            if ($user && isset($user["password"])) {

                $motDePasseEnregistre = $user["password"];

                $infosHash = password_get_info($motDePasseEnregistre);

                if ($infosHash["algo"] !== null && $infosHash["algo"] !== 0) {

                    $connexionValide = password_verify(
                        $password,
                        $motDePasseEnregistre
                    );

                } else {

                    // Compatibilité avec les anciens mots de passe en clair
                    $connexionValide = ($password === $motDePasseEnregistre);

                }
            }

            // =============================================
            // 4. CONNEXION RÉUSSIE
            // =============================================

            if ($connexionValide) {

                session_regenerate_id(true);

                $_SESSION["user_id"] = $user["id"];
                $_SESSION["username"] = $user["username"];

                // Redirection vers le tableau de bord
                header("Location: ../admin.php");
                exit;

            } else {

                $message = "Nom d'utilisateur ou mot de passe incorrect.";
                $type = "danger";

            }

        } catch (PDOException $e) {

            $message = "Erreur lors de la connexion à la base de données.";
            $type = "danger";

            error_log($e->getMessage());

        }
    }
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Connexion Administrateur</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="style.css">

</head>

<body>

<div class="login-container">

    <div class="login-card">

        <div class="text-center mb-4">

            <h2>Espace Administrateur</h2>

            <p>Connectez-vous à votre compte</p>

        </div>

        <!-- MESSAGE D'ERREUR -->
        <?php if (!empty($message)): ?>

            <div class="alert alert-<?= htmlspecialchars($type) ?> text-center">

                <?= htmlspecialchars($message) ?>

            </div>

        <?php endif; ?>

        <!-- FORMULAIRE DE CONNEXION -->
        <form method="POST" action="">

            <div class="mb-3">

                <label class="form-label">
                    Nom d'utilisateur
                </label>

                <input
                    type="text"
                    name="username"
                    class="form-control"
                    placeholder="Entrez votre nom"
                    value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    autocomplete="username"
                    required
                >

            </div>

            <div class="mb-4">

                <label class="form-label">
                    Mot de passe
                </label>

                <input
                    type="password"
                    name="password"
                    class="form-control"
                    placeholder="Entrez votre mot de passe"
                    autocomplete="current-password"
                    required
                >

            </div>

            <button type="submit" class="btn btn-login w-100">

                Se connecter

            </button>

        </form>

        <!-- INSCRIPTION -->
        <div class="text-center mt-3">

            <small>
                Pas encore de compte ?
                <a href="inscrire.php">S'inscrire</a>
            </small>

        </div>

        <!-- FOOTER -->
        <div class="text-center mt-4">

            <small>
                © <?= date('Y') ?> - Tous droits réservés
            </small>

        </div>

    </div>

</div>

</body>
</html>
