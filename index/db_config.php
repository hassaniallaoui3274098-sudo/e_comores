<?php
/**
 * Configuration de la base de données Ecomores
 * 
 * @package Ecomores
 * @version 1.0.0
 */

// Désactiver l'affichage des erreurs en production
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Constantes de configuration
define('DB_HOST', '127.0.0.1:3306'); // Hôte MySQL
define('DB_NAME', 'ecomores_db');    // Nom de la base de données
define('DB_USER', 'root');           // Utilisateur MySQL
define('DB_PASS', '');               // Mot de passe MySQL (À MODIFIER EN PRODUCTION)
define('DB_CHARSET', 'utf8mb4');     // Encodage des caractères
define('DB_PREFIX', '');             // Préfixe des tables (optionnel)

// Options PDO
$pdo_options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // Mode d'erreur : exceptions
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Mode de récupération par défaut : tableau associatif
    PDO::ATTR_EMULATE_PREPARES => false, // Désactiver l'émulation des requêtes préparées
    PDO::ATTR_PERSISTENT => false, // Connexions non persistantes
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci", // Définir l'encodage
    PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true, // Utiliser les requêtes bufférisées
    PDO::MYSQL_ATTR_FOUND_ROWS => true, // Retourner le nombre de lignes trouvées
];

// Constantes spécifiques à l'application
define('APP_NAME', 'Ecomores');
define('APP_VERSION', '1.0.0');
define('APP_ENV', 'development'); // development, testing, production
define('TIMEZONE', 'UTC');

// Définir le fuseau horaire
date_default_timezone_set('UTC'); // Utiliser UTC pour la base de données

// Constantes pour les statuts (cohérentes avec la base de données)
define('STATUS_PENDING', 'en_attente');
define('STATUS_APPROVED', 'approuve');
define('STATUS_REJECTED', 'rejete');
define('STATUS_PAID', 'paye');
define('STATUS_SHIPPED', 'expedie');
define('STATUS_DELIVERED', 'livre');
define('STATUS_CANCELLED', 'annule');
define('STATUS_ACTIVE', 'actif');
define('STATUS_SUSPENDED', 'suspendu');
define('STATUS_VERIFIED', 'verifie');
define('STATUS_AVAILABLE', 'disponible');
define('STATUS_OUT_OF_STOCK', 'epuise');
define('STATUS_PUBLISHED', 'publie');
define('STATUS_DRAFT', 'brouillon');
define('STATUS_ARCHIVED', 'archive');
define('STATUS_EXPIRED', 'expire');
define('STATUS_REFUNDED', 'rembourse');

// Constantes pour les méthodes de paiement
define('PAYMENT_ORANGE_MONEY', 'orangeMoney');
define('PAYMENT_MVOLA', 'mvola');
define('PAYMENT_HURI_MONEY', 'huriMoney');
define('PAYMENT_BANK_CARD', 'carteBancaire');
define('PAYMENT_VISA_CARD', 'cartevisa');
define('PAYMENT_CASH', 'especes');

// Constantes pour les méthodes de livraison
define('DELIVERY_STANDARD', 'standard');
define('DELIVERY_EXPRESS', 'express');
define('DELIVERY_PICKUP', 'retrait');

// Constantes pour les types de remise
define('DISCOUNT_PERCENTAGE', 'pourcentage');
define('DISCOUNT_AMOUNT', 'montant');

// Constantes pour les méthodes de production
define('PRODUCTION_BIO', 'bio');
define('PRODUCTION_TRADITIONAL', 'traditionnel');
define('PRODUCTION_REASONED', 'raisonnee');
define('PRODUCTION_PERMACULTURE', 'permaculture');
define('PRODUCTION_OTHER', 'autre');

// Constantes pour les fréquences d'approvisionnement
define('FREQUENCY_DAILY', 'quotidien');
define('FREQUENCY_WEEKLY', 'hebdomadaire');
define('FREQUENCY_MONTHLY', 'mensuelle');
define('FREQUENCY_SEASONAL', 'saisonniere');

// Constantes pour les types de transaction
define('TRANSACTION_SALE', 'vente');
define('TRANSACTION_EXPENSE', 'depense');
define('TRANSACTION_REFUND', 'remboursement');

