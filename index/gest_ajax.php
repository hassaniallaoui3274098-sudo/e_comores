<?php
// gest_ajax.php
require_once '../index/db_config.php';

session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['gerant_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Non authentifié']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$gerant_id = $_SESSION['gerant_id'];

// Fonction pour obtenir l'ID de la boutique du gérant
function getBoutiqueId($gerant_id) {
    $db = getDatabaseConnection();
    $sql = "SELECT id_boutique FROM boutiques WHERE id_gerant = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$gerant_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result['id_boutique'] : null;
}

$boutique_id = getBoutiqueId($gerant_id);

if (!$boutique_id) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Boutique non trouvée']);
    exit;
}

header('Content-Type: application/json');

switch ($action) {
    case 'get_produits':
        getProduits($boutique_id);
        break;
    
    case 'get_actualites':
        getActualites($boutique_id);
        break;
    
    case 'get_commandes':
        getCommandes($boutique_id);
        break;
    
    case 'get_statistiques':
        getStatistiques($boutique_id);
        break;
    
    case 'get_historique':
        getHistorique($gerant_id);
        break;
    
    case 'add_produit':
        addProduit($boutique_id);
        break;
    
    case 'add_actualite':
        addActualite($boutique_id);
        break;
    
    case 'update_produit':
        updateProduit($boutique_id);
        break;
    
    case 'update_actualite':
        updateActualite($boutique_id);
        break;
    
    case 'delete_produit':
        deleteProduit($boutique_id);
        break;
    
    case 'delete_actualite':
        deleteActualite($boutique_id);
        break;
    
    case 'traiter_commande':
        traiterCommande($boutique_id);
        break;
    
    case 'export_csv':
        exportCSV($boutique_id);
        break;
    
    default:
        echo json_encode(['error' => 'Action non reconnue']);
}

function getProduits($boutique_id) {
    $db = getDatabaseConnection();
    $search = $_GET['search'] ?? '';
    $statut = $_GET['statut'] ?? 'all';
    $solde = $_GET['solde'] ?? 'all';
    
    $sql = "SELECT p.*, cp.nom_categorie 
            FROM produits p 
            JOIN categories_produits cp ON p.id_categorie = cp.id_categorie 
            WHERE p.id_boutique = ?";
    
    $params = [$boutique_id];
    
    if (!empty($search)) {
        $sql .= " AND (p.nom_produit LIKE ? OR p.description LIKE ? OR p.marque LIKE ?)";
        $searchTerm = "%$search%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
    }
    
    if ($statut != 'all') {
        $sql .= " AND p.statut = ?";
        $params[] = $statut;
    }
    
    if ($solde == 'oui') {
        $sql .= " AND p.en_solde = 1";
    } elseif ($solde == 'non') {
        $sql .= " AND p.en_solde = 0";
    }
    
    $sql .= " ORDER BY p.date_publication DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formater les données
    foreach ($produits as &$produit) {
        $produit['prix_format'] = number_format($produit['prix'], 0, ',', ' ') . ' KMF';
        $produit['date_format'] = date('d/m/Y', strtotime($produit['date_publication']));
        $produit['statut_text'] = getStatutText($produit['statut']);
        $produit['solde_text'] = $produit['en_solde'] ? 'Oui' : 'Non';
        $produit['solde_class'] = $produit['en_solde'] ? 'badge-solde' : '';
        $produit['statut_class'] = $produit['statut'] == 'disponible' ? 'badge-success' : 
                                  ($produit['statut'] == 'epuise' ? 'badge-danger' : 'badge-warning');
    }
    
    echo json_encode(['success' => true, 'produits' => $produits]);
}

function getActualites($boutique_id) {
    $db = getDatabaseConnection();
    $search = $_GET['search'] ?? '';
    $categorie = $_GET['categorie'] ?? 'all';
    
    $sql = "SELECT * FROM actualites WHERE id_boutique = ?";
    $params = [$boutique_id];
    
    if (!empty($search)) {
        $sql .= " AND (titre LIKE ? OR contenu LIKE ?)";
        $searchTerm = "%$search%";
        $params = array_merge($params, [$searchTerm, $searchTerm]);
    }
    
    if ($categorie != 'all') {
        $sql .= " AND categorie = ?";
        $params[] = $categorie;
    }
    
    $sql .= " ORDER BY date_publication DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $actualites = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formater les données
    foreach ($actualites as &$actualite) {
        $actualite['date_format'] = date('d/m/Y', strtotime($actualite['date_publication']));
        $actualite['time_ago'] = timeAgo($actualite['date_publication']);
        $actualite['categorie_text'] = getCategorieText($actualite['categorie']);
        $actualite['categorie_icon'] = getCategorieIcon($actualite['categorie']);
    }
    
    echo json_encode(['success' => true, 'actualites' => $actualites]);
}

