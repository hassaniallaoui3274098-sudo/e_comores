// Configuration globale
const CONFIG = {
    ITEMS_PER_PAGE: 12,
    CART_KEY: 'ecomores_cart',
    API_BASE: 'api/'
};

// Variables globales
let currentBoutique = null;
let allProducts = [];
let filteredProducts = [];
let currentPage = 1;
let cart = [];
let categories = [];
let boutiquesList = [];

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    initializePage();
    setupEventListeners();
    loadCartFromServer();
    loadCategoriesAndBoutiques();
    setupRealTimeSearch();
});

// Initialisation de la page
function initializePage() {
    // Récupérer l'ID de la boutique depuis les paramètres URL
    const urlParams = new URLSearchParams(window.location.search);
    const boutiqueId = urlParams.get('id_boutique');
    const searchTerm = urlParams.get('search');
    const categoryId = urlParams.get('categorie');
    const page = urlParams.get('page');
    const tri = urlParams.get('tri');
    
    if (boutiqueId) {
        loadBoutiqueData(boutiqueId);
    }
    
    if (page) {
        currentPage = parseInt(page);
    }
    
    // Charger les produits depuis l'API
    loadProductsFromAPI({
        boutique: boutiqueId,
        search: searchTerm,
        category: categoryId,
        tri: tri || 'nouveaute',
        page: currentPage
    });
}

// Configuration des écouteurs d'événements
function setupEventListeners() {
    // Gestion du menu mobile
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mainNav = document.getElementById('mainNav');
    const mobileNavOverlay = document.getElementById('mobileNavOverlay');

    if (mobileMenuBtn && mainNav && mobileNavOverlay) {
        function toggleMobileMenu() {
            mainNav.classList.toggle('mobile-open');
            mobileNavOverlay.classList.toggle('mobile-open');
            document.body.style.overflow = mainNav.classList.contains('mobile-open') ? 'hidden' : '';
        }

        function closeMobileMenu() {
            mainNav.classList.remove('mobile-open');
            mobileNavOverlay.classList.remove('mobile-open');
            document.body.style.overflow = '';
        }

        mobileMenuBtn.addEventListener('click', toggleMobileMenu);
        mobileNavOverlay.addEventListener('click', closeMobileMenu);

        // Fermer le menu mobile quand on clique sur un lien
        document.querySelectorAll('.main-nav a').forEach(link => {
            link.addEventListener('click', closeMobileMenu);
        });

        // Fermer le menu mobile avec la touche Échap
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeMobileMenu();
            }
        });
    }

    // Recherche et filtres
    const searchInput = document.getElementById('searchInput');
    const searchForm = document.getElementById('searchForm');
    const filterBoutique = document.getElementById('filterBoutique');
    const filterCategorie = document.getElementById('filterCategorie');
    const filterTri = document.getElementById('filterTri');
    const filterForm = document.getElementById('filterForm');
    const btnResetFilters = document.getElementById('btnResetFilters');
    const btnResetSearch = document.getElementById('btnResetSearch');

    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            e.preventDefault();
            applyFilters();
        });
    }

    if (filterBoutique) {
        filterBoutique.addEventListener('change', applyFilters);
    }

    if (filterCategorie) {
        filterCategorie.addEventListener('change', applyFilters);
    }

    if (filterTri) {
        filterTri.addEventListener('change', applyFilters);
    }

    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            applyFilters();
        });
    }

    if (btnResetFilters) {
        btnResetFilters.addEventListener('click', resetFilters);
    }

    if (btnResetSearch) {
        btnResetSearch.addEventListener('click', function() {
            if (searchInput) searchInput.value = '';
            applyFilters();
        });
    }

    // Pagination
    document.getElementById('prevPage')?.addEventListener('click', () => changePage(-1));
    document.getElementById('nextPage')?.addEventListener('click', () => changePage(1));

    // Modal produit
    document.getElementById('closeModal')?.addEventListener('click', () => {
        document.getElementById('modalProduit')?.setAttribute('aria-hidden', 'true');
    });

    // Recherche par image
    document.getElementById('btnSearchImage')?.addEventListener('click', () => {
        document.getElementById('modalImageSearch')?.setAttribute('aria-hidden', 'false');
    });

    document.getElementById('closeImageSearch')?.addEventListener('click', () => {
        document.getElementById('modalImageSearch')?.setAttribute('aria-hidden', 'true');
    });

    // Gestion du panier
    document.addEventListener('click', function(e) {
        // Ajouter au panier
        if (e.target.closest('.btn-add-cart')) {
            e.preventDefault();
            const productId = e.target.closest('.btn-add-cart').dataset.productId;
            const quantity = e.target.closest('.btn-add-cart').dataset.quantity || 1;
            addToCart(productId, quantity);
        }
        
        // Acheter maintenant
        if (e.target.closest('.btn-buy-now')) {
            e.preventDefault();
            const productId = e.target.closest('.btn-buy-now').dataset.productId;
            buyNow(productId);
        }
        
        // Partage
        if (e.target.closest('.btn-share')) {
            e.preventDefault();
            const productId = e.target.closest('.btn-share').dataset.productId;
            shareProduct(productId);
        }
    });
}

