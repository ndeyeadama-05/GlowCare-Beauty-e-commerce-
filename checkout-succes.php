```php
<?php

/* =========================================================
   CONNEXION + FONCTIONS
========================================================= */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';


/* =========================================================
   RÉCUPÉRATION DE LA COMMANDE
========================================================= */

$commandeId = (int) (
    $_GET['commande']
    ?? $_GET['order_id']
    ?? 0
);

$commande = null;

if ($commandeId > 0) {

    $stmt = $pdo->prepare(
        'SELECT
            c.*,
            p.statut AS statut_paiement,
            p.reference
         FROM commandes c
         LEFT JOIN paiements p
            ON p.commande_id = c.id
         WHERE c.id = :id
         LIMIT 1'
    );

    $stmt->execute([
        'id' => $commandeId
    ]);

    $commande = $stmt->fetch(PDO::FETCH_ASSOC);
}


/* =========================================================
   TITRE
========================================================= */

$pageTitle = 'Retour de paiement';


/* =========================================================
   HEADER
========================================================= */

require __DIR__ . '/includes/header.php';

?>

<div class="container section text-center payment-return-page">

    <?php if (!$commande): ?>

        <!-- =================================================
             COMMANDE INTROUVABLE
        ================================================== -->

        <div class="payment-return-card">

            <div class="payment-return-icon error">
                ❌
            </div>

            <h1>Commande introuvable</h1>

            <p class="payment-return-text">
                Nous n'avons pas retrouvé cette commande.
            </p>

            <a
                href="boutique.php"
                class="btn btn-primary payment-return-button"
            >
                Retour à la boutique
            </a>

        </div>


    <?php elseif ($commande['statut_paiement'] === 'Payée'): ?>

        <!-- =================================================
             PAIEMENT CONFIRMÉ
        ================================================== -->

        <div class="payment-return-card success">

            <div class="payment-return-icon success">
                ✓
            </div>

            <div class="alert alert-success">
                Paiement confirmé
            </div>

            <h1>Merci pour votre commande !</h1>

            <p class="payment-return-text">

                Votre paiement a bien été confirmé.

                <br><br>

                <strong>
                    Commande #<?= (int) $commande['id'] ?>
                </strong>

                <?php if (!empty($commande['reference'])): ?>

                    <br>

                    Référence :
                    <strong>
                        <?= e($commande['reference']) ?>
                    </strong>

                <?php endif; ?>

                <br>

                Total :
                <strong>
                    <?= formatPrix($commande['total']) ?>
                </strong>

            </p>

            <a
                href="boutique.php"
                class="btn btn-primary payment-return-button"
            >
                Continuer mes achats
            </a>

        </div>


    <?php else: ?>

        <!-- =================================================
             PAIEMENT EN ATTENTE
        ================================================== -->

        <div class="payment-return-card pending">

            <div class="payment-return-icon pending">
                ⏳
            </div>

            <div
                class="alert"
                style="
                    background:#FDF6E3;
                    color:var(--color-attente);
                    border:1px solid #F0E0B0;
                "
            >
                Paiement en cours de confirmation
            </div>

            <h1>Nous vérifions votre paiement</h1>

            <p class="payment-return-text">

                Votre commande
                <strong>
                    #<?= (int) $commande['id'] ?>
                </strong>
                a bien été enregistrée.

                <br><br>

                La confirmation finale du paiement peut prendre quelques
                instants pendant que nous recevons la validation de notre
                prestataire de paiement.

                <br><br>

                Vous recevrez une confirmation dès que le paiement sera validé.

            </p>

            <?php if (!empty($commande['reference'])): ?>

                <div class="payment-reference">

                    <span>Référence de paiement</span>

                    <strong>
                        <?= e($commande['reference']) ?>
                    </strong>

                </div>

            <?php endif; ?>

            <div class="payment-return-actions">

                <a
                    href="<?= e(
                        whatsappUrl(
                            'Bonjour, je souhaite avoir des nouvelles de ma commande #'
                            . $commande['id']
                        )
                    ) ?>"
                    target="_blank"
                    rel="noopener"
                    class="btn btn-outline"
                >
                    Suivre ma commande sur WhatsApp
                </a>

                <a
                    href="boutique.php"
                    class="btn btn-primary"
                >
                    Retour à la boutique
                </a>

            </div>

        </div>

    <?php endif; ?>

</div>


<?php

/* =========================================================
   FOOTER
========================================================= */

require __DIR__ . '/includes/footer.php';

?>
```
