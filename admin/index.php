<?php

/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================================================
   AUTHENTIFICATION
========================================================= */

require_once __DIR__ . '/auth.php';


/* =========================================================
   BASE DE DONNÉES
========================================================= */

require_once __DIR__ . '/../config/database.php';


/* =========================================================
   TITRE DE LA PAGE
========================================================= */

$pageTitle = "Dashboard";


/* =========================================================
   STATISTIQUES
========================================================= */

// Nombre total de commandes
$stmt = $pdo->query("
    SELECT COUNT(*) 
    FROM commandes
");

$totalCommandes = (int) $stmt->fetchColumn();


// Nombre total de clients
$stmt = $pdo->query("
    SELECT COUNT(*) 
    FROM clients
");

$totalClients = (int) $stmt->fetchColumn();


// Nombre total de produits
$stmt = $pdo->query("
    SELECT COUNT(*) 
    FROM produits
");

$totalProduits = (int) $stmt->fetchColumn();


// Chiffre d'affaires
$stmt = $pdo->query("
    SELECT COALESCE(SUM(total), 0)
    FROM commandes
    WHERE statut != 'Annulée'
");

$chiffreAffaires = (float) $stmt->fetchColumn();


// Commandes en attente
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM commandes
    WHERE statut = 'En attente'
");

$commandesEnAttente = (int) $stmt->fetchColumn();


// Commandes payées
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM commandes
    WHERE statut = 'Payée'
");

$commandesPayees = (int) $stmt->fetchColumn();


// Produits en rupture
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM produits
    WHERE stock <= 0
");

$produitsRupture = (int) $stmt->fetchColumn();


// Produits avec stock faible
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM produits
    WHERE stock > 0
    AND stock <= 5
");

$produitsStockFaible = (int) $stmt->fetchColumn();


/* =========================================================
   DERNIÈRES COMMANDES
========================================================= */

$stmt = $pdo->query("
    SELECT
        c.id,
        c.total,
        c.statut,
        c.mode_paiement,
        c.created_at,
        cl.nom AS client_nom
    FROM commandes c
    LEFT JOIN clients cl
        ON cl.id = c.client_id
    ORDER BY c.created_at DESC
    LIMIT 6
");

$dernieresCommandes = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   PRODUITS STOCK FAIBLE
========================================================= */

$stmt = $pdo->query("
    SELECT
        id,
        nom,
        prix,
        stock,
        image
    FROM produits
    WHERE stock <= 5
    ORDER BY stock ASC
    LIMIT 5
");

$produitsStock = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   FORMATTAGE
========================================================= */

function formatPrixAdmin($prix)
{
    return number_format(
        (float) $prix,
        0,
        ',',
        ' '
    ) . ' FCFA';
}


function paiementLabel($methode)
{
    switch ($methode) {

        case 'wave':
            return 'Wave';

        case 'livraison':
        case 'paiement_livraison':
            return 'À la livraison';

        default:
            return ucfirst(
                str_replace('_', ' ', (string) $methode)
            );
    }
}


function statutClasse($statut)
{
    switch ($statut) {

        case 'Payée':
            return 'status-paid';

        case 'Expédiée':
            return 'status-shipped';

        case 'Livrée':
            return 'status-delivered';

        case 'Annulée':
            return 'status-cancelled';

        default:
            return 'status-pending';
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
        Dashboard — GlowCare Beauty
    </title>


    <!-- FONT AWESOME -->

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
    >


    <!-- ADMIN CSS -->

    <link
        rel="stylesheet"
        href="admin.css"
    >

</head>


<body class="admin-body">


<!-- =========================================================
     OVERLAY MOBILE
========================================================= -->

<div
    class="admin-overlay"
    id="adminOverlay"
></div>


<!-- =========================================================
     SIDEBAR
========================================================= -->

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>


<!-- =========================================================
     CONTENU PRINCIPAL
========================================================= -->

<main class="admin-main">


    <!-- =====================================================
         TOPBAR
    ====================================================== -->

    <?php require_once __DIR__ . '/includes/topbar.php'; ?>


    <!-- =====================================================
         CONTENU
    ====================================================== -->

    <div class="admin-content">


        <!-- =================================================
             BANNIÈRE DE BIENVENUE
        ================================================== -->

        <section class="dashboard-welcome">

            <div class="dashboard-welcome-content">

                <span class="dashboard-welcome-label">
                    <i class="fa-solid fa-sparkles"></i>
                    ESPACE ADMINISTRATION
                </span>

                <h2>
                    Bonjour
                    <?= htmlspecialchars($_SESSION['admin_nom'] ?? 'Administrateur') ?>
                    👋
                </h2>

                <p>
                    Bienvenue dans votre espace GlowCare Beauty.
                    Gérez votre boutique, vos commandes et vos clients
                    depuis votre tableau de bord.
                </p>

                <div class="dashboard-welcome-actions">

                    <a
                        href="commandes.php"
                        class="dashboard-primary-btn"
                    >
                        <i class="fa-solid fa-bag-shopping"></i>
                        Voir les commandes
                    </a>

                    <a
                        href="../index.php"
                        target="_blank"
                        class="dashboard-secondary-btn"
                    >
                        <i class="fa-solid fa-store"></i>
                        Voir la boutique
                    </a>

                </div>

            </div>


          

        </section>



        <!-- =================================================
             STATISTIQUES PRINCIPALES
        ================================================== -->

        <section class="dashboard-stats">


            <!-- CHIFFRE AFFAIRES -->

            <div class="dashboard-stat-card stat-revenue">

                <div class="stat-card-top">

                    <div class="stat-icon">
                        <i class="fa-solid fa-wallet"></i>
                    </div>

                    <span class="stat-badge">
                        Boutique
                    </span>

                </div>

                <div class="stat-card-content">

                    <span class="stat-label">
                        Chiffre d'affaires
                    </span>

                    <strong class="stat-value">
                        <?= formatPrixAdmin($chiffreAffaires) ?>
                    </strong>

                    <span class="stat-description">
                        Total des commandes non annulées
                    </span>

                </div>

            </div>



            <!-- COMMANDES -->

            <div class="dashboard-stat-card">

                <div class="stat-card-top">

                    <div class="stat-icon">
                        <i class="fa-solid fa-bag-shopping"></i>
                    </div>

                    <?php if ($commandesEnAttente > 0): ?>

                        <span class="stat-badge stat-warning">
                            <?= $commandesEnAttente ?> en attente
                        </span>

                    <?php else: ?>

                        <span class="stat-badge stat-success">
                            Tout est à jour
                        </span>

                    <?php endif; ?>

                </div>

                <div class="stat-card-content">

                    <span class="stat-label">
                        Commandes
                    </span>

                    <strong class="stat-value">
                        <?= $totalCommandes ?>
                    </strong>

                    <span class="stat-description">
                        <?= $commandesPayees ?> commande(s) payée(s)
                    </span>

                </div>

            </div>



            <!-- CLIENTS -->

            <div class="dashboard-stat-card">

                <div class="stat-card-top">

                    <div class="stat-icon">
                        <i class="fa-solid fa-users"></i>
                    </div>

                    <span class="stat-badge">
                        Clients
                    </span>

                </div>

                <div class="stat-card-content">

                    <span class="stat-label">
                        Clients
                    </span>

                    <strong class="stat-value">
                        <?= $totalClients ?>
                    </strong>

                    <span class="stat-description">
                        Clients enregistrés
                    </span>

                </div>

            </div>



            <!-- PRODUITS -->

            <div class="dashboard-stat-card">

                <div class="stat-card-top">

                    <div class="stat-icon">
                        <i class="fa-solid fa-box-open"></i>
                    </div>

                    <?php if ($produitsRupture > 0): ?>

                        <span class="stat-badge stat-danger">
                            <?= $produitsRupture ?> rupture(s)
                        </span>

                    <?php else: ?>

                        <span class="stat-badge stat-success">
                            Stock disponible
                        </span>

                    <?php endif; ?>

                </div>

                <div class="stat-card-content">

                    <span class="stat-label">
                        Produits
                    </span>

                    <strong class="stat-value">
                        <?= $totalProduits ?>
                    </strong>

                    <span class="stat-description">
                        <?= $produitsStockFaible ?> stock(s) faible(s)
                    </span>

                </div>

            </div>

        </section>



        <!-- =================================================
             ZONE PRINCIPALE
        ================================================== -->

        <section class="dashboard-main-grid">


            <!-- =================================================
                 DERNIÈRES COMMANDES
            ================================================== -->

            <div class="dashboard-panel dashboard-orders-panel">

                <div class="dashboard-panel-header">

                    <div>

                        <span class="panel-eyebrow">
                            ACTIVITÉ RÉCENTE
                        </span>

                        <h3>
                            Dernières commandes
                        </h3>

                    </div>

                    <a href="commandes.php">
                        Voir tout
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>

                </div>


                <?php if (!empty($dernieresCommandes)): ?>

                    <div class="dashboard-orders-list">

                        <?php foreach ($dernieresCommandes as $commande): ?>

                            <div class="dashboard-order-item">


                                <div class="order-client-avatar">

                                    <i class="fa-solid fa-user"></i>

                                </div>


                                <div class="order-main-info">

                                    <strong>
                                        <?= htmlspecialchars(
                                            $commande['client_nom'] ?? 'Client'
                                        ) ?>
                                    </strong>

                                    <span>
                                        Commande #<?= (int) $commande['id'] ?>
                                    </span>

                                </div>


                                <div class="order-payment">

                                    <span>
                                        <?= htmlspecialchars(
                                            paiementLabel(
                                                $commande['mode_paiement']
                                            )
                                        ) ?>
                                    </span>

                                </div>


                                <div class="order-amount">

                                    <strong>
                                        <?= formatPrixAdmin($commande['total']) ?>
                                    </strong>

                                    <span>
                                        <?= date(
                                            'd/m/Y',
                                            strtotime($commande['created_at'])
                                        ) ?>
                                    </span>

                                </div>


                                <div class="order-status">

                                    <span
                                        class="admin-status <?= statutClasse($commande['statut']) ?>"
                                    >
                                        <?= htmlspecialchars($commande['statut']) ?>
                                    </span>

                                </div>


                                <a
                                    href="commande.php?id=<?= (int) $commande['id'] ?>"
                                    class="order-view-btn"
                                    title="Voir la commande"
                                >
                                    <i class="fa-solid fa-chevron-right"></i>
                                </a>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="dashboard-empty">

                        <div class="empty-icon">
                            <i class="fa-solid fa-bag-shopping"></i>
                        </div>

                        <h4>
                            Aucune commande
                        </h4>

                        <p>
                            Les nouvelles commandes apparaîtront ici.
                        </p>

                    </div>

                <?php endif; ?>

            </div>



            <!-- =================================================
                 STOCK
            ================================================== -->

            <div class="dashboard-panel dashboard-stock-panel">

                <div class="dashboard-panel-header">

                    <div>

                        <span class="panel-eyebrow">
                            INVENTAIRE
                        </span>

                        <h3>
                            Stock à surveiller
                        </h3>

                    </div>

                    <a href="produits.php">
                        Produits
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>

                </div>


                <?php if (!empty($produitsStock)): ?>

                    <div class="dashboard-stock-list">

                        <?php foreach ($produitsStock as $produit): ?>

                            <div class="dashboard-stock-item">


                                <div class="stock-product-image">

                                    <?php if (
                                        !empty($produit['image']) &&
                                        file_exists(
                                            __DIR__ . '/../assets/images/' . $produit['image']
                                        )
                                    ): ?>

                                        <img
                                            src="../assets/images/<?= htmlspecialchars($produit['image']) ?>"
                                            alt="<?= htmlspecialchars($produit['nom']) ?>"
                                        >

                                    <?php else: ?>

                                        <div class="stock-placeholder">
                                            <i class="fa-solid fa-box"></i>
                                        </div>

                                    <?php endif; ?>

                                </div>


                                <div class="stock-product-info">

                                    <strong>
                                        <?= htmlspecialchars($produit['nom']) ?>
                                    </strong>

                                    <span>
                                        <?= formatPrixAdmin($produit['prix']) ?>
                                    </span>

                                </div>


                                <div class="stock-number
                                    <?= (int) $produit['stock'] <= 0
                                        ? 'out'
                                        : 'low'
                                    ?>"
                                >

                                    <strong>
                                        <?= (int) $produit['stock'] ?>
                                    </strong>

                                    <span>
                                        <?= (int) $produit['stock'] === 1
                                            ? 'article'
                                            : 'articles'
                                        ?>
                                    </span>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="dashboard-empty dashboard-empty-small">

                        <div class="empty-icon">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>

                        <h4>
                            Stock en bonne santé
                        </h4>

                        <p>
                            Aucun produit ne nécessite une attention immédiate.
                        </p>

                    </div>

                <?php endif; ?>

            </div>

        </section>



        <!-- =================================================
             RACCOURCIS
        ================================================== -->

        <section class="dashboard-quick-actions">

            <div class="quick-actions-heading">

                <div>

                    <span class="panel-eyebrow">
                        ACCÈS RAPIDE
                    </span>

                    <h3>
                        Que souhaitez-vous faire ?
                    </h3>

                </div>

            </div>


            <div class="quick-actions-grid">


                <a
                    href="ajouter-produit.php"
                    class="quick-action-card"
                >

                    <div class="quick-action-icon">
                        <i class="fa-solid fa-plus"></i>
                    </div>

                    <div>
                        <strong>
                            Ajouter un produit
                        </strong>

                        <span>
                            Ajouter un nouvel article à la boutique
                        </span>
                    </div>

                    <i class="fa-solid fa-arrow-right quick-arrow"></i>

                </a>



                <a
                    href="ajouter-categorie.php"
                    class="quick-action-card"
                >

                    <div class="quick-action-icon">
                        <i class="fa-solid fa-layer-group"></i>
                    </div>

                    <div>
                        <strong>
                            Nouvelle catégorie
                        </strong>

                        <span>
                            Organiser les produits de la boutique
                        </span>
                    </div>

                    <i class="fa-solid fa-arrow-right quick-arrow"></i>

                </a>



                <a
                    href="clients.php"
                    class="quick-action-card"
                >

                    <div class="quick-action-icon">
                        <i class="fa-solid fa-user-plus"></i>
                    </div>

                    <div>
                        <strong>
                            Voir les clients
                        </strong>

                        <span>
                            Consulter votre clientèle
                        </span>
                    </div>

                    <i class="fa-solid fa-arrow-right quick-arrow"></i>

                </a>

            </div>

        </section>


    </div>

</main>


<!-- =========================================================
     JAVASCRIPT
========================================================= -->

<script src="admin.js"></script>

</body>

</html>