<?php
// Activer les erreurs pour le débogage
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_config.php';
require_once 'session_check.php';

// Récupérer la connexion PDO - CORRECTION ICI
$pdo = getDatabaseConnection(); // Cette fonction retourne un objet PDO

// Récupérer les catégories de produits pour les formulaires
$sql_categories = "SELECT * FROM categories_produits ORDER BY nom_categorie";
$stmt_categories = $pdo->prepare($sql_categories);
$stmt_categories->execute();
$categories = $stmt_categories->fetchAll();

// Récupérer les statistiques initiales - CORRECTION ICI (remplacé $db par $pdo)
$sql_stats = "SELECT 
    COUNT(DISTINCT p.id_produit) as total_produits,
    COUNT(DISTINCT a.id_actualite) as total_actualites,
    SUM(CASE WHEN c.statut_paiement = 'en_attente' THEN 1 ELSE 0 END) as commandes_en_attente,
    SUM(CASE WHEN c.statut_paiement = 'paye' THEN c.montant_final ELSE 0 END) as revenus_totaux
    FROM boutiques b
    LEFT JOIN produits p ON b.id_boutique = p.id_boutique AND p.statut IN ('disponible', 'epuise')
    LEFT JOIN actualites a ON b.id_boutique = a.id_boutique AND a.statut = 'publie'
    LEFT JOIN commandes c ON b.id_boutique = c.id_boutique AND c.date_commande >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    WHERE b.id_boutique = ?";
    
$stmt_stats = $pdo->prepare($sql_stats); // Utilisation de $pdo au lieu de $db
$stmt_stats->execute([$_SESSION['boutique_id']]);
$stats_initiales = $stmt_stats->fetch();

