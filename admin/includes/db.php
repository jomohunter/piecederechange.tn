<?php
$db = new PDO(
    'pgsql:host=127.0.0.1;port=5432;dbname=tecdoc_db',
    null,
    null,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);
