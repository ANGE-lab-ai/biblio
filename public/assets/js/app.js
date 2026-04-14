/**
 * app.js — Navigation mobile & micro-interactions
 */

document.addEventListener('DOMContentLoaded', () => {

  // ── Menu burger mobile & Side Drawer ─────────────────────
  const burger = document.querySelector('.navbar__burger');
  const drawer = document.querySelector('.navbar__drawer');
  const overlay = document.querySelector('.navbar__overlay');
  const closeBtn = document.querySelector('.drawer-close');

  const toggleMenu = (force = null) => {
    const isOpening = force !== null ? force : !drawer.classList.contains('open');

    burger.classList.toggle('open', isOpening);
    drawer.classList.toggle('open', isOpening);
    overlay.classList.toggle('open', isOpening);
    burger.setAttribute('aria-expanded', isOpening);
    document.body.style.overflow = isOpening ? 'hidden' : '';

    if (isOpening) {
      // Focus the first link for accessibility if opening
      setTimeout(() => drawer.querySelector('a')?.focus(), 400);
    }
  };

  if (burger && drawer && overlay) {
    burger.addEventListener('click', () => toggleMenu());
    overlay.addEventListener('click', () => toggleMenu(false));
    if (closeBtn) closeBtn.addEventListener('click', () => toggleMenu(false));

    // Fermeture avec la touche Échap
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && drawer.classList.contains('open')) {
        toggleMenu(false);
      }
    });

    // Fermer sur un clic de lien (navigation interne)
    drawer.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', () => toggleMenu(false));
    });
  }

  // ── Marquer le lien actif dans la navbar ─────────────────
  const currentPath = window.location.pathname;
  document.querySelectorAll('.navbar__links a, .navbar__drawer a').forEach(link => {
    if (link.getAttribute('href') === currentPath) {
      link.classList.add('active');
    }
  });

  // ── Auto-fermeture des alertes ────────────────────────────
  document.querySelectorAll('.alert').forEach(alert => {
    setTimeout(() => {
      alert.style.transition = 'opacity .5s ease, max-height .5s ease, margin .5s ease';
      alert.style.opacity = '0';
      alert.style.maxHeight = '0';
      alert.style.overflow = 'hidden';
      setTimeout(() => alert.remove(), 500);
    }, 5000);
  });

  // ── Animation d'entrée au scroll ─────────────────────────
  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('animate-in');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1 });

    document.querySelectorAll('.book-card, .category-card').forEach(el => {
      observer.observe(el);
    });
  }

  // ── Système de Notifications (Toasts & Feedback) ─────────
  window.Notif = {
    container: document.getElementById('toast-container'),
    loader: document.getElementById('global-loader'),

    /** Affiche un toast */
    show(type, message, duration = 5000) {
      if (!this.container) return;

      const icons = {
        success: '✅',
        error: '❌',
        warning: '⚠️',
        info: 'ℹ️'
      };

      const toast = document.createElement('div');
      toast.className = `toast toast--${type}`;
      toast.innerHTML = `
        <div class="toast__icon" aria-hidden="true">${icons[type] || ''}</div>
        <div class="toast__message">${message}</div>
        <button class="toast__close" aria-label="Fermer">✕</button>
        <div class="toast__progress"><div class="toast__progress-bar"></div></div>
      `;

      this.container.appendChild(toast);

      // Animation barre de progression
      const progressBar = toast.querySelector('.toast__progress-bar');
      progressBar.style.transition = `transform ${duration}ms linear`;
      setTimeout(() => progressBar.style.transform = 'scaleX(0)', 10);

      // Auto-fermeture
      const timer = setTimeout(() => this.close(toast), duration);

      // Fermeture manuelle
      toast.querySelector('.toast__close').addEventListener('click', () => {
        clearTimeout(timer);
        this.close(toast);
      });
    },

    /** Ferme un toast avec animation */
    close(toast) {
      toast.classList.add('toast--out');
      toast.addEventListener('animationend', () => toast.remove());
    },

    /** Active/Désactive la barre de chargement */
    loading(state = true) {
      if (!this.loader) return;
      this.loader.classList.toggle('active', state);
      this.loader.style.transform = state ? 'translateX(0)' : 'translateX(-100%)';
    },

    /** Modal de confirmation personnalisée */
    confirm(title, message, callback) {
      const modal = document.createElement('div');
      modal.className = 'notif-modal';
      modal.innerHTML = `
        <div class="notif-modal__card">
          <h3 class="notif-modal__title">${title}</h3>
          <p class="notif-modal__text">${message}</p>
          <div class="notif-modal__actions">
            <button class="btn btn--outline btn--sm cancel-btn">Annuler</button>
            <button class="btn btn--primary btn--sm confirm-btn">Confirmer</button>
          </div>
        </div>
      `;

      document.body.appendChild(modal);
      setTimeout(() => modal.classList.add('open'), 10);

      const close = (success) => {
        modal.classList.remove('open');
        modal.addEventListener('transitionend', () => {
          modal.remove();
          if (success) callback();
        });
      };

      modal.querySelector('.cancel-btn').addEventListener('click', () => close(false));
      modal.querySelector('.confirm-btn').addEventListener('click', () => close(true));
      modal.addEventListener('click', (e) => { if (e.target === modal) close(false); });
    }
  };

  // Convertir les messages flash PHP en Toasts
  const flashMessages = document.querySelectorAll('#php-flash-messages .php-flash');
  flashMessages.forEach((el, index) => {
    setTimeout(() => {
      Notif.show(el.dataset.type, el.dataset.message);
    }, index * 200);
  });

  // Intercepter les confirmations par défaut
  document.querySelectorAll('[data-confirm]').forEach(btn => {
    // On remplace le comportement précédent
    const oldListener = btn._listener; // Cache (si on voulait être propre)

    btn.addEventListener('click', (e) => {
      if (btn.dataset.confirmed === 'true') {
        btn.dataset.confirmed = 'false'; // Reset pour la prochaine fois
        return;
      }

      e.preventDefault();
      Notif.confirm('Confirmation', btn.dataset.confirm || 'Voulez-vous vraiment effectuer cette action ?', () => {
        btn.dataset.confirmed = 'true';
        btn.click(); // Re-déclenche le clic
      });
    });
  });

  // Hook Ajax pour le loader global (ex: favoris)
  const originalFetch = window.fetch;
  window.fetch = function () {
    Notif.loading(true);
    return originalFetch.apply(this, arguments).finally(() => Notif.loading(false));
  };

  // ── DataTable Manager (Recherche Instantanée & Pagination) ──
  class DataTableManager {
    constructor(tableElement, options = {}) {
      this.table = tableElement;
      this.tbody = this.table.querySelector('tbody');
      if (!this.tbody) return;

      this.rows = Array.from(this.tbody.querySelectorAll('tr'));
      // Ignorer les tableaux qui affichent "Aucun emprunt trouvé" ou équivalent (souvent colspan > 1 s'il n'y a qu'une ligne)
      if (this.rows.length === 1 && this.rows[0].querySelector('td[colspan]')) {
        this.isValid = false;
        return;
      }
      this.isValid = true;

      this.itemsPerPage = options.itemsPerPage || 10;
      this.currentPage = 1;
      this.filteredRows = [...this.rows]; // Cloner les lignes pour le filtrage

      this.initUI();
      this.render();
    }

    initUI() {
      // Container global (si absent, on enveloppe la table ou le parent le plus proche)
      const wrapper = document.createElement('div');
      wrapper.className = 'data-table-wrapper';

      // Barre de contrôles (Recherche)
      this.controls = document.createElement('div');
      this.controls.className = 'data-table-controls mb-4 flex justify-between items-center';

      const searchInputWrapper = document.createElement('div');
      searchInputWrapper.className = 'search-group';
      searchInputWrapper.style.maxWidth = '300px';

      this.searchInput = document.createElement('input');
      this.searchInput.type = 'text';
      this.searchInput.className = 'form-control form-control--sm';
      this.searchInput.placeholder = 'Rechercher dans ce tableau...';

      this.searchInput.addEventListener('input', (e) => this.handleSearch(e.target.value));

      searchInputWrapper.appendChild(this.searchInput);
      this.controls.appendChild(searchInputWrapper);

      // Pagination display info (e.g. "Affichage de 1 à 10 sur 50")
      this.infoDisplay = document.createElement('div');
      this.infoDisplay.className = 'data-table-info text-muted text-sm';
      this.controls.appendChild(this.infoDisplay);

      // Pagination Container
      this.paginationContainer = document.createElement('div');
      this.paginationContainer.className = 'data-table-pagination mt-4 flex justify-center gap-2';

      // Insérer les éléments dans le DOM
      // Assumer que la table est dans un `.table-container` ou similaire.
      const parent = this.table.parentNode;
      parent.insertBefore(this.controls, this.table);
      parent.appendChild(this.paginationContainer);
    }

    handleSearch(query) {
      const q = query.toLowerCase().trim();
      this.currentPage = 1; // Revenir à la première page

      if (!q) {
        this.filteredRows = [...this.rows];
      } else {
        this.filteredRows = this.rows.filter(row => {
          // Rechercher dans le texte du tr complet
          return row.textContent.toLowerCase().includes(q);
        });
      }

      this.render();
    }

    render() {
      // Vider le tBody
      this.tbody.innerHTML = '';

      const totalItems = this.filteredRows.length;
      const totalPages = Math.ceil(totalItems / this.itemsPerPage) || 1;

      // Corriger currentPage si besoin (ex: après recherche restrictive)
      if (this.currentPage > totalPages) this.currentPage = totalPages;
      if (this.currentPage < 1) this.currentPage = 1;

      const startIndex = (this.currentPage - 1) * this.itemsPerPage;
      const endIndex = Math.min(startIndex + this.itemsPerPage, totalItems);

      // Ajouter les lignes de la page en cours
      if (totalItems === 0) {
        const tr = document.createElement('tr');
        const tdCount = this.table.querySelectorAll('thead th').length || 1;
        tr.innerHTML = `<td colspan="${tdCount}" class="text-center py-8">Aucun résultat trouvé.</td>`;
        this.tbody.appendChild(tr);
        this.infoDisplay.textContent = 'Aucun élément';
      } else {
        const pageRows = this.filteredRows.slice(startIndex, endIndex);
        pageRows.forEach(row => this.tbody.appendChild(row));
        this.infoDisplay.textContent = `Affichage de ${startIndex + 1} à ${endIndex} sur ${totalItems}`;
      }

      this.renderPagination(totalPages);
    }

    renderPagination(totalPages) {
      this.paginationContainer.innerHTML = '';

      if (totalPages <= 1) return; // Pas besoin de pagination si 1 page

      // Bouton Précédent
      const prevBtn = document.createElement('button');
      prevBtn.className = `btn btn--sm btn--outline ${this.currentPage === 1 ? 'disabled' : ''}`;
      prevBtn.textContent = 'Précédent';
      prevBtn.disabled = this.currentPage === 1;
      prevBtn.addEventListener('click', () => {
        if (this.currentPage > 1) {
          this.currentPage--;
          this.render();
        }
      });
      this.paginationContainer.appendChild(prevBtn);

      // Numéros de pages simples
      for (let i = 1; i <= totalPages; i++) {
        // Logique pour ne pas afficher 100 boutons (ex: ... )
        if (totalPages > 7) {
          if (i !== 1 && i !== totalPages && Math.abs(i - this.currentPage) > 1) {
            // Seulement afficher les points de suspension si on passe le premier écart
            if (i === 2 || i === totalPages - 1) {
              const dots = document.createElement('span');
              dots.className = 'px-2 py-1 text-muted';
              dots.textContent = '...';
              this.paginationContainer.appendChild(dots);
            }
            continue;
          }
        }

        const pageBtn = document.createElement('button');
        pageBtn.className = `btn btn--sm ${this.currentPage === i ? 'btn--primary' : 'btn--outline'}`;
        pageBtn.textContent = i;
        pageBtn.addEventListener('click', () => {
          this.currentPage = i;
          this.render();
        });
        this.paginationContainer.appendChild(pageBtn);
      }

      // Bouton Suivant
      const nextBtn = document.createElement('button');
      nextBtn.className = `btn btn--sm btn--outline ${this.currentPage === totalPages ? 'disabled' : ''}`;
      nextBtn.textContent = 'Suivant';
      nextBtn.disabled = this.currentPage === totalPages;
      nextBtn.addEventListener('click', () => {
        if (this.currentPage < totalPages) {
          this.currentPage++;
          this.render();
        }
      });
      this.paginationContainer.appendChild(nextBtn);
    }
  }

  // Initialisation automatique des tableaux
  document.querySelectorAll('.data-table').forEach(table => {
    new DataTableManager(table, { itemsPerPage: 10 });
  });

});
