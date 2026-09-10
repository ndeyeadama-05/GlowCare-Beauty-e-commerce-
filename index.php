<?php include 'includes/header.php'; ?>

<section class="hero">
    <img src="assets/images/banner-accueil.webp"
         alt="GlowCare Beauty"
         class="hero-image">

    <a href="boutique.php" class="hero-btn">
        Découvrir la boutique
    </a>
</section>
<section class="categories">

    <h2>Nos Catégories</h2>

    <div class="categories-grid">

        <a href="categories/visage.php" class="category-card">
            <img src="assets/images/Section-visage.png" alt="">
            <span>Soins Visage</span>
        </a>
         <a href="categories/cheveux.php" class="category-card">
            <img src="assets/images/Section-cheuveux.png" alt="">
            <span>Soins Cheveux</span>
        </a>
         <a href="categories/parapharmacie.php" class="category-card">
            <img src="assets/images/Section-parapharma.png" alt="">
            <span>Parapharmacie</span>
        </a>

      

        <a href="categories/skincare-coreen.php" class="category-card">
            <img src="assets/images/section-coreen-2.png" alt="">
            <span>Skin Care Coréen</span>
        </a>

       

        <a href="categories/maquillage.php" class="category-card">
            <img src="assets/images/Section-maquillage.png" alt="">
            <span>Maquillage</span>
        </a>
          <a href="categories/corps.php" class="category-card">
            <img src="assets/images/Section-corp.png" alt="">
            <span>Corps</span>
        </a>

    </div>

</section>
<section class="popular-products">

    <h2>Produits Populaires</h2>

    <div class="products-grid">

        <div class="product-card">
            <span class="badge">Promo</span>

            <img src="assets/images/produit-1.png" alt="">

            <h3>Nom du Produit</h3>

            <div class="price">
                <span class="old-price">25 000 FCFA</span>
                <span class="new-price">18 000 FCFA</span>
            </div>

            <a href="#" class="product-btn">
    Découvrir
</a>
        </div>

        

    </div>

</section>

<section class="new-products">

    <h2>Nouveautés</h2>

    <div class="products-grid">

        <div class="product-card">
            <span class="badge">Promo</span>

            <img src="assets/images/produit-1.png" alt="">

            <h3>Nom du Produit</h3>

            <div class="price">
                <span class="old-price">25 000 FCFA</span>
                <span class="new-price">18 000 FCFA</span>
            </div>

            <a href="#" class="product-btn">
    Découvrir
</a>
        </div>

        

    </div>

</section>
<section class="why-us">

    <h2>Pourquoi choisir GlowCare ?</h2>

    <div class="why-grid">

        <div class="why-card">
            <i class="fas fa-truck"></i>
            <h3>Livraison Rapide</h3>
            <p>Expédition rapide partout au Sénégal.</p>
        </div>

        <div class="why-card">
            <i class="fas fa-certificate"></i>
            <h3>Produits Authentiques</h3>
            <p>Des produits sélectionnés auprès de marques reconnues.</p>
        </div>

        <div class="why-card">
            <i class="fas fa-headset"></i>
            <h3>Support Client</h3>
            <p>Nous restons disponibles pour vous accompagner.</p>
        </div>

        <div class="why-card">
            <i class="fas fa-lock"></i>
            <h3>Paiement Sécurisé</h3>
            <p>Orange Money, PayPal et cartes bancaires.</p>
        </div>

    </div>

</section>
<section class="newsletter">

    <div class="newsletter-content">

        <h2>Restez informé(e) de nos nouveautés</h2>

        <p>
            Recevez nos offres exclusives, promotions et conseils beauté directement par email.
        </p>

        <form class="newsletter-form">

            <input type="email"
                   placeholder="Votre adresse email"
                   required>

            <button type="submit">
                S'abonner
            </button>

        </form>

    </div>

</section>
<?php include 'includes/footer.php'; ?>