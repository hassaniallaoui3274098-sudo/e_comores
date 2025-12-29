<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Marché Naturel des Comores</title>
  <link rel="stylesheet" href="../css/acceuil.css">
  <link rel="stylesheet" href="../css/header.css">
</head>
<body>

<?php
// Inclure db_config.php qui est dans le même dossier
$db = null;

try {
    // Inclure le fichier de configuration
    require_once 'db_config.php';
    
    // Vérifier si la variable $db existe déjà (elle devrait être créée par db_config.php)
    // Si ce n'est pas le cas, créer la connexion ici
    if (!isset($db) || $db === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $db = new PDO($dsn, DB_USER, DB_PASS, $pdo_options);
    }
    
} catch (Exception $e) {
    // En mode développement, journaliser l'erreur
    error_log("Erreur de connexion PDO : " . $e->getMessage());
    // Ne pas afficher l'erreur aux utilisateurs
}

// Fonction pour obtenir les boutiques en vedette
function getFeaturedBoutiques($db) {
    if (!$db) {
        return [];
    }
    
    try {
        $sql = "SELECT b.*, v.nom_ville, i.nom_ile,
                       COUNT(p.id_produit) as produits_count,
                       ROUND(AVG(av.note), 1) as avg_rating
                FROM boutiques b
                LEFT JOIN villes v ON b.id_ville = v.id_ville
                LEFT JOIN iles i ON v.id_ile = i.id_ile
                LEFT JOIN produits p ON b.id_boutique = p.id_boutique AND p.statut = 'disponible'
                LEFT JOIN avis_boutiques av ON b.id_boutique = av.id_boutique AND av.statut = 'approuve'
                WHERE b.statut = 'verifie'
                GROUP BY b.id_boutique
                ORDER BY 
                    CASE b.qualite 
                        WHEN 'premium' THEN 1
                        WHEN 'recommandé' THEN 2
                        WHEN 'nouveau' THEN 3
                        WHEN 'bio' THEN 4
                        ELSE 5
                    END,
                    b.note_moyenne DESC,
                    b.date_creation DESC
                LIMIT 5";
        
        $stmt = $db->prepare($sql);
        $stmt->execute();
        
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Erreur dans getFeaturedBoutiques: " . $e->getMessage());
        return [];
    }
}

// Fonction pour obtenir les produits populaires
function getPopularProducts($db) {
    if (!$db) {
        return [];
    }
    
    try {
        $sql = "SELECT p.*, b.nom_boutique, c.nom_categorie,
                       ROUND(p.note_moyenne, 1) as note,
                       b.id_boutique
                FROM produits p
                JOIN boutiques b ON p.id_boutique = b.id_boutique
                JOIN categories_produits c ON p.id_categorie = c.id_categorie
                WHERE p.statut = 'disponible' AND p.quantite_stock > 0
                ORDER BY p.ventes_count DESC, p.note_moyenne DESC
                LIMIT 3";
        
        $stmt = $db->prepare($sql);
        $stmt->execute();
        
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Erreur dans getPopularProducts: " . $e->getMessage());
        return [];
    }
}

// Fonction pour obtenir les statistiques
function getStats($db) {
    $stats = [
        'producteurs' => 0,
        'produits' => 0,
        'clients' => 0
    ];
    
    if (!$db) {
        return $stats;
    }
    
    try {
        // Nombre de boutiques vérifiées
        $sql = "SELECT COUNT(*) as count FROM boutiques WHERE statut = 'verifie'";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        if ($result) {
            $stats['producteurs'] = $result['count'];
        }
        
        // Nombre de produits disponibles
        $sql = "SELECT COUNT(*) as count FROM produits WHERE statut = 'disponible' AND quantite_stock > 0";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        if ($result) {
            $stats['produits'] = $result['count'];
        }
        
        // Nombre de clients
        $sql = "SELECT COUNT(*) as count FROM clients";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        if ($result) {
            $stats['clients'] = $result['count'];
        }
        
        return $stats;
    } catch (PDOException $e) {
        error_log("Erreur dans getStats: " . $e->getMessage());
        return $stats;
    }
}

