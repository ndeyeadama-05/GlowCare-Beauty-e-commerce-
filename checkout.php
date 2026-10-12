<?php

/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/env.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';


/* =========================================================
   CONFIGURATION
========================================================= */

// Numéro WhatsApp du vendeur : format international, sans "+"
// Tu peux aussi le définir dans le .env : WHATSAPP_NUMBER=221788729218
$numeroWhatsApp = preg_replace(
    '/\D/',
    '',
    $_ENV['WHATSAPP_NUMBER'] ?? '221788729218'
);


/* =========================================================
   JETON CSRF
========================================================= */

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


/* =========================================================
   OUTILS
========================================================= */

/* Prix pour le message WhatsApp : 8 000 FCFA */
function prixWhatsapp($montant): string
{
    return number_format((float) $montant, 0, ',', ' ') . ' FCFA';
}

/* Panier de la session : [id => quantité], valeurs valides uniquement */
function panierSession(): array
{
    $panier = [];

    if (empty($_SESSION['panier']) || !is_array($_SESSION['panier'])) {
        return $panier;
    }

    foreach ($_SESSION['panier'] as $id => $quantite) {
        $id       = (int) $id;
        $quantite = (int) $quantite;

        if ($id > 0 && $quantite > 0) {
            $panier[$id] = $quantite;
        }
    }

    return $panier;
}

/*
 * Charge les produits du panier depuis la base.
 * Retourne [lignes, total, idsIntrouvables]
 */
function chargerPanier(PDO $pdo, array $panier): array
{
    $lignes      = [];
    $total       = 0;
    $introuvables = [];

    if (empty($panier)) {
        return [$lignes, $total, $introuvables];
    }

    $ids = array_keys($panier);

    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare("
        SELECT id, nom, prix, stock, image
        FROM produits
        WHERE id IN ($placeholders)
    ");
    $stmt->execute($ids);

    $trouves = [];

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $produit) {
        $trouves[(int) $produit['id']] = $produit;
    }

    foreach ($panier as $id => $quantite) {

        if (!isset($trouves[$id])) {
            $introuvables[] = $id;
            continue;
        }

        $produit = $trouves[$id];

        $sousTotal = (float) $produit['prix'] * $quantite;

        $lignes[] = [
            'id'         => $id,
            'nom'        => $produit['nom'],
            'prix'       => (float) $produit['prix'],
            'stock'      => (int) $produit['stock'],
            'image'      => $produit['image'],
            'quantite'   => $quantite,
            'sous_total' => $sousTotal,
        ];

        $total += $sousTotal;
    }

    return [$lignes, $total, $introuvables];
}


/* =========================================================
   VARIABLES
========================================================= */

$messageErreur = '';


