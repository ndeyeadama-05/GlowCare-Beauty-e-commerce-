/* =========================================================
   GLOWCARE BEAUTY — ADMIN JAVASCRIPT
========================================================= */

document.addEventListener("DOMContentLoaded", function () {

    const sidebar = document.getElementById("adminSidebar");
    const menuToggle = document.getElementById("adminMenuToggle");
    const menuClose = document.getElementById("adminSidebarClose");
    const overlay = document.querySelector(".admin-overlay");


    /* =====================================================
       OUVRIR LE MENU
    ===================================================== */

    function openMenu() {

        if (!sidebar) {
            return;
        }

        sidebar.classList.add("mobile-open");

        if (overlay) {
            overlay.classList.add("show");
        }

        document.body.classList.add("admin-menu-open");

        if (menuToggle) {
            menuToggle.setAttribute(
                "aria-label",
                "Fermer le menu"
            );
        }

        if (menuToggle) {
            const icon = menuToggle.querySelector("i");

            if (icon) {
                icon.classList.remove("fa-bars");
                icon.classList.add("fa-xmark");
            }
        }
    }


    /* =====================================================
       FERMER LE MENU
    ===================================================== */

    function closeMenu() {

        if (!sidebar) {
            return;
        }

        sidebar.classList.remove("mobile-open");

        if (overlay) {
            overlay.classList.remove("show");
        }

        document.body.classList.remove("admin-menu-open");

        if (menuToggle) {
            menuToggle.setAttribute(
                "aria-label",
                "Ouvrir le menu"
            );
        }

        if (menuToggle) {
            const icon = menuToggle.querySelector("i");

            if (icon) {
                icon.classList.remove("fa-xmark");
                icon.classList.add("fa-bars");
            }
        }
    }


    /* =====================================================
       BOUTON HAMBURGER
    ===================================================== */

    if (menuToggle) {

        menuToggle.addEventListener(
            "click",
            function () {

                if (
                    sidebar &&
                    sidebar.classList.contains("mobile-open")
                ) {

                    closeMenu();

                } else {

                    openMenu();

                }

            }
        );

    }


    /* =====================================================
       BOUTON X SIDEBAR
    ===================================================== */

    if (menuClose) {

        menuClose.addEventListener(
            "click",
            function () {
                closeMenu();
            }
        );

    }


    /* =====================================================
       OVERLAY
    ===================================================== */

    if (overlay) {

        overlay.addEventListener(
            "click",
            function () {
                closeMenu();
            }
        );

    }


    /* =====================================================
       FERMER APRÈS CLIC SUR UN LIEN
    ===================================================== */

    if (sidebar) {

        const links = sidebar.querySelectorAll("a");

        links.forEach(function (link) {

            link.addEventListener(
                "click",
                function () {

                    if (window.innerWidth <= 900) {
                        closeMenu();
                    }

                }
            );

        });

    }


    /* =====================================================
       TOUCHE ESCAPE
    ===================================================== */

    document.addEventListener(
        "keydown",
        function (event) {

            if (event.key === "Escape") {
                closeMenu();
            }

        }
    );


    /* =====================================================
       REDIMENSIONNEMENT
    ===================================================== */

    window.addEventListener(
        "resize",
        function () {

            if (window.innerWidth > 900) {
                closeMenu();
            }

        }
    );


    /* =====================================================
       ANIMATION DES CARTES
    ===================================================== */

    const cards = document.querySelectorAll(
        ".dashboard-stat-card, .admin-section, .admin-product-card, .admin-category-card"
    );

    cards.forEach(function (card, index) {

        card.style.animationDelay =
            (index * 0.04) + "s";

    });


    /* =====================================================
       CONFIRMATION SUPPRESSION
    ===================================================== */

    const deleteLinks = document.querySelectorAll(
        ".admin-delete, .delete-link, [data-confirm-delete]"
    );

    deleteLinks.forEach(function (link) {

        link.addEventListener(
            "click",
            function (event) {

                const confirmed = confirm(
                    "Voulez-vous vraiment supprimer cet élément ?"
                );

                if (!confirmed) {
                    event.preventDefault();
                }

            }
        );

    });

});