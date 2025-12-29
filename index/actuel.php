<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Actuel - E-Comores</title>
  <link rel="stylesheet" href="../css/actuel.css">
  <style>
    /* Styles supplémentaires pour les animations */
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }
    
    .fade-in {
      animation: fadeIn 0.5s ease-out;
    }
    
    .loading {
      text-align: center;
      padding: 3rem;
      color: var(--text-light);
    }
    
    .loading-spinner {
      width: 40px;
      height: 40px;
      border: 3px solid #f3f3f3;
      border-top: 3px solid var(--primary-color);
      border-radius: 50%;
      animation: spin 1s linear infinite;
      margin: 0 auto 1rem;
    }
    
    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
  </style>
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <div class="logo">
        <img src="../assets/images/logo.png" alt="E-Comores logo" />
        <h1>Djuzo-Comores</h1>
      </div>

      <nav class="main-nav" id="mainNav">
        <a href="index.php">Accueil</a>
        <a href="bout.php">Entreprises</a>
        <a href="prod.php">Produits</a>
        <a href="actuel.php" class="active">Actualités</a>
      </nav>

      <div class="header-actions">
        <!-- Bouton publication supprimé pour les clients -->
      </div>

      <button class="mobile-menu-btn" id="mobileMenuBtn">☰</button>
    </div>
  </header>

  <main class="container main-grid">
    <aside class="sidebar">
      <div class="panel">
        <h3>Rechercher</h3>
        <input id="searchInput" type="search" placeholder="Recherche par titre, contenu..." />
      </div>

      <div class="panel">
        <h3>Filtres</h3>
        <select id="filterCategory">
          <option value="">Toutes catégories</option>
          <option value="evenement">Événement</option>
          <option value="emploi">Offre d'emploi</option>
          <option value="promotion">Promotion</option>
          <option value="annonce">Annonce</option>
          <option value="information">Information</option>
          <option value="nouveaute">Nouveauté</option>
        </select>

        <select id="filterBoutique">
          <option value="">Toutes boutiques</option>
          <!-- Les options seront chargées dynamiquement via AJAX -->
        </select>

        <select id="sortBy">
          <option value="recent">Trier : Plus récent</option>
          <option value="ancien">Trier : Plus ancien</option>
          <option value="popular">Trier : Populaire</option>
        </select>
      </div>

      <div class="panel">
        <h3>Catégories rapides</h3>
        <div class="chips">
          <button class="chip active" data-cat="">Toutes</button>
          <button class="chip" data-cat="evenement">Événements</button>
          <button class="chip" data-cat="emploi">Emploi</button>
          <button class="chip" data-cat="promotion">Promos</button>
          <button class="chip" data-cat="annonce">Annonces</button>
          <button class="chip" data-cat="nouveaute">Nouveautés</button>
        </div>
      </div>

      <div class="panel">
        <h3>Statistiques</h3>
        <div id="statsInfo" style="color: var(--text-light); font-size: 0.9rem;">
          Chargement des statistiques...
        </div>
      </div>
    </aside>

    <section class="content">
      <div class="toolbar">
        <div id="feedInfo">Chargement des actualités...</div>
      </div>

      <div id="loading" class="loading">
        <div class="loading-spinner"></div>
        <p>Chargement des actualités...</p>
      </div>

      <div id="feed" class="feed-grid" aria-live="polite" style="display: none;"></div>

      <div id="noResults" class="empty-state" hidden>
        <h3>Aucune actualité trouvée</h3>
        <p>Essayez d'élargir votre recherche ou de changer les filtres.</p>
      </div>

      <div class="pagination" id="pagination" style="display: none;">
        <button id="prevPage" class="btn-pagination">← Précédent</button>
        <span id="pageInfo">Page 1 sur 1</span>
        <button id="nextPage" class="btn-pagination">Suivant →</button>
      </div>
    </section>
  </main>

  <!-- Modal pour afficher le détail d'une actualité -->
  <div id="modalPost" class="modal" aria-hidden="true">
    <div class="modal-content large">
      <button class="close" id="closePost">✕</button>
      <article id="postDetail"></article>
    </div>
  </div>

  <!-- Overlay pour menu mobile -->
  <div class="mobile-nav-overlay" id="mobileNavOverlay"></div>

  <footer class="site-footer">
    <div class="container">© <span id="year"></span> E-Comores — Marché naturel des Comores</div>
  </footer>

  <!-- Ajouter jQuery pour faciliter les requêtes AJAX -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="../js/actuel.js"></script>
</body>
</html>