// Charger les catégories et boutiques
async function loadCategoriesAndBoutiques() {
    try {
        // Charger les catégories
        const categoriesResponse = await fetch(`${CONFIG.API_BASE}categories.php`);
        const categoriesData = await categoriesResponse.json();
        
        if (categoriesData.success) {
            categories = categoriesData.categories;
            populateCategoryFilter();
        }
        
        // Charger les boutiques
        const boutiquesResponse = await fetch(`${CONFIG.API_BASE}boutiques.php`);
        const boutiquesData = await boutiquesResponse.json();
        
        if (boutiquesData.success) {
            boutiquesList = boutiquesData.boutiques;
            populateBoutiqueFilter();
        }
    } catch (error) {
        console.error('Erreur chargement catégories/boutiques:', error);
    }
}

// Remplir le filtre des catégories
function populateCategoryFilter() {
    const filterCategorie = document.getElementById('filterCategorie');
    if (!filterCategorie) return;
    
    const urlParams = new URLSearchParams(window.location.search);
    const currentCategory = urlParams.get('categorie');
    
    filterCategorie.innerHTML = '<option value="">Toutes catégories</option>';
    
    categories.forEach(category => {
        const option = document.createElement('option');
        option.value = category.id_categorie;
        option.textContent = category.nom_categorie;
        
        if (currentCategory == category.id_categorie) {
            option.selected = true;
        }
        
        filterCategorie.appendChild(option);
    });
}

// Remplir le filtre des boutiques
function populateBoutiqueFilter() {
    const filterBoutique = document.getElementById('filterBoutique');
    if (!filterBoutique) return;
    
    const urlParams = new URLSearchParams(window.location.search);
    const currentBoutique = urlParams.get('id_boutique');
    
    filterBoutique.innerHTML = '<option value="">Toutes les boutiques</option>';
    
    boutiquesList.forEach(boutique => {
        const option = document.createElement('option');
        option.value = boutique.id_boutique;
        option.textContent = boutique.nom_boutique;
        
        if (currentBoutique == boutique.id_boutique) {
            option.selected = true;
        }
        
        filterBoutique.appendChild(option);
    });
}

// Recherche en temps réel
function setupRealTimeSearch() {
    const searchInput = document.getElementById('searchInput');
    if (!searchInput) return;
    
    let searchTimeout;
    
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            applyFilters();
        }, 500);
    });
}

// Charger les données de la boutique depuis l'API
async function loadBoutiqueData(boutiqueId) {
    try {
        const response = await fetch(`${CONFIG.API_BASE}boutiques.php?id=${boutiqueId}`);
        const data = await response.json();
        
        if (data.success && data.boutique) {
            currentBoutique = data.boutique;
            displayBoutiqueInfo();
        } else {
            showNotification('❌ Boutique non trouvée', 'error');
        }
    } catch (error) {
        console.error('Erreur chargement boutique:', error);
        showNotification('Erreur de chargement de la boutique', 'error');
    }
}

