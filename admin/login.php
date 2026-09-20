<?php

session_start();

require_once '../config/database.php';


/* =========================================================
   SI DÉJÀ CONNECTÉ
========================================================= */

if (!empty($_SESSION['admin_id'])) {

    header('Location: index.php');
    exit;
}


/* =========================================================
   VARIABLES
========================================================= */

$erreur = '';

$email = '';


/* =========================================================
   CONNEXION
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';


    /* =====================================================
       VALIDATION
    ===================================================== */

    if ($email === '' || $motDePasse === '') {

        $erreur = 'Veuillez remplir tous les champs.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $erreur = 'Veuillez saisir une adresse email valide.';

    } else {


        /* =================================================
           RECHERCHE ADMINISTRATEUR
        ================================================== */

        $stmt = $pdo->prepare("
            SELECT
                id,
                nom,
                email,
                mot_de_passe
            FROM administrateurs
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->execute([$email]);

        $admin = $stmt->fetch(PDO::FETCH_ASSOC);


        /* =================================================
           VÉRIFICATION MOT DE PASSE
        ================================================== */

        if (
            $admin &&
            password_verify(
                $motDePasse,
                $admin['mot_de_passe']
            )
        ) {


            /* =============================================
               NOUVELLE SESSION
            ============================================== */

            session_regenerate_id(true);


            $_SESSION['admin_id'] =
                $admin['id'];

            $_SESSION['admin_nom'] =
                $admin['nom'];

            $_SESSION['admin_email'] =
                $admin['email'];


            /* =============================================
               REDIRECTION
            ============================================== */

            header('Location: index.php');
            exit;


        } else {

            $erreur =
                'Email ou mot de passe incorrect.';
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

    <title>
        Connexion | GlowCare Beauty
    </title>

    <link
        rel="stylesheet"
        href="admin.css"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
    >

</head>


<body class="login-page">


<!-- =========================================================
     DÉCORATION
========================================================= -->

<div class="login-decoration login-decoration-one"></div>

<div class="login-decoration login-decoration-two"></div>

<div class="login-decoration login-decoration-three"></div>


<!-- =========================================================
     PAGE
========================================================= -->

<div class="login-container">


    <!-- =====================================================
         PARTIE GAUCHE
    ====================================================== -->

    <div class="login-showcase">


        <div class="login-showcase-overlay"></div>


        <div class="login-showcase-content">


            <!-- LOGO -->

            <div class="login-brand">

                <div class="login-brand-icon">

                    <i class="fa-solid fa-sparkles"></i>

                </div>

                <div>

                    <strong>
                        GlowCare
                    </strong>

                    <span>
                        BEAUTY
                    </span>

                </div>

            </div>


            <!-- MESSAGE -->

            <div class="login-showcase-text">

                <span>
                    ESPACE ADMINISTRATION
                </span>

                <h1>
                    Gérez votre boutique
                    <em>avec élégance.</em>
                </h1>

                <p>
                    Retrouvez vos commandes, vos clients,
                    vos produits et vos paiements depuis
                    votre espace GlowCare Beauty.
                </p>

            </div>


            <!-- PETITES INFORMATIONS -->

            <div class="login-showcase-features">


                <div>

                    <span class="login-feature-icon">
                        <i class="fa-solid fa-chart-line"></i>
                    </span>

                    <div>

                        <strong>
                            Suivi simple
                        </strong>

                        <small>
                            Votre activité en un coup d'œil
                        </small>

                    </div>

                </div>


                <div>

                    <span class="login-feature-icon">
                        <i class="fa-solid fa-box-open"></i>
                    </span>

                    <div>

                        <strong>
                            Gestion complète
                        </strong>

                        <small>
                            Produits et commandes centralisés
                        </small>

                    </div>

                </div>


                <div>

                    <span class="login-feature-icon">
                        <i class="fa-solid fa-heart"></i>
                    </span>

                    <div>

                        <strong>
                            GlowCare Beauty
                        </strong>

                        <small>
                            Une expérience pensée pour vous
                        </small>

                    </div>

                </div>


            </div>


        </div>

    </div>


    <!-- =====================================================
         FORMULAIRE
    ====================================================== -->

    <div class="login-form-area">


        <div class="login-box">


            <!-- LOGO MOBILE -->

            <div class="login-mobile-brand">

                <div class="login-mobile-icon">
                    <i class="fa-solid fa-sparkles"></i>
                </div>

                <div>

                    <strong>
                        GlowCare
                    </strong>

                    <span>
                        BEAUTY
                    </span>

                </div>

            </div>


            <!-- EN-TÊTE -->

            <div class="login-heading">

                <span class="login-heading-small">
                    BIENVENUE
                </span>

                <h2>
                    Bon retour 👋
                </h2>

                <p>
                    Connectez-vous à votre espace
                    d'administration.
                </p>

            </div>


            <!-- ERREUR -->

            <?php if ($erreur !== ''): ?>

                <div class="login-error">

                    <span class="login-error-icon">

                        <i class="fa-solid fa-circle-exclamation"></i>

                    </span>

                    <div>

                        <strong>
                            Connexion impossible
                        </strong>

                        <span>
                            <?= htmlspecialchars(
                                $erreur,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </span>

                    </div>

                </div>

            <?php endif; ?>


            <!-- FORMULAIRE -->

            <form
                action="login.php"
                method="POST"
                class="login-form"
            >


                <!-- EMAIL -->

                <div class="login-field">

                    <label for="email">
                        Adresse email
                    </label>

                    <div class="login-input-wrapper">

                        <i class="fa-regular fa-envelope"></i>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="admin@glowcare.com"
                            value="<?= htmlspecialchars(
                                $email,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                            autocomplete="email"
                            required
                        >

                    </div>

                </div>


                <!-- MOT DE PASSE -->

                <div class="login-field">

                    <div class="login-label-row">

                        <label for="mot_de_passe">
                            Mot de passe
                        </label>

                    </div>


                    <div class="login-input-wrapper">

                        <i class="fa-solid fa-lock"></i>

                        <input
                            type="password"
                            id="mot_de_passe"
                            name="mot_de_passe"
                            placeholder="Votre mot de passe"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="login-password-toggle"
                            id="togglePassword"
                            aria-label="Afficher le mot de passe"
                        >

                            <i class="fa-regular fa-eye"></i>

                        </button>

                    </div>

                </div>


                <!-- BOUTON -->

                <button
                    type="submit"
                    class="login-button"
                >

                    <span>
                        Se connecter
                    </span>

                    <i class="fa-solid fa-arrow-right"></i>

                </button>


            </form>


            <!-- RETOUR BOUTIQUE -->

            <a
                href="../index.php"
                class="back-store"
            >

                <i class="fa-solid fa-arrow-left"></i>

                <span>
                    Retour à la boutique
                </span>

            </a>


            <!-- FOOTER -->

            <div class="login-footer">

                <span>
                    <i class="fa-solid fa-shield-halved"></i>
                    Espace sécurisé
                </span>

                <span>
                    •
                </span>

                <span>
                    GlowCare Beauty
                </span>

            </div>


        </div>

    </div>


</div>


<script>

document.addEventListener('DOMContentLoaded', function () {

    const passwordInput =
        document.getElementById('mot_de_passe');

    const togglePassword =
        document.getElementById('togglePassword');


    if (
        !passwordInput ||
        !togglePassword
    ) {
        return;
    }


    togglePassword.addEventListener(
        'click',
        function () {

            const icon =
                togglePassword.querySelector('i');


            if (passwordInput.type === 'password') {

                passwordInput.type = 'text';

                icon.classList.remove(
                    'fa-eye'
                );

                icon.classList.add(
                    'fa-eye-slash'
                );

                togglePassword.setAttribute(
                    'aria-label',
                    'Masquer le mot de passe'
                );

            } else {

                passwordInput.type = 'password';

                icon.classList.remove(
                    'fa-eye-slash'
                );

                icon.classList.add(
                    'fa-eye'
                );

                togglePassword.setAttribute(
                    'aria-label',
                    'Afficher le mot de passe'
                );
            }

        }
    );

});

</script>


</body>

</html>