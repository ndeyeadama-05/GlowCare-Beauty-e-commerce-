<?php

session_start();

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Produits';


/* =========================================================
   SUPPRIMER UN PRODUIT
========================================================= */

if (
    isset($_GET['supprimer']) &&
    is_numeric($_GET['supprimer'])
) {

    $id = (int) $_GET['supprimer'];

    $stmt = $pdo->prepare("
        DELETE FROM produits
        WHERE id = ?
    ");

    $stmt->execute([$id]);

    header("Location: produits.php");
    exit;
}


/* =========================================================
   RECHERCHE
========================================================= */

$recherche = trim($_GET['recherche'] ?? '');

$categorieFiltre = isset($_GET['categorie'])
    && is_numeric($_GET['categorie'])
    ? (int) $_GET['categorie']
    : 0;


/* =========================================================
   RÉCUPÉRER LES CATÉGORIES
========================================================= */

$stmtCategories = $pdo->query("
    SELECT
        id,
        nom
    FROM categories
    ORDER BY nom ASC
");

$categories = $stmtCategories->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   RÉCUPÉRER LES PRODUITS
========================================================= */

$sql = "
    SELECT
        produits.*,
        categories.nom AS categorie_nom

    FROM produits

    LEFT JOIN categories
        ON produits.categorie_id = categories.id

    WHERE 1 = 1
";

$params = [];


/* RECHERCHE */

if ($recherche !== '') {

    $sql .= "
        AND (
            produits.nom LIKE ?
            OR produits.description LIKE ?
            OR categories.nom LIKE ?
        )
    ";

    $mot = '%' . $recherche . '%';

    $params[] = $mot;
    $params[] = $mot;
    $params[] = $mot;
}


/* FILTRE CATÉGORIE */

if ($categorieFiltre > 0) {

    $sql .= "
        AND produits.categorie_id = ?
    ";

    $params[] = $categorieFiltre;
}


$sql .= "
    ORDER BY produits.created_at DESC
";


$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$produits = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   STATISTIQUES
========================================================= */

$totalProduits = count($produits);

$totalStock = 0;
$ruptures = 0;
$populaires = 0;
$nouveautes = 0;

foreach ($produits as $produit) {

    $totalStock += (int) $produit['stock'];

    if ((int) $produit['stock'] <= 0) {
        $ruptures++;
    }

    if ((int) $produit['populaire'] === 1) {
        $populaires++;
    }

    if ((int) $produit['nouveaute'] === 1) {
        $nouveautes++;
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
        Produits — GlowCare Beauty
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


        <div class="admin-content">


            <!-- =================================================
                 EN-TÊTE PRODUITS
            ================================================== -->

            <section class="dashboard-welcome">

                <div class="dashboard-welcome-content">

                    <h2>
                        Ma collection de produits ✨
                    </h2>

                    <p>
                        Gérez facilement les produits GlowCare Beauty,
                        leurs prix, leurs stocks, leurs catégories
                        et leur visibilité dans votre boutique.
                    </p>

                </div>

            </section>


            <!-- =================================================
                 STATISTIQUES
            ================================================== -->

            <section class="dashboard-stats">


                <!-- TOTAL -->

                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon">
                        <i class="fa-solid fa-box-open"></i>
                    </div>

                    <h3>
                        Produits affichés
                    </h3>

                    <strong>
                        <?= $totalProduits ?>
                    </strong>

                </div>


                <!-- STOCK -->

                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon">
                        <i class="fa-solid fa-cubes-stacked"></i>
                    </div>

                    <h3>
                        Stock total
                    </h3>

                    <strong>
                        <?= $totalStock ?>
                    </strong>

                </div>


                <!-- POPULAIRES -->

                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon">
                        <i class="fa-solid fa-heart"></i>
                    </div>

                    <h3>
                        Populaires
                    </h3>

                    <strong>
                        <?= $populaires ?>
                    </strong>

                </div>


                <!-- NOUVEAUTÉS -->

                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon">
                        <i class="fa-solid fa-sparkles"></i>
                    </div>

                    <h3>
                        Nouveautés
                    </h3>

                    <strong>
                        <?= $nouveautes ?>
                    </strong>

                </div>


            </section>


            <!-- =================================================
                 BARRE DE RECHERCHE / FILTRES
            ================================================== -->

            <section class="admin-section">


                <div class="admin-section-header">

                    <div>

                        <h2>
                            Catalogue
                        </h2>

                    </div>


                    <a
                        href="ajouter-produit.php"
                        class="admin-btn admin-btn-primary"
                    >

                        <i class="fa-solid fa-plus"></i>

                        Ajouter un produit

                    </a>

                </div>


                <div class="admin-section-body">


                    <form
                        method="GET"
                        action="produits.php"
                        class="admin-form"
                    >

                        <div
                            style="
                                display:grid;
                                grid-template-columns:minmax(0,2fr) minmax(180px,1fr) auto;
                                gap:12px;
                                align-items:end;
                            "
                        >


                            <!-- RECHERCHE -->

                            <div class="admin-form-group">

                                <label for="recherche">
                                    Rechercher un produit
                                </label>

                                <div
                                    style="
                                        position:relative;
                                    "
                                >

                                    <i
                                        class="fa-solid fa-magnifying-glass"
                                        style="
                                            position:absolute;
                                            left:14px;
                                            top:50%;
                                            transform:translateY(-50%);
                                            color:#e85d83;
                                            font-size:12px;
                                        "
                                    ></i>

                                    <input
                                        type="text"
                                        id="recherche"
                                        name="recherche"
                                        value="<?= htmlspecialchars($recherche) ?>"
                                        placeholder="Nom, description ou catégorie..."
                                        style="padding-left:39px;"
                                    >

                                </div>

                            </div>


                            <!-- CATÉGORIE -->

                            <div class="admin-form-group">

                                <label for="categorie">
                                    Catégorie
                                </label>

                                <select
                                    name="categorie"
                                    id="categorie"
                                >

                                    <option value="0">
                                        Toutes les catégories
                                    </option>

                                    <?php foreach ($categories as $categorie): ?>

                                        <option
                                            value="<?= (int) $categorie['id'] ?>"
                                            <?= $categorieFiltre === (int) $categorie['id']
                                                ? 'selected'
                                                : '' ?>
                                        >

                                            <?= htmlspecialchars(
                                                $categorie['nom']
                                            ) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>


                            <!-- BOUTON -->

                            <button
                                type="submit"
                                class="admin-btn admin-btn-primary"
                            >

                                <i class="fa-solid fa-filter"></i>

                                Filtrer

                            </button>


                        </div>


                        <?php if (
                            $recherche !== '' ||
                            $categorieFiltre > 0
                        ): ?>

                            <div
                                style="
                                    margin-top:13px;
                                "
                            >

                                <a
                                    href="produits.php"
                                    class="admin-btn admin-btn-secondary"
                                >

                                    <i class="fa-solid fa-rotate-left"></i>

                                    Réinitialiser

                                </a>

                            </div>

                        <?php endif; ?>

                    </form>

                </div>

            </section>


            <!-- =================================================
                 RÉSULTAT
            ================================================== -->

            <section class="admin-section">


                <div class="admin-section-header">

                    <div>

                        <h2>
                            <?= $totalProduits ?>
                            produit<?= $totalProduits > 1 ? 's' : '' ?>
                        </h2>

                    </div>


                    <?php if ($ruptures > 0): ?>

                        <span class="admin-status danger">

                            <i
                                class="fa-solid fa-triangle-exclamation"
                                style="margin-right:5px;"
                            ></i>

                            <?= $ruptures ?>
                            rupture<?= $ruptures > 1 ? 's' : '' ?>

                        </span>

                    <?php else: ?>

                        <span class="admin-status success">

                            <i
                                class="fa-solid fa-circle-check"
                                style="margin-right:5px;"
                            ></i>

                            Stock disponible

                        </span>

                    <?php endif; ?>

                </div>


                <?php if (empty($produits)): ?>


                    <!-- =================================================
                         AUCUN PRODUIT
                    ================================================== -->

                    <div class="admin-empty">

                        <div class="admin-empty-icon">

                            <i class="fa-solid fa-box-open"></i>

                        </div>

                        <h3>
                            Aucun produit trouvé
                        </h3>

                        <p>
                            Aucun produit ne correspond à votre recherche.
                        </p>


                        <div
                            style="
                                margin-top:18px;
                            "
                        >

                            <a
                                href="ajouter-produit.php"
                                class="admin-btn admin-btn-primary"
                            >

                                <i class="fa-solid fa-plus"></i>

                                Ajouter un produit

                            </a>

                        </div>

                    </div>


                <?php else: ?>


                    <!-- =================================================
                         TABLEAU
                    ================================================== -->

                    <div class="admin-table-wrapper">

                        <table class="admin-table">


                            <thead>

                                <tr>

                                    <th>
                                        Produit
                                    </th>

                                    <th>
                                        Catégorie
                                    </th>

                                    <th>
                                        Prix
                                    </th>

                                    <th>
                                        Stock
                                    </th>

                                    <th>
                                        Visibilité
                                    </th>

                                    <th>
                                        Actions
                                    </th>

                                </tr>

                            </thead>


                            <tbody>


                                <?php foreach ($produits as $produit): ?>


                                    <tr>


                                        <!-- =================================
                                             PRODUIT
                                        ================================== -->

                                        <td>

                                            <div class="admin-table-product">


                                                <?php if (
                                                    !empty($produit['image'])
                                                ): ?>

                                                    <img
                                                        src="../assets/images/<?= htmlspecialchars(
                                                            $produit['image']
                                                        ) ?>"
                                                        alt="<?= htmlspecialchars(
                                                            $produit['nom']
                                                        ) ?>"
                                                    >

                                                <?php else: ?>

                                                    <div
                                                        style="
                                                            width:48px;
                                                            height:48px;
                                                            display:flex;
                                                            align-items:center;
                                                            justify-content:center;
                                                            flex-shrink:0;
                                                            background:#fff0f4;
                                                            color:#e85d83;
                                                            border-radius:11px;
                                                        "
                                                    >

                                                        <i class="fa-solid fa-image"></i>

                                                    </div>

                                                <?php endif; ?>


                                                <div>

                                                    <strong>

                                                        <?= htmlspecialchars(
                                                            $produit['nom']
                                                        ) ?>

                                                    </strong>


                                                    <?php if (
                                                        !empty(
                                                            $produit['description']
                                                        )
                                                    ): ?>

                                                        <span>

                                                            <?= htmlspecialchars(
                                                                mb_strimwidth(
                                                                    strip_tags(
                                                                        $produit['description']
                                                                    ),
                                                                    0,
                                                                    48,
                                                                    '...'
                                                                )
                                                            ) ?>

                                                        </span>

                                                    <?php else: ?>

                                                        <span>
                                                            Produit GlowCare
                                                        </span>

                                                    <?php endif; ?>

                                                </div>

                                            </div>

                                        </td>


                                        <!-- =================================
                                             CATÉGORIE
                                        ================================== -->

                                        <td>

                                            <span
                                                class="admin-status neutral"
                                            >

                                                <i
                                                    class="fa-solid fa-layer-group"
                                                    style="margin-right:5px;"
                                                ></i>

                                                <?= htmlspecialchars(
                                                    $produit['categorie_nom']
                                                    ?? 'Sans catégorie'
                                                ) ?>

                                            </span>

                                        </td>


                                        <!-- =================================
                                             PRIX
                                        ================================== -->

                                        <td>

                                            <strong
                                                style="
                                                    color:#d9466d;
                                                    font-size:13px;
                                                "
                                            >

                                                <?= number_format(
                                                    $produit['prix'],
                                                    0,
                                                    ',',
                                                    ' '
                                                ) ?>

                                                FCFA

                                            </strong>


                                            <?php if (
                                                !empty(
                                                    $produit['ancien_prix']
                                                )
                                                &&
                                                $produit['ancien_prix']
                                                    > $produit['prix']
                                            ): ?>

                                                <span
                                                    style="
                                                        display:block;
                                                        margin-top:3px;
                                                        color:#a69aa0;
                                                        font-size:10px;
                                                        text-decoration:line-through;
                                                    "
                                                >

                                                    <?= number_format(
                                                        $produit['ancien_prix'],
                                                        0,
                                                        ',',
                                                        ' '
                                                    ) ?>

                                                    FCFA

                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- =================================
                                             STOCK
                                        ================================== -->

                                        <td>

                                            <?php if (
                                                (int) $produit['stock'] > 0
                                            ): ?>

                                                <span
                                                    class="admin-status success"
                                                >

                                                    <i
                                                        class="fa-solid fa-cubes-stacked"
                                                        style="margin-right:5px;"
                                                    ></i>

                                                    <?= (int) $produit['stock'] ?>

                                                </span>

                                            <?php else: ?>

                                                <span
                                                    class="admin-status danger"
                                                >

                                                    <i
                                                        class="fa-solid fa-circle-exclamation"
                                                        style="margin-right:5px;"
                                                    ></i>

                                                    Rupture

                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- =================================
                                             VISIBILITÉ
                                        ================================== -->

                                        <td>

                                            <div
                                                style="
                                                    display:flex;
                                                    flex-wrap:wrap;
                                                    gap:5px;
                                                "
                                            >


                                                <?php if (
                                                    (int) $produit['populaire']
                                                    === 1
                                                ): ?>

                                                    <span
                                                        class="admin-status success"
                                                    >

                                                        <i
                                                            class="fa-solid fa-heart"
                                                            style="margin-right:4px;"
                                                        ></i>

                                                        Populaire

                                                    </span>

                                                <?php endif; ?>


                                                <?php if (
                                                    (int) $produit['nouveaute']
                                                    === 1
                                                ): ?>

                                                    <span
                                                        class="admin-status pending"
                                                    >

                                                        <i
                                                            class="fa-solid fa-sparkles"
                                                            style="margin-right:4px;"
                                                        ></i>

                                                        Nouveau

                                                    </span>

                                                <?php endif; ?>


                                                <?php if (
                                                    (int) $produit['populaire']
                                                    !== 1
                                                    &&
                                                    (int) $produit['nouveaute']
                                                    !== 1
                                                ): ?>

                                                    <span
                                                        style="
                                                            color:#a69aa0;
                                                            font-size:10px;
                                                        "
                                                    >
                                                        Standard
                                                    </span>

                                                <?php endif; ?>

                                            </div>

                                        </td>


                                        <!-- =================================
                                             ACTIONS
                                        ================================== -->

                                        <td>

                                            <div class="admin-actions">


                                                <a
                                                    href="modifier-produit.php?id=<?= (int) $produit['id'] ?>"
                                                    class="admin-action"
                                                    title="Modifier"
                                                >

                                                    <i
                                                        class="fa-solid fa-pen"
                                                    ></i>

                                                </a>


                                                <a
                                                    href="produits.php?supprimer=<?= (int) $produit['id'] ?>"
                                                    class="admin-action delete-link"
                                                    title="Supprimer"
                                                >

                                                    <i
                                                        class="fa-solid fa-trash"
                                                    ></i>

                                                </a>

                                            </div>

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


<!-- =========================================================
     JAVASCRIPT
========================================================= -->

<script src="admin.js"></script>


</body>

</html>