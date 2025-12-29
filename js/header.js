// Header Unifié E-Comores
class UnifiedHeader {
    constructor() {
        this.init();
    }

    init() {
        this.setupMobileMenu();
        this.setupCartCounter();
        this.setActiveNav();
    }

    // Menu mobile
    setupMobileMenu() {
        const mobileBtn = document.querySelector('.mobile-menu-btn');
        const mainNav = document.querySelector('.main-nav');

        if (mobileBtn && mainNav) {
            mobileBtn.addEventListener('click', () => {
                mainNav.classList.toggle('active');
                mobileBtn.textContent = mainNav.classList.contains('active') ? '✕' : '☰';
            });

            // Fermer le menu en cliquant à l'extérieur
            document.addEventListener('click', (e) => {
                if (!e.target.closest('.main-nav') && !e.target.closest('.mobile-menu-btn')) {
                    mainNav.classList.remove('active');
                    mobileBtn.textContent = '☰';
                }
            });
        }
    }

    // Compteur panier
    setupCartCounter() {
        const cartCount = document.querySelector('.cart-count');
        if (cartCount) {
            this.updateCartCount();
        }
    }

    updateCartCount() {
        const cartCount = document.querySelector('.cart-count');
        if (!cartCount) return;

        const cart = JSON.parse(localStorage.getItem('ecomores_cart') || '[]');
        const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
        
        cartCount.textContent = totalItems;
        cartCount.style.display = totalItems > 0 ? 'flex' : 'none';
    }

    // Navigation active
    setActiveNav() {
        const currentPage = this.getCurrentPage();
        const navLinks = document.querySelectorAll('.main-nav a');
        
        navLinks.forEach(link => {
            link.classList.remove('active');
            if (link.getAttribute('href') === currentPage) {
                link.classList.add('active');
            }
        });
    }

    getCurrentPage() {
        const path = window.location.pathname;
        return path.substring(path.lastIndexOf('/') + 1);
    }
}

// Initialisation
document.addEventListener('DOMContentLoaded', () => {
    new UnifiedHeader();
});