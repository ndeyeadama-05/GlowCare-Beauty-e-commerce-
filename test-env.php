<?php

require_once __DIR__ . '/config/env.php';

echo "Mode : " . $_ENV['BICTORYS_MODE'] . "<br>";
echo "API : " . $_ENV['BICTORYS_API_URL'] . "<br>";
echo "Clé publique chargée : ";

if (!empty($_ENV['BICTORYS_API_KEY'])) {
    echo "OUI";
} else {
    echo "NON";
}