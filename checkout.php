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

require_once __DIR__ . '/config/env.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/wave.php';


/* =========================================================
   VARIABLES
========================================================= */

$etape = $_GET['etape'] ?? 'informations';

$messageErreur = '';
$commandeId = (int)($_GET['commande'] ?? 0);


/* =========================================================
   ETAPE SUCCES WAVE
========================================================= */

if ($etape === 'succes') {

    if ($commandeId <= 0) {
        header('Location: index.php');
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT
            c.id,
            c.total,
            c.statut AS statut_commande,
            c.mode_paiement,
            p.statut AS statut_paiement,
            p.methode,
            p.reference,
            p.transaction_id
        FROM commandes c
        INNER JOIN paiements p
            ON p.commande_id = c.id
        WHERE c.id = ?
        ORDER BY p.id DESC
        LIMIT 1
    ");

    $stmt->execute([$commandeId]);

    $commande = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$commande) {
        header('Location: index.php');
        exit;
    }


    /* =====================================================
       VERIFICATION PAIEMENT
    ===================================================== */

    $paiementConfirme =
        $commande['statut_commande'] === 'Payée'
        &&
        $commande['statut_paiement'] === 'Payé'
        &&
        $commande['methode'] === 'wave';


    /* =====================================================
       PAIEMENT CONFIRME
    ===================================================== */

    if ($paiementConfirme) {

        unset($_SESSION['panier']);
        unset($_SESSION['client']);
        unset($_SESSION['paiement']);
        unset($_SESSION['commande_id']);
        unset($_SESSION['wave_checkout_id']);
        unset($_SESSION['wave_reference']);

        $titreSucces = "Paiement confirmé";

        $messageSucces =
            "Votre paiement Wave a été confirmé avec succès.";

        $typeSucces = "wave";
    }


    /* =====================================================
       PAIEMENT EN ATTENTE
    ===================================================== */

    else {

        /*
         * IMPORTANT :
         * On ne vide PAS le panier tant que le webhook
         * n'a pas confirmé le paiement.
         */

        $titreSucces = "Paiement en cours";

        $messageSucces =
            "Votre commande a bien été enregistrée. " .
            "La confirmation du paiement est encore en cours.";

        $typeSucces = "attente";
    }
}


/* =========================================================
   ETAPE LIVRAISON
========================================================= */

