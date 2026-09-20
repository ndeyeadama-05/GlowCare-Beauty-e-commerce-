<?php

session_start();

require '../config/database.php';
require 'auth.php';


/* =========================================================
   CONFIGURATION
========================================================= */

$pageTitle = "Clients";

$recherche = trim($_GET['recherche'] ?? '');


/* =========================================================
   RÉCUPÉRER LES CLIENTS
========================================================= */

$where = [];
$params = [];


if ($recherche !== '') {

    $where[] = "
        (
            clients.nom LIKE ?
            OR clients.telephone LIKE ?
            OR clients.email LIKE ?
            OR clients.adresse LIKE ?
        )
    ";

    $search = '%' . $recherche . '%';

    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
}


$sql = "
    SELECT

        clients.id,
        clients.nom,
        clients.telephone,
        clients.email,
        clients.adresse,
        clients.created_at,

        COUNT(commandes.id) AS nombre_commandes,

        COALESCE(
            SUM(
                CASE
                    WHEN commandes.statut != 'Annulée'
                    THEN commandes.total
                    ELSE 0
                END
            ),
            0
        ) AS total_commandes

    FROM clients

    LEFT JOIN commandes
        ON clients.id = commandes.client_id
";


if (!empty($where)) {

    $sql .= "
        WHERE " . implode(" AND ", $where);

}


$sql .= "

    GROUP BY
        clients.id,
        clients.nom,
        clients.telephone,
        clients.email,
        clients.adresse,
        clients.created_at

    ORDER BY clients.created_at DESC
";


$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   STATISTIQUES CLIENTS
========================================================= */

