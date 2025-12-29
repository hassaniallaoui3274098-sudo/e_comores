<?php
/**
 * Page produits - Version dynamique complète
 * 
 * @package Ecomores
 * @version 1.0.0
 */

session_start();
require_once 'db_config.php';

// Récupérer les paramètres GET
$id_boutique = isset($_GET['id_boutique']) ? intval($_GET['id_boutique']) : 0;
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
$categorie = isset($_GET['categorie']) ? intval($_GET['categorie']) : 0;
$tri = isset($_GET['tri']) ? $_GET['tri'] : 'nouveaute';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Variables pour stocker les données
$boutique = null;
$produits = [];
$categories = [];
$boutiques_liste = [];
$total_produits = 0;
$total_pages = 0;
$error = '';
$success = '';

try {
    // Connexion à la base de données
    $db = getDatabaseConnection();
    
    // 1. Récupérer les informations de la boutique si spécifiée
    if ($id_boutique > 0) {
        $sql_boutique = "SELECT b.*, v.nom_ville, i.nom_ile 
                        FROM boutiques b
                        LEFT JOIN villes v ON b.id_ville = v.id_ville
                        LEFT JOIN iles i ON v.id_ile = i.id_ile
                        WHERE b.id_boutique = ? AND b.statut = ?";
        $stmt = $db->prepare($sql_boutique);
        $stmt->execute([$id_boutique, STATUS_VERIFIED]);
        $boutique = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // 2. Récupérer toutes les catégories pour le filtre
    $sql_categories = "SELECT * FROM categories_produits ORDER BY nom_categorie";
    $stmt = $db->query($sql_categories);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 3. Récupérer toutes les boutiques vérifiées pour le filtre
    $sql_boutiques = "SELECT id_boutique, nom_boutique FROM boutiques 
                      WHERE statut = ? ORDER BY nom_boutique";
    $stmt = $db->prepare($sql_boutiques);
    $stmt->execute([STATUS_VERIFIED]);
    $boutiques_liste = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 4. Construire la requête pour les produits avec filtres
    $where_conditions = ["p.statut = 'disponible'", "p.quantite_stock > 0"];
    $params = [];
    
    // Filtre par boutique
    if ($id_boutique > 0) {
        $where_conditions[] = "p.id_boutique = ?";
        $params[] = $id_boutique;
    }
    
    // Filtre par catégorie
    if ($categorie > 0) {
        $where_conditions[] = "p.id_categorie = ?";
        $params[] = $categorie;
    }
    
    // Filtre par recherche
    if (!empty($search_term)) {
        $where_conditions[] = "(p.nom_produit LIKE ? OR p.description LIKE ? OR p.marque LIKE ?)";
        $search_like = "%$search_term%";
        $params[] = $search_like;
        $params[] = $search_like;
        $params[] = $search_like;
    }
    
    // 5. Compter le nombre total de produits
    $count_sql = "SELECT COUNT(*) as total 
                  FROM produits p
                  JOIN boutiques b ON p.id_boutique = b.id_boutique
                  WHERE " . implode(" AND ", $where_conditions);
    
    $stmt = $db->prepare($count_sql);
    $stmt->execute($params);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_produits = $result['total'];
    $total_pages = ceil($total_produits / $limit);
    
    // 6. Définir l'ordre de tri
    $order_by = "p.date_publication DESC"; // Par défaut
    switch ($tri) {
        case 'prix-croissant':
            $order_by = "p.prix ASC";
            break;
        case 'prix-decroissant':
            $order_by = "p.prix DESC";
            break;
        case 'nom':
            $order_by = "p.nom_produit ASC";
            break;
        case 'populaire':
            $order_by = "p.ventes_count DESC";
            break;
        case 'note':
            $order_by = "p.note_moyenne DESC";
            break;
        case 'nouveaute':
        default:
            $order_by = "p.date_publication DESC";
            break;
    }
    
    // 7. Récupérer les produits avec pagination
    $sql_produits = "SELECT p.*, 
                    b.nom_boutique, 
                    b.logo_url, 
                    b.id_gerant,
                    c.nom_categorie,
                    c.icone,
                    AVG(av.note) as note_moyenne_calcul,
                    COUNT(av.id_avis) as nombre_avis_total,
                    (p.ventes_count + (SELECT COUNT(*) FROM details_commande dc 
                                      JOIN commandes cmd ON dc.id_commande = cmd.id_commande 
                                      WHERE dc.id_produit = p.id_produit 
                                      AND cmd.statut_paiement = 'paye')) as ventes_totales
                    FROM produits p
                    LEFT JOIN boutiques b ON p.id_boutique = b.id_boutique
                    LEFT JOIN categories_produits c ON p.id_categorie = c.id_categorie
                    LEFT JOIN avis_produits av ON p.id_produit = av.id_produit AND av.statut = 'approuve'
                    WHERE " . implode(" AND ", $where_conditions) . "
                    GROUP BY p.id_produit
                    ORDER BY $order_by
                    LIMIT ? OFFSET ?";
    
    // Ajouter les paramètres de pagination
    $params_pagination = array_merge($params, [$limit, $offset]);
    
    $stmt = $db->prepare($sql_produits);
    $stmt->execute($params_pagination);
    $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 8. Gérer le panier
    $cart_count = 0;
    if (isset($_SESSION['id_client'])) {
        $stmt = $db->prepare("SELECT SUM(quantite) as total FROM panier WHERE id_client = ?");
        $stmt->execute([$_SESSION['id_client']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $cart_count = $result['total'] ?? 0;
    }
    
} catch (PDOException $e) {
    $error = "Erreur de base de données : " . htmlspecialchars($e->getMessage());
    error_log("Erreur prod.php: " . $e->getMessage());
}

// Calculer le titre de la page
$page_title = "Produits - E-Comores";
if ($boutique) {
    $page_title = htmlspecialchars($boutique['nom_boutique']) . " - Produits";
} elseif (!empty($search_term)) {
    $page_title = "Recherche : " . htmlspecialchars($search_term);
}

// Gérer l'ajout au panier via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
    header('Content-Type: application/json');
    
    try {
        $id_produit = intval($_POST['id_produit']);
        $quantite = intval($_POST['quantite'] ?? 1);
        
        // Vérifier si l'utilisateur est connecté
        if (!isset($_SESSION['id_client'])) {
            echo json_encode([
                'success' => false,
                'message' => 'Veuillez vous connecter pour ajouter au panier'
            ]);
            exit;
        }
        
        // Vérifier si le produit existe et est disponible
        $stmt = $db->prepare("SELECT quantite_stock FROM produits WHERE id_produit = ? AND statut = 'disponible'");
        $stmt->execute([$id_produit]);
        $produit = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$produit) {
            echo json_encode([
                'success' => false,
                'message' => 'Produit non disponible'
            ]);
            exit;
        }
        
        // Vérifier le stock
        if ($quantite > $produit['quantite_stock']) {
            echo json_encode([
                'success' => false,
                'message' => 'Stock insuffisant'
            ]);
            exit;
        }
        
        // Vérifier si le produit est déjà dans le panier
        $stmt = $db->prepare("SELECT * FROM panier WHERE id_client = ? AND id_produit = ?");
        $stmt->execute([$_SESSION['id_client'], $id_produit]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {
            // Mettre à jour la quantité
            $new_qty = $existing['quantite'] + $quantite;
            if ($new_qty <= $produit['quantite_stock']) {
                $stmt = $db->prepare("UPDATE panier SET quantite = ? WHERE id_panier = ?");
                $stmt->execute([$new_qty, $existing['id_panier']]);
            }
        } else {
            // Ajouter au panier
            $stmt = $db->prepare("INSERT INTO panier (id_client, id_produit, quantite) VALUES (?, ?, ?)");
            $stmt->execute([$_SESSION['id_client'], $id_produit, $quantite]);
        }
        
        // Récupérer le nouveau nombre d'articles dans le panier
        $stmt = $db->prepare("SELECT SUM(quantite) as total FROM panier WHERE id_client = ?");
        $stmt->execute([$_SESSION['id_client']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $new_cart_count = $result['total'] ?? 0;
        
        echo json_encode([
            'success' => true,
            'message' => 'Produit ajouté au panier',
            'cart_count' => $new_cart_count
        ]);
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de l\'ajout au panier'
        ]);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="../css/prod.css">
    <link rel="stylesheet" href="../css/header.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Styles pour les notifications */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 5px;
            color: white;
            z-index: 9999;
            animation: slideIn 0.3s ease-out;
            max-width: 300px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .notification.success {
            background-color: #28a745;
        }
        
        .notification.error {
            background-color: #dc3545;
        }
        
        .notification.warning {
            background-color: #ffc107;
            color: #212529;
        }
        
        .notification.info {
            background-color: #17a2b8;
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
        
        /* Styles pour le chargement */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Améliorations pour les cartes produits */
        .product-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        /* Bouton AJAX */
        .btn-ajax {
            position: relative;
        }
        
        .btn-ajax .loading {
            margin-right: 8px;
        }
    </style>
</head>
<body>

<!-- Notification container -->
<div id="notificationContainer"></div>

<header>
    <div class="header-inner">
        <a href="index.php" class="logo">
            <img src="../assets/images/logo.png" alt="E-Comores Logo">
            <h1>Djuzo</h1>
        </a>

        <nav class="main-nav" id="mainNav">
            <a href="index.php">Accueil</a>
            <a href="bout.php">Entreprises</a>
            <a href="prod.php" class="active">Produits</a>
            <a href="actuel.php">Actualités</a>
        </nav>

        <div class="header-actions">
            <div class="cart-icon">
                <a href="panier.php">
                    <i class="fas fa-shopping-cart"></i> Panier
                    <span class="cart-count" id="cartCount"><?php echo $cart_count; ?></span>
                </a>
            </div>
            <?php if (isset($_SESSION['id_gerant'])): ?>
                <a href="gerant/dashboard.php" class="btn-gerant">
                    <i class="fas fa-tachometer-alt"></i> Tableau de bord
                </a>
            <?php else: ?>
                <a href="gerant.php" class="btn-gerant">
                    <i class="fas fa-store"></i> Espace Gérant
                </a>
            <?php endif; ?>
        </div>

        <button class="mobile-menu-btn" id="mobileMenuBtn">☰</button>
    </div>
</header>

<div class="mobile-nav-overlay" id="mobileNavOverlay"></div>

<main class="container">
    <!-- En-tête de la boutique -->
    <section class="boutique-header">
        <div class="boutique-info">
            <div class="boutique-identity">
                <img src="<?php echo $boutique ? htmlspecialchars($boutique['logo_url']) : '../assets/images/default-store.png'; ?>" 
                     alt="Logo boutique" class="boutique-logo"
                     onerror="this.src='../assets/images/default-store.png'">
                <div>
                    <h1 id="nomBoutique">
                        <?php 
                        if ($boutique) {
                            echo htmlspecialchars($boutique['nom_boutique']);
                        } elseif (!empty($search_term)) {
                            echo "Résultats pour : " . htmlspecialchars($search_term);
                        } else {
                            echo 'Tous les produits';
                        }
                        ?>
                    </h1>
                    <?php if ($boutique): ?>
                    <p class="muted"><?php echo htmlspecialchars($boutique['description']); ?></p>
                    <p class="muted">
                        <i class="fas fa-map-marker-alt"></i> 
                        <?php echo htmlspecialchars($boutique['nom_ville'] ?? 'Ville non spécifiée'); ?> - 
                        <?php echo htmlspecialchars($boutique['nom_ile'] ?? 'Île non spécifiée'); ?>
                    </p>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($boutique): ?>
            <div class="boutique-actions">
                <a href="tel:<?php echo htmlspecialchars($boutique['telephone_boutique'] ?? ''); ?>" 
                   class="btn-secondary">
                    <i class="fas fa-phone"></i> Appeler
                </a>
                <?php if ($boutique['whatsapp_numero']): ?>
                <a href="https://wa.me/<?php echo htmlspecialchars(str_replace('+', '', $boutique['whatsapp_numero'])); ?>" 
                   class="btn-secondary whatsapp" target="_blank">
                    <i class="fab fa-whatsapp"></i> WhatsApp
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="boutique-stats">
            <div class="stat">
                <span class="stat-number"><?php echo $total_produits; ?></span>
                <span class="stat-label">Produits</span>
            </div>
            <?php if ($boutique): ?>
            <div class="stat">
                <span class="stat-number"><?php echo $boutique['ventes_totales'] ?? 0; ?></span>
                <span class="stat-label">Ventes</span>
            </div>
            <div class="stat">
                <span class="stat-rating">
                    <?php echo number_format($boutique['note_moyenne'] ?? 0, 1); ?>
                    <i class="fas fa-star" style="color: #ffc107;"></i>
                </span>
                <span class="stat-label">Note</span>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Barre de recherche et filtres -->
    <section class="produits-controls">
        <form method="GET" action="prod.php" class="search-section" id="searchForm">
            <?php if ($id_boutique): ?>
            <input type="hidden" name="id_boutique" value="<?php echo $id_boutique; ?>">
            <?php endif; ?>
            <div class="search-bar">
                <input type="search" name="search" id="searchInput" 
                       placeholder="Rechercher un produit, une marque..." 
                       value="<?php echo htmlspecialchars($search_term); ?>">
                <button type="submit" class="btn-search">
                    <i class="fas fa-search"></i>
                </button>
                <button type="button" class="btn-search" id="btnResetSearch" title="Réinitialiser">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </form>

        <!-- Filtres -->
        <div class="filters-section">
            <form method="GET" action="prod.php" id="filterForm">
                <?php if (!empty($search_term)): ?>
                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_term); ?>">
                <?php endif; ?>
                
                <select name="id_boutique" id="filterBoutique" class="form-select">
                    <option value="">Toutes les boutiques</option>
                    <?php foreach ($boutiques_liste as $b): ?>
                    <option value="<?php echo $b['id_boutique']; ?>" 
                        <?php echo $id_boutique == $b['id_boutique'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($b['nom_boutique']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>

                <select name="categorie" id="filterCategorie" class="form-select">
                    <option value="">Toutes catégories</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id_categorie']; ?>" 
                        <?php echo $categorie == $cat['id_categorie'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['nom_categorie']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>

                <select name="tri" id="filterTri" class="form-select">
                    <option value="nouveaute" <?php echo $tri == 'nouveaute' ? 'selected' : ''; ?>>Nouveautés</option>
                    <option value="prix-croissant" <?php echo $tri == 'prix-croissant' ? 'selected' : ''; ?>>Prix croissant</option>
                    <option value="prix-decroissant" <?php echo $tri == 'prix-decroissant' ? 'selected' : ''; ?>>Prix décroissant</option>
                    <option value="nom" <?php echo $tri == 'nom' ? 'selected' : ''; ?>>Nom A-Z</option>
                    <option value="populaire" <?php echo $tri == 'populaire' ? 'selected' : ''; ?>>Plus populaires</option>
                    <option value="note" <?php echo $tri == 'note' ? 'selected' : ''; ?>>Meilleures notes</option>
                </select>

                <button type="button" class="btn-secondary" id="btnResetFilters">
                    <i class="fas fa-redo"></i> Réinitialiser
                </button>
            </form>
        </div>
    </section>

    <!-- Affichage des erreurs -->
    <?php if (!empty($error)): ?>
    <div class="error-message">
        <i class="fas fa-exclamation-circle"></i> 
        <?php echo $error; ?>
    </div>
    <?php endif; ?>

    <!-- Liste des produits -->
    <section class="liste-produits" id="listeProduits">
        <?php if (count($produits) > 0): ?>
            <div class="produits-grid">
                <?php foreach ($produits as $produit): 
                    // Calcul du prix
                    $prix_final = ($produit['en_solde'] && $produit['prix_solde'] > 0) 
                                ? $produit['prix_solde'] 
                                : $produit['prix'];
                    $prix_original = ($produit['en_solde'] && $produit['prix_solde'] > 0) 
                                    ? $produit['prix'] 
                                    : null;
                    
                    // Note moyenne
                    $note_moyenne = $produit['note_moyenne_calcul'] ?? $produit['note_moyenne'] ?? 0;
                    $nombre_avis = $produit['nombre_avis_total'] ?? $produit['nombre_avis'] ?? 0;
                    
                    // Images
                    $images = [];
                    if (!empty($produit['image_principale'])) {
                        $images[] = $produit['image_principale'];
                    }
                    if (!empty($produit['images_supplementaires'])) {
                        $supp_images = json_decode($produit['images_supplementaires'], true);
                        if (is_array($supp_images)) {
                            $images = array_merge($images, $supp_images);
                        }
                    }
                    $image_principale = !empty($images[0]) ? $images[0] : '../assets/images/default-product.png';
                    
                    // Stock
                    $stock_disponible = $produit['quantite_stock'];
                    $stock_class = $stock_disponible > 10 ? 'stock-disponible' : 
                                  ($stock_disponible > 0 ? 'stock-faible' : 'stock-epuise');
                ?>
                <article class="product-card" data-product-id="<?php echo $produit['id_produit']; ?>">
                    <div class="product-image">
                        <img src="<?php echo htmlspecialchars($image_principale); ?>" 
                             alt="<?php echo htmlspecialchars($produit['nom_produit']); ?>"
                             onerror="this.src='../assets/images/default-product.png'"
                             class="product-main-image">
                        
                        <?php if ($produit['en_solde'] && $produit['prix_solde'] > 0): ?>
                        <span class="badge badge-solde">PROMO</span>
                        <?php endif; ?>
                        
                        <?php if ($stock_disponible == 0): ?>
                        <span class="badge badge-epuise">RUPTURE</span>
                        <?php endif; ?>
                        
                        <?php if ($note_moyenne >= 4.5): ?>
                        <span class="badge badge-top">TOP</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="product-info">
                        <div class="product-header">
                            <h3 class="product-title"><?php echo htmlspecialchars($produit['nom_produit']); ?></h3>
                            
                            <?php if (!empty($produit['reference'])): ?>
                            <small class="product-ref">Ref: <?php echo htmlspecialchars($produit['reference']); ?></small>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Boutique et catégorie -->
                        <div class="product-meta">
                            <div class="product-boutique">
                                <?php if (!empty($produit['logo_url'])): ?>
                                <img src="<?php echo htmlspecialchars($produit['logo_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($produit['nom_boutique']); ?>"
                                     class="boutique-mini-logo"
                                     onerror="this.src='../assets/images/default-store.png'">
                                <?php endif; ?>
                                <span><?php echo htmlspecialchars($produit['nom_boutique']); ?></span>
                            </div>
                            
                            <div class="product-category">
                                <?php if (!empty($produit['icone'])): ?>
                                <span><?php echo $produit['icone']; ?></span>
                                <?php endif; ?>
                                <span><?php echo htmlspecialchars($produit['nom_categorie']); ?></span>
                            </div>
                        </div>
                        
                        <!-- Description courte -->
                        <p class="product-description">
                            <?php 
                            $description = strip_tags($produit['description']);
                            echo strlen($description) > 100 ? substr($description, 0, 100) . '...' : $description;
                            ?>
                        </p>
                        
                        <!-- Note et avis -->
                        <?php if ($note_moyenne > 0): ?>
                        <div class="product-rating">
                            <div class="stars">
                                <?php 
                                $full_stars = floor($note_moyenne);
                                $has_half_star = ($note_moyenne - $full_stars) >= 0.5;
                                for ($i = 1; $i <= 5; $i++): 
                                    if ($i <= $full_stars): ?>
                                    <i class="fas fa-star"></i>
                                    <?php elseif ($i == $full_stars + 1 && $has_half_star): ?>
                                    <i class="fas fa-star-half-alt"></i>
                                    <?php else: ?>
                                    <i class="far fa-star"></i>
                                    <?php endif;
                                endfor; ?>
                            </div>
                            <span class="rating-text">
                                <?php echo number_format($note_moyenne, 1); ?> 
                                (<?php echo $nombre_avis; ?> avis)
                            </span>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Prix -->
                        <div class="product-pricing">
                            <div class="price-current">
                                <strong><?php echo number_format($prix_final, 0, ',', ' '); ?> Ar</strong>
                                <?php if ($produit['unite_mesure'] && $produit['unite_mesure'] != 'unité'): ?>
                                <small>/<?php echo htmlspecialchars($produit['unite_mesure']); ?></small>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($prix_original): ?>
                            <div class="price-original">
                                <del><?php echo number_format($prix_original, 0, ',', ' '); ?> Ar</del>
                                <span class="discount-percent">
                                    -<?php echo round((($prix_original - $prix_final) / $prix_original) * 100); ?>%
                                </span>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Stock -->
                        <div class="product-stock <?php echo $stock_class; ?>">
                            <i class="fas fa-box"></i>
                            <?php if ($stock_disponible > 0): ?>
                                <?php echo $stock_disponible; ?> disponible(s)
                            <?php else: ?>
                                Épuisé
                            <?php endif; ?>
                        </div>
                        
                        <!-- Actions -->
                        <div class="product-actions">
                            <?php if ($stock_disponible > 0): ?>
                            <button class="btn-add-cart btn-ajax" 
                                    data-product-id="<?php echo $produit['id_produit']; ?>"
                                    onclick="addToCart(<?php echo $produit['id_produit']; ?>)">
                                <i class="fas fa-cart-plus"></i> Ajouter
                            </button>
                            
                            <button class="btn-buy-now" 
                                    onclick="window.location.href='checkout.php?produit=<?php echo $produit['id_produit']; ?>'">
                                <i class="fas fa-bolt"></i> Acheter
                            </button>
                            <?php else: ?>
                            <button class="btn-disabled" disabled>
                                <i class="fas fa-ban"></i> Épuisé
                            </button>
                            <button class="btn-notify" onclick="notifyMe(<?php echo $produit['id_produit']; ?>)">
                                <i class="fas fa-bell"></i> Notifier
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-products">
                <div class="no-products-icon">
                    <i class="fas fa-search fa-3x"></i>
                </div>
                <h3>Aucun produit trouvé</h3>
                <p>Désolé, aucun produit ne correspond à vos critères de recherche.</p>
                <div class="no-products-actions">
                    <a href="prod.php" class="btn-primary">
                        <i class="fas fa-store"></i> Voir tous les produits
                    </a>
                    <button class="btn-secondary" onclick="resetAllFilters()">
                        <i class="fas fa-redo"></i> Réinitialiser les filtres
                    </button>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php 
        // Construire l'URL de base
        $query_params = $_GET;
        unset($query_params['page']);
        
        if ($page > 1):
            $query_params['page'] = $page - 1;
        ?>
        <a href="?<?php echo http_build_query($query_params); ?>" class="btn-pagination">
            <i class="fas fa-chevron-left"></i> Précédent
        </a>
        <?php endif; ?>
        
        <div class="page-numbers">
            <?php
            // Afficher les numéros de page
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            
            for ($i = $start_page; $i <= $end_page; $i++):
                $query_params['page'] = $i;
                $is_active = $i == $page;
            ?>
            <a href="?<?php echo http_build_query($query_params); ?>" 
               class="page-number <?php echo $is_active ? 'active' : ''; ?>">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
            
            <?php if ($end_page < $total_pages): ?>
            <span class="page-dots">...</span>
            <a href="?<?php $query_params['page'] = $total_pages; echo http_build_query($query_params); ?>" 
               class="page-number">
                <?php echo $total_pages; ?>
            </a>
            <?php endif; ?>
        </div>
        
        <?php if ($page < $total_pages):
            $query_params['page'] = $page + 1;
        ?>
        <a href="?<?php echo http_build_query($query_params); ?>" class="btn-pagination">
            Suivant <i class="fas fa-chevron-right"></i>
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</main>

<!-- Section Contact (si boutique) -->
<?php if ($boutique): ?>
<section class="contact-section container">
    <div class="contact-grid">
        <div class="contact-info">
            <h3><i class="fas fa-info-circle"></i> Informations de contact</h3>
            <?php if (!empty($boutique['telephone_boutique'])): ?>
            <p>
                <i class="fas fa-phone"></i> 
                <strong>Téléphone:</strong> 
                <a href="tel:<?php echo htmlspecialchars($boutique['telephone_boutique']); ?>">
                    <?php echo htmlspecialchars($boutique['telephone_boutique']); ?>
                </a>
            </p>
            <?php endif; ?>
            
            <?php if (!empty($boutique['email_boutique'])): ?>
            <p>
                <i class="fas fa-envelope"></i> 
                <strong>Email:</strong> 
                <a href="mailto:<?php echo htmlspecialchars($boutique['email_boutique']); ?>">
                    <?php echo htmlspecialchars($boutique['email_boutique']); ?>
                </a>
            </p>
            <?php endif; ?>
            
            <?php if (!empty($boutique['adresse_complete'])): ?>
            <p>
                <i class="fas fa-map-marker-alt"></i> 
                <strong>Adresse:</strong> 
                <?php echo htmlspecialchars($boutique['adresse_complete']); ?>
            </p>
            <?php endif; ?>
            
            <?php if (!empty($boutique['horaires'])): ?>
            <p>
                <i class="fas fa-clock"></i> 
                <strong>Horaires:</strong> 
                <?php echo htmlspecialchars($boutique['horaires']); ?>
            </p>
            <?php endif; ?>
        </div>
        
        <div class="contact-social">
            <h3><i class="fas fa-share-alt"></i> Suivez-nous</h3>
            <div class="social-links">
                <?php if (!empty($boutique['facebook_url'])): ?>
                <a href="<?php echo htmlspecialchars($boutique['facebook_url']); ?>" 
                   target="_blank" class="social-link facebook">
                    <i class="fab fa-facebook-f"></i>
                </a>
                <?php endif; ?>
                
                <?php if (!empty($boutique['instagram_url'])): ?>
                <a href="<?php echo htmlspecialchars($boutique['instagram_url']); ?>" 
                   target="_blank" class="social-link instagram">
                    <i class="fab fa-instagram"></i>
                </a>
                <?php endif; ?>
                
                <?php if (!empty($boutique['whatsapp_numero'])): ?>
                <a href="https://wa.me/<?php echo htmlspecialchars(str_replace('+', '', $boutique['whatsapp_numero'])); ?>" 
                   target="_blank" class="social-link whatsapp">
                    <i class="fab fa-whatsapp"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Scripts -->
<script src="../js/header.js"></script>
<script>
// Variables globales
let isAddingToCart = false;

// Fonction pour afficher les notifications
function showNotification(message, type = 'info', duration = 3000) {
    const container = document.getElementById('notificationContainer');
    
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <div style="display: flex; align-items: center; justify-content: space-between;">
            <span>${message}</span>
            <button onclick="this.parentElement.parentElement.remove()" 
                    style="background: none; border: none; color: inherit; cursor: pointer; margin-left: 10px;">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    container.appendChild(notification);
    
    // Supprimer automatiquement après la durée
    setTimeout(() => {
        if (notification.parentNode) {
            notification.style.animation = 'slideOut 0.3s ease-in';
            setTimeout(() => {
                if (notification.parentNode) {
                    container.removeChild(notification);
                }
            }, 300);
        }
    }, duration);
}

// Fonction pour ajouter au panier avec AJAX
function addToCart(productId, quantity = 1) {
    if (isAddingToCart) return;
    
    // Vérifier si l'utilisateur est connecté
    <?php if (!isset($_SESSION['id_client'])): ?>
    showNotification('Veuillez vous connecter pour ajouter au panier', 'warning');
    window.location.href = 'connexion.php?redirect=' + encodeURIComponent(window.location.href);
    return;
    <?php endif; ?>
    
    isAddingToCart = true;
    const button = document.querySelector(`[data-product-id="${productId}"] .btn-add-cart`);
    const originalText = button.innerHTML;
    
    // Afficher le loader
    button.innerHTML = '<span class="loading"></span> Ajout...';
    button.disabled = true;
    
    // Envoyer la requête AJAX
    fetch('prod.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=add_to_cart&id_produit=${productId}&quantite=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Mettre à jour le compteur du panier
            document.getElementById('cartCount').textContent = data.cart_count;
            
            // Afficher la notification
            showNotification(data.message, 'success');
            
            // Ajouter une animation au bouton
            button.classList.add('success');
            setTimeout(() => {
                button.classList.remove('success');
            }, 1000);
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showNotification('Erreur lors de l\'ajout au panier', 'error');
    })
    .finally(() => {
        // Réinitialiser le bouton
        button.innerHTML = originalText;
        button.disabled = false;
        isAddingToCart = false;
    });
}

// Fonction pour réinitialiser tous les filtres
function resetAllFilters() {
    window.location.href = 'prod.php';
}

// Fonction pour gérer la recherche en temps réel (optionnel)
function setupRealTimeSearch() {
    const searchInput = document.getElementById('searchInput');
    let searchTimeout;
    
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            document.getElementById('searchForm').submit();
        }, 500);
    });
}

// Fonction pour notifier quand le produit est de retour en stock
function notifyMe(productId) {
    const email = prompt('Entrez votre email pour être notifié quand ce produit sera de nouveau disponible:');
    if (email && email.includes('@')) {
        fetch('notify_stock.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `product_id=${productId}&email=${encodeURIComponent(email)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Vous serez notifié par email quand ce produit sera disponible!', 'success');
            } else {
                showNotification(data.message || 'Erreur lors de l\'inscription', 'error');
            }
        })
        .catch(error => {
            showNotification('Erreur de connexion', 'error');
        });
    }
}

