<?php
// Include your database connection file
include 'connexion_db.php';

// Set the header to indicate plain text is being returned
header('Content-Type: text/plain; charset=utf-8');

// --- 1. Get and Validate the Match ID ---
// Ensure the match_id is provided in the URL and is a valid number
if (!isset($_GET['match_id']) || !is_numeric($_GET['match_id'])) {
    http_response_code(400); // Bad Request
    exit("Erreur : ID de match manquant ou invalide.");
}
$match_id_a_mettre_a_jour = intval($_GET['match_id']);

try {
    // --- 2. Get the Home and Away Team IDs for the selected match ---
    $sql_equipes = "SELECT equipe_domicile_id, equipe_exterieur_id FROM matchs WHERE match_id = ?";
    $stmt_equipes = $connexion->prepare($sql_equipes);
    $stmt_equipes->bind_param("i", $match_id_a_mettre_a_jour);
    $stmt_equipes->execute();
    $match_info = $stmt_equipes->get_result()->fetch_assoc();
    $stmt_equipes->close();

    if (!$match_info) {
        throw new Exception("Match non trouvé.");
    }
    
    $dom_id = $match_info['equipe_domicile_id'];
    $ext_id = $match_info['equipe_exterieur_id'];

    // --- 3. Count the goals for the Home Team ---
    // This query joins 'buts' with 'joueuses' to ensure the goal was scored by a player on the home team
    $sql_buts_dom = "SELECT COUNT(b.but_id) as total_buts FROM buts b JOIN joueuses j ON b.buteuse_id = j.joueuse_id WHERE b.match_id = ? AND j.equipe_id = ?";
    $stmt_buts_dom = $connexion->prepare($sql_buts_dom);
    $stmt_buts_dom->bind_param("ii", $match_id_a_mettre_a_jour, $dom_id);
    $stmt_buts_dom->execute();
    $score_domicile = $stmt_buts_dom->get_result()->fetch_assoc()['total_buts'];
    $stmt_buts_dom->close();
    
    // --- 4. Count the goals for the Away Team ---
    $sql_buts_ext = "SELECT COUNT(b.but_id) as total_buts FROM buts b JOIN joueuses j ON b.buteuse_id = j.joueuse_id WHERE b.match_id = ? AND j.equipe_id = ?";
    $stmt_buts_ext = $connexion->prepare($sql_buts_ext);
    $stmt_buts_ext->bind_param("ii", $match_id_a_mettre_a_jour, $ext_id);
    $stmt_buts_ext->execute();
    $score_exterieur = $stmt_buts_ext->get_result()->fetch_assoc()['total_buts'];
    $stmt_buts_ext->close();

    // --- 5. Update the 'matchs' table with the calculated scores and set the status to 'Terminé' ---
    $sql_update = "UPDATE matchs SET score_domicile = ?, score_exterieur = ?, statut = 'Terminé' WHERE match_id = ?";
    $stmt_update = $connexion->prepare($sql_update);
    // The parameters are: score_domicile (integer), score_exterieur (integer), match_id (integer)
    $stmt_update->bind_param("iii", $score_domicile, $score_exterieur, $match_id_a_mettre_a_jour);
    $stmt_update->execute();
    
    if ($stmt_update->affected_rows > 0) {
        echo "Succès ! Le score du match a été mis à jour à $score_domicile - $score_exterieur et le statut est 'Terminé'.";
    } else {
        echo "Le score est déjà à jour ($score_domicile - $score_exterieur).";
    }
    $stmt_update->close();

} catch (Exception $e) {
    http_response_code(500); // Internal Server Error
    echo "Erreur : " . $e->getMessage();
}

$connexion->close();
?>