<?php
header('Content-Type: application/json');
include 'connexion_db.php';

$match_id = isset($_GET['match_id']) ? intval($_GET['match_id']) : 0;
if (!$match_id) { 
    http_response_code(400);
    exit(json_encode(['error' => 'ID de match manquant.'])); 
}

try {
    // 1. Get match info (including status) and team IDs
    $stmt_match = $connexion->prepare("SELECT equipe_domicile_id, equipe_exterieur_id, statut, date_heure FROM matchs WHERE match_id = ?");
    $stmt_match->bind_param("i", $match_id);
    $stmt_match->execute();
    $match_info = $stmt_match->get_result()->fetch_assoc();
    $stmt_match->close();

    if (!$match_info) { 
        http_response_code(404);
        exit(json_encode(['error' => 'Match non trouvé.'])); 
    }

    // 2. Get players from the two teams involved
    $sql_joueuses = "SELECT joueuse_id, nom, prenom, equipe_id FROM joueuses WHERE equipe_id = ? OR equipe_id = ? ORDER BY nom ASC";
    $stmt_joueuses = $connexion->prepare($sql_joueuses);
    $stmt_joueuses->bind_param("ii", $match_info['equipe_domicile_id'], $match_info['equipe_exterieur_id']);
    $stmt_joueuses->execute();
    $joueuses = $stmt_joueuses->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_joueuses->close();

    // 3. Get already registered goals for this match
    $sql_buts = "
        SELECT 
            b.but_id,
            b.minute,
            CONCAT(buteuse.prenom, ' ', buteuse.nom) as buteuse_nom,
            CONCAT(passeuse.prenom, ' ', passeuse.nom) as passeuse_nom
        FROM buts b
        JOIN joueuses as buteuse ON b.buteuse_id = buteuse.joueuse_id
        LEFT JOIN joueuses as passeuse ON b.passeuse_id = passeuse.joueuse_id
        WHERE b.match_id = ?
        ORDER BY b.minute ASC
    ";
    $stmt_buts = $connexion->prepare($sql_buts);
    $stmt_buts->bind_param("i", $match_id);
    $stmt_buts->execute();
    $buts_enregistres = $stmt_buts->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_buts->close();
    
    // 4. Assemble all data into a single JSON response
    $response = [
        "match_info" => $match_info,
        "joueuses" => $joueuses,
        "buts_enregistres" => $buts_enregistres
    ];
    
    echo json_encode($response);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

$connexion->close();
?>