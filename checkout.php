<?php

/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================================================
   FICHIERS
========================================================= */

require_once __DIR__ . '/config/database.php';



/* =========================================================
   RETOUR APRÈS PAIEMENT
========================================================= */

if (
    isset($_GET['etape']) &&
    $_GET['etape'] === 'succes'
) {

    $commandeId = isset($_GET['commande'])
        ? (int) $_GET['commande']
        : 0;

    if ($commandeId <= 0) {
        header('Location: checkout.php?etape=erreur');
        exit;
    }


    /* =====================================================
       VÉRIFIER LE STATUT RÉEL EN BASE
    ===================================================== */

    $sql = "
        SELECT
            c.id,
            c.statut AS statut_commande,
            p.statut AS statut_paiement,
            p.transaction_id,
            p.methode
        FROM commandes c
        INNER JOIN paiements p
            ON p.commande_id = c.id
        WHERE c.id = ?
        ORDER BY p.id DESC
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $commandeId
    ]);

    $paiementRetour = $stmt->fetch(PDO::FETCH_ASSOC);


    if (!$paiementRetour) {
        header('Location: checkout.php?etape=erreur');
        exit;
    }


    /* =====================================================
       PAIEMENT CONFIRMÉ
    ===================================================== */

    if (
        $paiementRetour['statut_commande'] === 'Payée' &&
        $paiementRetour['statut_paiement'] === 'Payé'
    ) {

        unset($_SESSION['panier']);
        unset($_SESSION['client']);
        unset($_SESSION['paiement']);
        unset($_SESSION['commande_id']);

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
                Commande confirmée - GlowCare Beauty
            </title>

            <link
                rel="stylesheet"
                href="assets/css/style.css"
            >
            

        </head>

        <body>

        <?php include __DIR__ . '/includes/header.php'; ?>

        <main class="checkout-status-page">

            <div class="checkout-status-card">

                <div class="status-icon status-success">
                    ✓
                </div>

                <span class="status-label">
                    GLOWCARE BEAUTY
                </span>

                <h1>
                    Commande confirmée
                </h1>

                <p>
                    Votre commande
                    <strong>
                        #<?= htmlspecialchars($commandeId) ?>
                    </strong>
                    a été enregistrée avec succès.
                </p>

                <p>
                    Votre paiement a été confirmé.
                </p>

                <?php if (!empty($paiementRetour['methode'])): ?>

                    <div class="status-payment">

                        <span>
                            Moyen de paiement
                        </span>

                        <strong>

                            <?php

                            if (
                                $paiementRetour['methode']
                                === 'orange_money'
                            ) {

                                echo 'Orange Money';

                            } elseif (
                                $paiementRetour['methode']
                                === 'wave'
                            ) {

                                echo 'Wave';

                            } elseif (
                                $paiementRetour['methode']
                                === 'carte'
                            ) {

                                echo 'Carte bancaire';

                            } elseif (
                                $paiementRetour['methode']
                                === 'livraison'
                            ) {

                                echo 'Paiement à la livraison';

                            } else {

                                echo htmlspecialchars(
                                    $paiementRetour['methode']
                                );
                            }

                            ?>

                        </strong>

                    </div>

                <?php endif; ?>


                <a
                    href="boutique.php"
                    class="status-button"
                >
                    Continuer mes achats
                    <span>→</span>
                </a>

            </div>

        </main>

        <?php include __DIR__ . '/includes/footer.php'; ?>

        </body>
        </html>

        <?php
        exit;
    }


    /* =====================================================
       PAIEMENT ENCORE EN ATTENTE
    ===================================================== */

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
            Paiement en cours - GlowCare Beauty
        </title>

        <link
            rel="stylesheet"
            href="assets/css/style.css"
        >

    </head>

    <body>

    <?php include __DIR__ . '/includes/header.php'; ?>

    <main class="checkout-status-page">

        <div class="checkout-status-card">

            <div class="status-icon status-pending">
                ⏳
            </div>

            <span class="status-label">
                GLOWCARE BEAUTY
            </span>

            <h1>
                Paiement en cours
            </h1>

            <p>
                Votre commande
                <strong>
                    #<?= htmlspecialchars($commandeId) ?>
                </strong>
                a bien été enregistrée.
            </p>

            <p>
                Nous attendons encore la confirmation de votre paiement.
            </p>

            <a
                href="checkout.php?etape=succes&commande=<?= $commandeId ?>"
                class="status-button"
            >
                Vérifier à nouveau
                <span>↻</span>
            </a>

        </div>

    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    </body>
    </html>

    <?php
    exit;
}


