<?php
require_once '../index/db_config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = getDatabaseConnection();
    
    if (!$pdo) {
        throw new Exception('Connexion à la base de données non disponible');
    }
    
    $queryActualites = "SELECT 
                         COUNT(*) as total_actualites,
                         SUM(nombre_vues) as total_vues
                       FROM actualites 
                       WHERE statut = 'publie'";
    
    $stmt = $pdo->prepare($queryActualites);
    $stmt->execute();
    $statsActu = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $queryBoutiques = "SELECT COUNT(*) as total_boutiques 
                       FROM boutiques 
                       WHERE statut = 'verifie'";
    
    $stmt = $pdo->prepare($queryBoutiques);
    $stmt->execute();
    $statsBoutiques = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stats = [
        'total_actualites' => (int)($statsActu['total_actualites'] ?? 0),
        'total_vues' => (int)($statsActu['total_vues'] ?? 0),
        'total_boutiques' => (int)($statsBoutiques['total_boutiques'] ?? 0)
    ];
    
    echo json_encode([
        'success' => true,
        'data' => $stats
    ]);
    
} catch (Exception $e) {
    error_log("Erreur get_stats: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors du chargement des statistiques'
    ]);
}
?>