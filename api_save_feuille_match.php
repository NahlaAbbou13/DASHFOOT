<?php
header('Content-Type: application/json');
include 'connexion_db.php';

$match_id = intval($_POST['match_id']);
$joueuses = $_POST['joueuses'] ?? [];

try {
    // 1. On nettoie l'ancienne feuille pour ce match
    $connexion->query("DELETE FROM feuilles_match WHERE match_id = $match_id");

    // 2. On boucle sur les joueuses envoyées
    foreach ($joueuses as $joueuse_id => $data) {
        if ($data['statut'] !== 'absent') {
            $j_id = intval($joueuse_id);
            $statut = $connexion->real_escape_string($data['statut']);
            $min_in = !empty($data['in']) ? intval($data['in']) : "NULL";
            $min_out = !empty($data['out']) ? intval($data['out']) : "NULL";

            // On enregistre les détails
            $sql = "INSERT INTO feuilles_match (match_id, joueuse_id, statut, minute_entree, minute_sortie) 
                    VALUES ($match_id, $j_id, '$statut', $min_in, $min_out)";
            $connexion->query($sql);
        }
    }
    echo json_encode(['success' => true, 'message' => 'Feuille de match enregistrée !']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>