/* =========================================================
   COMMANDE À LA LIVRAISON
========================================================= */

if (
    isset($_GET['etape']) &&
    $_GET['etape'] === 'livraison'
) {

    $commandeId = isset($_GET['commande'])
        ? (int) $_GET['commande']
        : 0;

    if ($commandeId <= 0) {
        header('Location: checkout.php?etape=erreur');
        exit;
    }


    /* =====================================================
       RÉCUPÉRER LA COMMANDE
    ===================================================== */

    $sql = "
        SELECT
            c.id,
            c.statut AS statut_commande,
            c.mode_paiement,
            c.total,
            p.statut AS statut_paiement,
            p.methode
        FROM commandes c
        INNER JOIN paiements p
            ON p.commande_id = c.id
        WHERE c.id = ?
        ORDER BY p.id DESC
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $commandeId
    ]);

    $commandeRetour = $stmt->fetch(PDO::FETCH_ASSOC);


    if (!$commandeRetour) {
        header('Location: checkout.php?etape=erreur');
        exit;
    }


    /* =====================================================
       VÉRIFIER LE MODE DE PAIEMENT
    ===================================================== */

    if (
        $commandeRetour['methode'] !== 'livraison'
    ) {

        header(
            'Location: checkout.php?etape=succes&commande='
            . $commandeId
        );

        exit;
    }


    /* =====================================================
       VIDER LE PANIER
    ===================================================== */

    unset($_SESSION['panier']);
    unset($_SESSION['client']);
    unset($_SESSION['paiement']);
    unset($_SESSION['commande_id']);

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
            Commande confirmée - GlowCare Beauty
        </title>

        <link
            rel="stylesheet"
            href="assets/css/style.css"
        >

    </head>

    <body>

    <?php include __DIR__ . '/includes/header.php'; ?>

    <main class="checkout-status-page">

        <div class="checkout-status-card">

            <div class="status-icon status-success">
                ✓
            </div>

            <span class="status-label">
                GLOWCARE BEAUTY
            </span>

            <h1>
                Commande confirmée
            </h1>

            <p>
                Votre commande
                <strong>
                    #<?= htmlspecialchars($commandeId) ?>
                </strong>
                a été enregistrée avec succès.
            </p>

            <p>
                Vous paierez votre commande à la livraison.
            </p>

            <div class="status-payment">

                <span>
                    Moyen de paiement
                </span>

                <strong>
                    Paiement à la livraison
                </strong>

            </div>

            <a
                href="boutique.php"
                class="status-button"
            >
                Continuer mes achats
                <span>→</span>
            </a>

        </div>

    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    </body>
    </html>

    <?php
    exit;
}


/* =========================================================
   RETOUR EN CAS D'ERREUR
========================================================= */

if (
    isset($_GET['etape']) &&
    $_GET['etape'] === 'erreur'
) {

    $commandeId = isset($_GET['commande'])
        ? (int) $_GET['commande']
        : 0;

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
            Paiement échoué - GlowCare Beauty
        </title>

        <link
            rel="stylesheet"
            href="assets/css/style.css"
        >

    </head>

    <body>

    <?php include __DIR__ . '/includes/header.php'; ?>

    <main class="checkout-status-page">

        <div class="checkout-status-card">

            <div class="status-icon status-error">
                !
            </div>

            <span class="status-label">
                GLOWCARE BEAUTY
            </span>

            <h1>
                Paiement échoué
            </h1>

            <p>

                Le paiement de votre commande

                <?php if ($commandeId): ?>

                    <strong>
                        #<?= htmlspecialchars($commandeId) ?>
                    </strong>

                <?php endif; ?>

                n'a pas pu être effectué.

            </p>

            <p>
                Vous pouvez réessayer le paiement.
            </p>

            <a
                href="checkout.php"
                class="status-button"
            >
                Retour au paiement
                <span>→</span>
            </a>

        </div>

    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    </body>
    </html>

    <?php
    exit;
}


