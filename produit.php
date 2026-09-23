
<?php

session_start();

require 'config/database.php';
require_once __DIR__ . '/includes/functions.php';

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: boutique.php");
    exit;
}


/* =========================================================
   RÉCUPÉRATION DU PRODUIT
========================================================= */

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


/* =========================================================
   INFORMATIONS PRODUIT
========================================================= */

$prix = (float) $produit['prix'];

$ancienPrix = isset($produit['ancien_prix'])
    ? (float) $produit['ancien_prix']
    : 0;

$stock = (int) $produit['stock'];
/* =========================================================
   WHATSAPP — PRODUIT
========================================================= */

$baseUrl = '';

if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    $baseUrl = 'https://';
} else {
    $baseUrl = 'http://';
}

$baseUrl .= $_SERVER['HTTP_HOST'];

$lienProduit = $baseUrl
    . '/GlowCare-Beauty/produit.php?id='
    . (int) $produit['id'];


/*
 * Message initial avec quantité = 1
 */

$messageWhatsApp =
    "Bonjour GlowCare Beauty 👋\n\n"
    . "Je souhaite commander le produit suivant :\n\n"
    . "🛍️ Produit : " . $produit['nom'] . "\n"
    . "💰 Prix unitaire : " . formatPrix($prix) . "\n"
    . "📦 Quantité : 1\n"
    . "💵 Total : " . formatPrix($prix) . "\n\n"
    . "🔗 Lien du produit :\n"
    . $lienProduit . "\n\n"
    . "Merci de me confirmer la disponibilité et les modalités de livraison. 😊";

$lienWhatsApp = whatsappUrl($messageWhatsApp);

/* =========================================================
   PRODUITS SIMILAIRES
========================================================= */

$produitsSimilaires = [];

