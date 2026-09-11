<?php

session_start();

require '../config/database.php';

require 'auth.php';


/* ==============================
   RÉCUPÉRER L'ID
============================== */

$id = $_GET['id'] ?? 0;

if (!is_numeric($id) || $id <= 0) {

    header("Location: commandes.php");
    exit;
}


/* ==============================
   RÉCUPÉRER LA COMMANDE
============================== */

$stmt = $pdo->prepare("
    SELECT
        commandes.*,
        clients.nom,
        clients.telephone,
        clients.email,
        clients.adresse

    FROM commandes

    LEFT JOIN clients
        ON commandes.client_id = clients.id

    WHERE commandes.id = ?
");

$stmt->execute([$id]);

$commande = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$commande) {

    header("Location: commandes.php");
    exit;
}


/* ==============================
   RÉCUPÉRER LES PRODUITS
============================== */

$stmt = $pdo->prepare("
    SELECT
        commande_details.*,
        produits.nom,
        produits.image

    FROM commande_details

    INNER JOIN produits
        ON commande_details.produit_id = produits.id

    WHERE commande_details.commande_id = ?
");

$stmt->execute([$id]);

$details = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* ==============================
   MODE DE PAIEMENT
============================== */

$mode_paiement =
    $commande['mode_paiement'];

if ($mode_paiement === 'orange_money') {

    $mode_paiement = 'Orange Money';

} elseif ($mode_paiement === 'paypal') {

    $mode_paiement = 'PayPal';

} elseif ($mode_paiement === 'carte') {

    $mode_paiement = 'Carte bancaire';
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
        Commande #<?= htmlspecialchars($commande['id']); ?>
    </title>

    <link
        rel="stylesheet"
        href="admin.css"
    >

</head>

<body>

<div class="admin-container">


    <!-- SIDEBAR -->

    <aside class="admin-sidebar">

        <h2>
            GlowCare
        </h2>

        <p class="admin-subtitle">
            Administration
        </p>

        <nav>

            <a href="index.php">
                🏠 Tableau de bord
            </a>

            <a
                href="commandes.php"
                class="active"
            >
                📦 Commandes
            </a>
            <a href="produits.php">  🛍️ Produits</a>
            <a href="categories.php"> 🗂️ Catégories</a>
            <a href="clients.php">👥 Clients</a>
            <a href="paiements.php">💳 Paiements</a>



            <a href="../boutique.php">
                🛍️ Voir la boutique
            </a>

        </nav>

    </aside>


    <!-- CONTENU -->

    <main class="admin-main">


        <div class="admin-header">

            <div>

                <h1>
                    Commande
                    #<?= htmlspecialchars(
                        $commande['id']
                    ); ?>
                </h1>

                <p>
                    Détails de la commande
                </p>

            </div>


            <a
                href="commandes.php"
                class="back-button"
            >
                ← Retour aux commandes
            </a>

        </div>


        <!-- INFORMATIONS CLIENT -->

        <div class="detail-grid">


            <div class="detail-card">

                <h2>
                    👤 Client
                </h2>

                <p>

                    <strong>
                        Nom :
                    </strong>

                    <?= htmlspecialchars(
                        $commande['nom']
                        ?? '-'
                    ); ?>

                </p>


                <p>

                    <strong>
                        Téléphone :
                    </strong>

                    <?= htmlspecialchars(
                        $commande['telephone']
                        ?? '-'
                    ); ?>

                </p>


                <p>

                    <strong>
                        Email :
                    </strong>

                    <?= htmlspecialchars(
                        $commande['email']
                        ?? '-'
                    ); ?>

                </p>


                <p>

                    <strong>
                        Adresse :
                    </strong>

                    <?= htmlspecialchars(
                        $commande['adresse']
                        ?? '-'
                    ); ?>

                </p>

            </div>


            <!-- INFORMATIONS COMMANDE -->

            <div class="detail-card">

                <h2>
                    📦 Commande
                </h2>

                <p>

                    <strong>
                        Numéro :
                    </strong>

                    #<?= htmlspecialchars(
                        $commande['id']
                    ); ?>

                </p>


                <p>

                    <strong>
                        Date :
                    </strong>

                    <?= date(
                        'd/m/Y H:i',
                        strtotime(
                            $commande['created_at']
                        )
                    ); ?>

                </p>


                <p>

                    <strong>
                        Paiement :
                    </strong>

                    <?= htmlspecialchars(
                        $mode_paiement
                    ); ?>

                </p>


                <p>

                    <strong>
                        Statut :
                    </strong>

                    <span class="status-badge">

                        <?= htmlspecialchars(
                            $commande['statut']
                        ); ?>

                    </span>

                </p>

            </div>

        </div>


        <!-- PRODUITS -->

        <div class="admin-section">

            <h2>
                🛍️ Produits commandés
            </h2>


            <div class="order-products">


                <?php foreach ($details as $detail): ?>

                    <?php

                    $sous_total =
                        $detail['prix']
                        * $detail['quantite'];

                    ?>


                    <div class="order-product">


                        <img
                            src="../assets/images/<?= htmlspecialchars(
                                $detail['image']
                            ); ?>"
                            alt="<?= htmlspecialchars(
                                $detail['nom']
                            ); ?>"
                        >


                        <div class="order-product-info">

                            <h3>
                                <?= htmlspecialchars(
                                    $detail['nom']
                                ); ?>
                            </h3>

                            <p>
                                Prix unitaire :
                                <?= number_format(
                                    $detail['prix'],
                                    0,
                                    ',',
                                    ' '
                                ); ?>
                                FCFA
                            </p>

                            <p>
                                Quantité :
                                <?= htmlspecialchars(
                                    $detail['quantite']
                                ); ?>
                            </p>

                        </div>


                        <strong>

                            <?= number_format(
                                $sous_total,
                                0,
                                ',',
                                ' '
                            ); ?>

                            FCFA

                        </strong>


                    </div>


                <?php endforeach; ?>


            </div>


            <!-- TOTAL -->

            <div class="order-total">

                <span>
                    Total de la commande
                </span>

                <strong>

                    <?= number_format(
                        $commande['total'],
                        0,
                        ',',
                        ' '
                    ); ?>

                    FCFA

                </strong>

            </div>


        </div>


    </main>

</div>

</body>

</html>