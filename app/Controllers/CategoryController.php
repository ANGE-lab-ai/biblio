<?php
// ============================================================
//  app/Controllers/CategoryController.php
//  Contrôleur pour la navigation par catégorie
// ============================================================
declare(strict_types=1);

require_once ROOT_PATH . '/core/Controller.php';

class CategoryController extends Controller
{
    private Category $categoryModel;
    private Livre $livreModel;

    public function __construct()
    {
        $this->categoryModel = new Category();
        $this->livreModel = new Livre();
    }

    /** Liste toutes les catégories */
    public function index(): void
    {
        $this->render('categories/index', [
            'title' => 'Parcourir par catégorie',
            'categories' => $this->categoryModel->getAllWithCount()
        ]);
    }

    /** Affiche les livres d'une catégorie */
    public function show(string $id): void
    {
        $category = $this->categoryModel->find((int) $id);
        if (!$category) {
            $this->redirect('/categories');
        }

        $filters = ['categorie_id' => $category['id']];
        $livres = $this->livreModel->rechercher($filters, 1, 50);

        $this->render('categories/show', [
            'title' => 'Catégorie : ' . $category['nom'],
            'category' => $category,
            'livres' => $livres
        ]);
    }
}
