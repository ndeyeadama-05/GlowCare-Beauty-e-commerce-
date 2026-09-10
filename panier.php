<?php include 'includes/header.php'; ?>
    <link rel="stylesheet" href="/assets/css/style.css">

<section class="cart-page">

    <h1>Mon Panier</h1>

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

            <tr>

                <td class="product-cell">

                    <img src="assets/images/produit-test.png" alt="">

                    <span>Nom du produit</span>

                </td>

                <td>18 000 FCFA</td>

                <td>

                    <input type="number"
                           value="1"
                           min="1">

                </td>

                <td>18 000 FCFA</td>

                <td>

                    <a href="#" class="remove-btn">
                        ✕
                    </a>

                </td>

            </tr>

        </tbody>

    </table>

    <div class="cart-summary">

        <h3>Total : 18 000 FCFA</h3>

        <a href="checkout.php" class="checkout-btn">
            Passer la commande
        </a>

    </div>

</section>

<?php include 'includes/footer.php'; ?>