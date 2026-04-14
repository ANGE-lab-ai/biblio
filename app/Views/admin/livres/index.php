<?php
/**
 * app/Views/admin/livres/index.php
 * Liste des livres pour administration
 */
?>

<section class="section admin-list">
    <div class="container">
        <header class="admin-list__header">
            <div>
                <h1 class="section__title">Gestion des livres</h1>
                <p class="section__subtitle">Consultez, modifiez ou supprimez les ouvrages du catalogue.</p>
            </div>
            <div class="admin-list__actions">
                <a href="<?= APP_URL ?>/admin/export/livres" class="btn btn--outline mr-2" target="_blank">
                    📄 Exporter PDF
                </a>
                <a href="<?= APP_URL ?>/admin/livres/creer" class="btn btn--primary">
                    ➕ Ajouter un livre
                </a>
            </div>
        </header>

        <div class="admin-table-wrapper card mt-8 overflow-x-auto">
            <table class="table w-full data-table">
                <thead>
                    <tr>
                        <th width="80">Couv.</th>
                        <th>Titre</th>
                        <th>ISBN</th>
                        <th>Catégorie</th>
                        <th>Stock</th>
                        <th width="150">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($livres)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-10">Aucun livre trouvé.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($livres as $l): ?>
                            <tr>
                                <td>
                                    <img src="<?= $l['couverture'] ? APP_URL . $l['couverture'] : APP_URL . '/assets/img/default-book.webp' ?>"
                                        alt="" class="admin-table__img">
                                </td>
                                <td>
                                    <div class="admin-table__title">
                                        <?= e($l['titre']) ?>
                                        <?php if (!$l['est_actif']): ?>
                                            <span class="badge badge--danger"
                                                style="font-size: 0.65rem; padding: 2px 5px;">Archivé</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="admin-table__subtitle">
                                        <?= e($l['auteurs'] ?? 'Auteur inconnu') ?>
                                    </div>
                                </td>
                                <td><code class="text-xs"><?= e($l['isbn13'] ?: $l['isbn'] ?: '—') ?></code></td>
                                <td><span class="badge">
                                        <?= e($l['categorie_nom'] ?? '—') ?>
                                    </span></td>
                                <td>
                                    <span class="<?= $l['exemplaires_dispo'] <= 2 ? 'text-danger font-bold' : '' ?>">
                                        <?= $l['exemplaires_dispo'] ?> /
                                        <?= $l['exemplaires_total'] ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="admin-table__actions">
                                        <a href="<?= APP_URL ?>/admin/livres/<?= $l['id'] ?>/edit"
                                            class="btn btn--ghost btn--sm" title="Modifier">✏️</a>
                                        <form action="<?= APP_URL ?>/admin/livres/<?= $l['id'] ?>/delete" method="POST"
                                            class="delete-form">
                                            <?= csrfField() ?>
                                            <button type="button" class="btn btn--ghost btn--sm text-danger btn-delete"
                                                title="Supprimer" data-title="<?= e($l['titre']) ?>">🗑️</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const deleteButtons = document.querySelectorAll('.btn-delete');
        deleteButtons.forEach(btn => {
            btn.addEventListener('click', function () {
                const title = this.getAttribute('data-title');
                if (confirm(`Êtes-vous sûr de vouloir supprimer définitivement le livre "${title}" ? Cette action est irréversible.`)) {
                    this.closest('.delete-form').submit();
                }
            });
        });
    });
</script>

<style>
    .admin-list__header {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        margin-bottom: 2rem;
    }

    .admin-table-wrapper {
        background: var(--color-surface);
        border-radius: var(--radius-xl);
        overflow: hidden;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-md);
    }

    .admin-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    .admin-table th {
        background: var(--color-bg-alt);
        padding: 1rem 1.5rem;
        font-size: 0.75rem;
        letter-spacing: 0.05em;
        color: var(--color-text-muted);
    }

    .admin-table td {
        padding: 1rem 1.4rem;
        border-bottom: 1px solid var(--color-border);
        vertical-align: middle;
    }

    .admin-table__img {
        width: 50px;
        height: 70px;
        object-fit: cover;
        border-radius: var(--radius-sm);
        box-shadow: var(--shadow-xs);
    }

    .admin-table__title {
        font-weight: 700;
        color: var(--color-primary);
        font-size: 0.95rem;
    }

    .admin-table__subtitle {
        font-size: 0.8rem;
        color: var(--color-text-muted);
    }

    .admin-table__actions {
        display: flex;
        gap: 0.5rem;
    }

    .text-center {
        text-align: center;
    }

    .py-10 {
        padding-top: 2.5rem;
        padding-bottom: 2.5rem;
    }

    .text-xs {
        font-size: 0.75rem;
    }

    .text-danger {
        color: var(--color-danger);
    }

    .font-bold {
        font-weight: 700;
    }

    .mt-8 {
        margin-top: 2rem;
    }
</style>