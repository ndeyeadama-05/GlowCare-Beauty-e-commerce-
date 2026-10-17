
<?php

require_once __DIR__ . '/config/database.php';

$nom = 'Administrateur';
$email = 'admin@glowcare.com';
$motDePasse = 'admin2026';

$hash = password_hash($motDePasse, PASSWORD_DEFAULT);

$sql = "INSERT INTO administrateurs
        (nom, email, mot_de_passe)
        VALUES (:nom, :email, :mot_de_passe)";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':nom' => $nom,
    ':email' => $email,
    ':mot_de_passe' => $hash
]);

echo 'Administrateur créé avec succès.';
