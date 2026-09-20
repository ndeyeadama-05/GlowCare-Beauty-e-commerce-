<?php

session_start();

require '../config/database.php';
require 'auth.php';

$id = $_GET['id'] ?? 0;

if (!is_numeric($id) || $id <= 0) {
    header("Location: categories.php");
    exit;
}

$id = (int) $id;


/* =========================================================
   RÉCUPÉRER LA CATÉGORIE
========================================================= */

$stmt = $pdo->prepare("
    SELECT *
    FROM categories
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$id]);

$categorie = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$categorie) {
    header("Location: categories.php");
    exit;
}


/* =========================================================
   NOMBRE DE PRODUITS DE LA CATÉGORIE
========================================================= */

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM produits
    WHERE categorie_id = ?
");

$stmt->execute([$id]);

$nombreProduits = (int) $stmt->fetchColumn();


/* =========================================================
   VARIABLES
========================================================= */

$erreurs = [];

$nom = $_POST['nom'] ?? $categorie['nom'];
$nom = trim($nom);


/* =========================================================
   MODIFICATION
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($nom === '') {

        $erreurs[] = "Veuillez saisir le nom de la catégorie.";

    } elseif (mb_strlen($nom) < 2) {

        $erreurs[] = "Le nom de la catégorie doit contenir au moins 2 caractères.";

    } else {

        /* Vérifier si une autre catégorie porte déjà ce nom */

        $stmt = $pdo->prepare("
            SELECT id
            FROM categories
            WHERE LOWER(nom) = LOWER(?)
            AND id != ?
            LIMIT 1
        ");

        $stmt->execute([
            $nom,
            $id
        ]);

        if ($stmt->fetch()) {

            $erreurs[] = "Cette catégorie existe déjà.";

        } else {

            /* Modifier la catégorie */

            $stmt = $pdo->prepare("
                UPDATE categories
                SET nom = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $nom,
                $id
            ]);

            header("Location: categories.php");
            exit;
        }
    }
}


/* =========================================================
   PAGE
========================================================= */

$pageTitle = "Modifier une catégorie";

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
        <?= htmlspecialchars($pageTitle); ?> — GlowCare Beauty
    </title>

    <link
        rel="stylesheet"
        href="admin.css"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
    >

</head>


<body>