/* =========================================================
   TRAITEMENT DU FORMULAIRE
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (($_POST['action'] ?? '') !== 'whatsapp') {
        header('Location: checkout.php');
        exit;
    }

    $panier = panierSession();

    if (empty($panier)) {
        header('Location: panier.php');
        exit;
    }

    $nom       = trim($_POST['nom'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $adresse   = trim($_POST['adresse'] ?? '');


    /* ---------- Sécurité CSRF ---------- */

    if (
        empty($_POST['csrf_token'])
        || !hash_equals($_SESSION['csrf_token'], (string) $_POST['csrf_token'])
    ) {
        $messageErreur = 'Votre session a expiré. Veuillez réessayer.';
    }


    /* ---------- Validation des champs ---------- */

    elseif ($nom === '' || $telephone === '' || $email === '' || $adresse === '') {
        $messageErreur = 'Veuillez remplir tous les champs obligatoires.';
    }

    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $messageErreur = 'Veuillez saisir une adresse email valide.';
    }

    elseif (
        !preg_match('/^[0-9+().\s-]{7,25}$/', $telephone)
        || strlen(preg_replace('/\D/', '', $telephone)) < 8
    ) {
        $messageErreur = 'Veuillez saisir un numéro de téléphone valide.';
    }


    /* ---------- Produits, stock et total ---------- */

    $produitsCommande = [];
    $totalCommande    = 0;

    if ($messageErreur === '') {

        [$produitsCommande, $totalCommande, $introuvables] = chargerPanier($pdo, $panier);

        // Produits supprimés du catalogue : on les retire du panier
        if (!empty($introuvables)) {

            foreach ($introuvables as $id) {
                unset($_SESSION['panier'][$id]);
            }

            $messageErreur =
                'Un produit de votre panier n’est plus disponible. ' .
                'Il a été retiré, veuillez vérifier votre commande.';
        }

        elseif (empty($produitsCommande) || $totalCommande <= 0) {
            header('Location: panier.php');
            exit;
        }

        else {
            foreach ($produitsCommande as $produit) {
                if ($produit['quantite'] > $produit['stock']) {
                    $messageErreur =
                        'Le stock de « ' . $produit['nom'] . ' » est insuffisant. ' .
                        'Quantité disponible : ' . $produit['stock'] . '.';
                    break;
                }
            }
        }
    }


    /* ---------- Enregistrement de la commande ---------- */

    if ($messageErreur === '') {

        try {

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO clients (nom, telephone, email, adresse)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$nom, $telephone, $email, $adresse]);
            $clientId = (int) $pdo->lastInsertId();

            $stmt = $pdo->prepare("
                INSERT INTO commandes (client_id, total, statut, mode_paiement)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$clientId, $totalCommande, 'En attente', 'whatsapp']);
            $commandeId = (int) $pdo->lastInsertId();

            $stmtDetail = $pdo->prepare("
                INSERT INTO commande_details (commande_id, produit_id, quantite, prix)
                VALUES (?, ?, ?, ?)
            ");

            foreach ($produitsCommande as $produit) {
                $stmtDetail->execute([
                    $commandeId,
                    $produit['id'],
                    $produit['quantite'],
                    $produit['prix'],
                ]);
            }

            $pdo->commit();


            /* ---------- Message WhatsApp ---------- */

            $lignesProduits = [];

            foreach ($produitsCommande as $produit) {
                $lignesProduits[] =
                    '• ' . $produit['nom'] .
                    ' — Qté : ' . $produit['quantite'] .
                    ' — ' . prixWhatsapp($produit['sous_total']);
            }

            $message  = "Bonjour GlowCare Beauty ! 🌸\n";
            $message .= "Je souhaite passer une commande sur votre boutique.\n";
            $message .= "🧾 Commande n° #" . $commandeId . "\n\n";

            $message .= "📦 MA COMMANDE\n";
            $message .= "━━━━━━━━━━━━━━\n";
            $message .= implode("\n", $lignesProduits) . "\n\n";

            $message .= "💰 Total des produits : " . prixWhatsapp($totalCommande) . "\n";
            $message .= "🚚 Frais de livraison : à confirmer\n";
            $message .= "💵 Total final : à confirmer\n\n";

            $message .= "👤 INFORMATIONS DU CLIENT\n";
            $message .= "• Nom : " . $nom . "\n";
            $message .= "• Téléphone : " . $telephone . "\n";
            $message .= "• Adresse : " . $adresse . "\n\n";

            $message .= "💳 MODE DE PAIEMENT\n";
            $message .= "Je souhaite discuter avec vous pour choisir le mode de paiement.\n\n";
            $message .= "Merci ! 😊";


            /* ---------- Nettoyage et redirection ---------- */

            unset($_SESSION['panier']);

            // Nouveau jeton : empêche de renvoyer le même formulaire
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header(
                'Location: https://wa.me/' . $numeroWhatsApp .
                '?text=' . rawurlencode($message)
            );
            exit;

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('GlowCare checkout WhatsApp error: ' . $e->getMessage());

            $messageErreur =
                'Une erreur est survenue pendant l’enregistrement de votre commande. ' .
                'Veuillez réessayer.';
        }
    }
}


/* =========================================================
   AFFICHAGE DU PANIER
========================================================= */

$panier = panierSession();

if (empty($panier)) {
    header('Location: panier.php');
    exit;
}

[$produitsPanier, $totalPanier, $introuvables] = chargerPanier($pdo, $panier);

// Produits supprimés du catalogue : on nettoie le panier
foreach ($introuvables as $id) {
    unset($_SESSION['panier'][$id]);
}

if (empty($produitsPanier)) {
    header('Location: panier.php');
    exit;
}

?>

<?php require_once __DIR__ . '/includes/header.php'; ?>


