// Configuration
const ITEMS_PER_PAGE = 8;
let allPosts = [];
let filtered = [];
let currentPage = 1;
let boutiquesList = []; // Déclaré mais vide initialement

// Initialisation DOM
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('year').textContent = new Date().getFullYear();
    setupMobileMenu();
    setupEventListeners();
    
    // Charger d'abord les boutiques, PUIS les actualités
    loadBoutiques().then(() => {
        // Une fois les boutiques chargées, charger les actualités
        loadActualites();
        loadStats();
    }).catch(error => {
        console.error('Erreur chargement boutiques:', error);
        // Charger quand même les actualités
        loadActualites();
        loadStats();
    });
});

// Charger la liste des boutiques avec Promesse
function loadBoutiques() {
    return new Promise((resolve, reject) => {
        $.ajax({
            url: 'ajax/get_boutiques.php',
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                console.log('Réponse boutiques:', response);
                if (response.success && response.data) {
                    boutiquesList = response.data;
                    console.log('Boutiques chargées:', boutiquesList.length);
                    populateBoutiqueFilter(response.data);
                    resolve(response.data);
                } else {
                    console.error('Réponse invalide:', response);
                    reject(new Error('Réponse invalide du serveur'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Erreur AJAX boutiques:', {
                    status: status,
                    error: error,
                    responseText: xhr.responseText,
                    statusText: xhr.statusText,
                    readyState: xhr.readyState
                });
                
                // Même en cas d'erreur, initialiser avec un tableau vide
                boutiquesList = [];
                populateBoutiqueFilter([]);
                reject(error);
            }
        });
    });
}

// Remplir le filtre des boutiques
function populateBoutiqueFilter(boutiques) {
    console.log("Fonction populateBoutiqueFilter appelée avec:", boutiques);
    
    const select = document.getElementById('filterBoutique');
    if (!select) {
        console.error("❌ Élément filterBoutique non trouvé dans le DOM!");
        // Chercher par classe ou autre sélecteur
        const alternativeSelect = document.querySelector('select[name="boutique"], select.filter-boutique');
        if (alternativeSelect) {
            console.log("Élément alternatif trouvé:", alternativeSelect);
            populateSelect(alternativeSelect, boutiques);
        }
        return;
    }
    
    populateSelect(select, boutiques);
}

// Fonction helper pour peupler un select
function populateSelect(selectElement, boutiques) {
    // Sauvegarder la valeur sélectionnée
    const selectedValue = selectElement.value;
    
    // Vider et réinitialiser
    selectElement.innerHTML = '<option value="">Toutes boutiques</option>';
    
    if (!boutiques || boutiques.length === 0) {
        console.log("Aucune boutique à afficher");
        selectElement.innerHTML += '<option value="" disabled>Aucune boutique disponible</option>';
        return;
    }
    
    console.log(`Ajout de ${boutiques.length} boutiques au filtre`);
    
    boutiques.forEach((boutique, index) => {
        console.log(`Boutique ${index + 1}: ID=${boutique.id_boutique}, Nom=${boutique.nom_boutique}`);
        
        const option = document.createElement('option');
        option.value = boutique.id_boutique || boutique.id || index;
        option.textContent = boutique.nom_boutique || `Boutique ${index + 1}`;
        
        // Restaurer la sélection si elle correspond
        if (option.value == selectedValue) {
            option.selected = true;
        }
        
        selectElement.appendChild(option);
    });
    
    console.log("Filtre boutique mis à jour avec succès");
}

// Dans la fonction qui affiche les actualités, utilisez une fonction sécurisée
function getBoutiqueName(id_boutique) {
    if (!boutiquesList || boutiquesList.length === 0) {
        console.warn('Liste des boutiques vide pour ID:', id_boutique);
        return 'E-Comores';
    }
    
    const boutique = boutiquesList.find(b => b.id_boutique == id_boutique);
    return boutique ? boutique.nom_boutique : 'Boutique inconnue';
}

// Modifiez la fonction renderFeed pour utiliser getBoutiqueName
function renderFeed() {
    const feed = document.getElementById('feed');
    const noResults = document.getElementById('noResults');

    if (!feed) {
        console.error('Élément feed non trouvé!');
        return;
    }

    const start = (currentPage - 1) * ITEMS_PER_PAGE;
    const pageItems = filtered.slice(start, start + ITEMS_PER_PAGE);

    if (pageItems.length === 0) {
        feed.innerHTML = '';
        if (noResults) noResults.hidden = false;
        return;
    } else {
        if (noResults) noResults.hidden = true;
    }

    let html = '';
    pageItems.forEach((post, index) => {
        const category = categoriesList[post.categorie] || { nom: post.categorie, icon: '📄', color: '#7f8c8d' };
        const boutiqueName = getBoutiqueName(post.id_boutique);
        
        const imageHtml = post.image_url ? 
            `<img src="${post.image_url}" class="thumb" alt="${escapeHtml(post.titre)}">` : 
            `<div class="thumb" aria-hidden="true" style="background: ${category.color}20; color: ${category.color}">${category.icon}</div>`;

        const dateStr = formatDate(post.date_publication);
        const excerpt = truncate(post.contenu ? post.contenu.replace(/<[^>]*>/g, '') : '', 120);

        html += `
            <article class="post-card fade-in" data-type="${post.categorie}" style="animation-delay: ${index * 0.1}s">
                ${imageHtml}
                <div class="post-meta">
                    <span class="post-category" style="background: ${category.color}">${category.icon} ${category.nom}</span>
                    <span class="views-badge">👁️ ${post.nombre_vues || 0}</span>
                </div>
                <h3 class="post-title">${escapeHtml(post.titre || 'Sans titre')}</h3>
                <p class="post-excerpt">${escapeHtml(excerpt)}</p>
                <div class="post-meta">
                    <div>${dateStr}</div>
                    <div style="font-weight:600;color:#3498db">
                        ${escapeHtml(boutiqueName)}
                    </div>
                </div>
                <div class="post-actions">
                    <button class="btn-primary btn-small" onclick="openPostDetail(${post.id_actualite})">Lire la suite</button>
                </div>
            </article>
        `;
    });

    feed.innerHTML = html;
}

// Ajoutez cette vérification au début du script
function checkDOMElements() {
    console.log('Vérification des éléments DOM:');
    console.log('- filterBoutique:', document.getElementById('filterBoutique'));
    console.log('- feed:', document.getElementById('feed'));
    console.log('- loading:', document.getElementById('loading'));
    
    // Vérifier si le select existe avec d'autres sélecteurs
    const allSelects = document.querySelectorAll('select');
    console.log('Tous les selects:', allSelects);
}

// Appeler cette fonction au chargement
document.addEventListener('DOMContentLoaded', checkDOMElements);