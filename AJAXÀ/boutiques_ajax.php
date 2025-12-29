<?php
// ajax/boutiques_ajax.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../index/db_config.php';

// Initialiser la réponse
$response = [
    'success' => false,
    'message' => '',
    'boutiques' => [],
    'pagination' => [],
    'stats' => [],
    'filters' => []
];

try {
    // Récupérer les paramètres
    $filters = [
        'ile' => $_POST['ile'] ?? '',
        'ville' => $_POST['ville'] ?? '',
        'quartier' => $_POST['quartier'] ?? '',
        'categorie' => $_POST['categorie'] ?? '',
        'qualite' => $_POST['qualite'] ?? '',
        'recherche' => $_POST['recherche'] ?? '',
        'tri' => $_POST['tri'] ?? 'note',
        'page' => isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1
    ];

    // Vérifier la connexion PDO
    if (!isset($pdo)) {
        throw new Exception('Erreur de connexion à la base de données');
    }

    // Construire la requête SQL
    $whereConditions = ["b.statut = 'verifie'"];
    $params = [];
    $joins = [];

    // Filtre par île
    if (!empty($filters['ile'])) {
        $whereConditions[] = "i.nom_ile = :ile";
        $params[':ile'] = $filters['ile'];
        $joins['iles'] = true;
    }

    // Filtre par ville
    if (!empty($filters['ville'])) {
        $whereConditions[] = "v.nom_ville = :ville";
        $params[':ville'] = $filters['ville'];
        $joins['villes'] = true;
    }

    // Filtre par quartier
    if (!empty($filters['quartier'])) {
        $whereConditions[] = "q.nom_quartier = :quartier";
        $params[':quartier'] = $filters['quartier'];
        $joins['quartiers'] = true;
    }

    // Filtre par catégorie
    if (!empty($filters['categorie'])) {
        $whereConditions[] = "cp.nom_categorie LIKE :categorie";
        $params[':categorie'] = '%' . $filters['categorie'] . '%';
        $joins['categories_produits'] = true;
    }

    // Filtre par qualité
    if (!empty($filters['qualite'])) {
        $whereConditions[] = "b.qualite = :qualite";
        $params[':qualite'] = $filters['qualite'];
    }

    // Recherche par nom
    if (!empty($filters['recherche'])) {
        $whereConditions[] = "(b.nom_boutique LIKE :recherche OR b.description LIKE :recherche)";
        $params[':recherche'] = '%' . $filters['recherche'] . '%';
    }

    // Ordre de tri
    $orderBy = "b.note_moyenne DESC";
    switch ($filters['tri']) {
        case 'popularite':
            $orderBy = "b.ventes_totales DESC";
            break;
        case 'note':
            $orderBy = "b.note_moyenne DESC";
            break;
        case 'nouveaute':
            $orderBy = "b.date_creation DESC";
            break;
        case 'nom':
            $orderBy = "b.nom_boutique ASC";
            break;
    }

    // Construire les JOINs
    $joinSql = "
        LEFT JOIN villes v ON b.id_ville = v.id_ville
        LEFT JOIN iles i ON v.id_ile = i.id_ile
        LEFT JOIN quartiers q ON b.id_quartier = q.id_quartier
        LEFT JOIN produits p ON b.id_boutique = p.id_boutique AND p.statut = 'disponible'
        LEFT JOIN avis_boutiques ab ON b.id_boutique = ab.id_boutique AND ab.statut = 'approuve'
    ";
    
    if (isset($joins['categories_produits'])) {
        $joinSql .= " LEFT JOIN categories_produits cp ON p.id_categorie = cp.id_categorie";
    }

    // Limites de pagination
    $limit = 12;
    $offset = ($filters['page'] - 1) * $limit;

    // Compter le total des boutiques
    $countSql = "
        SELECT COUNT(DISTINCT b.id_boutique) as total
        FROM boutiques b
        $joinSql
        " . (!empty($whereConditions) ? " WHERE " . implode(" AND ", $whereConditions) : "");
    
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalResult = $stmt->fetch(PDO::FETCH_ASSOC);
    $totalBoutiques = $totalResult['total'] ?? 0;
    $totalPages = ceil($totalBoutiques / $limit);

    // Récupérer les boutiques
    $sql = "
        SELECT DISTINCT 
            b.*,
            v.nom_ville,
            i.nom_ile,
            q.nom_quartier,
            COUNT(DISTINCT p.id_produit) as produits_count,
            ROUND(AVG(ab.note), 1) as avg_rating
        FROM boutiques b
        $joinSql
        " . (!empty($whereConditions) ? " WHERE " . implode(" AND ", $whereConditions) : "") . "
        GROUP BY b.id_boutique
        ORDER BY $orderBy
        LIMIT :limit OFFSET :offset
    ";
    
    $stmt = $pdo->prepare($sql);
    
    // Ajouter les paramètres de pagination
    $params[':limit'] = $limit;
    $params[':offset'] = $offset;
    
    // Lier les paramètres
    foreach ($params as $key => $value) {
        if ($key === ':limit' || $key === ':offset') {
            $stmt->bindValue($key, $value, PDO::PARAM_INT);
        } else {
            $stmt->bindValue($key, $value);
        }
    }
    
    $stmt->execute();
    $boutiques = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les données pour les filtres
    $filtersData = $this->getFiltersData($pdo);

    // Préparer la réponse
    $response['success'] = true;
    $response['boutiques'] = $boutiques;
    $response['pagination'] = [
        'current_page' => $filters['page'],
        'total_pages' => $totalPages,
        'total_boutiques' => $totalBoutiques,
        'limit' => $limit
    ];
    $response['stats'] = [
        'total_boutiques' => $totalBoutiques
    ];
    $response['filters'] = $filtersData;

} catch (Exception $e) {
    $response['message'] = 'Erreur: ' . $e->getMessage();
    error_log("Erreur boutiques_ajax: " . $e->getMessage());
}

echo json_encode($response);

// Fonction pour récupérer les données des filtres
function getFiltersData($pdo) {
    $data = [];
    
    try {
        // Îles
        $stmt = $pdo->query("SELECT * FROM iles ORDER BY nom_ile");
        $data['iles'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Villes
        $stmt = $pdo->query("
            SELECT v.*, i.nom_ile 
            FROM villes v 
            JOIN iles i ON v.id_ile = i.id_ile 
            ORDER BY i.nom_ile, v.nom_ville
        ");
        $data['villes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Quartiers
        $stmt = $pdo->query("SELECT * FROM quartiers ORDER BY nom_quartier");
        $data['quartiers'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Catégories
        $stmt = $pdo->query("
            SELECT * FROM categories_produits 
            WHERE id_categorie <= 6 
            ORDER BY nom_categorie
        ");
        $data['categories'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Erreur récupération filtres: " . $e->getMessage());
    }
    
    return $data;
}
?>