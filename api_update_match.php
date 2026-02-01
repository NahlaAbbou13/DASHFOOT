<?php
header('Content-Type: application/json');
include 'connexion_db.php';

// On récupère les données envoyées par la méthode POST
$match_id = $_POST['match_id'] ?? 0;
$date_heure = $_POST['date_heure'] ?? '';
// On peut ajouter d'autres champs plus tard, comme le stade
// $stade = $_POST['stade'] ?? '';

if (empty($match_id) || empty($date_heure)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données manquantes.']);
    exit;
}

try {
    // Requête préparée pour la sécurité
    $sql = "UPDATE matchs SET date_heure = ? WHERE match_id = ?";
    $stmt = $connexion->prepare($sql);
    $stmt->bind_param("si", $date_heure, $match_id);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Match mis à jour avec succès.']);
    } else {
        throw new Exception("Erreur lors de la mise à jour.");
    }
    
    $stmt->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur du serveur : ' . $e->getMessage()]);
}

$connexion->close();
?>