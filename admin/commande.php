
<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

$pageTitle = 'Détail de la commande';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

$statutsCommande = [
    'En attente',
    'En cours',
    'Expédiée',
    'Livrée',
    'Annulée'
];

$modesPaiement = [
    'wave' => 'Wave',
    'orange_money' => 'Orange Money',
    'especes' => 'Espèces',
    'paiement_livraison' => 'Paiement à la livraison',
    'autre' => 'Autre'
];

$statutsPayes = [
    'payé',
    'payée',
    'paid',
    'success',
    'payé avec succès'
];

/* =====================================================
   FONCTIONS
===================================================== */

function e($valeur): string
{
    return htmlspecialchars(
        (string) ($valeur ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function montantFCFA($montant): string
{
    return number_format((float) $montant, 0, ',', ' ') . ' FCFA';
}

function paiementEstPaye($statut, array $statutsPayes): bool
{
    return in_array(
        mb_strtolower(trim((string) $statut), 'UTF-8'),
        $statutsPayes,
        true
    );
}

function dateLisible($date): string
{
    if (empty($date)) {
        return '—';
    }

    try {
        return (new DateTime($date))->format('d/m/Y à H:i');
    } catch (Throwable $exception) {
        return '—';
    }
}

function obtenirColonnes(PDO $pdo, string $table): array
{
    $tablesAutorisees = ['commandes', 'paiements'];

    if (!in_array($table, $tablesAutorisees, true)) {
        throw new RuntimeException('Table non autorisée.');
    }

    $stmt = $pdo->query("SHOW COLUMNS FROM `$table`");

    return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
}

function redirigerCommande(int $id): void
{
    header('Location: commande.php?id=' . $id);
    exit;
}

/* =====================================================
   IDENTIFIANT ET MESSAGES
===================================================== */

$commandeId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPost = filter_input(INPUT_POST, 'commande_id', FILTER_VALIDATE_INT);

    if ($idPost) {
        $commandeId = $idPost;
    }
}

if (!$commandeId || $commandeId < 1) {
    header('Location: commandes.php');
    exit;
}

$messageSucces = $_SESSION['commande_message_succes'] ?? '';
unset($_SESSION['commande_message_succes']);

$messageErreur = '';

/* =====================================================
   TRAITEMENT DES FORMULAIRES
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $tokenSoumis = $_POST['csrf_token'] ?? '';

        if (
            !is_string($tokenSoumis) ||
            !hash_equals($csrfToken, $tokenSoumis)
        ) {
            throw new RuntimeException(
                'Votre session a expiré. Rechargez la page.'
            );
        }

        $action = $_POST['action'] ?? '';

        /* MODIFIER LA COMMANDE */

        if ($action === 'mettre_a_jour_commande') {
            $nouveauStatut = trim((string) ($_POST['statut'] ?? ''));
            $nouveauMode = trim((string) ($_POST['mode_paiement'] ?? ''));

            if (!in_array($nouveauStatut, $statutsCommande, true)) {
                throw new RuntimeException('Le statut sélectionné est invalide.');
            }

            if (!array_key_exists($nouveauMode, $modesPaiement)) {
                throw new RuntimeException('Le mode de paiement est invalide.');
            }

            $colonnes = obtenirColonnes($pdo, 'commandes');

            $champs = ['statut = ?'];
            $valeurs = [$nouveauStatut];

            if (in_array('mode_paiement', $colonnes, true)) {
                $champs[] = 'mode_paiement = ?';
                $valeurs[] = $nouveauMode;
            }

            $valeurs[] = $commandeId;

            $stmt = $pdo->prepare(
                'UPDATE commandes SET ' .
                implode(', ', $champs) .
                ' WHERE id = ?'
            );

            $stmt->execute($valeurs);

            $_SESSION['commande_message_succes'] =
                'Les informations de la commande ont été mises à jour.';

            redirigerCommande($commandeId);
        }

        /* ENREGISTRER UN PAIEMENT */

        elseif ($action === 'enregistrer_paiement') {
            $methode = trim((string) ($_POST['methode'] ?? ''));

            if (!array_key_exists($methode, $modesPaiement)) {
                throw new RuntimeException('Le mode de paiement est invalide.');
            }

            $pdo->beginTransaction();

            /*
             * Le verrou empêche deux requêtes simultanées
             * d'enregistrer le même solde.
             */
            $stmt = $pdo->prepare(
                'SELECT id, total, statut
                 FROM commandes
                 WHERE id = ?
                 FOR UPDATE'
            );

            $stmt->execute([$commandeId]);
            $commandeVerrouillee = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$commandeVerrouillee) {
                throw new RuntimeException('Commande introuvable.');
            }

            if ($commandeVerrouillee['statut'] === 'Annulée') {
                throw new RuntimeException(
                    'Impossible d’enregistrer un paiement pour une commande annulée.'
                );
            }

            $stmt = $pdo->prepare(
                'SELECT montant, statut
                 FROM paiements
                 WHERE commande_id = ?'
            );

            $stmt->execute([$commandeId]);
            $paiementsExistants = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $totalDejaPaye = 0;

            foreach ($paiementsExistants as $paiement) {
                if (paiementEstPaye($paiement['statut'], $statutsPayes)) {
                    $totalDejaPaye += (float) $paiement['montant'];
                }
            }

            $totalCommande = (float) $commandeVerrouillee['total'];

            $resteAPayer = max(
                0,
                round($totalCommande - $totalDejaPaye, 2)
            );

            if ($resteAPayer <= 0) {
                throw new RuntimeException(
                    'Cette commande est déjà entièrement payée.'
                );
            }

            $colonnesPaiements = obtenirColonnes($pdo, 'paiements');

            $donnees = [
                'commande_id' => $commandeId,
                'montant' => $resteAPayer,
                'methode' => $methode,
                'statut' => 'Payé'
            ];

            if (in_array('date_paiement', $colonnesPaiements, true)) {
                $donnees['date_paiement'] = date('Y-m-d H:i:s');
            }

            $colonnesInsert = [];
            $marqueurs = [];
            $valeursInsert = [];

            foreach ($donnees as $colonne => $valeur) {
                if (in_array($colonne, $colonnesPaiements, true)) {
                    $colonnesInsert[] = "`$colonne`";
                    $marqueurs[] = '?';
                    $valeursInsert[] = $valeur;
                }
            }

            if (empty($colonnesInsert)) {
                throw new RuntimeException(
                    'Impossible de préparer l’enregistrement du paiement.'
                );
            }

            $sql = 'INSERT INTO paiements (' .
                implode(', ', $colonnesInsert) .
                ') VALUES (' .
                implode(', ', $marqueurs) .
                ')';

            $stmt = $pdo->prepare($sql);
            $stmt->execute($valeursInsert);

            $pdo->commit();

            $_SESSION['commande_message_succes'] =
                'Le paiement de ' . montantFCFA($resteAPayer) .
                ' a été enregistré avec le statut Payé.';

            redirigerCommande($commandeId);
        }

        else {
            throw new RuntimeException('Action non reconnue.');
        }

    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if ($exception instanceof RuntimeException) {
            $messageErreur = $exception->getMessage();
        } else {
            error_log(
                'Erreur admin/commande.php : ' . $exception->getMessage()
            );

            $messageErreur =
                'Une erreur est survenue. Vérifiez les informations et réessayez.';
        }
    }
}

