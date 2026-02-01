<?php
include 'connexion_db.php';

// Étape 1: Récupérer toutes les équipes et préparer le tableau de classement
$classement = [];
$sql_equipes = "SELECT equipe_id, nom, logo_url FROM Equipes";
$result_equipes = $connexion->query($sql_equipes);
while($equipe = $result_equipes->fetch_assoc()) {
    $classement[$equipe['equipe_id']] = [
        'nom' => $equipe['nom'],
        'logo_url' => $equipe['logo_url'],
        'points' => 0,
        'joues' => 0,
        'victoires' => 0,
        'nuls' => 0,
        'defaites' => 0,
        'buts_pour' => 0,
        'buts_contre' => 0,
        'diff' => 0
    ];
}

// Étape 2: Récupérer tous les matchs terminés
$sql_matchs = "SELECT * FROM Matchs WHERE statut = 'Terminé'";
$result_matchs = $connexion->query($sql_matchs);

// Étape 3: Calculer les points et les stats pour chaque match
while($match = $result_matchs->fetch_assoc()) {
    $id_dom = $match['equipe_domicile_id'];
    $id_ext = $match['equipe_exterieur_id'];
    $score_dom = $match['score_domicile'];
    $score_ext = $match['score_exterieur'];

    // Mettre à jour les stats pour l'équipe à domicile
    $classement[$id_dom]['joues']++;
    $classement[$id_dom]['buts_pour'] += $score_dom;
    $classement[$id_dom]['buts_contre'] += $score_ext;
    
    // Mettre à jour les stats pour l'équipe à l'extérieur
    $classement[$id_ext]['joues']++;
    $classement[$id_ext]['buts_pour'] += $score_ext;
    $classement[$id_ext]['buts_contre'] += $score_dom;

    // Attribuer les points
    if ($score_dom > $score_ext) { // Victoire domicile
        $classement[$id_dom]['points'] += 3;
        $classement[$id_dom]['victoires']++;
        $classement[$id_ext]['defaites']++;
    } elseif ($score_dom < $score_ext) { // Victoire extérieur
        $classement[$id_ext]['points'] += 3;
        $classement[$id_ext]['victoires']++;
        $classement[$id_dom]['defaites']++;
    } else { // Match nul
        $classement[$id_dom]['points'] += 1;
        $classement[$id_ext]['points'] += 1;
        $classement[$id_dom]['nuls']++;
        $classement[$id_ext]['nuls']++;
    }
}

// Étape 4: Calculer la différence de buts et préparer le tableau final
$classement_final = [];
foreach ($classement as $team_id => $stats) {
    $stats['diff'] = $stats['buts_pour'] - $stats['buts_contre'];
    $classement_final[] = $stats;
}

// Étape 5: Trier le classement (le plus important !)
// D'abord par points (décroissant), puis par différence de buts (décroissant)
usort($classement_final, function($a, $b) {
    if ($b['points'] == $a['points']) {
        return $b['diff'] - $a['diff'];
    }
    return $b['points'] - $a['points'];
});


$connexion->close();
header('Content-Type: application/json');
echo json_encode($classement_final);
?>