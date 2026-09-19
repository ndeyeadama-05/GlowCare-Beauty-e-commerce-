```php
<?php

/* =========================================================
   FONCTIONS
========================================================= */

require_once __DIR__ . '/includes/functions.php';


/* =========================================================
   RÉCUPÉRATION DE LA COMMANDE
========================================================= */

$commandeId = (int) (
    $_GET['commande']
    ?? $_GET['order_id']
    ?? 0
);


/* =========================================================
   TITRE
========================================================= */

$pageTitle = 'Erreur de paiement';


/* =========================================================
   HEADER
========================================================= */

require __DIR__ . '/includes/header.php';

?>

<div class="container section text-center payment-error-page">

    <div class="payment-error-card">

        <!-- =================================================
             ICÔNE
        ================================================== -->

        <div class="payment-return-icon error">
            ❌
        </div>


        <!-- =================================================
             MESSAGE PRINCIPAL
        ================================================== -->

        <div class="alert alert-error">
            Le paiement n'a pas pu être initié
        </div>

        <h1>
            Un problème est survenu
        </h1>


        <!-- =================================================
             MESSAGE
        ================================================== -->

        <p class="payment-return-text">

            <?php if ($commandeId): ?>

                Votre commande
                <strong>
                    #<?= $commandeId ?>
                </strong>
                a bien été enregistrée, mais nous n'avons pas pu démarrer
                la transaction de paiement.

                <br><br>

                Vous pouvez réessayer le paiement ou nous contacter
                directement.

            <?php else: ?>

                Une erreur est survenue pendant le paiement.

                <br><br>

                Vous pouvez réessayer ou contacter notre support.

            <?php endif; ?>

        </p>


        <!-- =================================================
             ACTIONS
        ================================================== -->

        <div class="payment-return-actions">

            <a
                href="checkout.php"
                class="btn btn-primary"
            >
                Réessayer le paiement
            </a>


            <a
                href="<?= e(
                    whatsappUrl(
                        'Bonjour, j\'ai rencontré un problème de paiement'
                        . (
                            $commandeId
                                ? ' pour ma commande #' . $commandeId
                                : ''
                        )
                        . '.'
                    )
                ) ?>"
                target="_blank"
                rel="noopener"
                class="btn btn-outline"
            >
                Contacter le support
            </a>

        </div>

    </div>

</div>


<?php

/* =========================================================
   FOOTER
========================================================= */

require __DIR__ . '/includes/footer.php';

?>
```