/* =====================================================
   CHARGER LA COMMANDE
===================================================== */

$stmt = $pdo->prepare(
    'SELECT
        c.id,
        c.client_id,
        c.total,
        c.statut,
        c.mode_paiement,
        c.created_at,
        cl.nom AS client_nom,
        cl.telephone AS client_telephone,
        cl.email AS client_email,
        cl.adresse AS client_adresse
    FROM commandes c
    LEFT JOIN clients cl ON cl.id = c.client_id
    WHERE c.id = ?
    LIMIT 1'
);

$stmt->execute([$commandeId]);
$commande = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$commande) {
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Commande introuvable | GlowCare Beauty</title>
    </head>
    <body style="font-family:Arial,sans-serif;padding:30px;color:#302b2e">
        <h1>Commande introuvable</h1>
        <p>Cette commande n'existe pas ou n'est plus disponible.</p>
        <a href="commandes.php">Retour aux commandes</a>
    </body>
    </html>
    <?php
    exit;
}

/* =====================================================
   CHARGER LES PRODUITS
===================================================== */

$stmt = $pdo->prepare(
    'SELECT
        cd.id,
        cd.produit_id,
        cd.quantite,
        cd.prix,
        p.nom AS produit_nom
    FROM commande_details cd
    LEFT JOIN produits p ON p.id = cd.produit_id
    WHERE cd.commande_id = ?
    ORDER BY cd.id ASC'
);

