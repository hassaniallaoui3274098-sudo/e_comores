// Gestion du défilement horizontal des boutiques
document.addEventListener('DOMContentLoaded', function() {
    const shopsScroll = document.querySelector('.shops-scroll');
    
    if (shopsScroll) {
        let isDown = false;
        let startX;
        let scrollLeft;

        shopsScroll.addEventListener('mousedown', (e) => {
            isDown = true;
            shopsScroll.classList.add('active');
            startX = e.pageX - shopsScroll.offsetLeft;
            scrollLeft = shopsScroll.scrollLeft;
        });

        shopsScroll.addEventListener('mouseleave', () => {
            isDown = false;
            shopsScroll.classList.remove('active');
        });

        shopsScroll.addEventListener('mouseup', () => {
            isDown = false;
            shopsScroll.classList.remove('active');
        });

        shopsScroll.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - shopsScroll.offsetLeft;
            const walk = (x - startX) * 2;
            shopsScroll.scrollLeft = scrollLeft - walk;
        });

        // Gestion du défilement tactile
        shopsScroll.addEventListener('touchstart', (e) => {
            isDown = true;
            startX = e.touches[0].pageX - shopsScroll.offsetLeft;
            scrollLeft = shopsScroll.scrollLeft;
        });

        shopsScroll.addEventListener('touchend', () => {
            isDown = false;
        });

        shopsScroll.addEventListener('touchmove', (e) => {
            if (!isDown) return;
            const x = e.touches[0].pageX - shopsScroll.offsetLeft;
            const walk = (x - startX) * 2;
            shopsScroll.scrollLeft = scrollLeft - walk;
        });
    }

    // Gestion de la newsletter
    const newsletterForm = document.querySelector('.newsletter-form');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const email = this.querySelector('input[type="email"]').value;
            
            if (email) {
                alert(`Merci de vous être abonné avec l'email: ${email}`);
                this.reset();
            }
        });
    }

    // Animation au scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);

    // Observer les éléments à animer
    document.querySelectorAll('.shop-card, .product-card, .step').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(el);
    });

    // Recherche par région/village
    const searchBox = document.querySelector('.search-box input');
    const searchButton = document.querySelector('.search-box button');

    if (searchBox && searchButton) {
        function performSearch() {
            const query = searchBox.value.trim();
            if (query) {
                alert(`Recherche pour: ${query}`);
                // Ici vous implémenteriez la logique de recherche réelle
            }
        }

        searchButton.addEventListener('click', performSearch);
        searchBox.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                performSearch();
            }
        });
    }
});

// Fonction pour ajouter une nouvelle boutique dynamiquement
function addNewShop(shopData) {
    const shopsScroll = document.querySelector('.shops-scroll');
    if (!shopsScroll) return;

    const shopCard = document.createElement('div');
    shopCard.className = `shop-card ${shopData.category || 'standard'}`;
    
    shopCard.innerHTML = `
        ${shopData.badge ? `<div class="shop-badge">${shopData.badge}</div>` : ''}
        <img src="${shopData.image}" alt="${shopData.name}" onerror="this.src='../image/default-shop.jpg'">
        <div class="shop-info">
            <h3>${shopData.name}</h3>
            <p class="shop-rating">${'★'.repeat(shopData.rating)}${'☆'.repeat(5-shopData.rating)} ${shopData.rating}/5</p>
            <p class="shop-location">${shopData.location}</p>
            <p class="shop-description">${shopData.description}</p>
            <div class="shop-tags">
                ${shopData.tags.map(tag => `<span class="tag">${tag}</span>`).join('')}
            </div>
        </div>
        <a href="bout.html?id=${shopData.id}" class="shop-btn">Visiter</a>
    `;

    shopsScroll.appendChild(shopCard);
}

// Exemple d'ajout d'une nouvelle boutique
// addNewShop({
//     id: 6,
//     name: "Nouvelle Boutique",
//     image: "../image/new-shop.jpg",
//     rating: 4,
//     location: "Nouvelle Ville",
//     description: "Nouvelle boutique de produits locaux",
//     tags: ["Nouveau", "Local", "Bio"],
//     category: "new",
//     badge: "🆕 Nouveau"
// });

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

    document.getElementById('searchInput').addEventListener('input', applyFiltersDebounced);
    document.getElementById('filterCategory').addEventListener('change', applyFilters);
    document.getElementById('filterBoutique').addEventListener('change', applyFilters);
    document.getElementById('sortBy').addEventListener('change', applyFilters);

    document.querySelectorAll('.chip').forEach(c => c.addEventListener('click', (e) => {
        document.getElementById('filterCategory').value = e.target.dataset.cat;
        applyFilters();
    }));

    document.getElementById('prevPage').onclick = () => changePage(-1);
    document.getElementById('nextPage').onclick = () => changePage(1);