<?php

session_start();

include 'config/database.php';


/* =========================================================
   INITIALISER LE PANIER
========================================================= */

if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}


/* =========================================================
   AJOUTER AU PANIER
========================================================= */

$messagePanier = '';
$typePanier = '';

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['produit_id'])
    && !isset($_POST['newsletter_email'])
) {

    $produit_id = (int) ($_POST['produit_id'] ?? 0);
    $quantite = (int) ($_POST['quantite'] ?? 1);

    if ($quantite < 1) {
        $quantite = 1;
    }

    $stmtPanier = $pdo->prepare("
        SELECT *
        FROM produits
        WHERE id = ?
    ");

    $stmtPanier->execute([$produit_id]);

    $produitPanier = $stmtPanier->fetch(PDO::FETCH_ASSOC);


    if (!$produitPanier) {

        $messagePanier = "Produit introuvable.";
        $typePanier = "error";

    } else {

        $stock = (int) $produitPanier['stock'];

        $quantiteActuelle =
            $_SESSION['panier'][$produit_id] ?? 0;

        $nouvelleQuantite =
            $quantiteActuelle + $quantite;


        if ($stock <= 0) {

            $messagePanier =
                "Ce produit est en rupture de stock.";

            $typePanier = "error";

        } elseif ($nouvelleQuantite > $stock) {

            $messagePanier =
                "Stock insuffisant. Il reste seulement "
                . $stock
                . " exemplaire(s).";

            $typePanier = "error";

        } else {

            $_SESSION['panier'][$produit_id] =
                $nouvelleQuantite;

            $messagePanier =
                "Produit ajouté au panier.";

            $typePanier = "success";
        }
    }
}


/* =========================================================
   NEWSLETTER
========================================================= */

$messageNewsletter = '';
$typeNewsletter = '';

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['newsletter_email'])
) {

    $email = trim($_POST['newsletter_email']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $messageNewsletter =
            "Veuillez entrer une adresse email valide.";

        $typeNewsletter = "error";

    } else {

        try {

            $sqlNewsletter = "
                INSERT INTO newsletter (email)
                VALUES (:email)
            ";

            $stmtNewsletter =
                $pdo->prepare($sqlNewsletter);

            $stmtNewsletter->execute([
                ':email' => $email
            ]);

            $messageNewsletter =
                "Merci ! Vous êtes maintenant inscrit(e) à notre newsletter.";

            $typeNewsletter = "success";

        } catch (PDOException $e) {

            if ($e->getCode() == 23000) {

                $messageNewsletter =
                    "Cette adresse email est déjà inscrite.";

                $typeNewsletter = "error";

            } else {

                $messageNewsletter =
                    "Une erreur est survenue. Veuillez réessayer.";

                $typeNewsletter = "error";
            }
        }
    }
}


/* =========================================================
   PRODUITS POPULAIRES
========================================================= */

$sqlPopulaires = "
    SELECT *
    FROM produits
    WHERE populaire = 1
    ORDER BY id DESC
    LIMIT 4
";

$resultPopulaires =
    $pdo->query($sqlPopulaires)->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   NOUVEAUTÉS
========================================================= */

$sqlNouveautes = "
    SELECT *
    FROM produits
    WHERE nouveaute = 1
    ORDER BY id DESC
    LIMIT 4
";

$resultNouveautes =
    $pdo->query($sqlNouveautes)->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   NOMBRE TOTAL D'ARTICLES DANS LE PANIER
========================================================= */

$nombrePanier = array_sum($_SESSION['panier']);


/* =========================================================
   HEADER
========================================================= */

include 'includes/header.php';

?>

<link rel="stylesheet" href="/GlowCare-Beauty/assets/css/style.css">


<!-- =========================================================
     MESSAGE PANIER
========================================================= -->

<?php if (!empty($messagePanier)): ?>

    <div class="cart-notification <?= htmlspecialchars($typePanier) ?>">

        <?= htmlspecialchars($messagePanier) ?>

    </div>

<?php endif; ?>


<!-- =========================================================
     HERO
========================================================= -->

<section class="hero">

    <img
        src="assets/images/banner-accueil.webp"
        alt="GlowCare Beauty"
        class="hero-image"
    >

    <a href="boutique.php" class="hero-btn">
        Découvrir la boutique
        <span>↓</span>
    </a>

