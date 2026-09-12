<?php

session_start();

require 'config/database.php';

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: boutique.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT *
    FROM produits
    WHERE id = ?
");

$stmt->execute([$id]);

$produit = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$produit) {
    header("Location: boutique.php");
    exit;
}

$prix = (float) $produit['prix'];

$ancienPrix = isset($produit['ancien_prix'])
    ? (float) $produit['ancien_prix']
    : 0;

$stock = (int) $produit['stock'];



/* =========================================================
   PRODUITS SIMILAIRES
========================================================= */

$produitsSimilaires = [];

if (!empty($produit['categorie_id'])) {

    $stmtSimilaires = $pdo->prepare("
        SELECT produits.*, categories.nom AS categorie_nom
        FROM produits
        LEFT JOIN categories
        ON produits.categorie_id = categories.id
        WHERE produits.categorie_id = ?
        AND produits.id != ?
        ORDER BY produits.id DESC
        LIMIT 4
    ");

    $stmtSimilaires->execute([
        $produit['categorie_id'],
        $produit['id']
    ]);

    $produitsSimilaires = $stmtSimilaires->fetchAll(PDO::FETCH_ASSOC);
}



include 'includes/header.php';

?>

<link rel="stylesheet" href="/GlowCare-Beauty/assets/css/style.css">


<!-- =========================================================
     PAGE PRODUIT
========================================================= -->

<section class="product-page">

    <div class="product-container">


        <!-- ==============================
             GALERIE
        ============================== -->

        <div class="product-gallery">

            <div class="main-product-image-container">

                <img
                    src="assets/images/<?= htmlspecialchars($produit['image']) ?>"
                    alt="<?= htmlspecialchars($produit['nom']) ?>"
                    class="main-product-image"
                >

            </div>


            <div class="product-thumbnails">

                <img
                    src="assets/images/<?= htmlspecialchars($produit['image']) ?>"
                    alt="<?= htmlspecialchars($produit['nom']) ?>"
                >

            </div>

        </div>



        <!-- ==============================
             INFORMATIONS PRODUIT
        ============================== -->

        <div class="product-info">

            <span class="product-category-label">
                GlowCare Beauty
            </span>


            <h1>
                <?= htmlspecialchars($produit['nom']) ?>
            </h1>


            <!-- NOTE -->

            <div class="product-rating">

                <span>★★★★★</span>

                <span class="rating-text">
                    25 avis
                </span>

            </div>


            <!-- PRIX -->

            <div class="product-price">

                <?php if (
                    $ancienPrix > 0 &&
                    $ancienPrix > $prix
                ): ?>

                    <span class="product-old-price">

                        <?= number_format(
                            $ancienPrix,
                            0,
                            ',',
                            ' '
                        ) ?>

                        FCFA

                    </span>

                <?php endif; ?>


                <span class="product-new-price">

                    <?= number_format(
                        $prix,
                        0,
                        ',',
                        ' '
                    ) ?>

                    FCFA

                </span>

            </div>


            <!-- DESCRIPTION -->

            <?php if (!empty($produit['description'])): ?>

                <div class="product-description">

                    <?= nl2br(
                        htmlspecialchars($produit['description'])
                    ) ?>

                </div>

            <?php endif; ?>


            <!-- STOCK -->

            <?php if ($stock > 0): ?>

                <div class="product-stock available">

                    <span></span>

                    En stock

                    (<?= $stock ?> disponible<?= $stock > 1 ? 's' : '' ?>)

                </div>

            <?php else: ?>

                <div class="product-stock unavailable">

                    <span></span>

                    Rupture de stock

                </div>

            <?php endif; ?>


            <!-- ==============================
                 AJOUTER AU PANIER
            ============================== -->

            <?php if ($stock > 0): ?>

                <form
                    action="panier.php"
                    method="POST"
                    class="product-add-form"
                >

                    <input
                        type="hidden"
                        name="produit_id"
                        value="<?= $produit['id'] ?>"
                    >


                    <div class="quantity-box">

                        <button
                            type="button"
                            onclick="decreaseQuantity()"
                        >
                            −
                        </button>


                        <input
                            type="number"
                            id="quantity"
                            name="quantite"
                            value="1"
                            min="1"
                            max="<?= $stock ?>"
                        >


                        <button
                            type="button"
                            onclick="increaseQuantity(<?= $stock ?>)"
                        >
                            +
                        </button>

                    </div>


                    <!-- RETOUR SUR LA PAGE ACTUELLE -->

                    <input
                        type="hidden"
                        name="retour"
                        value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>"
                    >


                    <div class="product-actions">

                        <button
                            type="submit"
                            class="add-cart-btn"
                        >
                            Ajouter au panier
                        </button>


                        <a
                            href="https://wa.me/221770000000"
                            class="whatsapp-btn"
                            target="_blank"
                        >
                            Commander sur WhatsApp
                        </a>

                    </div>

                </form>

            <?php else: ?>

                <button
                    type="button"
                    class="add-cart-btn disabled"
                    disabled
                >
                    Produit indisponible
                </button>

            <?php endif; ?>


        </div>

    </div>

</section>



<!-- =========================================================
     DESCRIPTION
========================================================= -->

<?php if (!empty($produit['description'])): ?>

<section class="product-details">

    <h2>
        Description du produit
    </h2>

    <p>

        <?= nl2br(
            htmlspecialchars($produit['description'])
        ) ?>

    </p>

</section>

<?php endif; ?>



<!-- =========================================================
     PRODUITS SIMILAIRES
========================================================= -->

<?php if (!empty($produitsSimilaires)): ?>

<section class="similar-products">

    <h2>
        Produits similaires
    </h2>

    <div class="similar-products-grid">

        <?php foreach ($produitsSimilaires as $produitSimilaire): ?>

            <?php

            $promoSimilaire = (
                !empty($produitSimilaire['ancien_prix']) &&
                $produitSimilaire['ancien_prix'] > $produitSimilaire['prix']
            );

            $ruptureSimilaire = (
                (int) $produitSimilaire['stock'] <= 0
            );

            ?>

            <article class="similar-product-card">


                <!-- IMAGE -->

                <div class="similar-product-image">

                    <?php if ($promoSimilaire): ?>

                        <span class="similar-product-badge">
                            PROMO
                        </span>

                    <?php endif; ?>


                    <img
                        src="assets/images/<?= htmlspecialchars($produitSimilaire['image']) ?>"
                        alt="<?= htmlspecialchars($produitSimilaire['nom']) ?>"
                    >

                </div>


                <!-- INFORMATIONS -->

                <div class="similar-product-info">


                    <?php if (!empty($produitSimilaire['categorie_nom'])): ?>

                        <p class="similar-product-category">

                            <?= htmlspecialchars(
                                $produitSimilaire['categorie_nom']
                            ) ?>

                        </p>

                    <?php endif; ?>


                    <h3 class="similar-product-name">

                        <?= htmlspecialchars(
                            $produitSimilaire['nom']
                        ) ?>

                    </h3>


                    <!-- PRIX -->

                    <div class="similar-product-price">

                        <span class="similar-current-price">

                            <?= number_format(
                                $produitSimilaire['prix'],
                                0,
                                ',',
                                ' '
                            ) ?>

                            <small>FCFA</small>

                        </span>


                        <?php if ($promoSimilaire): ?>

                            <span class="similar-old-price">

                                <?= number_format(
                                    $produitSimilaire['ancien_prix'],
                                    0,
                                    ',',
                                    ' '
                                ) ?>

                                FCFA

                            </span>

                        <?php endif; ?>

                    </div>


                    <!-- STOCK -->

                    <?php if ($ruptureSimilaire): ?>

                        <p class="similar-stock unavailable">

                            <span></span>

                            Rupture de stock

                        </p>

                    <?php else: ?>

                        <p class="similar-stock available">

                            <span></span>

                            En stock

                        </p>

                    <?php endif; ?>


                    <!-- BOUTON -->

                    <a
                        href="produit.php?id=<?= $produitSimilaire['id'] ?>"
                        class="similar-product-button"
                    >
                        <span>Découvrir</span>

                        <strong>→</strong>

                    </a>


                </div>

            </article>

        <?php endforeach; ?>

    </div>

</section>

<?php endif; ?>



<!-- =========================================================
     JAVASCRIPT QUANTITÉ
========================================================= -->

<script>

function decreaseQuantity() {

    const quantity = document.getElementById('quantity');

    let value = parseInt(quantity.value);

    if (value > 1) {

        quantity.value = value - 1;

    }

}


function increaseQuantity(stock) {

    const quantity = document.getElementById('quantity');

    let value = parseInt(quantity.value);

    if (value < stock) {

        quantity.value = value + 1;

    }

}

</script>



<!-- =========================================================
     FOOTER
========================================================= -->

<?php include 'includes/footer.php'; ?>