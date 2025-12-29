<?php
// finan_backend.php
require_once 'db_config.php';

header('Content-Type: application/json');

// Fonction pour sécuriser les données
function secureData($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Récupérer l'action demandée
$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    $db = getDatabaseConnection();
    
    switch($action) {
        case 'get_apercu':
            getApercu($db);
            break;
            
        case 'get_revenus':
            getRevenus($db);
            break;
            
        case 'get_bilan_hebdo':
            getBilanHebdo($db);
            break;
            
        case 'get_bilan_mensuel':
            getBilanMensuel($db);
            break;
            
        case 'get_transactions':
            getTransactions($db);
            break;
            
        case 'get_rapports':
            getRapports($db);
            break;
            
        case 'update_periode':
            updatePeriode($db);
            break;
            
        case 'naviguer_semaine':
            naviguerSemaine($db);
            break;
            
        case 'changer_mois':
            changerMois($db);
            break;
            
        default:
            echo json_encode(['error' => 'Action non reconnue']);
    }
    
} catch(Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}

// Fonction pour récupérer les données d'aperçu
function getApercu($db) {
    $id_boutique = $_SESSION['id_boutique'] ?? 1; // À adapter selon votre système d'authentification
    
    // Récupérer les statistiques globales
    $query = "
        SELECT 
            (SELECT COALESCE(SUM(montant_final), 0) 
             FROM commandes 
             WHERE id_boutique = :id_boutique 
             AND statut_paiement = 'paye'
             AND MONTH(date_commande) = MONTH(CURRENT_DATE())) as ca_total,
            
            (SELECT COUNT(*) 
             FROM commandes 
             WHERE id_boutique = :id_boutique2 
             AND statut_paiement = 'paye'
             AND MONTH(date_commande) = MONTH(CURRENT_DATE())) as commandes_traitees,
            
            (SELECT AVG(montant_final) 
             FROM commandes 
             WHERE id_boutique = :id_boutique3 
             AND statut_paiement = 'paye'
             AND MONTH(date_commande) = MONTH(CURRENT_DATE())) as panier_moyen,
            
            (SELECT p.nom_produit 
             FROM produits p
             JOIN details_commande dc ON p.id_produit = dc.id_produit
             JOIN commandes c ON dc.id_commande = c.id_commande
             WHERE c.id_boutique = :id_boutique4 
             AND c.statut_paiement = 'paye'
             AND MONTH(c.date_commande) = MONTH(CURRENT_DATE())
             GROUP BY p.id_produit
             ORDER BY SUM(dc.quantite) DESC 
             LIMIT 1) as produit_plus_vendu
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        ':id_boutique' => $id_boutique,
        ':id_boutique2' => $id_boutique,
        ':id_boutique3' => $id_boutique,
        ':id_boutique4' => $id_boutique
    ]);
    
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Récupérer l'évolution du CA sur 12 mois
    $query_evolution = "
        SELECT 
            DATE_FORMAT(date_commande, '%Y-%m') as mois,
            SUM(montant_final) as chiffre_affaires
        FROM commandes 
        WHERE id_boutique = :id_boutique 
        AND statut_paiement = 'paye'
        AND date_commande >= DATE_SUB(CURRENT_DATE(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(date_commande, '%Y-%m')
        ORDER BY mois
    ";
    
    $stmt = $db->prepare($query_evolution);
    $stmt->execute([':id_boutique' => $id_boutique]);
    $evolution_ca = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer la répartition par catégorie
    $query_categories = "
        SELECT 
            cp.nom_categorie,
            SUM(dc.sous_total) as ca_categorie,
            COUNT(DISTINCT dc.id_produit) as nb_produits
        FROM details_commande dc
        JOIN produits p ON dc.id_produit = p.id_produit
        JOIN categories_produits cp ON p.id_categorie = cp.id_categorie
        JOIN commandes c ON dc.id_commande = c.id_commande
        WHERE c.id_boutique = :id_boutique 
        AND c.statut_paiement = 'paye'
        AND MONTH(c.date_commande) = MONTH(CURRENT_DATE())
        GROUP BY cp.id_categorie
        ORDER BY ca_categorie DESC
        LIMIT 5
    ";
    
    $stmt = $db->prepare($query_categories);
    $stmt->execute([':id_boutique' => $id_boutique]);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'stats' => $stats,
        'evolution_ca' => $evolution_ca,
        'categories' => $categories
    ]);
}

