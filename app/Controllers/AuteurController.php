<?php
// ============================================================
//  app/Controllers/AuteurController.php
//  Contrôleur pour la navigation par auteur
// ============================================================
declare(strict_types=1);

require_once ROOT_PATH . '/core/Controller.php';

class AuteurController extends Controller
{
    private Auteur $auteurModel;
    private Livre $livreModel;

    public function __construct()
    {
        $this->auteurModel = new Auteur();
        $this->livreModel = new Livre();
    }

    /** Liste tous les auteurs */
    public function index(): void
    {
        $this->render('auteurs/index', [
            'title' => 'Parcourir par auteur',
            'auteurs' => $this->auteurModel->getAllWithCount()
        ]);
    }

    /** Affiche les livres d'un auteur */
    public function show(string $id): void
    {
        $auteur = $this->auteurModel->find((int) $id);
        if (!$auteur) {
            $this->redirect('/auteurs');
        }

        // Pour les auteurs, on a besoin d'une recherche spécifique car c'est une relation many-to-many
        // On va tricher un peu en utilisant Livre::rechercher et en ajoutant un filtre auteur_id if possible
        // Mais searchAdvanced supporte 'q' qui cherche dans les auteurs.
        // Créons une méthode plus robuste dans Livre si nécessaire, ou utilisons searchAdvanced.

        $sql = "SELECT l.*, c.nom AS categorie_nom,
                       GROUP_CONCAT(CONCAT(a.prenom, ' ', a.nom) SEPARATOR ', ') AS auteurs
                FROM livres l
                JOIN livres_auteurs la ON l.id = la.livre_id
                LEFT JOIN categories c ON l.categorie_id = c.id
                LEFT JOIN auteurs a ON la.auteur_id = a.id
                WHERE la.auteur_id = ? AND l.est_actif = 1
                GROUP BY l.id";

        $livres = Database::getInstance()->fetchAll($sql, [$auteur['id']]);

        $this->render('auteurs/show', [
            'title' => 'Livres de ' . $auteur['prenom'] . ' ' . $auteur['nom'],
            'auteur' => $auteur,
            'livres' => $livres
        ]);
    }
}
