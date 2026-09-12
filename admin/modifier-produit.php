<?php

session_start();

require '../config/database.php';

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: produits.php");
    exit;
}


/* ==============================
   RÉCUPÉRER LE PRODUIT
============================== */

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


/* ==============================
   RÉCUPÉRER LES CATÉGORIES
============================== */

$stmtCategories = $pdo->query("
    SELECT *
    FROM categories
    ORDER BY nom ASC
");

$categories = $stmtCategories->fetchAll(PDO::FETCH_ASSOC);

$erreur = '';



/* ==============================
   MODIFIER LE PRODUIT
============================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nom = trim($_POST['nom'] ?? '');

    $description = trim(
        $_POST['description'] ?? ''
    );

    $prix = (float) (
        $_POST['prix'] ?? 0
    );

    $ancien_prix = !empty($_POST['ancien_prix'])
        ? (float) $_POST['ancien_prix']
        : null;

    $categorie_id = (int) (
        $_POST['categorie_id'] ?? 0
    );

    $stock = (int) (
        $_POST['stock'] ?? 0
    );

    $populaire = isset(
        $_POST['populaire']
    ) ? 1 : 0;

    $nouveaute = isset(
        $_POST['nouveaute']
    ) ? 1 : 0;


    /* ==============================
       VALIDATION
    ============================== */

    if ($nom === '') {

        $erreur =
            "Veuillez saisir le nom du produit.";

    } elseif ($prix <= 0) {

        $erreur =
            "Veuillez saisir un prix valide.";

    } elseif ($categorie_id <= 0) {

        $erreur =
            "Veuillez sélectionner une catégorie.";

    } elseif ($stock < 0) {

        $erreur =
            "Le stock ne peut pas être négatif.";
    }


    /* ==============================
       IMAGE
    ============================== */

    $image = $produit['image'];

    if (
        $erreur === '' &&
        isset($_FILES['image']) &&
        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if (
            $_FILES['image']['error']
            !== UPLOAD_ERR_OK
        ) {

            $erreur =
                "Erreur lors de l'envoi de l'image.";

        } else {

            $nomImage =
                $_FILES['image']['name'];

            $extension = strtolower(
                pathinfo(
                    $nomImage,
                    PATHINFO_EXTENSION
                )
            );

            $extensionsAutorisees = [
                'jpg',
                'jpeg',
                'png',
                'webp'
            ];


            if (
                !in_array(
                    $extension,
                    $extensionsAutorisees
                )
            ) {

                $erreur =
                    "Format d'image non autorisé.";

            } else {

                $nouveauNom =
                    uniqid('produit_')
                    . '.'
                    . $extension;

                $destination =
                    '../assets/images/'
                    . $nouveauNom;


                if (
                    move_uploaded_file(
                        $_FILES['image']['tmp_name'],
                        $destination
                    )
                ) {

                    $image = $nouveauNom;

                } else {

                    $erreur =
                        "Impossible d'enregistrer la nouvelle image.";
                }
            }
        }
    }


    /* ==============================
       ENREGISTRER LES MODIFICATIONS
    ============================== */

    if ($erreur === '') {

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
            $categorie_id,
            $nom,
            $description,
            $prix,
            $ancien_prix,
            $image,
            $stock,
            $populaire,
            $nouveaute,
            $id
        ]);


        header("Location: produits.php");
        exit;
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

    <title>Modifier un produit - GlowCare Beauty</title>

    <link
        rel="stylesheet"
        href="admin.css"
    >

</head>


<body>


<div class="admin-container">


    <!-- ==============================
         SIDEBAR
    =============================== -->

    <aside class="admin-sidebar">

        <h2>GlowCare</h2>

        <p class="admin-subtitle">
            Administration
        </p>


        <nav>

            <a href="index.php">
                🏠 Tableau de bord
            </a>

            <a href="produits.php" class="active">
                🛍️ Produits
            </a>

            <a href="categories.php">
                🏷️ Catégories
            </a>

            <a href="commandes.php">
                📦 Commandes
            </a>

            <a href="clients.php">
                👤 Clients
            </a>

            <a href="paiements.php">
                💳 Paiements
            </a>

        </nav>

    </aside>



    <!-- ==============================
         CONTENU
    =============================== -->

    <main class="admin-main">


        <!-- ==============================
             EN-TÊTE
        =============================== -->

        <div class="admin-header">

            <div>

                <h1>
                    Modifier le produit
                </h1>

                <p>
                    Modifiez les informations du produit.
                </p>

            </div>


            <a
                href="produits.php"
                class="back-button"
            >
                ← Retour aux produits
            </a>

        </div>



        <!-- ==============================
             MESSAGE ERREUR
        =============================== -->

        <?php if ($erreur): ?>

            <div class="login-error">

                <?= htmlspecialchars($erreur); ?>

            </div>

        <?php endif; ?>



        <!-- ==============================
             FORMULAIRE
        =============================== -->

        <section class="admin-section">

            <h2>
                Informations du produit
            </h2>

            <p>
                Modifiez les informations puis enregistrez.
            </p>


            <form
                action="modifier-produit.php?id=<?= $id; ?>"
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
                        value="<?= htmlspecialchars(
                            $produit['nom']
                        ); ?>"
                        required
                    >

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
                                <?= $produit['categorie_id']
                                    == $categorie['id']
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



                <!-- DESCRIPTION -->

                <div class="form-group">

                    <label for="description">
                        Description
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        rows="6"
                    ><?= htmlspecialchars(
                        $produit['description'] ?? ''
                    ); ?></textarea>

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
                            min="0"
                            step="0.01"
                            value="<?= htmlspecialchars(
                                $produit['prix']
                            ); ?>"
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
                            min="0"
                            step="0.01"
                            value="<?= htmlspecialchars(
                                $produit['ancien_prix'] ?? ''
                            ); ?>"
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
                        min="0"
                        value="<?= htmlspecialchars(
                            $produit['stock']
                        ); ?>"
                        required
                    >

                </div>



                <!-- IMAGE -->

                <div class="form-group">

                    <label>
                        Image actuelle
                    </label>


                    <?php if (!empty($produit['image'])): ?>

                        <img
                            src="../assets/images/<?= htmlspecialchars(
                                $produit['image']
                            ); ?>"
                            alt="<?= htmlspecialchars(
                                $produit['nom']
                            ); ?>"
                            class="product-admin-image"
                        >

                    <?php else: ?>

                        <div class="no-image">
                            Aucune image
                        </div>

                    <?php endif; ?>

                </div>



                <div class="form-group">

                    <label for="image">
                        Modifier l'image
                    </label>

                    <input
                        type="file"
                        id="image"
                        name="image"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <small>
                        Formats acceptés :
                        JPG, JPEG, PNG et WEBP.
                    </small>

                </div>



                <!-- OPTIONS -->

                <div class="product-checkboxes">


                    <label>

                        <input
                            type="checkbox"
                            name="populaire"
                            value="1"
                            <?= $produit['populaire']
                                ? 'checked'
                                : ''; ?>
                        >

                        Produit populaire

                    </label>



                    <label>

                        <input
                            type="checkbox"
                            name="nouveaute"
                            value="1"
                            <?= $produit['nouveaute']
                                ? 'checked'
                                : ''; ?>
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
                        Enregistrer les modifications
                    </button>

                </div>


            </form>

        </section>


    </main>

</div>

</body>

</html>