<div class="checkout-page">

    <div class="checkout-header">
        <span class="checkout-eyebrow">GLOWCARE BEAUTY</span>
        <h1>Finaliser ma commande</h1>
        <p>Complétez vos informations pour terminer votre commande.</p>
    </div>

    <?php if ($messageErreur !== ''): ?>
        <div class="checkout-error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span><?= e($messageErreur) ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="checkout.php" class="checkout-layout">

        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <div class="checkout-main">

            <!-- INFORMATIONS CLIENT -->
            <div class="checkout-card">

                <div class="checkout-card-header">
                    <div class="checkout-card-icon">
                        <i class="fa-solid fa-user"></i>
                    </div>
                    <div>
                        <h2>Vos informations</h2>
                        <p>Ces informations nous permettent de préparer votre commande.</p>
                    </div>
                </div>

                <div class="checkout-fields">

                    <div class="checkout-field">
                        <label for="nom">Nom complet</label>
                        <input type="text" id="nom" name="nom"
                               placeholder="Votre nom complet"
                               value="<?= e($_POST['nom'] ?? '') ?>"
                               autocomplete="name" required>
                    </div>

                    <div class="checkout-field">
                        <label for="telephone">Téléphone</label>
                        <input type="tel" id="telephone" name="telephone"
                               placeholder="77 000 00 00"
                               value="<?= e($_POST['telephone'] ?? '') ?>"
                               autocomplete="tel" required>
                    </div>

                    <div class="checkout-field">
                        <label for="email">Adresse email</label>
                        <input type="email" id="email" name="email"
                               placeholder="exemple@email.com"
                               value="<?= e($_POST['email'] ?? '') ?>"
                               autocomplete="email" required>
                    </div>

                    <div class="checkout-field checkout-field-full">
                        <label for="adresse">Adresse de livraison</label>
                        <textarea id="adresse" name="adresse" rows="4"
                                  placeholder="Quartier, rue, repère..."
                                  autocomplete="street-address"
                                  required><?= e($_POST['adresse'] ?? '') ?></textarea>
                    </div>

                </div>
            </div>


            <!-- COMMANDE VIA WHATSAPP -->
            <div class="checkout-card whatsapp-order-card">

                <div class="whatsapp-order-header">
                    <div class="whatsapp-order-icon">
                        <i class="fa-brands fa-whatsapp"></i>
                    </div>
                    <div class="whatsapp-order-heading">
                        <h2>Confirmation de commande</h2>
                        <p>Échangez directement avec notre équipe pour finaliser votre commande.</p>
                    </div>
                </div>

                <div class="whatsapp-order-content">

                    <div class="whatsapp-order-item">
                        <div class="whatsapp-order-item-icon"><i class="fa-solid fa-box-open"></i></div>
                        <div class="whatsapp-order-item-text">
                            <strong>Votre commande, en toute simplicité</strong>
                            <span>Vos produits, les quantités et le montant seront transmis dans votre message WhatsApp.</span>
                        </div>
                    </div>

                    <div class="whatsapp-order-item">
                        <div class="whatsapp-order-item-icon"><i class="fa-solid fa-wallet"></i></div>
                        <div class="whatsapp-order-item-text">
                            <strong>Un paiement à convenir ensemble</strong>
                            <span>Discutez avec le vendeur pour choisir votre mode de paiement et confirmer les frais de livraison.</span>
                        </div>
                    </div>

                    <div class="whatsapp-order-item">
                        <div class="whatsapp-order-item-icon"><i class="fa-solid fa-comments"></i></div>
                        <div class="whatsapp-order-item-text">
                            <strong>Un échange direct avec le vendeur</strong>
                            <span>Posez vos questions et confirmez les détails de votre commande directement sur WhatsApp.</span>
                        </div>
                    </div>

                </div>

                <div class="whatsapp-order-notice">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>Aucun paiement n'est effectué sur cette page. Le mode de paiement, les frais de livraison et le montant final seront confirmés avec le vendeur.</span>
                </div>

            </div>


            <!-- BOUTON WHATSAPP -->
            <button type="submit" name="action" value="whatsapp" class="whatsapp-order-submit">
                <i class="fa-brands fa-whatsapp"></i>
                <span>Commander sur WhatsApp</span>
                <i class="fa-solid fa-arrow-right whatsapp-order-arrow"></i>
            </button>

            <p class="whatsapp-order-footer">
                <i class="fa-solid fa-shield-halved"></i>
                Vos informations sont utilisées pour préparer votre commande.
            </p>

            <a href="panier.php" class="checkout-back">
                <i class="fa-solid fa-arrow-left"></i>
                Retour au panier
            </a>

        </div>


        <!-- RÉSUMÉ -->
        <aside class="checkout-summary">
            <div class="checkout-card summary-card">

                <div class="summary-title">
                    <h2>Votre commande</h2>
                    <span>
                        <?= count($produitsPanier) ?>
                        article<?= count($produitsPanier) > 1 ? 's' : '' ?>
                    </span>
                </div>

                <div class="summary-products">
                    <?php foreach ($produitsPanier as $produit): ?>
                        <div class="summary-product">

                            <div class="summary-product-image">
                                <?php if (!empty($produit['image'])): ?>
                                    <img src="assets/images/<?= e($produit['image']) ?>"
                                         alt="<?= e($produit['nom']) ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="summary-product-placeholder">
                                        <i class="fa-solid fa-image"></i>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="summary-product-info">
                                <strong><?= e($produit['nom']) ?></strong>
                                <span>
                                    <?= (int) $produit['quantite'] ?> × <?= formatPrix($produit['prix']) ?>
                                </span>
                            </div>

                            <strong class="summary-product-price">
                                <?= formatPrix($produit['sous_total']) ?>
                            </strong>

                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="summary-total">
                    <span>Total</span>
                    <strong><?= formatPrix($totalPanier) ?></strong>
                </div>

                <div class="summary-note">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>La livraison sera organisée après confirmation de votre commande.</span>
                </div>

            </div>
        </aside>

    </form>

