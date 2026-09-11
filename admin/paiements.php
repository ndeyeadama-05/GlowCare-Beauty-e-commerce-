<?php

session_start();

require '../config/database.php';

require 'auth.php';


/* ==============================
   MODIFIER LE STATUT DU PAIEMENT
============================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $paiement_id = $_POST['paiement_id'] ?? 0;
    $statut = $_POST['statut'] ?? '';

    $statuts_autorises = [
        'En attente',
        'Payé',
        'Échoué',
        'Remboursé'
    ];

    if (
        is_numeric($paiement_id) &&
        in_array($statut, $statuts_autorises)
    ) {

        $stmt = $pdo->prepare("
            UPDATE paiements
            SET statut = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $statut,
            $paiement_id
        ]);
    }

    header("Location: paiements.php");
    exit;
}


/* ==============================
   RÉCUPÉRER LES PAIEMENTS
============================== */

$stmt = $pdo->query("
    SELECT
        paiements.id,
        paiements.commande_id,
        paiements.montant,
        paiements.methode,
        paiements.statut,
        paiements.created_at,
        clients.nom

    FROM paiements

    INNER JOIN commandes
        ON paiements.commande_id = commandes.id

    LEFT JOIN clients
        ON commandes.client_id = clients.id

    ORDER BY paiements.created_at DESC
");

$paiements = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
        Paiements - Administration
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
                📂 Catégories
            </a>

            <a
                href="paiements.php"
                class="active"
            >
                💳 Paiements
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
                    Paiements
                </h1>

                <p>
                    Gestion des paiements des commandes
                </p>

            </div>

        </div>


        <?php if (empty($paiements)): ?>

            <div class="empty-state">

                <h2>
                    Aucun paiement
                </h2>

                <p>
                    Les paiements apparaîtront ici lorsqu'une commande sera créée.
                </p>

            </div>

        <?php else: ?>


            <div class="payments-table-container">

                <table class="payments-table">

                    <thead>

                        <tr>

                            <th>
                                N°
                            </th>

                            <th>
                                Commande
                            </th>

                            <th>
                                Client
                            </th>

                            <th>
                                Montant
                            </th>

                            <th>
                                Méthode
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

                        <?php foreach ($paiements as $paiement): ?>

                            <?php

                            $methode = $paiement['methode'];

                            if ($methode === 'orange_money') {

                                $methode = 'Orange Money';

                            } elseif ($methode === 'paypal') {

                                $methode = 'PayPal';

                            } elseif ($methode === 'carte') {

                                $methode = 'Carte bancaire';

                            }

                            ?>


                            <tr>

                                <td>

                                    <strong>
                                        #<?= htmlspecialchars(
                                            $paiement['id']
                                        ); ?>
                                    </strong>

                                </td>


                                <td>

                                    <a
                                        href="commande.php?id=<?= $paiement['commande_id']; ?>"
                                        class="order-link"
                                    >
                                        #<?= htmlspecialchars(
                                            $paiement['commande_id']
                                        ); ?>
                                    </a>

                                </td>


                                <td>

                                    <?= htmlspecialchars(
                                        $paiement['nom']
                                        ?? 'Client inconnu'
                                    ); ?>

                                </td>


                                <td>

                                    <strong>

                                        <?= number_format(
                                            $paiement['montant'],
                                            0,
                                            ',',
                                            ' '
                                        ); ?>

                                        FCFA

                                    </strong>

                                </td>


                                <td>

                                    <?= htmlspecialchars(
                                        $methode
                                    ); ?>

                                </td>


                                <td>

                                    <form
                                        action="paiements.php"
                                        method="POST"
                                    >

                                        <input
                                            type="hidden"
                                            name="paiement_id"
                                            value="<?= $paiement['id']; ?>"
                                        >


                                        <select
                                            name="statut"
                                            class="payment-status-select"
                                            onchange="this.form.submit()"
                                        >

                                            <option
                                                value="En attente"
                                                <?= $paiement['statut'] === 'En attente'
                                                    ? 'selected'
                                                    : ''; ?>
                                            >
                                                En attente
                                            </option>


                                            <option
                                                value="Payé"
                                                <?= $paiement['statut'] === 'Payé'
                                                    ? 'selected'
                                                    : ''; ?>
                                            >
                                                Payé
                                            </option>


                                            <option
                                                value="Échoué"
                                                <?= $paiement['statut'] === 'Échoué'
                                                    ? 'selected'
                                                    : ''; ?>
                                            >
                                                Échoué
                                            </option>


                                            <option
                                                value="Remboursé"
                                                <?= $paiement['statut'] === 'Remboursé'
                                                    ? 'selected'
                                                    : ''; ?>
                                            >
                                                Remboursé
                                            </option>

                                        </select>

                                    </form>

                                </td>


                                <td>

                                    <?= date(
                                        'd/m/Y H:i',
                                        strtotime(
                                            $paiement['created_at']
                                        )
                                    ); ?>

                                </td>


                                <td>

                                    <a
                                        href="commande.php?id=<?= $paiement['commande_id']; ?>"
                                        class="view-button"
                                    >
                                        Voir commande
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