if (!empty($produit['categorie_id'])) {

    $stmtSimilaires = $pdo->prepare("
        SELECT
            produits.*,
            categories.nom AS categorie_nom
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


        <!-- =====================================================
             GALERIE PRODUIT
        ====================================================== -->

        <div class="product-gallery">

            <div class="main-product-image-container">

                <img
                    src="assets/images/<?= htmlspecialchars($produit['image']) ?>"
                    alt="<?= htmlspecialchars($produit['nom']) ?>"
                    class="main-product-image"
                >

            </div>


            <!-- MINIATURES -->

            <div class="product-thumbnails">

                <img
                    src="assets/images/<?= htmlspecialchars($produit['image']) ?>"
                    alt="<?= htmlspecialchars($produit['nom']) ?>"
                >

            </div>

        </div>



        <!-- =====================================================
             INFORMATIONS PRODUIT
        ====================================================== -->

        <div class="product-info">

            <!-- CATÉGORIE -->

            <span class="product-category-label">
                GlowCare Beauty
            </span>


            <!-- NOM -->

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


            <!-- DESCRIPTION COURTE -->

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


            <!-- =================================================
                 AJOUT AU PANIER
            ================================================== -->

            <?php if ($stock > 0): ?>

                <form
                    action="panier.php"
                    method="POST"
                    class="product-add-form"
                >

                    <!-- ID PRODUIT -->

                    <input
                        type="hidden"
                        name="produit_id"
                        value="<?= (int) $produit['id'] ?>"
                    >


                    <!-- QUANTITÉ -->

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


                    <!-- PAGE DE RETOUR -->

                    <input
                        type="hidden"
                        name="retour"
                        value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>"
                    >


                    <!-- ACTIONS -->

                    <div class="product-actions">

                        <button
                            type="submit"
                            class="add-cart-btn"
                        >
                            Ajouter au panier
                        </button>


                        <a
                           href="<?= htmlspecialchars($lienWhatsApp) ?>"
                           id="whatsappProductButton"
                           class="whatsapp-btn"
                           target="_blank"
                           rel="noopener noreferrer"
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
     DESCRIPTION COMPLÈTE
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
     MÊME DESIGN QUE LES PRODUITS DE LA BOUTIQUE
========================================================= -->

<?php if (!empty($produitsSimilaires)): ?>

<section class="related-products">

    <h2>
        Produits similaires
    </h2>


    <div class="modern-products-grid">

        <?php foreach ($produitsSimilaires as $produitSimilaire): ?>


            <?php

            $prixSimilaire = (float) $produitSimilaire['prix'];

            $ancienPrixSimilaire = !empty(
                $produitSimilaire['ancien_prix']
            )
                ? (float) $produitSimilaire['ancien_prix']
                : 0;

            $promoSimilaire = (
                $ancienPrixSimilaire > 0 &&
                $ancienPrixSimilaire > $prixSimilaire
            );

            $stockSimilaire = (int) $produitSimilaire['stock'];

            ?>


            <!-- =================================================
                 CARTE PRODUIT
            ================================================== -->

            <article class="modern-product-card">


                <!-- =================================================
                     IMAGE
                ================================================== -->

                <div class="modern-product-image">


                    <!-- BADGE PROMO -->

                    <?php if ($promoSimilaire): ?>

                        <span class="modern-product-badge promo">
                            PROMO
                        </span>

                    <?php endif; ?>


                    <!-- BADGE RUPTURE -->

                    <?php if ($stockSimilaire <= 0): ?>

                        <span class="modern-product-badge new">
                            RUPTURE
                        </span>

                    <?php endif; ?>


                    <!-- IMAGE -->

                    <img
                        src="assets/images/<?= htmlspecialchars($produitSimilaire['image']) ?>"
                        alt="<?= htmlspecialchars($produitSimilaire['nom']) ?>"
                    >


                    <!-- =================================================
                         OVERLAY
                    ================================================== -->

                    <div class="modern-product-overlay">

                        <a
                            href="produit.php?id=<?= (int) $produitSimilaire['id'] ?>"
                        >

                            Voir le produit

                            <span>→</span>

                        </a>

                    </div>

                </div>



                <!-- =================================================
                     INFORMATIONS
                ================================================== -->

                <div class="modern-product-info">


                    <!-- CATÉGORIE -->

                    <?php if (!empty($produitSimilaire['categorie_nom'])): ?>

                        <p class="modern-product-category">

                            <?= htmlspecialchars(
                                $produitSimilaire['categorie_nom']
                            ) ?>

                        </p>

                    <?php endif; ?>


                    <!-- NOM -->

                    <h3 class="modern-product-name">

                        <?= htmlspecialchars(
                            $produitSimilaire['nom']
                        ) ?>

                    </h3>


                    <!-- =================================================
                         PRIX
                    ================================================== -->

                    <div class="modern-product-price">


                        <!-- PRIX ACTUEL -->

                        <span class="modern-current-price">

                            <?= number_format(
                                $prixSimilaire,
                                0,
                                ',',
                                ' '
                            ) ?>

                            <small>
                                FCFA
                            </small>

                        </span>


                        <!-- ANCIEN PRIX -->

                        <?php if ($promoSimilaire): ?>

                            <span class="modern-old-price">

                                <?= number_format(
                                    $ancienPrixSimilaire,
                                    0,
                                    ',',
                                    ' '
                                ) ?>

                                FCFA

                            </span>

                        <?php endif; ?>


                    </div>



                    <!-- =================================================
                         STOCK
                    ================================================== -->

                    <?php if ($stockSimilaire > 0): ?>

                        <p class="modern-stock available">

                            <span></span>

                            En stock

                        </p>

                    <?php else: ?>

                        <p class="modern-stock unavailable">

                            <span></span>

                            Rupture de stock

                        </p>

                    <?php endif; ?>



                    <!-- =================================================
                         ACTIONS
                    ================================================== -->

                    <div class="modern-product-actions">


                        <!-- VOIR LE PRODUIT -->

                        <a
                            href="produit.php?id=<?= (int) $produitSimilaire['id'] ?>"
                            class="modern-product-button"
                        >

                            <span>
                                Découvrir
                            </span>

                            <strong>
                                →
                            </strong>

                        </a>



                        <!-- AJOUTER AU PANIER -->

                        <?php if ($stockSimilaire > 0): ?>

                            <form
                                action="panier.php"
                                method="POST"
                                class="modern-add-cart-form"
                            >

                                <input
                                    type="hidden"
                                    name="produit_id"
                                    value="<?= (int) $produitSimilaire['id'] ?>"
                                >


                                <input
                                    type="hidden"
                                    name="quantite"
                                    value="1"
                                >


                                <input
                                    type="hidden"
                                    name="retour"
                                    value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>"
                                >


                                <button
                                    type="submit"
                                    class="modern-add-cart-button"
                                >
                                    Ajouter
                                </button>

                            </form>

                        <?php endif; ?>


                    </div>

                </div>

            </article>


        <?php endforeach; ?>

    </div>

</section>

<?php endif; ?>



<script>

/* =========================================================
   QUANTITÉ — DIMINUER
========================================================= */

function decreaseQuantity() {

    const quantity = document.getElementById('quantity');

    if (!quantity) {
        return;
    }

    let value = parseInt(quantity.value);

    if (isNaN(value)) {
        value = 1;
    }

    if (value > 1) {
        quantity.value = value - 1;
    }

    updateWhatsAppLink();
}


/* =========================================================
   QUANTITÉ — AUGMENTER
========================================================= */

function increaseQuantity(stock) {

    const quantity = document.getElementById('quantity');

    if (!quantity) {
        return;
    }

    let value = parseInt(quantity.value);

    if (isNaN(value)) {
        value = 1;
    }

    if (value < stock) {
        quantity.value = value + 1;
    }

    updateWhatsAppLink();
}


/* =========================================================
   WHATSAPP — MESSAGE AUTOMATIQUE
========================================================= */

function updateWhatsAppLink() {

    const quantityInput =
        document.getElementById('quantity');

    const whatsappButton =
        document.getElementById('whatsappProductButton');

    if (!quantityInput || !whatsappButton) {
        return;
    }

    let quantity =
        parseInt(quantityInput.value);

    if (isNaN(quantity) || quantity < 1) {
        quantity = 1;
    }


    /* =====================================================
       DONNÉES DU PRODUIT
    ===================================================== */

    const produit =
        <?= json_encode($produit['nom'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    const prix =
        <?= json_encode($prix) ?>;

    const lienProduit =
        <?= json_encode($lienProduit, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;


    /* =====================================================
       CALCUL DU TOTAL
    ===================================================== */

    const total = prix * quantity;


    /* =====================================================
       FORMATAGE DES PRIX
    ===================================================== */

    const prixFormate =
        new Intl.NumberFormat('fr-FR').format(prix)
        + ' FCFA';

    const totalFormate =
        new Intl.NumberFormat('fr-FR').format(total)
        + ' FCFA';


    /* =====================================================
       MESSAGE WHATSAPP
    ===================================================== */

    const message =
        "Bonjour GlowCare Beauty 👋\n\n"
        + "Je souhaite commander le produit suivant :\n\n"
        + "🛍️ Produit : " + produit + "\n"
        + "💰 Prix unitaire : " + prixFormate + "\n"
        + "📦 Quantité : " + quantity + "\n"
        + "💵 Total : " + totalFormate + "\n\n"
        + "🔗 Lien du produit :\n"
        + lienProduit + "\n\n"
        + "Merci de me confirmer la disponibilité et les modalités de livraison. 😊";


    /* =====================================================
       NOUVEAU LIEN WHATSAPP
    ===================================================== */

    const numero = '221788729218';

    whatsappButton.href =
        'https://wa.me/'
        + numero
        + '?text='
        + encodeURIComponent(message);
}


/* =========================================================
   QUAND L'UTILISATEUR MODIFIE LA QUANTITÉ MANUELLEMENT
========================================================= */

document.addEventListener('DOMContentLoaded', function () {

    const quantity =
        document.getElementById('quantity');

    if (quantity) {

        quantity.addEventListener(
            'input',
            updateWhatsAppLink
        );

        updateWhatsAppLink();
    }

});
</script>



<!-- =========================================================
     FOOTER
========================================================= -->

<?php include 'includes/footer.php'; ?>

