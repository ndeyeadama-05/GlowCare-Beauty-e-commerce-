<?php

session_start();

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Ajouter un produit';


/* =========================================================
   RÉCUPÉRER LES CATÉGORIES
========================================================= */

$stmt = $pdo->query("
    SELECT *
    FROM categories
    ORDER BY nom ASC
");

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   VARIABLES
========================================================= */

$erreurs = [];

$nom = '';
$description = '';
$categorie_id = '';
$prix = '';
$ancien_prix = '';
$stock = 0;
$populaire = 0;
$nouveaute = 0;


/* =========================================================
   TRAITEMENT DU FORMULAIRE
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nom = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categorie_id = $_POST['categorie_id'] ?? '';
    $prix = $_POST['prix'] ?? '';
    $ancien_prix = $_POST['ancien_prix'] ?? '';
    $stock = $_POST['stock'] ?? 0;

    $populaire = isset($_POST['populaire']) ? 1 : 0;
    $nouveaute = isset($_POST['nouveaute']) ? 1 : 0;


    /* =====================================================
       VALIDATION
    ===================================================== */

    if ($nom === '') {
        $erreurs[] = "Veuillez saisir le nom du produit.";
    }

    if ($description === '') {
        $erreurs[] = "Veuillez saisir une description.";
    }

    if (
        $categorie_id === '' ||
        !is_numeric($categorie_id)
    ) {
        $erreurs[] = "Veuillez choisir une catégorie.";
    }

    if (
        $prix === '' ||
        !is_numeric($prix) ||
        $prix <= 0
    ) {
        $erreurs[] = "Veuillez saisir un prix valide.";
    }

    if (
        $ancien_prix !== '' &&
        (
            !is_numeric($ancien_prix) ||
            $ancien_prix <= 0
        )
    ) {
        $erreurs[] = "Veuillez saisir un ancien prix valide.";
    }

    if (
        $ancien_prix !== '' &&
        is_numeric($ancien_prix) &&
        is_numeric($prix) &&
        $ancien_prix <= $prix
    ) {
        $erreurs[] = "L'ancien prix doit être supérieur au prix actuel.";
    }

    if (
        !is_numeric($stock) ||
        $stock < 0
    ) {
        $erreurs[] = "Veuillez saisir un stock valide.";
    }


    /* =====================================================
       IMAGE
    ===================================================== */

    $nom_image = null;

    if (
        isset($_FILES['image']) &&
        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {

            $erreurs[] =
                "Une erreur est survenue lors de l'envoi de l'image.";

        } else {

            $extension = strtolower(
                pathinfo(
                    $_FILES['image']['name'],
                    PATHINFO_EXTENSION
                )
            );

            $extensions_autorisees = [
                'jpg',
                'jpeg',
                'png',
                'webp'
            ];

            if (
                !in_array(
                    $extension,
                    $extensions_autorisees,
                    true
                )
            ) {

                $erreurs[] =
                    "Format d'image non autorisé. Utilisez JPG, JPEG, PNG ou WEBP.";

            } else {

                $nom_image =
                    uniqid('produit_', true)
                    . '.'
                    . $extension;
            }
        }
    }


    /* =====================================================
       ENREGISTREMENT
    ===================================================== */

    if (empty($erreurs)) {

        try {

            $stmt = $pdo->prepare("
                INSERT INTO produits
                (
                    categorie_id,
                    nom,
                    description,
                    prix,
                    ancien_prix,
                    image,
                    stock,
                    populaire,
                    nouveaute
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $categorie_id,
                $nom,
                $description,
                $prix,
                $ancien_prix !== ''
                    ? $ancien_prix
                    : null,
                $nom_image,
                $stock,
                $populaire,
                $nouveaute
            ]);


            /* =================================================
               DÉPLACER L'IMAGE
            ================================================== */

            if ($nom_image !== null) {

                $dossier_images = __DIR__ . '/../assets/images/';

                if (!is_dir($dossier_images)) {

                    mkdir(
                        $dossier_images,
                        0777,
                        true
                    );
                }

                $image_deplacee = move_uploaded_file(
                    $_FILES['image']['tmp_name'],
                    $dossier_images . $nom_image
                );


                /*
                 * Si le déplacement échoue,
                 * on supprime le produit créé.
                 */

                if (!$image_deplacee) {

                    $stmtDelete = $pdo->prepare("
                        DELETE FROM produits
                        WHERE id = ?
                    ");

                    $stmtDelete->execute([
                        $pdo->lastInsertId()
                    ]);

                    $erreurs[] =
                        "Le produit n'a pas pu être enregistré car l'image n'a pas pu être déplacée.";
                }
            }


            if (empty($erreurs)) {

                header("Location: produits.php");
                exit;
            }

        } catch (PDOException $e) {

            $erreurs[] =
                "Impossible d'enregistrer le produit.";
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
        Ajouter un produit — GlowCare Beauty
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

                    <h2>
                        Ajouter un nouveau produit ✨
                    </h2>

                    <p>
                        Créez une nouvelle fiche produit pour enrichir
                        la collection GlowCare Beauty et la présenter
                        directement dans votre boutique.
                    </p>

                </div>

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
                 FORMULAIRE
            ================================================== -->

            <section class="admin-section">


                <div class="admin-section-header">

                    <div>

                        <h2>
                            Informations du produit
                        </h2>

                    </div>

                    <a
                        href="produits.php"
                        class="admin-btn admin-btn-secondary"
                    >

                        <i class="fa-solid fa-arrow-left"></i>

                        Retour aux produits

                    </a>

                </div>


                <div class="admin-section-body">


                    <form
                        action="ajouter-produit.php"
                        method="POST"
                        enctype="multipart/form-data"
                        class="admin-form"
                    >


                        <!-- =================================================
                             INFORMATIONS PRINCIPALES
                        ================================================== -->

                        <div class="admin-form-grid">


                            <!-- NOM -->

                            <div class="admin-form-group full">

                                <label for="nom">

                                    Nom du produit
                                    <span style="color:#e85d83;">
                                        *
                                    </span>

                                </label>

                                <input
                                    type="text"
                                    id="nom"
                                    name="nom"
                                    value="<?= htmlspecialchars($nom) ?>"
                                    placeholder="Ex : Sérum Vitamine C"
                                    required
                                >

                            </div>


                            <!-- DESCRIPTION -->

                            <div class="admin-form-group full">

                                <label for="description">

                                    Description
                                    <span style="color:#e85d83;">
                                        *
                                    </span>

                                </label>

                                <textarea
                                    id="description"
                                    name="description"
                                    placeholder="Décrivez les bienfaits, l'utilisation et les caractéristiques du produit..."
                                    required
                                ><?= htmlspecialchars($description) ?></textarea>

                            </div>


                            <!-- CATÉGORIE -->

                            <div class="admin-form-group">

                                <label for="categorie_id">

                                    Catégorie
                                    <span style="color:#e85d83;">
                                        *
                                    </span>

                                </label>

                                <select
                                    id="categorie_id"
                                    name="categorie_id"
                                    required
                                >

                                    <option value="">
                                        Choisir une catégorie
                                    </option>

                                    <?php foreach ($categories as $categorie): ?>

                                        <option
                                            value="<?= (int) $categorie['id'] ?>"
                                            <?= (string) $categorie_id ===
                                                (string) $categorie['id']
                                                ? 'selected'
                                                : '' ?>
                                        >

                                            <?= htmlspecialchars(
                                                $categorie['nom']
                                            ) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>


                            <!-- STOCK -->

                            <div class="admin-form-group">

                                <label for="stock">

                                    Stock disponible
                                    <span style="color:#e85d83;">
                                        *
                                    </span>

                                </label>

                                <input
                                    type="number"
                                    id="stock"
                                    name="stock"
                                    value="<?= htmlspecialchars($stock) ?>"
                                    min="0"
                                    step="1"
                                    placeholder="0"
                                    required
                                >

                            </div>


                            <!-- PRIX -->

                            <div class="admin-form-group">

                                <label for="prix">

                                    Prix actuel
                                    <span style="color:#e85d83;">
                                        *
                                    </span>

                                </label>

                                <div style="position:relative;">

                                    <input
                                        type="number"
                                        id="prix"
                                        name="prix"
                                        value="<?= htmlspecialchars($prix) ?>"
                                        min="0"
                                        step="1"
                                        placeholder="5000"
                                        required
                                        style="padding-right:65px;"
                                    >

                                    <span
                                        style="
                                            position:absolute;
                                            right:14px;
                                            top:50%;
                                            transform:translateY(-50%);
                                            color:#a69aa0;
                                            font-size:10px;
                                            font-weight:700;
                                        "
                                    >
                                        FCFA
                                    </span>

                                </div>

                            </div>


                            <!-- ANCIEN PRIX -->

                            <div class="admin-form-group">

                                <label for="ancien_prix">
                                    Ancien prix
                                </label>

                                <div style="position:relative;">

                                    <input
                                        type="number"
                                        id="ancien_prix"
                                        name="ancien_prix"
                                        value="<?= htmlspecialchars($ancien_prix) ?>"
                                        min="0"
                                        step="1"
                                        placeholder="7000"
                                        style="padding-right:65px;"
                                    >

                                    <span
                                        style="
                                            position:absolute;
                                            right:14px;
                                            top:50%;
                                            transform:translateY(-50%);
                                            color:#a69aa0;
                                            font-size:10px;
                                            font-weight:700;
                                        "
                                    >
                                        FCFA
                                    </span>

                                </div>

                            </div>


                            <!-- IMAGE -->

                            <div class="admin-form-group full">

                                <label for="image">

                                    Image du produit

                                </label>

                                <input
                                    type="file"
                                    id="image"
                                    name="image"
                                    accept=".jpg,.jpeg,.png,.webp"
                                >

                                <small
                                    style="
                                        color:#81747a;
                                        font-size:10px;
                                    "
                                >

                                    <i class="fa-solid fa-circle-info"></i>

                                    Formats acceptés :
                                    JPG, JPEG, PNG, WEBP.

                                </small>

                            </div>


                        </div>


                        <!-- =================================================
                             OPTIONS DE VISIBILITÉ
                        ================================================== -->

                        <div
                            style="
                                margin-top:25px;
                                padding-top:22px;
                                border-top:1px solid #f0e4e8;
                            "
                        >

                            <label
                                style="
                                    display:block;
                                    margin-bottom:12px;
                                    color:#4a2638;
                                    font-size:12px;
                                    font-weight:800;
                                "
                            >
                                Mise en avant
                            </label>


                            <div class="admin-checks">


                                <!-- POPULAIRE -->

                                <label class="admin-check">

                                    <input
                                        type="checkbox"
                                        name="populaire"
                                        value="1"
                                        <?= $populaire ? 'checked' : '' ?>
                                    >

                                    <i class="fa-solid fa-heart"></i>

                                    Produit populaire

                                </label>


                                <!-- NOUVEAUTÉ -->

                                <label class="admin-check">

                                    <input
                                        type="checkbox"
                                        name="nouveaute"
                                        value="1"
                                        <?= $nouveaute ? 'checked' : '' ?>
                                    >

                                    <i class="fa-solid fa-sparkles"></i>

                                    Nouveau produit

                                </label>

                            </div>

                        </div>


                        <!-- =================================================
                             ACTIONS
                        ================================================== -->

                        <div class="admin-form-actions">

                            <a
                                href="produits.php"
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

                                Ajouter le produit

                            </button>

                        </div>


                    </form>

                </div>

            </section>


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


</body>

</html>