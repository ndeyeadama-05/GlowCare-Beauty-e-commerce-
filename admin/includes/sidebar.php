<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentPage = basename($_SERVER['PHP_SELF']);

?>

<aside class="admin-sidebar" id="adminSidebar">

    <!-- =====================================================
         BRAND
    ====================================================== -->

    <div class="admin-brand">

        <div class="admin-brand-icon">
            <i class="fa-solid fa-spa"></i>
        </div>

        <div class="admin-brand-text">
            <strong>GlowCare Beauty</strong>
            <span>Administration</span>
        </div>

        <button
            type="button"
            class="admin-sidebar-close"
            id="adminSidebarClose"
            aria-label="Fermer le menu"
        >
            <i class="fa-solid fa-xmark"></i>
        </button>

    </div>


    <!-- =====================================================
         PROFIL ADMIN
    ====================================================== -->

    <div class="admin-profile">

        <div class="admin-avatar">
            <i class="fa-solid fa-user"></i>
        </div>

        <div class="admin-profile-info">

            <strong>
                <?= htmlspecialchars(
                    $_SESSION['admin_nom'] ?? 'Administrateur'
                ) ?>
            </strong>

            <span>
                <span class="admin-online"></span>
                En ligne
            </span>

        </div>

    </div>


    <!-- =====================================================
         NAVIGATION
    ====================================================== -->

    <nav class="admin-nav">

        <div class="admin-nav-title">
            Principal
        </div>


        <!-- DASHBOARD -->

        <a
            href="index.php"
            class="<?= $currentPage === 'index.php' ? 'active' : '' ?>"
        >

            <span class="admin-nav-icon">
                <i class="fa-solid fa-grid-2"></i>
            </span>

            <span>
                Dashboard
            </span>

        </a>


        <!-- COMMANDES -->

        <a
            href="commandes.php"
            class="<?= in_array(
                $currentPage,
                ['commandes.php', 'commande.php']
            ) ? 'active' : '' ?>"
        >

            <span class="admin-nav-icon">
                <i class="fa-solid fa-bag-shopping"></i>
            </span>

            <span>
                Commandes
            </span>

        </a>


        <!-- PRODUITS -->

        <a
            href="produits.php"
            class="<?= in_array(
                $currentPage,
                [
                    'produits.php',
                    'ajouter-produit.php',
                    'modifier-produit.php'
                ]
            ) ? 'active' : '' ?>"
        >

            <span class="admin-nav-icon">
                <i class="fa-solid fa-box-open"></i>
            </span>

            <span>
                Produits
            </span>

        </a>


        <!-- CATEGORIES -->

        <a
            href="categories.php"
            class="<?= in_array(
                $currentPage,
                [
                    'categories.php',
                    'ajouter-categorie.php',
                    'modifier-categorie.php'
                ]
            ) ? 'active' : '' ?>"
        >

            <span class="admin-nav-icon">
                <i class="fa-solid fa-layer-group"></i>
            </span>

            <span>
                Catégories
            </span>

        </a>


        <div class="admin-nav-title">
            Gestion
        </div>


        <!-- CLIENTS -->

        <a
            href="clients.php"
            class="<?= in_array(
                $currentPage,
                ['clients.php', 'client.php']
            ) ? 'active' : '' ?>"
        >

            <span class="admin-nav-icon">
                <i class="fa-solid fa-users"></i>
            </span>

            <span>
                Clients
            </span>

        </a>


        <!-- PAIEMENTS -->

        <a
            href="paiements.php"
            class="<?= $currentPage === 'paiements.php' ? 'active' : '' ?>"
        >

            <span class="admin-nav-icon">
                <i class="fa-solid fa-wallet"></i>
            </span>

            <span>
                Paiements
            </span>

        </a>


        <div class="admin-nav-title">
            Boutique
        </div>


        <!-- BOUTIQUE -->

        <a
            href="../index.php"
            target="_blank"
        >

            <span class="admin-nav-icon">
                <i class="fa-solid fa-store"></i>
            </span>

            <span>
                Voir la boutique
            </span>

            <span class="admin-external-icon">
                <i class="fa-solid fa-arrow-up-right-from-square"></i>
            </span>

        </a>

    </nav>


    <!-- =====================================================
         DECONNEXION
    ====================================================== -->

    <div class="admin-sidebar-bottom">

        <a
            href="logout.php"
            class="admin-logout"
        >

            <i class="fa-solid fa-right-from-bracket"></i>

            <span>
                Déconnexion
            </span>

        </a>

    </div>

</aside>