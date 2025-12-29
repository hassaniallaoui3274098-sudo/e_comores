<?php
require_once '../index/db_config.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID invalide']);
    exit;
}

$id = (int)$_GET['id'];

try {
    $pdo = getDatabaseConnection();
    
    if (!$pdo) {
        throw new Exception('Connexion à la base de données non disponible');
    }
    
    $query = "SELECT 
                a.*,
                b.nom_boutique
              FROM actualites a
              LEFT JOIN boutiques b ON a.id_boutique = b.id_boutique
              WHERE a.id_actualite = :id AND a.statut = 'publie'";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([':id' => $id]);
    $actualite = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($actualite) {
        $date = new DateTime($actualite['date_publication']);
        $actualite['date_publication'] = $date->format('c');
        $actualite['nombre_vues'] = (int)$actualite['nombre_vues'];
        
        echo json_encode([
            'success' => true,
            'data' => $actualite
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Actualité non trouvée'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Erreur get_actualite_detail: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors du chargement de l\'actualité'
    ]);
}
?>