<?php
header('Content-Type: application/json');
include 'connexion_db.php';

// We expect a POST request with the 'but_id'
$but_id = $_POST['but_id'] ?? 0;

if (empty($but_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID du but manquant.']);
    exit;
}

try {
    $sql = "DELETE FROM buts WHERE but_id = ?";
    $stmt = $connexion->prepare($sql);
    $stmt->bind_param("i", $but_id);

    if ($stmt->execute()) {
        // Check if a row was actually deleted
        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'But supprimé avec succès.']);
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'But non trouvé.']);
        }
    } else {
        throw new Exception("Erreur lors de la suppression.");
    }
    
    $stmt->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur du serveur : ' . $e->getMessage()]);
}

$connexion->close();
?>