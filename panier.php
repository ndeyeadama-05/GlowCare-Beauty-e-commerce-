<?php

session_start();

require 'config/database.php';


/* ==============================
   INITIALISER LE PANIER
============================== */

if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}


/* ==============================
   MODIFIER OU SUPPRIMER
============================== */

if (isset($_POST['action'])) {

    $action = $_POST['action'];

    /* -------- MODIFIER QUANTITÉ -------- */

    if ($action === 'modifier') {

        $produit_id = (int) ($_POST['produit_id'] ?? 0);
        $quantite = (int) ($_POST['quantite'] ?? 1);

        if ($quantite < 1) {
            $quantite = 1;
        }

        if (isset($_SESSION['panier'][$produit_id])) {

            $_SESSION['panier'][$produit_id] = $quantite;

        }
    }


    /* -------- SUPPRIMER -------- */

    if ($action === 'supprimer') {

        $produit_id = (int) ($_POST['produit_id'] ?? 0);

        if (isset($_SESSION['panier'][$produit_id])) {

            unset($_SESSION['panier'][$produit_id]);

        }
    }

    header("Location: panier.php");
    exit;
}


/* ==============================
   AJOUTER AU PANIER
============================== */

if (isset($_POST['produit_id']) && !isset($_POST['action'])) {

    $produit_id = (int) ($_POST['produit_id'] ?? 0);
    $quantite = (int) ($_POST['quantite'] ?? 1);

    if ($quantite < 1) {
        $quantite = 1;
    }


    /* Vérifier que le produit existe */

    $stmt = $pdo->prepare("
        SELECT *
        FROM produits
        WHERE id = ?
    ");

    $stmt->execute([$produit_id]);

    $produit = $stmt->fetch(PDO::FETCH_ASSOC);


    if ($produit) {

        $stock = (int) $produit['stock'];

        $quantite_actuelle =
            $_SESSION['panier'][$produit_id] ?? 0;

        $nouvelle_quantite =
            $quantite_actuelle + $quantite;


        if ($stock <= 0) {

            $_SESSION['message_panier'] =
                "Ce produit est en rupture de stock.";

        } elseif ($nouvelle_quantite > $stock) {

            $_SESSION['message_panier'] =
                "Stock insuffisant. Il reste seulement "
                . $stock
                . " exemplaire(s).";

        } else {

            $_SESSION['panier'][$produit_id] =
                $nouvelle_quantite;

            $_SESSION['message_panier'] =
                "Produit ajouté au panier.";

        }

    }


    /* ==============================
       RETOUR À LA PAGE PRÉCÉDENTE
    ============================== */

    $retour = $_POST['retour'] ?? 'panier.php';

if (strpos($retour, '/') === 0) {
    header("Location: " . $retour);
} else {
    header("Location: /" . ltrim($retour, '/'));
}

exit;
}


/* ==============================
   RÉCUPÉRER LES PRODUITS
============================== */

$produits_panier = [];

$total_panier = 0;


if (!empty($_SESSION['panier'])) {

    $ids = array_keys($_SESSION['panier']);

    $placeholders = implode(
        ',',
        array_fill(0, count($ids), '?')
    );

    $stmt = $pdo->prepare("
        SELECT *
        FROM produits
        WHERE id IN ($placeholders)
    ");

    $stmt->execute($ids);

    $produits_panier = $stmt->fetchAll(PDO::FETCH_ASSOC);
}


include 'includes/header.php';

?>

<link rel="stylesheet" href="/assets/css/style.css">


<section class="cart-page">

    <h1>Mon Panier</h1>


    <?php if (empty($produits_panier)): ?>

        <div class="empty-cart">

            <h2>Votre panier est vide</h2>

            <p>
                Vous n'avez encore ajouté aucun produit.
            </p>

            <a href="boutique.php" class="product-btn">
                Découvrir la boutique
            </a>

        </div>


    <?php else: ?>


        <table class="cart-table">

            <thead>

                <tr>

                    <th>Produit</th>
                    <th>Prix</th>
                    <th>Quantité</th>
                    <th>Total</th>
                    <th></th>

                </tr>

            </thead>


            <tbody>

                <?php foreach ($produits_panier as $produit): ?>

                    <?php

                    $id = $produit['id'];

                    $quantite = $_SESSION['panier'][$id];

                    $total_produit =
                        $produit['prix'] * $quantite;

                    $total_panier += $total_produit;

                    ?>


                    <tr>

                        <td class="product-cell">

                            <img
                                src="assets/images/<?= htmlspecialchars($produit['image']); ?>"
                                alt="<?= htmlspecialchars($produit['nom']); ?>"
                            >

                            <span>
                                <?= htmlspecialchars($produit['nom']); ?>
                            </span>

                        </td>


                        <td>

                            <?= number_format(
                                $produit['prix'],
                                0,
                                ',',
                                ' '
                            ); ?>

                            FCFA

                        </td>


                        <td>

                            <form
                                action="panier.php"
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
                                    value="<?= $id; ?>"
                                >

                                <input
                                    type="number"
                                    name="quantite"
                                    value="<?= $quantite; ?>"
                                    min="1"
                                >

                                <button type="submit">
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
                            ); ?>

                            FCFA

                        </td>


                        <td>

                            <form
                                action="panier.php"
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
                                    value="<?= $id; ?>"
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
                ); ?>

                FCFA

            </h3>


            <a
                href="checkout.php"
                class="checkout-btn"
            >
                Passer la commande
            </a>

        </div>


    <?php endif; ?>


</section>


<?php include 'includes/footer.php'; ?>