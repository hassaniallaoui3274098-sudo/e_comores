<?php
/**
 * API pour les produits
 */

session_start();
require_once '../index/db_config.php';

header('Content-Type: application/json');

try {
    $PDO = getDatabaseConnection();
    
    // Récupérer les paramètres
    $product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $categorie = isset($_GET['categorie']) ? intval($_GET['categorie']) : 0;
    $id_boutique = isset($_GET['id_boutique']) ? intval($_GET['id_boutique']) : 0;
    $tri = isset($_GET['tri']) ? $_GET['tri'] : 'nouveaute';
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 12;
    $offset = ($page - 1) * $limit;
    
    // Si ID produit spécifié, retourner ce produit
    if ($product_id > 0) {
        $sql = "SELECT p.*, 
                       b.nom_boutique, 
                       b.logo_url, 
                       c.nom_categorie,
                       c.icone
                FROM produits p
                LEFT JOIN boutiques b ON p.id_boutique = b.id_boutique
                LEFT JOIN categories_produits c ON p.id_categorie = c.id_categorie
                WHERE p.id_produit = ? AND p.statut = 'disponible'";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($product) {
            echo json_encode([
                'success' => true,
                'product' => $product
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Produit non trouvé'
            ]);
        }
        exit;
    }
    
    // Sinon, retourner la liste des produits
    $where_conditions = ["p.statut = 'disponible'", "p.quantite_stock > 0"];
    $params = [];
    
    if ($id_boutique > 0) {
        $where_conditions[] = "p.id_boutique = ?";
        $params[] = $id_boutique;
    }
    
    if ($categorie > 0) {
        $where_conditions[] = "p.id_categorie = ?";
        $params[] = $categorie;
    }
    
    if (!empty($search)) {
        $where_conditions[] = "(p.nom_produit LIKE ? OR p.description LIKE ? OR p.marque LIKE ?)";
        $search_like = "%$search%";
        $params[] = $search_like;
        $params[] = $search_like;
        $params[] = $search_like;
    }
    
    // Compter le total
    $count_sql = "SELECT COUNT(*) as total FROM produits p WHERE " . implode(" AND ", $where_conditions);
    $stmt = $db->prepare($count_sql);
    $stmt->execute($params);
    $count_result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_products = $count_result['total'];
    
    // Définir l'ordre
    $order_by = "p.date_publication DESC";
    switch ($tri) {
        case 'prix-croissant': $order_by = "p.prix ASC"; break;
        case 'prix-decroissant': $order_by = "p.prix DESC"; break;
        case 'nom': $order_by = "p.nom_produit ASC"; break;
        case 'populaire': $order_by = "p.ventes_count DESC"; break;
        case 'note': $order_by = "p.note_moyenne DESC"; break;
    }
    
    // Récupérer les produits
    $sql = "SELECT p.*, 
                   b.nom_boutique, 
                   b.logo_url, 
                   c.nom_categorie,
                   c.icone,
                   AVG(av.note) as note_moyenne_calcul,
                   COUNT(av.id_avis) as nombre_avis_total
            FROM produits p
            LEFT JOIN boutiques b ON p.id_boutique = b.id_boutique
            LEFT JOIN categories_produits c ON p.id_categorie = c.id_categorie
            LEFT JOIN avis_produits av ON p.id_produit = av.id_produit AND av.statut = 'approuve'
            WHERE " . implode(" AND ", $where_conditions) . "
            GROUP BY p.id_produit
            ORDER BY $order_by
            LIMIT ? OFFSET ?";
    
    $params[] = $limit;
    $params[] = $offset;
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques
    $stats = [
        'total_products' => $total_products
    ];
    
    if ($id_boutique > 0) {
        $stmt = $db->prepare("SELECT ventes_totales, note_moyenne FROM boutiques WHERE id_boutique = ?");
        $stmt->execute([$id_boutique]);
        $boutique_stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($boutique_stats) {
            $stats['total_sales'] = $boutique_stats['ventes_totales'];
            $stats['average_rating'] = $boutique_stats['note_moyenne'];
        }
    }
    
    echo json_encode([
        'success' => true,
        'products' => $products,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => ceil($total_products / $limit),
            'total_products' => $total_products,
            'limit' => $limit
        ],
        'stats' => $stats
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données'
    ]);
}