<?php

require_once __DIR__ . '/../config/database.php';

$query = $pdo->query("SELECT * FROM categories ORDER BY id ASC");
$categories = $query->fetchAll(PDO::FETCH_ASSOC);

?>

<section class="categories">

    <h2>Nos Catégories</h2>

    <div class="categories-grid">

        <?php foreach($categories as $categorie): ?>

            <a href="#" class="category-card">

                <img src="assets/images/<?= $categorie['image']; ?>"
                     alt="<?= $categorie['nom']; ?>">

                <span><?= $categorie['nom']; ?></span>

            </a>

        <?php endforeach; ?>

    </div>

</section>