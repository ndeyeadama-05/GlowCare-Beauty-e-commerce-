<?php

/* =========================================================
   WEBHOOK WAVE — GLOWCARE BEAUTY
========================================================= */

require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../config/database.php';


/* =========================================================
   REPONSE JSON
========================================================= */

header('Content-Type: application/json; charset=utf-8');


/* =========================================================
   UNIQUEMENT POST
========================================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée'
    ]);

    exit;
}


/* =========================================================
   RECUPERATION DU BODY BRUT
========================================================= */

$body = file_get_contents('php://input');

if (!$body) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Body vide'
    ]);

    exit;
}


/* =========================================================
   SIGNATURE WAVE
========================================================= */

$signature = $_SERVER['HTTP_WAVE_SIGNATURE'] ?? '';

$webhookSecret =
    $_ENV['WAVE_WEBHOOK_SECRET']
    ?? getenv('WAVE_WEBHOOK_SECRET')
    ?? '';

if (
    empty($signature) ||
    empty($webhookSecret)
) {

    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Signature ou secret manquant'
    ]);

    exit;
}


/* =========================================================
   FORMAT DE LA SIGNATURE
   Exemple :
   t=1667920421,v1=xxxxxxxx
========================================================= */

$parts = [];

foreach (explode(',', $signature) as $part) {

    $pair = explode('=', $part, 2);

    if (count($pair) === 2) {
        $parts[$pair[0]] = $pair[1];
    }
}


$timestamp = $parts['t'] ?? '';
$signatureReceived = $parts['v1'] ?? '';


if (
    empty($timestamp) ||
    empty($signatureReceived)
) {

    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Signature Wave invalide'
    ]);

    exit;
}


/* =========================================================
   CALCUL SIGNATURE
========================================================= */

$signedPayload =
    $timestamp . '.' . $body;

$signatureExpected =
    hash_hmac(
        'sha256',
        $signedPayload,
        $webhookSecret
    );


/* =========================================================
   COMPARAISON SECURISEE
========================================================= */

if (!hash_equals(
    $signatureExpected,
    $signatureReceived
)) {

    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Signature Wave incorrecte'
    ]);

    exit;
}


/* =========================================================
   VERIFICATION DU JSON
========================================================= */

$data = json_decode(
    $body,
    true
);

if (
    !is_array($data) ||
    json_last_error() !== JSON_ERROR_NONE
) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'JSON invalide'
    ]);

    exit;
}


/* =========================================================
   TYPE EVENEMENT
========================================================= */

$eventType = $data['type'] ?? '';



/* =========================================================
   EVENEMENT : PAIEMENT WAVE REUSSI
========================================================= */

if ($eventType === 'checkout.session.completed') {

    $checkout = $data['data'] ?? [];


    /* =====================================================
       INFORMATIONS CHECKOUT
    ===================================================== */

    $paymentStatus =
        $checkout['payment_status'] ?? '';

    $checkoutStatus =
        $checkout['checkout_status'] ?? '';

    $reference =
        $checkout['client_reference'] ?? '';

    $transactionId =
        $checkout['transaction_id'] ?? '';

    $amount =
        $checkout['amount'] ?? '';


    /* =====================================================
       VERIFICATION PAIEMENT
    ===================================================== */

    if (
        $paymentStatus !== 'succeeded' ||
        $checkoutStatus !== 'complete'
    ) {

        http_response_code(200);

        echo json_encode([
            'success' => true,
            'message' => 'Paiement non confirmé'
        ]);

        exit;
    }


    /* =====================================================
       VERIFICATION REFERENCE
    ===================================================== */

    if (empty($reference)) {

        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => 'Référence GlowCare absente'
        ]);

        exit;
    }


    try {

        /* =================================================
           RECHERCHE DU PAIEMENT
        ================================================= */

        $stmt = $pdo->prepare("
            SELECT
                id,
                commande_id,
                montant,
                methode,
                statut,
                reference
            FROM paiements
            WHERE reference = ?
            LIMIT 1
        ");

        $stmt->execute([
            $reference
        ]);

        $paiement =
            $stmt->fetch(PDO::FETCH_ASSOC);


        /* =================================================
           PAIEMENT INTROUVABLE
        ================================================= */

        if (!$paiement) {

            http_response_code(404);

            echo json_encode([
                'success' => false,
                'message' => 'Paiement GlowCare introuvable'
            ]);

            exit;
        }


        /* =================================================
           PROTECTION CONTRE LES DOUBLONS
        ================================================= */

        if ($paiement['statut'] === 'Payé') {

            http_response_code(200);

            echo json_encode([
                'success' => true,
                'message' => 'Paiement déjà confirmé'
            ]);

            exit;
        }


        /* =================================================
           VERIFICATION METHODE
        ================================================= */

        if ($paiement['methode'] !== 'wave') {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Méthode de paiement incorrecte'
            ]);

            exit;
        }


        /* =================================================
           VERIFICATION MONTANT
        ================================================= */

        $montantBase =
            (float)$paiement['montant'];

        $montantWave =
            (float)$amount;


        if (
            abs($montantBase - $montantWave) > 0.01
        ) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Montant du paiement incorrect'
            ]);

            exit;
        }


        /* =================================================
           TRANSACTION DB
        ================================================= */

        $pdo->beginTransaction();


        /* =================================================
           MISE A JOUR PAIEMENT
        ================================================= */

        $stmt = $pdo->prepare("
            UPDATE paiements
            SET
                statut = 'Payé',
                transaction_id = ?,
                date_paiement = NOW()
            WHERE id = ?
        ");

        $stmt->execute([
            $transactionId,
            $paiement['id']
        ]);


        /* =================================================
           MISE A JOUR COMMANDE
        ================================================= */

        $stmt = $pdo->prepare("
            UPDATE commandes
            SET statut = 'Payée'
            WHERE id = ?
        ");

        $stmt->execute([
            $paiement['commande_id']
        ]);


        /* =================================================
           VALIDATION
        ================================================= */

        $pdo->commit();


        /* =================================================
           REPONSE WAVE
        ================================================= */

        http_response_code(200);

        echo json_encode([
            'success' => true,
            'message' => 'Paiement confirmé',
            'commande_id' => $paiement['commande_id']
        ]);

        exit;


    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log(
            'GlowCare Wave Webhook Error: ' .
            $e->getMessage()
        );

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Erreur serveur'
        ]);

        exit;
    }
}


/* =========================================================
   AUTRES EVENEMENTS
========================================================= */

http_response_code(200);

echo json_encode([
    'success' => true,
    'message' => 'Evenement reçu',
    'type' => $eventType
]);

exit;