// Événements DOMContentLoaded
document.addEventListener('DOMContentLoaded', function() {
    // Configuration du menu mobile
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

    if (mobileMenuBtn && mainNav && mobileNavOverlay) {
        mobileMenuBtn.addEventListener('click', toggleMobileMenu);
        mobileNavOverlay.addEventListener('click', closeMobileMenu);

        // Fermer le menu mobile quand on clique sur un lien
        document.querySelectorAll('.main-nav a').forEach(link => {
            link.addEventListener('click', closeMobileMenu);
        });

        // Fermer avec la touche Échap
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeMobileMenu();
        });
    }

    // Configuration des filtres
    const filterBoutique = document.getElementById('filterBoutique');
    const filterCategorie = document.getElementById('filterCategorie');
    const filterTri = document.getElementById('filterTri');
    const btnResetFilters = document.getElementById('btnResetFilters');
    const btnResetSearch = document.getElementById('btnResetSearch');
    
    if (filterBoutique) {
        filterBoutique.addEventListener('change', function() {
            document.getElementById('filterForm').submit();
        });
    }
    
    if (filterCategorie) {
        filterCategorie.addEventListener('change', function() {
            document.getElementById('filterForm').submit();
        });
    }
    
    if (filterTri) {
        filterTri.addEventListener('change', function() {
            document.getElementById('filterForm').submit();
        });
    }
    
    if (btnResetFilters) {
        btnResetFilters.addEventListener('click', resetAllFilters);
    }
    
    if (btnResetSearch) {
        btnResetSearch.addEventListener('click', function() {
            document.getElementById('searchInput').value = '';
            document.getElementById('searchForm').submit();
        });
    }

    // Recherche en temps réel (optionnel)
    // setupRealTimeSearch();

    // Affichage des images produits au survol
    const productCards = document.querySelectorAll('.product-card');
    productCards.forEach(card => {
        const mainImage = card.querySelector('.product-main-image');
        const otherImages = card.querySelectorAll('.product-thumb');
        
        if (otherImages.length > 0) {
            otherImages.forEach(thumb => {
                thumb.addEventListener('mouseenter', function() {
                    mainImage.src = this.src;
                });
            });
        }
    });

    // Animation d'ajout au panier
    document.querySelectorAll('.btn-add-cart').forEach(button => {
        button.addEventListener('click', function(e) {
            const card = this.closest('.product-card');
            if (card) {
                card.classList.add('added-to-cart');
                setTimeout(() => {
                    card.classList.remove('added-to-cart');
                }, 1000);
            }
        });
    });

    // Afficher une notification si des paramètres sont présents
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('search') && urlParams.get('search')) {
        showNotification('Résultats de recherche pour: ' + urlParams.get('search'), 'info', 5000);
    }
});

// Gestionnaire d'erreurs global
window.addEventListener('error', function(e) {
    console.error('Erreur globale:', e.error);
    showNotification('Une erreur est survenue. Veuillez réessayer.', 'error');
});

// Détection de la connexion internet
window.addEventListener('online', function() {
    showNotification('Connexion internet rétablie', 'success', 2000);
});

window.addEventListener('offline', function() {
    showNotification('Connexion internet perdue', 'warning', 0); // Ne disparaît pas
});
</script>

</body>
</html>