<?php

session_start();

require '../config/database.php';

require 'auth.php';


/* ==============================
   STATISTIQUES
============================== */

$stmt = $pdo->query("SELECT COUNT(*) FROM commandes");
$total_commandes = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM clients");
$total_clients = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM produits");
$total_produits = $stmt->fetchColumn();

$stmt = $pdo->query("
    SELECT COALESCE(SUM(total), 0)
    FROM commandes
    WHERE statut != 'Annulée'
");

$total_ventes = $stmt->fetchColumn();

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administration - GlowCare Beauty</title>

    <link rel="stylesheet" href="admin.css">

</head>

<body>

<div class="admin-container">


    <!-- SIDEBAR -->

    <aside class="admin-sidebar">

        <h2>GlowCare</h2>

        <p class="admin-subtitle">
            Administration
        </p>

        <nav>

            <a href="index.php" class="active">
                🏠 Tableau de bord
            </a>

            <a href="commandes.php">
                📦 Commandes
            </a>
            <a href="produits.php"> 🛍️ Produits</a>
            <a href="categories.php"> 🗂️ Catégories</a>
            <a href="clients.php">👥 Clients</a>
            <a href="paiements.php">💳 Paiements</a>
            <a href="../boutique.php">
                🛍️ Voir la boutique
            </a>
            <a href="logout.php">🚪 Déconnexion</a>

        </nav>

    </aside>


    <!-- CONTENU -->

    <main class="admin-main">

        <div class="admin-header">

            <div>

                <h1>Tableau de bord</h1>

                <p> Bienvenue <?= htmlspecialchars( 
                     $_SESSION['admin_nom']); 
                     ?> dans l'administration de GlowCare Beauty.</p>

            </div>

        </div>


        <!-- STATISTIQUES -->

        <div class="stats-grid">


            <div class="stat-card">

                <span class="stat-icon">
                    📦
                </span>

                <div>

                    <p>
                        Commandes
                    </p>

                    <h2>
                        <?= $total_commandes; ?>
                    </h2>

                </div>

            </div>


            <div class="stat-card">

                <span class="stat-icon">
                    👥
                </span>

                <div>

                    <p>
                        Clients
                    </p>

                    <h2>
                        <?= $total_clients; ?>
                    </h2>

                </div>

            </div>


            <div class="stat-card">

                <span class="stat-icon">
                    🛍️
                </span>

                <div>

                    <p>
                        Produits
                    </p>

                    <h2>
                        <?= $total_produits; ?>
                    </h2>

                </div>

            </div>


            <div class="stat-card">

                <span class="stat-icon">
                    💰
                </span>

                <div>

                    <p>
                        Ventes
                    </p>

                    <h2>
                        <?= number_format(
                            $total_ventes,
                            0,
                            ',',
                            ' '
                        ); ?>
                        FCFA
                    </h2>

                </div>

            </div>


        </div>


        <!-- BOUTON COMMANDES -->

        <div class="admin-section">

            <h2>
                Gestion des commandes
            </h2>

            <p>
                Consultez les commandes passées par vos clients,
                leurs détails et leur statut.
            </p>

            <a
                href="commandes.php"
                class="admin-button"
            >
                Voir les commandes
            </a>

        </div>


    </main>

</div>

</body>

</html>