// Fonction pour obtenir les paramètres système
function getSystemParams($db) {
    $params = [
        'email_contact' => 'contact@ecomores.com',
        'telephone_support' => '+2693274098'
    ];
    
    if (!$db) {
        return $params;
    }
    
    try {
        $sql = "SELECT cle, valeur FROM parametres_systeme WHERE cle IN ('email_contact', 'telephone_support')";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $results = $stmt->fetchAll();
        
        foreach ($results as $row) {
            if (isset($params[$row['cle']])) {
                $params[$row['cle']] = $row['valeur'];
            }
        }
        
        return $params;
    } catch (PDOException $e) {
        error_log("Erreur dans getSystemParams: " . $e->getMessage());
        return $params;
    }
}

// Fonction pour générer les étoiles
function generateStars($rating) {
    if (!$rating) {
        return '☆☆☆☆☆';
    }
    
    $fullStars = floor($rating);
    $halfStar = ($rating - $fullStars) >= 0.5;
    $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);
    
    $stars = str_repeat('★', $fullStars);
    if ($halfStar) $stars .= '½';
    $stars .= str_repeat('☆', $emptyStars);
    
    return $stars;
}

// Fonction pour obtenir la classe du badge selon la qualité
function getQualityBadge($qualite) {
    if (!$qualite) return null;
    
    switch($qualite) {
        case 'premium':
            return ['text' => '⭐ Premium', 'class' => 'premium'];
        case 'recommandé':
            return ['text' => '👍 Recommandé', 'class' => 'standard'];
        case 'nouveau':
            return ['text' => '🆕 Nouveau', 'class' => 'new'];
        case 'bio':
            return ['text' => '🌿 Bio', 'class' => 'standard'];
        default:
            return null;
    }
}

// Récupération des données
$featuredBoutiques = [];
$popularProducts = [];
$stats = ['producteurs' => 0, 'produits' => 0, 'clients' => 0];
$systemParams = [];