</div>


<style>

/* ===== GÉNÉRAL ===== */

.checkout-page{
    max-width:1250px;
    margin:0 auto;
    padding:70px 30px 100px;
}

.checkout-header{
    text-align:center;
    margin-bottom:50px;
}

.checkout-eyebrow{
    display:block;
    margin-bottom:12px;
    color:#dc4e76;
    font-size:12px;
    font-weight:700;
    letter-spacing:2px;
}

.checkout-header h1{
    margin:0;
    color:#292929;
    font-size:38px;
    font-weight:700;
}

.checkout-header p{
    margin:12px auto 0;
    color:#777;
    font-size:15px;
}


/* ===== LAYOUT ===== */

.checkout-layout{
    display:grid;
    grid-template-columns:minmax(0,1fr) 390px;
    gap:30px;
    align-items:start;
}

.checkout-main,
.checkout-summary{
    min-width:0;
}


/* ===== CARTES ===== */

.checkout-card{
    background:#fff;
    border:1px solid #f0e4e8;
    border-radius:22px;
    padding:30px;
    box-shadow:0 12px 35px rgba(70,30,45,.06);
    margin-bottom:25px;
}

.checkout-card-header{
    display:flex;
    align-items:center;
    gap:15px;
    margin-bottom:28px;
}

.checkout-card-icon{
    width:48px;
    height:48px;
    flex:none;
    display:flex;
    align-items:center;
    justify-content:center;
    border-radius:14px;
    background:#fdf0f4;
    color:#dc4e76;
    font-size:19px;
}

.checkout-card-header h2{
    margin:0 0 4px;
    color:#2b2b2b;
    font-size:20px;
}

.checkout-card-header p{
    margin:0;
    color:#888;
    font-size:13px;
}


/* ===== CHAMPS ===== */

.checkout-fields{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:20px;
}

.checkout-field{
    display:flex;
    flex-direction:column;
    gap:8px;
}

.checkout-field-full{
    grid-column:1 / -1;
}

.checkout-field label{
    color:#333;
    font-size:13px;
    font-weight:600;
}

.checkout-field input,
.checkout-field textarea{
    width:100%;
    box-sizing:border-box;
    border:1px solid #eadfe3;
    border-radius:12px;
    padding:14px 15px;
    background:#fff;
    color:#333;
    font-family:inherit;
    font-size:14px;
    outline:none;
    transition:.2s ease;
}

.checkout-field textarea{
    resize:vertical;
    min-height:110px;
}

.checkout-field input:focus,
.checkout-field textarea:focus{
    border-color:#dc4e76;
    box-shadow:0 0 0 4px rgba(220,78,118,.08);
}


/* ===== COMMANDE VIA WHATSAPP ===== */

.whatsapp-order-card{
    padding:28px;
    border:1px solid #f0e2e7;
    border-radius:20px;
    background:#fff;
}

