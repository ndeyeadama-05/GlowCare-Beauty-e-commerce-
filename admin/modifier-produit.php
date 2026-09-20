<?php

session_start();

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Modifier un produit';


/* =========================================================
   ID DU PRODUIT
========================================================= */

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: produits.php");
    exit;
}


/* =========================================================
   RÉCUPÉRER LE PRODUIT
========================================================= */

$stmt = $pdo->prepare("
    SELECT *
    FROM produits
    WHERE id = ?
");

$stmt->execute([$id]);

$produit = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$produit) {
    header("Location: produits.php");
    exit;
}


/* =========================================================
   RÉCUPÉRER LES CATÉGORIES
========================================================= */

$stmtCategories = $pdo->query("
    SELECT *
    FROM categories
    ORDER BY nom ASC
");

$categories = $stmtCategories->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   VARIABLES DU FORMULAIRE
========================================================= */

$erreurs = [];

$nom = $produit['nom'] ?? '';
$description = $produit['description'] ?? '';
$categorie_id = $produit['categorie_id'] ?? '';
$prix = $produit['prix'] ?? '';
$ancien_prix = $produit['ancien_prix'] ?? '';
$stock = $produit['stock'] ?? 0;
$populaire = $produit['populaire'] ?? 0;
$nouveaute = $produit['nouveaute'] ?? 0;
$image = $produit['image'] ?? null;


/* =========================================================
   TRAITEMENT DU FORMULAIRE
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nom = trim($_POST['nom'] ?? '');

    $description = trim(
        $_POST['description'] ?? ''
    );

    $categorie_id = $_POST['categorie_id'] ?? '';

    $prix = $_POST['prix'] ?? '';

    $ancien_prix = $_POST['ancien_prix'] ?? '';

    $stock = $_POST['stock'] ?? 0;

    $populaire = isset($_POST['populaire'])
        ? 1
        : 0;

    $nouveaute = isset($_POST['nouveaute'])
        ? 1
        : 0;


    /* =====================================================
       VALIDATION
    ===================================================== */

    if ($nom === '') {

        $erreurs[] =
            "Veuillez saisir le nom du produit.";
    }


    if ($description === '') {

        $erreurs[] =
            "Veuillez saisir une description.";
    }


    if (
        $categorie_id === '' ||
        !is_numeric($categorie_id) ||
        (int) $categorie_id <= 0
    ) {

        $erreurs[] =
            "Veuillez sélectionner une catégorie.";
    }


    if (
        $prix === '' ||
        !is_numeric($prix) ||
        (float) $prix <= 0
    ) {

        $erreurs[] =
            "Veuillez saisir un prix valide.";
    }


    if (
        $ancien_prix !== '' &&
        (
            !is_numeric($ancien_prix) ||
            (float) $ancien_prix <= 0
        )
    ) {

        $erreurs[] =
            "Veuillez saisir un ancien prix valide.";
    }


    if (
        $ancien_prix !== '' &&
        is_numeric($ancien_prix) &&
        is_numeric($prix) &&
        (float) $ancien_prix <= (float) $prix
    ) {

        $erreurs[] =
            "L'ancien prix doit être supérieur au prix actuel.";
    }


    if (
        !is_numeric($stock) ||
        (int) $stock < 0
    ) {

        $erreurs[] =
            "Le stock ne peut pas être négatif.";
    }


    /* =====================================================
       NOUVELLE IMAGE
    ===================================================== */

    $ancienne_image = $produit['image'] ?? null;

    $nouvelle_image = $ancienne_image;

    $image_upload_reussie = false;


    if (
        empty($erreurs) &&
        isset($_FILES['image']) &&
        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if (
            $_FILES['image']['error'] !== UPLOAD_ERR_OK
        ) {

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

                $dossier_images =
                    __DIR__ . '/../assets/images/';


                if (!is_dir($dossier_images)) {

                    mkdir(
                        $dossier_images,
                        0777,
                        true
                    );
                }


                $nom_nouvelle_image =
                    uniqid('produit_', true)
                    . '.'
                    . $extension;


                $destination =
                    $dossier_images
                    . $nom_nouvelle_image;


                if (
                    move_uploaded_file(
                        $_FILES['image']['tmp_name'],
                        $destination
                    )
                ) {

                    $nouvelle_image =
                        $nom_nouvelle_image;

                    $image_upload_reussie = true;

                } else {

                    $erreurs[] =
                        "Impossible d'enregistrer la nouvelle image.";
                }
            }
        }
    }


    /* =====================================================
       ENREGISTRER LES MODIFICATIONS
    ===================================================== */

    if (empty($erreurs)) {

        try {

            $stmt = $pdo->prepare("
                UPDATE produits

                SET
                    categorie_id = ?,
                    nom = ?,
                    description = ?,
                    prix = ?,
                    ancien_prix = ?,
                    image = ?,
                    stock = ?,
                    populaire = ?,
                    nouveaute = ?

                WHERE id = ?
            ");


            $stmt->execute([

                (int) $categorie_id,

                $nom,

                $description,

                (float) $prix,

                $ancien_prix !== ''
                    ? (float) $ancien_prix
                    : null,

                $nouvelle_image,

                (int) $stock,

                $populaire,

                $nouveaute,

                $id

            ]);


            /* =================================================
               SUPPRIMER L'ANCIENNE IMAGE
               seulement après la réussite SQL
            ================================================== */

            if (
                $image_upload_reussie &&
                !empty($ancienne_image) &&
                $ancienne_image !== $nouvelle_image
            ) {

                $ancien_fichier =
                    __DIR__
                    . '/../assets/images/'
                    . $ancienne_image;


                if (
                    is_file($ancien_fichier)
                ) {

                    @unlink($ancien_fichier);
                }
            }


            header("Location: produits.php");
            exit;


        } catch (PDOException $e) {

            /*
             * Si SQL échoue après l'upload,
             * on supprime la nouvelle image
             * pour éviter un fichier inutile.
             */

            if (
                $image_upload_reussie &&
                !empty($nouvelle_image)
            ) {

                $nouveau_fichier =
                    __DIR__
                    . '/../assets/images/'
                    . $nouvelle_image;


                if (is_file($nouveau_fichier)) {

                    @unlink($nouveau_fichier);
                }
            }


            $erreurs[] =
                "Impossible d'enregistrer les modifications.";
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
        Modifier un produit — GlowCare Beauty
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
                        Modifier le produit ✨
                    </h2>

                    <p>
                        Mettez à jour les informations de
                        <strong>
                            <?= htmlspecialchars($nom) ?>
                        </strong>
                        puis enregistrez vos modifications.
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

                        <p>
                            Modifiez les informations affichées
                            dans votre boutique.
                        </p>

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
                        action="modifier-produit.php?id=<?= $id ?>"
                        method="POST"
                        enctype="multipart/form-data"
                        class="admin-form"
                    >


                        <!-- =================================================
                             INFORMATIONS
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


                            <!-- =================================================
                                 IMAGE ACTUELLE
                            ================================================== -->

                            <div class="admin-form-group full">

                                <label>
                                    Image actuelle
                                </label>


                                <div
                                    style="
                                        display:flex;
                                        align-items:center;
                                        gap:18px;
                                        padding:18px;
                                        background:#fff7f9;
                                        border:1px solid #f0e4e8;
                                        border-radius:16px;
                                    "
                                >

                                    <?php if (!empty($produit['image'])): ?>

                                        <img
                                            src="../assets/images/<?= htmlspecialchars($produit['image']) ?>"
                                            alt="<?= htmlspecialchars($produit['nom']) ?>"
                                            style="
                                                width:110px;
                                                height:110px;
                                                object-fit:cover;
                                                border-radius:14px;
                                                border:1px solid #f0e4e8;
                                                background:#fff;
                                            "
                                        >

                                        <div>

                                            <strong
                                                style="
                                                    display:block;
                                                    color:#4a2638;
                                                    font-size:13px;
                                                    margin-bottom:5px;
                                                "
                                            >
                                                Image actuelle
                                            </strong>

                                            <span
                                                style="
                                                    color:#81747a;
                                                    font-size:11px;
                                                "
                                            >
                                                <?= htmlspecialchars($produit['image']) ?>
                                            </span>

                                        </div>

                                    <?php else: ?>

                                        <div
                                            style="
                                                width:110px;
                                                height:110px;
                                                display:flex;
                                                align-items:center;
                                                justify-content:center;
                                                border-radius:14px;
                                                background:#fff;
                                                border:1px dashed #e5cbd3;
                                                color:#a69aa0;
                                                font-size:12px;
                                                text-align:center;
                                            "
                                        >

                                            <div>

                                                <i
                                                    class="fa-regular fa-image"
                                                    style="
                                                        display:block;
                                                        font-size:28px;
                                                        margin-bottom:8px;
                                                    "
                                                ></i>

                                                Aucune image

                                            </div>

                                        </div>

                                    <?php endif; ?>

                                </div>

                            </div>


                            <!-- =================================================
                                 NOUVELLE IMAGE
                            ================================================== -->

                            <div class="admin-form-group full">

                                <label for="image">

                                    Remplacer l'image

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

                                    Laissez vide pour conserver l'image actuelle.
                                    Formats : JPG, JPEG, PNG, WEBP.

                                </small>

                            </div>


                        </div>


                        <!-- =================================================
                             MISE EN AVANT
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

                                <i class="fa-solid fa-check"></i>

                                Enregistrer les modifications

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