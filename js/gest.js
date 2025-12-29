// gest.js - Version complète avec AJAX intégré

// Variables globales
let currentGerantId = null;
let currentBoutiqueId = null;
let revenueChart = null;
const API_URL = 'gest_ajax.php';

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    // Récupérer les IDs de session depuis PHP (injectés dans la page)
    if (typeof BOUTIQUE_ID !== 'undefined') {
        currentBoutiqueId = BOUTIQUE_ID;
    }
    if (typeof GERANT_ID !== 'undefined') {
        currentGerantId = GERANT_ID;
    }
    
    // Initialiser les fonctionnalités
    initNavigation();
    initForms();
    initFilters();
    initModals();
    
    // Charger les données initiales
    loadInitialData();
    
    // Configurer les événements
    setupEventListeners();
});

// Fonction pour initialiser la navigation
function initNavigation() {
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.querySelector('.sidebar');
    const closeMenu = document.querySelector('.close-menu');
    const overlay = document.querySelector('.overlay');
    
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', function() {
            sidebar.classList.add('open');
            overlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        });
    }
    
    if (closeMenu) {
        closeMenu.addEventListener('click', function() {
            sidebar.classList.remove('open');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        });
    }
    
    if (overlay) {
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('open');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        });
    }
    
    // Navigation entre sections
    const menuLinks = document.querySelectorAll('.menu-link');
    menuLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            const sectionId = this.getAttribute('data-section');
            
            // Retirer la classe active de tous les liens et sections
            menuLinks.forEach(item => item.classList.remove('active'));
            document.querySelectorAll('.content-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Ajouter la classe active au lien cliqué
            this.classList.add('active');
            
            // Afficher la section correspondante
            const targetSection = document.getElementById(sectionId);
            if (targetSection) {
                targetSection.classList.add('active');
                
                // Charger les données spécifiques à la section
                switch(sectionId) {
                    case 'liste-produits':
                        loadProduits();
                        break;
                    case 'liste-actualites':
                        loadActualites();
                        break;
                    case 'commandes':
                        loadCommandes();
                        break;
                    case 'suivi-financier':
                        loadStatistiques();
                        break;
                    case 'historique':
                        loadHistorique();
                        break;
                }
            }
            
            // Mettre à jour l'URL
            history.pushState(null, '', `#${sectionId}`);
        });
    });
    
    // Gérer le hash dans l'URL
    if (window.location.hash) {
        const sectionId = window.location.hash.substring(1);
        const menuLink = document.querySelector(`.menu-link[data-section="${sectionId}"]`);
        if (menuLink) {
            menuLink.click();
        }
    }
}

// Fonction pour initialiser les formulaires
function initForms() {
    // Formulaire produit
    const formProduit = document.getElementById('form-produit');
    if (formProduit) {
        formProduit.addEventListener('submit', function(e) {
            e.preventDefault();
            ajouterProduit();
        });
        
        // Afficher/masquer le champ prix de solde
        const soldeSelect = document.getElementById('solde-produit');
        const prixSoldeContainer = document.getElementById('prix-solde-container');
        
        if (soldeSelect && prixSoldeContainer) {
            soldeSelect.addEventListener('change', function() {
                if (this.value === '1') {
                    prixSoldeContainer.style.display = 'block';
                } else {
                    prixSoldeContainer.style.display = 'none';
                }
            });
        }
    }
    
    // Formulaire actualité
    const formActualite = document.getElementById('form-actualite');
    if (formActualite) {
        formActualite.addEventListener('submit', function(e) {
            e.preventDefault();
            ajouterActualite();
        });
    }
}

