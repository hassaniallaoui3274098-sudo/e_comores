<?php
// ajax/panier_ajax.php
session_start();
require_once __DIR__ . '/../db_config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET');
header('Access-Control-Allow-Headers: Content-Type');

$response = [
    'success' => false,
    'message' => '',
    'cart_items' => [],
    'cart_count' => 0,
    'sous_total' => 0,
    'remise' => 0,
    'order_id' => null
];

try {
    // Vérifier la connexion PDO
    if (!isset($pdo)) {
        throw new Exception('Erreur de connexion à la base de données');
    }

    // Déterminer l'action
    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    switch ($action) {
        case 'get_cart':
            $response = getCartData($pdo);
            break;
            
        case 'add_item':
            $response = addToCart($pdo);
            break;
            
        case 'update_quantity':
            $response = updateQuantity($pdo);
            break;
            
        case 'remove_item':
            $response = removeFromCart($pdo);
            break;
            
        case 'clear_cart':
            $response = clearCart($pdo);
            break;
            
        case 'apply_promo':
            $response = applyPromoCode($pdo);
            break;
            
        case 'get_suggestions':
            $response = getSuggestions($pdo);
            break;
            
        case 'prepare_order':
            $response = prepareOrder($pdo);
            break;
            
        default:
            $response['message'] = 'Action non reconnue';
    }

} catch (Exception $e) {
    $response['message'] = 'Erreur: ' . $e->getMessage();
    error_log("Erreur panier_ajax: " . $e->getMessage());
}

echo json_encode($response);

// Fonctions pour gérer le panier

function getCartData($pdo) {
    $data = [
        'success' => false,
        'cart_items' => [],
        'cart_count' => 0,
        'sous_total' => 0,
        'remise' => 0
    ];

    $sousTotal = 0;
    $cartCount = 0;
    
    if (isset($_SESSION['id_client'])) {
        // Utilisateur connecté - panier en base de données
        $id_client = $_SESSION['id_client'];
        
        $sql = "SELECT p.*, pan.quantite, pan.id_panier, b.nom_boutique
                FROM panier pan
                JOIN produits p ON pan.id_produit = p.id_produit
                JOIN boutiques b ON p.id_boutique = b.id_boutique
                WHERE pan.id_client = :id_client AND p.statut = 'disponible'";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id_client' => $id_client]);
        $items = $stmt->fetchAll();
        
        foreach ($items as $item) {
            $prixActuel = $item['en_solde'] && $item['prix_solde'] ? $item['prix_solde'] : $item['prix'];
            $sousTotalItem = $prixActuel * $item['quantite'];
            $sousTotal += $sousTotalItem;
            $cartCount += $item['quantite'];
            
            $data['cart_items'][] = $item;
        }
    } elseif (isset($_SESSION['panier']) && !empty($_SESSION['panier'])) {
        // Utilisateur non connecté - panier en session
        foreach ($_SESSION['panier'] as $id_produit => $itemData) {
            $sql = "SELECT p.*, b.nom_boutique FROM produits p 
                    JOIN boutiques b ON p.id_boutique = b.id_boutique
                    WHERE p.id_produit = :id_produit AND p.statut = 'disponible'";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id_produit' => $id_produit]);
            $item = $stmt->fetch();
            
            if ($item) {
                $prixActuel = $item['en_solde'] && $item['prix_solde'] ? $item['prix_solde'] : $item['prix'];
                $sousTotalItem = $prixActuel * $itemData['quantite'];
                $sousTotal += $sousTotalItem;
                $cartCount += $itemData['quantite'];
                
                $item['quantite'] = $itemData['quantite'];
                $item['id_panier'] = null; // Pas d'ID panier pour les sessions
                $data['cart_items'][] = $item;
            }
        }
    }
    
    $data['success'] = true;
    $data['cart_count'] = $cartCount;
    $data['sous_total'] = $sousTotal;
    
    // Récupérer la remise en session si elle existe
    if (isset($_SESSION['remise'])) {
        $data['remise'] = $_SESSION['remise'];
    }
    
    return $data;
}

