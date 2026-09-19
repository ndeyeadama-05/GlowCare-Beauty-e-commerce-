<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/bictorys.php';

function echouerVersCheckout(string $message): void
{
    $_SESSION['checkout_erreur'] = $message;
    redirect('checkout.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('checkout.php');
}

// 1. CSRF — protège aussi contre une éventuelle double soumission par rejeu de formulaire
if (!csrfVerify()) {
    echouerVersCheckout('Session expirée ou requête invalide. Merci de réessayer.');
}

// 2. Le panier ne doit jamais être vide
$panier = getPanierDetaille();
if (empty($panier['items'])) {
    redirect('panier.php');
}

// 3. Validation des champs client
$nom       = trim($_POST['nom'] ?? '');
$telephone = trim($_POST['telephone'] ?? '');
$email     = trim($_POST['email'] ?? '');
$adresse   = trim($_POST['adresse'] ?? '');
$ville     = trim($_POST['ville'] ?? '');
$methode   = $_POST['methode_paiement'] ?? '';

$_SESSION['checkout_donnees'] = compact('nom', 'telephone', 'email', 'adresse', 'ville');

if ($nom === '' || $telephone === '' || $adresse === '' || $ville === '') {
    echouerVersCheckout('Merci de renseigner toutes vos informations.');
}

if (!isset(BICTORYS_METHODES[$methode])) {
    echouerVersCheckout('Merci de choisir un moyen de paiement.');
}

// 4. Revérification du stock côté serveur (jamais confiance au panier seul)
foreach ($panier['items'] as $item) {
    $produitActuel = getProduitById((int) $item['produit']['id']);
    if (!$produitActuel || $produitActuel['stock'] < $item['quantite']) {
        echouerVersCheckout('Le stock de "' . $item['produit']['nom'] . '" a changé. Merci de mettre à jour votre panier.');
    }
}

// 5. Calcul du montant EXACT côté serveur (jamais celui envoyé par le client)
$livraison  = calculerFraisLivraison($panier['total']);
$totalFinal = $panier['total'] + $livraison['frais'];

$pdo = getPDO();

try {
    $pdo->beginTransaction();

    $clientId = creerClient([
        'nom'       => $nom,
        'telephone' => $telephone,
        'email'     => $email,
        'adresse'   => $adresse,
        'ville'     => $ville,
    ]);

    $commandeId = creerCommande($clientId, $totalFinal, $methode);

    foreach ($panier['items'] as $item) {
        ajouterDetailCommande($commandeId, (int) $item['produit']['id'], $item['quantite'], $item['produit']['prix']);
    }

    $paiementId = creerPaiement($commandeId, $totalFinal, $methode);
    $reference  = genererReferencePaiement($commandeId);

    $pdo->prepare('UPDATE paiements SET reference = :reference WHERE id = :id')
        ->execute(['reference' => $reference, 'id' => $paiementId]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log('Erreur création commande : ' . $e->getMessage());
    echouerVersCheckout('Une erreur est survenue lors de la création de votre commande. Merci de réessayer.');
    exit;
}

// 6. Vide le panier : la commande existe désormais en base, indépendamment du paiement
viderPanier();

// 7. Empêche le rejeu du même formulaire (F5 / retour arrière)
unset($_SESSION['csrf_token']);

// 8. Création de la transaction Bictorys avec le montant exact
$resultat = creerTransactionBictorys(
    $commandeId,
    $totalFinal,
    $methode,
    ['nom' => $nom, 'telephone' => $telephone, 'email' => $email],
    $reference
);

if (!$resultat['success']) {
    // La commande reste enregistrée (statut "En attente") pour un traitement manuel / nouvelle tentative
    $_SESSION['derniere_commande_id'] = $commandeId;
    redirect('checkout-erreur.php?commande=' . $commandeId);
}

if (!empty($resultat['transaction_id'])) {
    $pdo->prepare('UPDATE paiements SET transaction_id = :tid WHERE id = :id')
        ->execute(['tid' => $resultat['transaction_id'], 'id' => $paiementId]);
}

// 9. Redirection vers le parcours de paiement Bictorys (Wave / Orange Money / Carte)
redirect($resultat['redirect_url']);