// Fonction pour initialiser les filtres
function initFilters() {
    // Filtres produits
    const searchProduits = document.getElementById('search-produits');
    const filterStatut = document.getElementById('filter-statut');
    const filterSolde = document.getElementById('filter-solde');
    const filterCategorieProduit = document.getElementById('filter-categorie-produit');
    
    if (searchProduits) searchProduits.addEventListener('input', debounce(loadProduits, 300));
    if (filterStatut) filterStatut.addEventListener('change', loadProduits);
    if (filterSolde) filterSolde.addEventListener('change', loadProduits);
    if (filterCategorieProduit) filterCategorieProduit.addEventListener('change', loadProduits);
    
    // Filtres actualités
    const searchActualites = document.getElementById('search-actualites');
    const filterCategorie = document.getElementById('filter-categorie');
    const filterStatutActualite = document.getElementById('filter-statut-actualite');
    
    if (searchActualites) searchActualites.addEventListener('input', debounce(loadActualites, 300));
    if (filterCategorie) filterCategorie.addEventListener('change', loadActualites);
    if (filterStatutActualite) filterStatutActualite.addEventListener('change', loadActualites);
    
    // Filtres commandes
    const filterTabs = document.querySelectorAll('.filter-tab');
    filterTabs.forEach(tab => {
        tab.addEventListener('click', function() {
            document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            loadCommandes();
        });
    });
    
    const searchCommandes = document.getElementById('search-commandes');
    if (searchCommandes) {
        searchCommandes.addEventListener('input', debounce(loadCommandes, 300));
    }
    
    // Dates pour les commandes
    const dateStartCommande = document.getElementById('date-start-commande');
    const dateEndCommande = document.getElementById('date-end-commande');
    
    if (dateStartCommande) dateStartCommande.addEventListener('change', loadCommandes);
    if (dateEndCommande) dateEndCommande.addEventListener('change', loadCommandes);
    
    // Filtres historique
    const historyFilters = document.querySelectorAll('.filter-btn');
    historyFilters.forEach(filter => {
        filter.addEventListener('click', function() {
            historyFilters.forEach(f => f.classList.remove('active'));
            this.classList.add('active');
            loadHistorique();
        });
    });
    
    const dateStartHist = document.getElementById('date-start-hist');
    const dateEndHist = document.getElementById('date-end-hist');
    const btnRefreshHist = document.getElementById('btn-refresh-hist');
    
    if (dateStartHist) dateStartHist.addEventListener('change', loadHistorique);
    if (dateEndHist) dateEndHist.addEventListener('change', loadHistorique);
    if (btnRefreshHist) btnRefreshHist.addEventListener('click', loadHistorique);
}

// Fonction pour initialiser les modals
function initModals() {
    // Fermer les modals
    document.querySelectorAll('.modal-close').forEach(btn => {
        btn.addEventListener('click', function() {
            this.closest('.modal').style.display = 'none';
        });
    });
    
    // Modal commande détail
    document.addEventListener('click', function(e) {
        if (e.target.closest('.btn-details')) {
            const row = e.target.closest('tr');
            const commandeId = row.dataset.id;
            ouvrirModalCommande(commandeId);
        }
    });
    
    // Sauvegarder produit
    const btnSaveProduit = document.getElementById('btn-save-produit');
    if (btnSaveProduit) {
        btnSaveProduit.addEventListener('click', function() {
            sauvegarderProduit();
        });
    }
    
    // Sauvegarder actualité
    const btnSaveActualite = document.getElementById('btn-save-actualite');
    if (btnSaveActualite) {
        btnSaveActualite.addEventListener('click', function() {
            sauvegarderActualite();
        });
    }
}

// Fonction pour configurer les événements
function setupEventListeners() {
    // Gestion des boutons d'action
    document.addEventListener('click', function(e) {
        // Suppression produit
        if (e.target.closest('.btn-supprimer')) {
            const row = e.target.closest('tr');
            const id = row.dataset.id;
            const nom = row.querySelector('.product-info strong').textContent;
            confirmerSuppression('produit', id, nom);
        }
        
        // Suppression actualité
        if (e.target.closest('.btn-supprimer-actualite')) {
            const card = e.target.closest('.actualite-card');
            const id = card.dataset.id;
            const titre = card.querySelector('.actualite-titre').textContent;
            confirmerSuppression('actualite', id, titre);
        }
        
        // Modification produit
        if (e.target.closest('.btn-edit')) {
            const row = e.target.closest('tr');
            const id = row.dataset.id;
            ouvrirModalEditProduit(id);
        }
        
        // Modification actualité
        if (e.target.closest('.btn-modifier')) {
            const card = e.target.closest('.actualite-card');
            const id = card.dataset.id;
            ouvrirModalEditActualite(id);
        }
        
        // Traitement commande
        if (e.target.closest('.accepter')) {
            const row = e.target.closest('tr');
            const id = row.dataset.id;
            traiterCommande(id, 'accepter');
        }
        
        if (e.target.closest('.refuser')) {
            const row = e.target.closest('tr');
            const id = row.dataset.id;
            traiterCommande(id, 'refuser');
        }
    });
    
    // Déconnexion
    const logoutBtn = document.getElementById('logout');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function() {
            if (confirm('Êtes-vous sûr de vouloir vous déconnecter ?')) {
                window.location.href = 'logout.php';
            }
        });
    }
    
    // Export commandes
    const exportBtn = document.getElementById('export-commandes');
    if (exportBtn) {
        exportBtn.addEventListener('click', exporterCommandes);
    }
    
    // Graphique période
    const chartPeriod = document.getElementById('chart-period');
    if (chartPeriod) {
        chartPeriod.addEventListener('change', loadStatistiques);
    }
    
    // Adaptation responsive
    window.addEventListener('resize', adapterInterface);
}

