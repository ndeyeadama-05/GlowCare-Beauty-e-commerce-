<?php

session_start();

require_once '../config/database.php';
require_once 'auth.php';


/* =========================================================
   FONCTIONS
========================================================= */

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function formatPrix($prix)
{
    return number_format(
        (float) $prix,
        0,
        ',',
        ' '
    ) . ' FCFA';
}


/* =========================================================
   RÉCUPÉRER L'ID DU CLIENT
========================================================= */

$id = $_GET['id'] ?? 0;

if (!is_numeric($id) || (int) $id <= 0) {

    header('Location: clients.php');
    exit;
}

$id = (int) $id;


/* =========================================================
   RÉCUPÉRER LE CLIENT
========================================================= */

$stmt = $pdo->prepare("
    SELECT *
    FROM clients
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$id]);

$client = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$client) {

    header('Location: clients.php');
    exit;
}


/* =========================================================
   RÉCUPÉRER LES COMMANDES
========================================================= */

$stmt = $pdo->prepare("
    SELECT *
    FROM commandes
    WHERE client_id = ?
    ORDER BY created_at DESC
");

$stmt->execute([$id]);

$commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   STATISTIQUES CLIENT
========================================================= */

$nombreCommandes = count($commandes);

$totalClient = 0;
$commandesPayees = 0;
$commandesLivrees = 0;
$commandesEnAttente = 0;
$derniereCommande = null;

foreach ($commandes as $commande) {

    if ($commande['statut'] !== 'Annulée') {
        $totalClient += (float) $commande['total'];
    }

    if ($commande['statut'] === 'Payée') {
        $commandesPayees++;
    }

    if ($commande['statut'] === 'Livrée') {
        $commandesLivrees++;
    }

    if ($commande['statut'] === 'En attente') {
        $commandesEnAttente++;
    }
}

if (!empty($commandes)) {
    $derniereCommande = $commandes[0];
}


/* =========================================================
   INITIAL CLIENT
========================================================= */

$nomClient = trim($client['nom'] ?? '');
$initiale = strtoupper(
    function_exists('mb_substr')
        ? mb_substr($nomClient, 0, 1, 'UTF-8')
        : substr($nomClient, 0, 1)
);


/* =========================================================
   DATE D'INSCRIPTION
========================================================= */

$dateInscription = '-';

if (!empty($client['created_at'])) {

    $timestamp = strtotime($client['created_at']);

    if ($timestamp !== false) {
        $dateInscription = date('d/m/Y', $timestamp);
    }
}


/* =========================================================
   TITRE DE PAGE
========================================================= */

$pageTitle = 'Client - ' . $nomClient;

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title><?= e($pageTitle); ?> | GlowCare Beauty</title>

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


        <!-- =================================================
             TOPBAR
        ================================================== -->

        <?php require __DIR__ . '/includes/topbar.php'; ?>


        <!-- =================================================
             CONTENU
        ================================================== -->

        <div class="admin-content">


            <!-- =================================================
                 INTRODUCTION
            ================================================== -->

            <section class="dashboard-welcome">

                <div class="dashboard-welcome-content">

                    <div class="dashboard-welcome-icon">
                        <i class="fa-solid fa-user"></i>
                    </div>

                    <div>

                        <span class="dashboard-welcome-label">
                            FICHE CLIENT
                        </span>

                        <h2>
                            <?= e($nomClient); ?>
                        </h2>

                        <p>
                            Consultez les informations et
                            l'historique d'achat de ce client.
                        </p>

                    </div>

                </div>


                <a
                    href="clients.php"
                    class="admin-btn admin-btn-secondary"
                >
                    <i class="fa-solid fa-arrow-left"></i>
                    Retour aux clients
                </a>

            </section>


            <!-- =================================================
                 PROFIL + STATISTIQUES
            ================================================== -->

            <section class="dashboard-main-grid">


                <!-- =================================================
                     PROFIL CLIENT
                ================================================== -->

                <div class="dashboard-panel">

                    <div class="dashboard-panel-header">

                        <div>

                            <span class="dashboard-panel-eyebrow">
                                PROFIL
                            </span>

                            <h3>
                                Informations du client
                            </h3>

                        </div>

                        <div class="dashboard-panel-header-icon">
                            <i class="fa-solid fa-user"></i>
                        </div>

                    </div>


                    <div class="client-profile-card">


                        <div class="client-profile-top">

                            <div class="client-profile-avatar">
                                <?= e($initiale ?: '?'); ?>
                            </div>

                            <div class="client-profile-name">

                                <h2>
                                    <?= e($nomClient); ?>
                                </h2>

                                <span>
                                    <i class="fa-solid fa-circle"></i>
                                    Client GlowCare
                                </span>

                            </div>

                        </div>


                        <div class="client-profile-details">


                            <div class="client-detail-item">

                                <div class="client-detail-icon">
                                    <i class="fa-solid fa-phone"></i>
                                </div>

                                <div>

                                    <span>
                                        Téléphone
                                    </span>

                                    <strong>
                                        <?= e(
                                            !empty($client['telephone'])
                                                ? $client['telephone']
                                                : '-'
                                        ); ?>
                                    </strong>

                                </div>

                            </div>


                            <div class="client-detail-item">

                                <div class="client-detail-icon">
                                    <i class="fa-solid fa-envelope"></i>
                                </div>

                                <div>

                                    <span>
                                        Email
                                    </span>

                                    <strong>
                                        <?= e(
                                            !empty($client['email'])
                                                ? $client['email']
                                                : '-'
                                        ); ?>
                                    </strong>

                                </div>

                            </div>


                            <div class="client-detail-item">

                                <div class="client-detail-icon">
                                    <i class="fa-solid fa-location-dot"></i>
                                </div>

                                <div>

                                    <span>
                                        Adresse
                                    </span>

                                    <strong>
                                        <?= e(
                                            !empty($client['adresse'])
                                                ? $client['adresse']
                                                : '-'
                                        ); ?>
                                    </strong>

                                </div>

                            </div>


                            <div class="client-detail-item">

                                <div class="client-detail-icon">
                                    <i class="fa-solid fa-calendar-days"></i>
                                </div>

                                <div>

                                    <span>
                                        Client depuis
                                    </span>

                                    <strong>
                                        <?= e($dateInscription); ?>
                                    </strong>

                                </div>

                            </div>


                        </div>

                    </div>

                </div>


                <!-- =================================================
                     STATISTIQUES
                ================================================== -->

                <div class="dashboard-panel">

                    <div class="dashboard-panel-header">

                        <div>

                            <span class="dashboard-panel-eyebrow">
                                ACTIVITÉ
                            </span>

                            <h3>
                                Résumé du client
                            </h3>

                        </div>

                        <div class="dashboard-panel-header-icon">
                            <i class="fa-solid fa-chart-simple"></i>
                        </div>

                    </div>


                    <div class="client-stat-grid">


                        <div class="client-stat-box">

                            <div class="client-stat-icon">
                                <i class="fa-solid fa-bag-shopping"></i>
                            </div>

                            <div>

                                <strong>
                                    <?= $nombreCommandes; ?>
                                </strong>

                                <span>
                                    Commande<?= $nombreCommandes > 1 ? 's' : ''; ?>
                                </span>

                            </div>

                        </div>


                        <div class="client-stat-box">

                            <div class="client-stat-icon client-stat-green">
                                <i class="fa-solid fa-wallet"></i>
                            </div>

                            <div>

                                <strong>
                                    <?= formatPrix($totalClient); ?>
                                </strong>

                                <span>
                                    Total commandé
                                </span>

                            </div>

                        </div>


                        <div class="client-stat-box">

                            <div class="client-stat-icon client-stat-orange">
                                <i class="fa-solid fa-clock"></i>
                            </div>

                            <div>

                                <strong>
                                    <?= $commandesEnAttente; ?>
                                </strong>

                                <span>
                                    En attente
                                </span>

                            </div>

                        </div>


                        <div class="client-stat-box">

                            <div class="client-stat-icon client-stat-purple">
                                <i class="fa-solid fa-truck-fast"></i>
                            </div>

                            <div>

                                <strong>
                                    <?= $commandesLivrees; ?>
                                </strong>

                                <span>
                                    Livrée<?= $commandesLivrees > 1 ? 's' : ''; ?>
                                </span>

                            </div>

                        </div>


                    </div>


                    <?php if ($derniereCommande): ?>

                        <div class="client-last-order">

                            <div class="client-last-order-icon">
                                <i class="fa-solid fa-receipt"></i>
                            </div>

                            <div class="client-last-order-content">

                                <span>
                                    DERNIÈRE COMMANDE
                                </span>

                                <strong>
                                    #<?= e($derniereCommande['id']); ?>
                                </strong>

                                <small>
                                    <?= date(
                                        'd/m/Y à H:i',
                                        strtotime(
                                            $derniereCommande['created_at']
                                        )
                                    ); ?>
                                </small>

                            </div>

                            <a
                                href="commande.php?id=<?= (int) $derniereCommande['id']; ?>"
                                class="admin-action-btn admin-action-view"
                                title="Voir la commande"
                            >
                                <i class="fa-solid fa-arrow-right"></i>
                            </a>

                        </div>

                    <?php endif; ?>


                </div>

            </section>


            <!-- =================================================
                 HISTORIQUE COMMANDES
            ================================================== -->

            <section class="admin-section">


                <div class="admin-section-header">

                    <div>

                        <span class="admin-section-eyebrow">
                            HISTORIQUE
                        </span>

                        <h2>
                            Commandes de <?= e($nomClient); ?>
                        </h2>

                        <p>
                            Retrouvez toutes les commandes passées
                            par ce client.
                        </p>

                    </div>

                    <div class="admin-section-header-badge">

                        <i class="fa-solid fa-box"></i>

                        <?= $nombreCommandes; ?>
                        commande<?= $nombreCommandes > 1 ? 's' : ''; ?>

                    </div>

                </div>


                <?php if (empty($commandes)): ?>


                    <div class="admin-empty-state">

                        <div class="admin-empty-icon">
                            <i class="fa-solid fa-bag-shopping"></i>
                        </div>

                        <h3>
                            Aucune commande
                        </h3>

                        <p>
                            Ce client n'a encore passé aucune
                            commande sur GlowCare Beauty.
                        </p>

                        <a
                            href="clients.php"
                            class="admin-btn admin-btn-secondary"
                        >
                            <i class="fa-solid fa-arrow-left"></i>
                            Retour aux clients
                        </a>

                    </div>


                <?php else: ?>


                    <div class="admin-table-wrapper">

                        <table class="admin-table">

                            <thead>

                                <tr>

                                    <th>
                                        Commande
                                    </th>

                                    <th>
                                        Montant
                                    </th>

                                    <th>
                                        Paiement
                                    </th>

                                    <th>
                                        Statut
                                    </th>

                                    <th>
                                        Date
                                    </th>

                                    <th>
                                        Action
                                    </th>

                                </tr>

                            </thead>


                            <tbody>


                            <?php foreach ($commandes as $commande): ?>


                                <?php

                                /* ============================
                                   PAIEMENT
                                ============================ */

                                $modePaiement =
                                    strtolower(
                                        trim(
                                            $commande['mode_paiement'] ?? ''
                                        )
                                    );

                                if ($modePaiement === 'wave') {

                                    $paiementLabel = 'Wave';
                                    $paiementIcon = 'fa-mobile-screen-button';
                                    $paiementClass = 'payment-wave';

                                } elseif (
                                    in_array(
                                        $modePaiement,
                                        [
                                            'livraison',
                                            'paiement_livraison',
                                            'paiement_a_la_livraison'
                                        ],
                                        true
                                    )
                                ) {

                                    $paiementLabel =
                                        'Paiement à la livraison';

                                    $paiementIcon =
                                        'fa-hand-holding-dollar';

                                    $paiementClass =
                                        'payment-delivery';

                                } else {

                                    $paiementLabel =
                                        $commande['mode_paiement']
                                        ?: 'Non renseigné';

                                    $paiementIcon =
                                        'fa-circle-question';

                                    $paiementClass =
                                        'payment-other';
                                }


                                /* ============================
                                   STATUT
                                ============================ */

                                $statut =
                                    $commande['statut']
                                    ?? 'En attente';

                                $statusClass = 'status-pending';
                                $statusIcon = 'fa-clock';

                                switch ($statut) {

                                    case 'Payée':

                                        $statusClass = 'status-paid';
                                        $statusIcon = 'fa-circle-check';

                                        break;

                                    case 'Expédiée':

                                        $statusClass = 'status-shipped';
                                        $statusIcon = 'fa-truck';

                                        break;

                                    case 'Livrée':

                                        $statusClass = 'status-delivered';
                                        $statusIcon = 'fa-house-circle-check';

                                        break;

                                    case 'Annulée':

                                        $statusClass = 'status-cancelled';
                                        $statusIcon = 'fa-circle-xmark';

                                        break;
                                }

                                ?>


                                <tr>


                                    <!-- COMMANDE -->

                                    <td>

                                        <div class="order-number">

                                            <span class="order-number-icon">
                                                <i class="fa-solid fa-receipt"></i>
                                            </span>

                                            <div>

                                                <strong>
                                                    #<?= e($commande['id']); ?>
                                                </strong>

                                                <small>
                                                    Commande GlowCare
                                                </small>

                                            </div>

                                        </div>

                                    </td>


                                    <!-- TOTAL -->

                                    <td>

                                        <strong class="order-total">

                                            <?= formatPrix(
                                                $commande['total']
                                            ); ?>

                                        </strong>

                                    </td>


                                    <!-- PAIEMENT -->

                                    <td>

                                        <div
                                            class="payment-method <?= e($paiementClass); ?>"
                                        >

                                            <span class="payment-method-icon">

                                                <i
                                                    class="fa-solid <?= e($paiementIcon); ?>"
                                                ></i>

                                            </span>

                                            <span>
                                                <?= e($paiementLabel); ?>
                                            </span>

                                        </div>

                                    </td>


                                    <!-- STATUT -->

                                    <td>

                                        <span
                                            class="status-badge <?= e($statusClass); ?>"
                                        >

                                            <i
                                                class="fa-solid <?= e($statusIcon); ?>"
                                            ></i>

                                            <?= e($statut); ?>

                                        </span>

                                    </td>


                                    <!-- DATE -->

                                    <td>

                                        <div class="order-date">

                                            <strong>
                                                <?= date(
                                                    'd/m/Y',
                                                    strtotime(
                                                        $commande['created_at']
                                                    )
                                                ); ?>
                                            </strong>

                                            <span>
                                                <?= date(
                                                    'H:i',
                                                    strtotime(
                                                        $commande['created_at']
                                                    )
                                                ); ?>
                                            </span>

                                        </div>

                                    </td>


                                    <!-- ACTION -->

                                    <td>

                                        <a
                                            href="commande.php?id=<?= (int) $commande['id']; ?>"
                                            class="admin-action-btn admin-action-view"
                                            title="Voir la commande"
                                        >

                                            <i class="fa-solid fa-eye"></i>

                                            <span>
                                                Voir
                                            </span>

                                        </a>

                                    </td>


                                </tr>


                            <?php endforeach; ?>


                            </tbody>

                        </table>

                    </div>


                <?php endif; ?>


            </section>


            <!-- =================================================
                 FOOTER ACTIONS
            ================================================== -->

            <div class="admin-detail-footer">

                <a
                    href="clients.php"
                    class="admin-btn admin-btn-secondary"
                >
                    <i class="fa-solid fa-arrow-left"></i>
                    Retour à la liste des clients
                </a>


                <?php if ($derniereCommande): ?>

                    <a
                        href="commande.php?id=<?= (int) $derniereCommande['id']; ?>"
                        class="admin-btn admin-btn-primary"
                    >
                        <i class="fa-solid fa-receipt"></i>
                        Voir la dernière commande
                    </a>

                <?php endif; ?>

            </div>


        </div>


    </main>

</div>


<!-- =========================================================
     OVERLAY MOBILE
========================================================= -->

<div class="admin-overlay"></div>


<script src="admin.js"></script>

</body>

</html>