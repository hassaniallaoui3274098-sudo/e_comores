// Configuration
const CONFIG = {
    CART_KEY: 'ecomores_cart',
    FRAIS_LIVRAISON: {
        standard: 5000,
        express: 10000,
        retrait: 0
    }
};

let cart = [];
let produitsSuggères = [];

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    initializePanier();
    setupEventListeners();
    chargerProduitsSuggères();
});

function initializePanier() {
    chargerPanier();
    afficherPanier();
    calculerTotal();
    updateCartUI();
}

function setupEventListeners() {
    // Gestion du menu mobile
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mainNav = document.getElementById('mainNav');
    const mobileNavOverlay = document.getElementById('mobileNavOverlay');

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

    // VÉRIFICATION ET ÉVÉNEMENTS IDENTIQUES À ACTUEL.JS
     if (mobileMenuBtn && mainNav && mobileNavOverlay) {
         mobileMenuBtn.addEventListener('click', toggleMobileMenu);
         mobileNavOverlay.addEventListener('click', closeMobileMenu);        
        // Fermer le menu mobile quand on clique sur un lien
         document.querySelectorAll('.main-nav a').forEach(link => {
           link.addEventListener('click', closeMobileMenu);        });        
        // Fermer le menu mobile avec la touche Échap
        document.addEventListener('keydown', (e) => {
             if (e.key === 'Escape') {
                 closeMobileMenu();
             }
         });
    }
    // Entrée pour code promo
    document.getElementById('inputCodePromo').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            appliquerCodePromo();
        }
    });

    // Année du footer
    document.getElementById('year').textContent = new Date().getFullYear();
}

// ... (le reste des fonctions reste identique au panier.js précédent)

