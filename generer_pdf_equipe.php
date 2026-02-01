<?php
require('fpdf/fpdf.php');
include 'connexion_db.php';

class PDF_Equipe extends FPDF {
    private $nom_equipe;

    function setNomEquipe($nom) { $this->nom_equipe = $nom; }

    function Header() {
        $this->SetFont('Arial', 'B', 18);
        $this->Cell(0, 15, iconv('UTF-8', 'ISO-8859-1', 'Calendrier de l\'équipe'), 0, 1, 'C');
        $this->SetFont('Arial', 'B', 22);
        $this->Cell(0, 10, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $this->nom_equipe), 0, 1, 'C');
        $this->Ln(10);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(150, 150, 150);
        $this->Cell(0, 10, 'Page ' . $this->PageNo(), 0, 0, 'C');
    }

    function PhaseTitle($title) {
        $this->SetFont('Arial', 'B', 16);
        $this->SetFillColor(220, 220, 220);
        $this->Cell(0, 12, iconv('UTF-8', 'ISO-8859-1', $title), 0, 1, 'C', true);
        $this->Ln(5);
    }
    
    function MatchCell($date, $dom_nom, $dom_logo, $ext_nom, $ext_logo, $journee) {
        // This function remains the same as the previous version
        $y_start = $this->GetY();
        $margin = 10;
        $cell_height = 22;

        $this->SetFillColor(245, 245, 245);
        $this->Rect($margin, $y_start, $this->GetPageWidth() - ($margin * 2), $cell_height, 'F');

        $this->SetFont('Arial', 'B', 9);
        $this->SetTextColor(50, 50, 50);
        $date_obj = new DateTime($date);
        $date_formatee = $date_obj->format('d/m/Y - H:i');
        $this->Cell(0, 8, iconv('UTF-8', 'ISO-8859-1', $date_formatee), 0, 1, 'C');

        $logo_size = 12;
        $y_content = $y_start + 9;

        $this->SetFont('Arial', 'B', 11);
        $this->SetXY($margin, $y_content);
        $this->Cell(25, 10, 'Journee ' . $journee, 0, 0, 'L');
        
        if ($dom_logo) $this->Image($dom_logo, $margin + 25, $y_content, $logo_size, $logo_size);
        $this->SetFont('Arial', 'B', 11);
        $this->SetXY($margin + 25 + $logo_size, $y_content);
        $this->Cell(50, 10, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $dom_nom), 0, 0, 'R');

        $this->SetFont('Arial', 'I', 10);
        $this->SetXY($margin + 25 + $logo_size + 50, $y_content);
        $this->Cell(30, 10, 'vs', 0, 0, 'C');

        $this->SetFont('Arial', 'B', 11);
        $this->SetXY($margin + 25 + $logo_size + 50 + 30, $y_content);
        $this->Cell(50, 10, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $ext_nom), 0, 0, 'L');
        if ($ext_logo) $this->Image($ext_logo, $this->GetX(), $y_content, $logo_size, $logo_size);

        $this->Ln($cell_height + 3);
    }
}

if (!isset($_GET['equipe_id'])) { exit("ID de l'équipe manquant."); }
$equipe_id = intval($_GET['equipe_id']);

try {
    // 1. Find the mid-season point
    $result = $connexion->query("SELECT MAX(journee) as total_journees FROM Matchs");
    $total_journees = $result->fetch_assoc()['total_journees'];
    $mi_saison = ceil($total_journees / 2);

    // 2. Fetch all team matches
    $sql = "
        SELECT 
            m.journee, m.date_heure, 
            ed.nom AS dom, ed.logo_url AS dom_logo,
            ee.nom AS ext, ee.logo_url AS ext_logo,
            (SELECT nom FROM Equipes WHERE equipe_id = ?) AS nom_equipe 
        FROM Matchs m 
        JOIN Equipes ed ON m.equipe_domicile_id = ed.equipe_id 
        JOIN Equipes ee ON m.equipe_exterieur_id = ee.equipe_id 
        WHERE m.equipe_domicile_id = ? OR m.equipe_exterieur_id = ? 
        ORDER BY m.journee ASC
    ";
    $stmt = $connexion->prepare($sql);
    $stmt->bind_param("iii", $equipe_id, $equipe_id, $equipe_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $matchs = $result->fetch_all(MYSQLI_ASSOC);

    if (empty($matchs)) { exit("Aucun match trouvé."); }

    // 3. Create the PDF
    $pdf = new PDF_Equipe();
    $pdf->setNomEquipe($matchs[0]['nom_equipe']);
    $pdf->AddPage();
    
    // 4. Page 1 & 2: Phase Allez (6 matches then 5)
    $pdf->PhaseTitle('Phase Allez');
    $match_counter = 0;
    foreach ($matchs as $match) {
        if ($match['journee'] <= $mi_saison) {
            // **PAGINATION LOGIC**
            if ($match_counter > 0 && $match_counter % 6 == 0) {
                $pdf->AddPage();
                $pdf->PhaseTitle('Phase Allez (Suite)');
            }
            
            $pdf->MatchCell($match['date_heure'], $match['dom'], $match['dom_logo'], $match['ext'], $match['ext_logo'], $match['journee']);
            $match_counter++;
        }
    }

    // 5. Page 3 & 4: Phase Retour (6 matches then 5)
    $pdf->AddPage();
    $pdf->PhaseTitle('Phase Retour');
    $match_counter = 0; // Reset counter for the second half
    foreach ($matchs as $match) {
        if ($match['journee'] > $mi_saison) {
            // **PAGINATION LOGIC**
            if ($match_counter > 0 && $match_counter % 6 == 0) {
                $pdf->AddPage();
                $pdf->PhaseTitle('Phase Retour (Suite)');
            }

            $pdf->MatchCell($match['date_heure'], $match['dom'], $match['dom_logo'], $match['ext'], $match['ext_logo'], $match['journee']);
            $match_counter++;
        }
    }

    $pdf->Output('D', 'calendrier_'.$matchs[0]['nom_equipe'].'.pdf');

} catch(Exception $e) { /* ... handle error ... */ }
?>