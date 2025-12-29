<?php
// get_product_details.php
session_start();
require_once 'db_config.php';

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID manquant']);
    exit;
}

$id_produit = intval($_GET['id']);

try {
    $stmt = $db->prepare("
        SELECT p.*, 
               b.nom_boutique, 
               b.logo_url,
               c.nom_categorie,
               CASE 
                   WHEN p.en_solde = 1 AND p.prix_solde > 0 THEN p.prix_solde
                   ELSE p.prix 
               END as prix_final,
               CASE 
                   WHEN p.en_solde = 1 AND p.prix_solde > 0 
                   THEN ROUND(((p.prix - p.prix_solde) / p.prix) * 100)
                   ELSE 0 
               END as pourcentage_reduction
        FROM produits p
        JOIN boutiques b ON p.id_boutique = b.id_boutique
        JOIN categories_produits c ON p.id_categorie = c.id_categorie
        WHERE p.id_produit = ? AND p.statut = 'disponible'
    ");
    
    $stmt->execute([$id_produit]);
    $produit = $stmt->fetch();
    
    if ($produit) {
        echo json_encode(['success' => true, 'produit' => $produit]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Produit non trouvé']);
    }
    
} catch (PDOException $e) {
    error_log("Erreur détails produit: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur technique']);
}
?>