function showNotification(message, type = 'info') {
    // Supprimer les notifications existantes
    const existingToasts = document.querySelectorAll('.custom-toast');
    existingToasts.forEach(toast => toast.remove());
    
    const toast = document.createElement('div');
    toast.className = 'custom-toast';
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'success' ? '#27ae60' : 
                     type === 'warning' ? '#f39c12' : 
                     type === 'error' ? '#e74c3c' : '#3498db'};
        color: white;
        padding: 12px 20px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 10000;
        animation: slideInRight 0.3s ease-out;
        max-width: 350px;
        font-weight: 500;
    `;
    toast.textContent = message;
    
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

// js/panier-ajax.js
class PanierManager {
    constructor() {
        this.baseUrl = window.location.pathname.includes('panier.php') ? '' : '../';
        this.apiUrl = this.baseUrl + 'ajax/panier_ajax.php';
        this.currentCart = [];
        this.cartCount = 0;
        this.sousTotal = 0;
        this.fraisLivraison = 5000;
        this.remise = 0;
        this.totalGeneral = 0;
        this.isLoading = false;
        this.setupEventListeners();
        this.loadPanier();
    }

    // Configurer les écouteurs d'événements
    setupEventListeners() {
        // Écouteur pour le code promo
        const btnAppliquerCode = document.getElementById('btnAppliquerCode');
        const inputCodePromo = document.getElementById('inputCodePromo');
        
        if (btnAppliquerCode) {
            btnAppliquerCode.addEventListener('click', () => this.appliquerCodePromo());
        }
        
        if (inputCodePromo) {
            inputCodePromo.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    this.appliquerCodePromo();
                }
            });
        }

        // Écouteur pour vider le panier
        const btnViderPanier = document.getElementById('btnViderPanier');
        if (btnViderPanier) {
            btnViderPanier.addEventListener('click', () => this.viderPanier());
        }

        // Écouteur pour passer commande
        const btnCommander = document.getElementById('btnCommander');
        if (btnCommander) {
            btnCommander.addEventListener('click', () => this.passerCommande());
        }

        // Écouteurs pour les options de livraison
        document.querySelectorAll('input[name="livraison"]').forEach(radio => {
            radio.addEventListener('change', (e) => {
                const value = e.target.value;
                this.fraisLivraison = this.getFraisLivraison(value);
                this.updateTotals();
            });
        });

        // Déléguation d'événements pour les boutons dans le panier
        document.addEventListener('click', (e) => {
            // Bouton moins
            if (e.target.closest('.btn-quantity.minus')) {
                e.preventDefault();
                const item = e.target.closest('.panier-item');
                const productId = item.dataset.id;
                this.updateQuantite(productId, -1);
            }
            
            // Bouton plus
            if (e.target.closest('.btn-quantity.plus')) {
                e.preventDefault();
                const item = e.target.closest('.panier-item');
                const productId = item.dataset.id;
                this.updateQuantite(productId, 1);
            }
            
            // Bouton supprimer
            if (e.target.closest('.btn-remove')) {
                e.preventDefault();
                const item = e.target.closest('.panier-item');
                const productId = item.dataset.id;
                this.supprimerProduit(productId);
            }
        });

        // Mettre à jour l'année du footer
        document.getElementById('year').textContent = new Date().getFullYear();
    }

    // Charger le panier
    async loadPanier() {
        this.showLoading();
        
        try {
            const response = await fetch(this.apiUrl + '?action=get_cart');
            const data = await response.json();
            
            if (data.success) {
                this.currentCart = data.cart_items || [];
                this.cartCount = data.cart_count || 0;
                this.sousTotal = data.sous_total || 0;
                this.remise = data.remise || 0;
                this.updateCartDisplay();
                this.updateTotals();
                this.updateCartCount();
                this.loadProduitsSuggestions();
            } else {
                this.showError('Erreur lors du chargement du panier');
            }
        } catch (error) {
            console.error('Erreur:', error);
            this.showError('Une erreur est survenue');
        } finally {
            this.hideLoading();
        }
    }

    // Mettre à jour l'affichage du panier
    updateCartDisplay() {
        const panierItems = document.getElementById('panierItems');
        const panierVide = document.getElementById('panierVide');
        const btnCommander = document.getElementById('btnCommander');
        
        if (!panierItems || !panierVide) return;
        
        if (this.currentCart.length === 0) {
            panierItems.innerHTML = '';
            panierVide.hidden = false;
            if (btnCommander) {
                btnCommander.disabled = true;
                btnCommander.style.opacity = '0.5';
            }
            return;
        }
        
        panierVide.hidden = true;
        if (btnCommander) {
            btnCommander.disabled = false;
            btnCommander.style.opacity = '1';
        }
        
        // Générer le HTML des articles
        const itemsHTML = this.currentCart.map(item => this.createCartItemHTML(item)).join('');
        panierItems.innerHTML = itemsHTML;
    }

    // Créer le HTML d'un article du panier
    createCartItemHTML(item) {
        const prixActuel = item.en_solde && item.prix_solde > 0 ? item.prix_solde : item.prix;
        const sousTotalItem = prixActuel * item.quantite;
        const panierId = item.id_panier || '';
        
        return `
            <div class="panier-item" data-id="${item.id_produit}" data-panier-id="${panierId}">
                <div class="item-image">
                    <img src="${this.escapeHtml(item.image_principale)}" 
                         alt="${this.escapeHtml(item.nom_produit)}"
                         onerror="this.src='${this.baseUrl}assets/images/default-product.png'">
                </div>
                <div class="item-details">
                    <h3>${this.escapeHtml(item.nom_produit)}</h3>
                    <p class="item-boutique">Boutique: ${this.escapeHtml(item.nom_boutique)}</p>
                    <div class="item-actions">
                        <button class="btn-quantity minus">-</button>
                        <span class="item-quantity">${item.quantite}</span>
                        <button class="btn-quantity plus">+</button>
                        <button class="btn-remove">🗑️ Supprimer</button>
                    </div>
                </div>
                <div class="item-price">
                    <span class="price-current">${this.formatCurrency(prixActuel)} Ar</span>
                    ${item.en_solde && item.prix_solde > 0 ? 
                        `<span class="price-old">${this.formatCurrency(item.prix)} Ar</span>` : ''}
                    <span class="price-total">${this.formatCurrency(sousTotalItem)} Ar</span>
                </div>
            </div>
        `;
    }

    // Mettre à jour la quantité d'un produit
    async updateQuantite(productId, change) {
        if (this.isLoading) return;
        
        this.isLoading = true;
        this.showLoading();
        
        try {
            const formData = new FormData();
            formData.append('action', 'update_quantity');
            formData.append('id_produit', productId);
            formData.append('change', change);
            
            const response = await fetch(this.apiUrl, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.sousTotal = data.sous_total || 0;
                this.cartCount = data.cart_count || 0;
                this.currentCart = data.cart_items || [];
                this.updateCartDisplay();
                this.updateTotals();
                this.updateCartCount();
                this.showNotification('✅ Quantité mise à jour', 'success');
            } else {
                this.showError(data.message || 'Erreur lors de la mise à jour');
            }
        } catch (error) {
            console.error('Erreur:', error);
            this.showError('Une erreur est survenue');
        } finally {
            this.isLoading = false;
            this.hideLoading();
        }
    }

    // Supprimer un produit du panier
    async supprimerProduit(productId) {
        if (!confirm('Êtes-vous sûr de vouloir retirer ce produit du panier ?')) {
            return;
        }
        
        this.showLoading();
        
        try {
            const formData = new FormData();
            formData.append('action', 'remove_item');
            formData.append('id_produit', productId);
            
            const response = await fetch(this.apiUrl, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.sousTotal = data.sous_total || 0;
                this.cartCount = data.cart_count || 0;
                this.currentCart = data.cart_items || [];
                this.updateCartDisplay();
                this.updateTotals();
                this.updateCartCount();
                this.showNotification('✅ Produit retiré du panier', 'success');
            } else {
                this.showError(data.message || 'Erreur lors de la suppression');
            }
        } catch (error) {
            console.error('Erreur:', error);
            this.showError('Une erreur est survenue');
        } finally {
            this.hideLoading();
        }
    }

    // Vider le panier
    async viderPanier() {
        if (!confirm('Êtes-vous sûr de vouloir vider complètement votre panier ?')) {
            return;
        }
        
        this.showLoading();
        
        try {
            const formData = new FormData();
            formData.append('action', 'clear_cart');
            
            const response = await fetch(this.apiUrl, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.currentCart = [];
                this.sousTotal = 0;
                this.cartCount = 0;
                this.remise = 0;
                this.updateCartDisplay();
                this.updateTotals();
                this.updateCartCount();
                this.showNotification('✅ Panier vidé avec succès', 'success');
            } else {
                this.showError(data.message || 'Erreur lors de la suppression');
            }
        } catch (error) {
            console.error('Erreur:', error);
            this.showError('Une erreur est survenue');
        } finally {
            this.hideLoading();
        }
    }

    // Appliquer un code promo
    async appliquerCodePromo() {
        const codeInput = document.getElementById('inputCodePromo');
        const code = codeInput?.value.trim();
        
        if (!code) {
            this.showNotification('Veuillez entrer un code promo', 'warning');
            return;
        }
        
        this.showLoading();
        
        try {
            const formData = new FormData();
            formData.append('action', 'apply_promo');
            formData.append('code', code);
            formData.append('montant', this.sousTotal);
            
            const response = await fetch(this.apiUrl, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.remise = data.remise || 0;
                this.updateTotals();
                this.showNotification('✅ Code promo appliqué avec succès', 'success');
                codeInput.value = '';
                
                // Stocker le code en session
                if (data.code_id) {
                    sessionStorage.setItem('promo_code', code);
                    sessionStorage.setItem('promo_remise', this.remise);
                }
            } else {
                this.showError(data.message || 'Code promo invalide');
            }
        } catch (error) {
            console.error('Erreur:', error);
            this.showError('Une erreur est survenue');
        } finally {
            this.hideLoading();
        }
    }

    // Passer commande
    async passerCommande() {
        if (this.currentCart.length === 0) {
            this.showNotification('Votre panier est vide', 'warning');
            return;
        }
        
        // Vérifier la livraison
        const livraisonSelect = document.querySelector('input[name="livraison"]:checked');
        if (!livraisonSelect) {
            this.showNotification('Veuillez sélectionner une option de livraison', 'warning');
            return;
        }
        
        this.showLoading();
        
        try {
            const formData = new FormData();
            formData.append('action', 'prepare_order');
            formData.append('methode_livraison', livraisonSelect.value);
            formData.append('frais_livraison', this.fraisLivraison);
            formData.append('remise', this.remise);
            formData.append('montant_total', this.totalGeneral);
            
            const response = await fetch(this.apiUrl, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Rediriger vers la page de paiement
                window.location.href = 'checkout.php?order=' + data.order_id;
            } else {
                this.showError(data.message || 'Erreur lors de la préparation de la commande');
            }
        } catch (error) {
            console.error('Erreur:', error);
            this.showError('Une erreur est survenue');
        } finally {
            this.hideLoading();
        }
    }

    // Mettre à jour les totaux
    updateTotals() {
        this.totalGeneral = this.sousTotal + this.fraisLivraison - this.remise;
        
        // Mettre à jour l'affichage
        const sousTotalEl = document.getElementById('sousTotal');
        const livraisonEl = document.getElementById('livraison');
        const remiseEl = document.getElementById('remise');
        const totalGeneralEl = document.getElementById('totalGeneral');
        
        if (sousTotalEl) sousTotalEl.textContent = this.formatCurrency(this.sousTotal) + ' Ar';
        if (livraisonEl) livraisonEl.textContent = this.formatCurrency(this.fraisLivraison) + ' Ar';
        if (remiseEl) remiseEl.textContent = '-' + this.formatCurrency(this.remise) + ' Ar';
        if (totalGeneralEl) totalGeneralEl.textContent = this.formatCurrency(this.totalGeneral) + ' Ar';
    }

    // Mettre à jour le compteur du panier
    updateCartCount() {
        const cartCountEl = document.getElementById('cartCount');
        if (cartCountEl) {
            cartCountEl.textContent = this.cartCount;
        }
    }

    // Obtenir les frais de livraison
    getFraisLivraison(type) {
        switch(type) {
            case 'express':
                return 10000;
            case 'retrait':
                return 0;
            case 'standard':
            default:
                return 5000;
        }
    }

    // Charger les produits suggérés
    async loadProduitsSuggestions() {
        const suggestionsContainer = document.getElementById('suggestionsProduits');
        if (!suggestionsContainer) return;
        
        try {
            const response = await fetch(this.apiUrl + '?action=get_suggestions');
            const data = await response.json();
            
            if (data.success && data.suggestions.length > 0) {
                const suggestionsHTML = data.suggestions.map(prod => this.createSuggestionHTML(prod)).join('');
                suggestionsContainer.innerHTML = suggestionsHTML;
            }
        } catch (error) {
            console.error('Erreur chargement suggestions:', error);
        }
    }

    // Créer le HTML d'un produit suggéré
    createSuggestionHTML(produit) {
        const prixActuel = produit.en_solde && produit.prix_solde > 0 ? produit.prix_solde : produit.prix;
        const pourcentageReduction = produit.en_solde && produit.prix_solde > 0 ? 
            Math.round(((produit.prix - produit.prix_solde) / produit.prix) * 100) : 0;
        
        return `
            <div class="produit-card">
                <div class="produit-image">
                    <img src="${this.escapeHtml(produit.image_principale)}" 
                         alt="${this.escapeHtml(produit.nom_produit)}"
                         onerror="this.src='${this.baseUrl}assets/images/default-product.png'">
                    ${produit.en_solde && produit.prix_solde > 0 ? 
                        `<span class="badge-solde">-${pourcentageReduction}%</span>` : ''}
                    <button class="btn-ajouter-panier" onclick="panierManager.ajouterAuPanier(${produit.id_produit})">+</button>
                </div>
                <div class="produit-info">
                    <h3>${this.escapeHtml(produit.nom_produit)}</h3>
                    <p class="produit-boutique">${this.escapeHtml(produit.nom_boutique)}</p>
                    <div class="produit-prix">
                        <span class="prix-actuel">${this.formatCurrency(prixActuel)} Ar</span>
                        ${produit.en_solde && produit.prix_solde > 0 ? 
                            `<span class="prix-original">${this.formatCurrency(produit.prix)} Ar</span>` : ''}
                    </div>
                </div>
            </div>
        `;
    }

    // Ajouter un produit au panier (pour les suggestions)
    async ajouterAuPanier(productId) {
        this.showLoading();
        
        try {
            const formData = new FormData();
            formData.append('action', 'add_item');
            formData.append('id_produit', productId);
            formData.append('quantite', 1);
            
            const response = await fetch(this.apiUrl, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.sousTotal = data.sous_total || 0;
                this.cartCount = data.cart_count || 0;
                this.currentCart = data.cart_items || [];
                this.updateCartDisplay();
                this.updateTotals();
                this.updateCartCount();
                this.showNotification('✅ Produit ajouté au panier', 'success');
            } else {
                this.showError(data.message || 'Erreur lors de l\'ajout');
            }
        } catch (error) {
            console.error('Erreur:', error);
            this.showError('Une erreur est survenue');
        } finally {
            this.hideLoading();
        }
    }

    // Formater la monnaie
    formatCurrency(amount) {
        return amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }

    // Échapper le HTML
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Afficher le chargement
    showLoading() {
        const loadingOverlay = document.getElementById('loadingOverlay');
        if (!loadingOverlay) {
            const overlay = document.createElement('div');
            overlay.id = 'loadingOverlay';
            overlay.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(255, 255, 255, 0.8);
                display: flex;
                justify-content: center;
                align-items: center;
                z-index: 9999;
            `;
            overlay.innerHTML = `
                <div style="text-align: center;">
                    <div class="spinner" style="
                        width: 50px;
                        height: 50px;
                        border: 5px solid #f3f3f3;
                        border-top: 5px solid #3498db;
                        border-radius: 50%;
                        animation: spin 1s linear infinite;
                        margin: 0 auto 20px;
                    "></div>
                    <p style="color: #333; font-weight: 500;">Chargement...</p>
                </div>
            `;
            document.body.appendChild(overlay);
            
            // Ajouter l'animation CSS
            const style = document.createElement('style');
            style.textContent = `
                @keyframes spin {
                    0% { transform: rotate(0deg); }
                    100% { transform: rotate(360deg); }
                }
            `;
            document.head.appendChild(style);
        }
    }

    // Cacher le chargement
    hideLoading() {
        const loadingOverlay = document.getElementById('loadingOverlay');
        if (loadingOverlay) {
            loadingOverlay.remove();
        }
    }

    // Afficher une notification
    showNotification(message, type = 'info') {
        // Supprimer les notifications existantes
        const existingToasts = document.querySelectorAll('.custom-toast');
        existingToasts.forEach(toast => toast.remove());
        
        const toast = document.createElement('div');
        toast.className = 'custom-toast';
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${type === 'success' ? '#27ae60' : 
                         type === 'warning' ? '#f39c12' : 
                         type === 'error' ? '#e74c3c' : '#3498db'};
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 10000;
            animation: slideInRight 0.3s ease-out;
            max-width: 350px;
            font-weight: 500;
        `;
        toast.textContent = message;
        
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.animation = 'slideOutRight 0.3s ease-in';
            setTimeout(() => {
                if (toast.parentNode) {
                    document.body.removeChild(toast);
                }
            }, 300);
        }, 3000);
        
        // Ajouter les animations si elles n'existent pas
        if (!document.querySelector('#toast-animations')) {
            const style = document.createElement('style');
            style.id = 'toast-animations';
            style.textContent = `
                @keyframes slideInRight {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
                @keyframes slideOutRight {
                    from { transform: translateX(0); opacity: 1; }
                    to { transform: translateX(100%); opacity: 0; }
                }
            `;
            document.head.appendChild(style);
        }
    }

    // Afficher une erreur
    showError(message) {
        this.showNotification(message, 'error');
    }
}

// Initialiser le gestionnaire quand la page est chargée
document.addEventListener('DOMContentLoaded', () => {
    window.panierManager = new PanierManager();
});

// Supprimer la fonction injectPanierStyles() puisque nous avons maintenant panier.css