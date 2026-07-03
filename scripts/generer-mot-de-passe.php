<?php


if (php_sapi_name() !== 'cli' && !isset($_GET['secret_token'])) {
    
    die('Accès refusé.');
}

$password = 'Admin1234!'; 

$hash = password_hash($password, PASSWORD_BCRYPT);

echo "Mot de passe en clair : $password\n";
echo "<br>";
echo "Hash généré : $hash\n";
echo "<br>";
echo "Utilisez ce hash dans le fichier sql/schema.sql\n";
