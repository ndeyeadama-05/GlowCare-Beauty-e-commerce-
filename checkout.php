<?php

session_start();

require 'config/database.php';

$etape = $_GET['etape'] ?? 'informations';
$erreurs = [];


/* ==============================
   PAGE SUCCÈS
============================== */

if ($etape === 'succes') {

    $commande_id = $_SESSION['commande_id'] ?? null;

    include 'includes/header.php';

    ?>

    <link rel="stylesheet" href="/assets/css/style.css">

    <section class="checkout-page">

        <h1>Finaliser ma commande</h1>

        <div class="checkout-container">

            <div class="checkout-form">

                <h2>Commande confirmée 🎉</h2>

                <p>
                    Merci pour votre commande !
                </p>

                <?php if ($commande_id): ?>

                    <p>
                        Votre numéro de commande est :
                        <strong>
                            #<?= htmlspecialchars($commande_id); ?>
                        </strong>
                    </p>

                <?php endif; ?>

                <p>
                    Votre commande est actuellement
                    <strong>en attente de paiement.</strong>
                </p>

                <a
                    href="boutique.php"
                    class="checkout-submit"
                >
                    Retour à la boutique
                </a>

            </div>

        </div>

    </section>

    <?php

    include 'includes/footer.php';

    exit;
}


/* ==============================
   VÉRIFIER LE PANIER
============================== */

if (!isset($_SESSION['panier']) || empty($_SESSION['panier'])) {

    header("Location: panier.php");
    exit;
}


/* ==============================
   RÉCUPÉRER LES PRODUITS
============================== */

$ids = array_keys($_SESSION['panier']);

$placeholders = implode(
    ',',
    array_fill(0, count($ids), '?')
);