// Fonction pour adapter l'interface
function adapterInterface() {
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.overlay');
    
    if (window.innerWidth > 1024) {
        sidebar.classList.remove('open');
        overlay.classList.remove('active');
        document.body.style.overflow = '';
    }
}

// Fonction pour charger les données initiales
function loadInitialData() {
    loadProduits();
    loadActualites();
    loadCommandes();
    loadStatistiques();
    loadHistorique();
}

// =================== FONCTIONS AJAX ===================

// Charger les produits
function loadProduits() {
    const search = document.getElementById('search-produits')?.value || '';
    const statut = document.getElementById('filter-statut')?.value || 'all';
    const solde = document.getElementById('filter-solde')?.value || 'all';
    const categorie = document.getElementById('filter-categorie-produit')?.value || 'all';
    
    showLoading('produits-tbody');
    
    const params = new URLSearchParams({
        action: 'get_produits',
        search: search,
        statut: statut,
        solde: solde,
        categorie: categorie
    });
    
    fetch(`${API_URL}?${params}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                afficherProduits(data.produits);
            } else {
                showNotification(data.error || 'Erreur lors du chargement des produits', 'error');
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            showNotification('Erreur de connexion au serveur', 'error');
        });
}

// Afficher les produits
function afficherProduits(produits) {
    const tbody = document.getElementById('produits-tbody');
    if (!tbody) return;
    
    tbody.innerHTML = '';
    
    if (produits.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center">
                    <div class="empty-state">
                        <i class="fas fa-box-open fa-3x mb-3"></i>
                        <p>Aucun produit trouvé</p>
                    </div>
                </td>
            </tr>
        `;
        return;
    }
    
    produits.forEach(produit => {
        const row = document.createElement('tr');
        row.dataset.id = produit.id_produit;
        
        const couleur = getRandomColor();
        const imageHTML = produit.image_principale && produit.image_principale !== 'default-product.png' ?
            `<img src="../uploads/${produit.image_principale}" alt="${produit.nom_produit}">` :
            `<i class="fas fa-box"></i>`;
        
        row.innerHTML = `
            <td>
                <div class="product-info">
                    <div class="product-img" style="background-color: ${couleur};">${imageHTML}</div>
                    <div>
                        <strong>${produit.nom_produit}</strong>
                        <small>${produit.description.substring(0, 50)}${produit.description.length > 50 ? '...' : ''}</small>
                        <div class="product-category">${produit.nom_categorie}</div>
                    </div>
                </div>
            </td>
            <td><span class="price">${formatCurrency(produit.prix)}</span></td>
            <td>${produit.nom_categorie}</td>
            <td><span class="quantity ${produit.quantite_stock <= 0 ? 'text-danger' : ''}">${produit.quantite_stock}</span></td>
            <td><span class="badge ${produit.en_solde ? 'badge-solde' : ''}">${produit.en_solde ? 'Oui' : 'Non'}</span></td>
            <td><span class="badge ${getStatutClass(produit.statut)}">${getStatutText(produit.statut)}</span></td>
            <td>${formatDate(produit.date_publication)}</td>
            <td>
                <div class="action-buttons">
                    <button class="btn-edit" title="Modifier">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn-supprimer" title="Supprimer">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        `;
        
        tbody.appendChild(row);
    });
    
    // Mettre à jour le compteur
    updateProduitsCount(produits.length);
}

