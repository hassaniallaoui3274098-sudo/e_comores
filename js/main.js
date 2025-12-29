// Données des boutiques
const boutiques = [
    {
        id: '1',
        nom: 'Tech Store Comores',
        localisation: 'Moroni, Grande Comore',
        description: 'Votre spécialiste en électronique et high-tech aux Comores. Produits de qualité avec service après-vente.',
        telephone: '+269 3274098',
        email: 'techstore@ecomores.km',
        adresse: 'Rue de la Mosquée, Moroni',
        horaires: 'Lun-Sam: 8h-18h, Dim: 9h-13h',
        logo: '../assets/images/tech-store.jpg',
        produitsCount: 15,
        ventesCount: 342,
        rating: 4.7,
        categories: ['Électronique', 'Téléphonie', 'Informatique'],
        categorie: 'electronique'
    },
    {
        id: '2',
        nom: 'Boutique Naturelle',
        localisation: 'Mutsamudu, Anjouan',
        description: 'Produits naturels et artisanaux des Comores. Huiles essentielles, épices et cosmétiques traditionnels.',
        telephone: '+269 3274099',
        email: 'nature@ecomores.km',
        adresse: 'Centre ville, Mutsamudu',
        horaires: 'Lun-Dim: 7h-20h',
        logo: '../assets/images/nature-store.jpg',
        produitsCount: 8,
        ventesCount: 156,
        rating: 4.9,
        categories: ['Cosmétique', 'Alimentation', 'Artisanat'],
        categorie: 'nature'
    },
    {
        id: '3',
        nom: 'Mode & Style Comores',
        localisation: 'Fomboni, Mohéli',
        description: 'Vêtements traditionnels et modernes, tissus et accessoires de mode des Comores.',
        telephone: '+269 3274100',
        email: 'mode@ecomores.km',
        adresse: 'Marché central, Fomboni',
        horaires: 'Lun-Sam: 7h-19h',
        logo: '../assets/images/mode-store.jpg',
        produitsCount: 12,
        ventesCount: 89,
        rating: 4.6,
        categories: ['Vêtements', 'Accessoires', 'Tissus'],
        categorie: 'mode'
    }
];

let filteredBoutiques = [];

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    initializeBoutiques();
    setupEventListeners();
});

function initializeBoutiques() {
    filteredBoutiques = [...boutiques];
    renderBoutiques();
}

function setupEventListeners() {
    // Recherche
    document.getElementById('searchBoutique').addEventListener('input', debounce(applyFilters, 300));
    
    // Filtres
    document.getElementById('filterLocation').addEventListener('change', applyFilters);
    document.getElementById('filterCategory').addEventListener('change', applyFilters);
    
    // Contact
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('btn-contact')) {
            const phone = e.target.getAttribute('data-boutique-phone');
            contacterBoutique(phone);
        }
    });
}

// Fonction pour créer une carte boutique
function createBoutiqueCard(boutique) {
    return `
        <div class="boutique-card" data-category="${boutique.categorie}">
            <div class="boutique-header">
                <img src="${boutique.logo}" alt="${boutique.nom}" class="boutique-logo" 
                     onerror="this.src='../assets/images/default-store.png'">
                <div class="boutique-info">
                    <h3 class="boutique-name">${boutique.nom}</h3>
                    <p class="boutique-location">📍 ${boutique.localisation}</p>
                    <div class="boutique-stats">
                        <span class="stat">${boutique.produitsCount} produits</span>
                        <span class="stat">⭐ ${boutique.rating}</span>
                        <span class="stat">${boutique.ventesCount} ventes</span>
                    </div>
                </div>
            </div>
            
            <p class="boutique-description">${boutique.description}</p>
            
            <div class="boutique-categories">
                ${boutique.categories.map(cat => 
                    `<span class="category-tag">${cat}</span>`
                ).join('')}
            </div>
            
            <div class="boutique-actions">
                <a href="prod.html?boutique=${boutique.id}" class="btn-primary btn-visiter">
                    🏪 Visiter la boutique
                </a>
                <button class="btn-secondary btn-contact" data-boutique-phone="${boutique.telephone}">
                    📞 ${boutique.telephone}
                </button>
            </div>
        </div>
    `;
}

function renderBoutiques() {
    const container = document.getElementById('listeBoutiques');
    const noResults = document.getElementById('noBoutiques');
    
    if (filteredBoutiques.length === 0) {
        container.innerHTML = '';
        noResults.hidden = false;
        return;
    }
    
    noResults.hidden = true;
    container.innerHTML = filteredBoutiques.map(boutique => createBoutiqueCard(boutique)).join('');
}

