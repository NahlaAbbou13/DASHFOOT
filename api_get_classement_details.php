<?php
header('Content-Type: application/json');
include 'connexion_db.php';

try {
    // Étape 1: Initialiser le tableau de statistiques (inchangé)
    $standings = [];
    $equipes_result = $connexion->query("SELECT equipe_id, nom, logo_url FROM Equipes");
    while ($equipe = $equipes_result->fetch_assoc()) {
        $standings[$equipe['equipe_id']] = [
            'nom' => $equipe['nom'],
            'logo_url' => $equipe['logo_url'],
            'points' => 0, 'joues' => 0, 'victoires' => 0, 'nuls' => 0, 'defaites' => 0,
            'buts_marques' => 0, 'buts_encaisses' => 0, 'buts_marques_domicile' => 0,
            'buts_marques_exterieur' => 0,
            'forme' => [] // NOUVEAU: Initialiser le tableau pour la forme
        ];
    }

    // Étape 2: Calculer les statistiques de base (inchangé)
    $matchs_sql = "SELECT equipe_domicile_id, equipe_exterieur_id, score_domicile, score_exterieur 
                   FROM Matchs WHERE statut = 'Terminé'";
    $matchs_result = $connexion->query($matchs_sql);

    if ($matchs_result->num_rows > 0) {
        while ($match = $matchs_result->fetch_assoc()) {
            // ... (toute la logique de calcul des points, victoires, etc. reste la même)
            $dom_id = $match['equipe_domicile_id']; $ext_id = $match['equipe_exterieur_id'];
            $score_dom = $match['score_domicile']; $score_ext = $match['score_exterieur'];
            $standings[$dom_id]['joues']++; $standings[$dom_id]['buts_marques'] += $score_dom;
            $standings[$dom_id]['buts_encaisses'] += $score_ext; $standings[$dom_id]['buts_marques_domicile'] += $score_dom;
            $standings[$ext_id]['joues']++; $standings[$ext_id]['buts_marques'] += $score_ext;
            $standings[$ext_id]['buts_encaisses'] += $score_dom; $standings[$ext_id]['buts_marques_exterieur'] += $score_ext;
            if ($score_dom > $score_ext) { $standings[$dom_id]['points'] += 3; $standings[$dom_id]['victoires']++; $standings[$ext_id]['defaites']++; } 
            elseif ($score_ext > $score_dom) { $standings[$ext_id]['points'] += 3; $standings[$ext_id]['victoires']++; $standings[$dom_id]['defaites']++; } 
            else { $standings[$dom_id]['points'] += 1; $standings[$ext_id]['points'] += 1; $standings[$dom_id]['nuls']++; $standings[$ext_id]['nuls']++; }
        }
    }

    // Étape 3: NOUVEAU - Calculer la forme pour chaque équipe
    foreach ($standings as $equipe_id => &$stats) {
        $forme_sql = "SELECT equipe_domicile_id, score_domicile, score_exterieur
                      FROM Matchs
                      WHERE (equipe_domicile_id = ? OR equipe_exterieur_id = ?) AND statut = 'Terminé'
                      ORDER BY date_heure DESC
                      LIMIT 5";
        
        $stmt = $connexion->prepare($forme_sql);
        $stmt->bind_param("ii", $equipe_id, $equipe_id);
        $stmt->execute();
        $forme_result = $stmt->get_result();
        
        $forme_array = [];
        while ($match_forme = $forme_result->fetch_assoc()) {
            $is_domicile = ($match_forme['equipe_domicile_id'] == $equipe_id);
            $score_equipe = $is_domicile ? $match_forme['score_domicile'] : $match_forme['score_exterieur'];
            $score_adversaire = $is_domicile ? $match_forme['score_exterieur'] : $match_forme['score_domicile'];

            if ($score_equipe > $score_adversaire) {
                $forme_array[] = 'V'; // Victoire
            } elseif ($score_equipe < $score_adversaire) {
                $forme_array[] = 'D'; // Défaite
            } else {
                $forme_array[] = 'N'; // Nul
            }
        }
        $stmt->close();
        
        // On s'assure d'avoir 5 éléments, en complétant avec '?'
        while (count($forme_array) < 5) {
            $forme_array[] = '?';
        }
        
        $stats['forme'] = $forme_array; // On assigne le résultat
    }
    unset($stats);


    // Étape 4: Calculer la différence de buts (inchangé)
    foreach ($standings as &$stats) {
        $stats['diff'] = $stats['buts_marques'] - $stats['buts_encaisses'];
    }
    unset($stats);

    // Étape 5: Trier le classement (inchangé)
    usort($standings, function($a, $b) {
        if ($a['points'] != $b['points']) return $b['points'] <=> $a['points'];
        if ($a['diff'] != $b['diff']) return $b['diff'] <=> $a['diff'];
        return $b['buts_marques'] <=> $a['buts_marques'];
    });

    echo json_encode(array_values($standings));

} catch (Exception $e) { /* ... gestion d'erreur ... */ }

$connexion->close();
?>