// Fonction pour récupérer les revenus par produit
function getRevenus($db) {
    $id_boutique = $_SESSION['id_boutique'] ?? 1;
    $periode = $_GET['periode'] ?? '30j';
    
    // Calculer les dates selon la période
    $date_debut = '';
    switch($periode) {
        case '7j':
            $date_debut = date('Y-m-d', strtotime('-7 days'));
            break;
        case '30j':
            $date_debut = date('Y-m-d', strtotime('-30 days'));
            break;
        case '3m':
            $date_debut = date('Y-m-d', strtotime('-3 months'));
            break;
        case '6m':
            $date_debut = date('Y-m-d', strtotime('-6 months'));
            break;
    }
    
    $query = "
        SELECT 
            p.nom_produit,
            SUM(dc.quantite) as quantite_vendue,
            AVG(dc.prix_unitaire) as prix_moyen,
            SUM(dc.sous_total) as chiffre_affaires,
            (SUM(dc.sous_total) * 0.8) as marge_estimee
        FROM produits p
        JOIN details_commande dc ON p.id_produit = dc.id_produit
        JOIN commandes c ON dc.id_commande = c.id_commande
        WHERE c.id_boutique = :id_boutique 
        AND c.statut_paiement = 'paye'
        AND c.date_commande >= :date_debut
        GROUP BY p.id_produit
        ORDER BY chiffre_affaires DESC
        LIMIT 10
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        ':id_boutique' => $id_boutique,
        ':date_debut' => $date_debut
    ]);
    
    $revenus = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculer les totaux
    $total_ca = 0;
    $total_marge = 0;
    
    foreach($revenus as $revenu) {
        $total_ca += $revenu['chiffre_affaires'];
        $total_marge += $revenu['marge_estimee'];
    }
    
    echo json_encode([
        'revenus' => $revenus,
        'total_ca' => $total_ca,
        'total_marge' => $total_marge,
        'periode' => $periode
    ]);
}

// Fonction pour récupérer le bilan hebdomadaire
function getBilanHebdo($db) {
    $id_boutique = $_SESSION['id_boutique'] ?? 1;
    $semaine_offset = $_GET['offset'] ?? 0;
    
    // Calculer la semaine en fonction de l'offset
    $debut_semaine = date('Y-m-d', strtotime('monday this week -' . ($semaine_offset * 7) . ' days'));
    $fin_semaine = date('Y-m-d', strtotime('sunday this week -' . ($semaine_offset * 7) . ' days'));
    
    // Statistiques de la semaine
    $query_stats = "
        SELECT 
            SUM(montant_final) as ca_semaine,
            COUNT(*) as nb_commandes,
            AVG(montant_final) as panier_moyen
        FROM commandes 
        WHERE id_boutique = :id_boutique 
        AND statut_paiement = 'paye'
        AND DATE(date_commande) BETWEEN :debut_semaine AND :fin_semaine
    ";
    
    $stmt = $db->prepare($query_stats);
    $stmt->execute([
        ':id_boutique' => $id_boutique,
        ':debut_semaine' => $debut_semaine,
        ':fin_semaine' => $fin_semaine
    ]);
    
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Données journalières
    $query_journalier = "
        SELECT 
            DAYNAME(date_commande) as jour,
            DAYOFWEEK(date_commande) as jour_num,
            SUM(montant_final) as ca_jour
        FROM commandes 
        WHERE id_boutique = :id_boutique 
        AND statut_paiement = 'paye'
        AND DATE(date_commande) BETWEEN :debut_semaine AND :fin_semaine
        GROUP BY DAYNAME(date_commande), DAYOFWEEK(date_commande)
        ORDER BY DAYOFWEEK(date_commande)
    ";
    
    $stmt = $db->prepare($query_journalier);
    $stmt->execute([
        ':id_boutique' => $id_boutique,
        ':debut_semaine' => $debut_semaine,
        ':fin_semaine' => $fin_semaine
    ]);
    
    $journalier = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'stats' => $stats,
        'journalier' => $journalier,
        'debut_semaine' => $debut_semaine,
        'fin_semaine' => $fin_semaine,
        'offset' => $semaine_offset
    ]);
}

