<?php
/**
 * Fichier unique de traitement pour le paiement Ecomores
 * 
 * @package Ecomores
 * @version 1.0.0
 */

session_start();
require_once 'db_config.php';

header('Content-Type: application/json');

// Constantes pour les actions
define('ACTION_UPDATE_CART', 'update_cart');
define('ACTION_REMOVE_CART', 'remove_cart');
define('ACTION_CREATE_ORDER', 'create_order');
define('ACTION_PROCESS_PAYMENT', 'process_payment');

// Vérifier que l'utilisateur est connecté (sauf pour certaines actions)
function checkAuth() {
    if (!isset($_SESSION['id_client'])) {
        return ['success' => false, 'message' => 'Non authentifié. Veuillez vous connecter.'];
    }
    return ['success' => true];
}

// Fonction principale de routage
function routeRequest() {
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    
    switch ($action) {
        case ACTION_UPDATE_CART:
            return handleUpdateCart();
        case ACTION_REMOVE_CART:
            return handleRemoveCart();
        case ACTION_CREATE_ORDER:
            return handleCreateOrder();
        case ACTION_PROCESS_PAYMENT:
            return handleProcessPayment();
        case 'get_cart':
            return handleGetCart();
        case 'check_stock':
            return handleCheckStock();
        case 'get_order_details':
            return handleGetOrderDetails();
        case 'get_payment_methods':
            return handleGetPaymentMethods();
        case 'get_delivery_fees':
            return handleGetDeliveryFees();
        default:
            return ['success' => false, 'message' => 'Action non reconnue'];
    }
}

// 1. Gestion du panier : Mise à jour de la quantité
function handleUpdateCart() {
    $auth = checkAuth();
    if (!$auth['success']) return $auth;
    
    $id_client = $_SESSION['id_client'];
    $id_produit = intval($_POST['id_produit'] ?? 0);
    $quantite = intval($_POST['quantite'] ?? 1);
    
    if ($id_produit <= 0 || $quantite <= 0) {
        return ['success' => false, 'message' => 'Paramètres invalides'];
    }
    
    global $db;
    
    try {
        // Vérifier le stock disponible
        $stock_query = "SELECT quantite_stock, prix, en_solde, prix_solde 
                       FROM produits 
                       WHERE id_produit = :id_produit 
                       AND statut = 'disponible'";
        $stock_stmt = $db->prepare($stock_query);
        $stock_stmt->execute(['id_produit' => $id_produit]);
        $produit = $stock_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$produit) {
            return ['success' => false, 'message' => 'Produit non disponible'];
        }
        
        if ($quantite > $produit['quantite_stock']) {
            return [
                'success' => false, 
                'message' => "Stock insuffisant. Disponible: {$produit['quantite_stock']}",
                'max_stock' => $produit['quantite_stock']
            ];
        }
        
        // Calculer le prix final
        $prix_final = $produit['en_solde'] && $produit['prix_solde'] 
            ? $produit['prix_solde'] 
            : $produit['prix'];
        
        // Vérifier si le produit est déjà dans le panier
        $check_query = "SELECT COUNT(*) as count FROM panier 
                       WHERE id_client = :id_client 
                       AND id_produit = :id_produit";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([
            'id_client' => $id_client,
            'id_produit' => $id_produit
        ]);
        $exists = $check_stmt->fetch(PDO::FETCH_ASSOC)['count'] > 0;
        
        if ($exists) {
            // Mettre à jour la quantité
            $update_query = "UPDATE panier SET quantite = :quantite 
                            WHERE id_client = :id_client 
                            AND id_produit = :id_produit";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->execute([
                'quantite' => $quantite,
                'id_client' => $id_client,
                'id_produit' => $id_produit
            ]);
        } else {
            // Ajouter au panier
            $insert_query = "INSERT INTO panier (id_client, id_produit, quantite) 
                            VALUES (:id_client, :id_produit, :quantite)";
            $insert_stmt = $db->prepare($insert_query);
            $insert_stmt->execute([
                'id_client' => $id_client,
                'id_produit' => $id_produit,
                'quantite' => $quantite
            ]);
        }
        
        // Calculer le sous-total
        $sous_total = $prix_final * $quantite;
        
        // Récupérer le nouveau total du panier
        $total_query = "SELECT SUM(
                        CASE WHEN p.en_solde = 1 THEN p.prix_solde ELSE p.prix END * pan.quantite
                       ) as total
                       FROM panier pan
                       JOIN produits p ON pan.id_produit = p.id_produit
                       WHERE pan.id_client = :id_client";
        $total_stmt = $db->prepare($total_query);
        $total_stmt->execute(['id_client' => $id_client]);
        $total = $total_stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        return [
            'success' => true,
            'message' => 'Quantité mise à jour',
            'sous_total' => $sous_total,
            'total_panier' => $total,
            'prix_unitaire' => $prix_final
        ];
        
    } catch (PDOException $e) {
        error_log("Erreur update panier: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur serveur'];
    }
}

