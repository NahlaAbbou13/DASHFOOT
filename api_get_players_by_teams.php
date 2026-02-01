<?php
header('Content-Type: application/json');
include 'connexion_db.php';

$dom_id = isset($_GET['domicile_id']) ? intval($_GET['domicile_id']) : 0;
$ext_id = isset($_GET['exterieur_id']) ? intval($_GET['exterieur_id']) : 0;

$response = [
    'domicile_players' => [],
    'exterieur_players' => []
];

if ($dom_id > 0 && $ext_id > 0) {
    // Joueuses Domicile
    $sql1 = "SELECT joueuse_id, nom, prenom, position FROM joueuses WHERE equipe_id = $dom_id ORDER BY nom ASC";
    $res1 = $connexion->query($sql1);
    if ($res1) {
        while ($row = $res1->fetch_assoc()) { $response['domicile_players'][] = $row; }
    }

    // Joueuses Extérieur
    $sql2 = "SELECT joueuse_id, nom, prenom, position FROM joueuses WHERE equipe_id = $ext_id ORDER BY nom ASC";
    $res2 = $connexion->query($sql2);
    if ($res2) {
        while ($row = $res2->fetch_assoc()) { $response['exterieur_players'][] = $row; }
    }
}

$connexion->close();
echo json_encode($response);
?>