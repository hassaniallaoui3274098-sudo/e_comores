<?php
require_once '../index/db_config.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID invalide']);
    exit;
}

$id = (int)$_POST['id'];

try {
    $pdo = getDatabaseConnection();
    
    if (!$pdo) {
        throw new Exception('Connexion à la base de données non disponible');
    }
    
    $query = "UPDATE actualites 
              SET nombre_vues = nombre_vues + 1 
              WHERE id_actualite = :id";
    
    $stmt = $pdo->prepare($query);
    $success = $stmt->execute([':id' => $id]);
    
    echo json_encode([
        'success' => $success,
        'message' => $success ? 'Vue comptabilisée' : 'Erreur de mise à jour'
    ]);
    
} catch (Exception $e) {
    error_log("Erreur increment_views: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur'
    ]);
}
?>