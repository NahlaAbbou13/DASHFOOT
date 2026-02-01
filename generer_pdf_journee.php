<?php
require('fpdf/fpdf.php');
include 'connexion_db.php';

// --- Classe PDF personnalisée (version compacte) ---
class PDF_Journee extends FPDF
{
    private $journee_num;

    function setJournee($num) {
        $this->journee_num = $num;
    }

    function Header()
    {
        $this->SetFont('Arial', 'B', 18); // MODIFIÉ: Police légèrement plus petite
        $this->SetTextColor(40, 40, 40);
        $this->Cell(0, 12, iconv('UTF-8', 'ISO-8859-1', 'Résumé de la Journée ' . $this->journee_num), 0, 1, 'C');
        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(150, 150, 150);
        $this->Cell(0, 8, iconv('UTF-8', 'ISO-8859-1', 'Généré le ' . date('d/m/Y')), 0, 1, 'C');
        $this->Ln(8); // MODIFIÉ: Moins d'espace
    }

    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(150, 150, 150);
        $this->Cell(0, 10, 'Page ' . $this->PageNo(), 0, 0, 'C');
    }

    // Cellule de match (version compacte)
    function MatchCell($date, $dom_nom, $dom_logo, $ext_nom, $ext_logo)
    {
        $y_start = $this->GetY();
        $margin = 10;
        $page_width = $this->GetPageWidth() - ($margin * 2);
        $cell_height = 22;
        
        // Arrière-plan
        $this->SetFillColor(245, 245, 245);
        $this->Rect($margin, $y_start, $page_width, $cell_height, 'F');

        // Date
        $this->SetFont('Arial', 'B', 9);
        $this->SetTextColor(50, 50, 50);
        $date_obj = new DateTime($date);
        $date_formatee = $date_obj->format('d/m/Y - H:i');
        $this->Cell(0, 8, iconv('UTF-8', 'ISO-8859-1', $date_formatee), 0, 1, 'C');

        // --- Ligne des équipes ---
        $logo_size = 12;
        $y_content = $y_start + 9;
        
        // Colonnes : [Logo:15] [Nom:65] [VS:30] [Nom:65] [Logo:15] = 190 (largeur de page)
        
        // Équipe Domicile
        if ($dom_logo) $this->Image($dom_logo, 10+ $margin, $y_content, $logo_size, $logo_size);
        $this->SetFont('Arial', 'B', 12);
        $this->SetXY($margin + $logo_size, $y_content);
        $this->Cell(65, 10, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $dom_nom), 0, 0, 'R');

        // "vs"
        $this->SetFont('Arial', 'I', 10);
        $this->SetXY($margin + $logo_size + 65, $y_content);
        $this->Cell(30, 10, 'vs', 0, 0, 'C');

        // Équipe Extérieur
        $this->SetFont('Arial', 'B', 12);
        $this->SetXY($margin + $logo_size + 65 + 30, $y_content);
        $this->Cell(65, 10, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $ext_nom), 0, 0, 'L');
        if ($ext_logo) $this->Image($ext_logo, $page_width-$margin, $y_content, $logo_size, $logo_size);

        $this->Ln($cell_height + 3);
    }
}



// --- Le reste du script est identique ---

if (!isset($_GET['journee']) || empty($_GET['journee'])) {
    http_response_code(400);
    echo "Numéro de la journée manquant.";
    exit;
}

$journee = intval($_GET['journee']);

try {
    $sql = "
        SELECT 
            m.date_heure, 
            ed.nom AS dom_nom, ed.logo_url AS dom_logo,
            ee.nom AS ext_nom, ee.logo_url AS ext_logo
        FROM Matchs m
        JOIN Equipes ed ON m.equipe_domicile_id = ed.equipe_id
        JOIN Equipes ee ON m.equipe_exterieur_id = ee.equipe_id
        WHERE m.journee = ?
        ORDER BY m.date_heure ASC
    ";
    
    $stmt = $connexion->prepare($sql);
    $stmt->bind_param("i", $journee);
    $stmt->execute();
    $result = $stmt->get_result();

    $matchs = [];
    while($row = $result->fetch_assoc()) {
        $matchs[] = $row;
    }
    $stmt->close();
    
    if (empty($matchs)) {
        header("Content-Type: text/html; charset=utf-8");
        echo "Aucun match trouvé pour cette journée.";
        $connexion->close();
        exit;
    }

    $pdf = new PDF_Journee();
    $pdf->setJournee($journee);
    $pdf->AddPage();

    foreach ($matchs as $match) {
        $pdf->MatchCell(
            $match['date_heure'],
            $match['dom_nom'],
            $match['dom_logo'],
            $match['ext_nom'],
            $match['ext_logo']
        );
    }
    
    $connexion->close();
    
    $pdf->Output('D', 'journee_' . $journee . '.pdf');

} catch(Exception $e) {
    http_response_code(500);
    echo "Erreur du serveur : " . $e->getMessage();
}
?>