function getCommandes($boutique_id) {
    $db = getDatabaseConnection();
    $filter = $_GET['filter'] ?? 'all';
    $search = $_GET['search'] ?? '';
    
    $sql = "SELECT c.*, cl.nom_complet, cl.telephone, 
                   SUM(dc.quantite * dc.prix_unitaire) as total,
                   GROUP_CONCAT(p.nom_produit SEPARATOR ', ') as produits
            FROM commandes c
            JOIN clients cl ON c.id_client = cl.id_client
            JOIN details_commande dc ON c.id_commande = dc.id_commande
            JOIN produits p ON dc.id_produit = p.id_produit
            WHERE c.id_boutique = ?";
    
    $params = [$boutique_id];
    
    if ($filter == 'pending') {
        $sql .= " AND c.statut_paiement = 'en_attente'";
    } elseif ($filter == 'accepted') {
        $sql .= " AND c.statut_paiement = 'paye'";
    } elseif ($filter == 'rejected') {
        $sql .= " AND c.statut_paiement = 'echec'";
    }
    
    if (!empty($search)) {
        $sql .= " AND (cl.nom_complet LIKE ? OR c.numero_commande LIKE ?)";
        $searchTerm = "%$search%";
        $params = array_merge($params, [$searchTerm, $searchTerm]);
    }
    
    $sql .= " GROUP BY c.id_commande ORDER BY c.date_commande DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formater les données
    foreach ($commandes as &$commande) {
        $commande['date_format'] = date('d/m/Y H:i', strtotime($commande['date_commande']));
        $commande['total_format'] = number_format($commande['total'], 0, ',', ' ') . ' KMF';
        $commande['statut_class'] = getStatutCommandeClass($commande['statut_paiement']);
        $commande['statut_text'] = getStatutCommandeText($commande['statut_paiement']);
    }
    
    echo json_encode(['success' => true, 'commandes' => $commandes]);
}

function getStatistiques($boutique_id) {
    $db = getDatabaseConnection();
    $stats = [];
    
    // Statistiques des commandes
    $sql = "SELECT 
        SUM(CASE WHEN statut_paiement = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
        SUM(CASE WHEN statut_paiement = 'paye' THEN 1 ELSE 0 END) as acceptees,
        SUM(CASE WHEN statut_paiement = 'echec' THEN 1 ELSE 0 END) as refusees,
        SUM(CASE WHEN statut_paiement = 'paye' THEN montant_final ELSE 0 END) as total
    FROM commandes WHERE id_boutique = ? AND DATE(date_commande) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$boutique_id]);
    $stats['commandes'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Revenus du mois
    $sql = "SELECT SUM(montant_final) as revenus_mois, COUNT(*) as nb_commandes
            FROM commandes 
            WHERE id_boutique = ? 
            AND statut_paiement = 'paye'
            AND MONTH(date_commande) = MONTH(CURDATE())
            AND YEAR(date_commande) = YEAR(CURDATE())";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$boutique_id]);
    $revenus = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['revenus'] = $revenus;
    
    // Top produits
    $sql = "SELECT p.nom_produit, SUM(dc.quantite) as quantite_vendue, 
                   SUM(dc.quantite * dc.prix_unitaire) as revenus
            FROM details_commande dc
            JOIN commandes c ON dc.id_commande = c.id_commande
            JOIN produits p ON dc.id_produit = p.id_produit
            WHERE c.id_boutique = ? 
            AND c.statut_paiement = 'paye'
            AND MONTH(c.date_commande) = MONTH(CURDATE())
            GROUP BY p.id_produit
            ORDER BY revenus DESC
            LIMIT 5";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$boutique_id]);
    $stats['top_produits'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'stats' => $stats]);
}

