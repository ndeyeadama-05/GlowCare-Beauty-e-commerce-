<?php

session_start();

require '../config/database.php';

require 'auth.php';


/* ==============================
   RÉCUPÉRER LES CATÉGORIES
============================== */

$stmt = $pdo->query("
    SELECT *
    FROM categories
    ORDER BY nom ASC
");

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* ==============================
   VARIABLES
============================== */

$erreurs = [];

$nom = '';
$description = '';
$categorie_id = '';
$prix = '';
$ancien_prix = '';
$stock = 0;
$populaire = 0;
$nouveaute = 0;


/* ==============================
   TRAITEMENT DU FORMULAIRE
============================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nom = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categorie_id = $_POST['categorie_id'] ?? '';
    $prix = $_POST['prix'] ?? '';
    $ancien_prix = $_POST['ancien_prix'] ?? '';
    $stock = $_POST['stock'] ?? 0;

    $populaire = isset($_POST['populaire']) ? 1 : 0;
    $nouveaute = isset($_POST['nouveaute']) ? 1 : 0;


    /* ==============================
       VALIDATION
    ============================== */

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
        !is_numeric($stock) ||
        $stock < 0
    ) {

        $erreurs[] = "Veuillez saisir un stock valide.";
    }


    /* ==============================
       IMAGE
    ============================== */

    $nom_image = null;


    if (
        isset($_FILES['image']) &&
        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {

            $erreurs[] = "Une erreur est survenue lors de l'envoi de l'image.";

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
                    $extensions_autorisees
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


    /* ==============================
       ENREGISTRER LE PRODUIT
    ============================== */

    if (empty($erreurs)) {

        try {

            if ($nom_image !== null) {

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

            } else {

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
                    null,
                    $stock,
                    $populaire,
                    $nouveaute
                ]);
            }


            /* ==============================
               DÉPLACER L'IMAGE
            ============================== */

            if ($nom_image !== null) {

                $dossier_images =
                    '../assets/images/';


                if (!is_dir($dossier_images)) {

                    mkdir(
                        $dossier_images,
                        0777,
                        true
                    );
                }


                move_uploaded_file(
                    $_FILES['image']['tmp_name'],
                    $dossier_images . $nom_image
                );
            }


            header("Location: produits.php");
            exit;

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
        Ajouter un produit - GlowCare Beauty
    </title>

    <link
        rel="stylesheet"
        href="admin.css"
    >

</head>

<body>

<div class="admin-container">


    <!-- SIDEBAR -->

    <aside class="admin-sidebar">

        <h2>
            GlowCare
        </h2>

        <p class="admin-subtitle">
            Administration
        </p>

        <nav>

            <a href="index.php">
                🏠 Tableau de bord
            </a>

            <a href="commandes.php">
                📦 Commandes
            </a>

            <a
                href="produits.php"
                class="active"
            >
                🛍️ Produits
            </a>

            <a href="../boutique.php">
                🛒 Voir la boutique
            </a>

            <a href="logout.php">
                🚪 Déconnexion
            </a>

        </nav>

    </aside>


    <!-- CONTENU -->

    <main class="admin-main">


        <div class="admin-header">

            <div>

                <h1>
                    Ajouter un produit
                </h1>

                <p>
                    Ajouter un nouveau produit à la boutique.
                </p>

            </div>


            <a
                href="produits.php"
                class="back-button"
            >
                ← Retour aux produits
            </a>

        </div>


        <!-- ERREURS -->

        <?php if (!empty($erreurs)): ?>

            <div class="login-error">

                <?php foreach ($erreurs as $erreur): ?>

                    <p>
                        <?= htmlspecialchars($erreur); ?>
                    </p>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <!-- FORMULAIRE -->

        <div class="admin-section">

            <form
                action="ajouter-produit.php"
                method="POST"
                enctype="multipart/form-data"
                class="product-form"
            >


                <!-- NOM -->

                <div class="form-group">

                    <label for="nom">
                        Nom du produit
                    </label>

                    <input
                        type="text"
                        id="nom"
                        name="nom"
                        value="<?= htmlspecialchars($nom); ?>"
                        placeholder="Ex : Sérum Vitamine C"
                        required
                    >

                </div>


                <!-- DESCRIPTION -->

                <div class="form-group">

                    <label for="description">
                        Description
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        rows="6"
                        placeholder="Description du produit"
                        required
                    ><?= htmlspecialchars($description); ?></textarea>

                </div>


                <!-- CATÉGORIE -->

                <div class="form-group">

                    <label for="categorie_id">
                        Catégorie
                    </label>

                    <select
                        id="categorie_id"
                        name="categorie_id"
                        required
                    >

                        <option value="">
                            -- Choisir une catégorie --
                        </option>

                        <?php foreach ($categories as $categorie): ?>

                            <option
                                value="<?= $categorie['id']; ?>"
                                <?= $categorie_id == $categorie['id']
                                    ? 'selected'
                                    : ''; ?>
                            >

                                <?= htmlspecialchars(
                                    $categorie['nom']
                                ); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <!-- PRIX -->

                <div class="form-row">

                    <div class="form-group">

                        <label for="prix">
                            Prix
                        </label>

                        <input
                            type="number"
                            id="prix"
                            name="prix"
                            value="<?= htmlspecialchars($prix); ?>"
                            placeholder="5000"
                            min="0"
                            step="0.01"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="ancien_prix">
                            Ancien prix
                        </label>

                        <input
                            type="number"
                            id="ancien_prix"
                            name="ancien_prix"
                            value="<?= htmlspecialchars($ancien_prix); ?>"
                            placeholder="7000"
                            min="0"
                            step="0.01"
                        >

                    </div>

                </div>


                <!-- STOCK -->

                <div class="form-group">

                    <label for="stock">
                        Stock disponible
                    </label>

                    <input
                        type="number"
                        id="stock"
                        name="stock"
                        value="<?= htmlspecialchars($stock); ?>"
                        min="0"
                        required
                    >

                </div>


                <!-- IMAGE -->

                <div class="form-group">

                    <label for="image">
                        Image du produit
                    </label>

                    <input
                        type="file"
                        id="image"
                        name="image"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <small>
                        Formats acceptés : JPG, JPEG, PNG, WEBP
                    </small>

                </div>


                <!-- OPTIONS -->

                <div class="product-checkboxes">

                    <label>

                        <input
                            type="checkbox"
                            name="populaire"
                            value="1"
                            <?= $populaire ? 'checked' : ''; ?>
                        >

                        Produit populaire

                    </label>


                    <label>

                        <input
                            type="checkbox"
                            name="nouveaute"
                            value="1"
                            <?= $nouveaute ? 'checked' : ''; ?>
                        >

                        Nouveau produit

                    </label>

                </div>


                <!-- BOUTONS -->

                <div class="form-actions">

                    <a
                        href="produits.php"
                        class="back-button"
                    >
                        Annuler
                    </a>


                    <button
                        type="submit"
                        class="admin-button"
                    >
                        Ajouter le produit
                    </button>

                </div>


            </form>

        </div>


    </main>

</div>

</body>

</html>