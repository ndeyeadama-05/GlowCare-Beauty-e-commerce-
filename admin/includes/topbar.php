<header class="admin-topbar">


    <!-- =====================================================
         BOUTON MENU MOBILE
    ====================================================== -->

    <button type="button" class="admin-menu-toggle" id="adminMenuToggle" aria-label="Ouvrir le menu">

        <i class="fa-solid fa-bars"></i>

    </button>


    <!-- =====================================================
         TITRE
    ====================================================== -->

    <div class="admin-topbar-title">

        <span class="admin-topbar-small">
            Administration
        </span>

        <h1>
            <?= htmlspecialchars(
                $pageTitle ?? 'Dashboard'
            ) ?>
        </h1>

    </div>


    <!-- =====================================================
         ACTIONS
    ====================================================== -->

    <div class="admin-topbar-actions">


        <!-- BOUTIQUE -->

        <a href="../index.php" target="_blank" class="admin-topbar-store" title="Voir la boutique">

            <i class="fa-solid fa-store"></i>

            <span>
                Ma boutique
            </span>

        </a>


        <div class="admin-topbar-divider"></div>


        <!-- UTILISATEUR -->

        <div class="admin-topbar-user">

            <div class="admin-topbar-avatar">

                <i class="fa-solid fa-user"></i>

            </div>


            <div class="admin-topbar-user-info">

                <strong>
                    <?= htmlspecialchars(
                        $_SESSION['admin_nom'] ?? 'Admin'
                    ) ?>
                </strong>

                <span>
                    Administrateur
                </span>

            </div>

        </div>

    </div>

</header>