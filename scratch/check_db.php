<?php
require_once __DIR__ . '/../includes/config.php';
$res = $pdo->query("DESCRIBE enrollments");
while($row = $res->fetch(PDO::FETCH_ASSOC)) {
    print_r($row);
}
$res = $pdo->query("DESCRIBE certificates");
while($row = $res->fetch(PDO::FETCH_ASSOC)) {
    print_r($row);
}
