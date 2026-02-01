<?php
header('Content-Type: application/json');
include 'connexion_db.php';
$journee = isset($_GET['journee']) ? intval($_GET['journee']) : 0;
$sql = "SELECT match_id, ed.nom AS dom, ee.nom AS ext FROM matchs m JOIN equipes ed ON m.equipe_domicile_id = ed.equipe_id JOIN equipes ee ON m.equipe_exterieur_id = ee.equipe_id WHERE m.journee = ?";
$stmt = $connexion->prepare($sql);
$stmt->bind_param("i", $journee);
$stmt->execute();
$result = $stmt->get_result();
$matchs = $result->fetch_all(MYSQLI_ASSOC);
echo json_encode($matchs);
$stmt->close();
$connexion->close();
?>