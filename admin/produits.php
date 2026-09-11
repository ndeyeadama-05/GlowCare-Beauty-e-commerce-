<?php

session_start();

require '../config/database.php';

require 'auth.php';


/* ==============================
   SUPPRIMER UN PRODUIT
============================== */

if (
    isset($_GET['supprimer']) &&
    is_numeric($_GET['supprimer'])
) {

    $id = $_GET['supprimer'];

    $stmt = $pdo->prepare("
        DELETE FROM produits
        WHERE id = ?
    ");

    $stmt->execute([$id]);

    header("Location: produits.php");
    exit;
}


/* ==============================
   RÉCUPÉRER LES PRODUITS
============================== */

$stmt = $pdo->query("
    SELECT
        produits.*,
        categories.nom AS categorie_nom

    FROM produits

    LEFT JOIN categories
        ON produits.categorie_id = categories.id

    ORDER BY produits.created_at DESC
");

$produits = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
        Produits - Administration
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
                    Produits
                </h1>

                <p>
                    Gestion des produits de GlowCare Beauty
                </p>

            </div>


            <a
                href="ajouter-produit.php"
                class="admin-button"
            >
                + Ajouter un produit
            </a>

        </div>


        <?php if (empty($produits)): ?>

            <div class="empty-state">

                <h2>
                    Aucun produit
                </h2>

                <p>
                    Aucun produit n'est actuellement enregistré.
                </p>

            </div>

        <?php else: ?>


            <div class="products-table-container">

                <table class="products-table">

                    <thead>

                        <tr>

                            <th>
                                Image
                            </th>

                            <th>
                                Produit
                            </th>

                            <th>
                                Catégorie
                            </th>

                            <th>
                                Prix
                            </th>

                            <th>
                                Stock
                            </th>

                            <th>
                                Populaire
                            </th>

                            <th>
                                Nouveauté
                            </th>

                            <th>
                                Actions
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($produits as $produit): ?>

                            <tr>


                                <!-- IMAGE -->

                                <td>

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
                                            Pas d'image
                                        </div>

                                    <?php endif; ?>

                                </td>


                                <!-- NOM -->

                                <td>

                                    <strong>
                                        <?= htmlspecialchars(
                                            $produit['nom']
                                        ); ?>
                                    </strong>

                                </td>


                                <!-- CATÉGORIE -->

                                <td>

                                    <?= htmlspecialchars(
                                        $produit['categorie_nom']
                                        ?? 'Sans catégorie'
                                    ); ?>

                                </td>


                                <!-- PRIX -->

                                <td>

                                    <strong>

                                        <?= number_format(
                                            $produit['prix'],
                                            0,
                                            ',',
                                            ' '
                                        ); ?>

                                        FCFA

                                    </strong>

                                    <?php if (
                                        !empty($produit['ancien_prix'])
                                    ): ?>

                                        <br>

                                        <span class="old-price">

                                            <?= number_format(
                                                $produit['ancien_prix'],
                                                0,
                                                ',',
                                                ' '
                                            ); ?>

                                            FCFA

                                        </span>

                                    <?php endif; ?>

                                </td>


                                <!-- STOCK -->

                                <td>

                                    <?php if ($produit['stock'] > 0): ?>

                                        <span class="stock-ok">

                                            <?= $produit['stock']; ?>

                                        </span>

                                    <?php else: ?>

                                        <span class="stock-empty">

                                            Rupture

                                        </span>

                                    <?php endif; ?>

                                </td>


                                <!-- POPULAIRE -->

                                <td>

                                    <?php if ($produit['populaire']): ?>

                                        <span class="yes-badge">
                                            Oui
                                        </span>

                                    <?php else: ?>

                                        Non

                                    <?php endif; ?>

                                </td>


                                <!-- NOUVEAUTÉ -->

                                <td>

                                    <?php if ($produit['nouveaute']): ?>

                                        <span class="yes-badge">
                                            Oui
                                        </span>

                                    <?php else: ?>

                                        Non

                                    <?php endif; ?>

                                </td>


                                <!-- ACTIONS -->

                                <td>

                                    <div class="product-actions">

                                        <a
                                            href="modifier-produit.php?id=<?= $produit['id']; ?>"
                                            class="edit-button"
                                        >
                                            Modifier
                                        </a>


                                        <a
                                            href="produits.php?supprimer=<?= $produit['id']; ?>"
                                            class="delete-button"
                                            onclick="return confirm('Voulez-vous vraiment supprimer ce produit ?');"
                                        >
                                            Supprimer
                                        </a>

                                    </div>

                                </td>


                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>


        <?php endif; ?>


    </main>

</div>

</body>

</html>