$stmt->execute([$commandeId]);
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalProduits = 0;

foreach ($articles as &$article) {
    $article['quantite'] = (int) $article['quantite'];
    $article['prix'] = (float) $article['prix'];
    $article['sous_total'] = $article['quantite'] * $article['prix'];

    $totalProduits += $article['sous_total'];
}

unset($article);

$totalCommande = (float) $commande['total'];

/*
 * Hypothèse conservée : le total de la commande comprend
 * les produits et les éventuels frais supplémentaires.
 */
$fraisSupplementaires = max(
    0,
    round($totalCommande - $totalProduits, 2)
);

/* =====================================================
   HISTORIQUE DES PAIEMENTS
===================================================== */

$stmt = $pdo->prepare(
    'SELECT
        id,
        montant,
        methode,
        statut,
        transaction_id,
        reference,
        date_paiement,
        created_at
    FROM paiements
    WHERE commande_id = ?
    ORDER BY COALESCE(date_paiement, created_at) DESC, id DESC'
);

$stmt->execute([$commandeId]);
$tousLesPaiements = $stmt->fetchAll(PDO::FETCH_ASSOC);

$paiementsAffiches = [];
$totalPaye = 0;
$totalEnAttente = 0;

foreach ($tousLesPaiements as $paiement) {
    $statutNormalise = mb_strtolower(
        trim((string) $paiement['statut']),
        'UTF-8'
    );

    if (paiementEstPaye($statutNormalise, $statutsPayes)) {
        $totalPaye += (float) $paiement['montant'];
        $paiementsAffiches[] = $paiement;
    } elseif (
        in_array(
            $statutNormalise,
            ['en attente', 'pending', 'processing'],
            true
        )
    ) {
        $totalEnAttente += (float) $paiement['montant'];
    }
}

$resteAPayer = max(0, round($totalCommande - $totalPaye, 2));
$paiementIntegral = $resteAPayer <= 0;

$modePaiementActuel = $commande['mode_paiement'] ?? '';

$modePaiementLibelle = $modesPaiement[$modePaiementActuel]
    ?? ($modePaiementActuel !== '' ? $modePaiementActuel : 'Non renseigné');

$statutNormalise = mb_strtolower(
    trim((string) $commande['statut']),
    'UTF-8'
);

