<?php
// database connection stuff - dont edit! i spend 2 hours fixing this
$h = 'localhost';
$u = 'root';
$p = '';
$d = 'danasiswa';

try {
    // Create connection
    $pdo = new PDO("mysql:host=$h;dbname=$d", $u, $p);
    // Set error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // Stop execution on failure
    die("Database Connection Failed: " . $e->getMessage());
}
?>
