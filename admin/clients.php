<?php

session_start();

require '../config/database.php';

require 'auth.php';


/* ==============================
   RÉCUPÉRER LES CLIENTS
============================== */

$stmt = $pdo->query("
    SELECT
        clients.id,
        clients.nom,
        clients.telephone,
        clients.email,
        clients.adresse,
        clients.created_at,
        COUNT(commandes.id) AS nombre_commandes,
        COALESCE(SUM(
            CASE
                WHEN commandes.statut != 'Annulée'
                THEN commandes.total
                ELSE 0
            END
        ), 0) AS total_commandes

    FROM clients

    LEFT JOIN commandes
        ON clients.id = commandes.client_id

    GROUP BY
        clients.id,
        clients.nom,
        clients.telephone,
        clients.email,
        clients.adresse,
        clients.created_at

    ORDER BY clients.created_at DESC
");

$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
        Clients - Administration
    </title>

    <link
        rel="stylesheet"
        href="admin.css"
    >

</head>

<body>

<div class="admin-container">


    <!-- ==============================
         SIDEBAR
    =============================== -->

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

            <a href="commandes.php">
                📦 Commandes
            </a>

            <a href="produits.php">
                🛍️ Produits
            </a>

            <a href="categories.php">
                🗂️ Catégories
            </a>

            <a
                href="clients.php"
                class="active"
            >
                👥 Clients
            </a>

            <a href="../boutique.php">
                🛒 Voir la boutique
            </a>

            <a href="logout.php">
                🚪 Déconnexion
            </a>

        </nav>

    </aside>


    <!-- ==============================
         CONTENU
    =============================== -->

    <main class="admin-main">


        <div class="admin-header">

            <div>

                <h1>
                    Clients
                </h1>

                <p>
                    Gestion des clients de GlowCare Beauty
                </p>

            </div>

        </div>


        <?php if (empty($clients)): ?>

            <div class="empty-state">

                <h2>
                    Aucun client
                </h2>

                <p>
                    Les clients apparaîtront ici après leur première commande.
                </p>

            </div>

        <?php else: ?>


            <div class="clients-table-container">

                <table class="clients-table">

                    <thead>

                        <tr>

                            <th>
                                N°
                            </th>

                            <th>
                                Client
                            </th>

                            <th>
                                Téléphone
                            </th>

                            <th>
                                Email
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
                                Date
                            </th>

                            <th>
                                Action
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($clients as $client): ?>

                            <tr>


                                <!-- ID -->

                                <td>

                                    <strong>
                                        #<?= htmlspecialchars(
                                            $client['id']
                                        ); ?>
                                    </strong>

                                </td>


                                <!-- NOM -->

                                <td>

                                    <strong>
                                        <?= htmlspecialchars(
                                            $client['nom']
                                        ); ?>
                                    </strong>

                                </td>


                                <!-- TELEPHONE -->

                                <td>

                                    <?= htmlspecialchars(
                                        $client['telephone']
                                        ?? '-'
                                    ); ?>

                                </td>


                                <!-- EMAIL -->

                                <td>

                                    <?= htmlspecialchars(
                                        $client['email']
                                        ?? '-'
                                    ); ?>

                                </td>


                                <!-- ADRESSE -->

                                <td>

                                    <?= htmlspecialchars(
                                        $client['adresse']
                                        ?? '-'
                                    ); ?>

                                </td>


                                <!-- COMMANDES -->

                                <td>

                                    <span class="client-count">

                                        <?= htmlspecialchars(
                                            $client['nombre_commandes']
                                        ); ?>

                                    </span>

                                </td>


                                <!-- TOTAL -->

                                <td>

                                    <strong>

                                        <?= number_format(
                                            $client['total_commandes'],
                                            0,
                                            ',',
                                            ' '
                                        ); ?>

                                        FCFA

                                    </strong>

                                </td>


                                <!-- DATE -->

                                <td>

                                    <?= date(
                                        'd/m/Y',
                                        strtotime(
                                            $client['created_at']
                                        )
                                    ); ?>

                                </td>


                                <!-- ACTION -->

                                <td>

                                    <a
                                        href="client.php?id=<?= $client['id']; ?>"
                                        class="view-button"
                                    >
                                        Voir
                                    </a>

                                </td>


                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>


        <?php endif; ?>


    </main>

</div>

</body>

</html>