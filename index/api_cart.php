<?php
/**
 * API pour le panier
 */

session_start();
require_once '../index/db_config.php';

header('Content-Type: application/json');

try {
    $PDO = getDatabaseConnection();
    
    // Vérifier si l'utilisateur est connecté
    if (!isset($_SESSION['id_client'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Veuillez vous connecter',
            'redirect' => 'connexion.php'
        ]);
        exit;
    }
    
    $client_id = $_SESSION['id_client'];
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Si action = count
    if (isset($_GET['action']) && $_GET['action'] === 'count') {
        $stmt = $db->prepare("SELECT SUM(quantite) as total FROM panier WHERE id_client = ?");
        $stmt->execute([$client_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'count' => intval($result['total'] ?? 0)
        ]);
        exit;
    }
    
    // Sinon, gérer les actions POST
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $input) {
        $action = $input['action'] ?? '';
        $product_id = intval($input['product_id'] ?? 0);
        $quantity = intval($input['quantity'] ?? 1);
        
        switch ($action) {
            case 'add':
                // Vérifier le produit
                $stmt = $db->prepare("SELECT quantite_stock FROM produits 
                                     WHERE id_produit = ? AND statut = 'disponible'");
                $stmt->execute([$product_id]);
                $product = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$product) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Produit non disponible'
                    ]);
                    exit;
                }
                
                // Vérifier si déjà dans le panier
                $stmt = $db->prepare("SELECT * FROM panier WHERE id_client = ? AND id_produit = ?");
                $stmt->execute([$client_id, $product_id]);
                $existing = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existing) {
                    $new_qty = $existing['quantite'] + $quantity;
                    if ($new_qty <= $product['quantite_stock']) {
                        $stmt = $db->prepare("UPDATE panier SET quantite = ? WHERE id_panier = ?");
                        $stmt->execute([$new_qty, $existing['id_panier']]);
                    }
                } else {
                    $stmt = $db->prepare("INSERT INTO panier (id_client, id_produit, quantite) VALUES (?, ?, ?)");
                    $stmt->execute([$client_id, $product_id, $quantity]);
                }
                
                // Récupérer le nouveau compte
                $stmt = $db->prepare("SELECT SUM(quantite) as total FROM panier WHERE id_client = ?");
                $stmt->execute([$client_id]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Produit ajouté au panier',
                    'cart_count' => intval($result['total'] ?? 0)
                ]);
                break;
                
            default:
                echo json_encode([
                    'success' => false,
                    'message' => 'Action non valide'
                ]);
        }
    }
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données'
    ]);
}