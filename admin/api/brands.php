<?php
require '../includes/db.php';
header('Content-Type: application/json');
header('Cache-Control: public, max-age=3600'); // cache 1h — brands rarely change

$brands = $db->query("
    SELECT \"MatchCode\" FROM suppliers
    WHERE \"MatchCode\" IS NOT NULL
    ORDER BY 1
")->fetchAll(PDO::FETCH_COLUMN);

echo json_encode($brands);
