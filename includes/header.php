<?php
if(session_status() == PHP_SESSION_NONE){
    session_start();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GlowCare Beauty</title>

    <link rel="stylesheet" href="/assets/css/style.css">

    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>

<header class="header">

    <div class="logo">
        <a href="/index.php">
            <img src="<?php echo '/assets/images/logo_rose.png'; ?>" alt="GlowCare">
        </a>
    </div>

    <nav class="menu">
        <a href="/index.php">Accueil</a>
        <a href="/boutique.php">Boutique</a>
        <a href="/categories/visage.php">Soins Visage</a>
        <a href="/categories/corps.php">Corps</a>
        <a href="/categories/cheveux.php">Soins Cheveux</a>
        <a href="/categories/skincare-coreen.php">Skin Care Coréen</a>
        <a href="/categories/parapharmacie.php">Parapharmacie</a>
        <a href="/categories/maquillage.php">Maquillage</a>
        <a href="/contact.php">Contact</a>
    </nav>

    <div class="header-right">

        <form class="search-form">
            <input type="text" placeholder="Rechercher un produit...">
            <button type="submit">Recherger</button>
        </form>

        <a href="/panier.php" class="cart-icon">
            <i class="fas fa-shopping-cart"></i>
            <span>Panier</span>
        </a>

    </div>

</header>