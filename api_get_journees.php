<?php
header('Content-Type: application/json');
include 'connexion_db.php';
$result = $connexion->query("SELECT DISTINCT journee FROM matchs ORDER BY journee ASC");
$journees = $result->fetch_all(MYSQLI_ASSOC);
echo json_encode($journees);
$connexion->close();
?>