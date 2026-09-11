<?php

session_start();

require '../config/database.php';

require 'auth.php';


/* ==============================
   RÉCUPÉRER L'ID
============================== */

$id = $_GET['id'] ?? 0;

if (!is_numeric($id) || $id <= 0) {

    header("Location: clients.php");
    exit;
}


/* ==============================
   RÉCUPÉRER LE CLIENT
============================== */

$stmt = $pdo->prepare("
    SELECT *
    FROM clients
    WHERE id = ?
");

$stmt->execute([$id]);

$client = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$client) {

    header("Location: clients.php");
    exit;
}


/* ==============================
   RÉCUPÉRER LES COMMANDES
============================== */

$stmt = $pdo->prepare("
    SELECT *
    FROM commandes
    WHERE client_id = ?
    ORDER BY created_at DESC
");

$stmt->execute([$id]);

$commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* ==============================
   CALCUL DU TOTAL
============================== */

$total_client = 0;

foreach ($commandes as $commande) {

    if ($commande['statut'] !== 'Annulée') {

        $total_client += $commande['total'];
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
        Client - <?= htmlspecialchars($client['nom']); ?>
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


    <!-- CONTENU -->

    <main class="admin-main">


        <div class="admin-header">

            <div>

                <h1>
                    <?= htmlspecialchars(
                        $client['nom']
                    ); ?>
                </h1>

                <p>
                    Informations et historique du client
                </p>

            </div>


            <a
                href="clients.php"
                class="back-button"
            >
                ← Retour aux clients
            </a>

        </div>


        <!-- INFORMATIONS CLIENT -->

        <div class="detail-grid">


            <div class="detail-card">

                <h2>
                    👤 Informations
                </h2>


                <p>

                    <strong>
                        Nom :
                    </strong>

                    <?= htmlspecialchars(
                        $client['nom']
                    ); ?>

                </p>


                <p>

                    <strong>
                        Téléphone :
                    </strong>

                    <?= htmlspecialchars(
                        $client['telephone']
                        ?? '-'
                    ); ?>

                </p>


                <p>

                    <strong>
                        Email :
                    </strong>

                    <?= htmlspecialchars(
                        $client['email']
                        ?? '-'
                    ); ?>

                </p>


                <p>

                    <strong>
                        Adresse :
                    </strong>

                    <?= htmlspecialchars(
                        $client['adresse']
                        ?? '-'
                    ); ?>

                </p>


                <p>

                    <strong>
                        Client depuis :
                    </strong>

                    <?= date(
                        'd/m/Y',
                        strtotime(
                            $client['created_at']
                        )
                    ); ?>

                </p>

            </div>


            <!-- STATISTIQUES CLIENT -->

            <div class="detail-card">

                <h2>
                    📊 Statistiques
                </h2>


                <p>

                    <strong>
                        Nombre de commandes :
                    </strong>

                    <?= count($commandes); ?>

                </p>


                <p>

                    <strong>
                        Total commandé :
                    </strong>

                    <?= number_format(
                        $total_client,
                        0,
                        ',',
                        ' '
                    ); ?>

                    FCFA

                </p>

            </div>

        </div>


        <!-- HISTORIQUE -->

        <div class="admin-section">

            <h2>
                📦 Historique des commandes
            </h2>


            <?php if (empty($commandes)): ?>

                <p>
                    Ce client n'a encore passé aucune commande.
                </p>

            <?php else: ?>


                <div class="orders-table-container">

                    <table class="orders-table">

                        <thead>

                            <tr>

                                <th>
                                    N°
                                </th>

                                <th>
                                    Total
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

                                $mode_paiement =
                                    $commande['mode_paiement'];

                                if (
                                    $mode_paiement ===
                                    'orange_money'
                                ) {

                                    $mode_paiement =
                                        'Orange Money';

                                } elseif (
                                    $mode_paiement ===
                                    'paypal'
                                ) {

                                    $mode_paiement =
                                        'PayPal';

                                } elseif (
                                    $mode_paiement ===
                                    'carte'
                                ) {

                                    $mode_paiement =
                                        'Carte bancaire';
                                }

                                ?>


                                <tr>

                                    <td>

                                        <strong>
                                            #<?= htmlspecialchars(
                                                $commande['id']
                                            ); ?>
                                        </strong>

                                    </td>


                                    <td>

                                        <?= number_format(
                                            $commande['total'],
                                            0,
                                            ',',
                                            ' '
                                        ); ?>

                                        FCFA

                                    </td>


                                    <td>

                                        <?= htmlspecialchars(
                                            $mode_paiement
                                        ); ?>

                                    </td>


                                    <td>

                                        <span class="status-badge">

                                            <?= htmlspecialchars(
                                                $commande['statut']
                                            ); ?>

                                        </span>

                                    </td>


                                    <td>

                                        <?= date(
                                            'd/m/Y H:i',
                                            strtotime(
                                                $commande['created_at']
                                            )
                                        ); ?>

                                    </td>


                                    <td>

                                        <a
                                            href="commande.php?id=<?= $commande['id']; ?>"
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

        </div>


    </main>

</div>

</body>

</html>