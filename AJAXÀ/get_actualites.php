<?php
require_once '../index/db_config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = getDatabaseConnection();
    
    if (!$pdo) {
        throw new Exception('Connexion à la base de données non disponible');
    }
    
    $query = "SELECT 
                a.id_actualite,
                a.id_boutique,
                a.titre,
                a.contenu,
                a.categorie,
                a.image_url,
                a.nombre_vues,
                a.date_publication,
                a.statut,
                b.nom_boutique
              FROM actualites a
              LEFT JOIN boutiques b ON a.id_boutique = b.id_boutique
              WHERE a.statut = 'publie'
              ORDER BY a.date_publication DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $actualites = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($actualites as &$actu) {
        $date = new DateTime($actu['date_publication']);
        $actu['date_publication'] = $date->format('c');
        $actu['nombre_vues'] = (int)$actu['nombre_vues'];
    }
    
    echo json_encode([
        'success' => true,
        'data' => $actualites
    ]);
    
} catch (Exception $e) {
    error_log("Erreur get_actualites: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors du chargement des actualités'
    ]);
}
?>