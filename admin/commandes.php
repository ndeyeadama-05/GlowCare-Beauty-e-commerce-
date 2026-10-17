
<?php

session_start();

require '../config/database.php';
require 'auth.php';

/* =========================================================
   CONFIGURATION
========================================================= */

$pageTitle = "Commandes";

$statutsAutorises = [
    'En attente',
    'Confirmée',
    'En préparation',
    'Expédiée',
    'Livrée',
    'Annulée'
];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

/* =========================================================
   MODIFIER LE STATUT DE LA COMMANDE
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $commandeId = $_POST['commande_id'] ?? 0;
    $statut = $_POST['statut'] ?? '';
    $tokenRecu = $_POST['csrf_token'] ?? '';

    if (
        !is_string($tokenRecu) ||
        !hash_equals($csrfToken, $tokenRecu)
    ) {
        http_response_code(403);
        exit('Requête refusée. Rechargez la page et réessayez.');
    }

    if (
        is_numeric($commandeId) &&
        (int) $commandeId > 0 &&
        in_array($statut, $statutsAutorises, true)
    ) {
        $stmt = $pdo->prepare("
            UPDATE commandes
            SET statut = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $statut,
            (int) $commandeId
        ]);
    }

    header('Location: commandes.php');
    exit;
}

/* =========================================================
   RECHERCHE ET FILTRES
========================================================= */

$recherche = trim($_GET['recherche'] ?? '');
$filtreStatut = $_GET['statut'] ?? '';

$where = [];
$params = [];

if ($recherche !== '') {

    $where[] = "
        (
            commandes.id LIKE ?
            OR clients.nom LIKE ?
            OR clients.telephone LIKE ?
            OR clients.email LIKE ?
        )
    ";

    $search = '%' . $recherche . '%';

    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
}

if (
    $filtreStatut !== '' &&
    in_array($filtreStatut, $statutsAutorises, true)
) {

    /*
     * Compatibilité avec les anciennes commandes :
     * l'ancien statut « Payée » est affiché comme
     * « Confirmée » dans le suivi de la commande.
     */

    if ($filtreStatut === 'Confirmée') {

        $where[] = "
            commandes.statut IN ('Confirmée', 'Payée')
        ";

    } else {

        $where[] = 'commandes.statut = ?';
        $params[] = $filtreStatut;
    }
}

/* =========================================================
   RÉCUPÉRER LES COMMANDES ET LE STATUT DU PAIEMENT
========================================================= */

$sql = "
    SELECT
        commandes.id,
        commandes.total,

        CASE
            WHEN commandes.statut = 'Payée'
                THEN 'Confirmée'
            ELSE commandes.statut
        END AS statut,

        commandes.mode_paiement,
        commandes.created_at,

        clients.nom,
        clients.telephone,
        clients.email,

        COALESCE(
            paiements_resume.statut_paiement,
            'Non payé'
        ) AS statut_paiement

    FROM commandes

    LEFT JOIN clients
        ON commandes.client_id = clients.id

    LEFT JOIN (
        SELECT
            commande_id,

            CASE
                WHEN SUM(
                    CASE
                        WHEN LOWER(statut) IN (
                            'payé',
                            'payée',
                            'paid',
                            'success',
                            'payé avec succès'
                        )
                        THEN 1
                        ELSE 0
                    END
                ) > 0
                    THEN 'Payé'

                WHEN COUNT(*) > 0
                    THEN 'En attente'

                ELSE 'Non payé'
            END AS statut_paiement

        FROM paiements

        GROUP BY commande_id

    ) AS paiements_resume
        ON paiements_resume.commande_id = commandes.id
";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= "
    ORDER BY commandes.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================================================
   STATISTIQUES DES COMMANDES ET DES PAIEMENTS
========================================================= */