function addProduit($boutique_id) {
    $db = getDatabaseConnection();
    
    $nom = sanitizeInput($_POST['nom']);
    $description = sanitizeInput($_POST['description']);
    $prix = floatval($_POST['prix']);
    $quantite = intval($_POST['quantite']);
    $categorie = intval($_POST['categorie']);
    $en_solde = isset($_POST['en_solde']) ? 1 : 0;
    $prix_solde = $en_solde ? floatval($_POST['prix_solde']) : null;
    
    // Validation
    if (empty($nom) || empty($description) || $prix <= 0) {
        echo json_encode(['error' => 'Données invalides']);
        return;
    }
    
    try {
        $sql = "INSERT INTO produits (id_boutique, nom_produit, description, prix, quantite_stock, 
                id_categorie, en_solde, prix_solde, statut, image_principale, date_publication)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'disponible', 'default-product.png', NOW())";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$boutique_id, $nom, $description, $prix, $quantite, $categorie, 
                       $en_solde, $prix_solde]);
        
        $produit_id = $db->lastInsertId();
        
        // Ajouter à l'historique
        addHistorique($gerant_id, 'produit', 'Ajout', "Produit '$nom' ajouté");
        
        echo json_encode(['success' => true, 'message' => 'Produit ajouté avec succès', 'id' => $produit_id]);
        
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Erreur lors de l\'ajout du produit: ' . $e->getMessage()]);
    }
}

function addActualite($boutique_id) {
    $db = getDatabaseConnection();
    
    $titre = sanitizeInput($_POST['titre']);
    $contenu = sanitizeInput($_POST['contenu']);
    $categorie = sanitizeInput($_POST['categorie']);
    
    if (empty($titre) || empty($contenu)) {
        echo json_encode(['error' => 'Titre et contenu sont requis']);
        return;
    }
    
    try {
        $sql = "INSERT INTO actualites (id_boutique, titre, contenu, categorie, statut, date_publication)
                VALUES (?, ?, ?, ?, 'publie', NOW())";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$boutique_id, $titre, $contenu, $categorie]);
        
        $actualite_id = $db->lastInsertId();
        
        // Ajouter à l'historique
        addHistorique($gerant_id, 'actualite', 'Ajout', "Actualité '$titre' publiée");
        
        echo json_encode(['success' => true, 'message' => 'Actualité publiée avec succès', 'id' => $actualite_id]);
        
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Erreur lors de la publication: ' . $e->getMessage()]);
    }
}

function updateProduit($boutique_id) {
    $db = getDatabaseConnection();
    
    $id = intval($_POST['id']);
    $nom = sanitizeInput($_POST['nom']);
    $description = sanitizeInput($_POST['description']);
    $prix = floatval($_POST['prix']);
    $quantite = intval($_POST['quantite']);
    $statut = sanitizeInput($_POST['statut']);
    
    // Vérifier que le produit appartient à la boutique
    $sql = "SELECT id_produit FROM produits WHERE id_produit = ? AND id_boutique = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$id, $boutique_id]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['error' => 'Produit non trouvé']);
        return;
    }
    
    try {
        $sql = "UPDATE produits SET nom_produit = ?, description = ?, prix = ?, 
                quantite_stock = ?, statut = ?, date_modification = NOW()
                WHERE id_produit = ?";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$nom, $description, $prix, $quantite, $statut, $id]);
        
        addHistorique($gerant_id, 'produit', 'Modification', "Produit '$nom' modifié");
        
        echo json_encode(['success' => true, 'message' => 'Produit modifié avec succès']);
        
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Erreur lors de la modification: ' . $e->getMessage()]);
    }
}

function deleteProduit($boutique_id) {
    $db = getDatabaseConnection();
    $id = intval($_POST['id']);
    
    // Récupérer le nom du produit avant suppression
    $sql = "SELECT nom_produit FROM produits WHERE id_produit = ? AND id_boutique = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$id, $boutique_id]);
    $produit = $stmt->fetch();
    
    if (!$produit) {
        echo json_encode(['error' => 'Produit non trouvé']);
        return;
    }
    
    try {
        // Suppression logique (archive)
        $sql = "UPDATE produits SET statut = 'archive', date_modification = NOW() 
                WHERE id_produit = ?";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$id]);
        
        addHistorique($gerant_id, 'produit', 'Suppression', "Produit '{$produit['nom_produit']}' supprimé");
        
        echo json_encode(['success' => true, 'message' => 'Produit supprimé avec succès']);
        
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Erreur lors de la suppression: ' . $e->getMessage()]);
    }
}