// Charger les actualités
function loadActualites() {
    const search = document.getElementById('search-actualites')?.value || '';
    const categorie = document.getElementById('filter-categorie')?.value || 'all';
    const statut = document.getElementById('filter-statut-actualite')?.value || 'all';
    
    showLoading('actualites-container');
    
    const params = new URLSearchParams({
        action: 'get_actualites',
        search: search,
        categorie: categorie,
        statut: statut
    });
    
    fetch(`${API_URL}?${params}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                afficherActualites(data.actualites);
            } else {
                showNotification(data.error || 'Erreur lors du chargement des actualités', 'error');
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            showNotification('Erreur de connexion au serveur', 'error');
        });
}

// Afficher les actualités
function afficherActualites(actualites) {
    const container = document.getElementById('actualites-container');
    if (!container) return;
    
    container.innerHTML = '';
    
    if (actualites.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-newspaper fa-3x mb-3"></i>
                <h3>Aucune actualité trouvée</h3>
                <p>Commencez par publier votre première actualité</p>
            </div>
        `;
        return;
    }
    
    actualites.forEach(actualite => {
        const card = document.createElement('div');
        card.className = 'actualite-card';
        card.dataset.id = actualite.id_actualite;
        
        const categorieIcon = getCategorieIcon(actualite.categorie);
        const categorieText = getCategorieText(actualite.categorie);
        const timeAgo = getTimeAgo(actualite.date_publication);
        
        card.innerHTML = `
            <div class="actualite-header">
                <span class="actualite-categorie ${actualite.categorie}">
                    <i class="fas ${categorieIcon}"></i> ${categorieText}
                </span>
                <span class="actualite-date">
                    <i class="far fa-calendar"></i> ${formatDate(actualite.date_publication)}
                </span>
            </div>
            <div class="actualite-body">
                <h3 class="actualite-titre">${actualite.titre}</h3>
                <p class="actualite-contenu">${actualite.contenu.substring(0, 150)}${actualite.contenu.length > 150 ? '...' : ''}</p>
                <div class="actualite-meta">
                    <span><i class="far fa-eye"></i> ${actualite.nombre_vues} vue${actualite.nombre_vues !== 1 ? 's' : ''}</span>
                    <span><i class="far fa-clock"></i> ${timeAgo}</span>
                </div>
            </div>
            <div class="actualite-actions">
                <button class="btn-modifier">
                    <i class="fas fa-edit"></i> Modifier
                </button>
                <button class="btn-supprimer-actualite">
                    <i class="fas fa-trash"></i> Supprimer
                </button>
            </div>
        `;
        
        container.appendChild(card);
    });
    
    updateActualitesCount(actualites.length);
}

// Charger les commandes
function loadCommandes() {
    const filter = document.querySelector('.filter-tab.active')?.dataset.filter || 'all';
    const search = document.getElementById('search-commandes')?.value || '';
    const dateStart = document.getElementById('date-start-commande')?.value || '';
    const dateEnd = document.getElementById('date-end-commande')?.value || '';
    
    showLoading('commandes-tbody');
    
    const params = new URLSearchParams({
        action: 'get_commandes',
        filter: filter,
        search: search,
        date_start: dateStart,
        date_end: dateEnd
    });
    
    fetch(`${API_URL}?${params}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                afficherCommandes(data.commandes);
                updateStatsCommandes(data.commandes);
            } else {
                showNotification(data.error || 'Erreur lors du chargement des commandes', 'error');
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            showNotification('Erreur de connexion au serveur', 'error');
        });
}

// Afficher les commandes
function afficherCommandes(commandes) {
    const tbody = document.getElementById('commandes-tbody');
    if (!tbody) return;
    
    tbody.innerHTML = '';
    
    if (commandes.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center">
                    <div class="empty-state">
                        <i class="fas fa-shopping-cart fa-3x mb-3"></i>
                        <p>Aucune commande trouvée</p>
                    </div>
                </td>
            </tr>
        `;
        return;
    }
    
    let totalGeneral = 0;
    
    commandes.forEach(commande => {
        const row = document.createElement('tr');
        row.dataset.id = commande.id_commande;
        
        const statut = commande.statut_paiement;
        row.dataset.status = statut === 'paye' ? 'accepted' : 
                           statut === 'echec' ? 'rejected' : 
                           statut === 'en_attente' ? 'pending' : 'other';
        
        const produits = commande.produits ? commande.produits.split(', ') : [];
        const produitsList = produits.slice(0, 2).join(', ');
        const plusText = produits.length > 2 ? `... (+${produits.length - 2})` : '';
        
        const total = parseFloat(commande.montant_final) || 0;
        totalGeneral += total;
        
        row.innerHTML = `
            <td>
                <strong>${commande.numero_commande}</strong>
            </td>
            <td>
                <div class="client-info">
                    <div class="client-avatar">${getInitials(commande.nom_livraison)}</div>
                    <div>
                        <strong>${commande.nom_livraison}</strong>
                        <small>${commande.email_livraison || ''}</small>
                    </div>
                </div>
            </td>
            <td><a href="tel:${commande.telephone_livraison}" class="phone-link">${formatPhone(commande.telephone_livraison)}</a></td>
            <td>${produitsList}${plusText}</td>
            <td class="total">${formatCurrency(total)}</td>
            <td>${formatDateTime(commande.date_commande)}</td>
            <td><span class="badge ${getStatutCommandeClass(statut)}">${getStatutCommandeText(statut)}</span></td>
            <td>
                <div class="action-buttons">
                    ${statut === 'en_attente' ? `
                        <button class="accepter" title="Accepter">
                            <i class="fas fa-check"></i>
                        </button>
                        <button class="refuser" title="Refuser">
                            <i class="fas fa-times"></i>
                        </button>
                    ` : ''}
                    <button class="btn-details" title="Détails">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </td>
        `;
        
        tbody.appendChild(row);
    });
    
    // Mettre à jour le total général
    document.getElementById('total-general').textContent = formatCurrency(totalGeneral);
}