elseif ($etape === 'livraison') {

    if ($commandeId <= 0) {
        header('Location: index.php');
        exit;
    }


    $stmt = $pdo->prepare("
        SELECT
            c.id,
            c.total,
            c.statut AS statut_commande,
            c.mode_paiement,
            p.statut AS statut_paiement,
            p.methode,
            p.reference
        FROM commandes c
        INNER JOIN paiements p
            ON p.commande_id = c.id
        WHERE c.id = ?
        ORDER BY p.id DESC
        LIMIT 1
    ");

    $stmt->execute([$commandeId]);

    $commande = $stmt->fetch(PDO::FETCH_ASSOC);


    if (!$commande) {
        header('Location: index.php');
        exit;
    }


    /* =====================================================
       VERIFICATION MODE DE PAIEMENT
    ===================================================== */

    if ($commande['methode'] !== 'livraison') {

        header(
            'Location: checkout.php?etape=succes&commande=' .
            $commandeId
        );

        exit;
    }


    /* =====================================================
       NETTOYAGE SESSION
    ===================================================== */

    unset($_SESSION['panier']);
    unset($_SESSION['client']);
    unset($_SESSION['paiement']);
    unset($_SESSION['commande_id']);
    unset($_SESSION['wave_checkout_id']);
    unset($_SESSION['wave_reference']);
}


/* =========================================================
   ETAPE ERREUR
========================================================= */

elseif ($etape === 'erreur') {

    /*
     * La commande reste enregistrée en base.
     *
     * On ne supprime pas le panier ici afin de permettre
     * au client de revenir et de réessayer.
     */

}


/* =========================================================
   TRAITEMENT DU FORMULAIRE
========================================================= */

elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';


    if ($action !== 'payer') {

        header('Location: checkout.php');

        exit;
    }


    /* =====================================================
       VERIFICATION PANIER
    ===================================================== */

    if (
        empty($_SESSION['panier'])
        ||
        !is_array($_SESSION['panier'])
    ) {

        header('Location: panier.php');

        exit;
    }


    /* =====================================================
       INFORMATIONS CLIENT
    ===================================================== */

    $nom = trim($_POST['nom'] ?? '');

    $telephone = trim(
        $_POST['telephone'] ?? ''
    );

    $email = trim(
        $_POST['email'] ?? ''
    );

    $adresse = trim(
        $_POST['adresse'] ?? ''
    );

    $paiement = trim(
        $_POST['paiement'] ?? ''
    );


    /* =====================================================
       VALIDATION CLIENT
    ===================================================== */

    if (
        $nom === ''
        ||
        $telephone === ''
        ||
        $email === ''
        ||
        $adresse === ''
    ) {

        $messageErreur =
            "Veuillez remplir tous les champs obligatoires.";
    }


    elseif (
        !filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )
    ) {

        $messageErreur =
            "Veuillez entrer une adresse email valide.";
    }


    elseif (
        !in_array(
            $paiement,
            ['wave', 'livraison'],
            true
        )
    ) {

        $messageErreur =
            "Veuillez choisir un mode de paiement valide.";
    }


    /* =====================================================
       RECUPERATION PRODUITS
    ===================================================== */

    if ($messageErreur === '') {

        $ids = array_keys(
            $_SESSION['panier']
        );


        if (empty($ids)) {

            header('Location: panier.php');

            exit;
        }


        $placeholders = implode(
            ',',
            array_fill(
                0,
                count($ids),
                '?'
            )
        );


        $stmt = $pdo->prepare("
            SELECT
                id,
                nom,
                prix,
                stock,
                image
            FROM produits
            WHERE id IN ($placeholders)
        ");


        $stmt->execute($ids);


        $produits =
            $stmt->fetchAll(PDO::FETCH_ASSOC);


        /* =================================================
           VERIFICATION PRODUITS EXISTANTS
        ================================================= */

        $produitsTrouves = [];

        foreach ($produits as $produit) {

            $produitsTrouves[
                (int)$produit['id']
            ] = $produit;
        }


        foreach ($ids as $id) {

            $id = (int)$id;

            $quantite =
                (int)(
                    $_SESSION['panier'][$id]
                    ?? 0
                );


            if ($quantite <= 0) {
                continue;
            }


            if (!isset($produitsTrouves[$id])) {

                $messageErreur =
                    "Un produit de votre panier n'est plus disponible.";

                break;
            }
        }


        /* =================================================
           VERIFICATION STOCK
        ================================================= */

        if ($messageErreur === '') {

            foreach ($produits as $produit) {

                $quantite =
                    (int)(
                        $_SESSION['panier'][
                            $produit['id']
                        ] ?? 0
                    );


                if ($quantite <= 0) {
                    continue;
                }


                if (
                    $quantite >
                    (int)$produit['stock']
                ) {

                    $messageErreur =
                        "Le produit « " .
                        e($produit['nom']) .
                        " » ne possède pas assez de stock.";

                    break;
                }
            }
        }
    }


    /* =====================================================
       CALCUL TOTAL
    ===================================================== */

    if ($messageErreur === '') {

        $total = 0;


        foreach ($produits as $produit) {

            $quantite =
                (int)(
                    $_SESSION['panier'][
                        $produit['id']
                    ] ?? 0
                );


            if ($quantite <= 0) {
                continue;
            }


            $total +=
                (float)$produit['prix']
                *
                $quantite;
        }


        if ($total <= 0) {

            $messageErreur =
                "Le montant de la commande est invalide.";
        }
    }


    /* =====================================================
       CREATION COMMANDE
    ===================================================== */

    if ($messageErreur === '') {

        try {

            $pdo->beginTransaction();


            /* =============================================
               CLIENT
            ============================================= */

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


            $clientId =
                (int)$pdo->lastInsertId();


            /* =============================================
               COMMANDE
            ============================================= */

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
                $clientId,
                $total,
                'En attente',
                $paiement
            ]);


            $commandeId =
                (int)$pdo->lastInsertId();


            /* =============================================
               DETAILS COMMANDE
            ============================================= */

            $stmtDetail = $pdo->prepare("
                INSERT INTO commande_details
                (
                    commande_id,
                    produit_id,
                    quantite,
                    prix
                )
                VALUES (?, ?, ?, ?)
            ");


            foreach ($produits as $produit) {

                $quantite =
                    (int)(
                        $_SESSION['panier'][
                            $produit['id']
                        ] ?? 0
                    );


                if ($quantite <= 0) {
                    continue;
                }


                $stmtDetail->execute([
                    $commandeId,
                    $produit['id'],
                    $quantite,
                    $produit['prix']
                ]);
            }


            /* =============================================
               REFERENCE GLOWCARE
            ============================================= */

            $reference =
                'GC-CMD-' .
                $commandeId .
                '-' .
                time();


            /* =============================================
               PAIEMENT
            ============================================= */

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
                $commandeId,
                $total,
                $paiement,
                'En attente',
                $reference
            ]);


            /* =============================================
               ID PAIEMENT
            ============================================= */

            $paiementId =
                (int)$pdo->lastInsertId();


            /* =============================================
               VALIDATION TRANSACTION
            ============================================= */

            $pdo->commit();


            /* =============================================
               SESSION CLIENT
            ============================================= */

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


            $_SESSION['commande_id'] =
                $commandeId;


            /* =================================================
               PAIEMENT A LA LIVRAISON
            ================================================= */

            if ($paiement === 'livraison') {

                header(
                    'Location: checkout.php?etape=livraison&commande=' .
                    $commandeId
                );

                exit;
            }


            /* =================================================
               PAIEMENT WAVE
            ================================================= */

            if ($paiement === 'wave') {

                /* =============================================
                   URL DE BASE
                ============================================= */

                $baseUrl = rtrim(
                    $_ENV['APP_URL']
                    ?? 'http://glowcare-beauty.test',
                    '/'
                );


                /* =============================================
                   URL SUCCESS
                ============================================= */

                $successUrl =
                    $baseUrl .
                    '/checkout.php?etape=succes&commande=' .
                    $commandeId;


                /* =============================================
                   URL ERREUR
                ============================================= */

                $errorUrl =
                    $baseUrl .
                    '/checkout.php?etape=erreur&commande=' .
                    $commandeId;


                /* =============================================
                   CREATION CHECKOUT WAVE
                ============================================= */

                $waveResponse =
                    waveCreateCheckout([

                        'amount' =>
                            number_format(
                                $total,
                                0,
                                '.',
                                ''
                            ),

                        'currency' =>
                            'XOF',

                        'success_url' =>
                            $successUrl,

                        'error_url' =>
                            $errorUrl,

                        'client_reference' =>
                            $reference
                    ]);


                /* =============================================
                   VERIFICATION REPONSE WAVE
                ============================================= */

                if (
                    !$waveResponse
                    ||
                    empty(
                        $waveResponse[
                            'wave_launch_url'
                        ]
                    )
                ) {

                    error_log(
                        'GlowCare Wave Error: ' .
                        print_r(
                            $waveResponse,
                            true
                        )
                    );


                    header(
                        'Location: checkout.php?etape=erreur&commande=' .
                        $commandeId
                    );

                    exit;
                }


                /* =============================================
                   SAUVEGARDE SESSION WAVE
                ============================================= */

                $_SESSION['wave_checkout_id'] =
                    $waveResponse['id']
                    ?? null;


                $_SESSION['wave_reference'] =
                    $reference;


                /* =============================================
                   REDIRECTION WAVE
                ============================================= */

                header(
                    'Location: ' .
                    $waveResponse[
                        'wave_launch_url'
                    ]
                );

                exit;
            }


            /* =================================================
               SECURITE
            ================================================= */

            header(
                'Location: index.php'
            );

            exit;


        } catch (Throwable $e) {

            if (
                $pdo->inTransaction()
            ) {

                $pdo->rollBack();
            }


            $messageErreur =
                "Une erreur est survenue lors de la création de votre commande.";


            error_log(
                'GlowCare Checkout Error: ' .
                $e->getMessage()
            );
        }
    }
}


