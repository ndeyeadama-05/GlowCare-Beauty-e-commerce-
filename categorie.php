<?php
include 'includes/header.php';
require 'config/database.php';

$id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("
    SELECT * FROM categories
    WHERE id = ?
");

$stmt->execute([$id]);

$categorie = $stmt->fetch();

$produitsStmt = $pdo->prepare("
    SELECT *
    FROM produits
    WHERE categorie_id = ?
    ORDER BY id DESC
");

$produitsStmt->execute([$id]);

$produits = $produitsStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<section class="shop">

    <h1>
        <?= $categorie['nom']; ?>
    </h1>

    <?php if(empty($produits)): ?>

    <p>
        Aucun produit dans cette catégorie.
    </p>

<?php else: ?>
    <div class="products-grid">

    <?php foreach($produits as $produit): ?>

        <div class="product-card">

            <img src="assets/images/<?= $produit['image']; ?>"
                 alt="<?= $produit['nom']; ?>">

            <h3>
                <?= $produit['nom']; ?>
            </h3>

            <div class="price">

                <?php if($produit['ancien_prix']) : ?>

                    <span class="old-price">
                        <?= number_format($produit['ancien_prix'],0,' ',' '); ?>
                        FCFA
                    </span>

                <?php endif; ?>

                <span class="new-price">
                    <?= number_format($produit['prix'],0,' ',' '); ?>
                    FCFA
                </span>

            </div>

            <a href="produit.php?id=<?= $produit['id']; ?>"
               class="product-btn">

                Découvrir

            </a>

        </div>

    <?php endforeach; ?>

</div>
<?php endif; ?>

</section>

<?php include 'includes/footer.php'; ?>