</section>


<!-- =========================================================
     CATÉGORIES
========================================================= -->

<section class="categories">

    <h2>Nos Catégories</h2>

    <div class="categories-grid">


        <a href="categorie.php?id=1" class="category-card">

            <img
                src="assets/images/Section-visage.png"
                alt="Soins Visage"
            >

            <span>Soins Visage</span>

        </a>


        <a href="categorie.php?id=3" class="category-card">

            <img
                src="assets/images/Section-cheuveux.png"
                alt="Soins Cheveux"
            >

            <span>Soins Cheveux</span>

        </a>


        <a href="categorie.php?id=5" class="category-card">

            <img
                src="assets/images/Section-parapharma.png"
                alt="Parapharmacie"
            >

            <span>Parapharmacie</span>

        </a>


        <a href="categorie.php?id=4" class="category-card">

            <img
                src="assets/images/section-coreen-2.png"
                alt="Skin Care Coréen"
            >

            <span>Skin Care Coréen</span>

        </a>


        <a href="categorie.php?id=6" class="category-card">

            <img
                src="assets/images/Section-maquillage.png"
                alt="Maquillage"
            >

            <span>Maquillage</span>

        </a>


        <a href="categorie.php?id=2" class="category-card">

            <img
                src="assets/images/Section-corp.png"
                alt="Corps"
            >

            <span>Corps</span>

        </a>

    </div>

</section>


<!-- =========================================================
     PRODUITS POPULAIRES
========================================================= -->

<section class="popular-products">

    <h2>Produits Populaires</h2>


    <?php if (!empty($resultPopulaires)): ?>

        <section class="modern-products-grid">

            <?php foreach ($resultPopulaires as $produit): ?>

                <?php

                $promo = (
                    !empty($produit['ancien_prix']) &&
                    $produit['ancien_prix'] > $produit['prix']
                );

                $rupture =
                    ((int) $produit['stock'] <= 0);

                ?>

                <article class="modern-product-card">


                    <!-- IMAGE -->

                    <div class="modern-product-image">


                        <?php if ($promo): ?>

                            <span class="modern-product-badge promo">
                                PROMO
                            </span>

                        <?php endif; ?>


                        <img
                            src="assets/images/<?= htmlspecialchars($produit['image']) ?>"
                            alt="<?= htmlspecialchars($produit['nom']) ?>"
                        >


                        <div class="modern-product-overlay">

                            <a href="produit.php?id=<?= $produit['id'] ?>">

                                Voir le produit

                                <span>→</span>

                            </a>

                        </div>

                    </div>


                    <!-- INFORMATIONS -->

                    <div class="modern-product-info">


                        <h3 class="modern-product-name">

                            <?= htmlspecialchars($produit['nom']) ?>

                        </h3>


                        <!-- PRIX -->

                        <div class="modern-product-price">


                            <span class="modern-current-price">

                                <?= number_format(
                                    $produit['prix'],
                                    0,
                                    ',',
                                    ' '
                                ) ?>

                                <small>FCFA</small>

                            </span>


                            <?php if ($promo): ?>

                                <span class="modern-old-price">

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


                        <!-- STOCK -->

                        <?php if ($rupture): ?>

                            <p class="modern-stock unavailable">

                                <span></span>

                                Rupture de stock

                            </p>

                        <?php else: ?>

                            <p class="modern-stock available">

                                <span></span>

                                En stock

                            </p>

                        <?php endif; ?>


                        <!-- BOUTONS -->

                        <div class="modern-product-actions">


                            <a
                                href="produit.php?id=<?= $produit['id'] ?>"
                                class="modern-product-button"
                            >

                                <span>Découvrir</span>

                                <strong>→</strong>

                            </a>


                            <?php if (!$rupture): ?>

                                <form
                                    action="index.php"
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

        <p class="no-products">
            Aucun produit populaire pour le moment.
        </p>

    <?php endif; ?>

</section>


<!-- =========================================================
     NOUVEAUTÉS
========================================================= -->

