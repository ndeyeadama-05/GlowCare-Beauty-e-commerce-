<?php

session_start();

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Ajouter une catégorie';

$erreurs = [];

$nom = '';


/* =========================================================
   TRAITEMENT DU FORMULAIRE
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nom = trim($_POST['nom'] ?? '');


    /* =====================================================
       VALIDATION
    ===================================================== */

    if ($nom === '') {

        $erreurs[] =
            "Veuillez saisir le nom de la catégorie.";

    } elseif (mb_strlen($nom) < 2) {

        $erreurs[] =
            "Le nom de la catégorie doit contenir au moins 2 caractères.";

    } else {

        /* Vérifier si la catégorie existe déjà */

        $stmt = $pdo->prepare("
            SELECT id
            FROM categories
            WHERE LOWER(nom) = LOWER(?)
            LIMIT 1
        ");

        $stmt->execute([$nom]);


        if ($stmt->fetch()) {

            $erreurs[] =
                "Cette catégorie existe déjà.";

        } else {

            /* Créer la catégorie */

            try {

                $stmt = $pdo->prepare("
                    INSERT INTO categories (nom)
                    VALUES (?)
                ");

                $stmt->execute([$nom]);


                header("Location: categories.php");
                exit;


            } catch (PDOException $e) {

                $erreurs[] =
                    "Impossible de créer la catégorie.";
            }
        }
    }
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

    <title>
        Ajouter une catégorie — GlowCare Beauty
    </title>


    <!-- FONT AWESOME -->

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
    >


    <!-- ADMIN CSS -->

    <link
        rel="stylesheet"
        href="admin.css"
    >

</head>


<body>


<div class="admin-container">


    <!-- =====================================================
         SIDEBAR
    ====================================================== -->

    <?php require __DIR__ . '/includes/sidebar.php'; ?>


    <!-- =====================================================
         CONTENU
    ====================================================== -->

    <main class="admin-main">


        <!-- =================================================
             TOPBAR
        ================================================== -->

        <?php require __DIR__ . '/includes/topbar.php'; ?>


        <div class="admin-content">


            <!-- =================================================
                 INTRODUCTION
            ================================================== -->

            <section class="dashboard-welcome">

                <div class="dashboard-welcome-content">

                    <span
                        style="
                            display:inline-flex;
                            align-items:center;
                            gap:7px;
                            margin-bottom:8px;
                            padding:6px 10px;
                            border-radius:999px;
                            background:#fff0f4;
                            color:#d9466d;
                            font-size:10px;
                            font-weight:800;
                            text-transform:uppercase;
                            letter-spacing:.5px;
                        "
                    >

                        <i class="fa-solid fa-layer-group"></i>

                        Organisation

                    </span>


                    <h2>
                        Créer une nouvelle catégorie 🌸
                    </h2>

                    <p>
                        Ajoutez une nouvelle famille de produits
                        pour organiser votre boutique GlowCare Beauty.
                    </p>

                </div>


                <a
                    href="categories.php"
                    class="admin-btn admin-btn-secondary"
                >

                    <i class="fa-solid fa-arrow-left"></i>

                    Retour aux catégories

                </a>

            </section>


            <!-- =================================================
                 ERREURS
            ================================================== -->

            <?php if (!empty($erreurs)): ?>

                <div class="admin-alert error">

                    <i class="fa-solid fa-circle-exclamation"></i>

                    <div>

                        <?php foreach ($erreurs as $erreur): ?>

                            <div>
                                <?= htmlspecialchars($erreur) ?>
                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

            <?php endif; ?>


            <!-- =================================================
                 FORMULAIRE + APERÇU
            ================================================== -->

            <div
                style="
                    display:grid;
                    grid-template-columns:minmax(0,1fr) 300px;
                    gap:24px;
                    align-items:start;
                "
            >


                <!-- =================================================
                     FORMULAIRE
                ================================================== -->

                <section class="admin-section">


                    <div class="admin-section-header">

                        <div>

                            <h2>
                                Informations de la catégorie
                            </h2>

                            <p>
                                Saisissez le nom de la nouvelle catégorie.
                            </p>

                        </div>

                    </div>


                    <div class="admin-section-body">


                        <form
                            action="ajouter-categorie.php"
                            method="POST"
                            class="admin-form"
                        >


                            <div class="admin-form-grid">


                                <div
                                    class="admin-form-group full"
                                >

                                    <label for="nom">

                                        Nom de la catégorie

                                        <span
                                            style="color:#e85d83;"
                                        >
                                            *
                                        </span>

                                    </label>


                                    <div
                                        style="
                                            position:relative;
                                        "
                                    >

                                        <i
                                            class="fa-solid fa-tag"
                                            style="
                                                position:absolute;
                                                left:15px;
                                                top:50%;
                                                transform:translateY(-50%);
                                                color:#dba0b1;
                                                pointer-events:none;
                                            "
                                        ></i>


                                        <input
                                            type="text"
                                            id="nom"
                                            name="nom"
                                            value="<?= htmlspecialchars($nom) ?>"
                                            placeholder="Ex : Soins Visage"
                                            maxlength="100"
                                            required
                                            autocomplete="off"
                                            style="
                                                padding-left:44px;
                                            "
                                        >

                                    </div>


                                    <small
                                        style="
                                            display:block;
                                            margin-top:8px;
                                            color:#81747a;
                                            font-size:10px;
                                        "
                                    >

                                        <i
                                            class="fa-solid fa-circle-info"
                                        ></i>

                                        Choisissez un nom simple et
                                        facile à identifier.

                                    </small>

                                </div>


                            </div>


                            <!-- =================================================
                                 ACTIONS
                            ================================================== -->

                            <div class="admin-form-actions">


                                <a
                                    href="categories.php"
                                    class="admin-btn admin-btn-secondary"
                                >

                                    <i class="fa-solid fa-xmark"></i>

                                    Annuler

                                </a>


                                <button
                                    type="submit"
                                    class="admin-btn admin-btn-primary"
                                >

                                    <i class="fa-solid fa-plus"></i>

                                    Ajouter la catégorie

                                </button>


                            </div>


                        </form>

                    </div>

                </section>


                <!-- =================================================
                     APERÇU
                ================================================== -->

                <aside
                    class="admin-section"
                    style="
                        overflow:hidden;
                    "
                >

                    <div class="admin-section-header">

                        <div>

                            <h2>
                                Aperçu
                            </h2>

                            <p>
                                Votre catégorie
                            </p>

                        </div>

                    </div>


                    <div
                        class="admin-section-body"
                        style="
                            padding:20px;
                        "
                    >

                        <div
                            style="
                                padding:28px 20px;
                                text-align:center;
                                border-radius:18px;
                                background:
                                    linear-gradient(
                                        145deg,
                                        #fff0f4,
                                        #fff8fa
                                    );
                                border:1px solid #f4dfe5;
                            "
                        >


                            <div
                                style="
                                    width:72px;
                                    height:72px;
                                    margin:0 auto 16px;
                                    display:flex;
                                    align-items:center;
                                    justify-content:center;
                                    border-radius:22px;
                                    background:#fff;
                                    color:#e85d83;
                                    font-size:28px;
                                    box-shadow:
                                        0 12px 30px
                                        rgba(232,93,131,.12);
                                "
                            >

                                <i class="fa-solid fa-layer-group"></i>

                            </div>


                            <strong
                                id="previewCategoryName"
                                style="
                                    display:block;
                                    margin-bottom:8px;
                                    color:#4a2638;
                                    font-size:17px;
                                    font-weight:800;
                                "
                            >
                                Nouvelle catégorie
                            </strong>


                            <span
                                style="
                                    display:inline-flex;
                                    align-items:center;
                                    gap:5px;
                                    padding:6px 10px;
                                    border-radius:999px;
                                    background:#fff;
                                    color:#81747a;
                                    font-size:10px;
                                    font-weight:700;
                                "
                            >

                                <i class="fa-solid fa-box"></i>

                                0 produit

                            </span>

                        </div>


                        <div
                            style="
                                margin-top:18px;
                                padding:15px;
                                border-radius:14px;
                                background:#fff7f9;
                                color:#81747a;
                                font-size:10px;
                                line-height:1.6;
                            "
                        >

                            <i
                                class="fa-solid fa-lightbulb"
                                style="
                                    color:#e85d83;
                                    margin-right:5px;
                                "
                            ></i>

                            Une bonne organisation des catégories
                            facilite la navigation de vos clients
                            dans la boutique.

                        </div>

                    </div>

                </aside>


            </div>


        </div>

    </main>

</div>


<!-- =========================================================
     OVERLAY MOBILE
========================================================= -->

<div class="admin-overlay"></div>


<!-- =========================================================
     JAVASCRIPT
========================================================= -->

<script src="admin.js"></script>


<!-- =========================================================
     APERÇU DU NOM
========================================================= -->

<script>

document.addEventListener("DOMContentLoaded", function () {

    const input =
        document.getElementById("nom");

    const preview =
        document.getElementById("previewCategoryName");


    if (!input || !preview) {
        return;
    }


    input.addEventListener("input", function () {

        const value =
            input.value.trim();

        preview.textContent =
            value !== ''
                ? value
                : 'Nouvelle catégorie';

    });

});

</script>


</body>

</html>