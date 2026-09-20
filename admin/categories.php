<?php

session_start();

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Catégories';

$erreurs = [];


/* =========================================================
   SUPPRIMER UNE CATÉGORIE
========================================================= */

if (
    isset($_GET['supprimer']) &&
    is_numeric($_GET['supprimer'])
) {

    $id = (int) $_GET['supprimer'];

    if ($id > 0) {

        /* Vérifier si la catégorie contient des produits */

        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM produits
            WHERE categorie_id = ?
        ");

        $stmt->execute([$id]);

        $nombreProduits = (int) $stmt->fetchColumn();


        if ($nombreProduits > 0) {

            $erreurs[] =
                "Impossible de supprimer cette catégorie car elle contient encore des produits.";

        } else {

            /* Récupérer l'image avant suppression */

            $stmt = $pdo->prepare("
                SELECT image
                FROM categories
                WHERE id = ?
            ");

            $stmt->execute([$id]);

            $categorieASupprimer =
                $stmt->fetch(PDO::FETCH_ASSOC);


            /* Supprimer la catégorie */

            $stmt = $pdo->prepare("
                DELETE FROM categories
                WHERE id = ?
            ");

            $stmt->execute([$id]);


            /* Supprimer également son image */

            if (
                $categorieASupprimer &&
                !empty($categorieASupprimer['image'])
            ) {

                $fichierImage =
                    __DIR__
                    . '/../assets/images/'
                    . $categorieASupprimer['image'];


                if (is_file($fichierImage)) {

                    @unlink($fichierImage);
                }
            }


            header("Location: categories.php");
            exit;
        }
    }
}


/* =========================================================
   RECHERCHE
========================================================= */

$recherche =
    trim($_GET['recherche'] ?? '');


/* =========================================================
   RÉCUPÉRER LES CATÉGORIES
========================================================= */

$sql = "
    SELECT
        categories.*,
        COUNT(produits.id) AS nombre_produits

    FROM categories

    LEFT JOIN produits
        ON produits.categorie_id = categories.id
";


$params = [];


if ($recherche !== '') {

    $sql .= "
        WHERE categories.nom LIKE ?
    ";

    $params[] = '%' . $recherche . '%';
}


$sql .= "
    GROUP BY categories.id
    ORDER BY categories.created_at DESC
";


$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   STATISTIQUES
========================================================= */

$totalCategories =
    count($categories);


$totalProduits = 0;

$categoriesAvecProduits = 0;

$categoriesVides = 0;


foreach ($categories as $categorie) {

    $nombre =
        (int) $categorie['nombre_produits'];

    $totalProduits += $nombre;


    if ($nombre > 0) {

        $categoriesAvecProduits++;

    } else {

        $categoriesVides++;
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
        Catégories — GlowCare Beauty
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
                 INTRODUCTION
            ================================================== -->

            <section class="dashboard-welcome">

                <div class="dashboard-welcome-content">

                    <span
                        style="
                            display:inline-flex;
                            align-items:center;
                            gap:7px;
                            margin-bottom:8px;
                            padding:6px 10px;
                            border-radius:999px;
                            background:#fff0f4;
                            color:#d9466d;
                            font-size:10px;
                            font-weight:800;
                            text-transform:uppercase;
                            letter-spacing:.5px;
                        "
                    >

                        <i class="fa-solid fa-layer-group"></i>

                        Organisation

                    </span>


                    <h2>
                        Vos catégories 🌸
                    </h2>

                    <p>
                        Organisez facilement les produits de
                        GlowCare Beauty et gardez une boutique
                        claire et élégante.
                    </p>

                </div>


                <a
                    href="ajouter-categorie.php"
                    class="admin-btn admin-btn-primary"
                >

                    <i class="fa-solid fa-plus"></i>

                    Ajouter une catégorie

                </a>

            </section>


            <!-- =================================================
                 MESSAGE D'ERREUR
            ================================================== -->

            <?php if (!empty($erreurs)): ?>

                <div class="admin-alert error">

                    <i class="fa-solid fa-circle-exclamation"></i>

                    <div>

                        <?php foreach ($erreurs as $erreur): ?>

                            <div>
                                <?= htmlspecialchars($erreur) ?>
                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

            <?php endif; ?>


            <!-- =================================================
                 STATISTIQUES
            ================================================== -->

            <section class="dashboard-stats">


                <!-- TOTAL CATÉGORIES -->

                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon pink">

                        <i class="fa-solid fa-layer-group"></i>

                    </div>

                    <div>

                        <span class="dashboard-stat-label">
                            Catégories
                        </span>

                        <strong class="dashboard-stat-value">
                            <?= $totalCategories ?>
                        </strong>

                        <small>
                            catégories affichées
                        </small>

                    </div>

                </div>


                <!-- PRODUITS -->

                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon purple">

                        <i class="fa-solid fa-box-open"></i>

                    </div>

                    <div>

                        <span class="dashboard-stat-label">
                            Produits
                        </span>

                        <strong class="dashboard-stat-value">
                            <?= $totalProduits ?>
                        </strong>

                        <small>
                            produits répartis
                        </small>

                    </div>

                </div>


                <!-- CATÉGORIES ACTIVES -->

                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon green">

                        <i class="fa-solid fa-circle-check"></i>

                    </div>

                    <div>

                        <span class="dashboard-stat-label">
                            Avec produits
                        </span>

                        <strong class="dashboard-stat-value">
                            <?= $categoriesAvecProduits ?>
                        </strong>

                        <small>
                            catégories utilisées
                        </small>

                    </div>

                </div>


                <!-- CATÉGORIES VIDES -->

                <div class="dashboard-stat-card">

                    <div class="dashboard-stat-icon orange">

                        <i class="fa-solid fa-folder-open"></i>

                    </div>

                    <div>

                        <span class="dashboard-stat-label">
                            Vides
                        </span>

                        <strong class="dashboard-stat-value">
                            <?= $categoriesVides ?>
                        </strong>

                        <small>
                            sans produit
                        </small>

                    </div>

                </div>


            </section>


            <!-- =================================================
                 RECHERCHE
            ================================================== -->

            <section class="admin-section">

                <div class="admin-section-header">

                    <div>

                        <h2>
                            Rechercher une catégorie
                        </h2>

                        <p>
                            Retrouvez rapidement une catégorie.
                        </p>

                    </div>

                </div>


                <div class="admin-section-body">


                    <form
                        method="GET"
                        action="categories.php"
                        style="
                            display:grid;
                            grid-template-columns:minmax(0,1fr) auto auto;
                            gap:12px;
                            align-items:end;
                        "
                    >


                        <div class="admin-form-group">

                            <label for="recherche">
                                Recherche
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
                                        left:15px;
                                        top:50%;
                                        transform:translateY(-50%);
                                        color:#a69aa0;
                                        pointer-events:none;
                                    "
                                ></i>

                                <input
                                    type="search"
                                    id="recherche"
                                    name="recherche"
                                    value="<?= htmlspecialchars($recherche) ?>"
                                    placeholder="Rechercher une catégorie..."
                                    style="
                                        padding-left:44px;
                                    "
                                >

                            </div>

                        </div>


                        <button
                            type="submit"
                            class="admin-btn admin-btn-primary"
                        >

                            <i class="fa-solid fa-magnifying-glass"></i>

                            Rechercher

                        </button>


                        <?php if ($recherche !== ''): ?>

                            <a
                                href="categories.php"
                                class="admin-btn admin-btn-secondary"
                            >

                                <i class="fa-solid fa-rotate-left"></i>

                                Réinitialiser

                            </a>

                        <?php endif; ?>


                    </form>

                </div>

            </section>


            <!-- =================================================
                 CATÉGORIES
            ================================================== -->

            <section class="admin-section">


                <div class="admin-section-header">

                    <div>

                        <h2>
                            Toutes les catégories
                        </h2>

                        <p>

                            <?= $totalCategories ?>

                            catégorie<?= $totalCategories > 1 ? 's' : '' ?>

                            <?= $recherche !== ''
                                ? ' trouvée' . ($totalCategories > 1 ? 's' : '')
                                : ' enregistrée' . ($totalCategories > 1 ? 's' : '') ?>

                        </p>

                    </div>


                    <a
                        href="ajouter-categorie.php"
                        class="admin-btn admin-btn-primary"
                    >

                        <i class="fa-solid fa-plus"></i>

                        Nouvelle catégorie

                    </a>

                </div>


                <div class="admin-section-body">


                    <?php if (empty($categories)): ?>


                        <!-- =================================================
                             EMPTY STATE
                        ================================================== -->

                        <div class="empty-state">

                            <div
                                style="
                                    width:70px;
                                    height:70px;
                                    margin:0 auto 18px;
                                    display:flex;
                                    align-items:center;
                                    justify-content:center;
                                    border-radius:22px;
                                    background:#fff0f4;
                                    color:#e85d83;
                                    font-size:28px;
                                "
                            >

                                <i class="fa-solid fa-layer-group"></i>

                            </div>


                            <?php if ($recherche !== ''): ?>

                                <h2>
                                    Aucune catégorie trouvée
                                </h2>

                                <p>
                                    Aucune catégorie ne correspond à
                                    « <?= htmlspecialchars($recherche) ?> ».
                                </p>


                                <a
                                    href="categories.php"
                                    class="admin-btn admin-btn-secondary"
                                    style="margin-top:18px;"
                                >

                                    <i class="fa-solid fa-rotate-left"></i>

                                    Voir toutes les catégories

                                </a>

                            <?php else: ?>

                                <h2>
                                    Aucune catégorie
                                </h2>

                                <p>
                                    Commencez par créer votre première
                                    catégorie.
                                </p>


                                <a
                                    href="ajouter-categorie.php"
                                    class="admin-btn admin-btn-primary"
                                    style="margin-top:18px;"
                                >

                                    <i class="fa-solid fa-plus"></i>

                                    Ajouter une catégorie

                                </a>

                            <?php endif; ?>

                        </div>


                    <?php else: ?>


                        <!-- =================================================
                             GRILLE
                        ================================================== -->

                        <div
                            class="admin-categories-grid"
                            style="
                                display:grid;
                                grid-template-columns:
                                    repeat(auto-fill,minmax(230px,1fr));
                                gap:20px;
                            "
                        >


                            <?php foreach ($categories as $categorie): ?>

                                <article
                                    class="admin-category-card"
                                    style="
                                        overflow:hidden;
                                    "
                                >


                                    <!-- IMAGE -->

                                    <div
                                        style="
                                            position:relative;
                                            height:190px;
                                            overflow:hidden;
                                            background:#fff0f4;
                                        "
                                    >

                                        <?php if (!empty($categorie['image'])): ?>

                                            <img
                                                src="../assets/images/<?= htmlspecialchars($categorie['image']) ?>"
                                                alt="<?= htmlspecialchars($categorie['nom']) ?>"
                                                style="
                                                    width:100%;
                                                    height:100%;
                                                    object-fit:cover;
                                                    display:block;
                                                    transition:transform .4s ease;
                                                "
                                            >

                                        <?php else: ?>

                                            <div
                                                style="
                                                    width:100%;
                                                    height:100%;
                                                    display:flex;
                                                    align-items:center;
                                                    justify-content:center;
                                                    color:#d7aeba;
                                                    font-size:42px;
                                                "
                                            >

                                                <i class="fa-regular fa-image"></i>

                                            </div>

                                        <?php endif; ?>


                                        <!-- BADGE PRODUITS -->

                                        <span
                                            style="
                                                position:absolute;
                                                top:13px;
                                                right:13px;
                                                display:inline-flex;
                                                align-items:center;
                                                gap:5px;
                                                padding:7px 10px;
                                                border-radius:999px;
                                                background:rgba(255,255,255,.94);
                                                color:#4a2638;
                                                font-size:10px;
                                                font-weight:800;
                                                box-shadow:0 5px 15px rgba(74,38,56,.10);
                                            "
                                        >

                                            <i
                                                class="fa-solid fa-box-open"
                                                style="color:#e85d83;"
                                            ></i>

                                            <?= (int) $categorie['nombre_produits'] ?>

                                        </span>

                                    </div>


                                    <!-- CONTENU -->

                                    <div
                                        style="
                                            padding:20px;
                                        "
                                    >

                                        <h3
                                            style="
                                                margin:0 0 7px;
                                                color:#4a2638;
                                                font-size:16px;
                                                font-weight:800;
                                            "
                                        >

                                            <?= htmlspecialchars(
                                                $categorie['nom']
                                            ) ?>

                                        </h3>


                                        <p
                                            style="
                                                margin:0 0 18px;
                                                color:#81747a;
                                                font-size:11px;
                                            "
                                        >

                                            <?php if (
                                                (int) $categorie['nombre_produits'] === 0
                                            ): ?>

                                                <i
                                                    class="fa-regular fa-folder-open"
                                                    style="margin-right:4px;"
                                                ></i>

                                                Catégorie vide

                                            <?php elseif (
                                                (int) $categorie['nombre_produits'] === 1
                                            ): ?>

                                                <i
                                                    class="fa-solid fa-box"
                                                    style="margin-right:4px;"
                                                ></i>

                                                1 produit

                                            <?php else: ?>

                                                <i
                                                    class="fa-solid fa-boxes-stacked"
                                                    style="margin-right:4px;"
                                                ></i>

                                                <?= (int) $categorie['nombre_produits'] ?>
                                                produits

                                            <?php endif; ?>

                                        </p>


                                        <!-- ACTIONS -->

                                        <div
                                            style="
                                                display:flex;
                                                gap:8px;
                                            "
                                        >

                                            <a
                                                href="modifier-categorie.php?id=<?= (int) $categorie['id'] ?>"
                                                class="admin-btn admin-btn-secondary"
                                                style="
                                                    flex:1;
                                                    justify-content:center;
                                                    padding:10px 12px;
                                                "
                                                title="Modifier"
                                            >

                                                <i class="fa-solid fa-pen"></i>

                                                Modifier

                                            </a>


                                            <?php if (
                                                (int) $categorie['nombre_produits'] === 0
                                            ): ?>

                                                <a
                                                    href="categories.php?supprimer=<?= (int) $categorie['id'] ?>"
                                                    class="admin-btn admin-btn-danger"
                                                    style="
                                                        width:42px;
                                                        justify-content:center;
                                                        padding:10px;
                                                    "
                                                    title="Supprimer"
                                                    data-confirm-delete
                                                >

                                                    <i class="fa-solid fa-trash"></i>

                                                </a>

                                            <?php else: ?>

                                                <span
                                                    title="Impossible de supprimer : la catégorie contient des produits"
                                                    style="
                                                        width:42px;
                                                        display:flex;
                                                        align-items:center;
                                                        justify-content:center;
                                                        border-radius:12px;
                                                        background:#fff5e9;
                                                        color:#e99a4c;
                                                        font-size:12px;
                                                    "
                                                >

                                                    <i class="fa-solid fa-lock"></i>

                                                </span>

                                            <?php endif; ?>

                                        </div>

                                    </div>

                                </article>

                            <?php endforeach; ?>


                        </div>


                    <?php endif; ?>


                </div>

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