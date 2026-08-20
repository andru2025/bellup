<?php
$pdo = new PDO('sqlite:c:/wamp64/www/cm/comanda.db');
$q = $pdo->query("PRAGMA table_info(preparation_stations)");
print_r($q->fetchAll(PDO::FETCH_ASSOC));
