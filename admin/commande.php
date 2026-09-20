<?php

session_start();

require '../config/database.php';
require 'auth.php';


/* =========================================================
   CONFIGURATION
========================================================= */

$pageTitle = "Détail de la commande";


/* =========================================================
   RÉCUPÉRER L'ID
========================================================= */

$id = $_GET['id'] ?? 0;

if (!is_numeric($id) || (int) $id <= 0) {

    header("Location: commandes.php");
    exit;
}

$id = (int) $id;


/* =========================================================
   RÉCUPÉRER LA COMMANDE
========================================================= */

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

    LIMIT 1
");

$stmt->execute([$id]);

$commande = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$commande) {

    header("Location: commandes.php");
    exit;
}


/* =========================================================
   RÉCUPÉRER LES PRODUITS
========================================================= */

$stmt = $pdo->prepare("
    SELECT
        commande_details.*,

        produits.nom,
        produits.image

    FROM commande_details

    INNER JOIN produits
        ON commande_details.produit_id = produits.id

    WHERE commande_details.commande_id = ?

    ORDER BY commande_details.id ASC
");

$stmt->execute([$id]);

$details = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   MODE DE PAIEMENT
========================================================= */

$modePaiementBrut = $commande['mode_paiement'] ?? '';

switch ($modePaiementBrut) {

    case 'wave':

        $modePaiement = 'Wave';
        $iconePaiement = 'fa-mobile-screen-button';

        break;


    case 'livraison':
    case 'paiement_livraison':
    case 'paiement_a_la_livraison':

        $modePaiement = 'Paiement à la livraison';
        $iconePaiement = 'fa-truck';

        break;


    default:

        $modePaiement = $modePaiementBrut ?: 'Non renseigné';
        $iconePaiement = 'fa-wallet';

        break;
}


/* =========================================================
   STATUT
========================================================= */

$statut = $commande['statut'] ?? 'En attente';

switch ($statut) {

    case 'Payée':
        $classeStatut = 'status-success';
        $iconeStatut = 'fa-circle-check';
        break;

    case 'Expédiée':
        $classeStatut = 'status-info';
        $iconeStatut = 'fa-truck-fast';
        break;

    case 'Livrée':
        $classeStatut = 'status-success';
        $iconeStatut = 'fa-box-open';
        break;

    case 'Annulée':
        $classeStatut = 'status-danger';
        $iconeStatut = 'fa-circle-xmark';
        break;

    case 'En attente':
    default:
        $classeStatut = 'status-warning';
        $iconeStatut = 'fa-clock';
        break;
}


/* =========================================================
   CALCULS
========================================================= */

$totalProduits = 0;
$totalQuantites = 0;

foreach ($details as $detail) {

    $quantite = (int) ($detail['quantite'] ?? 0);
    $prix = (float) ($detail['prix'] ?? 0);

    $totalProduits++;
    $totalQuantites += $quantite;
}


/* =========================================================
   INITIALISATION CLIENT
========================================================= */

$clientNom = $commande['nom'] ?? 'Client inconnu';

$premiereLettre = mb_strtoupper(
    mb_substr(
        trim($clientNom),
        0,
        1
    )
);

if ($premiereLettre === '') {
    $premiereLettre = 'C';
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
        Commande #<?= $id; ?> — GlowCare Beauty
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


<body>

<div class="admin-container">


    <!-- =====================================================
         SIDEBAR
    ====================================================== -->

    <?php require __DIR__ . '/includes/sidebar.php'; ?>


    <!-- =====================================================
         CONTENU PRINCIPAL
    ====================================================== -->

    <main class="admin-main">


        <?php require __DIR__ . '/includes/topbar.php'; ?>


        <section class="admin-content">


            <!-- =================================================
                 EN-TÊTE
            ================================================== -->

            <div class="dashboard-welcome">

                <div class="dashboard-welcome-content">

                    <span class="dashboard-welcome-badge">

                        <i class="fa-solid fa-receipt"></i>

                        Commande #<?= $id; ?>

                    </span>


                    <h1>
                        Détail de la commande
                    </h1>


                    <p>
                        Retrouvez toutes les informations concernant
                        cette commande, la cliente et les produits achetés.
                    </p>


                    <a
                            href="commandes.php"
                            class="admin-btn admin-btn-light"
                        >

                            <i class="fa-solid fa-arrow-left"></i>

                            Retour aux commandes

                        </a>


                </div>

            </div>


            <!-- =================================================
                 RÉSUMÉ RAPIDE
            ================================================== -->

            <div class="dashboard-stats">


                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon">

                        <i class="fa-solid fa-bag-shopping"></i>

                    </div>

                    <div class="dashboard-stat-content">

                        <span>
                            Commande
                        </span>

                        <strong>
                            #<?= $id; ?>
                        </strong>

                        <small>
                            Numéro de commande
                        </small>

                    </div>

                </div>


                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon">

                        <i class="fa-solid fa-boxes-stacked"></i>

                    </div>

                    <div class="dashboard-stat-content">

                        <span>
                            Produits
                        </span>

                        <strong>
                            <?= $totalProduits; ?>
                        </strong>

                        <small>
                            Produit<?= $totalProduits > 1 ? 's' : ''; ?>
                        </small>

                    </div>

                </div>


                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon">

                        <i class="fa-solid fa-layer-group"></i>

                    </div>

                    <div class="dashboard-stat-content">

                        <span>
                            Quantités
                        </span>

                        <strong>
                            <?= $totalQuantites; ?>
                        </strong>

                        <small>
                            Article<?= $totalQuantites > 1 ? 's' : ''; ?>
                        </small>

                    </div>

                </div>


                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon">

                        <i class="fa-solid fa-wallet"></i>

                    </div>

                    <div class="dashboard-stat-content">

                        <span>
                            Total
                        </span>

                        <strong>

                            <?= number_format(
                                (float) $commande['total'],
                                0,
                                ',',
                                ' '
                            ); ?>

                            FCFA

                        </strong>

                        <small>
                            Montant de la commande
                        </small>

                    </div>

                </div>

            </div>


            <!-- =================================================
                 INFORMATIONS CLIENT + COMMANDE
            ================================================== -->

            <div class="admin-form-grid">


                <!-- =================================================
                     CLIENT
                ================================================== -->

                <section class="admin-section">

                    <div class="admin-section-header">

                        <div>

                            <span class="admin-section-kicker">
                                Cliente
                            </span>

                            <h2>
                                Informations client
                            </h2>

                            <p>
                                Coordonnées de la personne ayant passé
                                la commande.
                            </p>

                        </div>


                        <div class="admin-section-icon">

                            <i class="fa-solid fa-user"></i>

                        </div>

                    </div>


                    <div class="admin-info-grid">


                        <div class="admin-info-item">

                            <div class="admin-info-item-icon">

                                <i class="fa-solid fa-user"></i>

                            </div>

                            <div>

                                <span>
                                    Nom
                                </span>

                                <strong>
                                    <?= htmlspecialchars(
                                        $clientNom
                                    ); ?>
                                </strong>

                            </div>

                        </div>


                        <div class="admin-info-item">

                            <div class="admin-info-item-icon">

                                <i class="fa-solid fa-phone"></i>

                            </div>

                            <div>

                                <span>
                                    Téléphone
                                </span>

                                <strong>

                                    <?= htmlspecialchars(
                                        $commande['telephone']
                                            ?? '-'
                                    ); ?>

                                </strong>

                            </div>

                        </div>


                        <div class="admin-info-item">

                            <div class="admin-info-item-icon">

                                <i class="fa-solid fa-envelope"></i>

                            </div>

                            <div>

                                <span>
                                    Email
                                </span>

                                <strong>

                                    <?= htmlspecialchars(
                                        $commande['email']
                                            ?? '-'
                                    ); ?>

                                </strong>

                            </div>

                        </div>


                        <div class="admin-info-item">

                            <div class="admin-info-item-icon">

                                <i class="fa-solid fa-location-dot"></i>

                            </div>

                            <div>

                                <span>
                                    Adresse
                                </span>

                                <strong>

                                    <?= htmlspecialchars(
                                        $commande['adresse']
                                            ?? '-'
                                    ); ?>

                                </strong>

                            </div>

                        </div>


                    </div>

                </section>


                <!-- =================================================
                     COMMANDE
                ================================================== -->

                <section class="admin-section">

                    <div class="admin-section-header">

                        <div>

                            <span class="admin-section-kicker">
                                Informations
                            </span>

                            <h2>
                                Résumé de la commande
                            </h2>

                            <p>
                                Informations principales de la vente.
                            </p>

                        </div>


                        <div class="admin-section-icon">

                            <i class="fa-solid fa-receipt"></i>

                        </div>

                    </div>


                    <div class="admin-info-grid">


                        <div class="admin-info-item">

                            <div class="admin-info-item-icon">

                                <i class="fa-solid fa-hashtag"></i>

                            </div>

                            <div>

                                <span>
                                    Numéro
                                </span>

                                <strong>
                                    #<?= $id; ?>
                                </strong>

                            </div>

                        </div>


                        <div class="admin-info-item">

                            <div class="admin-info-item-icon">

                                <i class="fa-solid fa-calendar"></i>

                            </div>

                            <div>

                                <span>
                                    Date
                                </span>

                                <strong>

                                    <?= date(
                                        'd/m/Y',
                                        strtotime(
                                            $commande['created_at']
                                        )
                                    ); ?>

                                </strong>

                            </div>

                        </div>


                        <div class="admin-info-item">

                            <div class="admin-info-item-icon">

                                <i class="fa-solid <?= $iconePaiement; ?>"></i>

                            </div>

                            <div>

                                <span>
                                    Paiement
                                </span>

                                <strong>
                                    <?= htmlspecialchars(
                                        $modePaiement
                                    ); ?>
                                </strong>

                            </div>

                        </div>


                        <div class="admin-info-item">

                            <div class="admin-info-item-icon">

                                <i class="fa-solid fa-clock"></i>

                            </div>

                            <div>

                                <span>
                                    Heure
                                </span>

                                <strong>

                                    <?= date(
                                        'H:i',
                                        strtotime(
                                            $commande['created_at']
                                        )
                                    ); ?>

                                </strong>

                            </div>

                        </div>


                    </div>


                    <!-- STATUT -->

                    <div class="admin-info-box order-status-box">

                        <div class="admin-info-icon">

                            <i class="fa-solid <?= $iconeStatut; ?>"></i>

                        </div>

                        <div>

                            <span>
                                Statut actuel
                            </span>

                            <div>

                                <span
                                    class="admin-status <?= $classeStatut; ?>"
                                >

                                    <i class="fa-solid <?= $iconeStatut; ?>"></i>

                                    <?= htmlspecialchars($statut); ?>

                                </span>

                            </div>

                        </div>

                    </div>

                </section>


            </div>


            <!-- =================================================
                 PRODUITS
            ================================================== -->

            <section class="admin-section">


                <div class="admin-section-header">

                    <div>

                        <span class="admin-section-kicker">
                            Articles
                        </span>

                        <h2>
                            Produits commandés
                        </h2>

                        <p>
                            Détail des produits présents dans cette commande.
                        </p>

                    </div>


                    <div class="admin-section-icon">

                        <i class="fa-solid fa-cart-shopping"></i>

                    </div>

                </div>


                <?php if (empty($details)): ?>


                    <div class="admin-empty-state">

                        <div class="admin-empty-icon">

                            <i class="fa-solid fa-box-open"></i>

                        </div>

                        <h3>
                            Aucun produit trouvé
                        </h3>

                        <p>
                            Aucun produit n'est associé à cette commande.
                        </p>

                    </div>


                <?php else: ?>


                    <div class="admin-table-wrapper">

                        <table class="admin-table">

                            <thead>

                                <tr>

                                    <th>
                                        Produit
                                    </th>

                                    <th>
                                        Prix unitaire
                                    </th>

                                    <th>
                                        Quantité
                                    </th>

                                    <th>
                                        Sous-total
                                    </th>

                                </tr>

                            </thead>


                            <tbody>


                                <?php foreach ($details as $detail): ?>

                                    <?php

                                    $prix =
                                        (float) ($detail['prix'] ?? 0);

                                    $quantite =
                                        (int) ($detail['quantite'] ?? 0);

                                    $sousTotal =
                                        $prix * $quantite;

                                    $image =
                                        trim(
                                            $detail['image'] ?? ''
                                        );

                                    ?>


                                    <tr>


                                        <!-- PRODUIT -->

                                        <td>

                                            <div class="order-client">


                                                <div
                                                    class="order-product-image"
                                                >

                                                    <?php if ($image !== ''): ?>

                                                        <img
                                                            src="../assets/images/<?= htmlspecialchars($image); ?>"
                                                            alt="<?= htmlspecialchars($detail['nom']); ?>"
                                                        >

                                                    <?php else: ?>

                                                        <div
                                                            class="order-product-placeholder"
                                                        >

                                                            <i class="fa-solid fa-image"></i>

                                                        </div>

                                                    <?php endif; ?>

                                                </div>


                                                <div>

                                                    <strong>

                                                        <?= htmlspecialchars(
                                                            $detail['nom']
                                                        ); ?>

                                                    </strong>

                                                    <small>
                                                        Produit commandé
                                                    </small>

                                                </div>

                                            </div>

                                        </td>


                                        <!-- PRIX -->

                                        <td>

                                            <strong>

                                                <?= number_format(
                                                    $prix,
                                                    0,
                                                    ',',
                                                    ' '
                                                ); ?>

                                                FCFA

                                            </strong>

                                        </td>


                                        <!-- QUANTITÉ -->

                                        <td>

                                            <span class="admin-status status-info">

                                                <i class="fa-solid fa-box"></i>

                                                <?= $quantite; ?>

                                            </span>

                                        </td>


                                        <!-- SOUS TOTAL -->

                                        <td>

                                            <strong>

                                                <?= number_format(
                                                    $sousTotal,
                                                    0,
                                                    ',',
                                                    ' '
                                                ); ?>

                                                FCFA

                                            </strong>

                                        </td>


                                    </tr>


                                <?php endforeach; ?>


                            </tbody>

                        </table>

                    </div>


                <?php endif; ?>


                <!-- =================================================
                     TOTAL
                ================================================== -->

                <div class="admin-order-total">

                    <div>

                        <span>
                            Total de la commande
                        </span>

                        <small>
                            <?= $totalQuantites; ?>
                            article<?= $totalQuantites > 1 ? 's' : ''; ?>
                        </small>

                    </div>


                    <strong>

                        <?= number_format(
                            (float) $commande['total'],
                            0,
                            ',',
                            ' '
                        ); ?>

                        FCFA

                    </strong>

                </div>


            </section>


            <!-- =================================================
                 PIED DE PAGE
            ================================================== -->

            <div class="admin-detail-footer">

                <a
                    href="commandes.php"
                    class="admin-btn admin-btn-light"
                >

                    <i class="fa-solid fa-arrow-left"></i>

                    Retour aux commandes

                </a>


                <a
                    href="commande.php?id=<?= $id; ?>"
                    class="admin-btn admin-btn-primary"
                >

                    <i class="fa-solid fa-rotate"></i>

                    Actualiser

                </a>

            </div>


        </section>


    </main>

</div>


<!-- =============================================================
     OVERLAY MOBILE
============================================================= -->

<div class="admin-overlay"></div>


<script src="admin.js"></script>

</body>

</html>