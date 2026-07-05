<?php
// api/check_certs_raw.php
require_once __DIR__ . '/../includes/config.php';
try {
    $certs = $pdo->query("SELECT * FROM certificates")->fetchAll(PDO::FETCH_ASSOC);
    echo "Total: " . count($certs) . "\n";
    foreach($certs as $c) {
        print_r($c);
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
