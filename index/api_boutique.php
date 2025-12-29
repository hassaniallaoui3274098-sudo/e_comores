<?php
/**
 * API pour les boutiques
 */

session_start();
require_once '../index/db_config.php';

header('Content-Type: application/json');

try {
    $PDO = getDatabaseConnection();
    
    // Si ID boutique spécifié
    $boutique_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($boutique_id > 0) {
        $sql = "SELECT b.*, v.nom_ville, i.nom_ile 
                FROM boutiques b
                LEFT JOIN villes v ON b.id_ville = v.id_ville
                LEFT JOIN iles i ON v.id_ile = i.id_ile
                WHERE b.id_boutique = ? AND b.statut = 'verifie'";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$boutique_id]);
        $boutique = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($boutique) {
            echo json_encode([
                'success' => true,
                'boutique' => $boutique
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Boutique non trouvée'
            ]);
        }
        exit;
    }
    
    // Sinon, retourner la liste des boutiques
    $sql = "SELECT id_boutique, nom_boutique FROM boutiques 
            WHERE statut = 'verifie' ORDER BY nom_boutique";
    $stmt = $db->query($sql);
    $boutiques = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'boutiques' => $boutiques
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données'
    ]);
}