// Constantes pour les catégories d'actualités
define('NEWS_EVENT', 'evenement');
define('NEWS_JOB', 'emploi');
define('NEWS_PROMOTION', 'promotion');
define('NEWS_ANNOUNCEMENT', 'annonce');
define('NEWS_INFORMATION', 'information');
define('NEWS_NEWS', 'nouveaute');

// Constantes pour les types d'action dans l'historique
define('ACTION_PRODUCT', 'produit');
define('ACTION_NEWS', 'actualite');
define('ACTION_ORDER', 'commande');
define('ACTION_SETTINGS', 'parametre');

// Constantes pour la qualité des boutiques
define('QUALITY_PREMIUM', 'premium');
define('QUALITY_RECOMMENDED', 'recommandé');
define('QUALITY_BIO', 'bio');
define('QUALITY_NEW', 'nouveau');
define('QUALITY_STANDARD', 'standard');

// Constantes pour les unités de mesure
define('UNIT_PIECE', 'unité');
define('UNIT_KILOGRAM', 'kg');
define('UNIT_GRAM', 'g');
define('UNIT_LITER', 'l');
define('UNIT_MILLILITER', 'ml');

// Constantes pour les paramètres système
define('DELIVERY_STANDARD_FEE', 5000); // 5000 KMF
define('DELIVERY_EXPRESS_FEE', 10000); // 10000 KMF
define('PLATFORM_COMMISSION', 10); // 10%
define('CURRENCY', 'KMF');
define('VAT_RATE', 0); // 0% pour les Comores
define('SUPPORT_EMAIL', 'contact@ecomores.com');
define('SUPPORT_PHONE', '+2693274098');

// Fonction de connexion à la base de données
function getDatabaseConnection() {
    static $db = null;
    
    if ($db === null) {
        try {
            // Construction du DSN (Data Source Name)
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            
            // Création de l'instance PDO
            $db = new PDO($dsn, DB_USER, DB_PASS, $GLOBALS['pdo_options']);
            
            // Configurer les attributs supplémentaires
            $db->setAttribute(PDO::ATTR_STRINGIFY_FETCHES, false);
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Journaliser la connexion réussie (seulement en développement)
            if (APP_ENV === 'development') {
                error_log("[DB] Connexion réussie à la base de données: " . DB_NAME);
            }
            
        } catch (PDOException $e) {
            // Journaliser l'erreur
            error_log("[DB ERROR] " . $e->getMessage());
            
            // Message utilisateur selon l'environnement
            if (APP_ENV === 'production') {
                die("Une erreur de connexion à la base de données est survenue. Veuillez réessayer plus tard.");
            } else {
                die("Erreur de connexion à la base de données : " . $e->getMessage());
            }
        }
    }
    
    return $db;
}

// Fonction pour sécuriser les données d'entrée
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    
    return $data;
}

// Fonction pour valider les emails
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Fonction pour valider les numéros de téléphone comoriens
function isValidComorianPhone($phone) {
    // Format: +269XXX XX XX ou 269XXX XX XX ou XXX XX XX
    $pattern = '/^(\+?269)?[0-9]{2,4}[ .-]?[0-9]{2,3}[ .-]?[0-9]{2,3}$/';
    return preg_match($pattern, $phone);
}

// Fonction pour formater le numéro de téléphone
function formatPhoneNumber($phone) {
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    
    // Si le numéro commence par 269 sans le +, l'ajouter
    if (substr($phone, 0, 3) === '269' && substr($phone, 0, 4) !== '+269') {
        $phone = '+' . $phone;
    }
    
    return $phone;
}

// Fonction pour générer un numéro de commande unique
function generateOrderNumber() {
    $prefix = 'CMD-';
    $date = date('Ymd');
    $random = str_pad(mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);
    
    return $prefix . $date . '-' . $random;
}

// Fonction pour formater les montants en KMF
function formatCurrency($amount) {
    return number_format($amount, 0, ',', ' ') . ' KMF';
}

