<?php
// Central DB connection
try {
    $conn = new PDO("sqlite:" . __DIR__ . "/../nutrition_store.db");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}
?>