// Charger les statistiques
function loadStatistiques() {
    const period = document.getElementById('chart-period')?.value || '30';
    
    const params = new URLSearchParams({
        action: 'get_statistiques',
        period: period
    });
    
    fetch(`${API_URL}?${params}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateStatsCards(data.stats);
                updateRevenueChart(data.stats.revenue_data);
                updateTopProducts(data.stats.top_produits);
            }
        })
        .catch(error => console.error('Erreur:', error));
}

// Mettre à jour les cartes de statistiques
function updateStatsCards(stats) {
    if (stats.commandes) {
        const statValues = document.querySelectorAll('.stat-card .stat-value');
        if (statValues.length >= 4) {
            statValues[0].textContent = stats.commandes.en_attente || 0;
            statValues[1].textContent = stats.commandes.acceptees || 0;
            statValues[2].textContent = stats.commandes.refusees || 0;
            statValues[3].textContent = formatCurrency(stats.commandes.total || 0);
        }
    }
    
    // Mettre à jour les badges du menu
    updateMenuBadges(stats);
}

// Mettre à jour le graphique des revenus
function updateRevenueChart(revenueData) {
    const ctx = document.getElementById('revenue-chart');
    if (!ctx) return;
    
    const noDataDiv = document.getElementById('chart-no-data');
    
    if (!revenueData || revenueData.length === 0) {
        if (revenueChart) {
            revenueChart.destroy();
            revenueChart = null;
        }
        if (noDataDiv) noDataDiv.style.display = 'flex';
        return;
    }
    
    if (noDataDiv) noDataDiv.style.display = 'none';
    
    const labels = revenueData.map(item => item.date);
    const data = revenueData.map(item => item.revenue);
    
    if (revenueChart) {
        revenueChart.destroy();
    }
    
    revenueChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Revenus (KMF)',
                data: data,
                borderColor: '#3498db',
                backgroundColor: 'rgba(52, 152, 219, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return formatCurrency(value);
                        }
                    }
                }
            }
        }
    });
}

// Mettre à jour les produits populaires
function updateTopProducts(produits) {
    const container = document.querySelector('.products-list');
    if (!container) return;
    
    container.innerHTML = '';
    
    if (!produits || produits.length === 0) {
        container.innerHTML = '<div class="empty-state"><p>Aucun produit vendu ce mois-ci</p></div>';
        return;
    }
    
    produits.forEach((produit, index) => {
        const item = document.createElement('div');
        item.className = 'product-item';
        item.innerHTML = `
            <span class="product-rank">${index + 1}</span>
            <span class="product-name">${produit.nom_produit}</span>
            <span class="product-revenue">${formatCurrency(produit.revenus || 0)}</span>
        `;
        container.appendChild(item);
    });
}

// Charger l'historique
function loadHistorique() {
    const type = document.querySelector('.filter-btn.active')?.dataset.type || 'all';
    const dateStart = document.getElementById('date-start-hist')?.value || '';
    const dateEnd = document.getElementById('date-end-hist')?.value || '';
    
    showLoading('history-timeline');
    
    const params = new URLSearchParams({
        action: 'get_historique',
        type: type,
        date_start: dateStart,
        date_end: dateEnd
    });
    
    fetch(`${API_URL}?${params}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                afficherHistorique(data.historique);
            }
        })
        .catch(error => console.error('Erreur:', error));
}

