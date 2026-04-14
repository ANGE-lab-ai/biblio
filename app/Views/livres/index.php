<?php
/**
 * app/Views/livres/index.php
 * Catalogue des livres - Grille responsive avec recherche AJAX avancée
 */
?>

<section class="section catalog-page">
    <div class="container">

        <!-- Header & Search -->
        <header class="catalog-header">
            <div class="catalog-header__content">
                <h1 class="section__title">Notre catalogue</h1>
                <p class="section__subtitle">Découvrez notre collection de livres numériques et physiques.</p>
            </div>

            <div class="search-form">
                <div class="search-form__group">
                    <input type="text" id="ajax-search" name="q" value="<?= htmlspecialchars($filtres['q']) ?>"
                        placeholder="Titre, auteur, ISBN..." class="form-control" autocomplete="off">
                    <button type="button" class="btn btn--primary" id="search-btn">Rechercher</button>
                </div>
            </div>
        </header>

        <div class="catalog-layout">
            <!-- Sidebar Filters -->
            <aside class="catalog-filters">
                <h2 class="filters-title">Filtres</h2>

                <form id="filters-form">
                    <div class="filter-group">
                        <label for="categorie" class="form-label">Catégorie</label>
                        <select name="categorie" id="categorie" class="form-control">
                            <option value="0">Toutes les catégories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $filtres['categorie_id'] == $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="sort" class="form-label">Trier par</label>
                        <select name="sort" id="sort" class="form-control">
                            <option value="titre">Titre (A-Z)</option>
                            <option value="titre_desc">Titre (Z-A)</option>
                            <option value="recent">Nouveautés</option>
                            <option value="popularite">Popularité</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="disponible" id="disponible">
                            Disponible uniquement
                        </label>
                    </div>

                    <button type="button" id="reset-filters" class="btn btn--link btn--sm"
                        style="margin-top: 1rem; width: 100%;">
                        Réinitialiser
                    </button>
                </form>
            </aside>

            <!-- Grid -->
            <main class="catalog-main">
                <div id="search-results" class="books-grid">
                    <?php if (empty($livres)): ?>
                        <div class="empty-state">
                            <div class="empty-state__icon">📖</div>
                            <h3>Aucun livre trouvé</h3>
                            <p>Essayez de modifier vos critères de recherche ou vos filtres.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($livres as $livre): ?>
                            <article class="book-card">
                                <div class="book-card__cover">
                                    <img src="<?= $livre['couverture'] ? APP_URL . $livre['couverture'] : APP_URL . '/assets/img/default-book.webp' ?>"
                                        alt="<?= htmlspecialchars($livre['titre']) ?>" loading="lazy">
                                    <div
                                        class="book-card__badge <?= $livre['exemplaires_dispo'] > 1 ? '' : 'badge--unavailable' ?>">
                                        <?php 
                                            if ($livre['exemplaires_dispo'] > 1) echo 'Disponible';
                                            elseif ($livre['exemplaires_dispo'] == 1) echo 'Lecture sur place';
                                            else echo 'Indisponible';
                                        ?>
                                    </div>
                                    <?php if (isset($_SESSION['user'])): ?>
                                        <?php
                                        $favModel = new Favorite();
                                        $isFav = $favModel->isFavorite($_SESSION['user']['id'], $livre['id']);
                                        ?>
                                        <button class="btn-favorite <?= $isFav ? 'active' : '' ?>" data-id="<?= $livre['id'] ?>">
                                            <svg viewBox="0 0 24 24" width="20" height="20">
                                                <path
                                                    d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" />
                                            </svg>
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <div class="book-card__body">
                                    <p class="book-card__category">
                                        <?= htmlspecialchars($livre['categorie_nom'] ?: 'Sans catégorie') ?>
                                    </p>
                                    <h3 class="book-card__title">
                                        <a
                                            href="<?= APP_URL ?>/livres/<?= $livre['id'] ?>"><?= htmlspecialchars($livre['titre']) ?></a>
                                    </h3>
                                    <p class="book-card__author">
                                        <?= htmlspecialchars($livre['auteurs'] ?: 'Auteur inconnu') ?>
                                    </p>
                                </div>
                                <div class="book-card__actions">
                                    <a href="<?= APP_URL ?>/livres/<?= $livre['id'] ?>"
                                        class="btn btn--primary btn--sm btn--block">
                                        Voir détails
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Loader AJAX -->
                <div id="search-loader" class="loader-container" style="display: none;">
                    <div class="loader"></div>
                    <p>Recherche en cours...</p>
                </div>
            </main>
        </div>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('ajax-search');
        const categorySelect = document.getElementById('categorie');
        const sortSelect = document.getElementById('sort');
        const availableCheck = document.getElementById('disponible');
        const resultsContainer = document.getElementById('search-results');
        const loader = document.getElementById('search-loader');
        const resetBtn = document.getElementById('reset-filters');

        let debounceTimer;

        function performSearch() {
            const q = searchInput.value;
            const category = categorySelect.value;
            const sort = sortSelect.value;
            const available = availableCheck.checked;

            resultsContainer.style.opacity = '0.5';
            loader.style.display = 'flex';

            const params = new URLSearchParams({
                q: q,
                categorie: category,
                sort: sort,
                disponible: available
            });

            fetch(`<?= APP_URL ?>/api/livres/search?${params.toString()}`)
                .then(response => response.json())
                .then(data => {
                    renderResults(data);
                    loader.style.display = 'none';
                    resultsContainer.style.opacity = '1';
                })
                .catch(error => {
                    console.error('Search error:', error);
                    loader.style.display = 'none';
                    resultsContainer.style.opacity = '1';
                    resultsContainer.innerHTML = '<p class="text-danger text-center">Une erreur est survenue lors de la recherche.</p>';
                });
        }

        function renderResults(books) {
            if (books.length === 0) {
                resultsContainer.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state__icon">📖</div>
                    <h3>Aucun livre trouvé</h3>
                    <p>Essayez de modifier vos critères de recherche ou vos filtres.</p>
                </div>
            `;
                return;
            }

            resultsContainer.innerHTML = books.map(book => `
            <article class="book-card">
                <div class="book-card__cover">
                    <img src="${book.couverture}" alt="${book.titre}" loading="lazy">
                    <div class="book-card__badge ${book.exemplaires_dispo > 1 ? '' : 'badge--unavailable'}">
                        ${book.exemplaires_dispo > 1 ? 'Disponible' : (book.exemplaires_dispo == 1 ? 'Lecture sur place' : 'Indisponible')}
                    </div>
                </div>
                <div class="book-card__body">
                    <p class="book-card__category">${book.categorie_nom || 'Sans catégorie'}</p>
                    <h3 class="book-card__title">
                        <a href="${book.url_detail}">${book.titre}</a>
                    </h3>
                    <p class="book-card__author">${book.auteurs || 'Auteur inconnu'}</p>
                </div>
                <div class="book-card__actions">
                    <a href="${book.url_detail}" class="btn btn--primary btn--sm btn--block">
                        Voir détails
                    </a>
                </div>
            </article>
        `).join('');
        }

        // Event Listeners
        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(performSearch, 400);
        });

        categorySelect.addEventListener('change', performSearch);
        sortSelect.addEventListener('change', performSearch);
        availableCheck.addEventListener('change', performSearch);

        resetBtn.addEventListener('click', () => {
            searchInput.value = '';
            categorySelect.value = '0';
            sortSelect.value = 'titre';
            availableCheck.checked = false;
            performSearch();
        });
    });
</script>

<style>
    .catalog-header {
        margin-bottom: 3rem;
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        flex-wrap: wrap;
        gap: 2rem;
    }

    .search-form {
        flex: 1;
        min-width: 300px;
        max-width: 500px;
    }

    .search-form__group {
        display: flex;
        gap: 0.5rem;
    }

    .catalog-layout {
        display: grid;
        grid-template-columns: 250px 1fr;
        gap: 2rem;
    }

    .catalog-filters {
        background: var(--color-surface);
        padding: 1.5rem;
        border-radius: var(--radius-lg);
        border: 1px solid var(--color-border);
        height: fit-content;
        position: sticky;
        top: calc(var(--navbar-height) + 2rem);
    }

    .filters-title {
        font-size: 1.25rem;
        margin-bottom: 1.5rem;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid var(--color-primary);
    }

    .filter-group {
        margin-bottom: 1.5rem;
    }

    .checkbox-label {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        cursor: pointer;
        font-size: 0.95rem;
    }

    .loader-container {
        display: none;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 3rem;
        color: var(--color-text-muted);
    }

    .loader {
        border: 4px solid var(--color-bg-alt);
        border-top: 4px solid var(--color-primary);
        border-radius: 50%;
        width: 40px;
        height: 40px;
        animation: spin 1s linear infinite;
        margin-bottom: 1rem;
    }

    @keyframes spin {
        0% {
            transform: rotate(0deg);
        }

        100% {
            transform: rotate(360deg);
        }
    }

    #search-results {
        transition: opacity 0.2s ease;
    }

    @media (max-width: 992px) {
        .catalog-layout {
            grid-template-columns: 1fr;
        }

        .catalog-filters {
            position: static;
            margin-bottom: 2rem;
        }
    }

    @media (max-width: 576px) {
        .catalog-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .search-form {
            max-width: 100%;
        }
    }
</style>