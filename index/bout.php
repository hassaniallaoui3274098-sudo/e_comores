<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Boutiques - Marché Naturel des Comores</title>
    <link rel="stylesheet" href="../css/bout.css">
    <link rel="stylesheet" href="../css/header.css">
</head>
<body>

<?php
// Inclure la configuration de la base de données
require_once 'db_config.php';

// Initialiser la connexion PDO
$db = null;

try {
    // Si getDatabaseConnection existe dans db_config.php
    if (function_exists('getDatabaseConnection')) {
        $db = getDatabaseConnection();
    } else {
        // Sinon créer la connexion directement
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $db = new PDO($dsn, DB_USER, DB_PASS, $pdo_options);
    }
} catch (Exception $e) {
    error_log("Erreur de connexion : " . $e->getMessage());
}

// Fonctions utilitaires
function generateStars($rating) {
    if (!$rating) return '☆☆☆☆☆';
    
    $fullStars = floor($rating);
    $halfStar = ($rating - $fullStars) >= 0.5;
    $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);
    
    $stars = str_repeat('★', $fullStars);
    if ($halfStar) $stars .= '½';
    $stars .= str_repeat('☆', $emptyStars);
    
    return $stars;
}

function getQualityBadge($qualite) {
    if (!$qualite) return null;
    
    switch($qualite) {
        case 'premium':
            return ['text' => '⭐ Premium', 'class' => 'premium'];
        case 'recommandé':
            return ['text' => '👍 Recommandé', 'class' => 'standard'];
        case 'bio':
            return ['text' => '🌱 Bio', 'class' => 'standard'];
        case 'nouveau':
            return ['text' => '🆕 Nouveau', 'class' => 'new'];
        default:
            return null;
    }
}

// Récupérer les données pour les filtres
$iles = [];
$villes = [];
$quartiers = [];
$categories = [];