// 2. Gestion du panier : Suppression d'un produit
function handleRemoveCart() {
    $auth = checkAuth();
    if (!$auth['success']) return $auth;
    
    $id_client = $_SESSION['id_client'];
    $id_produit = intval($_POST['id_produit'] ?? 0);
    
    if ($id_produit <= 0) {
        return ['success' => false, 'message' => 'Produit invalide'];
    }
    
    global $db;
    
    try {
        // Récupérer les infos du produit avant suppression
        $info_query = "SELECT p.prix, p.en_solde, p.prix_solde, pan.quantite 
                      FROM panier pan
                      JOIN produits p ON pan.id_produit = p.id_produit
                      WHERE pan.id_client = :id_client 
                      AND pan.id_produit = :id_produit";
        $info_stmt = $db->prepare($info_query);
        $info_stmt->execute([
            'id_client' => $id_client,
            'id_produit' => $id_produit
        ]);
        $produit = $info_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$produit) {
            return ['success' => false, 'message' => 'Produit non trouvé dans le panier'];
        }
        
        // Supprimer le produit
        $delete_query = "DELETE FROM panier 
                        WHERE id_client = :id_client 
                        AND id_produit = :id_produit";
        $delete_stmt = $db->prepare($delete_query);
        $delete_stmt->execute([
            'id_client' => $id_client,
            'id_produit' => $id_produit
        ]);
        
        // Calculer le montant supprimé
        $prix_final = $produit['en_solde'] && $produit['prix_solde'] 
            ? $produit['prix_solde'] 
            : $produit['prix'];
        $montant_supprime = $prix_final * $produit['quantite'];
        
        // Récupérer le nouveau total
        $total_query = "SELECT SUM(
                        CASE WHEN p.en_solde = 1 THEN p.prix_solde ELSE p.prix END * pan.quantite
                       ) as total
                       FROM panier pan
                       JOIN produits p ON pan.id_produit = p.id_produit
                       WHERE pan.id_client = :id_client";
        $total_stmt = $db->prepare($total_query);
        $total_stmt->execute(['id_client' => $id_client]);
        $total = $total_stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        // Compter les produits restants
        $count_query = "SELECT COUNT(*) as count FROM panier WHERE id_client = :id_client";
        $count_stmt = $db->prepare($count_query);
        $count_stmt->execute(['id_client' => $id_client]);
        $count = $count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        return [
            'success' => true,
            'message' => 'Produit supprimé du panier',
            'montant_supprime' => $montant_supprime,
            'total_panier' => $total,
            'items_restants' => $count,
            'panier_vide' => $count == 0
        ];
        
    } catch (PDOException $e) {
        error_log("Erreur suppression panier: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur serveur'];
    }
}