// Afficher les informations de la boutique
function displayBoutiqueInfo() {
    if (!currentBoutique) return;
    
    const nomBoutique = document.getElementById('nomBoutique');
    const localisationBoutique = document.getElementById('localisationBoutique');
    const descriptionBoutique = document.getElementById('descriptionBoutique');
    const boutiquePhone = document.getElementById('boutiquePhone');
    const boutiqueEmail = document.getElementById('boutiqueEmail');
    const boutiqueAddress = document.getElementById('boutiqueAddress');
    const boutiqueHours = document.getElementById('boutiqueHours');
    const produitsCount = document.getElementById('produitsCount');
    const ventesCount = document.getElementById('ventesCount');
    const ratingBoutique = document.getElementById('ratingBoutique');
    const boutiqueLogo = document.getElementById('boutiqueLogo');
    
    if (nomBoutique) nomBoutique.textContent = currentBoutique.nom_boutique;
    if (localisationBoutique) {
        const ville = currentBoutique.nom_ville || '';
        const ile = currentBoutique.nom_ile || '';
        localisationBoutique.textContent = ville + (ville && ile ? ', ' : '') + ile;
    }
    if (descriptionBoutique) descriptionBoutique.textContent = currentBoutique.description;
    if (boutiquePhone) {
        boutiquePhone.textContent = currentBoutique.telephone_boutique || 'Non spécifié';
        if (currentBoutique.telephone_boutique) {
            boutiquePhone.href = `tel:${currentBoutique.telephone_boutique}`;
        }
    }
    if (boutiqueEmail) {
        boutiqueEmail.textContent = currentBoutique.email_boutique || 'Non spécifié';
        if (currentBoutique.email_boutique) {
            boutiqueEmail.href = `mailto:${currentBoutique.email_boutique}`;
        }
    }
    if (boutiqueAddress) boutiqueAddress.textContent = currentBoutique.adresse_complete || 'Non spécifié';
    if (boutiqueHours) boutiqueHours.textContent = currentBoutique.horaires || 'Non spécifié';
    if (produitsCount) produitsCount.textContent = currentBoutique.produits_total || 0;
    if (ventesCount) ventesCount.textContent = currentBoutique.ventes_totales || 0;
    if (ratingBoutique) ratingBoutique.textContent = currentBoutique.note_moyenne ? currentBoutique.note_moyenne.toFixed(1) : '0.0';
    if (boutiqueLogo) {
        boutiqueLogo.src = currentBoutique.logo_url || '../assets/images/default-store.png';
        boutiqueLogo.alt = `Logo ${currentBoutique.nom_boutique}`;
        boutiqueLogo.onerror = function() {
            this.src = '../assets/images/default-store.png';
        };
    }
    
    // Mettre à jour les boutons d'action de la boutique
    updateBoutiqueActions();
}

// Mettre à jour les actions de la boutique
function updateBoutiqueActions() {
    const boutiqueActions = document.querySelector('.boutique-actions');
    if (!boutiqueActions || !currentBoutique) return;
    
    let actionsHTML = '';
    
    // Bouton téléphone
    if (currentBoutique.telephone_boutique) {
        actionsHTML += `
            <a href="tel:${currentBoutique.telephone_boutique}" class="btn-secondary">
                <i class="fas fa-phone"></i> Appeler
            </a>
        `;
    }
    
    // Bouton WhatsApp
    if (currentBoutique.whatsapp_numero) {
        const whatsappNum = currentBoutique.whatsapp_numero.replace('+', '');
        actionsHTML += `
            <a href="https://wa.me/${whatsappNum}" class="btn-secondary whatsapp" target="_blank">
                <i class="fab fa-whatsapp"></i> WhatsApp
            </a>
        `;
    }
    
    boutiqueActions.innerHTML = actionsHTML;
}

