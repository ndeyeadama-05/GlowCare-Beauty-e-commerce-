<?php include 'includes/header.php'; ?>

<section class="checkout-page">

    <h1>Finaliser la commande</h1>

    <div class="checkout-container">

        <div class="checkout-form">

            <h2>Informations client</h2>

            <form>

                <input type="text"
                       placeholder="Nom complet">

                <input type="tel"
                       placeholder="Téléphone">

                <input type="email"
                       placeholder="Adresse email">

                <textarea
                    placeholder="Adresse de livraison"></textarea>

                <h3>Mode de paiement</h3>

                <label>
                    <input type="radio" name="payment">
                    Orange Money
                </label>

                <label>
                    <input type="radio" name="payment">
                    Wave
                </label>

                <label>
                    <input type="radio" name="payment">
                    PayPal
                </label>

                <label>
                    <input type="radio" name="payment">
                    Carte bancaire
                </label>

            </form>

        </div>

        <div class="order-summary">

            <h2>Résumé</h2>

            <p>Sous-total : 18 000 FCFA</p>

            <p>Livraison : 2 000 FCFA</p>

            <h3>Total : 20 000 FCFA</h3>

            <button class="order-btn">
                Commander
            </button>

        </div>

    </div>

</section>

<?php include 'includes/footer.php'; ?>