.whatsapp-order-header{
    display:flex;
    align-items:center;
    gap:16px;
    margin-bottom:28px;
}

.whatsapp-order-icon{
    width:58px;
    height:58px;
    flex-shrink:0;
    display:flex;
    align-items:center;
    justify-content:center;
    border-radius:16px;
    background:#e7f8ed;
    color:#20b85a;
    font-size:30px;
}

.whatsapp-order-heading{
    min-width:0;
}

.whatsapp-order-heading h2{
    margin:0 0 7px;
    color:#30252a;
    font-size:21px;
    font-weight:700;
}

.whatsapp-order-heading p{
    margin:0;
    color:#847980;
    font-size:14px;
    line-height:1.6;
}

.whatsapp-order-content{
    display:flex;
    flex-direction:column;
    gap:23px;
}

.whatsapp-order-item{
    display:flex;
    align-items:flex-start;
    gap:14px;
}

.whatsapp-order-item-icon{
    width:43px;
    height:43px;
    flex-shrink:0;
    display:flex;
    align-items:center;
    justify-content:center;
    border-radius:12px;
    background:#fff0f4;
    color:#dc4e76;
    font-size:18px;
}

.whatsapp-order-item-text{
    flex:1;
    min-width:0;
}

.whatsapp-order-item-text strong{
    display:block;
    margin-bottom:6px;
    color:#393036;
    font-size:14px;
    font-weight:700;
}

.whatsapp-order-item-text span{
    display:block;
    color:#857b80;
    font-size:13px;
    line-height:1.7;
}

.whatsapp-order-notice{
    display:flex;
    align-items:flex-start;
    gap:11px;
    margin-top:26px;
    padding:15px;
    border-radius:12px;
    background:#f8f7f8;
    color:#7b7377;
    font-size:13px;
    line-height:1.7;
}

.whatsapp-order-notice > i{
    flex-shrink:0;
    margin-top:3px;
    color:#dc4e76;
    font-size:17px;
}


/* ===== BOUTON WHATSAPP ===== */

.whatsapp-order-submit{
    position:relative;
    width:100%;
    min-height:58px;
    display:flex;
    align-items:center;
    justify-content:center;
    gap:12px;
    padding:15px 20px;
    border:none;
    border-radius:13px;
    background:#dc4e76;
    color:#fff;
    font-family:inherit;
    font-size:16px;
    font-weight:700;
    cursor:pointer;
    box-shadow:0 10px 25px rgba(220,78,118,.2);
    transition:background .25s ease, transform .25s ease, box-shadow .25s ease;
}

.whatsapp-order-submit > i:first-child{
    font-size:24px;
}

.whatsapp-order-arrow{
    position:absolute;
    right:20px;
    font-size:15px;
}

.whatsapp-order-submit:hover{
    background:#f22b63;
    box-shadow:0 12px 28px rgba(220,78,118,.3);
    transform:translateY(-2px);
}

.whatsapp-order-submit:active{
    transform:translateY(0);
}

.whatsapp-order-footer{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:7px;
    margin:14px 0 0;
    color:#8d8288;
    font-size:12px;
    line-height:1.6;
    text-align:center;
}

.whatsapp-order-footer i{
    color:#20a653;
}

.checkout-back{
    display:flex;
    justify-content:center;
    align-items:center;
    gap:7px;
    margin-top:18px;
    color:#777;
    font-size:13px;
    text-decoration:none;
}

.checkout-back:hover{
    color:#dc4e76;
}


/* ===== RÉSUMÉ ===== */

.summary-card{
    position:sticky;
    top:25px;
}

.summary-title{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:15px;
    padding-bottom:20px;
    border-bottom:1px solid #f0e6e9;
}

.summary-title h2{
    margin:0;
    color:#2b2b2b;
    font-size:20px;
}

.summary-title span{
    color:#999;
    font-size:12px;
}

.summary-products{
    display:flex;
    flex-direction:column;
}

.summary-product{
    display:flex;
    align-items:center;
    gap:12px;
    padding:16px 0;
    border-bottom:1px solid #f4edef;
}

.summary-product-image{
    width:62px;
    height:62px;
    flex:none;
    overflow:hidden;
    border-radius:12px;
    background:#faf5f7;
}

.summary-product-image img{
    width:100%;
    height:100%;
    object-fit:cover;
}