function addToCart($pdo) {
    $id_produit = intval($_POST['id_produit']);
    $quantite = intval($_POST['quantite'] ?? 1);
    
    if ($id_produit <= 0 || $quantite <= 0) {
        return ['success' => false, 'message' => 'Paramètres invalides'];
    }
    
    // Vérifier si le produit existe et est disponible
    $sql = "SELECT * FROM produits WHERE id_produit = :id_produit AND statut = 'disponible'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id_produit' => $id_produit]);
    $produit = $stmt->fetch();
    
    if (!$produit) {
        return ['success' => false, 'message' => 'Produit non disponible'];
    }
    
    if ($produit['quantite_stock'] < $quantite) {
        return ['success' => false, 'message' => 'Stock insuffisant'];
    }
    
    if (isset($_SESSION['id_client'])) {
        // Utilisateur connecté - ajouter à la base de données
        $id_client = $_SESSION['id_client'];
        
        // Vérifier si le produit est déjà dans le panier
        $sql = "SELECT * FROM panier WHERE id_client = :id_client AND id_produit = :id_produit";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id_client' => $id_client, ':id_produit' => $id_produit]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            // Mettre à jour la quantité
            $newQuantity = $existing['quantite'] + $quantite;
            
            // Vérifier le stock
            if ($produit['quantite_stock'] < $newQuantity) {
                return ['success' => false, 'message' => 'Stock insuffisant pour la quantité demandée'];
            }
            
            $sql = "UPDATE panier SET quantite = :quantite WHERE id_panier = :id_panier";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':quantite' => $newQuantity, ':id_panier' => $existing['id_panier']]);
        } else {
            // Ajouter un nouvel élément
            $sql = "INSERT INTO panier (id_client, id_produit, quantite) VALUES (:id_client, :id_produit, :quantite)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id_client' => $id_client, ':id_produit' => $id_produit, ':quantite' => $quantite]);
        }
    } else {
        // Utilisateur non connecté - utiliser la session
        if (!isset($_SESSION['panier'])) {
            $_SESSION['panier'] = [];
        }
        
        if (isset($_SESSION['panier'][$id_produit])) {
            $newQuantity = $_SESSION['panier'][$id_produit]['quantite'] + $quantite;
            
            // Vérifier le stock
            if ($produit['quantite_stock'] < $newQuantity) {
                return ['success' => false, 'message' => 'Stock insuffisant pour la quantité demandée'];
            }
            
            $_SESSION['panier'][$id_produit]['quantite'] = $newQuantity;
        } else {
            $_SESSION['panier'][$id_produit] = [
                'quantite' => $quantite,
                'date_ajout' => date('Y-m-d H:i:s')
            ];
        }
    }
    
    // Récupérer les données mises à jour du panier
    return getCartData($pdo);
}

function updateQuantity($pdo) {
    $id_produit = intval($_POST['id_produit']);
    $change = intval($_POST['change']);
    
    if ($id_produit <= 0) {
        return ['success' => false, 'message' => 'Produit invalide'];
    }
    
    // Vérifier si le produit existe et est disponible
    $sql = "SELECT * FROM produits WHERE id_produit = :id_produit AND statut = 'disponible'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id_produit' => $id_produit]);
    $produit = $stmt->fetch();
    
    if (!$produit) {
        return ['success' => false, 'message' => 'Produit non disponible'];
    }
    
    if (isset($_SESSION['id_client'])) {
        // Utilisateur connecté
        $id_client = $_SESSION['id_client'];
        
        // Récupérer la quantité actuelle
        $sql = "SELECT * FROM panier WHERE id_client = :id_client AND id_produit = :id_produit";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id_client' => $id_client, ':id_produit' => $id_produit]);
        $item = $stmt->fetch();
        
        if (!$item) {
            return ['success' => false, 'message' => 'Produit non trouvé dans le panier'];
        }
        
        $newQuantity = $item['quantite'] + $change;
        
        if ($newQuantity <= 0) {
            // Supprimer l'élément
            $sql = "DELETE FROM panier WHERE id_panier = :id_panier";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id_panier' => $item['id_panier']]);
        } else {
            // Vérifier le stock
            if ($produit['quantite_stock'] < $newQuantity) {
                return ['success' => false, 'message' => 'Stock insuffisant'];
            }
            
            // Mettre à jour la quantité
            $sql = "UPDATE panier SET quantite = :quantite WHERE id_panier = :id_panier";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':quantite' => $newQuantity, ':id_panier' => $item['id_panier']]);
        }
    } else {
        // Utilisateur non connecté
        if (!isset($_SESSION['panier'][$id_produit])) {
            return ['success' => false, 'message' => 'Produit non trouvé dans le panier'];
        }
        
        $newQuantity = $_SESSION['panier'][$id_produit]['quantite'] + $change;
        
        if ($newQuantity <= 0) {
            unset($_SESSION['panier'][$id_produit]);
        } else {
            // Vérifier le stock
            if ($produit['quantite_stock'] < $newQuantity) {
                return ['success' => false, 'message' => 'Stock insuffisant'];
            }
            
            $_SESSION['panier'][$id_produit]['quantite'] = $newQuantity;
        }
    }
    
    // Récupérer les données mises à jour du panier
    return getCartData($pdo);
}