function applyFilters() {
    const searchTerm = document.getElementById('searchBoutique').value.toLowerCase().trim();
    const location = document.getElementById('filterLocation').value;
    const category = document.getElementById('filterCategory').value;
    
    filteredBoutiques = boutiques.filter(boutique => {
        const matchesSearch = !searchTerm || 
            boutique.nom.toLowerCase().includes(searchTerm) ||
            boutique.description.toLowerCase().includes(searchTerm) ||
            boutique.localisation.toLowerCase().includes(searchTerm);
        
        const matchesLocation = !location || 
            boutique.localisation.toLowerCase().includes(location);
        
        const matchesCategory = !category || boutique.categorie === category;
        
        return matchesSearch && matchesLocation && matchesCategory;
    });
    
    renderBoutiques();
}

function contacterBoutique(phone) {
    window.open(`tel:${phone}`, '_self');
}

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

// Gestion des filtres avec AJAX
document.addEventListener('DOMContentLoaded', function() {
    const filtresForm = document.querySelector('.filtres-form');
    const listeBoutiques = document.getElementById('listeBoutiques');
    const nombreResultats = document.getElementById('nombreResultats');
    const resultatsTitre = document.getElementById('resultatsTitre');
    const triBoutiques = document.getElementById('triBoutiques');
    const paginationContainer = document.querySelector('.pagination');
    
    let currentPage = 1;
    let totalPages = 1;
    
    // Charger les boutiques initiales
    loadBoutiques();
    
    // Écouteur pour le formulaire de filtres
    filtresForm.addEventListener('submit', function(e) {
        e.preventDefault();
        currentPage = 1;
        loadBoutiques();
    });
    
    // Écouteur pour le tri
    triBoutiques.addEventListener('change', function() {
        document.getElementById('hiddenTri').value = this.value;
        currentPage = 1;
        loadBoutiques();
    });
    
    // Écouteur pour la pagination
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('btn-pagination') && !e.target.classList.contains('disabled')) {
            e.preventDefault();
            
            if (e.target.classList.contains('prev')) {
                if (currentPage > 1) {
                    currentPage--;
                    loadBoutiques();
                }
            } else if (e.target.classList.contains('next')) {
                if (currentPage < totalPages) {
                    currentPage++;
                    loadBoutiques();
                }
            }
        }
    });
    
    // Fonction pour charger les boutiques
    function loadBoutiques() {
        // Récupérer les valeurs des filtres
        const formData = new FormData(filtresForm);
        const params = new URLSearchParams();
        
        for (let [key, value] of formData) {
            if (value) {
                params.append(key, value);
            }
        }
        
        // Ajouter la page
        params.append('page', currentPage);
        params.append('limit', 12);
        
        // Construire l'URL
        const url = `ajax/get_boutiques.php?${params.toString()}`;
        
        // Afficher le chargement
        listeBoutiques.innerHTML = '<div class="loading">Chargement des boutiques...</div>';
        
        // Récupérer les données
        fetch(url)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Mettre à jour le nombre de résultats
                    nombreResultats.textContent = `${data.total} boutique${data.total > 1 ? 's' : ''} trouvée${data.total > 1 ? 's' : ''}`;
                    
                    // Mettre à jour le titre
                    const search = params.get('recherche');
                    if (search) {
                        resultatsTitre.textContent = `Résultats pour : ${search}`;
                    } else if (params.toString()) {
                        resultatsTitre.textContent = 'Boutiques filtrées';
                    } else {
                        resultatsTitre.textContent = 'Toutes les Boutiques';
                    }
                    
                    // Afficher les boutiques
                    displayBoutiques(data.boutiques);
                    
                    // Mettre à jour la pagination
                    totalPages = data.total_pages;
                    updatePagination(data.total_pages);
                    
                    // Mettre à jour l'URL
                    updateURL(params);
                } else {
                    listeBoutiques.innerHTML = `
                        <div class="no-results">
                            <h3>Erreur de chargement</h3>
                            <p>${data.message}</p>
                        </div>
                    `;
                }
            })
            .catch(error => {
                listeBoutiques.innerHTML = `
                    <div class="no-results">
                        <h3>Erreur de connexion</h3>
                        <p>Impossible de charger les boutiques</p>
                    </div>
                `;
            });
    }
    
    // Fonction pour afficher les boutiques
    function displayBoutiques(boutiques) {
        if (boutiques.length === 0) {
            listeBoutiques.innerHTML = `
                <div class="no-results" style="grid-column: 1 / -1; text-align: center; padding: 3rem;">
                    <h3>Aucune boutique trouvée</h3>
                    <p>Essayez de modifier vos critères de recherche ou consultez toutes nos boutiques.</p>
                    <a href="bout.php" class="btn-primaire">Voir toutes les boutiques</a>
                </div>
            `;
            return;
        }
        
        listeBoutiques.innerHTML = '';
        
        boutiques.forEach(boutique => {
            const card = createBoutiqueCard(boutique);
            listeBoutiques.appendChild(card);
        });
    }
    
    // Fonction pour créer une carte de boutique
    function createBoutiqueCard(boutique) {
        const div = document.createElement('div');
        div.className = `boutique-card ${getQualityClass(boutique.qualite)}`;
        
        // Générer les étoiles
        const stars = generateStars(boutique.note);
        
        // Créer le badge de qualité
        let badgeHTML = '';
        if (boutique.qualite) {
            badgeHTML = `<div class="shop-badge">${getQualityText(boutique.qualite)}</div>`;
        }
        
        // Description courte
        const shortDescription = boutique.description && boutique.description.length > 100 ? 
            boutique.description.substring(0, 100) + '...' : 
            boutique.description || '';
        
        div.innerHTML = `
            ${badgeHTML}
            
            <div class="boutique-image">
                <img src="${boutique.image}" 
                     alt="${boutique.nom}"
                     onerror="this.src='../assets/images/default-store.png'">
            </div>
            
            <div class="boutique-info">
                <h3>${boutique.nom}</h3>
                <div class="boutique-meta">
                    <span class="boutique-rating">${stars} ${boutique.note ? boutique.note.toFixed(1) : '0.0'}/5</span>
                    <span class="boutique-location">
                        📍 ${boutique.ville || 'Non spécifié'}
                        ${boutique.quartier ? `, ${boutique.quartier}` : ''}
                    </span>
                </div>
                <p class="boutique-description">${shortDescription}</p>
                
                <div class="boutique-stats">
                    <span class="stat">
                        <strong>${boutique.produits_count || 0}</strong> produits
                    </span>
                    <span class="stat">
                        <strong>${boutique.ventes || 0}</strong> ventes
                    </span>
                </div>
                
                <div class="boutique-tags">
                    ${boutique.methode_production === 'bio' ? '<span class="tag">Bio</span>' : ''}
                    <span class="tag">Local</span>
                    ${boutique.telephone ? '<span class="tag">📞 Contact</span>' : ''}
                </div>
            </div>
            
            <div class="boutique-actions">
                <a href="boutique-details.php?id=${boutique.id}" class="btn-primaire">Voir la boutique</a>
                ${boutique.telephone ? `<a href="tel:${boutique.telephone}" class="btn-secondaire">Contacter</a>` : ''}
            </div>
        `;
        
        return div;
    }
    
    // Fonction pour générer les étoiles
    function generateStars(rating) {
        if (!rating) return '☆☆☆☆☆';
        
        const fullStars = Math.floor(rating);
        const halfStar = (rating - fullStars) >= 0.5;
        const emptyStars = 5 - fullStars - (halfStar ? 1 : 0);
        
        let stars = '★'.repeat(fullStars);
        if (halfStar) stars += '½';
        stars += '☆'.repeat(emptyStars);
        
        return stars;
    }
    
    // Fonction pour obtenir la classe de qualité
    function getQualityClass(qualite) {
        switch(qualite) {
            case 'premium': return 'premium';
            case 'recommandé': return 'standard';
            case 'bio': return 'standard';
            case 'nouveau': return 'new';
            default: return 'standard';
        }
    }
    
    // Fonction pour obtenir le texte de qualité
    function getQualityText(qualite) {
        switch(qualite) {
            case 'premium': return '⭐ Premium';
            case 'recommandé': return '👍 Recommandé';
            case 'bio': return '🌱 Bio';
            case 'nouveau': return '🆕 Nouveau';
            default: return '';
        }
    }
    
    // Fonction pour mettre à jour la pagination
    function updatePagination(totalPages) {
        if (totalPages <= 1) {
            paginationContainer.style.display = 'none';
            return;
        }
        
        paginationContainer.style.display = 'flex';
        
        const prevBtn = paginationContainer.querySelector('.prev');
        const nextBtn = paginationContainer.querySelector('.next');
        const pageInfo = paginationContainer.querySelector('.page-info');
        
        // Mettre à jour l'info de page
        pageInfo.textContent = `Page ${currentPage} sur ${totalPages}`;
        
        // Gérer le bouton précédent
        if (currentPage <= 1) {
            prevBtn.classList.add('disabled');
            prevBtn.onclick = null;
        } else {
            prevBtn.classList.remove('disabled');
        }
        
        // Gérer le bouton suivant
        if (currentPage >= totalPages) {
            nextBtn.classList.add('disabled');
            nextBtn.onclick = null;
        } else {
            nextBtn.classList.remove('disabled');
        }
    }
    
    // Fonction pour mettre à jour l'URL
    function updateURL(params) {
        params.delete('page');
        params.delete('limit');
        
        if (currentPage > 1) {
            params.append('page', currentPage);
        }
        
        const newUrl = params.toString() ? `bout.php?${params.toString()}` : 'bout.php';
        window.history.replaceState({}, '', newUrl);
    }
});