$stmt = $pdo->query("
    SELECT

        COUNT(*) AS total_clients,

        COUNT(
            CASE
                WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                THEN 1
            END
        ) AS nouveaux_clients

    FROM clients
");

$statsClients = $stmt->fetch(PDO::FETCH_ASSOC);

$totalClients = (int) ($statsClients['total_clients'] ?? 0);
$nouveauxClients = (int) ($statsClients['nouveaux_clients'] ?? 0);


/* =========================================================
   STATISTIQUES COMMANDES CLIENTS
========================================================= */

$stmt = $pdo->query("
    SELECT

        COUNT(DISTINCT client_id) AS clients_commandants,

        COUNT(*) AS total_commandes,

        COALESCE(
            SUM(
                CASE
                    WHEN statut != 'Annulée'
                    THEN total
                    ELSE 0
                END
            ),
            0
        ) AS chiffre_affaires

    FROM commandes
");

$statsCommandes = $stmt->fetch(PDO::FETCH_ASSOC);

$clientsCommandants =
    (int) ($statsCommandes['clients_commandants'] ?? 0);

$totalCommandesClients =
    (int) ($statsCommandes['total_commandes'] ?? 0);

$chiffreAffairesClients =
    (float) ($statsCommandes['chiffre_affaires'] ?? 0);


/* =========================================================
   FONCTION INITIAL CLIENT
========================================================= */

function initialClient($nom)
{
    $nom = trim((string) $nom);

    if ($nom === '') {
        return 'C';
    }

    return mb_strtoupper(
        mb_substr($nom, 0, 1)
    );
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
        Clients — GlowCare Beauty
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
         CONTENU
    ====================================================== -->

    <main class="admin-main">


        <?php require __DIR__ . '/includes/topbar.php'; ?>


        <section class="admin-content">


            <!-- =================================================
                 INTRODUCTION
            ================================================== -->

            <div class="dashboard-welcome">

                <div class="dashboard-welcome-content">

                    <span class="dashboard-welcome-badge">

                        <i class="fa-solid fa-users"></i>

                        Relation client

                    </span>


                    <h1>
                        Vos clientes
                    </h1>


                    <p>
                        Retrouvez les informations de vos clientes,
                        leurs commandes et leur activité sur GlowCare Beauty.
                    </p>

                </div>


               

            </div>


            <!-- =================================================
                 STATISTIQUES
            ================================================== -->

            <div class="dashboard-stats">


                <!-- TOTAL CLIENTS -->

                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon">

                        <i class="fa-solid fa-users"></i>

                    </div>

                    <div class="dashboard-stat-content">

                        <span>
                            Total clientes
                        </span>

                        <strong>
                            <?= $totalClients; ?>
                        </strong>

                        <small>
                            Clientes enregistrées
                        </small>

                    </div>

                </div>


                <!-- NOUVEAUX CLIENTS -->

                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon">

                        <i class="fa-solid fa-user-plus"></i>

                    </div>

                    <div class="dashboard-stat-content">

                        <span>
                            Nouvelles clientes
                        </span>

                        <strong>
                            <?= $nouveauxClients; ?>
                        </strong>

                        <small>
                            Ces 30 derniers jours
                        </small>

                    </div>

                </div>


                <!-- CLIENTS AYANT COMMANDÉ -->

                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon">

                        <i class="fa-solid fa-cart-shopping"></i>

                    </div>

                    <div class="dashboard-stat-content">

                        <span>
                            Clientes actives
                        </span>

                        <strong>
                            <?= $clientsCommandants; ?>
                        </strong>

                        <small>
                            Avec au moins une commande
                        </small>

                    </div>

                </div>


                <!-- CHIFFRE -->

                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon">

                        <i class="fa-solid fa-chart-line"></i>

                    </div>

                    <div class="dashboard-stat-content">

                        <span>
                            Total commandé
                        </span>

                        <strong>

                            <?= number_format(
                                $chiffreAffairesClients,
                                0,
                                ',',
                                ' '
                            ); ?>

                            FCFA

                        </strong>

                        <small>
                            Hors commandes annulées
                        </small>

                    </div>

                </div>

            </div>


            <!-- =================================================
                 RECHERCHE
            ================================================== -->

            <section class="admin-section">


                <div class="admin-section-header">

                    <div>

                        <span class="admin-section-kicker">
                            Recherche
                        </span>

                        <h2>
                            Trouver une cliente
                        </h2>

                        <p>
                            Recherchez par nom, téléphone, email ou adresse.
                        </p>

                    </div>


                    <div class="admin-section-icon">

                        <i class="fa-solid fa-magnifying-glass"></i>

                    </div>

                </div>


                <form
                    action="clients.php"
                    method="GET"
                    class="admin-search-form"
                >

                    <div class="admin-search-box">

                        <i class="fa-solid fa-magnifying-glass"></i>

                        <input
                            type="search"
                            name="recherche"
                            value="<?= htmlspecialchars($recherche); ?>"
                            placeholder="Nom, téléphone, email ou adresse..."
                        >

                    </div>


                    <button
                        type="submit"
                        class="admin-btn admin-btn-primary"
                    >

                        <i class="fa-solid fa-search"></i>

                        Rechercher

                    </button>


                    <?php if ($recherche !== ''): ?>

                        <a
                            href="clients.php"
                            class="admin-btn admin-btn-light"
                        >

                            <i class="fa-solid fa-rotate-left"></i>

                            Réinitialiser

                        </a>

                    <?php endif; ?>

                </form>

            </section>


            <!-- =================================================
                 LISTE CLIENTS
            ================================================== -->

            <section class="admin-section">


                <div class="admin-section-header">

                    <div>

                        <span class="admin-section-kicker">
                            Base clients
                        </span>

                        <h2>
                            Liste des clientes
                        </h2>

                        <p>

                            <?= count($clients); ?>

                            cliente<?= count($clients) > 1 ? 's' : ''; ?>

                            affichée<?= count($clients) > 1 ? 's' : ''; ?>

                        </p>

                    </div>


                    <div class="admin-section-icon">

                        <i class="fa-solid fa-address-book"></i>

                    </div>

                </div>


                <?php if (empty($clients)): ?>


                    <!-- =================================================
                         ÉTAT VIDE
                    ================================================== -->

                    <div class="admin-empty-state">

                        <div class="admin-empty-icon">

                            <i class="fa-solid fa-user-group"></i>

                        </div>


                        <h3>
                            Aucune cliente trouvée
                        </h3>


                        <?php if ($recherche !== ''): ?>

                            <p>
                                Aucune cliente ne correspond à votre recherche.
                            </p>


                            <a
                                href="clients.php"
                                class="admin-btn admin-btn-primary"
                            >

                                <i class="fa-solid fa-rotate-left"></i>

                                Afficher toutes les clientes

                            </a>

                        <?php else: ?>

                            <p>
                                Les clientes apparaîtront ici après
                                leur première commande.
                            </p>

                        <?php endif; ?>

                    </div>


                <?php else: ?>


                    <!-- =================================================
                         TABLEAU
                    ================================================== -->

                    <div class="admin-table-wrapper">

                        <table class="admin-table clients-admin-table">


                            <thead>

                                <tr>

                                    <th>
                                        Cliente
                                    </th>

                                    <th>
                                        Contact
                                    </th>

                                    <th>
                                        Adresse
                                    </th>

                                    <th>
                                        Commandes
                                    </th>

                                    <th>
                                        Total commandé
                                    </th>

                                    <th>
                                        Inscription
                                    </th>

                                    <th>
                                        Action
                                    </th>

                                </tr>

                            </thead>


                            <tbody>


                                <?php foreach ($clients as $client): ?>


                                    <tr>


                                        <!-- =================================
                                             CLIENTE
                                        ================================== -->

                                        <td>

                                            <div class="order-client">

                                                <div class="order-client-avatar">

                                                    <?= htmlspecialchars(
                                                        initialClient(
                                                            $client['nom']
                                                        )
                                                    ); ?>

                                                </div>


                                                <div>

                                                    <strong>

                                                        <?= htmlspecialchars(
                                                            $client['nom']
                                                        ); ?>

                                                    </strong>


                                                    <small>

                                                        Cliente
                                                        #<?= (int) $client['id']; ?>

                                                    </small>

                                                </div>

                                            </div>

                                        </td>


                                        <!-- =================================
                                             CONTACT
                                        ================================== -->

                                        <td>

                                            <div class="client-contact-info">


                                                <?php if (!empty($client['telephone'])): ?>

                                                    <span>

                                                        <i class="fa-solid fa-phone"></i>

                                                        <?= htmlspecialchars(
                                                            $client['telephone']
                                                        ); ?>

                                                    </span>

                                                <?php endif; ?>


                                                <?php if (!empty($client['email'])): ?>

                                                    <span>

                                                        <i class="fa-solid fa-envelope"></i>

                                                        <?= htmlspecialchars(
                                                            $client['email']
                                                        ); ?>

                                                    </span>

                                                <?php endif; ?>


                                                <?php if (
                                                    empty($client['telephone']) &&
                                                    empty($client['email'])
                                                ): ?>

                                                    <span class="client-muted">
                                                        Aucun contact
                                                    </span>

                                                <?php endif; ?>


                                            </div>

                                        </td>


                                        <!-- =================================
                                             ADRESSE
                                        ================================== -->

                                        <td>

                                            <div class="client-address">

                                                <i class="fa-solid fa-location-dot"></i>

                                                <span>

                                                    <?= htmlspecialchars(
                                                        $client['adresse']
                                                            ?? '-'
                                                    ); ?>

                                                </span>

                                            </div>

                                        </td>


                                        <!-- =================================
                                             COMMANDES
                                        ================================== -->

                                        <td>

                                            <span class="admin-status status-info">

                                                <i class="fa-solid fa-bag-shopping"></i>

                                                <?= (int) $client['nombre_commandes']; ?>

                                                commande<?= (int) $client['nombre_commandes'] > 1 ? 's' : ''; ?>

                                            </span>

                                        </td>


                                        <!-- =================================
                                             TOTAL
                                        ================================== -->

                                        <td>

                                            <div class="client-total">

                                                <strong>

                                                    <?= number_format(
                                                        $client['total_commandes'],
                                                        0,
                                                        ',',
                                                        ' '
                                                    ); ?>

                                                    FCFA

                                                </strong>

                                                <small>
                                                    hors annulations
                                                </small>

                                            </div>

                                        </td>


                                        <!-- =================================
                                             DATE
                                        ================================== -->

                                        <td>

                                            <div class="order-date">

                                                <strong>

                                                    <?= date(
                                                        'd/m/Y',
                                                        strtotime(
                                                            $client['created_at']
                                                        )
                                                    ); ?>

                                                </strong>

                                                <small>
                                                    Cliente
                                                </small>

                                            </div>

                                        </td>


                                        <!-- =================================
                                             ACTION
                                        ================================== -->

                                        <td>

                                            <a
                                                href="client.php?id=<?= (int) $client['id']; ?>"
                                                class="admin-action-btn admin-action-view"
                                                title="Voir la cliente"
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