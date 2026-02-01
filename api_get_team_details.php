<?php
header('Content-Type: application/json');
include 'connexion_db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => "ID d'équipe manquant ou invalide."]);
    exit;
}

$equipe_id = intval($_GET['id']);

try {
    // --- 1. Get Basic Team Info ---
    $stmt_info = $connexion->prepare("SELECT equipe_id as id, nom, logo_url FROM equipes WHERE equipe_id = ?");
    $stmt_info->bind_param("i", $equipe_id);
    $stmt_info->execute();
    $team_info = $stmt_info->get_result()->fetch_assoc();
    $stmt_info->close();

    if (!$team_info) {
        http_response_code(404);
        echo json_encode(['error' => "Équipe non trouvée."]);
        exit;
    }

    // --- 2. Get Full Season Matches & Calculate Stats ---
    $stats = ['victoires' => 0, 'nuls' => 0, 'defaites' => 0, 'joues' => 0, 'buts_marques' => 0, 'buts_encaisses' => 0, 'points' => 0];
    $all_matches = [];
    $goal_timing = [
        'marques' => ['0-15' => 0, '16-30' => 0, '31-45' => 0, '46-60' => 0, '61-75' => 0, '76+' => 0],
        'encaisses' => ['0-15' => 0, '16-30' => 0, '31-45' => 0, '46-60' => 0, '61-75' => 0, '76+' => 0]
    ];

    $sql_matchs = "SELECT m.match_id, m.equipe_domicile_id, m.equipe_exterieur_id, m.score_domicile, m.score_exterieur, m.date_heure, ed.nom AS dom_nom, ee.nom AS ext_nom FROM matchs m JOIN equipes ed ON m.equipe_domicile_id = ed.equipe_id JOIN equipes ee ON m.equipe_exterieur_id = ee.equipe_id WHERE (m.equipe_domicile_id = ? OR m.equipe_exterieur_id = ?) AND m.statut = 'Terminé' ORDER BY m.date_heure DESC";
    $stmt_matchs = $connexion->prepare($sql_matchs);
    $stmt_matchs->bind_param("ii", $equipe_id, $equipe_id);
    $stmt_matchs->execute();
    $matchs_result = $stmt_matchs->get_result();

    while ($match = $matchs_result->fetch_assoc()) {
        $all_matches[] = $match;
        $stats['joues']++;
        
        $is_domicile = ($match['equipe_domicile_id'] == $equipe_id);
        $score_equipe = $is_domicile ? $match['score_domicile'] : $match['score_exterieur'];
        $score_adversaire = $is_domicile ? $match['score_exterieur'] : $match['score_domicile'];

        $stats['buts_marques'] += $score_equipe;
        $stats['buts_encaisses'] += $score_adversaire;

        if ($score_equipe > $score_adversaire) { $stats['victoires']++; $stats['points'] += 3; } 
        elseif ($score_equipe < $score_adversaire) { $stats['defaites']++; } 
        else { $stats['nuls']++; $stats['points'] += 1; }
        
        // --- Calculate Goal Timing ---
        $sql_buts = "SELECT b.minute, j.equipe_id FROM buts b JOIN joueuses j ON b.buteuse_id = j.joueuse_id WHERE b.match_id = ?";
        $stmt_buts = $connexion->prepare($sql_buts);
        $stmt_buts->bind_param("i", $match['match_id']);
        $stmt_buts->execute();
        $buts_result = $stmt_buts->get_result();
        while($but = $buts_result->fetch_assoc()) {
            $type = ($but['equipe_id'] == $equipe_id) ? 'marques' : 'encaisses';
            if ($but['minute'] <= 15) $goal_timing[$type]['0-15']++;
            elseif ($but['minute'] <= 30) $goal_timing[$type]['16-30']++;
            elseif ($but['minute'] <= 45) $goal_timing[$type]['31-45']++;
            elseif ($but['minute'] <= 60) $goal_timing[$type]['46-60']++;
            elseif ($but['minute'] <= 75) $goal_timing[$type]['61-75']++;
            else $goal_timing[$type]['76+']++;
        }
        $stmt_buts->close();
    }
    $stmt_matchs->close();
    $stats['diff'] = $stats['buts_marques'] - $stats['buts_encaisses'];

    // --- 3. Get Last 5 Matches for Form ---
    $forme = [];
    $matches_for_form = array_slice($all_matches, 0, 5);
    foreach ($matches_for_form as $match) {
        $is_domicile = ($match['equipe_domicile_id'] == $equipe_id);
        $score_equipe = $is_domicile ? $match['score_domicile'] : $match['score_exterieur'];
        $score_adversaire = $is_domicile ? $match['score_exterieur'] : $match['score_domicile'];
        if ($score_equipe > $score_adversaire) $forme[] = 'V';
        elseif ($score_equipe < $score_adversaire) $forme[] = 'D';
        else $forme[] = 'N';
    }
    while(count($forme) < 5) { $forme[] = '?'; }

    // --- 4. Get Top Scorers & Assisters ---
    $sql_buteuses = "SELECT CONCAT(j.prenom, ' ', j.nom) as nom, COUNT(b.but_id) as buts FROM buts b JOIN joueuses j ON b.buteuse_id = j.joueuse_id WHERE j.equipe_id = ? GROUP BY b.buteuse_id ORDER BY buts DESC LIMIT 5";
    $stmt_buteuses = $connexion->prepare($sql_buteuses);
    $stmt_buteuses->bind_param("i", $equipe_id);
    $stmt_buteuses->execute();
    $top_buteuses = $stmt_buteuses->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_buteuses->close();

    $sql_passeuses = "SELECT CONCAT(j.prenom, ' ', j.nom) as nom, COUNT(b.but_id) as passes FROM buts b JOIN joueuses j ON b.passeuse_id = j.joueuse_id WHERE j.equipe_id = ? AND b.passeuse_id IS NOT NULL AND b.passeuse_id != 0 GROUP BY b.passeuse_id ORDER BY passes DESC LIMIT 5";
    $stmt_passeuses = $connexion->prepare($sql_passeuses);
    $stmt_passeuses->bind_param("i", $equipe_id);
    $stmt_passeuses->execute();
    $top_passeuses = $stmt_passeuses->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_passeuses->close();
    
    // --- 5. Assemble the Final JSON ---
    $response = [
        'team_info' => $team_info,
        'stats' => $stats,
        'forme' => $forme,
        'season_results' => $all_matches,
        'top_buteuses' => $top_buteuses,
        'top_passeuses' => $top_passeuses,
        'goal_timing' => $goal_timing
    ];

    echo json_encode($response);

} catch (Exception $e) { /* ... error handling ... */ }
$connexion->close();
?>