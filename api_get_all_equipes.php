<?php
// On inclut le fichier de connexion
include 'connexion_db.php';

// Requête mise à jour : on renomme "equipe_id" en "id" et on trie par nom
$sql = "SELECT equipe_id AS id, nom, logo_url, ville FROM Equipes ORDER BY nom ASC";
$resultat = $connexion->query($sql);

$equipes = [];
if ($resultat->num_rows > 0) {
    // On boucle sur chaque ligne de résultat
    while($ligne = $resultat->fetch_assoc()) {
        $equipes[] = $ligne;
    }
}

// On ferme la connexion
$connexion->close();

// On convertit le tableau PHP en JSON et on l'affiche
header('Content-Type: application/json');
echo json_encode($equipes);
?>