<section class="new-products">

    <h2>Nouveautés</h2>


    <?php if (!empty($resultNouveautes)): ?>

        <section class="modern-products-grid">

            <?php foreach ($resultNouveautes as $produit): ?>

                <?php

                $promo = (
                    !empty($produit['ancien_prix']) &&
                    $produit['ancien_prix'] > $produit['prix']
                );

                $rupture =
                    ((int) $produit['stock'] <= 0);

                ?>


                <article class="modern-product-card">


                    <!-- IMAGE -->

                    <div class="modern-product-image">


                        <?php if ($promo): ?>

                            <span class="modern-product-badge promo">
                                PROMO
                            </span>

                        <?php endif; ?>


                        <img
                            src="assets/images/<?= htmlspecialchars($produit['image']) ?>"
                            alt="<?= htmlspecialchars($produit['nom']) ?>"
                        >


                        <div class="modern-product-overlay">

                            <a href="produit.php?id=<?= $produit['id'] ?>">

                                Voir le produit

                                <span>→</span>

                            </a>

                        </div>

                    </div>


                    <!-- INFORMATIONS -->

                    <div class="modern-product-info">


                        <h3 class="modern-product-name">

                            <?= htmlspecialchars($produit['nom']) ?>

                        </h3>


                        <!-- PRIX -->

                        <div class="modern-product-price">


                            <span class="modern-current-price">

                                <?= number_format(
                                    $produit['prix'],
                                    0,
                                    ',',
                                    ' '
                                ) ?>

                                <small>FCFA</small>

                            </span>


                            <?php if ($promo): ?>

                                <span class="modern-old-price">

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


                        <!-- STOCK -->

                        <?php if ($rupture): ?>

                            <p class="modern-stock unavailable">

                                <span></span>

                                Rupture de stock

                            </p>

                        <?php else: ?>

                            <p class="modern-stock available">

                                <span></span>

                                En stock

                            </p>

                        <?php endif; ?>


                        <!-- BOUTONS -->

                        <div class="modern-product-actions">


                            <a
                                href="produit.php?id=<?= $produit['id'] ?>"
                                class="modern-product-button"
                            >

                                <span>Découvrir</span>

                                <strong>→</strong>

                            </a>


                            <?php if (!$rupture): ?>

                                <form
                                    action="index.php"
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

        <p class="no-products">
            Aucune nouveauté pour le moment.
        </p>

    <?php endif; ?>

</section>


<!-- =========================================================
     POURQUOI CHOISIR GLOWCARE ?
========================================================= -->

<section class="why-us">

    <h2>Pourquoi choisir GlowCare ?</h2>


    <div class="why-grid">


        <div class="why-card">

            <i class="fas fa-truck"></i>

            <h3>
                Livraison Rapide
            </h3>

            <p>
                Expédition rapide partout au Sénégal.
            </p>

        </div>


        <div class="why-card">

            <i class="fas fa-certificate"></i>

            <h3>
                Produits Authentiques
            </h3>

            <p>
                Des produits sélectionnés auprès de marques reconnues.
            </p>

        </div>


        <div class="why-card">

            <i class="fas fa-headset"></i>

            <h3>
                Support Client
            </h3>

            <p>
                Nous restons disponibles pour vous accompagner.
            </p>

        </div>


        <div class="why-card">

            <i class="fas fa-lock"></i>

            <h3>
                Paiement Sécurisé
            </h3>

            <p>
                Orange Money, PayPal et cartes bancaires.
            </p>

        </div>


    </div>

</section>


<!-- =========================================================
     NEWSLETTER
========================================================= -->

<section class="newsletter">


    <div class="newsletter-content">


        <h2>
            Restez informé(e) de nos nouveautés
        </h2>


        <p>
            Recevez nos offres exclusives, promotions et conseils beauté
            directement par email.
        </p>


        <form
            class="newsletter-form"
            method="post"
            action=""
        >

            <input
                type="email"
                name="newsletter_email"
                placeholder="Votre adresse email"
                required
            >

            <button type="submit">
                S'abonner
            </button>

        </form>


        <?php if (!empty($messageNewsletter)): ?>

            <p class="newsletter-message <?= htmlspecialchars($typeNewsletter) ?>">

                <?= htmlspecialchars($messageNewsletter) ?>

            </p>

        <?php endif; ?>


    </div>

</section>


<!-- =========================================================
     FOOTER
========================================================= -->

<?php include 'includes/footer.php'; ?>