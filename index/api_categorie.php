<?php
/**
 * API pour les catégories
 */

session_start();
require_once '../index/db_config.php';

header('Content-Type: application/json');

try {
    $PDO = getDatabaseConnection();
    
    $sql = "SELECT * FROM categories_produits ORDER BY nom_categorie";
    $stmt = $db->query($sql);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'categories' => $categories
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données'
    ]);
}