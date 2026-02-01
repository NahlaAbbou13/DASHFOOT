<?php
// On inclut notre fichier de connexion à la base de données
include 'connexion_db.php';

// La requête SQL est plus complexe ici.
// On sélectionne les informations du match ET les noms des équipes.
// Pour cela, on doit "joindre" la table Matchs à la table Equipes deux fois.
$sql = "
    SELECT
        m.journee,
        m.date_heure,
        eq_dom.nom AS equipe_domicile_nom,
        eq_dom.logo_url AS equipe_domicile_logo,
        eq_ext.nom AS equipe_exterieur_nom,
        eq_ext.logo_url AS equipe_exterieur_logo
    FROM
        Matchs AS m
    JOIN
        Equipes AS eq_dom ON m.equipe_domicile_id = eq_dom.equipe_id
    JOIN
        Equipes AS eq_ext ON m.equipe_exterieur_id = eq_ext.equipe_id
    WHERE
        m.statut = 'À venir'
    ORDER BY
        m.date_heure ASC
    LIMIT 6;
";

$resultat = $connexion->query($sql);

$matchs = [];
if ($resultat && $resultat->num_rows > 0) {
    while($ligne = $resultat->fetch_assoc()) {
        $matchs[] = $ligne;
    }
}

$connexion->close();

// On renvoie les données au format JSON
header('Content-Type: application/json');
echo json_encode($matchs);
?>