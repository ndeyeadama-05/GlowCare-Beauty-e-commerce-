<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$commandeId = (int) ($_GET['commande'] ?? $_GET['order_id'] ?? 0);
$commande = null;

if ($commandeId) {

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

    $commande = $stmt->fetch();
}

$pageTitle = 'Retour de paiement';

require __DIR__ . '/includes/header.php';
?>

<div class="container section text-center" style="max-width: 640px;">

    <?php if (!$commande): ?>

        <h1>
            Commande introuvable
        </h1>

        <p style="color: var(--color-texte-muted);">
            Nous n'avons pas retrouvé cette commande.
        </p>

        <a
            href="boutique.php"
            class="btn btn-primary"
            style="margin-top: var(--space-md);"
        >
            Retour à la boutique
        </a>


    <?php elseif ($commande['statut_paiement'] === 'Payée'): ?>

        <div class="alert alert-success">
            ✅ Paiement confirmé
        </div>

        <h1>
            Merci pour votre commande !
        </h1>

        <p
            style="
                color: var(--color-texte-muted);
                margin-top: 0.5rem;
            "
        >
            Commande #<?= $commande['id'] ?>

            — Référence
            <?= e($commande['reference']) ?>

            <br>

            Total :
            <?= formatPrix($commande['total']) ?>
        </p>

        <a
            href="boutique.php"
            class="btn btn-primary"
            style="margin-top: var(--space-md);"
        >
            Continuer mes achats
        </a>


    <?php else: ?>

        <div
            class="alert"
            style="
                background:#FDF6E3;
                color: var(--color-attente);
                border:1px solid #F0E0B0;
            "
        >
            ⏳ Paiement en cours de confirmation
        </div>

        <h1>
            Nous vérifions votre paiement
        </h1>

        <p
            style="
                color: var(--color-texte-muted);
                margin-top: 0.5rem;
            "
        >
            Votre commande #<?= $commande['id'] ?>
            a bien été enregistrée.

            La confirmation finale du paiement
            peut prendre quelques instants pendant que
            nous recevons la validation de notre prestataire
            de paiement.

            Vous recevrez une confirmation dès que le paiement
            sera validé.
        </p>

        <p style="margin-top: var(--space-md);">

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

        </p>

    <?php endif; ?>

</div>

<?php

require __DIR__ . '/includes/footer.php';

?>