<?php
// On inclut le fichier de connexion
include 'connexion_db.php';

// On prépare la requête SQL
$sql = "SELECT equipe_id, nom, logo_url, ville FROM Equipes";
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