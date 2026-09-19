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
   MODIFIER / SUPPRIMER
========================================================= */

if (isset($_POST['action'])) {

    $action =
        $_POST['action'];


    /* MODIFIER */

    if ($action === 'modifier') {

        $produit_id =
            (int) ($_POST['produit_id'] ?? 0);

        $quantite =
            (int) ($_POST['quantite'] ?? 1);


        if ($quantite < 1) {
            $quantite = 1;
        }


        if (
            isset(
                $_SESSION['panier'][$produit_id]
            )
        ) {

            $_SESSION['panier'][$produit_id] =
                $quantite;
        }
    }


    /* SUPPRIMER */

    if ($action === 'supprimer') {

        $produit_id =
            (int) ($_POST['produit_id'] ?? 0);


        if (
            isset(
                $_SESSION['panier'][$produit_id]
            )
        ) {

            unset(
                $_SESSION['panier'][$produit_id]
            );
        }
    }


    /* AJAX */

    if ($isAjaxRequest) {

        header(
            'Content-Type: application/json; charset=utf-8'
        );


        echo json_encode([
            'success' => true,
            'cartCount' =>
                array_sum(
                    $_SESSION['panier']
                )
        ]);


        exit;
    }


    header(
        'Location: '
        . BASE_URL
        . '/panier.php'
    );

    exit;
}


/* =========================================================
   AJOUTER AU PANIER
========================================================= */

if (
    isset($_POST['produit_id'])
    &&
    !isset($_POST['action'])
) {

    $produit_id =
        (int) ($_POST['produit_id'] ?? 0);

    $quantite =
        (int) ($_POST['quantite'] ?? 1);


    if ($quantite < 1) {
        $quantite = 1;
    }


    $stmt =
        $pdo->prepare("
            SELECT *
            FROM produits
            WHERE id = ?
        ");


    $stmt->execute([
        $produit_id
    ]);


    $produit =
        $stmt->fetch();


    if ($produit) {

        $stock =
            (int) $produit['stock'];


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

    } else {

        $_SESSION['message_panier'] =
            "Produit introuvable.";
    }


    /* AJAX */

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
                array_sum(
                    $_SESSION['panier']
                )
        ]);


        exit;
    }


    /* =====================================================
       RETOUR
    ====================================================== */

    $retour =
        $_POST['retour']
        ?? '';


    /*
     * On accepte uniquement les chemins internes.
     */

    if (
        $retour === ''
        ||
        strpos($retour, 'http://') === 0
        ||
        strpos($retour, 'https://') === 0
    ) {

        $retour =
            BASE_URL . '/panier.php';

    } else {

        $retourPath =
            parse_url(
                $retour,
                PHP_URL_PATH
            );


        if (!$retourPath) {

            $retourPath =
                '/panier.php';
        }


        /*
         * Si le chemin contient déjà BASE_URL,
         * on ne l'ajoute pas une deuxième fois.
         */

        if (
            BASE_URL !== ''
            &&
            strpos(
                $retourPath,
                BASE_URL
            ) === 0
        ) {

            $destination =
                $retourPath;

        } else {

            $destination =
                BASE_URL
                . '/'
                . ltrim(
                    $retourPath,
                    '/'
                );
        }


        $query =
            parse_url(
                $retour,
                PHP_URL_QUERY
            );


        if ($query) {

            $destination .=
                '?' . $query;
        }
    }


    header(
        'Location: ' . $destination
    );

    exit;
}


/* =========================================================
   RÉCUPÉRER LES PRODUITS
========================================================= */

$produits_panier = [];

$total_panier = 0;


if (!empty($_SESSION['panier'])) {

    $ids =
        array_keys(
            $_SESSION['panier']
        );


    $placeholders =
        implode(
            ',',
            array_fill(
                0,
                count($ids),
                '?'
            )
        );


    $stmt =
        $pdo->prepare("
            SELECT *
            FROM produits
            WHERE id IN ($placeholders)
        ");


    $stmt->execute($ids);


    $produits_panier =
        $stmt->fetchAll();
}


/* =========================================================
   HEADER
========================================================= */

include __DIR__ . '/includes/header.php';

?>


<section class="cart-page">


    <h1>
        Mon Panier
    </h1>


    <?php if (
        !empty(
            $_SESSION['message_panier']
        )
    ): ?>

        <div class="cart-success-message">

            ✓

            <?= htmlspecialchars(
                $_SESSION['message_panier']
            ) ?>

        </div>


        <?php

        unset(
            $_SESSION['message_panier']
        );

        ?>

    <?php endif; ?>


    <?php if (
        empty($produits_panier)
    ): ?>


        <div class="empty-cart">

            <h2>
                Votre panier est vide
            </h2>

            <p>
                Vous n'avez encore ajouté aucun produit.
            </p>


            <a
                href="<?= BASE_URL ?>/boutique.php"
                class="product-btn"
            >
                Découvrir la boutique
            </a>

        </div>


    <?php else: ?>


        <table class="cart-table">

            <thead>

                <tr>

                    <th>
                        Produit
                    </th>

                    <th>
                        Prix
                    </th>

                    <th>
                        Quantité
                    </th>

                    <th>
                        Total
                    </th>

                    <th></th>

                </tr>

            </thead>


            <tbody>


                <?php foreach (
                    $produits_panier
                    as $produit
                ): ?>

                    <?php

                    $id =
                        $produit['id'];


                    $quantite =
                        $_SESSION['panier'][$id];


                    $total_produit =
                        $produit['prix']
                        * $quantite;


                    $total_panier +=
                        $total_produit;

                    ?>


                    <tr>


                        <td class="product-cell">

                            <img
                                src="<?= BASE_URL ?>/assets/images/<?= htmlspecialchars($produit['image']) ?>"
                                alt="<?= htmlspecialchars($produit['nom']) ?>"
                            >


                            <span>
                                <?= htmlspecialchars(
                                    $produit['nom']
                                ) ?>
                            </span>

                        </td>


                        <td>

                            <?= number_format(
                                $produit['prix'],
                                0,
                                ',',
                                ' '
                            ) ?>

                            FCFA

                        </td>


                        <td>

                            <form
                                action="<?= BASE_URL ?>/panier.php"
                                method="POST"
                                class="quantity-form"
                            >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="modifier"
                                >


                                <input
                                    type="hidden"
                                    name="produit_id"
                                    value="<?= $id ?>"
                                >


                                <input
                                    type="number"
                                    name="quantite"
                                    value="<?= $quantite ?>"
                                    min="1"
                                >


                                <button
                                    type="submit"
                                >
                                    Modifier
                                </button>

                            </form>

                        </td>


                        <td>

                            <?= number_format(
                                $total_produit,
                                0,
                                ',',
                                ' '
                            ) ?>

                            FCFA

                        </td>


                        <td>

                            <form
                                action="<?= BASE_URL ?>/panier.php"
                                method="POST"
                            >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="supprimer"
                                >


                                <input
                                    type="hidden"
                                    name="produit_id"
                                    value="<?= $id ?>"
                                >


                                <button
                                    type="submit"
                                    class="remove-btn"
                                >
                                    ✕
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>


        <div class="cart-summary">

            <h3>

                Total :

                <?= number_format(
                    $total_panier,
                    0,
                    ',',
                    ' '
                ) ?>

                FCFA

            </h3>


            <a
                href="<?= BASE_URL ?>/checkout.php"
                class="checkout-btn"
            >
                Passer la commande
            </a>

        </div>


    <?php endif; ?>


</section>


<?php include __DIR__ . '/includes/footer.php'; ?>