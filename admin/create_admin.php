<?php

// Bootstrap script: creates the initial admin account.
// Refuses to run once an admin account already exists,
// so it cannot be used to (re)create accounts on a live site.

require_once __DIR__ . "/../config/database.php";

$username = "admin";
$email = "admin@example.com";
$password = "Admin@123456";

$stmt = $pdo->query("SELECT COUNT(*) FROM admin_users");

if ((int) $stmt->fetchColumn() > 0) {
    die("Es existiert bereits ein Admin-Konto. Dieses Skript wurde deaktiviert.");
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$sql = "INSERT INTO admin_users (username, email, password_hash)
        VALUES (:username, :email, :password_hash)";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ":username" => $username,
    ":email" => $email,
    ":password_hash" => $passwordHash
]);

echo "Admin account created successfully!";
