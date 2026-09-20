<?php

/* =========================================================
   ÉCHAPPEMENT HTML
========================================================= */

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/* =========================================================
   FORMATAGE DU PRIX
========================================================= */

function formatPrix($prix)
{
    return number_format(
        (float) $prix,
        0,
        ',',
        ' '
    ) . ' FCFA';
}


/* =========================================================
   LIEN WHATSAPP
========================================================= */

function whatsappUrl($message)
{
    // Numéro WhatsApp GlowCare Beauty
    $numero = '221783369605';

    return 'https://wa.me/' . $numero
        . '?text=' . urlencode($message);
}