// Fonction pour obtenir l'adresse IP du client
function getClientIP() {
    $ip_keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
    
    foreach ($ip_keys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                    return $ip;
                }
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// Fonction pour journaliser les erreurs de base de données
function logDatabaseError($error, $query = '', $params = []) {
    $logMessage = date('[Y-m-d H:i:s]') . " - DB Error: " . $error;
    
    if (!empty($query)) {
        $logMessage .= " - Query: " . $query;
    }
    
    if (!empty($params)) {
        $logMessage .= " - Params: " . json_encode($params);
    }
    
    error_log($logMessage);
    
    // Envoyer un email d'alerte en production (si configuré)
    if (APP_ENV === 'production' && defined('ADMIN_EMAIL')) {
        $subject = "Alerte DB Error - " . APP_NAME;
        $message = "Une erreur de base de données est survenue:\n\n" . $logMessage;
        @mail(ADMIN_EMAIL, $subject, $message);
    }
}

// Fonction pour exécuter une requête avec gestion d'erreurs
function executeQuery($query, $params = [], $returnLastId = false) {
    $db = getDatabaseConnection();
    
    try {
        $stmt = $db->prepare($query);
        $result = $stmt->execute($params);
        
        if ($returnLastId) {
            return $db->lastInsertId();
        }
        
        return $result;
        
    } catch (PDOException $e) {
        logDatabaseError($e->getMessage(), $query, $params);
        throw $e;
    }
}

// Fonction pour récupérer une seule ligne
function fetchSingle($query, $params = []) {
    $db = getDatabaseConnection();
    
    try {
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetch();
        
    } catch (PDOException $e) {
        logDatabaseError($e->getMessage(), $query, $params);
        throw $e;
    }
}

// Fonction pour récupérer plusieurs lignes
function fetchAll($query, $params = []) {
    $db = getDatabaseConnection();
    
    try {
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll();
        
    } catch (PDOException $e) {
        logDatabaseError($e->getMessage(), $query, $params);
        throw $e;
    }
}

// Fonction pour vérifier si un enregistrement existe
function recordExists($table, $conditions, $params = []) {
    $where = [];
    foreach ($conditions as $field => $value) {
        $where[] = "$field = :$field";
        $params[":$field"] = $value;
    }
    
    $query = "SELECT COUNT(*) as count FROM " . DB_PREFIX . $table . " WHERE " . implode(' AND ', $where);
    $result = fetchSingle($query, $params);
    
    return $result['count'] > 0;
}

// Fonction pour obtenir les statistiques de la base de données
function getDatabaseStats() {
    $stats = [];
    
    // Nombre de tables
    $tables = fetchAll("SHOW TABLES");
    $stats['total_tables'] = count($tables);
    
    // Taille de la base de données
    $size = fetchSingle("
        SELECT SUM(data_length + index_length) / 1024 / 1024 as size_mb 
        FROM information_schema.TABLES 
        WHERE table_schema = ?
    ", [DB_NAME]);
    $stats['database_size_mb'] = round($size['size_mb'], 2);
    
    return $stats;
}

// Initialisation de la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configuration des en-têtes de sécurité
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains');

// Détection de l'environnement
if (isset($_SERVER['HTTP_HOST'])) {
    if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false || 
        strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false) {
        define('IS_LOCAL', true);
    } else {
        define('IS_LOCAL', false);
    }
}

// Vérifier les exigences du système
function checkSystemRequirements() {
    $errors = [];
    
    // Version PHP minimum
    if (version_compare(PHP_VERSION, '7.4.0', '<')) {
        $errors[] = "PHP 7.4.0 ou supérieur est requis. Version actuelle : " . PHP_VERSION;
    }
    
    // Extensions PHP requises
    $required_extensions = ['pdo_mysql', 'json', 'mbstring', 'openssl'];
    
    foreach ($required_extensions as $ext) {
        if (!extension_loaded($ext)) {
            $errors[] = "L'extension PHP '$ext' est requise mais n'est pas installée.";
        }
    }
    
    // Vérifier les permissions d'écriture (si nécessaire)
    if (!is_writable(__DIR__)) {
        $errors[] = "Le répertoire d'installation doit être accessible en écriture.";
    }
    
    return $errors;
}

// Exécuter la vérification des exigences (uniquement lors de l'installation)
if (defined('INSTALL_MODE') && INSTALL_MODE === true) {
    $requirements = checkSystemRequirements();
    if (!empty($requirements)) {
        die("Erreurs de configuration système:<br>" . implode("<br>", $requirements));
    }
}

// Créer la connexion globalement
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $db = new PDO($dsn, DB_USER, DB_PASS, $pdo_options);
} catch (PDOException $e) {
    $db = null;
    error_log("[DB ERROR] " . $e->getMessage());
}

// Fin du fichier db_config.php
?>