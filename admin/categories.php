<?php

session_start();

require '../config/database.php';

require 'auth.php';


/* ==============================
   SUPPRIMER UNE CATÉGORIE
============================== */

if (
    isset($_GET['supprimer']) &&
    is_numeric($_GET['supprimer'])
) {

    $id = $_GET['supprimer'];

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM produits
        WHERE categorie_id = ?
    ");

    $stmt->execute([$id]);

    $nombre_produits = $stmt->fetchColumn();


    if ($nombre_produits > 0) {

        $erreur = "Impossible de supprimer cette catégorie car elle contient encore des produits.";

    } else {

        $stmt = $pdo->prepare("
            DELETE FROM categories
            WHERE id = ?
        ");

        $stmt->execute([$id]);

        header("Location: categories.php");
        exit;
    }
}


/* ==============================
   RÉCUPÉRER LES CATÉGORIES
============================== */

$stmt = $pdo->query("
    SELECT
        categories.*,
        COUNT(produits.id) AS nombre_produits

    FROM categories

    LEFT JOIN produits
        ON produits.categorie_id = categories.id

    GROUP BY categories.id

    ORDER BY categories.created_at DESC
");

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
        Catégories - Administration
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


    <!-- CONTENU -->

    <main class="admin-main">

        <div class="admin-header">

            <div>

                <h1>
                    Catégories
                </h1>

                <p>
                    Gestion des catégories de produits
                </p>

            </div>


            <a
                href="ajouter-categorie.php"
                class="admin-button"
            >
                + Ajouter une catégorie
            </a>

        </div>


        <?php if (isset($erreur)): ?>

            <div class="login-error">

                <?= htmlspecialchars($erreur); ?>

            </div>

        <?php endif; ?>


        <?php if (empty($categories)): ?>

            <div class="empty-state">

                <h2>
                    Aucune catégorie
                </h2>

                <p>
                    Aucune catégorie n'est actuellement enregistrée.
                </p>

            </div>

        <?php else: ?>


            <div class="categories-grid">


                <?php foreach ($categories as $categorie): ?>

                    <div class="category-admin-card">


                        <?php if (!empty($categorie['image'])): ?>

                            <img
                                src="../assets/images/<?= htmlspecialchars(
                                    $categorie['image']
                                ); ?>"
                                alt="<?= htmlspecialchars(
                                    $categorie['nom']
                                ); ?>"
                                class="category-admin-image"
                            >

                        <?php else: ?>

                            <div class="category-no-image">
                                Pas d'image
                            </div>

                        <?php endif; ?>


                        <div class="category-admin-content">

                            <h2>

                                <?= htmlspecialchars(
                                    $categorie['nom']
                                ); ?>

                            </h2>


                            <p>

                                <?= htmlspecialchars(
                                    $categorie['nombre_produits']
                                ); ?>

                                produit(s)

                            </p>


                            <div class="category-actions">

                                <a
                                    href="modifier-categorie.php?id=<?= $categorie['id']; ?>"
                                    class="edit-button"
                                >
                                    Modifier
                                </a>


                                <?php if (
                                    $categorie['nombre_produits'] == 0
                                ): ?>

                                    <a
                                        href="categories.php?supprimer=<?= $categorie['id']; ?>"
                                        class="delete-button"
                                        onclick="return confirm('Voulez-vous vraiment supprimer cette catégorie ?');"
                                    >
                                        Supprimer
                                    </a>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>


            </div>


        <?php endif; ?>


    </main>

</div>

</body>

</html>