<?php

session_start();

require '../config/database.php';

$erreur = '';

if (isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';

    if ($email === '' || $mot_de_passe === '') {

        $erreur = "Veuillez remplir tous les champs.";

    } else {

        $stmt = $pdo->prepare("
            SELECT *
            FROM administrateurs
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->execute([$email]);

        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            $admin &&
            password_verify(
                $mot_de_passe,
                $admin['mot_de_passe']
            )
        ) {

            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_nom'] = $admin['nom'];
            $_SESSION['admin_email'] = $admin['email'];

            header("Location: index.php");
            exit;

        } else {

            $erreur = "Email ou mot de passe incorrect.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Connexion - GlowCare Beauty</title>

    <link
        rel="stylesheet"
        href="admin.css"
    >

</head>

<body class="login-page">

<div class="login-container">

    <div class="login-box">

        <h1>
            GlowCare
        </h1>

        <p class="login-subtitle">
            Administration
        </p>


        <?php if ($erreur): ?>

            <div class="login-error">

                <?= htmlspecialchars($erreur); ?>

            </div>

        <?php endif; ?>


        <form
            action="login.php"
            method="POST"
        >

            <div class="form-group">

                <label for="email">
                    Adresse email
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="admin@glowcare.com"
                    value="<?= htmlspecialchars(
                        $_POST['email'] ?? ''
                    ); ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label for="mot_de_passe">
                    Mot de passe
                </label>

                <input
                    type="password"
                    id="mot_de_passe"
                    name="mot_de_passe"
                    placeholder="Votre mot de passe"
                    required
                >

            </div>


            <button
                type="submit"
                class="login-button"
            >
                Se connecter
            </button>

        </form>


        <a
            href="../index.php"
            class="back-store"
        >
            ← Retour à la boutique
        </a>

    </div>

</div>

</body>

</html>