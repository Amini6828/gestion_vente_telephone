<?php

require_once "config.php";

if (!isset($_SESSION["user_id"])) {

    header("Location: login.php");
    exit;

}

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Tableau de bord</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-dark">

    <div class="container">

        <a class="navbar-brand">AUTH APP</a>

        <a href="logout.php" class="btn btn-danger">

            Déconnexion

        </a>

    </div>

</nav>

<div class="container mt-5">

    <div class="card shadow p-4">

        <h2>Bienvenue dans votre tableau de bord</h2>

        <p class="mt-3">

            Bonjour,

            <strong>
                <?= htmlspecialchars($_SESSION["username"]) ?>
            </strong>

        </p>

        <div class="alert alert-success">

            Connexion réussie !

        </div>

    </div>

</div>

</body>
</html>