/* =========================================================
   VÉRIFIER LE PANIER
========================================================= */

if (empty($_SESSION['panier'])) {

    header('Location: panier.php');
    exit;
}


/* =========================================================
   RÉCUPÉRER LES PRODUITS DU PANIER
========================================================= */

$total_panier = 0;

$produits_panier = [];


foreach ($_SESSION['panier'] as $produit_id => $quantite) {

    $produit_id = (int) $produit_id;
    $quantite = (int) $quantite;

    if ($quantite <= 0) {
        continue;
    }


    $stmt = $pdo->prepare("
        SELECT
            id,
            nom,
            prix,
            stock,
            image
        FROM produits
        WHERE id = ?
    ");

    $stmt->execute([
        $produit_id
    ]);

    $produit = $stmt->fetch(PDO::FETCH_ASSOC);


    if (!$produit) {
        continue;
    }


    /* =====================================================
       VÉRIFICATION STOCK
    ===================================================== */

    if ($quantite > (int) $produit['stock']) {

        $quantite = (int) $produit['stock'];

        $_SESSION['panier'][$produit_id] = $quantite;
    }


    if ($quantite <= 0) {
        continue;
    }


    $sous_total =
        $produit['prix'] * $quantite;


    $produit['quantite'] =
        $quantite;

    $produit['sous_total'] =
        $sous_total;


    $produits_panier[] =
        $produit;


    $total_panier +=
        $sous_total;
}


/* =========================================================
   PANIER VIDE
========================================================= */

if (empty($produits_panier)) {

    header('Location: panier.php');
    exit;
}


/* =========================================================
   TRAITEMENT DU FORMULAIRE
========================================================= */

$erreur = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action =
        $_POST['action'] ?? '';


    if ($action === 'payer') {

        $nom =
            trim($_POST['nom'] ?? '');

        $telephone =
            trim($_POST['telephone'] ?? '');

        $email =
            trim($_POST['email'] ?? '');

        $adresse =
            trim($_POST['adresse'] ?? '');

        $paiement =
            $_POST['paiement'] ?? '';


        /* =================================================
           VALIDATION
        ================================================= */

        if ($nom === '') {

            $erreur =
                "Veuillez saisir votre nom complet.";

        } elseif ($telephone === '') {

            $erreur =
                "Veuillez saisir votre numéro de téléphone.";

        } elseif ($email === '') {

            $erreur =
                "Veuillez saisir votre adresse email.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $erreur =
                "Veuillez saisir une adresse email valide.";

        } elseif ($adresse === '') {

            $erreur =
                "Veuillez saisir votre adresse de livraison.";

        } elseif (
            !in_array(
                $paiement,
                [
                    'orange_money',
                    'wave',
                    'carte',
                    'livraison'
                ],
                true
            )
        ) {

            $erreur =
                "Veuillez sélectionner un moyen de paiement.";
        }


        /* =================================================
           TRAITEMENT
        ================================================= */

        if ($erreur === '') {

            $_SESSION['client'] = [

                'nom' =>
                    $nom,

                'telephone' =>
                    $telephone,

                'email' =>
                    $email,

                'adresse' =>
                    $adresse
            ];


            $_SESSION['paiement'] =
                $paiement;


            try {

                $pdo->beginTransaction();


                /* =========================================
                   CLIENT
                ========================================= */

                $stmt = $pdo->prepare("
                    INSERT INTO clients
                    (
                        nom,
                        telephone,
                        email,
                        adresse
                    )
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->execute([
                    $nom,
                    $telephone,
                    $email,
                    $adresse
                ]);

                $client_id =
                    $pdo->lastInsertId();


                /* =========================================
                   COMMANDE
                ========================================= */

                $stmt = $pdo->prepare("
                    INSERT INTO commandes
                    (
                        client_id,
                        total,
                        statut,
                        mode_paiement
                    )
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->execute([
                    $client_id,
                    $total_panier,
                    'En attente',
                    $paiement
                ]);

                $commande_id =
                    $pdo->lastInsertId();


                /* =========================================
                   DÉTAILS COMMANDE
                ========================================= */

                $stmt_detail = $pdo->prepare("
                    INSERT INTO commande_details
                    (
                        commande_id,
                        produit_id,
                        quantite,
                        prix
                    )
                    VALUES (?, ?, ?, ?)
                ");


                foreach ($produits_panier as $produit) {

                    $stmt_detail->execute([

                        $commande_id,

                        $produit['id'],

                        $produit['quantite'],

                        $produit['prix']

                    ]);
                }


                /* =========================================
                   RÉFÉRENCE PAIEMENT
                ========================================= */

                $reference =
                    'GC-CMD-'
                    . $commande_id
                    . '-'
                    . time();


                /* =========================================
                   PAIEMENT
                ========================================= */

                $stmt = $pdo->prepare("
                    INSERT INTO paiements
                    (
                        commande_id,
                        montant,
                        methode,
                        statut,
                        reference
                    )
                    VALUES (?, ?, ?, ?, ?)
                ");

                $stmt->execute([

                    $commande_id,

                    $total_panier,

                    $paiement,

                    'En attente',

                    $reference

                ]);


                $paiement_id =
                    $pdo->lastInsertId();


                $pdo->commit();


                /* =================================================
                   PAIEMENT À LA LIVRAISON
                ================================================= */

                if ($paiement === 'livraison') {

                    $_SESSION['commande_id'] =
                        $commande_id;


                    header(
                        'Location: checkout.php?etape=livraison&commande='
                        . $commande_id
                    );

                    exit;
                }


                /* =================================================
                   REDIRECTION VERS LE PAIEMENT
                ================================================= */

                $_SESSION['commande_id'] =
                    $commande_id;

                header(
                    'Location: checkout.php?etape=erreur&commande='
                    . $commande_id
                );

                exit;


            } catch (Exception $e) {

                if ($pdo->inTransaction()) {

                    $pdo->rollBack();
                }


                $erreur =
                    "Une erreur est survenue lors de la préparation du paiement.";
            }
        }
    }
}


/* =========================================================
   DONNÉES EXISTANTES
========================================================= */

$client =
    $_SESSION['client'] ?? [];

$paiement =
    $_SESSION['paiement'] ?? '';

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
        Finaliser ma commande - GlowCare Beauty
    </title>

    <link
        rel="stylesheet"
        href="assets/css/style.css"
    >

    <style>

        /* =====================================================
           BOUTON PAIEMENT
        ====================================================== */

        .checkout-pay-button .button-delivery {
            display: none;
        }


        /* =====================================================
           SI PAIEMENT À LA LIVRAISON EST SÉLECTIONNÉ
        ====================================================== */

        .checkout-form:has(
            input[name="paiement"][value="livraison"]:checked
        ) .checkout-pay-button .button-payment {
            display: none;
        }


        .checkout-form:has(
            input[name="paiement"][value="livraison"]:checked
        ) .checkout-pay-button .button-delivery {
            display: inline;
        }

    </style>

</head>


<body>


<?php include __DIR__ . '/includes/header.php'; ?>


<main class="checkout-page">


    <!-- =====================================================
         HERO
    ====================================================== -->

    <header class="checkout-hero">

        <span class="checkout-eyebrow">
            GLOWCARE BEAUTY
        </span>

        <h1>
            Finalisez votre commande
        </h1>

        <p>
            Plus qu'une dernière étape avant de recevoir
            vos produits préférés.
        </p>

    </header>


    <!-- =====================================================
         MESSAGE ERREUR
    ===================================================== -->

    <?php if ($erreur !== ''): ?>

        <div class="checkout-error-message">

            <span>!</span>

            <?= htmlspecialchars($erreur) ?>

        </div>

    <?php endif; ?>


    <!-- =====================================================
         FORMULAIRE
    ===================================================== -->

    <form
        method="POST"
        class="checkout-form"
    >

        <input
            type="hidden"
            name="action"
            value="payer"
        >


        <div class="checkout-layout">


            <!-- =================================================
                 COLONNE GAUCHE
            ================================================== -->

            <div class="checkout-main">


                <!-- =============================================
                     INFORMATIONS LIVRAISON
                ============================================== -->

                <section class="checkout-section">

                    <div class="section-heading">

                        <div class="section-number">
                            01
                        </div>

                        <div>

                            <span>
                                LIVRAISON
                            </span>

                            <h2>
                                Vos informations
                            </h2>

                        </div>

                    </div>


                    <div class="checkout-fields">


                        <!-- NOM -->

                        <div class="checkout-field">

                            <label for="nom">
                                Nom complet
                            </label>

                            <input
                                type="text"
                                id="nom"
                                name="nom"
                                placeholder="Ex. Adama Touré"
                                value="<?= htmlspecialchars(
                                    $client['nom'] ?? ''
                                ) ?>"
                                required
                            >

                        </div>


                        <!-- TÉLÉPHONE -->

                        <div class="checkout-field">

                            <label for="telephone">
                                Téléphone
                            </label>

                            <input
                                type="tel"
                                id="telephone"
                                name="telephone"
                                placeholder="+221 77 000 00 00"
                                value="<?= htmlspecialchars(
                                    $client['telephone'] ?? ''
                                ) ?>"
                                required
                            >

                        </div>


                        <!-- EMAIL -->

                        <div class="checkout-field full">

                            <label for="email">
                                Adresse e-mail
                            </label>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="exemple@email.com"
                                value="<?= htmlspecialchars(
                                    $client['email'] ?? ''
                                ) ?>"
                                required
                            >

                        </div>


                        <!-- ADRESSE -->

                        <div class="checkout-field full">

                            <label for="adresse">
                                Adresse de livraison
                            </label>

                            <textarea
                                id="adresse"
                                name="adresse"
                                placeholder="Quartier, rue, numéro de maison..."
                                required
                            ><?= htmlspecialchars(
                                $client['adresse'] ?? ''
                            ) ?></textarea>

                        </div>


                    </div>

                </section>


                <!-- =============================================
                     MOYEN DE PAIEMENT
                ============================================== -->

                <section class="checkout-section">

                    <div class="section-heading">

                        <div class="section-number">
                            02
                        </div>

                        <div>

                            <span>
                                PAIEMENT
                            </span>

                            <h2>
                                Comment souhaitez-vous payer ?
                            </h2>

                        </div>

                    </div>


                    <div class="payment-options">


                        <!-- WAVE -->

                        <label class="payment-card">

                            <input
                                type="radio"
                                name="paiement"
                                value="wave"
                                <?= $paiement === 'wave'
                                    ? 'checked'
                                    : '' ?>
                                required
                            >

                            <div class="payment-logo wave">
                                W
                            </div>

                            <div class="payment-text">

                                <strong>
                                    Wave
                                </strong>

                                <span>
                                    Paiement mobile
                                </span>

                            </div>

                            <div class="payment-check">
                                ✓
                            </div>

                        </label>


                        <!-- ORANGE MONEY -->

                        <label class="payment-card">

                            <input
                                type="radio"
                                name="paiement"
                                value="orange_money"
                                <?= $paiement === 'orange_money'
                                    ? 'checked'
                                    : '' ?>
                            >

                            <div class="payment-logo orange">
                                O
                            </div>

                            <div class="payment-text">

                                <strong>
                                    Orange Money
                                </strong>

                                <span>
                                    Paiement mobile
                                </span>

                            </div>

                            <div class="payment-check">
                                ✓
                            </div>

                        </label>


                        <!-- CARTE BANCAIRE -->

                        <label class="payment-card">

                            <input
                                type="radio"
                                name="paiement"
                                value="carte"
                                <?= $paiement === 'carte'
                                    ? 'checked'
                                    : '' ?>
                            >

                            <div class="payment-logo card">
                                <span>▣</span>
                            </div>

                            <div class="payment-text">

                                <strong>
                                    Carte bancaire
                                </strong>

                                <span>
                                    Visa / Mastercard
                                </span>

                            </div>

                            <div class="payment-check">
                                ✓
                            </div>

                        </label>


                        <!-- PAIEMENT À LA LIVRAISON -->

                        <label class="payment-card">

                            <input
                                type="radio"
                                name="paiement"
                                value="livraison"
                                <?= $paiement === 'livraison'
                                    ? 'checked'
                                    : '' ?>
                            >

                            <div class="payment-logo livraison">
                                <span>⌂</span>
                            </div>

                            <div class="payment-text">

                                <strong>
                                    Paiement à la livraison
                                </strong>

                                <span>
                                    Payez à la réception de votre commande
                                </span>

                            </div>

                            <div class="payment-check">
                                ✓
                            </div>

                        </label>


                    </div>

                </section>


            </div>


            <!-- =================================================
                 COLONNE DROITE
            ================================================== -->

            <aside class="checkout-sidebar">


                <section class="order-summary">


                    <!-- HEADER -->

                    <div class="summary-header">

                        <div>

                            <span>
                                VOTRE PANIER
                            </span>

                            <h2>
                                Récapitulatif
                            </h2>

                        </div>

                        <div class="summary-count">
                            <?= count($produits_panier) ?>
                        </div>

                    </div>


                    <!-- PRODUITS -->

                    <div class="summary-products">


                        <?php foreach (
                            $produits_panier
                            as $produit
                        ): ?>

                            <div class="summary-product">


                                <!-- IMAGE -->

                                <div class="summary-image">

                                    <img
                                        src="assets/images/<?= htmlspecialchars(
                                            $produit['image']
                                        ) ?>"
                                        alt="<?= htmlspecialchars(
                                            $produit['nom']
                                        ) ?>"
                                    >

                                    <span>
                                        <?= $produit['quantite'] ?>
                                    </span>

                                </div>


                                <!-- INFORMATIONS -->

                                <div class="summary-product-info">

                                    <h3>
                                        <?= htmlspecialchars(
                                            $produit['nom']
                                        ) ?>
                                    </h3>

                                    <p>

                                        <?= number_format(
                                            $produit['prix'],
                                            0,
                                            ',',
                                            ' '
                                        ) ?>

                                        FCFA ×

                                        <?= $produit['quantite'] ?>

                                    </p>

                                </div>


                                <!-- SOUS TOTAL -->

                                <strong class="summary-price">

                                    <?= number_format(
                                        $produit['sous_total'],
                                        0,
                                        ',',
                                        ' '
                                    ) ?>

                                    <small>
                                        FCFA
                                    </small>

                                </strong>


                            </div>

                        <?php endforeach; ?>


                    </div>


                    <!-- TOTAL -->

                    <div class="summary-total">

                        <span>
                            Total à payer
                        </span>

                        <strong>

                            <?= number_format(
                                $total_panier,
                                0,
                                ',',
                                ' '
                            ) ?>

                            <small>
                                FCFA
                            </small>

                        </strong>

                    </div>


                    <!-- BOUTON -->

                    <button
                        type="submit"
                        class="checkout-pay-button"
                    >

                        <span class="button-payment">
                            Payer maintenant
                        </span>

                        <span class="button-delivery">
                            Confirmer la commande
                        </span>

                        <strong>
                            →
                        </strong>

                    </button>


                    <!-- SÉCURITÉ -->

                    <div class="secure-payment">

                        <span>
                            🔒
                        </span>

                        <div>

                            <strong>
                                Paiement sécurisé
                            </strong>

                            <small>
                                Vos informations sont protégées.
                            </small>

                        </div>

                    </div>


                </section>


            </aside>


        </div>


    </form>


</main>


<?php include __DIR__ . '/includes/footer.php'; ?>


</body>

</html>