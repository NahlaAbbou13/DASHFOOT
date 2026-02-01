<?php
include 'connexion_db.php';

$sql = "
    SELECT
        m.match_id,
        m.journee,
        m.date_heure,
        m.score_domicile,  /* <-- AJOUTER */
        m.score_exterieur, /* <-- AJOUTER */
        m.statut,          /* <-- AJOUTER */
        m.equipe_domicile_id,
        m.equipe_exterieur_id,
        eq_dom.nom AS equipe_domicile_nom,
        eq_dom.logo_url AS equipe_domicile_logo,
        eq_ext.nom AS equipe_exterieur_nom,
        eq_ext.logo_url AS equipe_exterieur_logo
    FROM
        matchs AS m
    JOIN
        equipes AS eq_dom ON m.equipe_domicile_id = eq_dom.equipe_id
    JOIN
        equipes AS eq_ext ON m.equipe_exterieur_id = eq_ext.equipe_id
    ORDER BY
        m.journee ASC, m.date_heure ASC;
";

$resultat = $connexion->query($sql);
$matchs = [];
if ($resultat) {
    while($ligne = $resultat->fetch_assoc()) {
        $matchs[] = $ligne;
    }
}
$connexion->close();
header('Content-Type: application/json');
echo json_encode($matchs);
?>