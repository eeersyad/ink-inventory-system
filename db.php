<?php

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

$config = require __DIR__ . '/config.php';
$dbConfig = $config['db'];

$host     = $dbConfig['host'];
$dbname   = $dbConfig['dbname'];
$username = $dbConfig['username'];
$password = $dbConfig['password'];

try{
    $pdo=new PDO("mysql:host=$host;dbname=$dbname",$username,$password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
}
catch(PDOException $e){
    die("Database connection failed: " . $e->getMessage());
}

?>