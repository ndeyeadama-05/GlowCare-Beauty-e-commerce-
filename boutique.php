<?php include 'includes/header.php'; ?>

<!-- BANNIÈRE -->
<section class="shop-banner">

    <img src="assets/images/Banniere-Boutique.png"
         alt="Boutique GlowCare"
         class="shop-banner-image">

</section>

<!-- PAGE BOUTIQUE -->
<section class="shop">

    <h1>Boutique</h1>

    <!-- RECHERCHE + TRI -->
    <section class="shop-toolbar">

        <div class="shop-search">
            <input type="text" placeholder="Rechercher un produit...">
            <button>Rechercher</button>
        </div>

        <div class="shop-filter">
            <select>
                <option>Trier par</option>
                <option>Plus récents</option>
                <option>Prix croissant</option>
                <option>Prix décroissant</option>
                <option>Plus populaires</option>
            </select>
        </div>

    </section>

    <!-- SIDEBAR + PRODUITS -->
    <section class="shop-content">

        <!-- CATÉGORIES -->
        <aside class="shop-sidebar">

            <h3>Catégories</h3>

            <ul>
                <li><a href="#">Soins Visage</a></li>
                <li><a href="#">Corps</a></li>
                <li><a href="#">Soins Cheveux</a></li>
                <li><a href="#">Skin Care Coréen</a></li>
                <li><a href="#">Parapharmacie</a></li>
                <li><a href="#">Maquillage</a></li>
            </ul>

        </aside>

        <!-- PRODUITS -->
        <div class="shop-products">

            <div class="products-grid">

                <div class="product-card">

                    <img src="assets/images/produit-1.png" alt="">

                    <h3>Nom du produit</h3>

                    <div class="price">
                        <span class="new-price">15 000 FCFA</span>
                    </div>

                    <a href="#" class="product-btn">
                        Voir les détails
                    </a>

                </div>

                <div class="product-card">

                    <img src="assets/images/produit-2.png" alt="">

                    <h3>Nom du produit</h3>

                    <div class="price">
                        <span class="new-price">20 000 FCFA</span>
                    </div>

                    <a href="#" class="product-btn">
                        Voir les détails
                    </a>

                </div>

                <div class="product-card">

                    <img src="assets/images/produit-3.png" alt="">

                    <h3>Nom du produit</h3>

                    <div class="price">
                        <span class="new-price">12 000 FCFA</span>
                    </div>

                    <a href="#" class="product-btn">
                        Voir les détails
                    </a>

                </div>

            </div>
            <div class="products-grid">

    <div class="product-card">

        <span class="badge">Promo</span>

        <img src="assets/images/produit-1.png" alt="">

        <h3>Nom du produit</h3>

        <div class="price">
            <span class="old-price">25 000 FCFA</span>
            <span class="new-price">18 000 FCFA</span>
        </div>

        <a href="#" class="product-btn">
            Voir les détails
        </a>

    </div>

    <!-- Duplique 8 ou 12 fois pour tester -->

</div>

        </div>

    </section>

</section>


<?php include 'includes/footer.php'; ?>