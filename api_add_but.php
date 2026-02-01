<?php
header('Content-Type: application/json');
include 'connexion_db.php';
// Data from POST request
$match_id = $_POST['match_id'] ?? 0;
$buteuse_id = $_POST['buteuse_id'] ?? 0;
$passeuse_id = $_POST['passeuse_id'] ?? null; // Can be null
$minute = $_POST['minute'] ?? 0;
// Basic validation
if (empty($match_id) || empty($buteuse_id) || empty($minute)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données manquantes.']);
    exit;
}
$sql = "INSERT INTO buts (match_id, buteuse_id, passeuse_id, minute) VALUES (?, ?, ?, ?)";
$stmt = $connexion->prepare($sql);
$stmt->bind_param("iiii", $match_id, $buteuse_id, $passeuse_id, $minute);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'But ajouté avec succès.']);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'ajout du but.']);
}
$stmt->close();
$connexion->close();
?>