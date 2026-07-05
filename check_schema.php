<?php
require_once __DIR__ . '/includes/config.php';
$stmt = $pdo->query("DESC categories");
while($row = $stmt->fetch()) {
    print_r($row);
}