// Afficher l'historique
function afficherHistorique(historique) {
    const container = document.getElementById('history-timeline');
    if (!container) return;
    
    container.innerHTML = '';
    
    if (!historique || historique.length === 0) {
        container.innerHTML = `
            <div class="empty-history">
                <i class="fas fa-history fa-3x mb-3"></i>
                <p>Aucune activité récente</p>
            </div>
        `;
        return;
    }
    
    historique.forEach(item => {
        const div = document.createElement('div');
        div.className = 'history-item';
        
        div.innerHTML = `
            <div class="history-icon ${getTypeActionClass(item.type_action)}">
                <i class="fas ${getTypeActionIcon(item.type_action)}"></i>
            </div>
            <div class="history-content">
                <h4>${item.action}</h4>
                <p>${item.details}</p>
                <div class="history-meta">
                    <span><i class="far fa-clock"></i> ${formatDateTime(item.date_action)}</span>
                    <span><i class="fas fa-tag"></i> ${getTypeActionText(item.type_action)}</span>
                </div>
            </div>
        `;
        
        container.appendChild(div);
    });
}

// =================== FONCTIONS CRUD ===================

// Ajouter un produit
function ajouterProduit() {
    const nom = document.getElementById('nom-produit').value.trim();
    const description = document.getElementById('desc-produit').value.trim();
    const prix = document.getElementById('prix-produit').value;
    const quantite = document.getElementById('quantite-produit').value;
    const categorie = document.getElementById('categorie-produit').value;
    const enSolde = document.getElementById('solde-produit').value === '1';
    
    if (!nom || !description || !prix || !quantite || !categorie) {
        showNotification('Veuillez remplir tous les champs obligatoires', 'error');
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'add_produit');
    formData.append('nom', nom);
    formData.append('description', description);
    formData.append('prix', prix);
    formData.append('quantite', quantite);
    formData.append('categorie', categorie);
    formData.append('en_solde', enSolde ? '1' : '0');
    
    if (enSolde) {
        const prixSolde = document.getElementById('prix-solde-produit').value;
        if (prixSolde) {
            formData.append('prix_solde', prixSolde);
        }
    }
    
    // Gérer l'image
    const imageInput = document.getElementById('image-produit');
    if (imageInput.files[0]) {
        formData.append('image', imageInput.files[0]);
    }
    
    fetch(API_URL, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Produit ajouté avec succès!', 'success');
            document.getElementById('form-produit').reset();
            loadProduits();
            loadStatistiques();
        } else {
            showNotification(data.error || 'Erreur lors de l\'ajout du produit', 'error');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showNotification('Erreur de connexion au serveur', 'error');
    });
}

// Ajouter une actualité
function ajouterActualite() {
    const titre = document.getElementById('titre-actualite').value.trim();
    const contenu = document.getElementById('contenu-actualite').value.trim();
    const categorie = document.getElementById('categorie-actualite').value;
    
    if (!titre || !contenu || !categorie) {
        showNotification('Veuillez remplir tous les champs obligatoires', 'error');
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'add_actualite');
    formData.append('titre', titre);
    formData.append('contenu', contenu);
    formData.append('categorie', categorie);
    
    // Gérer l'image
    const imageInput = document.getElementById('image-actualite');
    if (imageInput.files[0]) {
        formData.append('image', imageInput.files[0]);
    }
    
    fetch(API_URL, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Actualité publiée avec succès!', 'success');
            document.getElementById('form-actualite').reset();
            loadActualites();
        } else {
            showNotification(data.error || 'Erreur lors de la publication', 'error');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showNotification('Erreur de connexion au serveur', 'error');
    });
}

// Traiter une commande
function traiterCommande(commandeId, action) {
    if (!confirm(`Êtes-vous sûr de vouloir ${action} cette commande ?`)) return;
    
    const formData = new FormData();
    formData.append('action', 'traiter_commande');
    formData.append('commande_id', commandeId);
    formData.append('action_type', action);
    
    fetch(API_URL, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(`Commande ${action} avec succès!`, 'success');
            loadCommandes();
            loadStatistiques();
        } else {
            showNotification(data.error || 'Erreur lors du traitement', 'error');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showNotification('Erreur de connexion au serveur', 'error');
    });
}

