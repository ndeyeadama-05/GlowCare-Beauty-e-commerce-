<?php

require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../config/database.php';


/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================================================
   RECHERCHE
========================================================= */

$recherche = '';

if (isset($_GET['recherche'])) {
    $recherche =
        trim($_GET['recherche']);
}


/* =========================================================
   CATÉGORIE
   SOINS CHEVEUX = ID 3
========================================================= */

$categorie = 3;


/* =========================================================
   TRI
========================================================= */

$tri = 'recent';

if (isset($_GET['tri'])) {
    $tri =
        $_GET['tri'];
}


/* =========================================================
   REQUÊTE PRODUITS
========================================================= */

$sql = "
    SELECT
        produits.*,
        categories.nom AS categorie_nom

    FROM produits

    LEFT JOIN categories
        ON produits.categorie_id = categories.id

    WHERE produits.categorie_id = :categorie
";


$params = [
    ':categorie' => $categorie
];


/* =========================================================
   RECHERCHE
========================================================= */

if ($recherche !== '') {

    $sql .= "
        AND (
            produits.nom LIKE :recherche
            OR produits.description LIKE :recherche
        )
    ";

    $params[':recherche'] =
        '%' . $recherche . '%';
}


/* =========================================================
   TRI
========================================================= */

switch ($tri) {

    case 'prix_croissant':

        $sql .= "
            ORDER BY produits.prix ASC
        ";

        break;


    case 'prix_decroissant':

        $sql .= "
            ORDER BY produits.prix DESC
        ";

        break;


    case 'populaires':

        $sql .= "
            ORDER BY
                produits.populaire DESC,
                produits.id DESC
        ";

        break;


    default:

        $sql .= "
            ORDER BY produits.id DESC
        ";

        break;
}


/* =========================================================
   EXÉCUTION
========================================================= */

$stmt =
    $pdo->prepare($sql);

$stmt->execute($params);

$produits =
    $stmt->fetchAll();


/* =========================================================
   HEADER
========================================================= */

include __DIR__ . '/../includes/header.php';

?>


<!-- BANNIÈRE -->

<section class="hero">

    <img
        src="<?= BASE_URL ?>/assets/images/Banniere-cheveux.png"
        alt="Soins Cheveux GlowCare Beauty"
        class="hero-image"
    >

</section>


<!-- PAGE CHEVEUX -->