function traiterCommande($boutique_id) {
    $db = getDatabaseConnection();
    
    $commande_id = intval($_POST['commande_id']);
    $action = sanitizeInput($_POST['action']); // 'accepter' ou 'refuser'
    
    $statut_paiement = $action == 'accepter' ? 'paye' : 'echec';
    
    // Vérifier que la commande appartient à la boutique
    $sql = "SELECT id_commande, numero_commande FROM commandes 
            WHERE id_commande = ? AND id_boutique = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$commande_id, $boutique_id]);
    $commande = $stmt->fetch();
    
    if (!$commande) {
        echo json_encode(['error' => 'Commande non trouvée']);
        return;
    }
    
    try {
        $sql = "UPDATE commandes SET statut_paiement = ?, date_modification = NOW() 
                WHERE id_commande = ?";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$statut_paiement, $commande_id]);
        
        // Si accepté, mettre à jour le statut de livraison
        if ($action == 'accepter') {
            $sql = "UPDATE commandes SET statut_livraison = 'en_preparation' 
                    WHERE id_commande = ?";
            $stmt = $db->prepare($sql);
            $stmt->execute([$commande_id]);
        }
        
        addHistorique($gerant_id, 'commande', $action, 
                     "Commande {$commande['numero_commande']} $action");
        
        echo json_encode(['success' => true, 'message' => "Commande $action avec succès"]);
        
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Erreur lors du traitement: ' . $e->getMessage()]);
    }
}

function getHistorique($gerant_id) {
    $db = getDatabaseConnection();
    $type = $_GET['type'] ?? 'all';
    $date_start = $_GET['date_start'] ?? date('Y-m-d');
    $date_end = $_GET['date_end'] ?? date('Y-m-d');
    
    $sql = "SELECT * FROM historique_activites 
            WHERE id_gerant = ? 
            AND DATE(date_action) BETWEEN ? AND ?";
    
    $params = [$gerant_id, $date_start, $date_end];
    
    if ($type != 'all') {
        $sql .= " AND type_action = ?";
        $params[] = $type;
    }
    
    $sql .= " ORDER BY date_action DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $historique = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formater les données
    foreach ($historique as &$item) {
        $item['date_format'] = date('d/m/Y H:i', strtotime($item['date_action']));
        $item['type_class'] = getTypeActionClass($item['type_action']);
        $item['type_icon'] = getTypeActionIcon($item['type_action']);
    }
    
    echo json_encode(['success' => true, 'historique' => $historique]);
}

function addHistorique($gerant_id, $type, $action, $details) {
    $db = getDatabaseConnection();
    
    $sql = "INSERT INTO historique_activites (id_gerant, type_action, action, details, date_action)
            VALUES (?, ?, ?, ?, NOW())";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$gerant_id, $type, $action, $details]);
}

// Fonctions utilitaires
function getStatutText($statut) {
    $statuts = [
        'disponible' => 'Disponible',
        'epuise' => 'Épuisé',
        'en_attente' => 'En attente',
        'archive' => 'Archivé'
    ];
    return $statuts[$statut] ?? $statut;
}

function getCategorieText($categorie) {
    $categories = [
        'promotion' => 'Promotion',
        'nouveaute' => 'Nouveauté',
        'evenement' => 'Événement',
        'information' => 'Information',
        'emploi' => 'Emploi',
        'annonce' => 'Annonce'
    ];
    return $categories[$categorie] ?? $categorie;
}

function getCategorieIcon($categorie) {
    $icons = [
        'promotion' => 'fa-percentage',
        'nouveaute' => 'fa-star',
        'evenement' => 'fa-calendar-alt',
        'information' => 'fa-info-circle',
        'emploi' => 'fa-briefcase',
        'annonce' => 'fa-bullhorn'
    ];
    return $icons[$categorie] ?? 'fa-newspaper';
}

function getStatutCommandeClass($statut) {
    $classes = [
        'en_attente' => 'badge-warning',
        'paye' => 'badge-success',
        'echec' => 'badge-danger',
        'rembourse' => 'badge-info'
    ];
    return $classes[$statut] ?? 'badge-secondary';
}

function getStatutCommandeText($statut) {
    $texts = [
        'en_attente' => 'En attente',
        'paye' => 'Acceptée',
        'echec' => 'Refusée',
        'rembourse' => 'Remboursée'
    ];
    return $texts[$statut] ?? $statut;
}

function timeAgo($date) {
    $time = strtotime($date);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Il y a quelques secondes';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return "Il y a $minutes minute" . ($minutes > 1 ? 's' : '');
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return "Il y a $hours heure" . ($hours > 1 ? 's' : '');
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return "Il y a $days jour" . ($days > 1 ? 's' : '');
    } else {
        return date('d/m/Y', $time);
    }
}

function getTypeActionClass($type) {
    $classes = [
        'produit' => 'success',
        'actualite' => 'warning',
        'commande' => 'info',
        'parametre' => 'secondary'
    ];
    return $classes[$type] ?? 'info';
}

function getTypeActionIcon($type) {
    $icons = [
        'produit' => 'fa-box',
        'actualite' => 'fa-newspaper',
        'commande' => 'fa-shopping-cart',
        'parametre' => 'fa-cog'
    ];
    return $icons[$type] ?? 'fa-info-circle';
}
?>