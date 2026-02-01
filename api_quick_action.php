<?php
// api_quick_action.php
include 'connexion_db.php';
$match_id = intval($_POST['match_id']);
$joueuse_id = intval($_POST['joueuse_id']);
$type = $_POST['type']; // jaune, rouge, but, passe
$minute = intval($_POST['minute']);

if($type == 'but') {
    $connexion->query("INSERT INTO buts (match_id, buteuse_id, minute) VALUES ($match_id, $joueuse_id, $minute)");
} elseif($type == 'jaune' || $type == 'rouge') {
    // Créer la table 'sanctions' si elle n'existe pas
    $connexion->query("INSERT INTO sanctions (match_id, joueuse_id, type_carton, minute) VALUES ($match_id, $joueuse_id, '$type', $minute)");
}
echo json_encode(['success' => true, 'message' => 'Enregistré à la minute ' . $minute]);
?>