<main class="modern-shop">


    <!-- INTRODUCTION -->

    <section class="modern-shop-intro">

        <div class="shop-intro-line"></div>

        <p class="shop-eyebrow">
            SOINS CHEVEUX
        </p>

        <h2>
            Prenez soin de vos
            <span>cheveux.</span>
        </h2>

        <p class="shop-intro-text">
            Découvrez notre sélection de soins cheveux,
            soigneusement choisis pour nourrir, hydrater
            et révéler toute la beauté de vos cheveux.
        </p>

    </section>


    <!-- RECHERCHE / TRI -->

    <section class="modern-shop-controls">


        <form
            action="<?= BASE_URL ?>/categories/cheveux.php#produits"
            method="GET"
            class="modern-search"
        >

            <div class="modern-search-box">

                <span class="modern-search-icon">
                    🔍
                </span>

                <input
                    type="text"
                    name="recherche"
                    placeholder="Rechercher un soin cheveux..."
                    value="<?= htmlspecialchars($recherche) ?>"
                >


                <?php if ($recherche !== ''): ?>

                    <a
                        href="<?= BASE_URL ?>/categories/cheveux.php#produits"
                        class="clear-search"
                        title="Effacer"
                    >
                        ×
                    </a>

                <?php endif; ?>

            </div>


            <button type="submit">
                Rechercher
            </button>

        </form>


        <form
            action="<?= BASE_URL ?>/categories/cheveux.php#produits"
            method="GET"
            class="modern-sort"
        >

            <?php if ($recherche !== ''): ?>

                <input
                    type="hidden"
                    name="recherche"
                    value="<?= htmlspecialchars($recherche) ?>"
                >

            <?php endif; ?>


            <label for="tri">
                Trier par
            </label>


            <select
                name="tri"
                id="tri"
            >

                <option
                    value="recent"
                    <?= $tri === 'recent' ? 'selected' : '' ?>
                >
                    Plus récents
                </option>


                <option
                    value="populaires"
                    <?= $tri === 'populaires' ? 'selected' : '' ?>
                >
                    Plus populaires
                </option>


                <option
                    value="prix_croissant"
                    <?= $tri === 'prix_croissant' ? 'selected' : '' ?>
                >
                    Prix croissant
                </option>


                <option
                    value="prix_decroissant"
                    <?= $tri === 'prix_decroissant' ? 'selected' : '' ?>
                >
                    Prix décroissant
                </option>

            </select>

        </form>

    </section>


    <!-- RÉSULTATS -->

    <section class="modern-results-header">

        <div>

            <p class="results-small-title">
                SOINS CHEVEUX
            </p>


            <h3>

                <?php if ($recherche !== ''): ?>

                    Résultats pour

                    <span>
                        « <?= htmlspecialchars($recherche) ?> »
                    </span>

                <?php else: ?>

                    Nos soins cheveux

                <?php endif; ?>

            </h3>

        </div>


        <div class="results-count">

            <strong>
                <?= count($produits) ?>
            </strong>

            <span>
                produit<?= count($produits) > 1 ? 's' : '' ?>
            </span>

        </div>

    </section>


    <!-- PRODUITS -->

    <?php if (!empty($produits)): ?>

        <section
            class="modern-products-grid"
            id="produits"
        >

            <?php foreach ($produits as $produit): ?>

                <?php

                $promo =
                    (
                        !empty(
                            $produit['ancien_prix']
                        )
                        &&
                        $produit['ancien_prix']
                            > $produit['prix']
                    );


                $rupture =
                    (
                        (int)
                        $produit['stock']
                        <= 0
                    );

                ?>


                <article
                    class="modern-product-card"
                >


                    <div
                        class="modern-product-image"
                    >

                        <?php if ($promo): ?>

                            <span
                                class="modern-product-badge promo"
                            >
                                PROMO
                            </span>

                        <?php elseif (
                            (int)
                            $produit['nouveaute']
                            === 1
                        ): ?>

                            <span
                                class="modern-product-badge new"
                            >
                                NOUVEAU
                            </span>

                        <?php endif; ?>


                        <?php if (
                            $produit['populaire'] == 1
                        ): ?>

                            <span
                                class="modern-popular-badge"
                            >
                                ★
                            </span>

                        <?php endif; ?>


                        <img
                            src="<?= BASE_URL ?>/assets/images/<?= htmlspecialchars($produit['image']) ?>"
                            alt="<?= htmlspecialchars($produit['nom']) ?>"
                        >


                        <div
                            class="modern-product-overlay"
                        >

                            <a
                                href="<?= BASE_URL ?>/produit.php?id=<?= $produit['id'] ?>"
                            >

                                Voir le produit

                                <span>
                                    →
                                </span>

                            </a>

                        </div>

                    </div>


                    <div
                        class="modern-product-info"
                    >

                        <?php if (
                            !empty(
                                $produit['categorie_nom']
                            )
                        ): ?>

                            <p
                                class="modern-product-category"
                            >

                                <?= htmlspecialchars(
                                    $produit['categorie_nom']
                                ) ?>

                            </p>

                        <?php endif; ?>


                        <h3
                            class="modern-product-name"
                        >

                            <?= htmlspecialchars(
                                $produit['nom']
                            ) ?>

                        </h3>


                        <div
                            class="modern-product-price"
                        >

                            <span
                                class="modern-current-price"
                            >

                                <?= number_format(
                                    $produit['prix'],
                                    0,
                                    ',',
                                    ' '
                                ) ?>

                                <small>
                                    FCFA
                                </small>

                            </span>


                            <?php if ($promo): ?>

                                <span
                                    class="modern-old-price"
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

                        </div>


                        <?php if ($rupture): ?>

                            <p
                                class="modern-stock unavailable"
                            >

                                <span></span>

                                Rupture de stock

                            </p>

                        <?php else: ?>

                            <p
                                class="modern-stock available"
                            >

                                <span></span>

                                En stock

                            </p>

                        <?php endif; ?>


                        <div
                            class="modern-product-actions"
                        >

                            <a
                                href="<?= BASE_URL ?>/produit.php?id=<?= $produit['id'] ?>"
                                class="modern-product-button"
                            >

                                <span>
                                    Découvrir
                                </span>

                                <strong>
                                    →
                                </strong>

                            </a>


                            <?php if (!$rupture): ?>

                                <form
                                    action="<?= BASE_URL ?>/panier.php"
                                    method="POST"
                                    class="modern-add-cart-form"
                                >

                                    <input
                                        type="hidden"
                                        name="produit_id"
                                        value="<?= $produit['id'] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="quantite"
                                        value="1"
                                    >

                                    <input
                                        type="hidden"
                                        name="retour"
                                        value="<?= htmlspecialchars(
                                            $_SERVER['REQUEST_URI']
                                        ) ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="modern-add-cart-button"
                                    >
                                        Ajouter au panier
                                    </button>

                                </form>

                            <?php else: ?>

                                <button
                                    type="button"
                                    class="modern-add-cart-button disabled"
                                    disabled
                                >
                                    Rupture
                                </button>

                            <?php endif; ?>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </section>

    <?php else: ?>

        <section
            class="modern-empty-shop"
        >

            <div class="empty-shop-icon">
                🧴
            </div>

            <p>
                SOINS CHEVEUX
            </p>

            <h2>
                Aucun produit trouvé
            </h2>

            <span>
                Nous n'avons trouvé aucun soin cheveux
                correspondant à votre recherche.
            </span>

            <a
                href="<?= BASE_URL ?>/categories/cheveux.php#produits"
            >
                Voir tous les soins cheveux
            </a>

        </section>

    <?php endif; ?>


</main>


<?php include __DIR__ . '/../includes/footer.php'; ?>