// Fonction pour récupérer le bilan mensuel
function getBilanMensuel($db) {
    $id_boutique = $_SESSION['id_boutique'] ?? 1;
    $mois = $_GET['mois'] ?? date('Y-m');
    
    // Statistiques du mois
    $query_stats = "
        SELECT 
            SUM(montant_final) as ca_mois,
            SUM(CASE WHEN type_transaction = 'depense' THEN montant ELSE 0 END) as depenses,
            SUM(CASE WHEN type_transaction = 'vente' THEN montant ELSE 0 END) as revenus
        FROM transactions 
        WHERE id_boutique = :id_boutique 
        AND DATE_FORMAT(date_transaction, '%Y-%m') = :mois
    ";
    
    $stmt = $db->prepare($query_stats);
    $stmt->execute([
        ':id_boutique' => $id_boutique,
        ':mois' => $mois
    ]);
    
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['benefice'] = $stats['revenus'] - $stats['depenses'];
    
    // Évolution sur 4 mois
    $query_evolution = "
        SELECT 
            DATE_FORMAT(date_transaction, '%Y-%m') as mois_evolution,
            SUM(CASE WHEN type_transaction = 'vente' THEN montant ELSE 0 END) as ca,
            SUM(CASE WHEN type_transaction = 'depense' THEN montant ELSE 0 END) as depenses,
            SUM(CASE WHEN type_transaction = 'vente' THEN montant ELSE 0 END) - 
            SUM(CASE WHEN type_transaction = 'depense' THEN montant ELSE 0 END) as benefice
        FROM transactions 
        WHERE id_boutique = :id_boutique 
        AND date_transaction >= DATE_SUB(STR_TO_DATE(CONCAT(:mois, '-01'), '%Y-%m-%d'), INTERVAL 3 MONTH)
        AND date_transaction <= LAST_DAY(STR_TO_DATE(CONCAT(:mois2, '-01'), '%Y-%m-%d'))
        GROUP BY DATE_FORMAT(date_transaction, '%Y-%m')
        ORDER BY mois_evolution
    ";
    
    $stmt = $db->prepare($query_evolution);
    $stmt->execute([
        ':id_boutique' => $id_boutique,
        ':mois' => $mois,
        ':mois2' => $mois
    ]);
    
    $evolution = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'stats' => $stats,
        'evolution' => $evolution,
        'mois' => $mois
    ]);
}

// Fonction pour récupérer les transactions
function getTransactions($db) {
    $id_boutique = $_SESSION['id_boutique'] ?? 1;
    $type = $_GET['type'] ?? 'all';
    $date_debut = $_GET['date_debut'] ?? date('Y-m-d', strtotime('-30 days'));
    $date_fin = $_GET['date_fin'] ?? date('Y-m-d');
    
    $query = "
        SELECT 
            t.*,
            c.numero_commande,
            p.nom_produit
        FROM transactions t
        LEFT JOIN commandes c ON t.id_commande = c.id_commande
        LEFT JOIN produits p ON (
            SELECT dc.id_produit 
            FROM details_commande dc 
            WHERE dc.id_commande = t.id_commande 
            LIMIT 1
        ) = p.id_produit
        WHERE t.id_boutique = :id_boutique 
    ";
    
    $params = [':id_boutique' => $id_boutique];
    
    if ($type !== 'all') {
        $query .= " AND t.type_transaction = :type";
        $params[':type'] = $type;
    }
    
    if ($date_debut) {
        $query .= " AND DATE(t.date_transaction) >= :date_debut";
        $params[':date_debut'] = $date_debut;
    }
    
    if ($date_fin) {
        $query .= " AND DATE(t.date_transaction) <= :date_fin";
        $params[':date_fin'] = $date_fin;
    }
    
    $query .= " ORDER BY t.date_transaction DESC LIMIT 50";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['transactions' => $transactions]);
}

// Fonction pour récupérer les rapports
function getRapports($db) {
    $id_boutique = $_SESSION['id_boutique'] ?? 1;
    
    $rapports = [
        [
            'titre' => 'Rapport Hebdomadaire',
            'description' => 'Analyse détaillée de la performance de la semaine',
            'type' => 'hebdomadaire'
        ],
        [
            'titre' => 'Rapport Mensuel',
            'description' => 'Bilan complet du mois avec analyse des tendances',
            'type' => 'mensuel'
        ],
        [
            'titre' => 'Rapport Trimestriel',
            'description' => 'Analyse sur 3 mois avec projections',
            'type' => 'trimestriel'
        ],
        [
            'titre' => 'Rapport Annuel',
            'description' => 'Bilan annuel complet avec recommandations',
            'type' => 'annuel'
        ]
    ];
    
    echo json_encode(['rapports' => $rapports]);
}
?>