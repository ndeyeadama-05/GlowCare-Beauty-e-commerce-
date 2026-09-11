<?php

session_start();

require '../config/database.php';

require 'auth.php';

$erreurs = [];


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nom = trim($_POST['nom'] ?? '');

    if ($nom === '') {

        $erreurs[] = "Veuillez saisir le nom de la catégorie.";

    } else {

        $stmt = $pdo->prepare("
            SELECT id
            FROM categories
            WHERE nom = ?
            LIMIT 1
        ");

        $stmt->execute([$nom]);

        if ($stmt->fetch()) {

            $erreurs[] = "Cette catégorie existe déjà.";

        } else {

            $stmt = $pdo->prepare("
                INSERT INTO categories (nom)
                VALUES (?)
            ");

            $stmt->execute([$nom]);

            header("Location: categories.php");
            exit;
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
        Ajouter une catégorie
    </title>

    <link
        rel="stylesheet"
        href="admin.css"
    >

</head>

<body>

<div class="admin-container">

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

            <a href="produits.php">
                🛍️ Produits
            </a>

            <a
                href="categories.php"
                class="active"
            >
                🗂️ Catégories
            </a>

            <a href="../boutique.php">
                🛒 Voir la boutique
            </a>

            <a href="logout.php">
                🚪 Déconnexion
            </a>

        </nav>

    </aside>


    <main class="admin-main">

        <div class="admin-header">

            <div>

                <h1>
                    Ajouter une catégorie
                </h1>

                <p>
                    Créer une nouvelle catégorie
                </p>

            </div>

        </div>


        <?php if (!empty($erreurs)): ?>

            <div class="login-error">

                <?php foreach ($erreurs as $erreur): ?>

                    <p>
                        <?= htmlspecialchars($erreur); ?>
                    </p>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <div class="admin-section">

            <form
                action="ajouter-categorie.php"
                method="POST"
            >

                <div class="form-group">

                    <label for="nom">
                        Nom de la catégorie
                    </label>

                    <input
                        type="text"
                        id="nom"
                        name="nom"
                        placeholder="Exemple : Soins Visage"
                        value="<?= htmlspecialchars(
                            $_POST['nom'] ?? ''
                        ); ?>"
                        required
                    >

                </div>


                <button
                    type="submit"
                    class="admin-button"
                >
                    Ajouter la catégorie
                </button>


                <a
                    href="categories.php"
                    class="back-button"
                >
                    Annuler
                </a>

            </form>

        </div>

    </main>

</div>

</body>

</html>