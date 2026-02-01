<?php
header('Content-Type: application/json');
include 'connexion_db.php';

// --- 1. Get data from the POST request ---
// We use $_POST because the form will send data using the POST method
$equipe_id = $_POST['equipe_id'] ?? 0;
$nom = $_POST['nom'] ?? '';
$prenom = $_POST['prenom'] ?? '';
$position = $_POST['position'] ?? '';

// --- 2. Basic Validation ---
if (empty($equipe_id) || empty($nom) || empty($prenom) || empty($position)) {
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'message' => 'Toutes les informations sont requises.']);
    exit;
}

try {
    // --- 3. Prepare and execute the INSERT query ---
    $sql = "INSERT INTO joueuses (nom, prenom, position, equipe_id) VALUES (?, ?, ?, ?)";
    $stmt = $connexion->prepare($sql);
    // 'sssi' means: string, string, string, integer
    $stmt->bind_param("sssi", $nom, $prenom, $position, $equipe_id);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Joueuse ajoutée avec succès !']);
    } else {
        throw new Exception("Erreur lors de l'insertion dans la base de données.");
    }
    
    $stmt->close();

} catch (Exception $e) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['success' => false, 'message' => 'Erreur du serveur : ' . $e->getMessage()]);
}

$connexion->close();
?>