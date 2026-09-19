<?php
require_once __DIR__ . '/includes/functions.php';

$commandeId = (int) ($_GET['commande'] ?? 0);

$pageTitle = 'Erreur de paiement';
require __DIR__ . '/includes/header.php';
?>

<div class="container section text-center" style="max-width: 600px;">
  <div class="alert alert-error">❌ Le paiement n'a pas pu être initié</div>
  <h1>Un problème est survenu</h1>
  <p style="color: var(--color-texte-muted); margin-top: 0.5rem;">
    <?php if ($commandeId): ?>
      Votre commande #<?= $commandeId ?> a bien été enregistrée, mais nous n'avons pas pu démarrer la
      transaction de paiement. Vous pouvez réessayer ou nous contacter directement.
    <?php else: ?>
      Une erreur est survenue pendant le paiement. Vous pouvez réessayer.
    <?php endif; ?>
  </p>

  <div style="display:flex; gap: 1rem; justify-content:center; margin-top: var(--space-md); flex-wrap: wrap;">
    <a href="checkout.php" class="btn btn-primary">Réessayer le paiement</a>
    <a href="<?= e(whatsappUrl('Bonjour, j\'ai rencontré un problème de paiement' . ($commandeId ? ' pour ma commande #' . $commandeId : '') . '.')) ?>" target="_blank" rel="noopener" class="btn btn-outline">
      Contacter le support
    </a>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