<div class="admin-container">


    <?php require __DIR__ . '/includes/sidebar.php'; ?>


    <main class="admin-main">


        <?php require __DIR__ . '/includes/topbar.php'; ?>


        <section class="admin-content">


            <!-- =====================================================
                 INTRODUCTION
            ====================================================== -->

            <div class="dashboard-welcome">

                <div class="dashboard-welcome-content">

                    <span class="dashboard-welcome-badge">
                        <i class="fa-solid fa-pen-to-square"></i>
                        Modification
                    </span>

                    <h1>
                        Modifier la catégorie
                    </h1>

                    <p>
                        Mettez à jour les informations de cette catégorie
                        pour garder votre boutique bien organisée.
                    </p>

                </div>


                <div class="dashboard-welcome-icon">

                    <i class="fa-solid fa-folder-open"></i>

                </div>

            </div>


            <!-- =====================================================
                 ERREURS
            ====================================================== -->

            <?php if (!empty($erreurs)): ?>

                <div class="admin-alert admin-alert-danger">

                    <div class="admin-alert-icon">

                        <i class="fa-solid fa-circle-exclamation"></i>

                    </div>

                    <div>

                        <strong>
                            Impossible d'enregistrer
                        </strong>

                        <?php foreach ($erreurs as $erreur): ?>

                            <p>
                                <?= htmlspecialchars($erreur); ?>
                            </p>

                        <?php endforeach; ?>

                    </div>

                </div>

            <?php endif; ?>


            <!-- =====================================================
                 CONTENU
            ====================================================== -->

            <div class="admin-form-grid">


                <!-- =================================================
                     FORMULAIRE
                ================================================== -->

                <section class="admin-section">

                    <div class="admin-section-header">

                        <div>

                            <span class="admin-section-kicker">
                                Informations
                            </span>

                            <h2>
                                Informations de la catégorie
                            </h2>

                            <p>
                                Modifiez le nom de votre catégorie.
                            </p>

                        </div>

                        <div class="admin-section-icon">

                            <i class="fa-solid fa-folder-pen"></i>

                        </div>

                    </div>


                    <form
                        action="modifier-categorie.php?id=<?= $id; ?>"
                        method="POST"
                        class="admin-form"
                    >


                        <div class="admin-form-group">

                            <label for="nom">

                                <i class="fa-solid fa-tag"></i>

                                Nom de la catégorie

                            </label>

                            <input
                                type="text"
                                id="nom"
                                name="nom"
                                value="<?= htmlspecialchars($nom); ?>"
                                placeholder="Ex. Soins Visage"
                                maxlength="100"
                                autocomplete="off"
                                required
                            >

                            <small>
                                Le nom doit être clair et facilement identifiable
                                par vos clients.
                            </small>

                        </div>


                        <div class="admin-form-actions">

                            <a
                                href="categories.php"
                                class="admin-btn admin-btn-light"
                            >

                                <i class="fa-solid fa-arrow-left"></i>

                                Annuler

                            </a>


                            <button
                                type="submit"
                                class="admin-btn admin-btn-primary"
                            >

                                <i class="fa-solid fa-check"></i>

                                Enregistrer

                            </button>

                        </div>

                    </form>

                </section>


                <!-- =================================================
                     APERÇU
                ================================================== -->

                <aside class="admin-section admin-preview-card">

                    <div class="admin-section-header">

                        <div>

                            <span class="admin-section-kicker">
                                Aperçu
                            </span>

                            <h2>
                                Votre catégorie
                            </h2>

                            <p>
                                Voici comment elle est actuellement définie.
                            </p>

                        </div>

                    </div>


                    <div class="admin-category-preview">


                        <div class="admin-category-preview-icon">

                            <i class="fa-solid fa-folder-open"></i>

                        </div>


                        <div class="admin-category-preview-content">

                            <span>
                                Catégorie
                            </span>

                            <h3 id="categoryPreview">
                                <?= htmlspecialchars($nom); ?>
                            </h3>

                            <div class="admin-category-preview-meta">

                                <i class="fa-solid fa-box"></i>

                                <?= $nombreProduits; ?>

                                produit<?= $nombreProduits > 1 ? 's' : ''; ?>

                            </div>

                        </div>

                    </div>


                    <div class="admin-info-box">

                        <div class="admin-info-icon">

                            <i class="fa-solid fa-lightbulb"></i>

                        </div>

                        <div>

                            <strong>
                                Petit conseil
                            </strong>

                            <p>
                                Utilisez des noms simples et précis afin
                                que vos clients trouvent rapidement
                                les produits qu'ils recherchent.
                            </p>

                        </div>

                    </div>


                </aside>


            </div>


            <!-- =====================================================
                 INFORMATIONS COMPLÉMENTAIRES
            ====================================================== -->

            <section class="admin-section admin-category-details">

                <div class="admin-section-header">

                    <div>

                        <span class="admin-section-kicker">
                            Informations
                        </span>

                        <h2>
                            Détails de la catégorie
                        </h2>

                    </div>

                </div>


                <div class="admin-info-grid">


                    <div class="admin-info-item">

                        <div class="admin-info-item-icon">

                            <i class="fa-solid fa-hashtag"></i>

                        </div>

                        <div>

                            <span>
                                Identifiant
                            </span>

                            <strong>
                                #<?= $id; ?>
                            </strong>

                        </div>

                    </div>


                    <div class="admin-info-item">

                        <div class="admin-info-item-icon">

                            <i class="fa-solid fa-boxes-stacked"></i>

                        </div>

                        <div>

                            <span>
                                Produits associés
                            </span>

                            <strong>
                                <?= $nombreProduits; ?>
                            </strong>

                        </div>

                    </div>


                    <div class="admin-info-item">

                        <div class="admin-info-item-icon">

                            <i class="fa-solid fa-calendar"></i>

                        </div>

                        <div>

                            <span>
                                Créée le
                            </span>

                            <strong>

                                <?php

                                if (!empty($categorie['created_at'])) {

                                    echo date(
                                        'd/m/Y',
                                        strtotime($categorie['created_at'])
                                    );

                                } else {

                                    echo '—';

                                }

                                ?>

                            </strong>

                        </div>

                    </div>


                </div>

            </section>


        </section>


    </main>

</div>


<!-- =============================================================
     OVERLAY MOBILE
============================================================= -->

<div class="admin-overlay"></div>


<!-- =============================================================
     JAVASCRIPT
============================================================= -->

<script src="admin.js"></script>


<script>

document.addEventListener("DOMContentLoaded", function () {

    const input = document.getElementById("nom");
    const preview = document.getElementById("categoryPreview");

    if (!input || !preview) {
        return;
    }

    input.addEventListener("input", function () {

        const value = input.value.trim();

        preview.textContent =
            value !== ""
                ? value
                : "Nom de la catégorie";

    });

});

</script>

</body>

</html>