// Charger les produits depuis l'API
async function loadProductsFromAPI(filters = {}) {
    try {
        // Construire l'URL avec les filtres
        const params = new URLSearchParams();
        if (filters.boutique) params.set('id_boutique', filters.boutique);
        if (filters.search) params.set('search', filters.search);
        if (filters.category) params.set('categorie', filters.category);
        if (filters.tri) params.set('tri', filters.tri);
        if (filters.page) params.set('page', filters.page);
        params.set('limit', CONFIG.ITEMS_PER_PAGE);
        
        const response = await fetch(`${CONFIG.API_BASE}products.php?${params.toString()}`);
        const data = await response.json();
        
        if (data.success) {
            allProducts = data.products;
            filteredProducts = [...allProducts];
            displayProducts();
            updatePagination(data.pagination);
            updateStats(data.stats);
        } else {
            showNotification('Erreur lors du chargement des produits', 'error');
        }
    } catch (error) {
        console.error('Erreur chargement produits:', error);
        showNotification('Erreur de connexion au serveur', 'error');
    }
}

// Afficher les produits
function displayProducts() {
    const liste = document.getElementById('listeProduits');
    const noProducts = document.getElementById('noProducts');
    if (!liste) return;
    
    liste.innerHTML = '';
    
    const start = (currentPage - 1) * CONFIG.ITEMS_PER_PAGE;
    const end = start + CONFIG.ITEMS_PER_PAGE;
    const produitsToShow = filteredProducts.slice(start, end);
    
    if (produitsToShow.length === 0) {
        if (noProducts) {
            noProducts.hidden = false;
        } else {
            liste.innerHTML = `
                <div class="no-products">
                    <h3>Aucun produit trouvé</h3>
                    <p>Aucun produit ne correspond à vos critères.</p>
                    <button class="btn-primary" onclick="resetFilters()">Voir tous les produits</button>
                </div>
            `;
        }
        return;
    }
    
    if (noProducts) {
        noProducts.hidden = true;
    }
    
    produitsToShow.forEach(prod => {
        const card = document.createElement('div');
        card.className = 'produit-card';
        card.innerHTML = createProductCardHTML(prod);
        liste.appendChild(card);
    });
}

// Créer le HTML d'une carte produit
function createProductCardHTML(produit) {
    const prix_final = (produit.en_solde && produit.prix_solde > 0) ? produit.prix_solde : produit.prix;
    const prix_original = (produit.en_solde && produit.prix_solde > 0) ? produit.prix : null;
    
    const note_moyenne = produit.note_moyenne || 0;
    const nombre_avis = produit.nombre_avis || 0;
    
    const stock_class = produit.quantite_stock > 10 ? 'stock-disponible' : 
                       produit.quantite_stock > 0 ? 'stock-faible' : 'stock-epuise';
    
    // Générer les étoiles de notation
    const starsHTML = generateStarsHTML(note_moyenne);
    
    return `
        ${produit.en_solde && produit.prix_solde > 0 ? `<div class="produit-badge produit-solde">Promo</div>` : ''}
        ${produit.nouveau ? `<div class="produit-badge produit-nouveau">Nouveau</div>` : ''}
        
        <img src="${produit.image_principale || '../assets/images/default-product.png'}" 
             alt="${produit.nom_produit}" 
             class="produit-image"
             onerror="this.src='../assets/images/default-product.png'">
        
        <div class="produit-info">
            <h3 class="produit-nom">${produit.nom_produit}</h3>
            <p class="produit-description">${produit.description ? produit.description.substring(0, 100) + (produit.description.length > 100 ? '...' : '') : ''}</p>
            
            <!-- Boutique -->
            <div class="produit-boutique-info">
                ${produit.logo_url ? `<img src="${produit.logo_url}" alt="${produit.nom_boutique}" class="boutique-mini-logo">` : ''}
                <span>${produit.nom_boutique}</span>
            </div>
            
            <!-- Catégorie -->
            <div class="produit-categorie">
                ${produit.icone ? `<span>${produit.icone}</span>` : ''}
                <span>${produit.nom_categorie}</span>
            </div>
            
            <!-- Note -->
            ${note_moyenne > 0 ? `
            <div class="produit-rating">
                <div class="stars">
                    ${starsHTML}
                </div>
                <span class="rating-text">${note_moyenne.toFixed(1)} (${nombre_avis} avis)</span>
            </div>` : ''}
            
            <!-- Prix -->
            <div class="produit-prix">
                <span class="prix-actuel">${formatPrice(prix_final)} Ar</span>
                ${prix_original ? `<span class="prix-original">${formatPrice(prix_original)} Ar</span>` : ''}
            </div>
            
            <!-- Stock -->
            <p class="produit-stock ${stock_class}">
                ${produit.quantite_stock > 0 ? `Stock: ${produit.quantite_stock}` : 'Épuisé'}
            </p>
            
            <!-- Actions -->
            <div class="produit-actions">
                <button class="btn-primary" onclick="openModalProduit(${produit.id_produit})">Voir</button>
                <button class="btn-secondary btn-add-cart" 
                        data-product-id="${produit.id_produit}"
                        onclick="addToCart(${produit.id_produit})">🛒 Ajouter</button>
            </div>
        </div>
    `;
}

