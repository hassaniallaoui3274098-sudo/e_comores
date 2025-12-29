<?php
require_once 'index/db_config.php';

echo "<h1>Test de connexion à la base de données</h1>";

try {
    $pdo = getDatabaseConnection();
    
    if ($pdo) {
        echo "<p style='color: green;'>✅ Connexion réussie à la base de données</p>";
        
        // Test d'une requête simple
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM actualites");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "<p>Nombre d'actualités : " . $result['count'] . "</p>";
        
        // Test des boutiques
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM boutiques WHERE statut = 'verifie'");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "<p>Nombre de boutiques vérifiées : " . $result['count'] . "</p>";
        
    } else {
        echo "<p style='color: red;'>❌ Échec de la connexion</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur : " . $e->getMessage() . "</p>";
    error_log("Test connexion error: " . $e->getMessage());
}
?>