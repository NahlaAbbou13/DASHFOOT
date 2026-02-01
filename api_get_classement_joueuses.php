<?php
header('Content-Type: application/json');
include 'connexion_db.php';

try {
    // Top Scorers Query
    $sql_buteuses = "
        SELECT 
            CONCAT(j.prenom, ' ', j.nom) as joueuse_nom, 
            e.nom as equipe_nom,
            COUNT(b.but_id) as total
        FROM buts b
        JOIN joueuses j ON b.buteuse_id = j.joueuse_id
        JOIN equipes e ON j.equipe_id = e.equipe_id
        GROUP BY b.buteuse_id
        ORDER BY total DESC";
    $result_buteuses = $connexion->query($sql_buteuses);
    $top_buteuses = $result_buteuses->fetch_all(MYSQLI_ASSOC);

    // Top Assisters Query
    $sql_passeuses = "
        SELECT 
            CONCAT(j.prenom, ' ', j.nom) as joueuse_nom, 
            e.nom as equipe_nom,
            COUNT(b.but_id) as total
        FROM buts b
        JOIN joueuses j ON b.passeuse_id = j.joueuse_id
        JOIN equipes e ON j.equipe_id = e.equipe_id
        WHERE b.passeuse_id IS NOT NULL AND b.passeuse_id != 0
        GROUP BY b.passeuse_id
        ORDER BY total DESC";
    $result_passeuses = $connexion->query($sql_passeuses);
    $top_passeuses = $result_passeuses->fetch_all(MYSQLI_ASSOC);

    echo json_encode([
        'buteuses' => $top_buteuses,
        'passeuses' => $top_passeuses
    ]);

} catch (Exception $e) { /* ... error handling ... */ }

$connexion->close();
?>