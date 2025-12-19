<?php
/**
 * This script generates the proper password hash for the admin user
 * Run this file once to get the hash, then copy it to setup_database.sql
 */

$password = 'Admin@2025';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Password Hash for 'Admin@2025':\n";
echo $hash . "\n\n";

echo "Copy this hash and update the INSERT statement in setup_database.sql\n";
echo "Then run the SQL script to create the database and admin user.\n\n";

echo "Default Admin Credentials:\n";
echo "Email: admin@viros.com\n";
echo "Password: Admin@2025\n";
?>
