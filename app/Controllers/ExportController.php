<?php
/**
 * app/Controllers/ExportController.php
 * Gestion des exports PDF et CSV
 */
declare(strict_types=1);

require_once ROOT_PATH . '/lib/fpdf186/fpdf.php';

class ExportController extends Controller
{
    private Livre $livreModel;
    private Borrow $borrowModel;

    public function __construct()
    {
        $this->requireAuth();
        $this->livreModel = new Livre();
        $this->borrowModel = new Borrow();
    }

    /**
     * Encode text for FPDF (UTF-8 to Windows-1252)
     */
    private function encodePdf(string $string): string
    {
        // FPDF standard fonts (Helvetica, Arial, Times) expect Windows-1252 encoding
        return mb_convert_encoding($string, 'windows-1252', 'UTF-8');
    }

    /**
     * Export PDF de la liste des livres (Admin)
     */
    public function booksPdf(): void
    {
        $this->requireAdmin();

        // Buffering pour éviter les outputs parasites
        ob_start();
        try {
            $livres = $this->livreModel->getAllForExport();

            $pdf = new FPDF();
            $pdf->AddPage();
            $pdf->SetFont('Helvetica', 'B', 16);
            $pdf->Cell(0, 10, $this->encodePdf('Catalogue des livres - ' . APP_NAME), 0, 1, 'C');
            $pdf->Ln(10);

            // Header tableau
            $pdf->SetFont('Helvetica', 'B', 10);
            $pdf->Cell(80, 7, 'Titre', 1);
            $pdf->Cell(40, 7, 'Auteur', 1);
            $pdf->Cell(40, 7, $this->encodePdf('Catégorie'), 1);
            $pdf->Cell(30, 7, 'Dispo.', 1);
            $pdf->Ln();

            $pdf->SetFont('Helvetica', '', 9);
            foreach ($livres as $l) {
                // Encode and truncate properly, avoiding mb limits if necessary, 
                // but mb_substr should be used for UTF-8 and then encoded.
                $titre = $this->encodePdf(mb_substr($l['titre'] ?? '', 0, 45, 'UTF-8'));
                $auteur = $this->encodePdf(mb_substr($l['auteurs'] ?? 'N/A', 0, 20, 'UTF-8'));
                $cat = $this->encodePdf($l['categorie_nom'] ?? 'N/A');
                
                $pdf->Cell(80, 6, $titre, 1);
                $pdf->Cell(40, 6, $auteur, 1);
                $pdf->Cell(40, 6, $cat, 1);
                $pdf->Cell(30, 6, $l['exemplaires_dispo'] ?? 0, 1);
                $pdf->Ln();
            }

            ob_end_clean();
            $pdf->Output('D', 'catalogue_livres_' . date('Y-m-d') . '.pdf');
            exit;
        } catch (\Exception $e) {
            ob_end_clean();
            throw $e;
        }
    }

    /**
     * Export CSV des emprunts (Admin)
     */
    public function borrowsCsv(): void
    {
        $this->requireAdmin();

        $borrows = $this->borrowModel->getAllForExport();

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="historique_emprunts_' . date('Y-m-d') . '.csv"');

        $output = fopen('php://output', 'w');
        // BOM pour Excel
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($output, ['Utilisateur', 'Livre', 'Date emprunt', 'Date retour prévue', 'Statut']);

        foreach ($borrows as $b) {
            fputcsv($output, [
                $b['utilisateur_nom'],
                $b['livre_titre'],
                $b['date_emprunt'],
                $b['date_retour_prevue'],
                $b['statut']
            ]);
        }

        fclose($output);
        exit;
    }

    /**
     * Reçu d'emprunt PDF
     */
    public function receipt(int $id): void
    {
        $borrow = $this->borrowModel->findWithDetails($id);

        if (!$borrow || ($borrow['utilisateur_id'] != $_SESSION['user']['id'] && $_SESSION['user']['role'] != 'admin')) {
            $this->redirect('/emprunts');
        }

        // Buffering pour éviter les outputs parasites
        ob_start();
        try {
            // Format A5 pour un meilleur affichage du contenu
            $pdf = new FPDF('P', 'mm', 'A5');
            $pdf->SetMargins(10, 10, 10);
            $pdf->SetAutoPageBreak(true, 10);
            $pdf->AddPage();
            
            // En-tête
            $pdf->SetFont('Helvetica', 'B', 14);
            $pdf->Cell(0, 8, $this->encodePdf(APP_NAME), 0, 1, 'C');
            $pdf->SetFont('Helvetica', 'B', 11);
            // "REÇU D'EMPRUNT" avec les accents corrects
            $pdf->Cell(0, 6, $this->encodePdf("REÇU D'EMPRUNT"), 0, 1, 'C');
            $pdf->SetDrawColor(100, 100, 100);
            $pdf->Line(10, $pdf->GetY(), $pdf->GetPageWidth() - 10, $pdf->GetY());
            $pdf->Ln(4);

            // Détails
            $pdf->SetFont('Helvetica', 'B', 9);
            $pdf->Cell(0, 5, $this->encodePdf("Détails de l'emprunt :"), 0, 1);
            $pdf->SetFont('Helvetica', '', 9);
            
            $titre = $borrow['livre_titre'] ?? '';
            // Utilisation de MultiCell pour garantir que le texte assez long va à la ligne
            $pdf->MultiCell(0, 5, $this->encodePdf('Livre : ' . $titre), 0, 'L');
            
            $emprunteur = trim(($borrow['utilisateur_prenom'] ?? $_SESSION['user']['prenom'] ?? '') . ' ' . ($borrow['utilisateur_nom'] ?? $_SESSION['user']['nom'] ?? ''));
            // MultiCell pour empêcher qu'un nom trop long ou plein d'espaces ne coupe
            $pdf->MultiCell(0, 5, $this->encodePdf('Emprunteur : ' . $emprunteur), 0, 'L');
            
            $pdf->Cell(0, 5, $this->encodePdf('Date : ' . date('d/m/Y H:i', strtotime($borrow['date_emprunt'] ?? 'now'))), 0, 1);
            $pdf->Cell(0, 5, $this->encodePdf('Retour prévu : ' . date('d/m/Y', strtotime($borrow['date_retour_prevue'] ?? 'now'))), 0, 1);
            
            if (!empty($borrow['statut'])) {
                $pdf->Cell(0, 5, $this->encodePdf('Statut : ' . ucfirst($borrow['statut'])), 0, 1);
            }

            // Pied de page
            $pdf->Ln(8);
            $pdf->SetDrawColor(100, 100, 100);
            $pdf->Line(10, $pdf->GetY(), $pdf->GetPageWidth() - 10, $pdf->GetY());
            $pdf->Ln(4);
            $pdf->SetFont('Helvetica', 'I', 8);
            // MultiCell gère très bien les retours ligne, ce texte était potentiellement coupé
            $pdf->MultiCell(0, 4, $this->encodePdf('Merci de prendre soin de cet ouvrage et de le retourner avant la date indiquée.'), 0, 'C');
            
            $pdf->Ln(3);
            $pdf->SetFont('Helvetica', '', 7);
            $pdf->Cell(0, 4, $this->encodePdf('Généré le ' . date('d/m/Y à H:i')), 0, 1, 'C');

            ob_end_clean();
            $pdf->Output('D', 'recu_emprunt_' . $id . '.pdf');
            exit;
        } catch (\Exception $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
