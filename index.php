<?php

require_once __DIR__ . '/config/env.php';
require_once __DIR__ . '/config/database.php';


/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================================================
   AJAX
========================================================= */

$isAjaxRequest =
    isset($_SERVER['HTTP_X_REQUESTED_WITH'])
    &&
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH'])
        === 'xmlhttprequest';


/* =========================================================
   INITIALISER LE PANIER
========================================================= */

if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}


/* =========================================================
   AJOUTER AU PANIER
========================================================= */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    &&
    isset($_POST['produit_id'])
    &&
    !isset($_POST['newsletter_email'])
) {

    $produit_id =
        (int) ($_POST['produit_id'] ?? 0);

    $quantite =
        (int) ($_POST['quantite'] ?? 1);


    if ($quantite < 1) {
        $quantite = 1;
    }


    $stmtPanier =
        $pdo->prepare("
            SELECT *
            FROM produits
            WHERE id = ?
        ");

    $stmtPanier->execute([
        $produit_id
    ]);


    $produitPanier =
        $stmtPanier->fetch();


    if (!$produitPanier) {

        $_SESSION['message_panier'] =
            "Produit introuvable.";

    } else {

        $stock =
            (int) $produitPanier['stock'];


        $quantiteActuelle =
            $_SESSION['panier'][$produit_id]
            ?? 0;


        $nouvelleQuantite =
            $quantiteActuelle + $quantite;


        if ($stock <= 0) {

            $_SESSION['message_panier'] =
                "Ce produit est en rupture de stock.";

        } elseif (
            $nouvelleQuantite > $stock
        ) {

            $_SESSION['message_panier'] =
                "Stock insuffisant. Il reste seulement "
                . $stock
                . " exemplaire(s).";

        } else {

            $_SESSION['panier'][$produit_id] =
                $nouvelleQuantite;

            $_SESSION['message_panier'] =
                "Produit ajouté au panier.";
        }
    }


    if ($isAjaxRequest) {

        $messagePanierAjax =
            $_SESSION['message_panier']
            ?? '';

        unset(
            $_SESSION['message_panier']
        );


        header(
            'Content-Type: application/json; charset=utf-8'
        );


        echo json_encode([
            'success' => true,
            'message' => $messagePanierAjax,
            'cartCount' =>
                array_sum($_SESSION['panier'])
        ]);

        exit;
    }


    header(
        'Location: '
        . BASE_URL
        . '/index.php'
    );

    exit;
}


/* =========================================================
   NEWSLETTER
========================================================= */

$messageNewsletter = '';
$typeNewsletter = '';


if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    &&
    isset($_POST['newsletter_email'])
) {

    $email =
        trim($_POST['newsletter_email']);


    if (
        !filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )
    ) {

        $messageNewsletter =
            "Veuillez entrer une adresse email valide.";

        $typeNewsletter =
            "error";

    } else {

        try {

            $stmtNewsletter =
                $pdo->prepare("
                    INSERT INTO newsletter (email)
                    VALUES (:email)
                ");


            $stmtNewsletter->execute([
                ':email' => $email
            ]);


            $messageNewsletter =
                "Merci ! Vous êtes maintenant inscrit(e) à notre newsletter.";

            $typeNewsletter =
                "success";

        } catch (PDOException $e) {

            if (
                $e->getCode() == 23000
            ) {

                $messageNewsletter =
                    "Cette adresse email est déjà inscrite.";

                $typeNewsletter =
                    "error";

            } else {

                $messageNewsletter =
                    "Une erreur est survenue. Veuillez réessayer.";

                $typeNewsletter =
                    "error";
            }
        }
    }


    if ($isAjaxRequest) {

        header(
            'Content-Type: application/json; charset=utf-8'
        );


        echo json_encode([
            'success' => true,
            'message' => $messageNewsletter,
            'type' => $typeNewsletter
        ]);

        exit;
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
    $pdo->query(
        $sqlPopulaires
    )->fetchAll();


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
    $pdo->query(
        $sqlNouveautes
    )->fetchAll();


/* =========================================================
   HEADER
========================================================= */

include __DIR__ . '/includes/header.php';

?>


<!-- HERO -->
<!--
<section class="hero">

    <img
        src="<?= BASE_URL ?>/assets/images/banner-accueil.webp"
        alt="GlowCare Beauty"
        class="hero-image"
    >

</section>
-->
<section class="hero">

    <img
        src="assets/images/banner-accueil.webp"
        alt="Soins visage GlowCare Beauty"
        class="hero-image"
    >

</section>


<!-- CATÉGORIES -->

<section class="categories">

    <h2>Nos Catégories</h2>

    <div class="categories-grid">


        <a
            href="<?= BASE_URL ?>/categories/visage.php"
            class="category-card"
        >

            <img
                src="<?= BASE_URL ?>/assets/images/Section-visage.png"
                alt="Soins Visage"
            >

            <span>
                Soins Visage
            </span>

        </a>


        <a
            href="<?= BASE_URL ?>/categories/cheveux.php"
            class="category-card"
        >

            <img
                src="<?= BASE_URL ?>/assets/images/Section-cheuveux.png"
                alt="Soins Cheveux"
            >

            <span>
                Soins Cheveux
            </span>

        </a>


        <a
            href="<?= BASE_URL ?>/categories/parapharmacie.php"
            class="category-card"
        >

            <img
                src="<?= BASE_URL ?>/assets/images/Section-parapharma.png"
                alt="Parapharmacie"
            >

            <span>
                Parapharmacie
            </span>

        </a>


        <a
            href="<?= BASE_URL ?>/categories/skincare-coreen.php"
            class="category-card"
        >

            <img
                src="<?= BASE_URL ?>/assets/images/section-coreen-2.png"
                alt="Skin Care Coréen"
            >

            <span>
                Skin Care Coréen
            </span>

        </a>


        <a
            href="<?= BASE_URL ?>/categories/maquillage.php"
            class="category-card"
        >

            <img
                src="<?= BASE_URL ?>/assets/images/Section-maquillage.png"
                alt="Maquillage"
            >

            <span>
                Maquillage
            </span>

        </a>


        <a
            href="<?= BASE_URL ?>/categories/corps.php"
            class="category-card"
        >

            <img
                src="<?= BASE_URL ?>/assets/images/Section-corp.png"
                alt="Corps"
            >

            <span>
                Corps
            </span>

        </a>

    </div>

</section>


<!-- PRODUITS POPULAIRES -->

<section class="popular-products">

    <h2>
        Produits Populaires
    </h2>


    <?php if (!empty($resultPopulaires)): ?>

        <section class="modern-products-grid">

            <?php foreach (
                $resultPopulaires
                as $produit
            ): ?>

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
                                    action="<?= BASE_URL ?>/index.php"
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


<!-- NOUVEAUTÉS -->

<section
    class="new-products"
    id="nouveautes"
>

    <h2>
        Nouveautés
    </h2>


    <?php if (!empty($resultNouveautes)): ?>

        <section class="modern-products-grid">

            <?php foreach (
                $resultNouveautes
                as $produit
            ): ?>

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
                                    action="<?= BASE_URL ?>/index.php"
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


<!-- POURQUOI CHOISIR GLOWCARE -->

<section class="why-us">

    <h2>
        Pourquoi choisir GlowCare ?
    </h2>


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


<!-- NEWSLETTER -->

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
            action="<?= BASE_URL ?>/index.php"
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

            <p
                class="newsletter-message <?= htmlspecialchars($typeNewsletter) ?>"
            >

                <?= htmlspecialchars(
                    $messageNewsletter
                ) ?>

            </p>

        <?php endif; ?>

    </div>

</section>


<?php include __DIR__ . '/includes/footer.php'; ?>