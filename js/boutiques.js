// js/boutiques.js
class BoutiquesManager {
    constructor() {
        this.baseUrl = window.location.pathname.includes('bout.php') ? '' : '../';
        this.apiUrl = this.baseUrl + 'ajax/boutiques_ajax.php';
        this.isLoading = false;
        this.currentPage = 1;
        this.totalPages = 1;
        this.filters = this.getCurrentFilters();
        this.setupEventListeners();
        this.loadBoutiques();
    }

    // Récupérer les filtres actuels depuis l'URL
    getCurrentFilters() {
        const params = new URLSearchParams(window.location.search);
        return {
            ile: params.get('ile') || '',
            ville: params.get('ville') || '',
            quartier: params.get('quartier') || '',
            categorie: params.get('categorie') || '',
            qualite: params.get('qualite') || '',
            recherche: params.get('recherche') || '',
            tri: params.get('tri') || 'note',
            page: parseInt(params.get('page')) || 1
        };
    }

    // Configurer les écouteurs d'événements
    setupEventListeners() {
        // Écouteurs pour les filtres
        document.querySelectorAll('.filtre-groupe select, .filtre-groupe input').forEach(element => {
            element.addEventListener('change', () => this.applyFilters());
        });

        // Écouteur pour la recherche
        const rechercheInput = document.getElementById('rechercheNom');
        const btnRecherche = document.getElementById('btnRecherche');
        
        if (rechercheInput) {
            rechercheInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    this.applyFilters();
                }
            });
        }
        
        if (btnRecherche) {
            btnRecherche.addEventListener('click', () => this.applyFilters());
        }

        // Écouteur pour le tri
        const triSelect = document.getElementById('triBoutiques');
        if (triSelect) {
            triSelect.addEventListener('change', () => {
                this.filters.tri = triSelect.value;
                this.applyFilters();
            });
        }

        // Écouteur pour les boutons de pagination
        document.addEventListener('click', (e) => {
            if (e.target.closest('.btn-pagination')) {
                e.preventDefault();
                const page = e.target.closest('.btn-pagination').dataset.page;
                if (page) {
                    this.goToPage(parseInt(page));
                }
            }
        });

        // Écouteur pour les filtres d'îles
        const filtreIle = document.getElementById('filtreIle');
        if (filtreIle) {
            filtreIle.addEventListener('change', () => this.updateVillesByIle());
        }

        // Écouteur pour le bouton "Appliquer les filtres"
        const btnAppliquer = document.getElementById('btnAppliquer');
        if (btnAppliquer) {
            btnAppliquer.addEventListener('click', (e) => {
                e.preventDefault();
                this.applyFilters();
            });
        }

        // Écouteur pour le bouton de réinitialisation
        document.querySelectorAll('.btn-secondaire').forEach(btn => {
            if (btn.textContent.includes('Réinitialiser')) {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    this.resetFilters();
                });
            }
        });
    }

    // Mettre à jour les villes en fonction de l'île sélectionnée
    updateVillesByIle() {
        const ileSelect = document.getElementById('filtreIle');
        const villeSelect = document.getElementById('filtreVille');
        
        if (!ileSelect || !villeSelect) return;
        
        const selectedIle = ileSelect.value;
        
        // Cacher toutes les options de ville
        villeSelect.querySelectorAll('option').forEach(option => {
            if (option.value !== '') {
                const optgroup = option.closest('optgroup');
                if (optgroup) {
                    optgroup.style.display = '';
                    if (selectedIle && optgroup.label !== selectedIle) {
                        optgroup.style.display = 'none';
                    }
                }
            }
        });
        
        // Réinitialiser la sélection si l'île ne correspond pas
        if (selectedIle) {
            const selectedOption = villeSelect.options[villeSelect.selectedIndex];
            if (selectedOption.parentElement.tagName === 'OPTGROUP' && 
                selectedOption.parentElement.label !== selectedIle) {
                villeSelect.value = '';
            }
        }
    }

    // Appliquer les filtres
    applyFilters() {
        this.collectFilters();
        this.currentPage = 1;
        this.updateURL();
        this.loadBoutiques();
    }

    // Collecter les valeurs des filtres
    collectFilters() {
        this.filters = {
            ile: document.getElementById('filtreIle')?.value || '',
            ville: document.getElementById('filtreVille')?.value || '',
            quartier: document.getElementById('filtreQuartier')?.value || '',
            categorie: document.getElementById('filtreCategorie')?.value || '',
            qualite: document.getElementById('filtreQualite')?.value || '',
            recherche: document.getElementById('rechercheNom')?.value || '',
            tri: document.getElementById('triBoutiques')?.value || 'note',
            page: 1
        };
    }

    // Réinitialiser les filtres
    resetFilters() {
        // Réinitialiser tous les champs de formulaire
        document.querySelectorAll('.filtres-form select, .filtres-form input').forEach(element => {
            if (element.type === 'text') {
                element.value = '';
            } else if (element.tagName === 'SELECT') {
                element.value = '';
            }
        });
        
        // Réinitialiser le tri
        const triSelect = document.getElementById('triBoutiques');
        if (triSelect) triSelect.value = 'note';
        
        // Appliquer les filtres réinitialisés
        this.applyFilters();
    }

    // Mettre à jour l'URL avec les filtres actuels
    updateURL() {
        const params = new URLSearchParams();
        
        Object.entries(this.filters).forEach(([key, value]) => {
            if (value && key !== 'page') {
                params.set(key, value);
            }
        });
        
        if (this.currentPage > 1) {
            params.set('page', this.currentPage);
        }
        
        const newUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
        window.history.pushState({}, '', newUrl);
    }

    // Aller à une page spécifique
    goToPage(page) {
        if (page >= 1 && page <= this.totalPages) {
            this.currentPage = page;
            this.filters.page = page;
            this.updateURL();
            this.loadBoutiques();
            this.scrollToResults();
        }
    }

    // Faire défiler jusqu'aux résultats
    scrollToResults() {
        const resultsSection = document.querySelector('.resultats-boutiques');
        if (resultsSection) {
            resultsSection.scrollIntoView({ behavior: 'smooth' });
        }
    }

    // Charger les boutiques via AJAX
    async loadBoutiques() {
        if (this.isLoading) return;
        
        this.isLoading = true;
        this.showLoading();
        
        try {
            const response = await fetch(this.apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(this.filters)
            });
            
            if (!response.ok) {
                throw new Error('Erreur réseau');
            }
            
            const data = await response.json();
            
            if (data.success) {
                this.renderBoutiques(data.boutiques);
                this.updatePagination(data.pagination);
                this.updateStats(data.stats);
                this.updateFilters(data.filters || {});
            } else {
                this.showError(data.message || 'Erreur lors du chargement des boutiques');
            }
        } catch (error) {
            console.error('Erreur:', error);
            this.showError('Une erreur est survenue. Veuillez réessayer.');
        } finally {
            this.isLoading = false;
            this.hideLoading();
        }
    }

    // Afficher les boutiques
    renderBoutiques(boutiques) {
        const container = document.getElementById('listeBoutiques');
        const noResults = document.querySelector('.no-results');
        
        if (!container) return;
        
        if (!boutiques || boutiques.length === 0) {
            container.innerHTML = `
                <div class="no-results" style="grid-column: 1 / -1; text-align: center; padding: 3rem;">
                    <h3>Aucune boutique trouvée</h3>
                    <p>Essayez de modifier vos critères de recherche ou consultez toutes nos boutiques.</p>
                    <a href="bout.php" class="btn-primaire">Voir toutes les boutiques</a>
                </div>
            `;
            return;
        }
        
        container.innerHTML = boutiques.map(boutique => this.createBoutiqueCard(boutique)).join('');
    }

    // Créer une carte de boutique
    createBoutiqueCard(boutique) {
        const badge = this.getQualityBadge(boutique.qualite);
        const rating = boutique.avg_rating || boutique.note_moyenne || 0;
        const stars = this.generateStars(rating);
        
        // Gestion de l'image
        let image = this.baseUrl + 'assets/images/default-store.png';
        if (boutique.photo_boutique) {
            image = this.baseUrl + boutique.photo_boutique;
        } else if (boutique.logo_url) {
            image = this.baseUrl + boutique.logo_url;
        }
        
        // Description tronquée
        const description = boutique.description || '';
        const shortDescription = description.length > 100 ? 
            description.substring(0, 100) + '...' : description;
        
        return `
            <div class="boutique-card ${badge ? badge.class : 'standard'}">
                ${badge ? `<div class="shop-badge">${badge.text}</div>` : ''}
                
                <div class="boutique-image">
                    <img src="${image}" 
                         alt="${this.escapeHtml(boutique.nom_boutique)}"
                         onerror="this.src='${this.baseUrl}assets/images/default-store.png'">
                </div>
                
                <div class="boutique-info">
                    <h3>${this.escapeHtml(boutique.nom_boutique)}</h3>
                    <div class="boutique-meta">
                        <span class="boutique-rating">${stars} ${rating.toFixed(1)}/5</span>
                        <span class="boutique-location">
                            📍 ${this.escapeHtml(boutique.nom_ville || 'Non spécifié')}
                            ${boutique.nom_quartier ? ', ' + this.escapeHtml(boutique.nom_quartier) : ''}
                        </span>
                    </div>
                    <p class="boutique-description">${this.escapeHtml(shortDescription)}</p>
                    
                    <div class="boutique-stats">
                        <span class="stat">
                            <strong>${boutique.produits_count || 0}</strong> produits
                        </span>
                        <span class="stat">
                            <strong>${boutique.ventes_totales || 0}</strong> ventes
                        </span>
                    </div>
                    
                    <div class="boutique-tags">
                        ${boutique.methode_production === 'bio' ? '<span class="tag">Bio</span>' : ''}
                        <span class="tag">Local</span>
                        ${boutique.telephone_boutique ? '<span class="tag">📞 Contact</span>' : ''}
                    </div>
                </div>
                
                <div class="boutique-actions">
                    <a href="boutique-details.php?id=${boutique.id_boutique}" class="btn-primaire">Voir la boutique</a>
                    ${boutique.telephone_boutique ? 
                        `<a href="tel:${this.escapeHtml(boutique.telephone_boutique)}" class="btn-secondaire">Contacter</a>` : 
                        '<button class="btn-secondaire" disabled>Contacter</button>'
                    }
                </div>
            </div>
        `;
    }

    // Générer les étoiles
    generateStars(rating) {
        if (!rating || rating === 0) return '☆☆☆☆☆';
        
        const fullStars = Math.floor(rating);
        const halfStar = (rating - fullStars) >= 0.5;
        const emptyStars = 5 - fullStars - (halfStar ? 1 : 0);
        
        let stars = '★'.repeat(fullStars);
        if (halfStar) stars += '½';
        stars += '☆'.repeat(emptyStars);
        
        return stars;
    }

    // Obtenir le badge de qualité
    getQualityBadge(qualite) {
        if (!qualite) return null;
        
        switch(qualite) {
            case 'premium':
                return { text: '⭐ Premium', class: 'premium' };
            case 'recommandé':
                return { text: '👍 Recommandé', class: 'standard' };
            case 'bio':
                return { text: '🌱 Bio', class: 'standard' };
            case 'nouveau':
                return { text: '🆕 Nouveau', class: 'new' };
            default:
                return null;
        }
    }

    // Mettre à jour la pagination
    updatePagination(pagination) {
        const paginationContainer = document.querySelector('.pagination');
        if (!paginationContainer) return;
        
        this.totalPages = pagination.total_pages || 1;
        this.currentPage = pagination.current_page || 1;
        
        let paginationHTML = '';
        
        // Bouton précédent
        if (this.currentPage > 1) {
            paginationHTML += `
                <a href="#" class="btn-pagination prev" data-page="${this.currentPage - 1}">
                    ← Précédent
                </a>
            `;
        } else {
            paginationHTML += `<span class="btn-pagination prev disabled">← Précédent</span>`;
        }
        
        // Info page
        paginationHTML += `
            <span class="page-info">
                Page ${this.currentPage} sur ${this.totalPages}
            </span>
        `;
        
        // Bouton suivant
        if (this.currentPage < this.totalPages) {
            paginationHTML += `
                <a href="#" class="btn-pagination next" data-page="${this.currentPage + 1}">
                    Suivant →
                </a>
            `;
        } else {
            paginationHTML += `<span class="btn-pagination next disabled">Suivant →</span>`;
        }
        
        paginationContainer.innerHTML = paginationHTML;
    }

    // Mettre à jour les statistiques
    updateStats(stats) {
        // Mettre à jour le nombre de résultats
        const nombreResultats = document.getElementById('nombreResultats');
        if (nombreResultats && stats.total_boutiques !== undefined) {
            nombreResultats.textContent = `${stats.total_boutiques} boutique${stats.total_boutiques > 1 ? 's' : ''} trouvée${stats.total_boutiques > 1 ? 's' : ''}`;
        }
        
        // Mettre à jour le titre des résultats
        const resultatsTitre = document.getElementById('resultatsTitre');
        if (resultatsTitre) {
            if (this.filters.recherche) {
                resultatsTitre.textContent = `Résultats pour : ${this.escapeHtml(this.filters.recherche)}`;
            } else if (Object.values(this.filters).some(value => value && value !== 'note')) {
                resultatsTitre.textContent = 'Boutiques filtrées';
            } else {
                resultatsTitre.textContent = 'Toutes les Boutiques';
            }
        }
    }

    // Mettre à jour les filtres (si nécessaire)
    updateFilters(filters) {
        // Cette fonction peut être utilisée pour mettre à jour les filtres dynamiquement
        // Par exemple, pour charger les villes en fonction de l'île sélectionnée
    }

    // Afficher le chargement
    showLoading() {
        const container = document.getElementById('listeBoutiques');
        if (container) {
            container.innerHTML = `
                <div class="loading" style="grid-column: 1 / -1; text-align: center; padding: 3rem;">
                    <div class="spinner"></div>
                    <p>Chargement des boutiques...</p>
                </div>
            `;
        }
        
        // Désactiver les boutons
        document.querySelectorAll('.btn-pagination, .filtres-actions button').forEach(btn => {
            btn.disabled = true;
        });
    }

    // Cacher le chargement
    hideLoading() {
        // Réactiver les boutons
        document.querySelectorAll('.btn-pagination, .filtres-actions button').forEach(btn => {
            btn.disabled = false;
        });
    }

    // Afficher une erreur
    showError(message) {
        const container = document.getElementById('listeBoutiques');
        if (container) {
            container.innerHTML = `
                <div class="error" style="grid-column: 1 / -1; text-align: center; padding: 3rem; color: #dc3545;">
                    <h3>Erreur</h3>
                    <p>${message}</p>
                    <button onclick="boutiquesManager.loadBoutiques()" class="btn-primaire">
                        Réessayer
                    </button>
                </div>
            `;
        }
    }

    // Échapper le HTML pour la sécurité
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

// Initialiser le gestionnaire quand la page est chargée
document.addEventListener('DOMContentLoaded', () => {
    window.boutiquesManager = new BoutiquesManager();
});