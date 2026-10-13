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
   MODIFIER LE STATUT DU PAIEMENT
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $paiementId = $_POST['paiement_id'] ?? 0;
    $statut = $_POST['statut'] ?? '';

    $statutsAutorises = [
        'En attente',
        'Payé',
        'Échoué',
        'Remboursé'
    ];

    if (
        is_numeric($paiementId) &&
        (int) $paiementId > 0 &&
        in_array($statut, $statutsAutorises, true)
    ) {

        $paiementId = (int) $paiementId;

        $stmt = $pdo->prepare("
            UPDATE paiements
            SET statut = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $statut,
            $paiementId
        ]);
    }

    header('Location: paiements.php');
    exit;
}


/* =========================================================
   RÉCUPÉRER LES PAIEMENTS
========================================================= */

$stmt = $pdo->query("
    SELECT
        paiements.id,
        paiements.commande_id,
        paiements.montant,
        paiements.methode,
        paiements.statut,
        paiements.created_at,
        paiements.transaction_id,
        paiements.reference,
        paiements.date_paiement,
        clients.nom

    FROM paiements

    INNER JOIN commandes
        ON paiements.commande_id = commandes.id

    LEFT JOIN clients
        ON commandes.client_id = clients.id

    ORDER BY paiements.created_at DESC
");

$paiements = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   STATISTIQUES
========================================================= */

$totalPaiements = count($paiements);

$totalMontant = 0;
$totalPaye = 0;
$totalAttente = 0;
$totalEchoue = 0;
$totalRembourse = 0;

foreach ($paiements as $paiement) {

    $montant = (float) $paiement['montant'];

    $totalMontant += $montant;

    switch ($paiement['statut']) {

        case 'Payé':
            $totalPaye += $montant;
            break;

        case 'En attente':
            $totalAttente += $montant;
            break;

        case 'Échoué':
            $totalEchoue += $montant;
            break;

        case 'Remboursé':
            $totalRembourse += $montant;
            break;
    }
}


/* =========================================================
   TITRE
========================================================= */

$pageTitle = 'Paiements';

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        Paiements | GlowCare Beauty
    </title>

    <link rel="stylesheet" href="admin.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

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


            <!-- =================================================
             TOPBAR
        ================================================== -->

            <?php require __DIR__ . '/includes/topbar.php'; ?>


            <div class="admin-content">


                <!-- =================================================
                 INTRODUCTION
            ================================================== -->

                <section class="dashboard-welcome">

                    <div class="dashboard-welcome-content">

                        <div class="dashboard-welcome-icon">
                            <i class="fa-solid fa-wallet"></i>
                        </div>

                        <div>

                            <span class="dashboard-welcome-label">
                                FINANCES
                            </span>

                            <h2>
                                Paiements
                            </h2>

                            <p>
                                Suivez les paiements et les transactions
                                liés aux commandes GlowCare Beauty.
                            </p>

                        </div>

                    </div>

                </section>


                <!-- =================================================
                 STATISTIQUES
            ================================================== -->

                <section class="dashboard-stats">


                    <!-- TOTAL -->

                    <div class="dashboard-stat-card">

                        <div class="dashboard-stat-icon">
                            <i class="fa-solid fa-wallet"></i>
                        </div>

                        <div class="dashboard-stat-content">

                            <span>
                                TOTAL DES PAIEMENTS
                            </span>

                            <strong>
                                <?= $totalPaiements; ?>
                            </strong>

                            <small>
                                transaction<?= $totalPaiements > 1 ? 's' : ''; ?>
                            </small>

                        </div>

                    </div>


                    <!-- PAYÉ -->

                    <div class="dashboard-stat-card">

                        <div class="dashboard-stat-icon stat-icon-green">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>

                        <div class="dashboard-stat-content">

                            <span>
                                MONTANT PAYÉ
                            </span>

                            <strong>
                                <?= formatPrix($totalPaye); ?>
                            </strong>

                            <small>
                                paiements confirmés
                            </small>

                        </div>

                    </div>


                    <!-- ATTENTE -->

                    <div class="dashboard-stat-card">

                        <div class="dashboard-stat-icon stat-icon-orange">
                            <i class="fa-solid fa-clock"></i>
                        </div>

                        <div class="dashboard-stat-content">

                            <span>
                                EN ATTENTE
                            </span>

                            <strong>
                                <?= formatPrix($totalAttente); ?>
                            </strong>

                            <small>
                                à traiter
                            </small>

                        </div>

                    </div>


                    <!-- REMBOURSÉ -->

                    <div class="dashboard-stat-card">

                        <div class="dashboard-stat-icon stat-icon-purple">
                            <i class="fa-solid fa-rotate-left"></i>
                        </div>

                        <div class="dashboard-stat-content">

                            <span>
                                REMBOURSÉ
                            </span>

                            <strong>
                                <?= formatPrix($totalRembourse); ?>
                            </strong>

                            <small>
                                montant remboursé
                            </small>

                        </div>

                    </div>


                </section>


                <!-- =================================================
                 RÉSUMÉ FINANCIER
            ================================================== -->

                <section class="payments-summary-card">

                    <div class="payments-summary-icon">

                        <i class="fa-solid fa-chart-line"></i>

                    </div>


                    <div class="payments-summary-content">

                        <span>
                            VOLUME TOTAL DES TRANSACTIONS
                        </span>

                        <strong>
                            <?= formatPrix($totalMontant); ?>
                        </strong>

                        <p>
                            Montant cumulé de toutes les transactions
                            enregistrées sur GlowCare Beauty.
                        </p>

                    </div>


                    <div class="payments-summary-items">


                        <div>

                            <span>
                                Payé
                            </span>

                            <strong class="payment-summary-paid">
                                <?= formatPrix($totalPaye); ?>
                            </strong>

                        </div>


                        <div>

                            <span>
                                En attente
                            </span>

                            <strong class="payment-summary-pending">
                                <?= formatPrix($totalAttente); ?>
                            </strong>

                        </div>


                        <div>

                            <span>
                                Échoué
                            </span>

                            <strong class="payment-summary-failed">
                                <?= formatPrix($totalEchoue); ?>
                            </strong>

                        </div>


                    </div>

                </section>


                <!-- =================================================
                 HISTORIQUE
            ================================================== -->

                <section class="admin-section">


                    <div class="admin-section-header">

                        <div>

                            <span class="admin-section-eyebrow">
                                TRANSACTIONS
                            </span>

                            <h2>
                                Historique des paiements
                            </h2>

                            <p>
                                Consultez et gérez les paiements associés
                                aux commandes.
                            </p>

                        </div>


                        <div class="admin-section-header-badge">

                            <i class="fa-solid fa-receipt"></i>

                            <?= $totalPaiements; ?>
                            paiement<?= $totalPaiements > 1 ? 's' : ''; ?>

                        </div>

                    </div>


                    <?php if (empty($paiements)): ?>


                        <!-- =================================================
                         AUCUN PAIEMENT
                    ================================================== -->

                        <div class="admin-empty-state">

                            <div class="admin-empty-icon">

                                <i class="fa-solid fa-wallet"></i>

                            </div>

                            <h3>
                                Aucun paiement
                            </h3>

                            <p>
                                Les paiements apparaîtront ici lorsqu'une
                                commande sera créée.
                            </p>

                        </div>


                    <?php else: ?>


                        <!-- =================================================
                         TABLEAU
                    ================================================== -->

                        <div class="admin-table-wrapper">

                            <table class="admin-table payments-admin-table">


                                <thead>

                                    <tr>

                                        <th>
                                            Paiement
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

                                        /* ============================
                                           MÉTHODE DE PAIEMENT
                                        ============================ */

                                        $methode =
                                            strtolower(
                                                trim(
                                                    $paiement['methode'] ?? ''
                                                )
                                            );


                                        if ($methode === 'wave') {

                                            $methodeLabel = 'Wave';
                                            $methodeIcon = 'fa-mobile-screen-button';
                                            $methodeClass = 'payment-wave';

                                        } elseif (
                                            in_array(
                                                $methode,
                                                [
                                                    'livraison',
                                                    'paiement_livraison',
                                                    'paiement_a_la_livraison'
                                                ],
                                                true
                                            )
                                        ) {

                                            $methodeLabel =
                                                'Paiement à la livraison';

                                            $methodeIcon =
                                                'fa-hand-holding-dollar';

                                            $methodeClass =
                                                'payment-delivery';

                                        } else {

                                            $methodeLabel =
                                                'Non renseigné';

                                            $methodeIcon =
                                                'fa-circle-question';

                                            $methodeClass =
                                                'payment-other';
                                        }


                                        /* ============================
                                           STATUT
                                        ============================ */

                                        $statut =
                                            $paiement['statut']
                                            ?? 'En attente';

                                        $statusClass = 'status-pending';
                                        $statusIcon = 'fa-clock';


                                        switch ($statut) {

                                            case 'Payé':

                                                $statusClass = 'status-paid';
                                                $statusIcon = 'fa-circle-check';

                                                break;

                                            case 'Échoué':

                                                $statusClass = 'status-failed';
                                                $statusIcon = 'fa-circle-xmark';

                                                break;

                                            case 'Remboursé':

                                                $statusClass = 'status-refunded';
                                                $statusIcon = 'fa-rotate-left';

                                                break;
                                        }


                                        /* ============================
                                           DATE
                                        ============================ */

                                        $datePaiement = '-';

                                        if (!empty($paiement['created_at'])) {

                                            $timestamp =
                                                strtotime(
                                                    $paiement['created_at']
                                                );

                                            if ($timestamp !== false) {

                                                $datePaiement =
                                                    date(
                                                        'd/m/Y',
                                                        $timestamp
                                                    );

                                                $heurePaiement =
                                                    date(
                                                        'H:i',
                                                        $timestamp
                                                    );
                                            }
                                        }

                                        ?>


                                        <tr>


                                            <!-- PAIEMENT -->

                                            <td>

                                                <div class="payment-number">

                                                    <span class="payment-number-icon">

                                                        <i class="fa-solid fa-receipt"></i>

                                                    </span>

                                                    <div>

                                                        <strong>
                                                            #<?= e($paiement['id']); ?>
                                                        </strong>

                                                        <?php if (!empty($paiement['reference'])): ?>

                                                            <small>
                                                                <?= e(
                                                                    $paiement['reference']
                                                                ); ?>
                                                            </small>

                                                        <?php else: ?>

                                                            <small>
                                                                Transaction GlowCare
                                                            </small>

                                                        <?php endif; ?>

                                                    </div>

                                                </div>

                                            </td>


                                            <!-- COMMANDE -->

                                            <td>

                                                <a href="commande.php?id=<?= (int) $paiement['commande_id']; ?>"
                                                    class="payment-order-link">

                                                    <span>
                                                        #<?= e(
                                                            $paiement['commande_id']
                                                        ); ?>
                                                    </span>

                                                    <i class="fa-solid fa-arrow-up-right-from-square"></i>

                                                </a>

                                            </td>


                                            <!-- CLIENT -->

                                            <td>

                                                <div class="payment-client">

                                                    <span class="payment-client-avatar">

                                                        <?= e(
                                                            strtoupper(
                                                                function_exists('mb_substr')
                                                                ? mb_substr(
                                                                    $paiement['nom'] ?? '?',
                                                                    0,
                                                                    1,
                                                                    'UTF-8'
                                                                )
                                                                : substr(
                                                                    $paiement['nom'] ?? '?',
                                                                    0,
                                                                    1
                                                                )
                                                            )
                                                        ); ?>

                                                    </span>

                                                    <strong>
                                                        <?= e(
                                                            $paiement['nom']
                                                            ?? 'Client inconnu'
                                                        ); ?>
                                                    </strong>

                                                </div>

                                            </td>


                                            <!-- MONTANT -->

                                            <td>

                                                <strong class="payment-amount">

                                                    <?= formatPrix(
                                                        $paiement['montant']
                                                    ); ?>

                                                </strong>

                                            </td>


                                            <!-- MÉTHODE -->

                                            <td>

                                                <div class="payment-method <?= e($methodeClass); ?>">

                                                    <span class="payment-method-icon">

                                                        <i class="fa-solid <?= e($methodeIcon); ?>"></i>

                                                    </span>

                                                    <span>
                                                        <?= e($methodeLabel); ?>
                                                    </span>

                                                </div>

                                            </td>


                                            <!-- STATUT -->

                                            <td>

                                                <form action="paiements.php" method="POST" class="payment-status-form">

                                                    <input type="hidden" name="paiement_id"
                                                        value="<?= (int) $paiement['id']; ?>">

                                                    <div class="payment-status-control">

                                                        <span class="status-badge <?= e($statusClass); ?>">

                                                            <i class="fa-solid <?= e($statusIcon); ?>"></i>

                                                            <?= e($statut); ?>

                                                        </span>


                                                        <select name="statut" class="payment-status-select"
                                                            onchange="this.form.submit()"
                                                            aria-label="Modifier le statut du paiement">

                                                            <option value="En attente" <?= $statut === 'En attente'
                                                                ? 'selected'
                                                                : ''; ?>>
                                                                En attente
                                                            </option>

                                                            <option value="Payé" <?= $statut === 'Payé'
                                                                ? 'selected'
                                                                : ''; ?>>
                                                                Payé
                                                            </option>

                                                            <option value="Échoué" <?= $statut === 'Échoué'
                                                                ? 'selected'
                                                                : ''; ?>>
                                                                Échoué
                                                            </option>

                                                            <option value="Remboursé" <?= $statut === 'Remboursé'
                                                                ? 'selected'
                                                                : ''; ?>>
                                                                Remboursé
                                                            </option>

                                                        </select>

                                                    </div>

                                                </form>

                                            </td>


                                            <!-- DATE -->

                                            <td>

                                                <div class="payment-date">

                                                    <strong>
                                                        <?= e($datePaiement); ?>
                                                    </strong>

                                                    <?php if (!empty($heurePaiement)): ?>

                                                        <span>
                                                            <?= e($heurePaiement); ?>
                                                        </span>

                                                    <?php endif; ?>

                                                </div>

                                            </td>


                                            <!-- ACTION -->

                                            <td>

                                                <a href="commande.php?id=<?= (int) $paiement['commande_id']; ?>"
                                                    class="admin-action-btn admin-action-view" title="Voir la commande">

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