function removeFromCart($pdo) {
    $id_produit = intval($_POST['id_produit']);
    
    if ($id_produit <= 0) {
        return ['success' => false, 'message' => 'Produit invalide'];
    }
    
    if (isset($_SESSION['id_client'])) {
        // Utilisateur connecté
        $id_client = $_SESSION['id_client'];
        
        $sql = "DELETE FROM panier WHERE id_client = :id_client AND id_produit = :id_produit";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id_client' => $id_client, ':id_produit' => $id_produit]);
    } else {
        // Utilisateur non connecté
        if (isset($_SESSION['panier'][$id_produit])) {
            unset($_SESSION['panier'][$id_produit]);
        }
    }
    
    // Récupérer les données mises à jour du panier
    return getCartData($pdo);
}

function clearCart($pdo) {
    if (isset($_SESSION['id_client'])) {
        // Utilisateur connecté
        $id_client = $_SESSION['id_client'];
        
        $sql = "DELETE FROM panier WHERE id_client = :id_client";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id_client' => $id_client]);
    } else {
        // Utilisateur non connecté
        $_SESSION['panier'] = [];
    }
    
    // Supprimer la remise en session
    if (isset($_SESSION['remise'])) {
        unset($_SESSION['remise']);
    }
    
    // Récupérer les données mises à jour du panier
    return getCartData($pdo);
}

function applyPromoCode($pdo) {
    $code = trim($_POST['code'] ?? '');
    $montant = floatval($_POST['montant'] ?? 0);
    
    if (empty($code)) {
        return ['success' => false, 'message' => 'Veuillez entrer un code promo'];
    }
    
    if ($montant <= 0) {
        return ['success' => false, 'message' => 'Montant invalide'];
    }
    
    // Vérifier le code promo
    $sql = "SELECT * FROM codes_promo 
            WHERE code = :code 
            AND statut = 'actif'
            AND date_debut <= NOW()
            AND date_fin >= NOW()
            AND (id_boutique IS NULL OR id_boutique IN (
                SELECT id_boutique FROM produits WHERE id_produit IN (
                    SELECT id_produit FROM panier WHERE id_client = :id_client
                )
            ))";
    
    $params = [':code' => $code];
    if (isset($_SESSION['id_client'])) {
        $params[':id_client'] = $_SESSION['id_client'];
    } else {
        // Pour les utilisateurs non connectés, on vérifie sans restriction de boutique
        $sql = "SELECT * FROM codes_promo 
                WHERE code = :code 
                AND statut = 'actif'
                AND date_debut <= NOW()
                AND date_fin >= NOW()";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $promo = $stmt->fetch();
    
    if (!$promo) {
        return ['success' => false, 'message' => 'Code promo invalide ou expiré'];
    }
    
    // Vérifier le montant minimum
    if ($montant < $promo['montant_minimum']) {
        return ['success' => false, 'message' => 'Montant minimum non atteint'];
    }
    
    // Vérifier les utilisations restantes
    if ($promo['utilisations_count'] >= $promo['utilisations_max']) {
        return ['success' => false, 'message' => 'Code promo épuisé'];
    }
    
    // Calculer la remise
    $remise = 0;
    if ($promo['type_remise'] == 'pourcentage') {
        $remise = ($montant * $promo['valeur']) / 100;
    } else {
        $remise = $promo['valeur'];
    }
    
    // Limiter la remise au montant total
    if ($remise > $montant) {
        $remise = $montant;
    }
    
    // Enregistrer la remise en session
    $_SESSION['remise'] = $remise;
    $_SESSION['code_promo'] = $code;
    $_SESSION['code_promo_id'] = $promo['id_code'];
    
    // Incrémenter le compteur d'utilisations
    $sql = "UPDATE codes_promo SET utilisations_count = utilisations_count + 1 WHERE id_code = :id_code";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id_code' => $promo['id_code']]);
    
    return [
        'success' => true,
        'message' => 'Code promo appliqué',
        'remise' => $remise,
        'code_id' => $promo['id_code']
    ];
}

function getSuggestions($pdo) {
    $suggestions = [];
    
    // Récupérer 4 produits populaires
    $sql = "SELECT p.*, b.nom_boutique, b.logo_url 
            FROM produits p 
            JOIN boutiques b ON p.id_boutique = b.id_boutique
            WHERE p.statut = 'disponible' AND p.quantite_stock > 0
            ORDER BY p.ventes_count DESC, p.date_publication DESC 
            LIMIT 4";
    
    $stmt = $pdo->query($sql);
    $suggestions = $stmt->fetchAll();
    
    return [
        'success' => true,
        'suggestions' => $suggestions
    ];
}

function prepareOrder($pdo) {
    // Cette fonction prépare la commande et retourne un ID de commande
    // Pour l'instant, retournons un ID fictif
    $order_id = 'CMD-' . date('Ymd') . '-' . str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
    
    return [
        'success' => true,
        'order_id' => $order_id,
        'message' => 'Commande préparée avec succès'
    ];
}
?>