// Générer le HTML des étoiles de notation
function generateStarsHTML(rating) {
    const fullStars = Math.floor(rating);
    const hasHalfStar = (rating - fullStars) >= 0.5;
    let starsHTML = '';
    
    for (let i = 1; i <= 5; i++) {
        if (i <= fullStars) {
            starsHTML += '<i class="fas fa-star"></i>';
        } else if (i === fullStars + 1 && hasHalfStar) {
            starsHTML += '<i class="fas fa-star-half-alt"></i>';
        } else {
            starsHTML += '<i class="far fa-star"></i>';
        }
    }
    
    return starsHTML;
}

// Formater le prix
function formatPrice(price) {
    return price.toLocaleString('fr-FR');
}

// Gestion du modal produit
async function openModalProduit(id) {
    try {
        const response = await fetch(`${CONFIG.API_BASE}products.php?id=${id}`);
        const data = await response.json();
        
        if (data.success && data.product) {
            const produit = data.product;
            const modal = document.getElementById('modalProduit');
            
            if (modal) {
                modal.setAttribute('aria-hidden', 'false');
                populateModal(produit);
            }
        }
    } catch (error) {
        console.error('Erreur chargement produit:', error);
        showNotification('Erreur de chargement du produit', 'error');
    }
}

// Remplir le modal avec les données du produit
function populateModal(produit) {
    const prix_final = (produit.en_solde && produit.prix_solde > 0) ? produit.prix_solde : produit.prix;
    const prix_original = (produit.en_solde && produit.prix_solde > 0) ? produit.prix : null;
    
    // Mettre à jour les éléments du modal
    document.getElementById('modalProduitImage').src = produit.image_principale || '../assets/images/default-product.png';
    document.getElementById('modalProduitNom').textContent = produit.nom_produit;
    document.getElementById('modalProduitPrix').textContent = `${formatPrice(prix_final)} Ar`;
    document.getElementById('modalProduitDescription').textContent = produit.description;
    document.getElementById('modalProduitCategorie').textContent = produit.nom_categorie;
    document.getElementById('modalProduitMarque').textContent = produit.marque || 'Non spécifiée';
    document.getElementById('modalProduitReference').textContent = produit.reference || 'Non spécifiée';
    document.getElementById('modalProduitStock').textContent = produit.quantite_stock > 0 ? "En stock" : "Épuisé";
    
    const modalQty = document.getElementById('modalQty');
    if (modalQty) {
        modalQty.max = produit.quantite_stock;
        modalQty.value = 1;
    }
    
    const maxStock = document.getElementById('maxStock');
    if (maxStock) {
        maxStock.textContent = `(max: ${produit.quantite_stock})`;
    }
    
    // Gestion des images supplémentaires
    const thumbnails = document.getElementById('imageThumbnails');
    if (thumbnails) {
        thumbnails.innerHTML = '';
        
        const images = [produit.image_principale];
        if (produit.images_supplementaires) {
            try {
                const suppImages = JSON.parse(produit.images_supplementaires);
                if (Array.isArray(suppImages)) {
                    images.push(...suppImages);
                }
            } catch (e) {
                console.error('Erreur parsing images supplémentaires:', e);
            }
        }
        
        images.filter(img => img).forEach((img, i) => {
            const thumb = document.createElement('img');
            thumb.src = img;
            thumb.className = i === 0 ? 'active' : '';
            thumb.onclick = () => {
                document.getElementById('modalProduitImage').src = img;
                thumbnails.querySelectorAll('img').forEach(el => el.classList.remove('active'));
                thumb.classList.add('active');
            };
            thumbnails.appendChild(thumb);
        });
    }
    
    // Boutons d'action
    document.getElementById('btnAjouterPanier').onclick = () => addToCart(produit.id_produit, parseInt(document.getElementById('modalQty').value || 1));
    document.getElementById('btnAcheterMaintenant').onclick = () => acheterMaintenant(produit.id_produit, parseInt(document.getElementById('modalQty').value || 1));
    document.getElementById('btnPartagerProduit').onclick = () => partagerProduit(produit);
}

