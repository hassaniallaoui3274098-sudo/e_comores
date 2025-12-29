<?php
require_once '../index/db_config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = getDatabaseConnection();
    
    if (!$pdo) {
        throw new Exception('Connexion à la base de données non disponible');
    }
    
    $query = "SELECT id_boutique, nom_boutique 
              FROM boutiques 
              WHERE statut = 'verifie' 
              ORDER BY nom_boutique ASC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $boutiques = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $boutiques
    ]);
    
} catch (Exception $e) {
    error_log("Erreur get_boutiques: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors du chargement des boutiques'
    ]);
}
?>