/* =========================================================
   PANIER POUR AFFICHAGE
========================================================= */

if (
    $etape === 'informations'
    &&
    empty($_SESSION['panier'])
) {

    header(
        'Location: panier.php'
    );

    exit;
}


/* =========================================================
   PRODUITS DU PANIER
========================================================= */

$produitsPanier = [];

$totalPanier = 0;


if (
    $etape === 'informations'
    &&
    !empty($_SESSION['panier'])
) {

    $idsPanier =
        array_keys(
            $_SESSION['panier']
        );


    if (!empty($idsPanier)) {

        $placeholders =
            implode(
                ',',
                array_fill(
                    0,
                    count($idsPanier),
                    '?'
                )
            );


        $stmt = $pdo->prepare("
            SELECT
                id,
                nom,
                prix,
                image
            FROM produits
            WHERE id IN ($placeholders)
        ");


        $stmt->execute(
            $idsPanier
        );


        $produitsPanier =
            $stmt->fetchAll(
                PDO::FETCH_ASSOC
            );


        foreach (
            $produitsPanier
            as $produit
        ) {

            $quantite =
                (int)(
                    $_SESSION['panier'][
                        $produit['id']
                    ] ?? 0
                );


            $totalPanier +=
                (float)$produit['prix']
                *
                $quantite;
        }
    }
}

?>


<?php require_once __DIR__ . '/includes/header.php'; ?>


<!-- =========================================================
     CHECKOUT
========================================================= -->

<div class="checkout-page">


    <?php if ($etape === 'informations'): ?>


        <!-- =================================================
             TITRE
        ================================================= -->

        <div class="checkout-header">

            <span class="checkout-eyebrow">
                GLOWCARE BEAUTY
            </span>

            <h1>
                Finaliser ma commande
            </h1>

            <p>
                Complétez vos informations pour terminer votre commande.
            </p>

        </div>


        <!-- =================================================
             MESSAGE ERREUR
        ================================================= -->

        <?php if ($messageErreur !== ''): ?>

            <div class="checkout-error">

                <i class="fa-solid fa-circle-exclamation"></i>

                <span>
                    <?= e($messageErreur) ?>
                </span>

            </div>

        <?php endif; ?>


        <!-- =================================================
             FORMULAIRE
        ================================================= -->

        <form
            method="POST"
            action="checkout.php"
            class="checkout-layout"
        >

            <input
                type="hidden"
                name="action"
                value="payer"
            >


            <!-- =================================================
                 PARTIE PRINCIPALE
            ================================================= -->

            <div class="checkout-main">


                <!-- =================================================
                     INFORMATIONS CLIENT
                ================================================= -->

                <div class="checkout-card">

                    <div class="checkout-card-header">

                        <div class="checkout-card-icon">

                            <i class="fa-solid fa-user"></i>

                        </div>

                        <div>

                            <h2>
                                Vos informations
                            </h2>

                            <p>
                                Ces informations nous permettent de préparer votre commande.
                            </p>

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
                                placeholder="Votre nom complet"
                                value="<?= e($_POST['nom'] ?? '') ?>"
                                autocomplete="name"
                                required
                            >

                        </div>


                        <!-- TELEPHONE -->

                        <div class="checkout-field">

                            <label for="telephone">
                                Téléphone
                            </label>

                            <input
                                type="tel"
                                id="telephone"
                                name="telephone"
                                placeholder="77 000 00 00"
                                value="<?= e($_POST['telephone'] ?? '') ?>"
                                autocomplete="tel"
                                required
                            >

                        </div>


                        <!-- EMAIL -->

                        <div class="checkout-field">

                            <label for="email">
                                Adresse email
                            </label>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="exemple@email.com"
                                value="<?= e($_POST['email'] ?? '') ?>"
                                autocomplete="email"
                                required
                            >

                        </div>


                        <!-- ADRESSE -->

                        <div class="checkout-field checkout-field-full">

                            <label for="adresse">
                                Adresse de livraison
                            </label>

                            <textarea
                                id="adresse"
                                name="adresse"
                                rows="4"
                                placeholder="Quartier, rue, repère..."
                                autocomplete="street-address"
                                required
                            ><?= e($_POST['adresse'] ?? '') ?></textarea>

                        </div>

                    </div>

                </div>


                <!-- =================================================
                     MODE DE PAIEMENT
                ================================================= -->

                <div class="checkout-card">

                    <div class="checkout-card-header">

                        <div class="checkout-card-icon">

                            <i class="fa-solid fa-wallet"></i>

                        </div>

                        <div>

                            <h2>
                                Mode de paiement
                            </h2>

                            <p>
                                Choisissez comment vous souhaitez régler votre commande.
                            </p>

                        </div>

                    </div>


                    <div class="payment-options">


                        <!-- =================================================
                             WAVE
                        ================================================= -->

                        <label class="payment-option">

                            <input
                                type="radio"
                                name="paiement"
                                value="wave"
                                <?= ($_POST['paiement'] ?? 'wave') === 'wave'
                                    ? 'checked'
                                    : '' ?>
                                required
                            >

                            <div class="payment-option-content">

                                <div class="payment-option-logo wave-icone">

                                    <span>
                                       <img src="assets/images/wave-icon.png" alt="Wave" style="width: 42px; height: 42px; border-radius: 12px;">
                                      
                                    </span>

                                </div>

                                <div class="payment-option-text">

                                    <strong>
                                        Paiement avec Wave
                                    </strong>

                                    <span>
                                        Payez directement avec votre compte Wave.
                                    </span>

                                </div>

                                <div class="payment-option-check">

                                    <i class="fa-solid fa-check"></i>

                                </div>

                            </div>

                        </label>


                        <!-- =================================================
                             PAIEMENT LIVRAISON
                        ================================================= -->

                        <label class="payment-option">

                            <input
                                type="radio"
                                name="paiement"
                                value="livraison"
                                <?= ($_POST['paiement'] ?? '') === 'livraison'
                                    ? 'checked'
                                    : '' ?>
                            >

                            <div class="payment-option-content">

                                <div class="payment-option-logo delivery-logo">

                                    <i class="fa-solid fa-truck"></i>

                                </div>

                                <div class="payment-option-text">

                                    <strong>
                                        Paiement à la livraison
                                    </strong>

                                    <span>
                                        Payez en espèces lors de la réception de votre commande.
                                    </span>

                                </div>

                                <div class="payment-option-check">

                                    <i class="fa-solid fa-check"></i>

                                </div>

                            </div>

                        </label>

                    </div>


                    <!-- =================================================
                         SECURITE
                    ================================================= -->

                    <div class="checkout-security">

                        <i class="fa-solid fa-shield-halved"></i>

                        <span>
                            Vos informations sont protégées et votre paiement Wave est traité de manière sécurisée.
                        </span>

                    </div>

                </div>


                <!-- =================================================
                     BOUTON
                ================================================= -->

                <button
                    type="submit"
                    class="checkout-submit"
                >

                    <span class="button-wave">

                        <i class="fa-solid fa-wave-square"></i>

                        Payer avec Wave

                    </span>


                    <span class="button-delivery">

                        <i class="fa-solid fa-check"></i>

                        Confirmer la commande

                    </span>

                </button>


                <!-- =================================================
                     RETOUR PANIER
                ================================================= -->

                <a
                    href="panier.php"
                    class="checkout-back"
                >

                    <i class="fa-solid fa-arrow-left"></i>

                    Retour au panier

                </a>

            </div>


            <!-- =================================================
                 RESUME
            ================================================= -->

            <aside class="checkout-summary">

                <div class="checkout-card summary-card">


                    <div class="summary-title">

                        <h2>
                            Votre commande
                        </h2>

                        <span>

                            <?= count($produitsPanier) ?>

                            article<?= count($produitsPanier) > 1 ? 's' : '' ?>

                        </span>

                    </div>


                    <div class="summary-products">


                        <?php foreach ($produitsPanier as $produit): ?>

                            <?php

                            $quantite =
                                (int)(
                                    $_SESSION['panier'][
                                        $produit['id']
                                    ] ?? 0
                                );


                            $sousTotal =
                                (float)$produit['prix']
                                *
                                $quantite;

                            ?>


                            <div class="summary-product">


                                <div class="summary-product-image">

                                    <?php if (!empty($produit['image'])): ?>

                                        <img
                                            src="assets/images/<?= e($produit['image']) ?>"
                                            alt="<?= e($produit['nom']) ?>"
                                            loading="lazy"
                                        >

                                    <?php else: ?>

                                        <div class="summary-product-placeholder">

                                            <i class="fa-solid fa-image"></i>

                                        </div>

                                    <?php endif; ?>

                                </div>


                                <div class="summary-product-info">

                                    <strong>
                                        <?= e($produit['nom']) ?>
                                    </strong>

                                    <span>

                                        <?= $quantite ?>

                                        ×

                                        <?= formatPrix($produit['prix']) ?>

                                    </span>

                                </div>


                                <strong class="summary-product-price">

                                    <?= formatPrix($sousTotal) ?>

                                </strong>

                            </div>


                        <?php endforeach; ?>

                    </div>


                    <!-- =================================================
                         TOTAL
                    ================================================= -->

                    <div class="summary-total">

                        <span>
                            Total
                        </span>

                        <strong>
                            <?= formatPrix($totalPanier) ?>
                        </strong>

                    </div>


                    <!-- =================================================
                         NOTE
                    ================================================= -->

                    <div class="summary-note">

                        <i class="fa-solid fa-circle-info"></i>

                        <span>
                            La livraison sera organisée après confirmation de votre commande.
                        </span>

                    </div>

                </div>

            </aside>

        </form>


    <?php elseif ($etape === 'livraison'): ?>


        <!-- =================================================
             CONFIRMATION PAIEMENT LIVRAISON
        ================================================= -->

        <div class="checkout-result">


            <div class="result-icon delivery-result-icon">

                <i class="fa-solid fa-truck"></i>

            </div>


            <span class="result-eyebrow">
                COMMANDE CONFIRMÉE
            </span>


            <h1>
                Merci pour votre commande !
            </h1>


            <p>

                Votre commande

                <strong>
                    #<?= e($commande['id']) ?>
                </strong>

                a bien été enregistrée.

            </p>


            <p>

                Vous paierez

                <strong>
                    <?= formatPrix($commande['total']) ?>
                </strong>

                à la livraison.

            </p>


            <div class="result-reference">

                <span>
                    Référence
                </span>

                <strong>
                    <?= e($commande['reference']) ?>
                </strong>

            </div>


            <div class="result-actions">


                <a
                    href="index.php"
                    class="result-primary-button"
                >

                    <i class="fa-solid fa-house"></i>

                    Retour à l'accueil

                </a>


                <a
                    href="boutique.php"
                    class="result-secondary-button"
                >

                    Continuer mes achats

                </a>


            </div>

        </div>


    <?php elseif ($etape === 'succes'): ?>


        <!-- =================================================
             RETOUR WAVE
        ================================================= -->

        <div class="checkout-result">


            <?php if ($paiementConfirme): ?>


                <!-- =================================================
                     PAIEMENT CONFIRME
                ================================================= -->

                <div class="result-icon success-result-icon">

                    <i class="fa-solid fa-check"></i>

                </div>


                <span class="result-eyebrow">
                    PAIEMENT CONFIRMÉ
                </span>


                <h1>
                    Merci pour votre commande !
                </h1>


                <p>
                    Votre paiement Wave a été confirmé.
                </p>


                <p>

                    Votre commande

                    <strong>
                        #<?= e($commande['id']) ?>
                    </strong>

                    est maintenant enregistrée.

                </p>


                <div class="result-reference">

                    <span>
                        Référence
                    </span>

                    <strong>
                        <?= e($commande['reference']) ?>
                    </strong>

                </div>


                <?php if (!empty($commande['transaction_id'])): ?>

                    <div class="result-reference">

                        <span>
                            Transaction Wave
                        </span>

                        <strong>
                            <?= e($commande['transaction_id']) ?>
                        </strong>

                    </div>

                <?php endif; ?>


                <div class="result-actions">


                    <a
                        href="index.php"
                        class="result-primary-button"
                    >

                        <i class="fa-solid fa-house"></i>

                        Retour à l'accueil

                    </a>


                    <a
                        href="boutique.php"
                        class="result-secondary-button"
                    >

                        Continuer mes achats

                    </a>


                </div>


            <?php else: ?>


                <!-- =================================================
                     PAIEMENT EN ATTENTE
                ================================================= -->

                <div class="result-icon pending-result-icon">

                    <i class="fa-solid fa-clock"></i>

                </div>


                <span class="result-eyebrow">
                    PAIEMENT EN COURS
                </span>


                <h1>
                    Votre commande est enregistrée
                </h1>


                <p>

                    Votre commande

                    <strong>
                        #<?= e($commande['id']) ?>
                    </strong>

                    a bien été créée.

                </p>


                <p>
                    Nous attendons encore la confirmation du paiement Wave.
                </p>


                <div class="result-reference">

                    <span>
                        Référence
                    </span>

                    <strong>
                        <?= e($commande['reference']) ?>
                    </strong>

                </div>


                <div class="result-actions">


                    <a
                        href="index.php"
                        class="result-primary-button"
                    >

                        <i class="fa-solid fa-house"></i>

                        Retour à l'accueil

                    </a>


                    <a
                        href="boutique.php"
                        class="result-secondary-button"
                    >

                        Continuer mes achats

                    </a>


                </div>


            <?php endif; ?>

        </div>


    <?php elseif ($etape === 'erreur'): ?>


        <!-- =================================================
             ERREUR PAIEMENT
        ================================================= -->

        <div class="checkout-result">


            <div class="result-icon error-result-icon">

                <i class="fa-solid fa-xmark"></i>

            </div>


            <span class="result-eyebrow">
                PAIEMENT NON FINALISÉ
            </span>


            <h1>
                Le paiement n'a pas abouti
            </h1>


            <p>
                Votre commande a peut-être été créée, mais le paiement Wave n'a pas pu être finalisé.
            </p>


            <p>
                Vous pouvez revenir à votre panier et réessayer.
            </p>


            <?php if ($commandeId > 0): ?>

                <div class="result-reference">

                    <span>
                        Numéro de commande
                    </span>

                    <strong>
                        #<?= e($commandeId) ?>
                    </strong>

                </div>

            <?php endif; ?>


            <div class="result-actions">


                <a
                    href="panier.php"
                    class="result-primary-button"
                >

                    <i class="fa-solid fa-cart-shopping"></i>

                    Retour au panier

                </a>


                <a
                    href="index.php"
                    class="result-secondary-button"
                >

                    Retour à l'accueil

                </a>


            </div>

        </div>


    <?php endif; ?>

</div>


<!-- =========================================================
     STYLE CHECKOUT
========================================================= -->

<style>

/* =========================================================
   CHECKOUT GENERAL
========================================================= */

.checkout-page{
    max-width:1250px;
    margin:0 auto;
    padding:70px 30px 100px;
}

.checkout-header{
    text-align:center;
    margin-bottom:50px;
}

.checkout-eyebrow,
.result-eyebrow{
    display:block;
    margin-bottom:12px;
    color:#dc4e76;
    font-size:12px;
    font-weight:700;
    letter-spacing:2px;
}

.checkout-header h1{
    margin:0;
    color:#292929;
    font-size:38px;
    font-weight:700;
}

.checkout-header p{
    margin:12px auto 0;
    color:#777;
    font-size:15px;
}


/* =========================================================
   LAYOUT
========================================================= */

.checkout-layout{
    display:grid;
    grid-template-columns:minmax(0,1fr) 390px;
    gap:30px;
    align-items:start;
}

.checkout-main{
    min-width:0;
}

.checkout-summary{
    min-width:0;
}


/* =========================================================
   CARD
========================================================= */

.checkout-card{
    background:#fff;
    border:1px solid #f0e4e8;
    border-radius:22px;
    padding:30px;
    box-shadow:0 12px 35px rgba(70,30,45,.06);
    margin-bottom:25px;
}

.checkout-card-header{
    display:flex;
    align-items:center;
    gap:15px;
    margin-bottom:28px;
}

.checkout-card-icon{
    width:48px;
    height:48px;
    flex:none;
    display:flex;
    align-items:center;
    justify-content:center;
    border-radius:14px;
    background:#fdf0f4;
    color:#dc4e76;
    font-size:19px;
}

.checkout-card-header h2{
    margin:0 0 4px;
    color:#2b2b2b;
    font-size:20px;
}

.checkout-card-header p{
    margin:0;
    color:#888;
    font-size:13px;
}


/* =========================================================
   CHAMPS
========================================================= */

.checkout-fields{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:20px;
}

.checkout-field{
    display:flex;
    flex-direction:column;
    gap:8px;
}

.checkout-field-full{
    grid-column:1 / -1;
}

.checkout-field label{
    color:#333;
    font-size:13px;
    font-weight:600;
}

.checkout-field input,
.checkout-field textarea{
    width:100%;
    box-sizing:border-box;
    border:1px solid #eadfe3;
    border-radius:12px;
    padding:14px 15px;
    background:#fff;
    color:#333;
    font-family:inherit;
    font-size:14px;
    outline:none;
    transition:.2s ease;
}

.checkout-field textarea{
    resize:vertical;
    min-height:110px;
}

.checkout-field input:focus,
.checkout-field textarea:focus{
    border-color:#dc4e76;
    box-shadow:0 0 0 4px rgba(220,78,118,.08);
}


/* =========================================================
   PAIEMENT
========================================================= */

.payment-options{
    display:flex;
    flex-direction:column;
    gap:14px;
}

.payment-option{
    display:block;
    cursor:pointer;
}

.payment-option input{
    position:absolute;
    opacity:0;
    pointer-events:none;
}

.payment-option-content{
    display:flex;
    align-items:center;
    gap:15px;
    padding:18px;
    border:1.5px solid #eadfe3;
    border-radius:16px;
    background:#fff;
    transition:.2s ease;
}

.payment-option:hover .payment-option-content{
    border-color:#e9a7bb;
    transform:translateY(-1px);
}

.payment-option input:checked
+ .payment-option-content{
    border-color:#dc4e76;
    background:#fff8fa;
    box-shadow:0 5px 20px rgba(220,78,118,.08);
}

.payment-option-logo{
    width:48px;
    height:48px;
    flex:none;
    display:flex;
    align-items:center;
    justify-content:center;
    border-radius:14px;
}

.wave-logo{
    background:#19b5a5;
    color:#fff;
    font-size:22px;
    font-weight:800;
}

.delivery-logo{
    background:#fdf0f4;
    color:#dc4e76;
    font-size:19px;
}

.payment-option-text{
    flex:1;
    min-width:0;
}

.payment-option-text strong{
    display:block;
    margin-bottom:4px;
    color:#2d2d2d;
    font-size:14px;
}

.payment-option-text span{
    display:block;
    color:#888;
    font-size:12px;
    line-height:1.5;
}

.payment-option-check{
    width:22px;
    height:22px;
    flex:none;
    display:flex;
    align-items:center;
    justify-content:center;
    border:1px solid #ddd;
    border-radius:50%;
    color:transparent;
    font-size:10px;
}

.payment-option input:checked
+ .payment-option-content
.payment-option-check{
    border-color:#dc4e76;
    background:#dc4e76;
    color:#fff;
}


/* =========================================================
   SECURITE
========================================================= */

.checkout-security{
    display:flex;
    align-items:flex-start;
    gap:10px;
    margin-top:20px;
    padding:14px 15px;
    border-radius:12px;
    background:#faf7f8;
    color:#777;
    font-size:12px;
    line-height:1.5;
}

.checkout-security i{
    margin-top:2px;
    color:#dc4e76;
}


/* =========================================================
   BOUTON
========================================================= */

.checkout-submit{
    width:100%;
    min-height:55px;
    border:0;
    border-radius:14px;
    background:#dc4e76;
    color:#fff;
    cursor:pointer;
    font-family:inherit;
    font-size:15px;
    font-weight:700;
    box-shadow:0 10px 25px rgba(220,78,118,.2);
    transition:.2s ease;
}

.checkout-submit:hover{
    background:#f22b63;
    transform:translateY(-1px);
}

.button-wave{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
}

.button-delivery{
    display:none;
}

.checkout-main:has(
    input[name="paiement"][value="livraison"]:checked
) .button-wave{
    display:none;
}

.checkout-main:has(
    input[name="paiement"][value="livraison"]:checked
) .button-delivery{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
}

.checkout-back{
    display:flex;
    justify-content:center;
    align-items:center;
    gap:7px;
    margin-top:18px;
    color:#777;
    font-size:13px;
    text-decoration:none;
}

.checkout-back:hover{
    color:#dc4e76;
}


/* =========================================================
   RESUME
========================================================= */

.summary-card{
    position:sticky;
    top:25px;
}

.summary-title{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:15px;
    padding-bottom:20px;
    border-bottom:1px solid #f0e6e9;
}

.summary-title h2{
    margin:0;
    color:#2b2b2b;
    font-size:20px;
}

.summary-title span{
    color:#999;
    font-size:12px;
}

.summary-products{
    display:flex;
    flex-direction:column;
}

.summary-product{
    display:flex;
    align-items:center;
    gap:12px;
    padding:16px 0;
    border-bottom:1px solid #f4edef;
}

.summary-product-image{
    width:62px;
    height:62px;
    flex:none;
    overflow:hidden;
    border-radius:12px;
    background:#faf5f7;
}

.summary-product-image img{
    width:100%;
    height:100%;
    object-fit:cover;
}

.summary-product-placeholder{
    width:100%;
    height:100%;
    display:flex;
    align-items:center;
    justify-content:center;
    color:#ccc;
}

.summary-product-info{
    flex:1;
    min-width:0;
}

.summary-product-info strong{
    display:block;
    overflow:hidden;
    color:#333;
    font-size:12px;
    line-height:1.4;
    text-overflow:ellipsis;
    white-space:nowrap;
}

.summary-product-info span{
    display:block;
    margin-top:4px;
    color:#999;
    font-size:11px;
}

.summary-product-price{
    flex:none;
    color:#333;
    font-size:12px;
}

.summary-total{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:15px;
    padding-top:22px;
}

.summary-total span{
    color:#555;
    font-size:14px;
}

.summary-total strong{
    color:#dc4e76;
    font-size:21px;
}

.summary-note{
    display:flex;
    gap:9px;
    margin-top:20px;
    padding-top:18px;
    border-top:1px solid #f0e6e9;
    color:#888;
    font-size:11px;
    line-height:1.5;
}

.summary-note i{
    color:#dc4e76;
    margin-top:2px;
}


/* =========================================================
   ERREUR FORMULAIRE
========================================================= */

.checkout-error{
    display:flex;
    align-items:center;
    gap:10px;
    margin:0 auto 25px;
    max-width:850px;
    padding:15px 18px;
    border-radius:13px;
    background:#fff1f1;
    border:1px solid #ffd6d6;
    color:#c54848;
    font-size:13px;
}


/* =========================================================
   RESULTAT
========================================================= */

.checkout-result{
    max-width:700px;
    margin:30px auto 0;
    padding:55px 35px;
    text-align:center;
    background:#fff;
    border:1px solid #f0e4e8;
    border-radius:25px;
    box-shadow:0 15px 45px rgba(70,30,45,.07);
}

.result-icon{
    width:78px;
    height:78px;
    display:flex;
    align-items:center;
    justify-content:center;
    margin:0 auto 22px;
    border-radius:50%;
    font-size:30px;
}

.success-result-icon{
    background:#eafaf4;
    color:#20a875;
}

.delivery-result-icon{
    background:#fdf0f4;
    color:#dc4e76;
}

.pending-result-icon{
    background:#fff8e8;
    color:#d59624;
}

.error-result-icon{
    background:#fff0f0;
    color:#d94b4b;
}

.checkout-result h1{
    margin:0 0 15px;
    color:#2b2b2b;
    font-size:31px;
}

.checkout-result p{
    max-width:520px;
    margin:8px auto;
    color:#777;
    font-size:14px;
    line-height:1.6;
}

.checkout-result p strong{
    color:#333;
}

.result-reference{
    display:flex;
    flex-direction:column;
    gap:5px;
    margin:25px auto 0;
    padding:15px 20px;
    max-width:400px;
    border-radius:12px;
    background:#faf7f8;
}

.result-reference span{
    color:#999;
    font-size:11px;
}

.result-reference strong{
    color:#333;
    font-size:13px;
    word-break:break-word;
}

.result-actions{
    display:flex;
    justify-content:center;
    flex-wrap:wrap;
    gap:12px;
    margin-top:30px;
}

.result-primary-button,
.result-secondary-button{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    min-height:48px;
    padding:0 22px;
    border-radius:12px;
    text-decoration:none;
    font-size:13px;
    font-weight:600;
}

.result-primary-button{
    background:#dc4e76;
    color:#fff;
}

.result-primary-button:hover{
    background:#f22b63;
}

.result-secondary-button{
    border:1px solid #eadfe3;
    color:#555;
    background:#fff;
}

.result-secondary-button:hover{
    border-color:#dc4e76;
    color:#dc4e76;
}


/* =========================================================
   TABLETTE
========================================================= */

@media(max-width:1000px){

    .checkout-layout{
        grid-template-columns:1fr;
    }

    .checkout-summary{
        order:-1;
    }

    .summary-card{
        position:static;
    }
}


/* =========================================================
   MOBILE
========================================================= */

@media(max-width:650px){

    .checkout-page{
        padding:45px 15px 70px;
    }

    .checkout-header{
        margin-bottom:30px;
    }

    .checkout-header h1{
        font-size:29px;
    }

    .checkout-card{
        padding:22px 18px;
        border-radius:18px;
    }

    .checkout-fields{
        grid-template-columns:1fr;
        gap:16px;
    }

    .checkout-field-full{
        grid-column:auto;
    }

    .checkout-card-header{
        align-items:flex-start;
    }

    .checkout-card-header h2{
        font-size:18px;
    }

    .checkout-card-header p{
        font-size:12px;
    }

    .payment-option-content{
        padding:14px;
    }

    .payment-option-logo{
        width:43px;
        height:43px;
    }

    .payment-option-text span{
        font-size:11px;
    }

    .checkout-result{
        padding:40px 20px;
    }

    .checkout-result h1{
        font-size:26px;
    }
}


/* =========================================================
   PETIT MOBILE
========================================================= */

@media(max-width:420px){

    .checkout-page{
        padding-left:12px;
        padding-right:12px;
    }

    .checkout-header h1{
        font-size:25px;
    }

    .checkout-card{
        padding:18px 15px;
    }

    .payment-option-content{
        gap:10px;
    }

    .payment-option-logo{
        width:40px;
        height:40px;
        border-radius:11px;
    }

    .payment-option-text strong{
        font-size:12px;
    }

    .payment-option-text span{
        font-size:10px;
    }

    .summary-product-image{
        width:54px;
        height:54px;
    }

    .summary-product-price{
        font-size:11px;
    }

}

</style>