$classeStatut = match ($statutNormalise) {
    'livrée', 'livree' => 'status-delivered',
    'expédiée', 'expediee' => 'status-shipped',
    'en cours' => 'status-progress',
    'annulée', 'annulee' => 'status-cancelled',
    default => 'status-pending'
};

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Commande #<?= e($commande['id']) ?> | GlowCare Beauty</title>

    <style>
        :root {
            --rose: #bd6685;
            --rose-fonce: #98445f;
            --rose-clair: #f9edf2;
            --texte: #302b2e;
            --secondaire: #82777c;
            --bordure: #eee5e9;
            --fond: #faf8f9;
            --blanc: #fff;
            --vert: #24784e;
            --vert-clair: #eaf7ef;
            --orange: #9a6818;
            --orange-clair: #fff5df;
            --rouge: #b43d4b;
            --rouge-clair: #fff0f1;
            --rayon: 14px;
            --ombre: 0 4px 18px rgba(55, 31, 42, .045);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--fond);
            color: var(--texte);
            font: 14px/1.55 Arial, Helvetica, sans-serif;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        button, input, select {
            font: inherit;
        }

        .page {
            width: min(1180px, calc(100% - 40px));
            margin: auto;
            padding: 28px 0 48px;
        }

        .topbar, .page-heading, .panel-header, .payment-top,
        .total-row, .payment-balance {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }

        .topbar {
            margin-bottom: 28px;
        }

        .back-link {
            color: var(--secondaire);
            font-weight: 700;
        }

        .back-link:hover {
            color: var(--rose-fonce);
        }

        .brand {
            color: var(--rose-fonce);
            font-weight: 800;
            letter-spacing: .4px;
        }

        .page-heading {
            align-items: flex-start;
            margin-bottom: 24px;
        }

        .eyebrow {
            margin: 0 0 5px;
            color: var(--secondaire);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        h1 {
            margin: 0;
            font-size: clamp(25px, 3vw, 32px);
            letter-spacing: -.7px;
        }

        h2 {
            margin: 0;
            font-size: 16px;
        }

        .order-date, .subtitle {
            color: var(--secondaire);
            font-size: 12px;
        }

        .order-date {
            margin: 6px 0 0;
        }

        .status {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 11px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 800;
            white-space: nowrap;
        }

        .status-delivered, .status-paid {
            color: var(--vert);
            background: var(--vert-clair);
        }

        .status-shipped, .status-progress {
            color: #4c5fa2;
            background: #eef1ff;
        }

        .status-pending {
            color: var(--orange);
            background: var(--orange-clair);
        }

        .status-cancelled, .status-unpaid {
            color: var(--rouge);
            background: var(--rouge-clair);
        }

        .notice {
            padding: 13px 16px;
            margin-bottom: 18px;
            border-radius: 10px;
            font-weight: 600;
        }

        .notice-success {
            color: var(--vert);
            background: var(--vert-clair);
        }

        .notice-error {
            color: var(--rouge);
            background: var(--rouge-clair);
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 22px;
        }

        .summary-card, .panel {
            min-width: 0;
            background: var(--blanc);
            border: 1px solid var(--bordure);
            border-radius: var(--rayon);
            box-shadow: var(--ombre);
        }

        .summary-card {
            padding: 20px;
        }

        .summary-label {
            margin-bottom: 9px;
            color: var(--secondaire);
            font-size: 12px;
            font-weight: 700;
        }

        .summary-value {
            font-size: clamp(19px, 2vw, 25px);
            font-weight: 800;
            letter-spacing: -.5px;
            overflow-wrap: anywhere;
        }

        .summary-foot {
            margin-top: 7px;
            color: var(--secondaire);
            font-size: 11px;
        }

        .content-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.65fr) minmax(285px, .85fr);
            align-items: start;
            gap: 20px;
        }

        .main-column, .side-column {
            display: grid;
            gap: 20px;
            min-width: 0;
        }

        .panel {
            overflow: hidden;
        }

        .panel-header {
            padding: 18px 20px;
            border-bottom: 1px solid var(--bordure);
        }

        .panel-header > div {
            min-width: 0;
        }

        .panel-header .subtitle {
            margin: 4px 0 0;
        }

        .panel-body {
            padding: 20px;
        }

        .customer-name {
            margin: 0 0 16px;
            font-size: 17px;
        }

        .detail-list {
            display: grid;
            gap: 14px;
        }

        .detail-item {
            display: grid;
            grid-template-columns: 100px minmax(0, 1fr);
            gap: 12px;
        }

        .detail-label {
            color: var(--secondaire);
            font-size: 12px;
        }

        .detail-value {
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .products-table {
            width: 100%;
            border-collapse: collapse;
        }

        .products-table th {
            padding: 12px 15px;
            color: var(--secondaire);
            background: #fcfafb;
            text-align: left;
            font-size: 10px;
            letter-spacing: .4px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .products-table td {
            padding: 15px;
            border-top: 1px solid var(--bordure);
            vertical-align: middle;
        }

        .products-table th:last-child,
        .products-table td:last-child {
            text-align: right;
        }

        .product-name {
            min-width: 120px;
            font-weight: 700;
        }

        .product-ref {
            margin-top: 3px;
            color: var(--secondaire);
            font-size: 11px;
        }

        .quantity, .unit-price, .line-total {
            white-space: nowrap;
        }

        .quantity {
            color: var(--secondaire);
        }

        .line-total {
            font-weight: 700;
        }

        .totals {
            padding: 18px 20px 20px;
            border-top: 1px solid var(--bordure);
        }

        .total-row {
            padding: 6px 0;
        }

        .total-row span:first-child {
            color: var(--secondaire);
        }

        .total-row strong {
            text-align: right;
        }

        .grand-total {
            margin-top: 9px;
            padding-top: 14px;
            border-top: 1px solid var(--bordure);
            font-size: 17px;
        }

        .grand-total span:first-child {
            color: var(--texte);
            font-weight: 800;
        }

        .payment-balance {
            margin-top: 14px;
            padding: 13px;
            border-radius: 9px;
            background: var(--rose-clair);
        }

        .payment-balance span {
            color: var(--rose-fonce);
            font-size: 12px;
        }

        .payment-balance strong {
            color: var(--rose-fonce);
            text-align: right;
        }

        .payment-entry {
            padding: 15px 0;
            border-bottom: 1px solid var(--bordure);
        }

        .payment-entry:first-child {
            padding-top: 0;
        }

        .payment-entry:last-child {
            padding-bottom: 0;
            border-bottom: 0;
        }

        .payment-top {
            align-items: flex-start;
        }

        .payment-method {
            font-weight: 700;
        }

        .payment-date, .payment-reference {
            margin-top: 4px;
            color: var(--secondaire);
            font-size: 11px;
            overflow-wrap: anywhere;
        }

        .payment-amount {
            font-weight: 800;
            white-space: nowrap;
        }

        .empty-state {
            padding: 20px 0;
            color: var(--secondaire);
            text-align: center;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-label {
            display: block;
            margin-bottom: 7px;
            font-size: 12px;
            font-weight: 700;
        }

        .form-control {
            display: block;
            width: 100%;
            min-height: 43px;
            padding: 10px 12px;
            color: var(--texte);
            background: #fff;
            border: 1px solid #e4d9de;
            border-radius: 8px;
            outline: none;
        }

        .form-control:focus {
            border-color: var(--rose);
            box-shadow: 0 0 0 3px rgba(189, 102, 133, .12);
        }

        .amount-field {
            display: flex;
            align-items: center;
            background: #fcfafb;
            font-weight: 800;
        }

        .button {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 43px;
            padding: 11px 15px;
            border: 0;
            border-radius: 8px;
            color: #fff;
            background: var(--rose);
            font-weight: 700;
            cursor: pointer;
        }

        .button:hover {
            background: var(--rose-fonce);
        }

        .button-secondary {
            color: var(--rose-fonce);
            background: var(--rose-clair);
        }

        .button-secondary:hover {
            color: #fff;
            background: var(--rose-fonce);
        }

        .helper-text {
            margin: 0 0 16px;
            color: var(--secondaire);
            font-size: 12px;
        }

        .payment-complete {
            padding: 14px;
            color: var(--vert);
            background: var(--vert-clair);
            border-radius: 10px;
            font-weight: 700;
        }

        .payment-complete small {
            display: block;
            margin-top: 5px;
            font-weight: 400;
        }

        @media (max-width: 850px) {
            .content-grid {
                grid-template-columns: 1fr;
            }

            .side-column {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                align-items: start;
            }
        }

        @media (max-width: 600px) {
            .page {
                width: calc(100% - 24px);
                padding-top: 18px;
            }

            .topbar {
                margin-bottom: 22px;
            }

            .page-heading {
                align-items: flex-start;
                flex-direction: column;
                gap: 12px;
            }

            .summary-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .summary-card {
                padding: 16px;
            }

            .summary-value {
                font-size: 22px;
            }

            .side-column {
                grid-template-columns: 1fr;
            }

            .panel-header, .panel-body {
                padding: 16px;
            }

            .products-table th, .products-table td {
                padding: 12px;
            }

            .detail-item {
                grid-template-columns: 85px minmax(0, 1fr);
            }
        }
    </style>
</head>

<body>
<div class="page">

    <nav class="topbar">
        <a href="commandes.php" class="back-link">← Retour aux commandes</a>
        <div class="brand">GlowCare Beauty</div>
    </nav>

    <header class="page-heading">
        <div>
            <p class="eyebrow">Gestion des commandes</p>
            <h1>Commande #<?= e($commande['id']) ?></h1>
            <p class="order-date">
                Créée le <?= e(dateLisible($commande['created_at'])) ?>
            </p>
        </div>

        <span class="status <?= e($classeStatut) ?>">
            <?= e($commande['statut']) ?>
        </span>
    </header>

    <?php if ($messageSucces !== ''): ?>
        <div class="notice notice-success" role="status">
            <?= e($messageSucces) ?>
        </div>
    <?php endif; ?>

    <?php if ($messageErreur !== ''): ?>
        <div class="notice notice-error" role="alert">
            <?= e($messageErreur) ?>
        </div>
    <?php endif; ?>

    <!-- RÉSUMÉ FINANCIER -->

    <section class="summary-grid" aria-label="Résumé financier">

        <article class="summary-card">
            <div class="summary-label">Total de la commande</div>
            <div class="summary-value"><?= e(montantFCFA($totalCommande)) ?></div>
            <div class="summary-foot"><?= count($articles) ?> ligne(s) de produit</div>
        </article>

        <article class="summary-card">
            <div class="summary-label">Total payé</div>
            <div class="summary-value"><?= e(montantFCFA($totalPaye)) ?></div>
            <div class="summary-foot">Paiements confirmés</div>
        </article>

        <article class="summary-card">
            <div class="summary-label">Reste à payer</div>
            <div class="summary-value"><?= e(montantFCFA($resteAPayer)) ?></div>
            <div class="summary-foot">
                <?= $paiementIntegral ? 'Commande entièrement réglée' : 'Solde à régler' ?>
            </div>
        </article>

    </section>

    <div class="content-grid">

        <main class="main-column">

            <!-- CLIENT -->

            <section class="panel">
                <div class="panel-header">
                    <h2>Informations du client</h2>
                </div>

                <div class="panel-body">
                    <h3 class="customer-name">
                        <?= e($commande['client_nom'] ?: 'Client non renseigné') ?>
                    </h3>

                    <div class="detail-list">

                        <div class="detail-item">
                            <div class="detail-label">Téléphone</div>
                            <div class="detail-value">
                                <?php if (!empty($commande['client_telephone'])): ?>
                                    <a href="tel:<?= e($commande['client_telephone']) ?>">
                                        <?= e($commande['client_telephone']) ?>
                                    </a>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="detail-item">
                            <div class="detail-label">E-mail</div>
                            <div class="detail-value">
                                <?= e($commande['client_email'] ?: '—') ?>
                            </div>
                        </div>

                        <div class="detail-item">
                            <div class="detail-label">Adresse</div>
                            <div class="detail-value">
                                <?= nl2br(e($commande['client_adresse'] ?: 'Non renseignée')) ?>
                            </div>
                        </div>

                        <div class="detail-item">
                            <div class="detail-label">Paiement</div>
                            <div class="detail-value"><?= e($modePaiementLibelle) ?></div>
                        </div>

                    </div>
                </div>
            </section>

            <!-- PRODUITS -->

            <section class="panel">
                <div class="panel-header">
                    <div>
                        <h2>Articles commandés</h2>
                        <p class="subtitle">Produits, quantités et montants</p>
                    </div>
                </div>

                <?php if (empty($articles)): ?>
                    <div class="panel-body">
                        <div class="empty-state">
                            Aucun article n'est associé à cette commande.
                        </div>
                    </div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="products-table">
                            <thead>
                            <tr>
                                <th>Produit</th>
                                <th>Qté</th>
                                <th>Prix unitaire</th>
                                <th>Total</th>
                            </tr>
                            </thead>

                            <tbody>
                            <?php foreach ($articles as $article): ?>
                                <tr>
                                    <td>
                                        <div class="product-name">
                                            <?= e($article['produit_nom'] ?: 'Produit indisponible') ?>
                                        </div>
                                        <div class="product-ref">
                                            Réf. #<?= e($article['produit_id'] ?? '—') ?>
                                        </div>
                                    </td>
                                    <td class="quantity">
                                        × <?= e($article['quantite']) ?>
                                    </td>
                                    <td class="unit-price">
                                        <?= e(montantFCFA($article['prix'])) ?>
                                    </td>
                                    <td class="line-total">
                                        <?= e(montantFCFA($article['sous_total'])) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <div class="totals">
                    <div class="total-row">
                        <span>Sous-total des produits</span>
                        <strong><?= e(montantFCFA($totalProduits)) ?></strong>
                    </div>

                    <?php if ($fraisSupplementaires > 0): ?>
                        <div class="total-row">
                            <span>Livraison et frais supplémentaires</span>
                            <strong><?= e(montantFCFA($fraisSupplementaires)) ?></strong>
                        </div>
                    <?php endif; ?>

                    <div class="total-row grand-total">
                        <span>Total de la commande</span>
                        <strong><?= e(montantFCFA($totalCommande)) ?></strong>
                    </div>

                    <div class="payment-balance">
                        <span><?= $paiementIntegral ? 'État du règlement' : 'Reste à payer' ?></span>
                        <strong>
                            <?= $paiementIntegral ? 'Entièrement payé' : e(montantFCFA($resteAPayer)) ?>
                        </strong>
                    </div>
                </div>
            </section>

            <!-- HISTORIQUE DES PAIEMENTS -->

            <section class="panel">
                <div class="panel-header">
                    <div>
                        <h2>Historique des paiements</h2>
                        <p class="subtitle">Paiements confirmés pour cette commande</p>
                    </div>

                    <span class="status status-paid">
                        <?= count($paiementsAffiches) ?> paiement(s)
                    </span>
                </div>

                <div class="panel-body">
                    <?php if (empty($paiementsAffiches)): ?>
                        <div class="empty-state">
                            Aucun paiement confirmé pour cette commande.
                        </div>
                    <?php else: ?>
                        <?php foreach ($paiementsAffiches as $paiement): ?>
                            <article class="payment-entry">
                                <div class="payment-top">
                                    <div>
                                        <div class="payment-method">
                                            <?= e(
                                                $modesPaiement[$paiement['methode']]
                                                ?? ($paiement['methode'] ?: 'Paiement')
                                            ) ?>
                                        </div>

                                        <div class="payment-date">
                                            <?= e(dateLisible(
                                                $paiement['date_paiement']
                                                ?: $paiement['created_at']
                                            )) ?>
                                        </div>
                                    </div>

                                    <div class="payment-amount">
                                        <?= e(montantFCFA($paiement['montant'])) ?>
                                    </div>
                                </div>

                                <?php
                                $referencePaiement = $paiement['reference']
                                    ?: $paiement['transaction_id']
                                    ?: '';
                                ?>

                                <?php if ($referencePaiement !== ''): ?>
                                    <div class="payment-reference">
                                        Référence : <?= e($referencePaiement) ?>
                                    </div>
                                <?php endif; ?>

                                <div style="margin-top:8px">
                                    <span class="status status-paid">
                                        <?= e($paiement['statut']) ?>
                                    </span>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

        </main>

        <aside class="side-column">

            <!-- MODIFIER LA COMMANDE -->

            <section class="panel">
                <div class="panel-header">
                    <div>
                        <h2>Modifier la commande</h2>
                        <p class="subtitle">Statut et mode de paiement</p>
                    </div>
                </div>

                <div class="panel-body">
                    <form method="POST" action="commande.php?id=<?= e($commandeId) ?>">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="commande_id" value="<?= e($commandeId) ?>">
                        <input type="hidden" name="action" value="mettre_a_jour_commande">

                        <div class="form-group">
                            <label class="form-label" for="statut">
                                Statut de la commande
                            </label>

                            <select class="form-control" id="statut" name="statut" required>
                                <?php foreach ($statutsCommande as $statut): ?>
                                    <option
                                        value="<?= e($statut) ?>"
                                        <?= $commande['statut'] === $statut ? 'selected' : '' ?>
                                    >
                                        <?= e($statut) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="mode_paiement">
                                Mode de paiement
                            </label>

                            <select class="form-control" id="mode_paiement" name="mode_paiement" required>
                                <?php foreach ($modesPaiement as $valeur => $libelle): ?>
                                    <option
                                        value="<?= e($valeur) ?>"
                                        <?= $modePaiementActuel === $valeur ? 'selected' : '' ?>
                                    >
                                        <?= e($libelle) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="submit" class="button button-secondary">
                            Enregistrer les modifications
                        </button>
                    </form>
                </div>
            </section>

            <!-- ENREGISTRER UN PAIEMENT -->

            <section class="panel">
                <div class="panel-header">
                    <div>
                        <h2>Enregistrer un paiement</h2>
                        <p class="subtitle">Confirmation d'un règlement reçu</p>
                    </div>
                </div>

                <div class="panel-body">
                    <?php if ($paiementIntegral): ?>

                        <div class="payment-complete">
                            Commande entièrement payée.
                            <small>Aucun paiement supplémentaire n'est nécessaire.</small>
                        </div>

                    <?php elseif ($commande['statut'] === 'Annulée'): ?>

                        <div class="notice notice-error">
                            Cette commande est annulée. Aucun paiement ne peut être enregistré.
                        </div>

                    <?php else: ?>

                        <p class="helper-text">
                            Vérifiez que le paiement a réellement été reçu avant de le confirmer.
                        </p>

                        <form
                            method="POST"
                            action="commande.php?id=<?= e($commandeId) ?>"
                            onsubmit="return confirm('Confirmez-vous avoir reçu ce paiement ?');"
                        >
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="commande_id" value="<?= e($commandeId) ?>">
                            <input type="hidden" name="action" value="enregistrer_paiement">

                            <div class="form-group">
                                <label class="form-label" for="montant_restant">
                                    Montant restant à encaisser
                                </label>

                                <div class="form-control amount-field" id="montant_restant">
                                    <?= e(montantFCFA($resteAPayer)) ?>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="methode">
                                    Mode de paiement utilisé
                                </label>

                                <select class="form-control" id="methode" name="methode" required>
                                    <?php foreach ($modesPaiement as $valeur => $libelle): ?>
                                        <option
                                            value="<?= e($valeur) ?>"
                                            <?= $modePaiementActuel === $valeur ? 'selected' : '' ?>
                                        >
                                            <?= e($libelle) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <button type="submit" class="button">
                                Confirmer le paiement
                            </button>
                        </form>

                    <?php endif; ?>
                </div>
            </section>

        </aside>

    </div>
</div>
</body>
</html>
