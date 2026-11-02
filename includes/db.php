<?php
date_default_timezone_set('Africa/Johannesburg');

$host = "localhost";
$db = "event_manager";
$user = "root";
$pass = "lsmlebopa";

try {
    $conn = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    exit("Connection failed." .$e->getMessage());
}


?>