// Ajouter au panier via API
async function addToCart(id, quantity = 1) {
    try {
        const response = await fetch(`${CONFIG.API_BASE}cart.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'add',
                product_id: id,
                quantity: quantity
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            updateCartCount(data.cart_count);
            showNotification('✅ Produit ajouté au panier !', 'success');
        } else {
            showNotification(data.message || '❌ Erreur lors de l\'ajout au panier', 'error');
        }
    } catch (error) {
        console.error('Erreur ajout panier:', error);
        showNotification('❌ Erreur de connexion', 'error');
    }
}

// Charger le panier depuis le serveur
async function loadCartFromServer() {
    try {
        const response = await fetch(`${CONFIG.API_BASE}cart.php?action=count`);
        const data = await response.json();
        
        if (data.success) {
            updateCartCount(data.count);
        }
    } catch (error) {
        console.error('Erreur chargement panier:', error);
    }
}

// Mettre à jour le compteur du panier
function updateCartCount(count) {
    const cartCount = document.getElementById('cartCount');
    if (cartCount) {
        cartCount.textContent = count;
    }
}

// Achat direct
async function acheterMaintenant(id, quantity = 1) {
    try {
        const response = await fetch(`${CONFIG.API_BASE}checkout.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'buy_now',
                product_id: id,
                quantity: quantity
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            window.location.href = `checkout.php?order=${data.order_id}`;
        } else {
            showNotification(data.message || 'Erreur lors de l\'achat', 'error');
        }
    } catch (error) {
        console.error('Erreur achat direct:', error);
        showNotification('Erreur de connexion', 'error');
    }
}

// Partage du produit
function partagerProduit(produit) {
    const url = `${window.location.origin}/prod.php?id_boutique=${produit.id_boutique}&produit=${produit.id_produit}`;
    
    if (navigator.share) {
        navigator.share({
            title: produit.nom_produit,
            text: 'Découvrez ce produit sur E-Comores',
            url: url
        });
    } else {
        navigator.clipboard.writeText(url).then(() => {
            showNotification('✅ Lien du produit copié dans le presse-papiers !', 'success');
        });
    }
}

// Appliquer les filtres
function applyFilters() {
    const search = document.getElementById('searchInput')?.value.toLowerCase() || '';
    const boutique = document.getElementById('filterBoutique')?.value || '';
    const categorie = document.getElementById('filterCategorie')?.value || '';
    const tri = document.getElementById('filterTri')?.value || 'nouveaute';
    
    // Construire l'URL
    const params = new URLSearchParams();
    if (search) params.set('search', search);
    if (boutique) params.set('id_boutique', boutique);
    if (categorie) params.set('categorie', categorie);
    if (tri) params.set('tri', tri);
    if (currentPage > 1) params.set('page', currentPage);
    
    // Recharger les produits avec les nouveaux filtres
    loadProductsFromAPI({
        boutique: boutique,
        search: search,
        category: categorie,
        tri: tri,
        page: 1
    });
    
    // Mettre à jour l'URL
    const newUrl = `${window.location.pathname}?${params.toString()}`;
    window.history.pushState({}, '', newUrl);
}