$stmt = $pdo->prepare("
    SELECT *
    FROM produits
    WHERE id IN ($placeholders)
");

$stmt->execute($ids);

$produits_panier = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* ==============================
   CALCUL DU TOTAL
============================== */

$total_panier = 0;

foreach ($produits_panier as $produit) {

    $id = $produit['id'];

    $quantite = $_SESSION['panier'][$id];

    $total_panier += $produit['prix'] * $quantite;
}


/* ==============================
   TRAITEMENT DES FORMULAIRES
============================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';


    /* ==============================
       CHOIX DU PAIEMENT
    ============================== */

    if ($action === 'paiement') {

        $paiement = $_POST['paiement'] ?? '';

        if (!in_array($paiement, [
            'orange_money',
            'paypal',
            'carte'
        ])) {

            $erreurs[] = "Veuillez choisir un mode de paiement.";

        } else {

            $_SESSION['paiement'] = $paiement;

            header("Location: checkout.php?etape=confirmation");
            exit;
        }
    }


    /* ==============================
       CONFIRMATION DE LA COMMANDE
    ============================== */

    elseif ($action === 'confirmer') {

        if (
            !isset($_SESSION['client']) ||
            !isset($_SESSION['paiement'])
        ) {

            header("Location: checkout.php");
            exit;
        }

        try {

            $pdo->beginTransaction();


            /* ==============================
               CLIENT
            ============================== */

            $client = $_SESSION['client'];

            $stmtClient = $pdo->prepare("
                INSERT INTO clients
                (nom, telephone, email, adresse)
                VALUES (?, ?, ?, ?)
            ");

            $stmtClient->execute([
                $client['nom'],
                $client['telephone'],
                $client['email'],
                $client['adresse'] . ' - ' . $client['ville']
            ]);

            $client_id = $pdo->lastInsertId();


            /* ==============================
               COMMANDE
            ============================== */

            $paiement = $_SESSION['paiement'];

            $stmtCommande = $pdo->prepare("
                INSERT INTO commandes
                (client_id, total, statut, mode_paiement)
                VALUES (?, ?, ?, ?)
            ");

            $stmtCommande->execute([
                $client_id,
                $total_panier,
                'En attente',
                $paiement
            ]);

            $commande_id = $pdo->lastInsertId();


            /* ==============================
               DÉTAILS DE LA COMMANDE
            ============================== */

            $stmtDetail = $pdo->prepare("
                INSERT INTO commande_details
                (commande_id, produit_id, quantite, prix)
                VALUES (?, ?, ?, ?)
            ");

            foreach ($produits_panier as $produit) {

                $quantite = $_SESSION['panier'][$produit['id']];

                $stmtDetail->execute([
                    $commande_id,
                    $produit['id'],
                    $quantite,
                    $produit['prix']
                ]);
            }


            /* ==============================
               PAIEMENT
            ============================== */

            $stmtPaiement = $pdo->prepare("
                INSERT INTO paiements
                (commande_id, montant, methode, statut)
                VALUES (?, ?, ?, ?)
            ");

            $stmtPaiement->execute([
                $commande_id,
                $total_panier,
                $paiement,
                'En attente'
            ]);


            /* ==============================
               VALIDER LA TRANSACTION
            ============================== */

            $pdo->commit();


            $_SESSION['commande_id'] = $commande_id;


            /* ==============================
               VIDER LE PANIER
            ============================== */

            unset($_SESSION['panier']);
            unset($_SESSION['client']);
            unset($_SESSION['paiement']);


            header("Location: checkout.php?etape=succes");
            exit;

        } catch (Exception $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $erreurs[] = "Une erreur est survenue lors de la validation de votre commande.";
        }
    }


    /* ==============================
       INFORMATIONS CLIENT
    ============================== */

    else {

        $nom = trim($_POST['nom'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $adresse = trim($_POST['adresse'] ?? '');
        $ville = trim($_POST['ville'] ?? '');


        if ($nom === '') {
            $erreurs[] = "Veuillez saisir votre nom complet.";
        }

        if ($telephone === '') {
            $erreurs[] = "Veuillez saisir votre numéro de téléphone.";
        }

        if ($email === '') {
            $erreurs[] = "Veuillez saisir votre adresse email.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = "Veuillez saisir une adresse email valide.";
        }

        if ($adresse === '') {
            $erreurs[] = "Veuillez saisir votre adresse de livraison.";
        }

        if ($ville === '') {
            $erreurs[] = "Veuillez saisir votre ville.";
        }


        if (empty($erreurs)) {

            $_SESSION['client'] = [
                'nom' => $nom,
                'telephone' => $telephone,
                'email' => $email,
                'adresse' => $adresse,
                'ville' => $ville
            ];

            header("Location: checkout.php?etape=paiement");
            exit;
        }
    }
}


include 'includes/header.php';

?>

<link rel="stylesheet" href="/assets/css/style.css">

<section class="checkout-page">

    <h1>Finaliser ma commande</h1>


    <?php if (!empty($erreurs)): ?>

        <div class="checkout-errors">

            <?php foreach ($erreurs as $erreur): ?>

                <p>
                    <?= htmlspecialchars($erreur); ?>
                </p>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>


    <div class="checkout-container">


        <!-- =========================================
             ÉTAPE 1 : INFORMATIONS
        ========================================== -->

        <?php if ($etape === 'informations'): ?>

            <div class="checkout-form">

                <h2>Vos informations</h2>

                <form action="checkout.php" method="POST">

                    <div class="form-group">

                        <label for="nom">
                            Nom complet
                        </label>

                        <input
                            type="text"
                            id="nom"
                            name="nom"
                            placeholder="Votre nom complet"
                            value="<?= htmlspecialchars(
                                $_POST['nom']
                                ?? $_SESSION['client']['nom']
                                ?? ''
                            ); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="telephone">
                            Téléphone
                        </label>

                        <input
                            type="tel"
                            id="telephone"
                            name="telephone"
                            placeholder="+221 77 000 00 00"
                            value="<?= htmlspecialchars(
                                $_POST['telephone']
                                ?? $_SESSION['client']['telephone']
                                ?? ''
                            ); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="email">
                            Email
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="votre@email.com"
                            value="<?= htmlspecialchars(
                                $_POST['email']
                                ?? $_SESSION['client']['email']
                                ?? ''
                            ); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="adresse">
                            Adresse de livraison
                        </label>

                        <textarea
                            id="adresse"
                            name="adresse"
                            placeholder="Votre adresse de livraison"
                            rows="4"
                            required
                        ><?= htmlspecialchars(
                            $_POST['adresse']
                            ?? $_SESSION['client']['adresse']
                            ?? ''
                        ); ?></textarea>

                    </div>


                    <div class="form-group">

                        <label for="ville">
                            Ville
                        </label>

                        <input
                            type="text"
                            id="ville"
                            name="ville"
                            placeholder="Dakar"
                            value="<?= htmlspecialchars(
                                $_POST['ville']
                                ?? $_SESSION['client']['ville']
                                ?? ''
                            ); ?>"
                            required
                        >

                    </div>


                    <button
                        type="submit"
                        class="checkout-submit"
                    >
                        Continuer
                    </button>

                </form>

            </div>


        <!-- =========================================
             ÉTAPE 2 : PAIEMENT
        ========================================== -->

        <?php elseif ($etape === 'paiement'): ?>

            <div class="checkout-form">

                <h2>Mode de paiement</h2>

                <p>
                    Choisissez votre moyen de paiement.
                </p>

                <form
                    action="checkout.php?etape=paiement"
                    method="POST"
                >

                    <input
                        type="hidden"
                        name="action"
                        value="paiement"
                    >

                    <div class="payment-options">

                        <label class="payment-option">

                            <input
                                type="radio"
                                name="paiement"
                                value="orange_money"
                                required
                            >

                            <span>
                                Orange Money
                            </span>

                        </label>


                        <label class="payment-option">

                            <input
                                type="radio"
                                name="paiement"
                                value="paypal"
                            >

                            <span>
                                PayPal
                            </span>

                        </label>


                        <label class="payment-option">

                            <input
                                type="radio"
                                name="paiement"
                                value="carte"
                            >

                            <span>
                                Carte bancaire
                            </span>

                        </label>

                    </div>


                    <button
                        type="submit"
                        class="checkout-submit"
                    >
                        Continuer vers le paiement
                    </button>

                </form>

            </div>


        <!-- =========================================
             ÉTAPE 3 : CONFIRMATION
        ========================================== -->

        <?php elseif ($etape === 'confirmation'): ?>

            <div class="checkout-form">

                <h2>Confirmation de commande</h2>

                <p>
                    Vérifiez votre mode de paiement avant de confirmer votre commande.
                </p>


                <div class="payment-option">

                    <span>

                        Mode de paiement :

                        <?php

                        if (
                            ($_SESSION['paiement'] ?? '') ===
                            'orange_money'
                        ) {

                            echo 'Orange Money';

                        } elseif (
                            ($_SESSION['paiement'] ?? '') ===
                            'paypal'
                        ) {

                            echo 'PayPal';

                        } else {

                            echo 'Carte bancaire';
                        }

                        ?>

                    </span>

                </div>


                <form
                    action="checkout.php?etape=confirmation"
                    method="POST"
                >

                    <input
                        type="hidden"
                        name="action"
                        value="confirmer"
                    >

                    <button
                        type="submit"
                        class="checkout-submit"
                    >
                        Confirmer la commande
                    </button>

                </form>

            </div>

        <?php endif; ?>


        <!-- =========================================
             RÉCAPITULATIF
        ========================================== -->

        <div class="checkout-summary">

            <h2>Récapitulatif</h2>


            <?php foreach ($produits_panier as $produit): ?>

                <?php

                $id = $produit['id'];

                $quantite = $_SESSION['panier'][$id];

                $total_produit =
                    $produit['prix'] * $quantite;

                ?>


                <div class="checkout-product">

                    <img
                        src="assets/images/<?= htmlspecialchars(
                            $produit['image']
                        ); ?>"
                        alt="<?= htmlspecialchars(
                            $produit['nom']
                        ); ?>"
                    >


                    <div class="checkout-product-info">

                        <h3>
                            <?= htmlspecialchars(
                                $produit['nom']
                            ); ?>
                        </h3>

                        <p>
                            Quantité :
                            <?= $quantite; ?>
                        </p>

                        <strong>

                            <?= number_format(
                                $total_produit,
                                0,
                                ',',
                                ' '
                            ); ?>

                            FCFA

                        </strong>

                    </div>

                </div>

            <?php endforeach; ?>


            <div class="checkout-total">

                <span>
                    Total
                </span>

                <strong>

                    <?= number_format(
                        $total_panier,
                        0,
                        ',',
                        ' '
                    ); ?>

                    FCFA

                </strong>

            </div>

        </div>


    </div>

</section>


<?php include 'includes/footer.php'; ?>