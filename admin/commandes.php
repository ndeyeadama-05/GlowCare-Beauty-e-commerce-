<?php

session_start();

require '../config/database.php';

require 'auth.php';


/* ==============================
   MODIFIER LE STATUT
============================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $commande_id = $_POST['commande_id'] ?? 0;
    $statut = $_POST['statut'] ?? '';

    $statuts_autorises = [
        'En attente',
        'Payée',
        'Expédiée',
        'Livrée',
        'Annulée'
    ];

    if (
        is_numeric($commande_id) &&
        in_array($statut, $statuts_autorises)
    ) {

        $stmt = $pdo->prepare("
            UPDATE commandes
            SET statut = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $statut,
            $commande_id
        ]);
    }

    header("Location: commandes.php");
    exit;
}


/* ==============================
   RÉCUPÉRER LES COMMANDES
============================== */

$stmt = $pdo->query("
    SELECT
        commandes.id,
        commandes.total,
        commandes.statut,
        commandes.mode_paiement,
        commandes.created_at,
        clients.nom,
        clients.telephone,
        clients.email

    FROM commandes

    LEFT JOIN clients
        ON commandes.client_id = clients.id

    ORDER BY commandes.created_at DESC
");

$commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Commandes - Administration</title>

    <link
        rel="stylesheet"
        href="admin.css"
    >

</head>

<body>

<div class="admin-container">


    <!-- SIDEBAR -->

    <aside class="admin-sidebar">

        <h2>GlowCare</h2>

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
            <a href="logout.php"> 🚪 Déconnexion</a>

        </nav>

    </aside>


    <!-- CONTENU -->

    <main class="admin-main">

        <div class="admin-header">

            <div>

                <h1>
                    Commandes
                </h1>

                <p>
                    Gestion des commandes clients
                </p>

            </div>

        </div>


        <?php if (empty($commandes)): ?>

            <div class="empty-state">

                <h2>
                    Aucune commande
                </h2>

                <p>
                    Les commandes des clients apparaîtront ici.
                </p>

            </div>

        <?php else: ?>


            <div class="orders-table-container">

                <table class="orders-table">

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

                                    <?= htmlspecialchars(
                                        $commande['nom']
                                        ?? 'Client inconnu'
                                    ); ?>

                                </td>


                                <td>

                                    <?= htmlspecialchars(
                                        $commande['telephone']
                                        ?? '-'
                                    ); ?>

                                </td>


                                <td>

                                    <strong>

                                        <?= number_format(
                                            $commande['total'],
                                            0,
                                            ',',
                                            ' '
                                        ); ?>

                                        FCFA

                                    </strong>

                                </td>


                                <td>

                                    <?= htmlspecialchars(
                                        $mode_paiement
                                    ); ?>

                                </td>


                                <td>

                                    <form
                                        action="commandes.php"
                                        method="POST"
                                    >

                                        <input
                                            type="hidden"
                                            name="commande_id"
                                            value="<?= $commande['id']; ?>"
                                        >


                                        <select
                                            name="statut"
                                            class="status-select"
                                            onchange="this.form.submit()"
                                        >

                                            <option
                                                value="En attente"
                                                <?= $commande['statut'] === 'En attente'
                                                    ? 'selected'
                                                    : ''; ?>
                                            >
                                                En attente
                                            </option>


                                            <option
                                                value="Payée"
                                                <?= $commande['statut'] === 'Payée'
                                                    ? 'selected'
                                                    : ''; ?>
                                            >
                                                Payée
                                            </option>


                                            <option
                                                value="Expédiée"
                                                <?= $commande['statut'] === 'Expédiée'
                                                    ? 'selected'
                                                    : ''; ?>
                                            >
                                                Expédiée
                                            </option>


                                            <option
                                                value="Livrée"
                                                <?= $commande['statut'] === 'Livrée'
                                                    ? 'selected'
                                                    : ''; ?>
                                            >
                                                Livrée
                                            </option>


                                            <option
                                                value="Annulée"
                                                <?= $commande['statut'] === 'Annulée'
                                                    ? 'selected'
                                                    : ''; ?>
                                            >
                                                Annulée
                                            </option>

                                        </select>

                                    </form>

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


    </main>

</div>

</body>

</html>