// Réinitialiser les filtres
function resetFilters() {
    // Réinitialiser les inputs
    const searchInput = document.getElementById('searchInput');
    const filterBoutique = document.getElementById('filterBoutique');
    const filterCategorie = document.getElementById('filterCategorie');
    const filterTri = document.getElementById('filterTri');
    
    if (searchInput) searchInput.value = '';
    if (filterBoutique) filterBoutique.value = '';
    if (filterCategorie) filterCategorie.value = '';
    if (filterTri) filterTri.value = 'nouveaute';
    
    // Recharger sans filtres
    loadProductsFromAPI({
        page: 1
    });
    
    // Réinitialiser l'URL
    window.history.pushState({}, '', 'prod.php');
}

// Pagination
function changePage(step) {
    const totalPages = Math.ceil(filteredProducts.length / CONFIG.ITEMS_PER_PAGE);
    currentPage = Math.min(Math.max(1, currentPage + step), totalPages);
    displayProducts();
    updatePagination();
}

function updatePagination(paginationData = null) {
    let totalPages, totalProducts;
    
    if (paginationData) {
        totalPages = paginationData.total_pages;
        totalProducts = paginationData.total_products;
    } else {
        totalPages = Math.ceil(filteredProducts.length / CONFIG.ITEMS_PER_PAGE);
        totalProducts = filteredProducts.length;
    }
    
    const pageInfo = document.getElementById('pageInfo');
    const prevPage = document.getElementById('prevPage');
    const nextPage = document.getElementById('nextPage');
    
    if (pageInfo) {
        pageInfo.textContent = `Page ${currentPage} sur ${totalPages}`;
    }
    
    if (prevPage) {
        prevPage.disabled = currentPage === 1;
    }
    
    if (nextPage) {
        nextPage.disabled = currentPage === totalPages;
    }
}

// Mettre à jour les statistiques
function updateStats(stats) {
    const statsContainer = document.querySelector('.boutique-stats');
    if (!statsContainer) return;
    
    statsContainer.innerHTML = `
        <div class="stat">
            <span class="stat-number">${stats.total_products || 0}</span>
            <span class="stat-label">Produits</span>
        </div>
        ${stats.total_sales ? `
        <div class="stat">
            <span class="stat-number">${stats.total_sales}</span>
            <span class="stat-label">Ventes</span>
        </div>` : ''}
        ${stats.average_rating ? `
        <div class="stat">
            <span class="stat-rating">${stats.average_rating.toFixed(1)}</span>
            <span class="stat-label">⭐ Note</span>
        </div>` : ''}
    `;
}

// Notifications
function showNotification(message, type = 'info') {
    const toast = document.createElement('div');
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'success' ? '#28a745' : type === 'error' ? '#dc3545' : type === 'warning' ? '#ffc107' : '#17a2b8'};
        color: ${type === 'warning' ? '#212529' : 'white'};
        padding: 12px 20px;
        border-radius: 5px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 3000;
        animation: slideInRight 0.3s ease-out;
        max-width: 300px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    `;
    toast.innerHTML = `
        <span>${message}</span>
        <button onclick="this.parentElement.remove()" style="background: none; border: none; color: inherit; cursor: pointer; margin-left: 10px;">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOutRight 0.3s ease-in';
        setTimeout(() => {
            if (toast.parentNode) {
                document.body.removeChild(toast);
            }
        }, 300);
    }, 3000);
}

// Ajouter les styles d'animation
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    
    @keyframes slideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
    
    .btn-add-cart.added {
        animation: pulse 0.5s ease-in-out;
        background-color: #28a745 !important;
    }
    
    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.1); }
        100% { transform: scale(1); }
    }
    
    .produit-card {
        transition: all 0.3s ease;
    }
    
    .produit-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }
`;
document.head.appendChild(style);