if ($db) {
    $featuredBoutiques = getFeaturedBoutiques($db);
    $popularProducts = getPopularProducts($db);
    $stats = getStats($db);
    $systemParams = getSystemParams($db);
}
?>

   <header class="site-header">
       <div class="header-inner">
      <a href="index.php" class="logo">
        <img src="../assets/images/logo.png" alt="E-Comores Logo">
        <h1>Djuzo-Comores</h1>
      </a>

      <nav class="main-nav">
        <a href="index.php">Accueil</a>
        <a href="bout.php">Entreprises</a>
        <a href="prod.php">Produits</a>
        <a href="actuel.php">Actualités</a>
      </nav>

      <div class="header-actions">
        <a href="gerant.php" class="btn-gerant">🔐 Connexion Gérant</a>
      </div>

      <button class="mobile-menu-btn">☰</button>
    </div>
  </header>

  <!-- ===== HERO SECTION ===== -->
  <section class="hero">
    <div class="hero-content">
      <div class="hero-left">
        <h1>Marché Naturel des Comores</h1>
        <p>Découvrez le meilleur des produits frais et locaux : œufs, légumes, fruits, miel...</p>
        <a href="#boutiques" class="btn">Entrer dans la boutique</a>
      </div>
      <div class="hero-right">
        <div class="recherche">
          <h3>Recherche par région ou village</h3>
          <div class="search-box">
            <input type="text" placeholder="Recherchez une région ou un village...">
            <button>🔍</button>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ===== BOUTIQUES EN VEDETTE ===== -->
  <section id="boutiques" class="featured-shops">
    <div class="container">
      <h2>Boutiques en Vedette</h2>
      <div class="shops-scroll-container">
        <div class="shops-scroll">
          <?php if (!empty($featuredBoutiques)): ?>
            <?php foreach($featuredBoutiques as $boutique): ?>
              <?php 
              $badge = getQualityBadge($boutique['qualite'] ?? '');
              $rating = $boutique['avg_rating'] ?? ($boutique['note_moyenne'] ?? 0);
              $stars = generateStars($rating);
              
              // Gestion de l'image
              $image = '../assets/images/default-store.png';
              if (!empty($boutique['photo_boutique'])) {
                  $image = htmlspecialchars($boutique['photo_boutique']);
              } elseif (!empty($boutique['logo_url'])) {
                  $image = htmlspecialchars($boutique['logo_url']);
              }
              
              // Description tronquée
              $description = htmlspecialchars($boutique['description'] ?? '');
              $shortDescription = strlen($description) > 100 ? substr($description, 0, 100) . '...' : $description;
              ?>
              
              <div class="shop-card <?php echo $badge ? $badge['class'] : 'standard'; ?>">
                <?php if ($badge): ?>
                  <div class="shop-badge"><?php echo $badge['text']; ?></div>
                <?php endif; ?>
                
                <img src="<?php echo $image; ?>" 
                     alt="<?php echo htmlspecialchars($boutique['nom_boutique']); ?>"
                     onerror="this.src='../assets/images/default-store.png'">
                
                <div class="shop-info">
                  <h3><?php echo htmlspecialchars($boutique['nom_boutique']); ?></h3>
                  <p class="shop-rating"><?php echo $stars; ?> <?php echo number_format($rating, 1); ?>/5</p>
                  <p class="shop-location">
                    <?php echo htmlspecialchars($boutique['nom_ville'] ?? 'Non spécifié'); ?>, 
                    <?php echo htmlspecialchars($boutique['nom_ile'] ?? 'Comores'); ?>
                  </p>
                  <p class="shop-description"><?php echo $shortDescription; ?></p>
                  <div class="shop-tags">
                    <?php if (isset($boutique['methode_production']) && $boutique['methode_production'] == 'bio'): ?>
                      <span class="tag">Bio</span>
                    <?php endif; ?>
                    <span class="tag">Local</span>
                    <?php if (isset($boutique['produits_count']) && $boutique['produits_count'] > 0): ?>
                      <span class="tag"><?php echo $boutique['produits_count']; ?> produits</span>
                    <?php endif; ?>
                  </div>
                </div>
                <a href="bout.php?id=<?php echo $boutique['id_boutique']; ?>" class="shop-btn">Visiter</a>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div style="grid-column: 1 / -1; text-align: center; padding: 2rem; color: #666;">
              <p>Aucune boutique disponible pour le moment.</p>
              <?php if (!$db): ?>
                <p style="color: #ff6b6b; font-size: 0.9rem; margin-top: 0.5rem;">
                  <em>Erreur de connexion à la base de données</em>
                </p>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- ===== À PROPOS DE NOUS ===== -->
  <section class="about">
    <div class="container">
      <div class="about-content">
        <div class="about-text">
          <h2>À propos de nous</h2>
          <p>
            Nous soutenons les producteurs comoriens en connectant directement les fermes locales
            et les consommateurs. Notre objectif est simple : offrir des produits sains, naturels
            et cultivés avec soin, tout en renforçant l'économie locale.
          </p>
          <div class="about-stats">
            <div class="stat">
              <h3><?php echo $stats['producteurs']; ?>+</h3>
              <p>Producteurs locaux</p>
            </div>
            <div class="stat">
              <h3><?php echo $stats['produits']; ?>+</h3>
              <p>Produits disponibles</p>
            </div>
            <div class="stat">
              <h3><?php echo $stats['clients']; ?>+</h3>
              <p>Clients satisfaits</p>
            </div>
          </div>
        </div>
        <div class="about-image">
          <img src="../image/Manioc.jpg" alt="Plante naturelle">
        </div>
      </div>
    </div>
  </section>

  <!-- ===== PRODUITS VEDETTES ===== -->
  <section id="produits" class="products-section container">
    <h2>Nos produits vedettes</h2>
    <p class="section-subtitle">Découvrez nos produits les plus populaires</p>

    <div class="products-grid">
      <?php if (!empty($popularProducts)): ?>
        <?php foreach($popularProducts as $product): ?>
          <?php 
          // Gestion des prix
          $price = $product['prix'] ?? 0;
          $salePrice = null;
          
          if (isset($product['en_solde']) && $product['en_solde'] && isset($product['prix_solde'])) {
              $salePrice = $product['prix_solde'];
          }
          
          $displayPrice = $salePrice ?: $price;
          
          // Génération des étoiles
          $stars = generateStars($product['note_moyenne'] ?? 0);
          
          // Gestion de l'image
          $image = '../assets/images/default-product.png';
          if (!empty($product['image_principale'])) {
              $image = htmlspecialchars($product['image_principale']);
          }
          
          // Description tronquée
          $description = htmlspecialchars($product['description'] ?? '');
          $shortDescription = strlen($description) > 100 ? substr($description, 0, 100) . '...' : $description;
          ?>
          
          <div class="product-card">
            <div class="product-image">
              <img src="<?php echo $image; ?>" 
                   alt="<?php echo htmlspecialchars($product['nom_produit']); ?>"
                   onerror="this.src='../assets/images/default-product.png'">
              
              <?php if ($salePrice): ?>
                <span class="product-badge">Promo</span>
              <?php elseif (isset($product['ventes_count']) && $product['ventes_count'] > 10): ?>
                <span class="product-badge">Populaire</span>
              <?php endif; ?>
            </div>
            
            <div class="product-info">
              <h3><?php echo htmlspecialchars($product['nom_produit']); ?></h3>
              <p><?php echo $shortDescription; ?></p>
              <div class="product-meta">
                <?php if ($salePrice): ?>
                  <span class="price old-price">
                    <?php echo number_format($price, 0, ',', ' '); ?> KMF
                  </span>
                  <span class="price new-price">
                    <?php echo number_format($salePrice, 0, ',', ' '); ?> KMF/
                    <?php echo htmlspecialchars($product['unite_mesure'] ?? 'unité'); ?>
                  </span>
                <?php else: ?>
                  <span class="price">
                    <?php echo number_format($displayPrice, 0, ',', ' '); ?> KMF/
                    <?php echo htmlspecialchars($product['unite_mesure'] ?? 'unité'); ?>
                  </span>
                <?php endif; ?>
                <span class="rating"><?php echo $stars; ?></span>
              </div>
            </div>
            
            <a href="bout.php?id=<?php echo $product['id_boutique']; ?>" class="product-btn">Voir la boutique</a>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div style="grid-column: 1 / -1; text-align: center; padding: 2rem; color: #666;">
          <p>Aucun produit disponible pour le moment.</p>
          <?php if (!$db): ?>
            <p style="color: #ff6b6b; font-size: 0.9rem; margin-top: 0.5rem;">
              <em>Erreur de connexion à la base de données</em>
            </p>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- ===== COMMENT ÇA MARCHE ===== -->
  <section class="how-it-works">
    <div class="container">
      <h2>Comment ça marche</h2>
      <div class="steps">
        <div class="step">
          <div class="step-icon">1</div>
          <h3>Parcourir</h3>
          <p>Explorez nos boutiques et produits locaux</p>
        </div>
        <div class="step">
          <div class="step-icon">2</div>
          <h3>Commander</h3>
          <p>Choisissez vos produits et passez commande</p>
        </div>
        <div class="step">
          <div class="step-icon">3</div>
          <h3>Recevoir</h3>
          <p>Recevez vos produits frais directement</p>
        </div>
      </div>
    </div>
  </section>

  <!-- ===== CONTACT ===== -->
  <section class="contact-section">
    <div class="container">
      <div class="contact-content">
        <div class="contact-info">
          <h3>Contactez-nous</h3>
          <div class="contact-item">
            <span class="contact-icon">📞</span>
            <span><?php echo htmlspecialchars($systemParams['telephone_support'] ?? '+2693274098'); ?></span>
          </div>
          <div class="contact-item">
            <span class="contact-icon">✉️</span>
            <a href="mailto:<?php echo htmlspecialchars($systemParams['email_contact'] ?? 'contact@ecomores.com'); ?>">
              <?php echo htmlspecialchars($systemParams['email_contact'] ?? 'contact@ecomores.com'); ?>
            </a>
          </div>
          <div class="contact-item">
            <span class="contact-icon">📍</span>
            <span>Comores 🇰🇲</span>
          </div>
        </div>
        <div class="newsletter">
          <h3>Restez informé</h3>
          <p>Recevez nos dernières offres et nouveautés</p>
          <form class="newsletter-form" action="subscribe.php" method="POST">
            <input type="email" name="email" placeholder="Votre email" required>
            <button type="submit">S'abonner</button>
          </form>
        </div>
      </div>
    </div>
  </section>

  <footer>
    <div class="container">
      <p>&copy; <?php echo date('Y'); ?> Marché Naturel des Comores. Tous droits réservés.</p>
      <?php if (!$db): ?>
        <p style="font-size: 0.8rem; color: #ff6b6b; margin-top: 0.5rem;">
          <em>Avertissement : Les données ne sont pas actualisées en temps réel</em>
        </p>
      <?php endif; ?>
    </div>
  </footer>

  <script src="../js/acceui.js"></script>
  <script src="../js/header.js"></script>
</body>
</html>