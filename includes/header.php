<?php

require_once __DIR__ . '/../config/env.php';


/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================================================
   NOMBRE DE PRODUITS DU PANIER
========================================================= */

$nombrePanier = 0;

if (!empty($_SESSION['panier'])) {
    $nombrePanier = array_sum($_SESSION['panier']);
}


/* =========================================================
   MESSAGE PANIER
========================================================= */

$messagePanier = $_SESSION['message_panier'] ?? '';

if ($messagePanier !== '') {
    unset($_SESSION['message_panier']);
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

    <title>GlowCare Beauty</title>


    <!-- CSS PRINCIPAL -->

    <link
        rel="stylesheet"
        href="<?= BASE_URL ?>/assets/css/style.css"
    >
     <!-- button whatsapp -->
    
     <link rel="stylesheet"
      href="<?= BASE_URL ?>/includes/Whatsapp-button/style.css"
      >

    <!-- FONT AWESOME -->

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
    >


</head>


<body>


<header class="header">


    <!-- MENU MOBILE -->

    <input
        type="checkbox"
        id="mobile-menu-toggle"
        class="mobile-menu-toggle"
    >

    <label
        for="mobile-menu-toggle"
        class="mobile-menu-button"
        aria-label="Ouvrir le menu"
    >

        <i class="fas fa-bars"></i>

    </label>


    <!-- LOGO -->

    <div class="logo">

        <a href="<?= BASE_URL ?>/index.php">

            <img
                src="<?= BASE_URL ?>/assets/images/logo_rose_trans.png"
                alt="GlowCare Beauty"
            >

        </a>

    </div>


    <!-- MENU PRINCIPAL -->

    <nav class="menu">

        <a
            href="<?= BASE_URL ?>/index.php"
            class="<?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>"
        >
            Accueil
        </a>


        <a
            href="<?= BASE_URL ?>/boutique.php"
            class="<?= basename($_SERVER['PHP_SELF']) === 'boutique.php' ? 'active' : '' ?>"
        >
            Boutique
        </a>


        <a
            href="<?= BASE_URL ?>/categories/visage.php"
            class="<?= basename($_SERVER['PHP_SELF']) === 'visage.php' ? 'active' : '' ?>"
        >
            Soins Visage
        </a>


        <a
            href="<?= BASE_URL ?>/categories/corps.php"
            class="<?= basename($_SERVER['PHP_SELF']) === 'corps.php' ? 'active' : '' ?>"
        >
            Corps
        </a>


        <a
            href="<?= BASE_URL ?>/categories/cheveux.php"
            class="<?= basename($_SERVER['PHP_SELF']) === 'cheveux.php' ? 'active' : '' ?>"
        >
            Soins Cheveux
        </a>


        <a
            href="<?= BASE_URL ?>/categories/skincare-coreen.php"
            class="<?= basename($_SERVER['PHP_SELF']) === 'skincare-coreen.php' ? 'active' : '' ?>"
        >
            Skin Care Coréen
        </a>


        <a
            href="<?= BASE_URL ?>/categories/parapharmacie.php"
            class="<?= basename($_SERVER['PHP_SELF']) === 'parapharmacie.php' ? 'active' : '' ?>"
        >
            Parapharmacie
        </a>


        <a
            href="<?= BASE_URL ?>/categories/maquillage.php"
            class="<?= basename($_SERVER['PHP_SELF']) === 'maquillage.php' ? 'active' : '' ?>"
        >
            Maquillage
        </a>


        <a
            href="<?= BASE_URL ?>/contact.php"
            class="<?= basename($_SERVER['PHP_SELF']) === 'contact.php' ? 'active' : '' ?>"
        >
            Contact
        </a>

    </nav>


    <!-- PARTIE DROITE -->

    <div class="header-right">

        <div class="header-actions">


            <!-- RECHERCHE -->

            <form
                class="search-form"
                method="GET"
                action="<?= BASE_URL ?>/boutique.php#produits"
            >

                <input
                    type="text"
                    name="recherche"
                    placeholder="Rechercher un produit..."
                >

                <button
                    type="submit"
                    aria-label="Rechercher"
                >

                    <i class="fas fa-search search-icon-mobile"></i>

                </button>

            </form>


            <!-- PANIER -->

            <a
                href="<?= BASE_URL ?>/panier.php"
                class="cart-icon <?= basename($_SERVER['PHP_SELF']) === 'panier.php' ? 'active' : '' ?>"
            >

                <i class="fas fa-shopping-cart"></i>

                <span class="cart-text">
                    Panier
                </span>


                <?php if ($nombrePanier > 0): ?>

                    <span class="cart-count">
                        <?= $nombrePanier ?>
                    </span>

                <?php endif; ?>

            </a>

        </div>


        <!-- MESSAGE PANIER -->

        <?php if ($messagePanier !== ''): ?>

            <div class="cart-message">

                <?= htmlspecialchars($messagePanier) ?>

            </div>

        <?php endif; ?>

    </div>

    <?php include __DIR__ . '/Whatsapp-button/Boutton_WatsApp.php'; ?>

</header>


<script>

(function () {

    const cartLink = document.querySelector('.cart-icon');


    const updateCart = function (count) {

        if (!cartLink) {
            return;
        }

        let counter =
            cartLink.querySelector('.cart-count');


        if (count > 0 && !counter) {

            counter =
                document.createElement('span');

            counter.className =
                'cart-count';

            cartLink.appendChild(counter);
        }


        if (counter) {

            counter.textContent = count;

            counter.hidden = count < 1;
        }

    };


    const showCartMessage = function (message) {

        if (!message) {
            return;
        }


        let messageElement =
            document.querySelector('.cart-message');


        if (!messageElement) {

            messageElement =
                document.createElement('div');

            messageElement.className =
                'cart-message';

            const headerRight =
                document.querySelector('.header-right');

            if (headerRight) {
                headerRight.appendChild(messageElement);
            }
        }


        messageElement.textContent =
            message;

        messageElement.hidden = false;
    };


    const refreshCart = function () {

        return fetch(
            window.location.href,
            {
                headers: {
                    'X-Requested-With':
                        'XMLHttpRequest'
                }
            }
        )

        .then(function (response) {

            return response.text();

        })

        .then(function (html) {

            const nextDocument =
                new DOMParser()
                    .parseFromString(
                        html,
                        'text/html'
                    );


            const currentCart =
                document.querySelector(
                    '.cart-page'
                );


            const nextCart =
                nextDocument.querySelector(
                    '.cart-page'
                );


            if (
                currentCart &&
                nextCart
            ) {

                currentCart.replaceWith(
                    nextCart
                );
            }

        });

    };


    /* =====================================================
       PANIER / NEWSLETTER
    ====================================================== */

    document.addEventListener(
        'submit',
        function (event) {

            const form =
                event.target;


            if (
                !(form instanceof HTMLFormElement)
                ||
                form.method.toLowerCase() !== 'post'
                ||
                form.dataset.nativeSubmit === 'true'
            ) {

                return;
            }


            const formData =
                new FormData(form);


            const isNewsletter =
                formData.has(
                    'newsletter_email'
                );


            const isCartAction =
                formData.has(
                    'produit_id'
                );


            if (
                !isNewsletter &&
                !isCartAction
            ) {

                return;
            }


            event.preventDefault();


            fetch(
                form.action ||
                window.location.href,
                {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With':
                            'XMLHttpRequest',
                        'Accept':
                            'application/json'
                    }
                }
            )

            .then(function (response) {

                return response.json();

            })

            .then(function (data) {

                if (
                    typeof data.cartCount
                    === 'number'
                ) {

                    updateCart(
                        data.cartCount
                    );
                }


                if (isNewsletter) {

                    let messageElement =
                        form.parentElement
                            .querySelector(
                                '.newsletter-message'
                            );


                    if (!messageElement) {

                        messageElement =
                            document.createElement(
                                'p'
                            );

                        messageElement.className =
                            'newsletter-message';

                        form.parentElement
                            .appendChild(
                                messageElement
                            );
                    }


                    messageElement.textContent =
                        data.message || '';


                    messageElement.className =
                        'newsletter-message '
                        + (data.type || '');

                }

                else if (data.message) {

                    showCartMessage(
                        data.message
                    );
                }


                if (
                    formData.has('action')
                ) {

                    return refreshCart();
                }

            })

            .catch(function () {

                form.dataset.nativeSubmit =
                    'true';

                form.submit();

            });

        }
    );


    /* =====================================================
       BOUTIQUE
    ====================================================== */

    const updateShopContent =
        function (url) {

            const currentShop =
                document.querySelector(
                    '.modern-shop'
                );


            if (!currentShop) {

                return Promise.reject(
                    new Error(
                        'Shop content not found'
                    )
                );

            }


            return fetch(
                url.href,
                {
                    headers: {
                        'X-Requested-With':
                            'XMLHttpRequest'
                    }
                }
            )

            .then(function (response) {

                if (!response.ok) {

                    throw new Error(
                        'Shop request failed'
                    );

                }

                return response.text();

            })

            .then(function (html) {

                const nextDocument =
                    new DOMParser()
                        .parseFromString(
                            html,
                            'text/html'
                        );


                const nextShop =
                    nextDocument.querySelector(
                        '.modern-shop'
                    );


                if (!nextShop) {

                    throw new Error(
                        'Filtered shop content not found'
                    );

                }


                currentShop.replaceWith(
                    nextShop
                );


                window.history.pushState(
                    {},
                    '',
                    url.href
                );


                const products =
                    document.getElementById(
                        'produits'
                    );


                if (products) {

                    products.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });

                }

            });

        };


    /* =====================================================
       RECHERCHE / TRI
    ====================================================== */

    document.addEventListener(
        'submit',
        function (event) {

            const form =
                event.target;


            if (
                !(form instanceof HTMLFormElement)
                ||
                (
                    !form.classList.contains(
                        'modern-search'
                    )
                    &&
                    !form.classList.contains(
                        'modern-sort'
                    )
                )
            ) {

                return;
            }


            event.preventDefault();


            const url =
                new URL(
                    form.action ||
                    window.location.href,
                    window.location.href
                );


            const formData =
                new FormData(form);


            const query =
                new URLSearchParams(
                    formData
                );


            url.search =
                query.toString();


            url.hash =
                'produits';


            updateShopContent(url)
                .catch(function () {

                    form.submit();

                });

        }
    );


    /* =====================================================
       TRI
    ====================================================== */

    document.addEventListener(
        'change',
        function (event) {

            const select =
                event.target;


            if (
                !(select instanceof HTMLSelectElement)
                ||
                !select.form
                ||
                !select.form.classList.contains(
                    'modern-sort'
                )
            ) {

                return;
            }


            const url =
                new URL(
                    select.form.action ||
                    window.location.href,
                    window.location.href
                );


            const formData =
                new FormData(
                    select.form
                );


            const query =
                new URLSearchParams(
                    formData
                );


            url.search =
                query.toString();


            url.hash =
                'produits';


            updateShopContent(url)
                .catch(function () {

                    select.form.submit();

                });

        }
    );


    /* =====================================================
       CATÉGORIES
    ====================================================== */

    document.addEventListener(
        'click',
        function (event) {

            const clearSearch =
                event.target.closest(
                    '.clear-search'
                );


            if (
                clearSearch &&
                document.querySelector(
                    '.modern-shop'
                )
            ) {

                event.preventDefault();


                const url =
                    new URL(
                        clearSearch.href,
                        window.location.href
                    );


                url.hash =
                    'produits';


                updateShopContent(url)
                    .catch(function () {

                        window.location.href =
                            clearSearch.href;

                    });


                return;
            }


            const link =
                event.target.closest(
                    '.category-pill'
                );


            if (
                !link ||
                !document.querySelector(
                    '.modern-shop'
                )
            ) {

                return;
            }


            event.preventDefault();


            const url =
                new URL(
                    link.href,
                    window.location.href
                );


            url.hash =
                'produits';


            updateShopContent(url)
                .catch(function () {

                    window.location.href =
                        link.href;

                });

        }
    );

}());

</script>