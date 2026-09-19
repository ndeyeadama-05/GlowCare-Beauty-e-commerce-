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
    $numero = '221XXXXXXXXX';

    return 'https://wa.me/' . $numero
        . '?text=' . urlencode($message);
}