$stmt = $pdo->query("
    SELECT
        COUNT(*) AS total,

        SUM(
            CASE
                WHEN statut = 'En attente' THEN 1
                ELSE 0
            END
        ) AS attente,

        SUM(
            CASE
                WHEN statut = 'Expédiée' THEN 1
                ELSE 0
            END
        ) AS expediees,

        SUM(
            CASE
                WHEN statut = 'Livrée' THEN 1
                ELSE 0
            END
        ) AS livrees,

        SUM(
            CASE
                WHEN statut = 'Annulée' THEN 1
                ELSE 0
            END
        ) AS annulees

    FROM commandes
");

$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$totalCommandes = (int) ($stats['total'] ?? 0);
$commandesAttente = (int) ($stats['attente'] ?? 0);
$commandesLivrees = (int) ($stats['livrees'] ?? 0);
$commandesAnnulees = (int) ($stats['annulees'] ?? 0);

/*
 * Le chiffre d'affaires et le nombre de commandes payées
 * sont calculés depuis la table paiements.
 *
 * Une commande n'est pas considérée comme payée simplement
 * parce qu'elle a été confirmée ou livrée.
 */

$stmt = $pdo->query("
    SELECT
        COALESCE(
            SUM(
                CASE
                    WHEN LOWER(statut) IN (
                        'payé',
                        'payée',
                        'paid',
                        'success',
                        'payé avec succès'
                    )
                    THEN montant
                    ELSE 0
                END
            ),
            0
        ) AS chiffre_affaires,

        COUNT(
            DISTINCT CASE
                WHEN LOWER(statut) IN (
                    'payé',
                    'payée',
                    'paid',
                    'success',
                    'payé avec succès'
                )
                THEN commande_id
                ELSE NULL
            END
        ) AS commandes_payees

    FROM paiements
");

$statsPaiements = $stmt->fetch(PDO::FETCH_ASSOC);

$chiffreAffaires = (float) (
    $statsPaiements['chiffre_affaires'] ?? 0
);

$commandesPayees = (int) (
    $statsPaiements['commandes_payees'] ?? 0
);

/* =========================================================
   FONCTIONS D'AFFICHAGE
========================================================= */

function statutClasse($statut)
{
    switch ($statut) {

        case 'Confirmée':
            return 'status-info';

        case 'En préparation':
            return 'status-info';

        case 'Expédiée':
            return 'status-info';

        case 'Livrée':
            return 'status-success';

        case 'Annulée':
            return 'status-danger';

        case 'En attente':
        default:
            return 'status-warning';
    }
}

function statutIcone($statut)
{
    switch ($statut) {

        case 'Confirmée':
            return 'fa-circle-check';

        case 'En préparation':
            return 'fa-box';

        case 'Expédiée':
            return 'fa-truck-fast';

        case 'Livrée':
            return 'fa-box-open';

        case 'Annulée':
            return 'fa-circle-xmark';

        case 'En attente':
        default:
            return 'fa-clock';
    }
}

function paiementClasse($statut)
{
    switch ($statut) {

        case 'Payé':
            return 'status-success';

        case 'En attente':
            return 'status-warning';

        case 'Non payé':
        default:
            return 'status-danger';
    }
}

function paiementIcone($statut)
{
    switch ($statut) {

        case 'Payé':
            return 'fa-circle-check';

        case 'En attente':
            return 'fa-clock';

        case 'Non payé':
        default:
            return 'fa-circle-xmark';
    }
}

function modePaiementLabel($mode)
{
    switch ($mode) {

        case 'wave':
            return 'Wave';

        case 'whatsapp':
            return 'À convenir sur WhatsApp';

        case 'livraison':
        case 'paiement_livraison':
        case 'paiement_a_la_livraison':
            return 'Paiement à la livraison';

        default:
            return $mode ?: 'Non renseigné';
    }
}

function modePaiementIcone($mode)
{
    switch ($mode) {

        case 'wave':
            return 'fa-mobile-screen-button';

        case 'whatsapp':
            return 'fa-brands fa-whatsapp';

        case 'livraison':
        case 'paiement_livraison':
        case 'paiement_a_la_livraison':
            return 'fa-truck';

        default:
            return 'fa-wallet';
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

    <title>Commandes — GlowCare Beauty</title>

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

    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <main class="admin-main">

        <?php require __DIR__ . '/includes/topbar.php'; ?>

        <section class="admin-content">

            <!-- EN-TÊTE -->

            <div class="dashboard-welcome">

                <div class="dashboard-welcome-content">

                    <span class="dashboard-welcome-badge">
                        <i class="fa-solid fa-bag-shopping"></i>
                        Gestion des ventes
                    </span>

                    <h1>Vos commandes</h1>

                    <p>
                        Suivez les commandes de vos clientes,
                        leur paiement et leur livraison depuis
                        un seul espace.
                    </p>

                </div>

            </div>

            <!-- STATISTIQUES -->

            <div class="dashboard-stats">

                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon">
                        <i class="fa-solid fa-bag-shopping"></i>
                    </div>

                    <div class="dashboard-stat-content">

                        <span>Total commandes</span>

                        <strong><?= $totalCommandes; ?></strong>

                        <small>Toutes les commandes</small>

                    </div>

                </div>

                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon">
                        <i class="fa-solid fa-clock"></i>
                    </div>

                    <div class="dashboard-stat-content">

                        <span>En attente</span>

                        <strong><?= $commandesAttente; ?></strong>

                        <small>À traiter</small>

                    </div>

                </div>

                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>

                    <div class="dashboard-stat-content">

                        <span>Commandes payées</span>

                        <strong><?= $commandesPayees; ?></strong>

                        <small>Paiements enregistrés comme payés</small>

                    </div>

                </div>

                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon">
                        <i class="fa-solid fa-truck-fast"></i>
                    </div>

                    <div class="dashboard-stat-content">

                        <span>Livrées</span>

                        <strong><?= $commandesLivrees; ?></strong>

                        <small>Commandes terminées</small>

                    </div>

                </div>

            </div>

            <!-- CHIFFRE D'AFFAIRES -->

            <section class="admin-section orders-revenue-card">

                <div class="orders-revenue-content">

                    <div class="orders-revenue-icon">
                        <i class="fa-solid fa-chart-line"></i>
                    </div>

                    <div>

                        <span>Montant des paiements confirmés</span>

                        <strong>
                            <?= number_format(
                                $chiffreAffaires,
                                0,
                                ',',
                                ' '
                            ); ?>
                            FCFA
                        </strong>

                    </div>

                </div>

                <div class="orders-revenue-details">

                    <span>
                        <i class="fa-solid fa-circle-check"></i>
                        <?= $commandesPayees; ?> commande(s) payée(s)
                    </span>

                    <span>
                        <i class="fa-solid fa-box"></i>
                        <?= $commandesLivrees; ?> livrée(s)
                    </span>

                    <?php if ($commandesAnnulees > 0): ?>

                        <span>
                            <i class="fa-solid fa-circle-xmark"></i>
                            <?= $commandesAnnulees; ?> annulée(s)
                        </span>

                    <?php endif; ?>

                </div>

            </section>

            <!-- FILTRES -->

            <section class="admin-section">

                <div class="admin-section-header">

                    <div>

                        <span class="admin-section-kicker">
                            Recherche
                        </span>

                        <h2>Trouver une commande</h2>

                        <p>
                            Recherchez rapidement une commande ou
                            filtrez-la par statut.
                        </p>

                    </div>

                    <div class="admin-section-icon">
                        <i class="fa-solid fa-filter"></i>
                    </div>

                </div>

                <form
                    method="GET"
                    action="commandes.php"
                    class="admin-search-form"
                >

                    <div class="admin-search-box">

                        <i class="fa-solid fa-magnifying-glass"></i>

                        <input
                            type="search"
                            name="recherche"
                            value="<?= htmlspecialchars(
                                $recherche,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                            placeholder="N° commande, nom, téléphone ou email..."
                        >

                    </div>

                    <select
                        name="statut"
                        class="admin-filter-select"
                    >

                        <option value="">Tous les statuts</option>

                        <?php foreach ($statutsAutorises as $statutOption): ?>

                            <option
                                value="<?= htmlspecialchars(
                                    $statutOption,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>"
                                <?= $filtreStatut === $statutOption
                                    ? 'selected'
                                    : ''; ?>
                            >
                                <?= htmlspecialchars(
                                    $statutOption,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <button
                        type="submit"
                        class="admin-btn admin-btn-primary"
                    >
                        <i class="fa-solid fa-filter"></i>
                        Filtrer
                    </button>

                    <?php if ($recherche !== '' || $filtreStatut !== ''): ?>

                        <a
                            href="commandes.php"
                            class="admin-btn admin-btn-light"
                        >
                            <i class="fa-solid fa-rotate-left"></i>
                            Réinitialiser
                        </a>

                    <?php endif; ?>

                </form>

            </section>

            <!-- LISTE DES COMMANDES -->

            <section class="admin-section">

                <div class="admin-section-header">

                    <div>

                        <span class="admin-section-kicker">
                            Commandes
                        </span>

                        <h2>Liste des commandes</h2>

                        <p>
                            <?= count($commandes); ?>
                            résultat<?= count($commandes) > 1 ? 's' : ''; ?>
                            affiché<?= count($commandes) > 1 ? 's' : ''; ?>
                        </p>

                    </div>

                    <div class="admin-section-icon">
                        <i class="fa-solid fa-list-check"></i>
                    </div>

                </div>

                <?php if (empty($commandes)): ?>

                    <div class="admin-empty-state">

                        <div class="admin-empty-icon">
                            <i class="fa-solid fa-bag-shopping"></i>
                        </div>

                        <h3>Aucune commande trouvée</h3>

                        <?php if ($recherche !== '' || $filtreStatut !== ''): ?>

                            <p>
                                Aucune commande ne correspond
                                à vos critères de recherche.
                            </p>

                            <a
                                href="commandes.php"
                                class="admin-btn admin-btn-primary"
                            >
                                <i class="fa-solid fa-rotate-left"></i>
                                Voir toutes les commandes
                            </a>

                        <?php else: ?>

                            <p>
                                Les commandes de vos clientes
                                apparaîtront ici.
                            </p>

                        <?php endif; ?>

                    </div>

                <?php else: ?>

                    <div class="admin-table-wrapper">

                        <table class="admin-table orders-admin-table">

                            <thead>

                                <tr>
                                    <th>Commande</th>
                                    <th>Cliente</th>
                                    <th>Total</th>
                                    <th>Paiement</th>
                                    <th>Statut commande</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($commandes as $commande): ?>

                                    <?php

                                    $statut = $commande['statut']
                                        ?? 'En attente';

                                    $classeStatut = statutClasse($statut);
                                    $iconeStatut = statutIcone($statut);

                                    $mode = $commande['mode_paiement'] ?? '';

                                    $modeLabel = modePaiementLabel($mode);
                                    $modeIcone = modePaiementIcone($mode);

                                    $statutPaiement = $commande['statut_paiement']
                                        ?? 'Non payé';

                                    $classePaiement = paiementClasse(
                                        $statutPaiement
                                    );

                                    $iconePaiement = paiementIcone(
                                        $statutPaiement
                                    );

                                    ?>

                                    <tr>

                                        <!-- NUMÉRO -->

                                        <td>

                                            <div class="order-number">

                                                <span class="order-number-icon">
                                                    <i class="fa-solid fa-receipt"></i>
                                                </span>

                                                <div>

                                                    <strong>
                                                        #<?= (int) $commande['id']; ?>
                                                    </strong>

                                                    <small>Commande</small>

                                                </div>

                                            </div>

                                        </td>

                                        <!-- CLIENTE -->

                                        <td>

                                            <div class="order-client">

                                                <div class="order-client-avatar">

                                                    <?= htmlspecialchars(
                                                        mb_strtoupper(
                                                            mb_substr(
                                                                $commande['nom'] ?? 'C',
                                                                0,
                                                                1,
                                                                'UTF-8'
                                                            ),
                                                            'UTF-8'
                                                        ),
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>

                                                </div>

                                                <div>

                                                    <strong>
                                                        <?= htmlspecialchars(
                                                            $commande['nom']
                                                                ?? 'Client inconnu',
                                                            ENT_QUOTES,
                                                            'UTF-8'
                                                        ); ?>
                                                    </strong>

                                                    <?php if (!empty($commande['telephone'])): ?>

                                                        <small>
                                                            <i class="fa-solid fa-phone"></i>
                                                            <?= htmlspecialchars(
                                                                $commande['telephone'],
                                                                ENT_QUOTES,
                                                                'UTF-8'
                                                            ); ?>
                                                        </small>

                                                    <?php endif; ?>

                                                </div>

                                            </div>

                                        </td>

                                        <!-- TOTAL -->

                                        <td>

                                            <div class="order-total">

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

                                        </td>

                                        <!-- PAIEMENT -->

                                        <td>

                                            <div class="payment-method">

                                                <span class="payment-method-icon">

                                                    <i class="<?= htmlspecialchars(
                                                        $modeIcone,
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>"></i>

                                                </span>

                                                <span>
                                                    <?= htmlspecialchars(
                                                        $modeLabel,
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>
                                                </span>

                                            </div>

                                            <div style="margin-top: 8px;">

                                                <span class="admin-status <?= $classePaiement; ?>">

                                                    <i class="fa-solid <?= $iconePaiement; ?>"></i>

                                                    <?= htmlspecialchars(
                                                        $statutPaiement,
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>

                                                </span>

                                            </div>

                                        </td>

                                        <!-- STATUT DE LA COMMANDE -->

                                        <td>

                                            <form
                                                action="commandes.php"
                                                method="POST"
                                                class="order-status-form"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= htmlspecialchars(
                                                        $csrfToken,
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="commande_id"
                                                    value="<?= (int) $commande['id']; ?>"
                                                >

                                                <div class="status-control">

                                                    <span class="admin-status <?= $classeStatut; ?>">

                                                        <i class="fa-solid <?= $iconeStatut; ?>"></i>

                                                        <?= htmlspecialchars(
                                                            $statut,
                                                            ENT_QUOTES,
                                                            'UTF-8'
                                                        ); ?>

                                                    </span>

                                                    <select
                                                        name="statut"
                                                        class="status-select"
                                                        onchange="this.form.submit()"
                                                        aria-label="Modifier le statut de la commande"
                                                    >

                                                        <?php foreach ($statutsAutorises as $statutOption): ?>

                                                            <option
                                                                value="<?= htmlspecialchars(
                                                                    $statutOption,
                                                                    ENT_QUOTES,
                                                                    'UTF-8'
                                                                ); ?>"
                                                                <?= $statut === $statutOption
                                                                    ? 'selected'
                                                                    : ''; ?>
                                                            >
                                                                <?= htmlspecialchars(
                                                                    $statutOption,
                                                                    ENT_QUOTES,
                                                                    'UTF-8'
                                                                ); ?>
                                                            </option>

                                                        <?php endforeach; ?>

                                                    </select>

                                                </div>

                                            </form>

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

                                                <small>
                                                    <?= date(
                                                        'H:i',
                                                        strtotime(
                                                            $commande['created_at']
                                                        )
                                                    ); ?>
                                                </small>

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

                                                <span>Voir</span>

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

<div class="admin-overlay"></div>

<script src="admin.js"></script>

</body>
</html>