.summary-product-placeholder{
    width:100%;
    height:100%;
    display:flex;
    align-items:center;
    justify-content:center;
    color:#ccc;
}

.summary-product-info{
    flex:1;
    min-width:0;
}

.summary-product-info strong{
    display:block;
    overflow:hidden;
    color:#333;
    font-size:12px;
    line-height:1.4;
    text-overflow:ellipsis;
    white-space:nowrap;
}

.summary-product-info span{
    display:block;
    margin-top:4px;
    color:#999;
    font-size:11px;
}

.summary-product-price{
    flex:none;
    color:#333;
    font-size:12px;
}

.summary-total{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:15px;
    padding-top:22px;
}

.summary-total span{
    color:#555;
    font-size:14px;
}

.summary-total strong{
    color:#dc4e76;
    font-size:21px;
}

.summary-note{
    display:flex;
    gap:9px;
    margin-top:20px;
    padding-top:18px;
    border-top:1px solid #f0e6e9;
    color:#888;
    font-size:11px;
    line-height:1.5;
}

.summary-note i{
    color:#dc4e76;
    margin-top:2px;
}


/* ===== ERREUR ===== */

.checkout-error{
    display:flex;
    align-items:center;
    gap:10px;
    margin:0 auto 25px;
    max-width:850px;
    padding:15px 18px;
    border-radius:13px;
    background:#fff1f1;
    border:1px solid #ffd6d6;
    color:#c54848;
    font-size:13px;
}


/* ===== TABLETTE ===== */

@media(max-width:1000px){

    .checkout-layout{
        grid-template-columns:1fr;
    }

    .checkout-summary{
        order:-1;
    }

    .summary-card{
        position:static;
    }
}


/* ===== MOBILE ===== */

@media(max-width:650px){

    .checkout-page{
        padding:45px 15px 70px;
    }

    .checkout-header{
        margin-bottom:30px;
    }

    .checkout-header h1{
        font-size:29px;
    }

    .checkout-card{
        padding:22px 18px;
        border-radius:18px;
    }

    .checkout-fields{
        grid-template-columns:1fr;
        gap:16px;
    }

    .checkout-field-full{
        grid-column:auto;
    }

    .checkout-card-header{
        align-items:flex-start;
    }

    .checkout-card-header h2{
        font-size:18px;
    }

    .checkout-card-header p{
        font-size:12px;
    }

    .whatsapp-order-card{
        padding:21px 17px;
        border-radius:16px;
    }

    .whatsapp-order-header{
        gap:12px;
        margin-bottom:23px;
    }

    .whatsapp-order-icon{
        width:49px;
        height:49px;
        border-radius:13px;
        font-size:25px;
    }

    .whatsapp-order-heading h2{
        font-size:18px;
    }

    .whatsapp-order-heading p{
        font-size:13px;
    }

    .whatsapp-order-content{
        gap:20px;
    }

    .whatsapp-order-item{
        gap:11px;
    }

    .whatsapp-order-item-icon{
        width:38px;
        height:38px;
        font-size:16px;
    }

    .whatsapp-order-item-text strong{
        font-size:13px;
    }

    .whatsapp-order-item-text span{
        font-size:12px;
    }

    .whatsapp-order-notice{
        margin-top:22px;
        padding:13px;
        font-size:12px;
    }

    .whatsapp-order-submit{
        min-height:54px;
        gap:9px;
        padding:13px;
        font-size:14px;
    }

    .whatsapp-order-submit > i:first-child{
        font-size:22px;
    }

    .whatsapp-order-footer{
        font-size:11px;
    }
}


/* ===== PETIT MOBILE ===== */

@media(max-width:420px){

    .checkout-page{
        padding-left:12px;
        padding-right:12px;
    }

    .checkout-header h1{
        font-size:25px;
    }

    .checkout-card{
        padding:18px 15px;
    }

    .whatsapp-order-card{
        padding:17px 13px;
    }

    .whatsapp-order-header{
        align-items:flex-start;
    }

    .whatsapp-order-heading h2{
        font-size:16px;
    }

    .whatsapp-order-icon{
        width:43px;
        height:43px;
        font-size:22px;
    }

    .whatsapp-order-submit{
        font-size:13px;
    }

    .summary-product-image{
        width:54px;
        height:54px;
    }

    .summary-product-price{
        font-size:11px;
    }
}

</style>