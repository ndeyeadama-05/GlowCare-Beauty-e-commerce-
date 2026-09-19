<?php

require_once __DIR__ . '/includes/bictorys.php';

try {

    $resultat = creerPaiementBictorys(
        1000,
        'TEST-GLOWCARE-' . time(),
        'https://carnival-bridged-paving.ngrok-free.dev/GlowCare-Beauty/paiement-succes.php',
        'https://carnival-bridged-paving.ngrok-free.dev/GlowCare-Beauty/paiement-erreur.php',
        [
            'nom' => 'Client Test',
            'telephone' => '+221770000000',
            'email' => 'test@glowcare.com'
        ]
    );

    echo '<h2>Réponse Bictorys</h2>';

    echo '<pre>';
    print_r($resultat);
    echo '</pre>';

} catch (Exception $e) {

    echo '<h2>Erreur</h2>';

    echo '<p>';
    echo htmlspecialchars($e->getMessage());
    echo '</p>';
}