// Confirmer suppression
function confirmerSuppression(type, id, nom) {
    if (!confirm(`Êtes-vous sûr de vouloir supprimer ${type === 'produit' ? 'le produit' : 'l\'actualité'} "${nom}" ?`)) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', `delete_${type}`);
    formData.append('id', id);
    
    fetch(API_URL, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(`${type === 'produit' ? 'Produit' : 'Actualité'} supprimé avec succès!`, 'success');
            
            if (type === 'produit') {
                loadProduits();
            } else {
                loadActualites();
            }
        } else {
            showNotification(data.error || 'Erreur lors de la suppression', 'error');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showNotification('Erreur de connexion au serveur', 'error');
    });
}

// =================== FONCTIONS UTILITAIRES ===================

// Fonctions de formatage
function formatCurrency(amount) {
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'KMF',
        minimumFractionDigits: 0
    }).format(amount);
}

function formatDate(dateStr) {
    const date = new Date(dateStr);
    return date.toLocaleDateString('fr-FR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
    });
}

function formatDateTime(dateStr) {
    const date = new Date(dateStr);
    return date.toLocaleDateString('fr-FR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function formatPhone(phone) {
    return phone.replace(/(\d{3})(\d{2})(\d{2})(\d{2})/, '$1 $2 $3 $4');
}

function getInitials(name) {
    return name.split(' ').map(word => word[0]).join('').toUpperCase().substring(0, 2);
}

function getRandomColor() {
    const colors = ['#ffeaa7', '#ff7675', '#74b9ff', '#55efc4', '#a29bfe', '#fd79a8', '#fdcb6e'];
    return colors[Math.floor(Math.random() * colors.length)];
}

// Gestion des statuts
function getStatutText(statut) {
    const statuts = {
        'disponible': 'Disponible',
        'epuise': 'Épuisé',
        'en_attente': 'En attente',
        'archive': 'Archivé'
    };
    return statuts[statut] || statut;
}

function getStatutClass(statut) {
    const classes = {
        'disponible': 'badge-success',
        'epuise': 'badge-danger',
        'en_attente': 'badge-warning',
        'archive': 'badge-secondary'
    };
    return classes[statut] || 'badge-secondary';
}

function getStatutCommandeText(statut) {
    const textes = {
        'en_attente': 'En attente',
        'paye': 'Acceptée',
        'echec': 'Refusée',
        'rembourse': 'Remboursée',
        'livre': 'Livrée'
    };
    return textes[statut] || statut;
}

function getStatutCommandeClass(statut) {
    const classes = {
        'en_attente': 'badge-warning',
        'paye': 'badge-success',
        'echec': 'badge-danger',
        'rembourse': 'badge-info',
        'livre': 'badge-primary'
    };
    return classes[statut] || 'badge-secondary';
}

// Gestion des catégories
function getCategorieText(categorie) {
    const categories = {
        'promotion': 'Promotion',
        'nouveaute': 'Nouveauté',
        'evenement': 'Événement',
        'information': 'Information',
        'emploi': 'Emploi',
        'annonce': 'Annonce'
    };
    return categories[categorie] || categorie;
}

function getCategorieIcon(categorie) {
    const icons = {
        'promotion': 'fa-percentage',
        'nouveaute': 'fa-star',
        'evenement': 'fa-calendar-alt',
        'information': 'fa-info-circle',
        'emploi': 'fa-briefcase',
        'annonce': 'fa-bullhorn'
    };
    return icons[categorie] || 'fa-newspaper';
}

// Gestion du temps
function getTimeAgo(dateStr) {
    const date = new Date(dateStr);
    const now = new Date();
    const diff = now - date;
    
    if (diff < 60000) return 'Il y a quelques secondes';
    if (diff < 3600000) return `Il y a ${Math.floor(diff / 60000)} minutes`;
    if (diff < 86400000) return `Il y a ${Math.floor(diff / 3600000)} heures`;
    if (diff < 604800000) return `Il y a ${Math.floor(diff / 86400000)} jours`;
    
    return formatDate(dateStr);
}

// Gestion des types d'action
function getTypeActionText(type) {
    const types = {
        'produit': 'Produit',
        'actualite': 'Actualité',
        'commande': 'Commande',
        'parametre': 'Paramètre'
    };
    return types[type] || type;
}

function getTypeActionClass(type) {
    const classes = {
        'produit': 'success',
        'actualite': 'warning',
        'commande': 'info',
        'parametre': 'secondary'
    };
    return classes[type] || 'info';
}

function getTypeActionIcon(type) {
    const icons = {
        'produit': 'fa-box',
        'actualite': 'fa-newspaper',
        'commande': 'fa-shopping-cart',
        'parametre': 'fa-cog'
    };
    return icons[type] || 'fa-info-circle';
}

// Mettre à jour les compteurs
function updateProduitsCount(count) {
    const element = document.getElementById('produits-count');
    if (element) {
        element.textContent = `${count} produit${count !== 1 ? 's' : ''} trouvé${count !== 1 ? 's' : ''}`;
    }
    const badge = document.getElementById('badge-produits');
    if (badge) {
        badge.textContent = count;
    }
}

function updateActualitesCount(count) {
    const element = document.getElementById('actualites-count');
    if (element) {
        element.textContent = `${count} actualité${count !== 1 ? 's' : ''} publiée${count !== 1 ? 's' : ''}`;
    }
    const badge = document.getElementById('badge-actualites');
    if (badge) {
        badge.textContent = count;
    }
}

function updateStatsCommandes(commandes) {
    let enAttente = 0;
    let acceptees = 0;
    let refusees = 0;
    let total = 0;
    
    commandes.forEach(commande => {
        const statut = commande.statut_paiement;
        const montant = parseFloat(commande.montant_final) || 0;
        
        if (statut === 'en_attente') enAttente++;
        if (statut === 'paye') acceptees++;
        if (statut === 'echec') refusees++;
        total += montant;
    });
    
    // Mettre à jour les badges du menu
    const badge = document.getElementById('badge-commandes');
    if (badge) {
        badge.textContent = enAttente;
    }
}

function updateMenuBadges(stats) {
    // Mettre à jour tous les badges du menu
    if (stats.commandes) {
        const badgeCommandes = document.getElementById('badge-commandes');
        if (badgeCommandes) {
            badgeCommandes.textContent = stats.commandes.en_attente || 0;
        }
    }
}

// Fonctions pour les modals
function ouvrirModalCommande(commandeId) {
    // À implémenter selon vos besoins
    showNotification(`Détails de la commande ${commandeId} - Fonctionnalité en développement`, 'info');
}

function ouvrirModalEditProduit(produitId) {
    // À implémenter selon vos besoins
    showNotification(`Édition du produit ${produitId} - Fonctionnalité en développement`, 'info');
}

function ouvrirModalEditActualite(actualiteId) {
    // À implémenter selon vos besoins
    showNotification(`Édition de l'actualité ${actualiteId} - Fonctionnalité en développement`, 'info');
}

function sauvegarderProduit() {
    // À implémenter selon vos besoins
    showNotification('Sauvegarde produit - Fonctionnalité en développement', 'info');
}

function sauvegarderActualite() {
    // À implémenter selon vos besoins
    showNotification('Sauvegarde actualité - Fonctionnalité en développement', 'info');
}

// Fonction pour exporter les commandes
function exporterCommandes() {
    showNotification('Export CSV - Fonctionnalité en développement', 'info');
}

// Fonction pour afficher l'état de chargement
function showLoading(containerId) {
    const container = document.getElementById(containerId);
    if (container) {
        container.innerHTML = `
            <div class="loading-data">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Chargement...</p>
            </div>
        `;
    }
}

// Fonction debounce pour les recherches
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Fonction pour afficher les notifications (déjà existante)
function showNotification(message, type = 'info') {
    // Garder votre fonction existante
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    
    const icons = {
        success: 'fa-check-circle',
        error: 'fa-exclamation-circle',
        warning: 'fa-exclamation-triangle',
        info: 'fa-info-circle'
    };
    
    notification.innerHTML = `
        <i class="fas ${icons[type]}"></i>
        <span>${message}</span>
        <button class="notification-close"><i class="fas fa-times"></i></button>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('show');
    }, 10);
    
    notification.querySelector('.notification-close').addEventListener('click', function() {
        notification.classList.remove('show');
        setTimeout(() => {
            notification.remove();
        }, 300);
    });
    
    setTimeout(() => {
        if (notification.parentNode) {
            notification.classList.remove('show');
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 300);
        }
    }, 5000);
}

// Rafraîchir automatiquement les données
setInterval(() => {
    if (!document.hidden) {
        loadCommandes();
        loadStatistiques();
    }
}, 30000); // Toutes les 30 secondes