// Vérifier que les statistiques sont bien récupérées
if (!$stats_initiales) {
    $stats_initiales = [
        'total_produits' => 0,
        'total_actualites' => 0,
        'commandes_en_attente' => 0,
        'revenus_totaux' => 0
    ];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tableau de bord Gérant - <?php echo htmlspecialchars($_SESSION['boutique_nom']); ?></title>
  <link rel="stylesheet" href="../css/gest.css">
  <link rel="stylesheet" href="../css/empty_states.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
  <header>
    <button id="menuToggle" class="sidebar-toggle">
      <i class="fas fa-bars"></i>
      <span>Menu</span>
    </button>
    <h1><i class="fas fa-chart-line"></i> Tableau de bord Gérant</h1>
    <button id="logout" class="btn-logout">
      <i class="fas fa-sign-out-alt"></i> Déconnexion
    </button>
  </header>

  <div class="overlay"></div>

  <div class="container">
    <!-- Menu latéral gauche -->
    <aside class="sidebar">
      <div class="sidebar-header">
        <h2><i class="fas fa-user-cog"></i> Menu Gérant</h2>
        <button class="close-menu"><i class="fas fa-times"></i></button>
      </div>
      <ul class="sidebar-menu">
        <li><a href="#" class="menu-link active" data-section="publier-produit">
          <i class="fas fa-plus-circle"></i> Publier un produit
        </a></li>
        <li><a href="#" class="menu-link" data-section="publier-actualite">
          <i class="fas fa-newspaper"></i> Publier une actualité
        </a></li>
        <li><a href="#" class="menu-link" data-section="liste-produits">
          <i class="fas fa-boxes"></i> Produits publiés
          <span class="menu-badge" id="badge-produits"><?php echo $stats_initiales['total_produits']; ?></span>
        </a></li>
        <li><a href="#" class="menu-link" data-section="liste-actualites">
          <i class="fas fa-list-alt"></i> Actualités publiées
          <span class="menu-badge" id="badge-actualites"><?php echo $stats_initiales['total_actualites']; ?></span>
        </a></li>
        <li><a href="#" class="menu-link" data-section="commandes">
          <i class="fas fa-shopping-cart"></i> Commandes reçues
          <span class="menu-badge" id="badge-commandes"><?php echo $stats_initiales['commandes_en_attente']; ?></span>
        </a></li>
        <li><a href="#" class="menu-link" data-section="suivi-financier">
          <i class="fas fa-chart-bar"></i> Suivi financier
        </a></li>
        <li><a href="#" class="menu-link" data-section="historique">
          <i class="fas fa-history"></i> Historique
        </a></li>
      </ul>
      
      <div class="sidebar-footer">
        <div class="user-info">
          <i class="fas fa-user-circle"></i>
          <div>
            <strong id="gerant-nom"><?php echo htmlspecialchars($_SESSION['gerant_nom']); ?></strong>
            <small id="boutique-nom"><?php echo htmlspecialchars($_SESSION['boutique_nom']); ?></small>
          </div>
        </div>
      </div>
    </aside>

    <main class="main-content">
      <!-- Publier un nouveau produit -->
      <section class="content-section active" id="publier-produit">
        <div class="section-header">
          <h2><i class="fas fa-plus-circle"></i> Publier un nouveau produit</h2>
          <p>Ajoutez un nouveau produit à votre catalogue</p>
        </div>
        <form id="form-produit" class="form-card">
          <div class="form-grid">
            <div class="form-group">
              <label for="nom-produit"><i class="fas fa-tag"></i> Nom du produit :</label>
              <input type="text" id="nom-produit" placeholder="Ex : Œufs de ferme" required>
              <small>Le nom qui apparaîtra pour les clients</small>
            </div>
            
            <div class="form-group">
              <label for="categorie-produit"><i class="fas fa-folder"></i> Catégorie :</label>
              <select id="categorie-produit" required>
                <option value="">Sélectionnez une catégorie</option>
                <?php foreach ($categories as $categorie): ?>
                <option value="<?php echo $categorie['id_categorie']; ?>">
                  <?php echo htmlspecialchars($categorie['nom_categorie']); ?>
                </option>
                <?php endforeach; ?>
              </select>
              <small>Catégorie du produit</small>
            </div>
            
            <div class="form-group">
              <label for="prix-produit"><i class="fas fa-money-bill-wave"></i> Prix (KMF) :</label>
              <input type="number" id="prix-produit" min="0" step="50" required>
              <small>Prix unitaire en Francs Comoriens</small>
            </div>
            
            <div class="form-group">
              <label for="quantite-produit"><i class="fas fa-box"></i> Quantité :</label>
              <input type="number" id="quantite-produit" min="0" required>
              <small>Nombre d'unités disponibles</small>
            </div>
            
            <div class="form-group">
              <label for="marque-produit"><i class="fas fa-trademark"></i> Marque :</label>
              <input type="text" id="marque-produit" placeholder="Marque du produit">
              <small>Nom de la marque (optionnel)</small>
            </div>
            
            <div class="form-group">
              <label for="reference-produit"><i class="fas fa-barcode"></i> Référence :</label>
              <input type="text" id="reference-produit" placeholder="REF-001">
              <small>Référence unique du produit</small>
            </div>
            
            <div class="form-group full-width">
              <label for="desc-produit"><i class="fas fa-align-left"></i> Description :</label>
              <textarea id="desc-produit" placeholder="Description détaillée du produit..." rows="4" required></textarea>
              <small>Décrivez votre produit en détail</small>
            </div>
            
            <div class="form-group">
              <label for="unite-mesure"><i class="fas fa-balance-scale"></i> Unité de mesure :</label>
              <select id="unite-mesure">
                <option value="unité">Unité</option>
                <option value="kg">Kilogramme (kg)</option>
                <option value="g">Gramme (g)</option>
                <option value="l">Litre (l)</option>
                <option value="ml">Millilitre (ml)</option>
                <option value="pièce">Pièce</option>
              </select>
            </div>
            
            <div class="form-group">
              <label for="poids-produit"><i class="fas fa-weight"></i> Poids (grammes) :</label>
              <input type="number" id="poids-produit" min="0" step="10">
              <small>Poids en grammes (optionnel)</small>
            </div>
            
            <div class="form-group">
              <label for="solde-produit"><i class="fas fa-percentage"></i> En solde :</label>
              <select id="solde-produit">
                <option value="0">Non - Prix normal</option>
                <option value="1">Oui - En promotion</option>
              </select>
              <small>Le produit est-il en promotion ?</small>
            </div>
            
            <div class="form-group" id="prix-solde-container" style="display: none;">
              <label for="prix-solde-produit"><i class="fas fa-tag"></i> Prix de solde :</label>
              <input type="number" id="prix-solde-produit" min="0" step="50">
              <small>Prix promotionnel</small>
            </div>
            
            <div class="form-group full-width">
              <label for="image-produit"><i class="fas fa-image"></i> Image du produit :</label>
              <div class="file-upload">
                <input type="file" id="image-produit" accept="image/*" class="file-input">
                <label for="image-produit" class="file-label">
                  <i class="fas fa-cloud-upload-alt"></i>
                  <span>Choisir une image</span>
                </label>
                <div class="file-preview" id="produit-preview"></div>
              </div>
              <small>Format recommandé : JPG, PNG (max 2MB)</small>
            </div>
          </div>

          <div class="form-actions">
            <button type="reset" class="btn-secondary">
              <i class="fas fa-redo"></i> Réinitialiser
            </button>
            <button type="submit" class="btn-primary">
              <i class="fas fa-paper-plane"></i> Publier le produit
            </button>
          </div>
        </form>
      </section>

      <!-- Publier une actualité -->
      <section class="content-section" id="publier-actualite">
        <div class="section-header">
          <h2><i class="fas fa-newspaper"></i> Publier une actualité</h2>
          <p>Partagez des nouvelles avec vos clients</p>
        </div>
        <form id="form-actualite" class="form-card">
          <div class="form-grid">
            <div class="form-group">
              <label for="titre-actualite"><i class="fas fa-heading"></i> Titre :</label>
              <input type="text" id="titre-actualite" placeholder="Ex : Nouvelle promotion sur les fruits" required>
              <small>Titre accrocheur pour l'actualité</small>
            </div>
            
            <div class="form-group">
              <label for="categorie-actualite"><i class="fas fa-folder"></i> Catégorie :</label>
              <select id="categorie-actualite" required>
                <option value="">Sélectionnez une catégorie</option>
                <option value="promotion">Promotion</option>
                <option value="nouveaute">Nouveauté</option>
                <option value="evenement">Événement</option>
                <option value="information">Information</option>
                <option value="emploi">Emploi</option>
                <option value="annonce">Annonce</option>
              </select>
              <small>Type d'actualité</small>
            </div>
            
            <div class="form-group full-width">
              <label for="contenu-actualite"><i class="fas fa-align-left"></i> Contenu :</label>
              <textarea id="contenu-actualite" placeholder="Contenu de l'actualité..." rows="8" required></textarea>
              <small>Rédigez votre actualité en détail</small>
            </div>
            
            <div class="form-group full-width">
              <label for="image-actualite"><i class="fas fa-image"></i> Image d'illustration :</label>
              <div class="file-upload">
                <input type="file" id="image-actualite" accept="image/*" class="file-input">
                <label for="image-actualite" class="file-label">
                  <i class="fas fa-cloud-upload-alt"></i>
                  <span>Choisir une image</span>
                </label>
                <div class="file-preview" id="actualite-preview"></div>
              </div>
              <small>Image illustrative (optionnelle)</small>
            </div>
          </div>

          <div class="form-actions">
            <button type="reset" class="btn-secondary">
              <i class="fas fa-redo"></i> Effacer
            </button>
            <button type="submit" class="btn-primary">
              <i class="fas fa-paper-plane"></i> Publier l'actualité
            </button>
          </div>
        </form>
      </section>

      <!-- Liste des produits -->
      <section class="content-section" id="liste-produits">
        <div class="section-header">
          <h2><i class="fas fa-boxes"></i> Produits publiés</h2>
          <p>Gérez vos produits existants</p>
        </div>
        
        <div class="table-controls">
          <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" id="search-produits" placeholder="Rechercher un produit...">
          </div>
          <div class="filter-options">
            <select id="filter-statut">
              <option value="all">Tous les statuts</option>
              <option value="disponible">Disponible</option>
              <option value="epuise">Épuisé</option>
              <option value="en_attente">En attente</option>
              <option value="archive">Archivé</option>
            </select>
            <select id="filter-solde">
              <option value="all">Tout type</option>
              <option value="oui">En solde</option>
              <option value="non">Plein prix</option>
            </select>
            <select id="filter-categorie-produit">
              <option value="all">Toutes catégories</option>
              <?php foreach ($categories as $categorie): ?>
              <option value="<?php echo $categorie['id_categorie']; ?>">
                <?php echo htmlspecialchars($categorie['nom_categorie']); ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="table-responsive">
          <table id="table-produits">
            <thead>
              <tr>
                <th>Nom</th>
                <th>Prix (KMF)</th>
                <th>Catégorie</th>
                <th>Quantité</th>
                <th>Solde</th>
                <th>Statut</th>
                <th>Date</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="produits-tbody">
              <!-- Les produits seront chargés dynamiquement via AJAX -->
              <tr>
                <td colspan="8" class="text-center">
                  <div class="loading-data">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Chargement des produits...</p>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        
        <div class="table-footer">
          <div class="table-info">
            <span id="produits-count">Chargement...</span>
          </div>
          <div class="table-pagination" id="produits-pagination">
            <!-- La pagination sera générée dynamiquement -->
          </div>
        </div>
      </section>

      <!-- Liste des actualités -->
      <section class="content-section" id="liste-actualites">
        <div class="section-header">
          <h2><i class="fas fa-list-alt"></i> Actualités publiées</h2>
          <p>Gérez vos actualités publiées</p>
        </div>
        
        <div class="table-controls">
          <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" id="search-actualites" placeholder="Rechercher une actualité...">
          </div>
          <div class="filter-options">
            <select id="filter-categorie">
              <option value="all">Toutes catégories</option>
              <option value="promotion">Promotion</option>
              <option value="nouveaute">Nouveauté</option>
              <option value="evenement">Événement</option>
              <option value="information">Information</option>
              <option value="emploi">Emploi</option>
              <option value="annonce">Annonce</option>
            </select>
            <select id="filter-statut-actualite">
              <option value="all">Tous les statuts</option>
              <option value="publie">Publié</option>
              <option value="brouillon">Brouillon</option>
              <option value="archive">Archivé</option>
            </select>
          </div>
        </div>

        <div class="actualites-grid" id="actualites-container">
          <!-- Les actualités seront chargées dynamiquement via AJAX -->
          <div class="loading-data">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Chargement des actualités...</p>
          </div>
        </div>
        
        <div class="table-footer">
          <div class="table-info">
            <span id="actualites-count">Chargement...</span>
          </div>
          <div class="table-pagination" id="actualites-pagination">
            <!-- La pagination sera générée dynamiquement -->
          </div>
        </div>
      </section>

      <!-- Gestion des commandes -->
      <section class="content-section" id="commandes">
        <div class="section-header">
          <h2><i class="fas fa-shopping-cart"></i> Commandes reçues</h2>
          <p>Gérez les commandes de vos clients</p>
        </div>
        
        <div class="stats-cards" id="stats-commandes">
          <!-- Les statistiques seront mises à jour dynamiquement -->
          <div class="stat-card">
            <div class="stat-icon" style="background-color: #3498db;">
              <i class="fas fa-clock"></i>
            </div>
            <div class="stat-info">
              <h3>En attente</h3>
              <span class="stat-value">0</span>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-icon" style="background-color: #2ecc71;">
              <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info">
              <h3>Acceptées</h3>
              <span class="stat-value">0</span>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-icon" style="background-color: #e74c3c;">
              <i class="fas fa-times-circle"></i>
            </div>
            <div class="stat-info">
              <h3>Refusées</h3>
              <span class="stat-value">0</span>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-icon" style="background-color: #f39c12;">
              <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-info">
              <h3>Total (KMF)</h3>
              <span class="stat-value">0</span>
            </div>
          </div>
        </div>

        <div class="table-controls">
          <div class="filter-tabs">
            <button class="filter-tab active" data-filter="all">Toutes</button>
            <button class="filter-tab" data-filter="pending">En attente</button>
            <button class="filter-tab" data-filter="accepted">Acceptées</button>
            <button class="filter-tab" data-filter="rejected">Refusées</button>
            <button class="filter-tab" data-filter="delivered">Livrées</button>
          </div>
          <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" id="search-commandes" placeholder="Rechercher une commande...">
          </div>
          <div class="date-range">
            <input type="date" id="date-start-commande" value="<?php echo date('Y-m-d', strtotime('-7 days')); ?>">
            <span>au</span>
            <input type="date" id="date-end-commande" value="<?php echo date('Y-m-d'); ?>">
          </div>
        </div>

        <div class="table-responsive">
          <table id="table-commandes">
            <thead>
              <tr>
                <th>N° Commande</th>
                <th>Client</th>
                <th>Téléphone</th>
                <th>Produits</th>
                <th>Total (KMF)</th>
                <th>Date</th>
                <th>Statut</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="commandes-tbody">
              <!-- Les commandes seront chargées dynamiquement via AJAX -->
              <tr>
                <td colspan="8" class="text-center">
                  <div class="loading-data">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Chargement des commandes...</p>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="total-global">
          <div class="total-info">
            <strong>Total général des commandes affichées : </strong>
            <span id="total-general">0 KMF</span>
          </div>
          <div class="export-actions">
            <button class="btn-export" id="export-commandes">
              <i class="fas fa-file-export"></i> Exporter en CSV
            </button>
            <button class="btn-secondary" id="print-commandes">
              <i class="fas fa-print"></i> Imprimer
            </button>
          </div>
        </div>
      </section>

      <!-- Suivi Financier -->
      <section class="content-section" id="suivi-financier">
        <div class="section-header">
          <h2><i class="fas fa-chart-bar"></i> Suivi Financier</h2>
          <p>Analysez vos performances financières</p>
        </div>
        
        <div class="finance-dashboard">
          <div class="finance-stats">
            <div class="stat-card large" id="stat-revenus-mois">
              <div class="stat-header">
                <h3><i class="fas fa-money-bill-wave"></i> Revenus du mois</h3>
                <span class="stat-trend up" id="trend-revenus">+0%</span>
              </div>
              <div class="stat-value" id="value-revenus">0 KMF</div>
              <div class="stat-period"><?php echo date('F Y'); ?></div>
            </div>
            
            <div class="stat-card large" id="stat-commandes-mois">
              <div class="stat-header">
                <h3><i class="fas fa-chart-line"></i> Commandes du mois</h3>
                <span class="stat-trend up" id="trend-commandes">+0%</span>
              </div>
              <div class="stat-value" id="value-commandes">0 commandes</div>
              <div class="stat-period" id="avg-commande">Moyenne: 0 KMF/commande</div>
            </div>
          </div>
          
          <div class="chart-placeholder">
            <div class="chart-header">
              <h3><i class="fas fa-chart-area"></i> Évolution des revenus</h3>
              <select class="chart-period" id="chart-period">
                <option value="7">7 derniers jours</option>
                <option value="30" selected>30 derniers jours</option>
                <option value="90">3 derniers mois</option>
                <option value="365">1 an</option>
              </select>
            </div>
            <div class="chart-container">
              <canvas id="revenue-chart"></canvas>
              <div class="chart-no-data" id="chart-no-data" style="display: none;">
                <i class="fas fa-chart-line"></i>
                <p>Aucune donnée disponible pour la période sélectionnée</p>
              </div>
            </div>
          </div>
          
          <div class="top-products">
            <h3><i class="fas fa-crown"></i> Top produits du mois</h3>
            <div class="products-list" id="top-products-list">
              <!-- Les produits seront chargés dynamiquement -->
              <div class="loading-data">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Chargement des meilleurs produits...</p>
              </div>
            </div>
          </div>
          
          <div class="finance-actions">
            <button class="btn-finance" id="btn-detail-finance">
              <i class="fas fa-chart-pie"></i> Accéder au détail financier
            </button>
            <button class="btn-secondary" id="btn-export-rapport">
              <i class="fas fa-file-pdf"></i> Télécharger le rapport
            </button>
            <button class="btn-secondary" id="btn-print-rapport">
              <i class="fas fa-print"></i> Imprimer
            </button>
          </div>
        </div>
      </section>

      <!-- Historique -->
      <section class="content-section" id="historique">
        <div class="section-header">
          <h2><i class="fas fa-history"></i> Historique des activités</h2>
          <p>Suivez toutes vos actions récentes</p>
        </div>
        
        <div class="history-filters">
          <div class="filter-buttons">
            <button class="filter-btn active" data-type="all">Toutes</button>
            <button class="filter-btn" data-type="produit">Produits</button>
            <button class="filter-btn" data-type="actualite">Actualités</button>
            <button class="filter-btn" data-type="commande">Commandes</button>
            <button class="filter-btn" data-type="parametre">Paramètres</button>
          </div>
          <div class="date-range">
            <input type="date" id="date-start-hist" value="<?php echo date('Y-m-d', strtotime('-7 days')); ?>">
            <span>au</span>
            <input type="date" id="date-end-hist" value="<?php echo date('Y-m-d'); ?>">
            <button class="btn-small" id="btn-refresh-hist">
              <i class="fas fa-sync-alt"></i>
            </button>
          </div>
        </div>

        <div class="history-timeline" id="history-timeline">
          <!-- L'historique sera chargé dynamiquement via AJAX -->
          <div class="loading-data">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Chargement de l'historique...</p>
          </div>
        </div>
        
        <div class="history-actions">
          <button class="btn-secondary" id="btn-clear-history">
            <i class="fas fa-trash"></i> Vider l'historique ancien
          </button>
          <button class="btn-primary" id="btn-export-history">
            <i class="fas fa-download"></i> Exporter l'historique
          </button>
        </div>
      </section>

      <!-- Bouton retour -->
      <div class="retour">
        <a href="../index/acceuil.html" class="btn-retour">
          <i class="fas fa-home"></i> Retour à l'accueil
        </a>
      </div>
    </main>
  </div>

  <!-- Modal pour les détails de commande -->
  <div id="modal-commande" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Détails de la commande</h3>
        <button class="modal-close">&times;</button>
      </div>
      <div class="modal-body" id="modal-commande-body">
        <!-- Contenu chargé dynamiquement -->
      </div>
      <div class="modal-footer">
        <button class="btn-secondary modal-close">Fermer</button>
      </div>
    </div>
  </div>

  <!-- Modal d'édition produit -->
  <div id="modal-edit-produit" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Modifier le produit</h3>
        <button class="modal-close">&times;</button>
      </div>
      <div class="modal-body">
        <form id="form-edit-produit">
          <input type="hidden" id="edit-produit-id">
          <div class="form-grid">
            <div class="form-group">
              <label for="edit-nom-produit">Nom du produit :</label>
              <input type="text" id="edit-nom-produit" required>
            </div>
            <div class="form-group">
              <label for="edit-prix-produit">Prix (KMF) :</label>
              <input type="number" id="edit-prix-produit" min="0" step="50" required>
            </div>
            <div class="form-group">
              <label for="edit-quantite-produit">Quantité :</label>
              <input type="number" id="edit-quantite-produit" min="0" required>
            </div>
            <div class="form-group">
              <label for="edit-statut-produit">Statut :</label>
              <select id="edit-statut-produit">
                <option value="disponible">Disponible</option>
                <option value="epuise">Épuisé</option>
                <option value="en_attente">En attente</option>
                <option value="archive">Archivé</option>
              </select>
            </div>
            <div class="form-group full-width">
              <label for="edit-desc-produit">Description :</label>
              <textarea id="edit-desc-produit" rows="4" required></textarea>
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button class="btn-secondary modal-close">Annuler</button>
        <button class="btn-primary" id="btn-save-produit">Enregistrer</button>
      </div>
    </div>
  </div>

  <!-- Modal d'édition actualité -->
  <div id="modal-edit-actualite" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Modifier l'actualité</h3>
        <button class="modal-close">&times;</button>
      </div>
      <div class="modal-body">
        <form id="form-edit-actualite">
          <input type="hidden" id="edit-actualite-id">
          <div class="form-grid">
            <div class="form-group">
              <label for="edit-titre-actualite">Titre :</label>
              <input type="text" id="edit-titre-actualite" required>
            </div>
            <div class="form-group">
              <label for="edit-categorie-actualite">Catégorie :</label>
              <select id="edit-categorie-actualite">
                <option value="promotion">Promotion</option>
                <option value="nouveaute">Nouveauté</option>
                <option value="evenement">Événement</option>
                <option value="information">Information</option>
                <option value="emploi">Emploi</option>
                <option value="annonce">Annonce</option>
              </select>
            </div>
            <div class="form-group full-width">
              <label for="edit-contenu-actualite">Contenu :</label>
              <textarea id="edit-contenu-actualite" rows="8" required></textarea>
            </div>
            <div class="form-group">
              <label for="edit-statut-actualite">Statut :</label>
              <select id="edit-statut-actualite">
                <option value="publie">Publié</option>
                <option value="brouillon">Brouillon</option>
                <option value="archive">Archivé</option>
              </select>
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button class="btn-secondary modal-close">Annuler</button>
        <button class="btn-primary" id="btn-save-actualite">Enregistrer</button>
      </div>
    </div>
  </div>

  <!-- Inclusion de Chart.js pour les graphiques -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  
  <!-- Scripts JavaScript -->
  <script>
  // Variables globales pour le graphique
  let revenueChart = null;
  const API_URL = 'gest_ajax.php';
  const BOUTIQUE_ID = <?php echo $_SESSION['boutique_id']; ?>;
  const GERANT_ID = <?php echo $_SESSION['gerant_id']; ?>;
  
  // Fonctions utilitaires
  function formatCurrency(amount) {
    return new Intl.NumberFormat('fr-FR', {
      style: 'currency',
      currency: 'KMF',
      minimumFractionDigits: 0
    }).format(amount);
  }
  
  function getInitials(name) {
    return name.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 2);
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
  </script>
  
  <script src="../js/gest.js"></script>
</body>
</html>