if ($db) {
    try {
        // Récupérer les îles
        $stmt = $db->query("SELECT * FROM iles ORDER BY nom_ile");
        $iles = $stmt->fetchAll();
        
        // Récupérer les villes avec leurs îles
        $stmt = $db->query("
            SELECT v.*, i.nom_ile 
            FROM villes v 
            JOIN iles i ON v.id_ile = i.id_ile 
            ORDER BY i.nom_ile, v.nom_ville
        ");
        $villes = $stmt->fetchAll();
        
        // Récupérer les quartiers
        $stmt = $db->query("SELECT * FROM quartiers ORDER BY nom_quartier");
        $quartiers = $stmt->fetchAll();
        
        // Récupérer les catégories principales
        $stmt = $db->query("
            SELECT * FROM categories_produits 
            WHERE id_categorie <= 6 
            ORDER BY nom_categorie
        ");
        $categories = $stmt->fetchAll();
        
    } catch (Exception $e) {
        error_log("Erreur récupération données filtres: " . $e->getMessage());
    }
}

// Récupérer les boutiques avec filtres
$boutiques = [];
$totalBoutiques = 0;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Construire la requête avec filtres
$whereConditions = ["b.statut = 'verifie'"];
$params = [];

// Filtre par île
if (isset($_GET['ile']) && !empty($_GET['ile'])) {
    $whereConditions[] = "i.nom_ile = :ile";
    $params[':ile'] = $_GET['ile'];
}

// Filtre par ville
if (isset($_GET['ville']) && !empty($_GET['ville'])) {
    $whereConditions[] = "v.nom_ville = :ville";
    $params[':ville'] = $_GET['ville'];
}

// Filtre par quartier
if (isset($_GET['quartier']) && !empty($_GET['quartier'])) {
    $whereConditions[] = "q.nom_quartier = :quartier";
    $params[':quartier'] = $_GET['quartier'];
}

// Filtre par catégorie
if (isset($_GET['categorie']) && !empty($_GET['categorie'])) {
    $whereConditions[] = "cp.nom_categorie LIKE :categorie";
    $params[':categorie'] = '%' . $_GET['categorie'] . '%';
}

// Filtre par qualité
if (isset($_GET['qualite']) && !empty($_GET['qualite'])) {
    $whereConditions[] = "b.qualite = :qualite";
    $params[':qualite'] = $_GET['qualite'];
}

// Recherche par nom
if (isset($_GET['recherche']) && !empty($_GET['recherche'])) {
    $whereConditions[] = "(b.nom_boutique LIKE :recherche OR b.description LIKE :recherche)";
    $params[':recherche'] = '%' . $_GET['recherche'] . '%';
}

// Ordre de tri
$orderBy = "b.note_moyenne DESC";
if (isset($_GET['tri'])) {
    switch ($_GET['tri']) {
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
}

if ($db) {
    try {
        // Requête pour compter le total
        $countSql = "
            SELECT COUNT(DISTINCT b.id_boutique) as total
            FROM boutiques b
            LEFT JOIN villes v ON b.id_ville = v.id_ville
            LEFT JOIN iles i ON v.id_ile = i.id_ile
            LEFT JOIN quartiers q ON b.id_quartier = q.id_quartier
            LEFT JOIN produits p ON b.id_boutique = p.id_boutique
            LEFT JOIN categories_produits cp ON p.id_categorie = cp.id_categorie
            " . (!empty($whereConditions) ? " WHERE " . implode(" AND ", $whereConditions) : "");
        
        $stmt = $db->prepare($countSql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        $totalBoutiques = $result['total'] ?? 0;
        
        // Requête pour récupérer les boutiques
        $sql = "
            SELECT DISTINCT 
                b.*,
                v.nom_ville,
                i.nom_ile,
                q.nom_quartier,
                COUNT(DISTINCT p.id_produit) as produits_count,
                ROUND(AVG(ab.note), 1) as avg_rating
            FROM boutiques b
            LEFT JOIN villes v ON b.id_ville = v.id_ville
            LEFT JOIN iles i ON v.id_ile = i.id_ile
            LEFT JOIN quartiers q ON b.id_quartier = q.id_quartier
            LEFT JOIN produits p ON b.id_boutique = p.id_boutique AND p.statut = 'disponible'
            LEFT JOIN avis_boutiques ab ON b.id_boutique = ab.id_boutique AND ab.statut = 'approuve'
            " . (!empty($whereConditions) ? " WHERE " . implode(" AND ", $whereConditions) : "") . "
            GROUP BY b.id_boutique
            ORDER BY $orderBy
            LIMIT :limit OFFSET :offset
        ";
        
        $stmt = $db->prepare($sql);
        
        // Ajouter les paramètres de pagination
        $params[':limit'] = $limit;
        $params[':offset'] = $offset;
        
        // Exécuter la requête
        foreach ($params as $key => $value) {
            if ($key === ':limit' || $key === ':offset') {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value);
            }
        }
        
        $stmt->execute();
        $boutiques = $stmt->fetchAll();
        
    } catch (Exception $e) {
        error_log("Erreur récupération boutiques: " . $e->getMessage());
    }
}

// Calculer le nombre total de pages
$totalPages = ceil($totalBoutiques / $limit);
?>

    <!-- HEADER -->
    <header>
        <div class="header-inner">
      <a href="index.php" class="logo">
        <img src="../assets/images/logo.png" alt="E-Comores Logo">
        <h1>Djuzo-Comores</h1>
      </a>

      <nav class="main-nav">
        <a href="index.php">Accueil</a>
        <a href="bout.php">Entreprises</a>
        <a href="prod.php">Produits</a>
        <a href="actuel.php">Actualités</a>
      </nav>

      <div class="header-actions">
        <a href="gerant.php" class="btn-gerant">🔐 Connexion Gérant</a>
      </div>

      <button class="mobile-menu-btn">☰</button>
     </div>
    </header>

    <!-- HERO SECTION -->
    <section class="hero-boutiques">
        <div class="hero-content">
            <h1>Découvrez nos Boutiques Locales</h1>
            <p>Explorez les meilleures boutiques comoriennes et leurs produits de qualité</p>
        </div>
    </section>

    <!-- FILTRES AVANCÉS -->
    <section class="filtres-avances">
        <div class="container">
            <div class="filtres-header">
                <h2>Trouvez la boutique parfaite</h2>
                <p>Filtrez par localisation, catégorie ou qualité</p>
            </div>

            <form method="GET" action="" class="filtres-form">
                <div class="filtres-grid">
                    <!-- Filtre par Île -->
                    <div class="filtre-groupe">
                        <label for="filtreIle">Île</label>
                        <select id="filtreIle" name="ile">
                            <option value="">Toutes les îles</option>
                            <?php foreach($iles as $ile): ?>
                                <option value="<?php echo htmlspecialchars($ile['nom_ile']); ?>"
                                    <?php echo (isset($_GET['ile']) && $_GET['ile'] == $ile['nom_ile']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($ile['nom_ile']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Filtre par Ville/Quartier -->
                    <div class="filtre-groupe">
                        <label for="filtreVille">Ville</label>
                        <select id="filtreVille" name="ville">
                            <option value="">Toutes les villes</option>
                            <?php 
                            $villesParIle = [];
                            foreach($villes as $ville) {
                                if (!isset($villesParIle[$ville['nom_ile']])) {
                                    $villesParIle[$ville['nom_ile']] = [];
                                }
                                $villesParIle[$ville['nom_ile']][] = $ville;
                            }
                            
                            foreach($villesParIle as $nomIle => $villesIle): ?>
                                <optgroup label="<?php echo htmlspecialchars($nomIle); ?>">
                                    <?php foreach($villesIle as $ville): ?>
                                        <option value="<?php echo htmlspecialchars($ville['nom_ville']); ?>"
                                            <?php echo (isset($_GET['ville']) && $_GET['ville'] == $ville['nom_ville']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($ville['nom_ville']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Filtre par Quartier -->
                    <div class="filtre-groupe" id="quartier-groupe">
                        <label for="filtreQuartier">Quartier</label>
                        <select id="filtreQuartier" name="quartier">
                            <option value="">Tous les quartiers</option>
                            <?php foreach($quartiers as $quartier): ?>
                                <option value="<?php echo htmlspecialchars($quartier['nom_quartier']); ?>"
                                    <?php echo (isset($_GET['quartier']) && $_GET['quartier'] == $quartier['nom_quartier']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($quartier['nom_quartier']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Filtre par Catégorie -->
                    <div class="filtre-groupe">
                        <label for="filtreCategorie">Catégorie</label>
                        <select id="filtreCategorie" name="categorie">
                            <option value="">Toutes les catégories</option>
                            <?php foreach($categories as $categorie): ?>
                                <option value="<?php echo htmlspecialchars($categorie['nom_categorie']); ?>"
                                    <?php echo (isset($_GET['categorie']) && $_GET['categorie'] == $categorie['nom_categorie']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($categorie['nom_categorie']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Filtre par Qualité -->
                    <div class="filtre-groupe">
                        <label for="filtreQualite">Qualité</label>
                        <select id="filtreQualite" name="qualite">
                            <option value="">Toutes qualités</option>
                            <option value="premium" <?php echo (isset($_GET['qualite']) && $_GET['qualite'] == 'premium') ? 'selected' : ''; ?>>⭐ Premium</option>
                            <option value="recommandé" <?php echo (isset($_GET['qualite']) && $_GET['qualite'] == 'recommandé') ? 'selected' : ''; ?>>👍 Recommandé</option>
                            <option value="bio" <?php echo (isset($_GET['qualite']) && $_GET['qualite'] == 'bio') ? 'selected' : ''; ?>>🌱 Bio</option>
                            <option value="nouveau" <?php echo (isset($_GET['qualite']) && $_GET['qualite'] == 'nouveau') ? 'selected' : ''; ?>>🆕 Nouveau</option>
                        </select>
                    </div>

                    <!-- Recherche par nom -->
                    <div class="filtre-groupe recherche-groupe">
                        <label for="rechercheNom">Recherche</label>
                        <div class="search-box">
                            <input type="text" id="rechercheNom" name="recherche" 
                                   placeholder="Nom de la boutique..."
                                   value="<?php echo isset($_GET['recherche']) ? htmlspecialchars($_GET['recherche']) : ''; ?>">
                            <button type="submit" id="btnRecherche">🔍</button>
                        </div>
                    </div>
                </div>

                <div class="filtres-actions">
                    <button type="submit" id="btnAppliquer" class="btn-primaire">Appliquer les filtres</button>
                    <a href="bout.php" class="btn-secondaire">Réinitialiser</a>
                    <!-- Champ caché pour le tri -->
                    <input type="hidden" name="tri" id="hiddenTri" value="<?php echo isset($_GET['tri']) ? htmlspecialchars($_GET['tri']) : 'note'; ?>">
                </div>
            </form>
        </div>
    </section>

    <!-- RÉSULTATS -->
    <section class="resultats-boutiques">
        <div class="container">
            <div class="resultats-header">
                <h2 id="resultatsTitre">
                    <?php 
                    if (!empty($_GET['recherche'])) {
                        echo "Résultats pour : " . htmlspecialchars($_GET['recherche']);
                    } elseif (!empty($_GET)) {
                        echo "Boutiques filtrées";
                    } else {
                        echo "Toutes les Boutiques";
                    }
                    ?>
                </h2>
                <div class="resultats-info">
                    <span id="nombreResultats"><?php echo $totalBoutiques; ?> boutique<?php echo $totalBoutiques > 1 ? 's' : ''; ?> trouvée<?php echo $totalBoutiques > 1 ? 's' : ''; ?></span>
                    <div class="tri-boutiques">
                        <label for="triBoutiques">Trier par :</label>
                        <select id="triBoutiques">
                            <option value="popularite" <?php echo (isset($_GET['tri']) && $_GET['tri'] == 'popularite') ? 'selected' : ''; ?>>Popularité</option>
                            <option value="note" <?php echo (isset($_GET['tri']) && $_GET['tri'] == 'note' || !isset($_GET['tri'])) ? 'selected' : ''; ?>>Meilleures notes</option>
                            <option value="nouveaute" <?php echo (isset($_GET['tri']) && $_GET['tri'] == 'nouveaute') ? 'selected' : ''; ?>>Nouveautés</option>
                            <option value="nom" <?php echo (isset($_GET['tri']) && $_GET['tri'] == 'nom') ? 'selected' : ''; ?>>Nom A-Z</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="boutiques-grid" id="listeBoutiques">
                <?php if (!empty($boutiques)): ?>
                    <?php foreach($boutiques as $boutique): ?>
                        <?php 
                        $badge = getQualityBadge($boutique['qualite']);
                        $rating = $boutique['avg_rating'] ?? ($boutique['note_moyenne'] ?? 0);
                        $stars = generateStars($rating);
                        
                        // Gestion de l'image
                        $image = '../assets/images/default-store.png';
                        if (!empty($boutique['photo_boutique'])) {
                            $image = htmlspecialchars($boutique['photo_boutique']);
                        } elseif (!empty($boutique['logo_url'])) {
                            $image = htmlspecialchars($boutique['logo_url']);
                        }
                        
                        // Description tronquée
                        $description = htmlspecialchars($boutique['description'] ?? '');
                        $shortDescription = strlen($description) > 100 ? substr($description, 0, 100) . '...' : $description;
                        ?>
                        
                        <div class="boutique-card <?php echo $badge ? $badge['class'] : 'standard'; ?>">
                            <?php if ($badge): ?>
                                <div class="shop-badge"><?php echo $badge['text']; ?></div>
                            <?php endif; ?>
                            
                            <div class="boutique-image">
                                <img src="<?php echo $image; ?>" 
                                     alt="<?php echo htmlspecialchars($boutique['nom_boutique']); ?>"
                                     onerror="this.src='../assets/images/default-store.png'">
                            </div>
                            
                            <div class="boutique-info">
                                <h3><?php echo htmlspecialchars($boutique['nom_boutique']); ?></h3>
                                <div class="boutique-meta">
                                    <span class="boutique-rating"><?php echo $stars; ?> <?php echo number_format($rating, 1); ?>/5</span>
                                    <span class="boutique-location">
                                        📍 <?php echo htmlspecialchars($boutique['nom_ville'] ?? 'Non spécifié'); ?>
                                        <?php if ($boutique['nom_quartier']): ?>
                                            , <?php echo htmlspecialchars($boutique['nom_quartier']); ?>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <p class="boutique-description"><?php echo $shortDescription; ?></p>
                                
                                <div class="boutique-stats">
                                    <span class="stat">
                                        <strong><?php echo $boutique['produits_count'] ?? 0; ?></strong> produits
                                    </span>
                                    <span class="stat">
                                        <strong><?php echo $boutique['ventes_totales'] ?? 0; ?></strong> ventes
                                    </span>
                                </div>
                                
                                <div class="boutique-tags">
                                    <?php if ($boutique['methode_production'] == 'bio'): ?>
                                        <span class="tag">Bio</span>
                                    <?php endif; ?>
                                    <span class="tag">Local</span>
                                    <?php if ($boutique['telephone_boutique']): ?>
                                        <span class="tag">📞 Contact</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="boutique-actions">
                                <a href="boutique-details.php?id=<?php echo $boutique['id_boutique']; ?>" class="btn-primaire">Voir la boutique</a>
                                <a href="tel:<?php echo htmlspecialchars($boutique['telephone_boutique'] ?? ''); ?>" class="btn-secondaire">Contacter</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-results" style="grid-column: 1 / -1; text-align: center; padding: 3rem;">
                        <h3>Aucune boutique trouvée</h3>
                        <p>Essayez de modifier vos critères de recherche ou consultez toutes nos boutiques.</p>
                        <a href="bout.php" class="btn-primaire">Voir toutes les boutiques</a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?<?php 
                            $query = $_GET;
                            $query['page'] = $page - 1;
                            echo http_build_query($query);
                        ?>" class="btn-pagination prev">← Précédent</a>
                    <?php else: ?>
                        <span class="btn-pagination prev disabled">← Précédent</span>
                    <?php endif; ?>
                    
                    <span class="page-info">Page <?php echo $page; ?> sur <?php echo $totalPages; ?></span>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?<?php 
                            $query = $_GET;
                            $query['page'] = $page + 1;
                            echo http_build_query($query);
                        ?>" class="btn-pagination next">Suivant →</a>
                    <?php else: ?>
                        <span class="btn-pagination next disabled">Suivant →</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- CTA SECTION -->
    <section class="cta-section">
        <div class="container">
            <h2>Vous êtes producteur ?</h2>
            <p>Rejoignez notre plateforme et commencez à vendre vos produits dès aujourd'hui</p>
            <div class="cta-buttons">
                <a href="gerant.php" class="btn-primaire">Créer ma boutique</a>
                <a href="contact.php" class="btn-secondaire">En savoir plus</a>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-info">
                    <div class="logo-footer">
                        <img src="../assets/images/logo.png" alt="Logo E-Comores">
                        <h3>Marché Naturel des Comores</h3>
                    </div>
                    <p>Connectons les producteurs locaux aux consommateurs comoriens</p>
                </div>

                <div class="footer-contact">
                    <h4>Contactez-nous</h4>
                    <?php
                    $contactEmail = 'contact@ecomores.com';
                    $contactPhone = '+2693274098';
                    
                    if ($db) {
                        try {
                            $stmt = $db->query("SELECT cle, valeur FROM parametres_systeme WHERE cle IN ('email_contact', 'telephone_support')");
                            $params = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
                            if (isset($params['email_contact'])) $contactEmail = $params['email_contact'];
                            if (isset($params['telephone_support'])) $contactPhone = $params['telephone_support'];
                        } catch (Exception $e) {
                            error_log("Erreur récupération paramètres: " . $e->getMessage());
                        }
                    }
                    ?>
                    <div class="contact-item">
                        <span class="contact-icon">📞</span>
                        <span><?php echo htmlspecialchars($contactPhone); ?></span>
                    </div>
                    <div class="contact-item">
                        <span class="contact-icon">✉️</span>
                        <a href="mailto:<?php echo htmlspecialchars($contactEmail); ?>"><?php echo htmlspecialchars($contactEmail); ?></a>
                    </div>
                    <div class="contact-item">
                        <span class="contact-icon">📍</span>
                        <span>Comores 🇰🇲</span>
                    </div>
                </div>

                <div class="footer-links">
                    <h4>Liens rapides</h4>
                    <ul>
                        <li><a href="index.php">Accueil</a></li>
                        <li><a href="bout.php">Boutiques</a></li>
                        <li><a href="prod.php">Produits</a></li>
                        <li><a href="gerant.php">Espace Gérant</a></li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Marché Naturel des Comores. Tous droits réservés.</p>
            </div>
        </div>
    </footer>

    <script>
        // JavaScript pour gérer le tri
        document.getElementById('triBoutiques').addEventListener('change', function() {
            document.getElementById('hiddenTri').value = this.value;
            
            // Soumettre le formulaire
            const form = document.querySelector('.filtres-form');
            const pageInput = document.createElement('input');
            pageInput.type = 'hidden';
            pageInput.name = 'page';
            pageInput.value = '1';
            form.appendChild(pageInput);
            
            form.submit();
        });
        
        // Gérer la soumission des filtres
        document.querySelector('.filtres-form').addEventListener('submit', function(e) {
            // Réinitialiser la page à 1 lors de l'application de nouveaux filtres
            if (!this.querySelector('input[name="page"]')) {
                const pageInput = document.createElement('input');
                pageInput.type = 'hidden';
                pageInput.name = 'page';
                pageInput.value = '1';
                this.appendChild(pageInput);
            }
        });
        
        // Gérer les interactions des filtres
        document.getElementById('filtreIle').addEventListener('change', function() {
            // Filtrer les villes par île sélectionnée
            const selectedIle = this.value;
            const villeSelect = document.getElementById('filtreVille');
            
            for (let i = 0; i < villeSelect.options.length; i++) {
                const option = villeSelect.options[i];
                if (option.parentElement.tagName === 'OPTGROUP') {
                    const optgroup = option.parentElement;
                    optgroup.style.display = (selectedIle === '' || optgroup.label === selectedIle) ? '' : 'none';
                }
            }
            
            // Réinitialiser la sélection de la ville si l'île ne correspond pas
            if (selectedIle !== '') {
                const selectedOption = villeSelect.options[villeSelect.selectedIndex];
                if (selectedOption.parentElement.tagName === 'OPTGROUP' && 
                    selectedOption.parentElement.label !== selectedIle) {
                    villeSelect.value = '';
                }
            }
        });
        
        // Appliquer les filtres initiaux au chargement
        window.addEventListener('DOMContentLoaded', function() {
            const ileSelect = document.getElementById('filtreIle');
            if (ileSelect.value !== '') {
                ileSelect.dispatchEvent(new Event('change'));
            }
        });
    </script>
    
    <script src="../js/main.js"></script>
    <script src="../js/header.js"></script>
    <script src="../js/boutiques.js"></script>
</body>
</html>