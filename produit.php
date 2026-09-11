<?php

include 'includes/header.php';
require 'config/database.php';

$id = $_GET['id'] ?? 0;

/* ===== RÉCUPÉRER LE PRODUIT ===== */

$stmt = $pdo->prepare("
    SELECT *
    FROM produits
    WHERE id = ?
");

$stmt->execute([$id]);

$produit = $stmt->fetch(PDO::FETCH_ASSOC);

/* ===== PRODUIT INTROUVABLE ===== */

if (!$produit) {
    die("Produit introuvable");
}


/* ===== PRODUITS SIMILAIRES ===== */

$relatedStmt = $pdo->prepare("
    SELECT *
    FROM produits
    WHERE categorie_id = ?
    AND id != ?
    ORDER BY id DESC
    LIMIT 4
");

$relatedStmt->execute([
    $produit['categorie_id'],
    $produit['id']
]);

$produits_similaires = $relatedStmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!-- ===================================================== -->
<!-- FICHE PRODUIT -->
<!-- ===================================================== -->

<section class="product-page">

    <div class="product-container">

        <!-- ================= GALERIE ================= -->

        <div class="product-gallery">

            <!-- IMAGE PRINCIPALE -->

            <img
                src="assets/images/<?= htmlspecialchars($produit['image']); ?>"
                alt="<?= htmlspecialchars($produit['nom']); ?>"
                class="main-product-image"
            >

            <!-- MINIATURES -->

            <div class="product-thumbnails">

                <img
                    src="assets/images/<?= htmlspecialchars($produit['image']); ?>"
                    alt="<?= htmlspecialchars($produit['nom']); ?>"
                >

                <img
                    src="assets/images/<?= htmlspecialchars($produit['image']); ?>"
                    alt="<?= htmlspecialchars($produit['nom']); ?>"
                >

                <img
                    src="assets/images/<?= htmlspecialchars($produit['image']); ?>"
                    alt="<?= htmlspecialchars($produit['nom']); ?>"
                >

            </div>

        </div>


        <!-- ================= INFORMATIONS ================= -->

        <div class="product-info">

            <!-- NOM -->

            <h1>
                <?= htmlspecialchars($produit['nom']); ?>
            </h1>


            <!-- NOTE -->

            <div class="product-rating">

                ⭐⭐⭐⭐⭐

                <span>
                    (25 avis)
                </span>

            </div>


            <!-- PRIX -->

            <div class="product-price">

                <?php if (!empty($produit['ancien_prix'])): ?>

                    <span class="old-price">

                        <?= number_format(
                            $produit['ancien_prix'],
                            0,
                            ' ',
                            ' '
                        ); ?>

                        FCFA

                    </span>

                <?php endif; ?>


                <span class="new-price">

                    <?= number_format(
                        $produit['prix'],
                        0,
                        ' ',
                        ' '
                    ); ?>

                    FCFA

                </span>

            </div>


            <!-- DESCRIPTION COURTE -->

            <p class="product-description">

                <?= nl2br(
                    htmlspecialchars($produit['description'])
                ); ?>

            </p>


            <!-- STOCK -->

            <?php if ($produit['stock'] > 0): ?>

                <p class="product-stock">
                    Disponible en stock
                </p>

            <?php else: ?>

                <p class="product-stock out-of-stock">
                    Rupture de stock
                </p>

            <?php endif; ?>


            <!-- QUANTITÉ -->

            <div class="quantity-box">

                <button type="button">
                    -
                </button>

                <input
                    type="number"
                    value="1"
                    min="1"
                    max="<?= $produit['stock']; ?>"
                >

                <button type="button">
                    +
                </button>

            </div>


            <!-- BOUTONS -->

            <div class="product-actions">

                <?php if ($produit['stock'] > 0): ?>

                    <form action="panier.php" method="POST" class="add-cart-form">

                        <input type="hidden" name="produit_id" value="<?= $produit['id']; ?>">
                        <input type="number"name="quantite"value="1"min="1">
                        <button type="submit" class="add-cart-btn">Ajouter au panier</button>
                    </form>

                    <a
                        href="#"
                        class="whatsapp-btn"
                    >
                        Commander via WhatsApp
                    </a>

                <?php else: ?>

                    <button
                        class="add-cart-btn"
                        disabled
                    >
                        Produit indisponible
                    </button>

                <?php endif; ?>

            </div>

        </div>

    </div>

</section>


<!-- ===================================================== -->
<!-- DESCRIPTION DÉTAILLÉE -->
<!-- ===================================================== -->

<section class="product-details">

    <h2>
        Description
    </h2>

    <div class="product-details-content">

        <p>

            <?= nl2br(
                htmlspecialchars($produit['description'])
            ); ?>

        </p>

    </div>

</section>


<!-- ===================================================== -->
<!-- PRODUITS SIMILAIRES -->
<!-- ===================================================== -->

<section class="related-products">

    <h2>
        Produits similaires
    </h2>


    <div class="products-grid">

        <?php if (!empty($produits_similaires)): ?>


            <?php foreach ($produits_similaires as $similaire): ?>

                <div class="product-card">


                    <!-- IMAGE -->

                    <img
                        src="assets/images/<?= htmlspecialchars($similaire['image']); ?>"
                        alt="<?= htmlspecialchars($similaire['nom']); ?>"
                    >


                    <!-- NOM -->

                    <h3>

                        <?= htmlspecialchars(
                            $similaire['nom']
                        ); ?>

                    </h3>


                    <!-- PRIX -->

                    <div class="price">

                        <?php if (!empty($similaire['ancien_prix'])): ?>

                            <span class="old-price">

                                <?= number_format(
                                    $similaire['ancien_prix'],
                                    0,
                                    ' ',
                                    ' '
                                ); ?>

                                FCFA

                            </span>

                        <?php endif; ?>


                        <span class="new-price">

                            <?= number_format(
                                $similaire['prix'],
                                0,
                                ' ',
                                ' '
                            ); ?>

                            FCFA

                        </span>

                    </div>


                    <!-- BOUTON -->

                    <a
                        href="produit.php?id=<?= $similaire['id']; ?>"
                        class="product-btn"
                    >
                        Découvrir
                    </a>


                </div>

            <?php endforeach; ?>


        <?php else: ?>

            <p>
                Aucun produit similaire pour le moment.
            </p>

        <?php endif; ?>

    </div>

</section>


<?php include 'includes/footer.php'; ?>