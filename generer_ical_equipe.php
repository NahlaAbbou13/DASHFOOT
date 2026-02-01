<?php
// On s'assure qu'un ID d'équipe est fourni
if (!isset($_GET['equipe_id']) || empty($_GET['equipe_id'])) {
    http_response_code(400);
    echo "ID de l'équipe manquant.";
    exit;
}

// On inclut votre fichier de connexion habituel
include 'connexion_db.php';

$equipe_id = intval($_GET['equipe_id']);

try {
    // Récupérer le nom de l'équipe et tous ses matchs
    // La requête est la même, mais l'exécution change
    $sql = "
        SELECT 
            m.match_id, m.date_heure,
            ed.nom AS equipe_domicile_nom,
            ee.nom AS equipe_exterieur_nom,
            (SELECT nom FROM Equipes WHERE equipe_id = ?) AS nom_equipe_selectionnee
        FROM Matchs AS m
        JOIN Equipes AS ed ON m.equipe_domicile_id = ed.equipe_id
        JOIN Equipes AS ee ON m.equipe_exterieur_id = ee.equipe_id
        WHERE m.equipe_domicile_id = ? OR m.equipe_exterieur_id = ?
        ORDER BY m.date_heure ASC
    ";
    
    // Utilisation de la méthode de préparation MySQLi avec la variable $connexion
    $stmt = $connexion->prepare($sql);
    $stmt->bind_param("iii", $equipe_id, $equipe_id, $equipe_id); // "iii" car il y a 3 entiers (?) dans la requête
    $stmt->execute();
    $result = $stmt->get_result();
    
    $matchs = [];
    while($row = $result->fetch_assoc()) {
        $matchs[] = $row;
    }
    
    $stmt->close();
    
    if (empty($matchs)) {
        echo "Aucun match trouvé pour cette équipe.";
        $connexion->close();
        exit;
    }

    $nom_equipe = $matchs[0]['nom_equipe_selectionnee'];
    $filename = "calendrier_" . str_replace(' ', '_', $nom_equipe) . ".ics";

    // Headers pour forcer le téléchargement du fichier .ics
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    // Début du fichier iCal
    echo "BEGIN:VCALENDAR\r\n";
    echo "VERSION:2.0\r\n";
    echo "PRODID:-//VotreSite//Calendrier Championnat//FR\r\n";
    echo "CALSCALE:GREGORIAN\r\n";
    echo "X-WR-CALNAME:Calendrier des matchs de " . $nom_equipe . "\r\n";

    // Boucle sur chaque match pour créer un événement
    foreach ($matchs as $match) {
        // Le fuseau horaire de votre serveur, à adapter si besoin. 'Europe/Paris' convient pour la France/Maroc.
        $date_debut = new DateTime($match['date_heure'], new DateTimeZone('Europe/Paris')); 
        $date_fin = clone $date_debut;
        $date_fin->modify('+90 minutes');

        echo "BEGIN:VEVENT\r\n";
        echo "UID:" . $match['id'] . "@votresite.com\r\n";
        echo "DTSTAMP:" . gmdate('Ymd\THis\Z') . "\r\n";
        echo "DTSTART:" . $date_debut->format('Ymd\THis\Z') . "\r\n";
        echo "DTEND:" . $date_fin->format('Ymd\THis\Z') . "\r\n";
        echo "SUMMARY:" . htmlspecialchars($match['equipe_domicile_nom'] . " vs " . $match['equipe_exterieur_nom']) . "\r\n";
        echo "DESCRIPTION:Match de championnat féminin marocain.\r\n";
        echo "END:VEVENT\r\n";
    }

    // Fin du fichier iCal
    echo "END:VCALENDAR\r\n";
    $connexion->close();

} catch (Exception $e) {
    http_response_code(500);
    echo "Erreur du serveur : " . $e->getMessage();
}
?>