<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails de la Boutique - Marché Naturel des Comores</title>
    <link rel="stylesheet" href="../css/bout.css">
    <link rel="stylesheet" href="../css/header.css">
    <style>
        /* Styles spécifiques pour les détails de boutique */
        .boutique-details-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .boutique-header {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            padding: 40px;
            border-radius: 15px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }
        
        .boutique-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('../assets/images/pattern.png');
            opacity: 0.1;
        }
        
        .boutique-info {
            position: relative;
            z-index: 1;
        }
        
        .boutique-image-main {
            width: 200px;
            height: 200px;
            border-radius: 15px;
            object-fit: cover;
            border: 5px solid white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            margin-right: 30px;
            float: left;
        }
        
        .boutique-title {
            margin-top: 0;
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .boutique-rating {
            font-size: 1.2rem;
            color: #FFD700;
            margin-bottom: 15px;
        }
        
        .boutique-location {
            font-size: 1.1rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .boutique-badge {
            display: inline-block;
            padding: 5px 15px;
            background: #3498db;
            color: white;
            border-radius: 20px;
            font-size: 0.9rem;
            margin-right: 10px;
        }
        
        .boutique-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border: 1px solid #e0e0e0;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #2ecc71;
            display: block;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 2px solid #e0e0e0;
            padding-bottom: 10px;
        }
        
        .tab-btn {
            padding: 10px 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            color: #666;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .tab-btn.active {
            background: #2ecc71;
            color: white;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
            animation: fadeIn 0.5s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .product-card-detail {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            border: 1px solid #e0e0e0;
        }
        
        .product-card-detail:hover {
            transform: translateY(-5px);
        }
        
        .product-image-detail {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        
        .product-info-detail {
            padding: 15px;
        }
        
        .product-price {
            color: #2ecc71;
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        .product-price-old {
            text-decoration: line-through;
            color: #999;
            font-size: 0.9rem;
            margin-left: 10px;
        }
        
        .btn-acheter {
            display: block;
            width: 100%;
            padding: 10px;
            background: #2ecc71;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-align: center;
            margin-top: 10px;
            transition: background 0.3s;
        }
        
        .btn-acheter:hover {
            background: #27ae60;
        }
        
        .contact-info {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 10px;
            margin-top: 30px;
        }
        
        .contact-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .no-products {
            text-align: center;
            padding: 50px;
            color: #666;
        }
        
        .back-button {
            display: inline-block;
            padding: 10px 20px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-bottom: 20px;
            transition: background 0.3s;
        }
        
        .back-button:hover {
            background: #2980b9;
        }
        
        @media (max-width: 768px) {
            .boutique-image-main {
                float: none;
                margin: 0 auto 20px;
                display: block;
            }
            
            .boutique-title {
                font-size: 1.8rem;
                text-align: center;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }
        }
    </style>
</head>
<body>

<?php
// Inclure la configuration de la base de données
require_once 'db_config.php';

// Initialiser la connexion PDO
$db = null;

try {
    if (function_exists('getDatabaseConnection')) {
        $db = getDatabaseConnection();
    } else {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $db = new PDO($dsn, DB_USER, DB_PASS, $pdo_options);
    }
} catch (Exception $e) {
    error_log("Erreur de connexion : " . $e->getMessage());
    die("Erreur de connexion à la base de données.");
}

// Vérifier que l'ID de la boutique est présent
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID de boutique invalide.");
}

$boutique_id = intval($_GET['id']);

// Fonctions utilitaires
function generateStars($rating) {
    if (!$rating) return '☆☆☆☆☆';
    
    $fullStars = floor($rating);
    $halfStar = ($rating - $fullStars) >= 0.5;
    $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);
    
    $stars = str_repeat('★', $fullStars);
    if ($halfStar) $stars .= '½';
    $stars .= str_repeat('☆', $emptyStars);
    
    return $stars;
}

function getQualityBadge($qualite) {
    if (!$qualite) return null;
    
    switch($qualite) {
        case 'premium':
            return ['text' => '⭐ Premium', 'class' => 'premium', 'color' => '#FFD700'];
        case 'recommandé':
            return ['text' => '👍 Recommandé', 'class' => 'standard', 'color' => '#3498db'];
        case 'bio':
            return ['text' => '🌱 Bio', 'class' => 'bio', 'color' => '#2ecc71'];
        case 'nouveau':
            return ['text' => '🆕 Nouveau', 'class' => 'new', 'color' => '#e74c3c'];
        default:
            return null;
    }
}

// Récupérer les informations de la boutique
$boutique = null;
$produits = [];
$avis = [];

if ($db) {
    try {
        // Récupérer la boutique
        $stmt = $db->prepare("
            SELECT b.*, 
                   v.nom_ville, 
                   i.nom_ile,
                   q.nom_quartier,
                   COUNT(DISTINCT p.id_produit) as produits_count,
                   ROUND(AVG(ab.note), 1) as avg_rating,
                   COUNT(DISTINCT ab.id_avis_boutique) as avis_count
            FROM boutiques b
            LEFT JOIN villes v ON b.id_ville = v.id_ville
            LEFT JOIN iles i ON v.id_ile = i.id_ile
            LEFT JOIN quartiers q ON b.id_quartier = q.id_quartier
            LEFT JOIN produits p ON b.id_boutique = p.id_boutique AND p.statut = 'disponible'
            LEFT JOIN avis_boutiques ab ON b.id_boutique = ab.id_boutique AND ab.statut = 'approuve'
            WHERE b.id_boutique = :id AND b.statut = 'verifie'
            GROUP BY b.id_boutique
        ");
        
        $stmt->execute([':id' => $boutique_id]);
        $boutique = $stmt->fetch();
        
        if (!$boutique) {
            die("Boutique non trouvée ou non vérifiée.");
        }
        
        // Récupérer les produits de la boutique
        $stmt = $db->prepare("
            SELECT p.*, 
                   c.nom_categorie,
                   ROUND(AVG(av.note), 1) as avg_rating,
                   COUNT(DISTINCT av.id_avis) as avis_count
            FROM produits p
            LEFT JOIN categories_produits c ON p.id_categorie = c.id_categorie
            LEFT JOIN avis_produits av ON p.id_produit = av.id_produit AND av.statut = 'approuve'
            WHERE p.id_boutique = :id AND p.statut = 'disponible' AND p.quantite_stock > 0
            GROUP BY p.id_produit
            ORDER BY p.ventes_count DESC, p.date_publication DESC
        ");
        
        $stmt->execute([':id' => $boutique_id]);
        $produits = $stmt->fetchAll();
        
        // Récupérer les avis de la boutique
        $stmt = $db->prepare("
            SELECT ab.*, 
                   DATE_FORMAT(ab.date_avis, '%d/%m/%Y %H:%i') as date_formatted
            FROM avis_boutiques ab
            WHERE ab.id_boutique = :id AND ab.statut = 'approuve'
            ORDER BY ab.date_avis DESC
            LIMIT 10
        ");
        
        $stmt->execute([':id' => $boutique_id]);
        $avis = $stmt->fetchAll();
        
    } catch (Exception $e) {
        error_log("Erreur récupération données boutique: " . $e->getMessage());
        die("Erreur lors de la récupération des données.");
    }
}

// Calculer la note moyenne
$rating = $boutique['avg_rating'] ?? ($boutique['note_moyenne'] ?? 0);
$stars = generateStars($rating);
$badge = getQualityBadge($boutique['qualite']);

// Gestion des images
$logo = !empty($boutique['logo_url']) ? htmlspecialchars($boutique['logo_url']) : '../assets/images/default-store.png';
$photo = !empty($boutique['photo_boutique']) ? htmlspecialchars($boutique['photo_boutique']) : $logo;
?>

    <!-- HEADER -->
    <header>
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

    <div class="boutique-details-container">
        <!-- Bouton retour -->
        <a href="bout.php" class="back-button">← Retour aux boutiques</a>
        
        <!-- En-tête de la boutique -->
        <div class="boutique-header">
            <div class="boutique-info">
                <img src="<?php echo $photo; ?>" 
                     alt="<?php echo htmlspecialchars($boutique['nom_boutique']); ?>"
                     class="boutique-image-main"
                     onerror="this.src='../assets/images/default-store.png'">
                
                <h1 class="boutique-title"><?php echo htmlspecialchars($boutique['nom_boutique']); ?></h1>
                
                <?php if ($badge): ?>
                    <span class="boutique-badge" style="background: <?php echo $badge['color']; ?>">
                        <?php echo $badge['text']; ?>
                    </span>
                <?php endif; ?>
                
                <div class="boutique-rating">
                    <?php echo $stars; ?> 
                    <?php echo number_format($rating, 1); ?>/5 
                    (<?php echo $boutique['avis_count'] ?? 0; ?> avis)
                </div>
                
                <div class="boutique-location">
                    <span>📍</span>
                    <strong>
                        <?php echo htmlspecialchars($boutique['nom_ville']); ?>, 
                        <?php echo htmlspecialchars($boutique['nom_ile']); ?>
                        <?php if ($boutique['nom_quartier']): ?>
                            - <?php echo htmlspecialchars($boutique['nom_quartier']); ?>
                        <?php endif; ?>
                    </strong>
                </div>
                
                <p><?php echo nl2br(htmlspecialchars($boutique['description'])); ?></p>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="boutique-stats-grid">
            <div class="stat-card">
                <span class="stat-number"><?php echo $boutique['produits_count'] ?? 0; ?></span>
                <span class="stat-label">Produits disponibles</span>
            </div>
            
            <div class="stat-card">
                <span class="stat-number"><?php echo $boutique['ventes_totales'] ?? 0; ?></span>
                <span class="stat-label">Ventes totales</span>
            </div>
            
            <div class="stat-card">
                <span class="stat-number"><?php echo number_format($rating, 1); ?>/5</span>
                <span class="stat-label">Note moyenne</span>
            </div>
            
            <div class="stat-card">
                <span class="stat-number"><?php 
                    $jours = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
                    echo in_array(date('D'), ['Sat', 'Sun']) ? 'Fermé' : 'Ouvert';
                ?></span>
                <span class="stat-label">Statut actuel</span>
            </div>
        </div>

        <!-- Onglets -->
        <div class="tabs">
            <button class="tab-btn active" onclick="openTab('produits')">Produits (<?php echo count($produits); ?>)</button>
            <button class="tab-btn" onclick="openTab('infos')">Informations</button>
            <button class="tab-btn" onclick="openTab('avis')">Avis (<?php echo $boutique['avis_count'] ?? 0; ?>)</button>
            <button class="tab-btn" onclick="openTab('contact')">Contact</button>
        </div>

        <!-- Contenu des onglets -->
        <div id="produits" class="tab-content active">
            <?php if (!empty($produits)): ?>
                <div class="products-grid">
                    <?php foreach($produits as $produit): ?>
                        <?php 
                        $produitRating = $produit['avg_rating'] ?? ($produit['note_moyenne'] ?? 0);
                        $produitStars = generateStars($produitRating);
                        $produitImage = !empty($produit['image_principale']) 
                            ? htmlspecialchars($produit['image_principale']) 
                            : '../assets/images/default-product.png';
                        
                        $prixFinal = $produit['prix'];
                        if ($produit['en_solde'] && $produit['prix_solde']) {
                            $prixFinal = $produit['prix_solde'];
                        }
                        ?>
                        
                        <div class="product-card-detail">
                            <img src="<?php echo $produitImage; ?>" 
                                 alt="<?php echo htmlspecialchars($produit['nom_produit']); ?>"
                                 class="product-image-detail"
                                 onerror="this.src='../assets/images/default-product.png'">
                            
                            <div class="product-info-detail">
                                <h4><?php echo htmlspecialchars($produit['nom_produit']); ?></h4>
                                <p class="product-price">
                                    <?php echo number_format($prixFinal, 0, ',', ' '); ?> KMF
                                    <?php if ($produit['en_solde'] && $produit['prix_solde']): ?>
                                        <span class="product-price-old">
                                            <?php echo number_format($produit['prix'], 0, ',', ' '); ?> KMF
                                        </span>
                                    <?php endif; ?>
                                </p>
                                
                                <div class="boutique-rating" style="font-size: 0.9rem;">
                                    <?php echo $produitStars; ?> 
                                    <?php echo number_format($produitRating, 1); ?>/5
                                </div>
                                
                                <p style="font-size: 0.9rem; color: #666; margin: 5px 0;">
                                    Stock: <?php echo $produit['quantite_stock']; ?> 
                                    <?php echo htmlspecialchars($produit['unite_mesure']); ?>
                                </p>
                                
                                <p style="font-size: 0.8rem; color: #888; margin: 5px 0;">
                                    Catégorie: <?php echo htmlspecialchars($produit['nom_categorie']); ?>
                                </p>
                                
                                <button class="btn-acheter" onclick="ajouterAuPanier(<?php echo $produit['id_produit']; ?>)">
                                    🛒 Ajouter au panier
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-products">
                    <h3>Aucun produit disponible pour le moment</h3>
                    <p>Cette boutique n'a pas encore ajouté de produits.</p>
                </div>
            <?php endif; ?>
        </div>

        <div id="infos" class="tab-content">
            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px;">
                <h3>À propos de cette boutique</h3>
                
                <?php if (!empty($boutique['specialites'])): ?>
                    <h4>Spécialités :</h4>
                    <p><?php echo nl2br(htmlspecialchars($boutique['specialites'])); ?></p>
                <?php endif; ?>
                
                <?php if (!empty($boutique['produits_vendus'])): ?>
                    <h4>Produits vendus :</h4>
                    <p><?php echo nl2br(htmlspecialchars($boutique['produits_vendus'])); ?></p>
                <?php endif; ?>
                
                <?php if (!empty($boutique['methode_production'])): ?>
                    <h4>Méthode de production :</h4>
                    <p>
                        <?php 
                        $methodes = [
                            'bio' => 'Agriculture biologique',
                            'traditionnel' => 'Méthode traditionnelle',
                            'raisonnee' => 'Agriculture raisonnée',
                            'permaculture' => 'Permaculture',
                            'autre' => 'Autre méthode'
                        ];
                        echo htmlspecialchars($methodes[$boutique['methode_production']] ?? $boutique['methode_production']);
                        ?>
                    </p>
                <?php endif; ?>
                
                <?php if (!empty($boutique['frequence_approvisionnement'])): ?>
                    <h4>Fréquence d'approvisionnement :</h4>
                    <p>
                        <?php 
                        $frequences = [
                            'quotidien' => 'Quotidienne',
                            'hebdomadaire' => 'Hebdomadaire',
                            'mensuelle' => 'Mensuelle',
                            'saisonniere' => 'Saisonnière'
                        ];
                        echo htmlspecialchars($frequences[$boutique['frequence_approvisionnement']] ?? $boutique['frequence_approvisionnement']);
                        ?>
                    </p>
                <?php endif; ?>
                
                <?php if (!empty($boutique['horaires'])): ?>
                    <h4>Horaires d'ouverture :</h4>
                    <p><?php echo htmlspecialchars($boutique['horaires']); ?></p>
                <?php endif; ?>
                
                <?php if (!empty($boutique['adresse_complete'])): ?>
                    <h4>Adresse complète :</h4>
                    <p><?php echo nl2br(htmlspecialchars($boutique['adresse_complete'])); ?></p>
                <?php endif; ?>
                
                <h4>Date de création :</h4>
                <p><?php echo date('d/m/Y', strtotime($boutique['date_creation'])); ?></p>
                
                <?php if (!empty($boutique['date_verification'])): ?>
                    <h4>Vérifiée le :</h4>
                    <p><?php echo date('d/m/Y', strtotime($boutique['date_verification'])); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div id="avis" class="tab-content">
            <?php if (!empty($avis)): ?>
                <div style="background: #f8f9fa; padding: 20px; border-radius: 10px;">
                    <h3>Avis des clients (<?php echo count($avis); ?>)</h3>
                    
                    <?php foreach($avis as $avisItem): ?>
                        <div style="background: white; padding: 15px; margin-bottom: 15px; border-radius: 8px; border: 1px solid #e0e0e0;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                <strong><?php echo htmlspecialchars($avisItem['nom_client']); ?></strong>
                                <span style="color: #FFD700; font-size: 1.1rem;">
                                    <?php echo str_repeat('★', $avisItem['note']); ?><?php echo str_repeat('☆', 5 - $avisItem['note']); ?>
                                </span>
                            </div>
                            
                            <?php if (!empty($avisItem['commentaire'])): ?>
                                <p style="margin: 10px 0;"><?php echo nl2br(htmlspecialchars($avisItem['commentaire'])); ?></p>
                            <?php endif; ?>
                            
                            <div style="font-size: 0.8rem; color: #888; text-align: right;">
                                <?php echo $avisItem['date_formatted']; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <?php if (count($avis) < ($boutique['avis_count'] ?? 0)): ?>
                        <p style="text-align: center; margin-top: 20px;">
                            <a href="#" style="color: #2ecc71; text-decoration: none;">
                                Voir tous les avis (<?php echo $boutique['avis_count'] ?? 0; ?>)
                            </a>
                        </p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="no-products">
                    <h3>Aucun avis pour le moment</h3>
                    <p>Soyez le premier à donner votre avis sur cette boutique !</p>
                </div>
            <?php endif; ?>
        </div>

        <div id="contact" class="tab-content">
            <div class="contact-info">
                <h3>Contactez cette boutique</h3>
                
                <?php if (!empty($boutique['telephone_boutique'])): ?>
                    <div class="contact-item">
                        <span style="font-size: 1.2rem;">📞</span>
                        <div>
                            <strong>Téléphone :</strong><br>
                            <a href="tel:<?php echo htmlspecialchars($boutique['telephone_boutique']); ?>" 
                               style="color: #2ecc71; text-decoration: none;">
                                <?php echo htmlspecialchars($boutique['telephone_boutique']); ?>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($boutique['email_boutique'])): ?>
                    <div class="contact-item">
                        <span style="font-size: 1.2rem;">✉️</span>
                        <div>
                            <strong>Email :</strong><br>
                            <a href="mailto:<?php echo htmlspecialchars($boutique['email_boutique']); ?>" 
                               style="color: #2ecc71; text-decoration: none;">
                                <?php echo htmlspecialchars($boutique['email_boutique']); ?>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($boutique['whatsapp_numero'])): ?>
                    <div class="contact-item">
                        <span style="font-size: 1.2rem;">💬</span>
                        <div>
                            <strong>WhatsApp :</strong><br>
                            <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $boutique['whatsapp_numero']); ?>" 
                               target="_blank"
                               style="color: #2ecc71; text-decoration: none;">
                                <?php echo htmlspecialchars($boutique['whatsapp_numero']); ?>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($boutique['site_web'])): ?>
                    <div class="contact-item">
                        <span style="font-size: 1.2rem;">🌐</span>
                        <div>
                            <strong>Site web :</strong><br>
                            <a href="<?php echo htmlspecialchars($boutique['site_web']); ?>" 
                               target="_blank"
                               style="color: #2ecc71; text-decoration: none;">
                                <?php echo htmlspecialchars($boutique['site_web']); ?>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($boutique['facebook_url'])): ?>
                    <div class="contact-item">
                        <span style="font-size: 1.2rem;">📘</span>
                        <div>
                            <strong>Facebook :</strong><br>
                            <a href="<?php echo htmlspecialchars($boutique['facebook_url']); ?>" 
                               target="_blank"
                               style="color: #2ecc71; text-decoration: none;">
                                <?php echo htmlspecialchars($boutique['facebook_url']); ?>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($boutique['instagram_url'])): ?>
                    <div class="contact-item">
                        <span style="font-size: 1.2rem;">📷</span>
                        <div>
                            <strong>Instagram :</strong><br>
                            <a href="<?php echo htmlspecialchars($boutique['instagram_url']); ?>" 
                               target="_blank"
                               style="color: #2ecc71; text-decoration: none;">
                                <?php echo htmlspecialchars($boutique['instagram_url']); ?>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="contact-item">
                    <span style="font-size: 1.2rem;">📍</span>
                    <div>
                        <strong>Adresse :</strong><br>
                        <?php echo nl2br(htmlspecialchars($boutique['adresse_complete'])); ?><br>
                        <?php echo htmlspecialchars($boutique['nom_ville']); ?>, 
                        <?php echo htmlspecialchars($boutique['nom_ile']); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-info">
                    <div class="logo-footer">
                        <img src="../assets/images/logo.png" alt="Logo E-Comores">
                        <h3>Marché Naturel des Comores</h3>
                    </div>
                    <p>Connectons les producteurs locaux aux consommateurs comoriens</p>
                </div>

                <div class="footer-contact">
                    <h4>Contactez-nous</h4>
                    <?php
                    $contactEmail = 'contact@ecomores.com';
                    $contactPhone = '+2693274098';
                    
                    if ($db) {
                        try {
                            $stmt = $db->query("SELECT cle, valeur FROM parametres_systeme WHERE cle IN ('email_contact', 'telephone_support')");
                            $params = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
                            if (isset($params['email_contact'])) $contactEmail = $params['email_contact'];
                            if (isset($params['telephone_support'])) $contactPhone = $params['telephone_support'];
                        } catch (Exception $e) {
                            error_log("Erreur récupération paramètres: " . $e->getMessage());
                        }
                    }
                    ?>
                    <div class="contact-item">
                        <span class="contact-icon">📞</span>
                        <span><?php echo htmlspecialchars($contactPhone); ?></span>
                    </div>
                    <div class="contact-item">
                        <span class="contact-icon">✉️</span>
                        <a href="mailto:<?php echo htmlspecialchars($contactEmail); ?>"><?php echo htmlspecialchars($contactEmail); ?></a>
                    </div>
                    <div class="contact-item">
                        <span class="contact-icon">📍</span>
                        <span>Comores 🇰🇲</span>
                    </div>
                </div>

                <div class="footer-links">
                    <h4>Liens rapides</h4>
                    <ul>
                        <li><a href="index.php">Accueil</a></li>
                        <li><a href="bout.php">Boutiques</a></li>
                        <li><a href="prod.php">Produits</a></li>
                        <li><a href="gerant.php">Espace Gérant</a></li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Marché Naturel des Comores. Tous droits réservés.</p>
            </div>
        </div>
    </footer>

    <script>
        // Fonction pour gérer les onglets
        function openTab(tabName) {
            // Cacher tous les onglets
            const tabContents = document.querySelectorAll('.tab-content');
            tabContents.forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Désactiver tous les boutons d'onglet
            const tabBtns = document.querySelectorAll('.tab-btn');
            tabBtns.forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Afficher l'onglet sélectionné
            document.getElementById(tabName).classList.add('active');
            
            // Activer le bouton correspondant
            event.currentTarget.classList.add('active');
        }
        
        // Fonction pour ajouter au panier (exemple)
        function ajouterAuPanier(produitId) {
            alert('Produit ' + produitId + ' ajouté au panier !');
            // Ici vous ajouteriez le code pour ajouter au panier via AJAX
        }
        
        // Vérifier si une ancre est présente dans l'URL
        window.addEventListener('DOMContentLoaded', function() {
            const hash = window.location.hash.substring(1);
            if (hash && ['produits', 'infos', 'avis', 'contact'].includes(hash)) {
                openTab(hash);
            }
        });
    </script>
    
    <script src="../js/main.js"></script>
    <script src="../js/header.js"></script>
</body>
</html>