// 3. Création d'une commande
function handleCreateOrder() {
    $auth = checkAuth();
    if (!$auth['success']) return $auth;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Validation des données requises
    $required = ['nom_livraison', 'telephone_livraison', 'adresse_livraison', 'methode_livraison'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            return ['success' => false, 'message' => "Champ '$field' manquant"];
        }
    }
    
    $id_client = $_SESSION['id_client'];
    global $db;
    
    try {
        // Commencer une transaction
        $db->beginTransaction();
        
        // 1. Vérifier que le panier n'est pas vide
        $panier_query = "SELECT COUNT(*) as count FROM panier WHERE id_client = :id_client";
        $panier_stmt = $db->prepare($panier_query);
        $panier_stmt->execute(['id_client' => $id_client]);
        $panier_count = $panier_stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        if ($panier_count == 0) {
            throw new Exception('Votre panier est vide');
        }
        
        // 2. Récupérer les produits du panier avec vérification de stock
        $produits_query = "SELECT pan.id_produit, pan.quantite, p.prix, p.en_solde, p.prix_solde,
                          p.quantite_stock, p.id_boutique, p.nom_produit,
                          CASE WHEN p.en_solde = 1 THEN p.prix_solde ELSE p.prix END as prix_final
                          FROM panier pan
                          JOIN produits p ON pan.id_produit = p.id_produit
                          WHERE pan.id_client = :id_client
                          AND p.statut = 'disponible'";
        $produits_stmt = $db->prepare($produits_query);
        $produits_stmt->execute(['id_client' => $id_client]);
        $produits = $produits_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($produits)) {
            throw new Exception('Aucun produit disponible dans votre panier');
        }
        
        // 3. Vérifier les stocks
        foreach ($produits as $produit) {
            if ($produit['quantite'] > $produit['quantite_stock']) {
                throw new Exception("Stock insuffisant pour: {$produit['nom_produit']}. Disponible: {$produit['quantite_stock']}");
            }
        }
        
        // 4. Déterminer la boutique (prendre la première)
        $id_boutique = $produits[0]['id_boutique'];
        
        // 5. Calculer les totaux
        $montant_total = 0;
        foreach ($produits as $produit) {
            $montant_total += $produit['prix_final'] * $produit['quantite'];
        }
        
        // 6. Calculer les frais de livraison
        $frais_livraison = calculateDeliveryFee($data['methode_livraison']);
        $montant_final = $montant_total + $frais_livraison;
        
        // 7. Générer un numéro de commande unique
        $numero_commande = generateOrderNumber();
        
        // 8. Créer la commande
        $commande_query = "INSERT INTO commandes (
            numero_commande, id_client, id_boutique, montant_total, frais_livraison,
            montant_final, nom_livraison, telephone_livraison, adresse_livraison,
            notes_livraison, methode_livraison
        ) VALUES (
            :numero_commande, :id_client, :id_boutique, :montant_total, :frais_livraison,
            :montant_final, :nom_livraison, :telephone_livraison, :adresse_livraison,
            :notes_livraison, :methode_livraison
        )";
        
        $commande_stmt = $db->prepare($commande_query);
        $commande_stmt->execute([
            'numero_commande' => $numero_commande,
            'id_client' => $id_client,
            'id_boutique' => $id_boutique,
            'montant_total' => $montant_total,
            'frais_livraison' => $frais_livraison,
            'montant_final' => $montant_final,
            'nom_livraison' => $data['nom_livraison'],
            'telephone_livraison' => $data['telephone_livraison'],
            'adresse_livraison' => $data['adresse_livraison'],
            'notes_livraison' => $data['notes_livraison'] ?? null,
            'methode_livraison' => $data['methode_livraison']
        ]);
        
        $id_commande = $db->lastInsertId();
        
        // 9. Ajouter les détails de la commande
        foreach ($produits as $produit) {
            $sous_total = $produit['prix_final'] * $produit['quantite'];
            
            $details_query = "INSERT INTO details_commande (
                id_commande, id_produit, quantite, prix_unitaire, sous_total
            ) VALUES (
                :id_commande, :id_produit, :quantite, :prix_unitaire, :sous_total
            )";
            
            $details_stmt = $db->prepare($details_query);
            $details_stmt->execute([
                'id_commande' => $id_commande,
                'id_produit' => $produit['id_produit'],
                'quantite' => $produit['quantite'],
                'prix_unitaire' => $produit['prix_final'],
                'sous_total' => $sous_total
            ]);
        }
        
        // 10. Vider le panier
        $vider_query = "DELETE FROM panier WHERE id_client = :id_client";
        $vider_stmt = $db->prepare($vider_query);
        $vider_stmt->execute(['id_client' => $id_client]);
        
        // 11. Valider la transaction
        $db->commit();
        
        // 12. Récupérer les détails de la commande créée
        $details_query = "SELECT c.*, b.nom_boutique, b.telephone_boutique, 
                         (SELECT COUNT(*) FROM details_commande WHERE id_commande = c.id_commande) as nb_produits
                         FROM commandes c
                         JOIN boutiques b ON c.id_boutique = b.id_boutique
                         WHERE c.id_commande = :id_commande";
        $details_stmt = $db->prepare($details_query);
        $details_stmt->execute(['id_commande' => $id_commande]);
        $commande_details = $details_stmt->fetch(PDO::FETCH_ASSOC);
        
        return [
            'success' => true,
            'message' => 'Commande créée avec succès',
            'order_id' => $id_commande,
            'order_number' => $numero_commande,
            'order_details' => $commande_details
        ];
        
    } catch (Exception $e) {
        $db->rollBack();
        error_log("Erreur création commande: " . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// 4. Traitement du paiement
function handleProcessPayment() {
    $auth = checkAuth();
    if (!$auth['success']) return $auth;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Validation
    if (empty($data['order_id']) || empty($data['payment_method'])) {
        return ['success' => false, 'message' => 'Données de paiement incomplètes'];
    }
    
    $id_client = $_SESSION['id_client'];
    global $db;
    
    try {
        // Commencer une transaction
        $db->beginTransaction();
        
        // 1. Récupérer la commande
        $commande_query = "SELECT c.*, b.nom_boutique 
                          FROM commandes c
                          JOIN boutiques b ON c.id_boutique = b.id_boutique
                          WHERE c.id_commande = :id_commande 
                          AND c.id_client = :id_client";
        $commande_stmt = $db->prepare($commande_query);
        $commande_stmt->execute([
            'id_commande' => $data['order_id'],
            'id_client' => $id_client
        ]);
        $commande = $commande_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$commande) {
            throw new Exception('Commande non trouvée');
        }
        
        // 2. Vérifier que la commande n'est pas déjà payée
        if ($commande['statut_paiement'] == 'paye') {
            throw new Exception('Cette commande est déjà payée');
        }
        
        // 3. Valider la méthode de paiement
        $method = validatePaymentMethod($data['payment_method']);
        if (!$method['valid']) {
            throw new Exception($method['message']);
        }
        
        // 4. Valider les données spécifiques selon la méthode
        $validation = validatePaymentData($data);
        if (!$validation['success']) {
            throw new Exception($validation['message']);
        }
        
        // 5. Générer un ID de transaction
        $transaction_id = generateTransactionId($data['payment_method']);
        
        // 6. Mettre à jour la commande
        $update_query = "UPDATE commandes SET 
            methode_paiement = :methode_paiement,
            statut_paiement = 'paye',
            date_paiement = NOW(),
            heure_livraison_preferee = :heure_livraison,
            transaction_id = :transaction_id,
            details_paiement = :details_paiement
            WHERE id_commande = :id_commande";
        
        $details_paiement = [
            'payer_name' => $data['payer_name'] ?? null,
            'phone_number' => $data['phone_number'] ?? null,
            'transaction_code' => $data['transaction_code'] ?? null,
            'payment_time' => date('Y-m-d H:i:s')
        ];
        
        $update_stmt = $db->prepare($update_query);
        $update_stmt->execute([
            'methode_paiement' => $data['payment_method'],
            'heure_livraison' => $data['preferred_time'] ?? null,
            'transaction_id' => $transaction_id,
            'details_paiement' => json_encode($details_paiement),
            'id_commande' => $data['order_id']
        ]);
        
        // 7. Créer une entrée dans la table transactions
        $transaction_query = "INSERT INTO transactions (
            id_boutique, type_transaction, id_commande, description, montant, details
        ) VALUES (
            :id_boutique, 'vente', :id_commande, :description, :montant, :details
        )";
        
        $transaction_stmt = $db->prepare($transaction_query);
        $transaction_stmt->execute([
            'id_boutique' => $commande['id_boutique'],
            'id_commande' => $data['order_id'],
            'description' => 'Paiement commande #' . $commande['numero_commande'],
            'montant' => $commande['montant_final'],
            'details' => json_encode([
                'methode' => $data['payment_method'],
                'transaction_id' => $transaction_id
            ])
        ]);
        
        // 8. Mettre à jour les statistiques de la boutique
        $stats_query = "UPDATE boutiques 
                       SET ventes_totales = ventes_totales + 1,
                           date_modification = NOW()
                       WHERE id_boutique = :id_boutique";
        $stats_stmt = $db->prepare($stats_query);
        $stats_stmt->execute(['id_boutique' => $commande['id_boutique']]);
        
        // 9. Valider la transaction
        $db->commit();
        
        // 10. Générer le reçu
        $receipt = generateReceipt($commande, $data, $transaction_id);
        
        return [
            'success' => true,
            'message' => 'Paiement effectué avec succès',
            'receipt' => $receipt,
            'transaction_id' => $transaction_id
        ];
        
    } catch (Exception $e) {
        $db->rollBack();
        error_log("Erreur paiement: " . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// 5. Récupérer le panier
function handleGetCart() {
    $auth = checkAuth();
    if (!$auth['success']) return $auth;
    
    $id_client = $_SESSION['id_client'];
    global $db;
    
    try {
        $query = "SELECT p.*, cp.nom_categorie, b.nom_boutique, pan.quantite,
                 CASE WHEN p.en_solde = 1 THEN p.prix_solde ELSE p.prix END as prix_final
                 FROM panier pan
                 JOIN produits p ON pan.id_produit = p.id_produit
                 JOIN categories_produits cp ON p.id_categorie = cp.id_categorie
                 JOIN boutiques b ON p.id_boutique = b.id_boutique
                 WHERE pan.id_client = :id_client
                 AND p.statut = 'disponible'";
        
        $stmt = $db->prepare($query);
        $stmt->execute(['id_client' => $id_client]);
        $panier = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculer les totaux
        $total = 0;
        foreach ($panier as &$produit) {
            $produit['sous_total'] = $produit['prix_final'] * $produit['quantite'];
            $total += $produit['sous_total'];
        }
        
        return [
            'success' => true,
            'panier' => $panier,
            'total' => $total,
            'count' => count($panier)
        ];
        
    } catch (PDOException $e) {
        error_log("Erreur récupération panier: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur serveur'];
    }
}

// 6. Vérifier le stock
function handleCheckStock() {
    $id_produit = intval($_GET['id_produit'] ?? 0);
    
    if ($id_produit <= 0) {
        return ['success' => false, 'message' => 'Produit invalide'];
    }
    
    global $db;
    
    try {
        $query = "SELECT quantite_stock, nom_produit 
                 FROM produits 
                 WHERE id_produit = :id_produit 
                 AND statut = 'disponible'";
        $stmt = $db->prepare($query);
        $stmt->execute(['id_produit' => $id_produit]);
        $produit = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$produit) {
            return ['success' => false, 'message' => 'Produit non disponible'];
        }
        
        return [
            'success' => true,
            'stock' => $produit['quantite_stock'],
            'nom_produit' => $produit['nom_produit']
        ];
        
    } catch (PDOException $e) {
        error_log("Erreur vérification stock: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur serveur'];
    }
}

// 7. Récupérer les détails d'une commande
function handleGetOrderDetails() {
    $auth = checkAuth();
    if (!$auth['success']) return $auth;
    
    $order_id = intval($_GET['order_id'] ?? 0);
    $id_client = $_SESSION['id_client'];
    
    if ($order_id <= 0) {
        return ['success' => false, 'message' => 'Commande invalide'];
    }
    
    global $db;
    
    try {
        // Récupérer la commande
        $query = "SELECT c.*, b.nom_boutique, b.telephone_boutique, b.email_boutique,
                 b.adresse_complete as adresse_boutique
                 FROM commandes c
                 JOIN boutiques b ON c.id_boutique = b.id_boutique
                 WHERE c.id_commande = :order_id 
                 AND c.id_client = :id_client";
        $stmt = $db->prepare($query);
        $stmt->execute(['order_id' => $order_id, 'id_client' => $id_client]);
        $commande = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$commande) {
            return ['success' => false, 'message' => 'Commande non trouvée'];
        }
        
        // Récupérer les produits de la commande
        $produits_query = "SELECT dc.*, p.nom_produit, p.image_principale
                          FROM details_commande dc
                          JOIN produits p ON dc.id_produit = p.id_produit
                          WHERE dc.id_commande = :order_id";
        $produits_stmt = $db->prepare($produits_query);
        $produits_stmt->execute(['order_id' => $order_id]);
        $produits = $produits_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $commande['produits'] = $produits;
        
        return [
            'success' => true,
            'commande' => $commande
        ];
        
    } catch (PDOException $e) {
        error_log("Erreur détails commande: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur serveur'];
    }
}

// 8. Récupérer les méthodes de paiement disponibles
function handleGetPaymentMethods() {
    global $db;
    
    try {
        // Récupérer les méthodes de paiement depuis les paramètres système
        $query = "SELECT cle, valeur FROM parametres_systeme 
                 WHERE cle LIKE 'payment_%' OR cle = 'methode_paiement_disponible'";
        $stmt = $db->query($query);
        $params = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        // Méthodes par défaut si pas configurées
        $methods = [
            'orangeMoney' => ['nom' => 'Orange Money', 'icon' => '📱', 'active' => true],
            'mvola' => ['nom' => 'Mvola', 'icon' => '📱', 'active' => true],
            'huriMoney' => ['nom' => 'Huri Money', 'icon' => '📱', 'active' => true],
            'carteBancaire' => ['nom' => 'Carte Bancaire', 'icon' => '💳', 'active' => true],
            'cartevisa' => ['nom' => 'Carte Visa', 'icon' => '💳', 'active' => true],
            'especes' => ['nom' => 'Espèces', 'icon' => '💰', 'active' => true]
        ];
        
        return [
            'success' => true,
            'methods' => $methods
        ];
        
    } catch (PDOException $e) {
        error_log("Erreur méthodes paiement: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur serveur'];
    }
}

// 9. Récupérer les frais de livraison
function handleGetDeliveryFees() {
    global $db;
    
    try {
        $query = "SELECT cle, valeur FROM parametres_systeme 
                 WHERE cle IN ('frais_livraison_standard', 'frais_livraison_express')";
        $stmt = $db->query($query);
        $fees = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        return [
            'success' => true,
            'frais' => [
                'standard' => isset($fees['frais_livraison_standard']) ? (int)$fees['frais_livraison_standard'] : 5000,
                'express' => isset($fees['frais_livraison_express']) ? (int)$fees['frais_livraison_express'] : 10000
            ]
        ];
        
    } catch (PDOException $e) {
        error_log("Erreur frais livraison: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur serveur'];
    }
}

// Fonctions utilitaires

function calculateDeliveryFee($method) {
    global $db;
    
    try {
        $query = "SELECT valeur FROM parametres_systeme WHERE cle = :cle";
        $stmt = $db->prepare($query);
        
        if ($method == 'standard') {
            $stmt->execute(['cle' => 'frais_livraison_standard']);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ? (int)$result['valeur'] : 5000;
        } elseif ($method == 'express') {
            $stmt->execute(['cle' => 'frais_livraison_express']);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ? (int)$result['valeur'] : 10000;
        } else {
            return 0; // retrait en boutique
        }
    } catch (Exception $e) {
        return $method == 'standard' ? 5000 : ($method == 'express' ? 10000 : 0);
    }
}

function generateOrderNumber() {
    return 'CMD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

function validatePaymentMethod($method) {
    $allowed = ['orangeMoney', 'mvola', 'huriMoney', 'carteBancaire', 'cartevisa', 'especes'];
    
    if (!in_array($method, $allowed)) {
        return ['valid' => false, 'message' => 'Méthode de paiement non supportée'];
    }
    
    return ['valid' => true];
}

function validatePaymentData($data) {
    $method = $data['payment_method'];
    
    // Validation générale
    if (empty($data['payer_name'])) {
        return ['success' => false, 'message' => 'Nom du payeur requis'];
    }
    
    // Validation spécifique selon la méthode
    if (in_array($method, ['orangeMoney', 'mvola', 'huriMoney'])) {
        if (empty($data['phone_number'])) {
            return ['success' => false, 'message' => 'Numéro de téléphone requis'];
        }
        if (!preg_match('/^(\+?269)?[0-9]{2,4}[ .-]?[0-9]{2,3}[ .-]?[0-9]{2,3}$/', $data['phone_number'])) {
            return ['success' => false, 'message' => 'Format de téléphone invalide'];
        }
    }
    
    if ($method == 'especes') {
        if (empty($data['phone_number'])) {
            return ['success' => false, 'message' => 'Numéro de téléphone pour confirmation requis'];
        }
    }
    
    return ['success' => true];
}

function generateTransactionId($method) {
    $prefix = strtoupper(substr($method, 0, 3));
    return $prefix . '-' . date('YmdHis') . '-' . rand(1000, 9999);
}

function generateReceipt($commande, $payment_data, $transaction_id) {
    global $db;
    
    // Récupérer les produits de la commande
    $query = "SELECT p.nom_produit, dc.quantite, dc.prix_unitaire, dc.sous_total
             FROM details_commande dc
             JOIN produits p ON dc.id_produit = p.id_produit
             WHERE dc.id_commande = :order_id";
    $stmt = $db->prepare($query);
    $stmt->execute(['order_id' => $commande['id_commande']]);
    $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formater la méthode de paiement
    $payment_methods = [
        'orangeMoney' => 'Orange Money',
        'mvola' => 'Mvola',
        'huriMoney' => 'Huri Money',
        'carteBancaire' => 'Carte Bancaire',
        'cartevisa' => 'Carte Visa',
        'especes' => 'Espèces à la livraison'
    ];
    
    $payment_method = $payment_methods[$payment_data['payment_method']] ?? $payment_data['payment_method'];
    
    return [
        'order_number' => $commande['numero_commande'],
        'date' => date('d/m/Y H:i'),
        'client_name' => $commande['nom_livraison'],
        'client_phone' => $commande['telephone_livraison'],
        'delivery_address' => $commande['adresse_livraison'],
        'boutique_name' => $commande['nom_boutique'],
        'subtotal' => $commande['montant_total'],
        'delivery_fee' => $commande['frais_livraison'],
        'total_paid' => $commande['montant_final'],
        'payment_method' => $payment_method,
        'transaction_id' => $transaction_id,
        'items' => $produits,
        'delivery_method' => formatDeliveryMethod($commande['methode_livraison']),
        'delivery_time' => $payment_data['preferred_time'] ?? null
    ];
}

function formatDeliveryMethod($method) {
    $methods = [
        'standard' => 'Livraison Standard',
        'express' => 'Livraison Express',
        'retrait' => 'Retrait en boutique'
    ];
    
    return $methods[$method] ?? $method;
}

// Point d'entrée
try {
    $response = routeRequest();
    echo json_encode($response);
} catch (Exception $e) {
    error_log("Erreur globale: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur inattendue est survenue'
    ]);
}
?>