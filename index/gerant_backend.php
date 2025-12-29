<?php
// gerant_backend.php
require_once 'db_config.php';

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Fonction pour sécuriser les données
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Fonction pour envoyer une réponse JSON
function sendResponse($success, $message = '', $data = []) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

try {
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    
    switch ($action) {
        case 'login':
            handleLogin();
            break;
            
        case 'register':
            handleRegistration();
            break;
            
        case 'check_username':
            checkUsername();
            break;
            
        case 'logout':
            handleLogout();
            break;
            
        case 'get_gerant_info':
            getGerantInfo();
            break;
            
        default:
            sendResponse(false, 'Action non reconnue');
    }
    
} catch (Exception $e) {
    sendResponse(false, 'Erreur: ' . $e->getMessage());
}

// Gestion de la connexion
function handleLogin() {
    $identifiant = sanitize($_POST['identifiant'] ?? '');
    $motdepasse = $_POST['motdepasse'] ?? '';
    $resterConnecte = isset($_POST['resterConnecte']);
    
    if (empty($identifiant) || empty($motdepasse)) {
        sendResponse(false, 'Veuillez remplir tous les champs');
    }
    
    $pdo = getDatabaseConnection();
    
    try {
        // Récupérer le gérant
        $stmt = $pdo->prepare("
            SELECT g.*, b.id_boutique 
            FROM gerants g 
            LEFT JOIN boutiques b ON g.id_gerant = b.id_gerant 
            WHERE g.identifiant = ? AND g.statut = 'actif'
        ");
        $stmt->execute([$identifiant]);
        $gerant = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$gerant) {
            sendResponse(false, 'Identifiant incorrect ou compte inactif');
        }
        
        // Vérifier le mot de passe
        if (!password_verify($motdepasse, $gerant['mot_de_passe'])) {
            sendResponse(false, 'Mot de passe incorrect');
        }
        
        // Mettre à jour la dernière connexion
        $stmt = $pdo->prepare("UPDATE gerants SET dernier_connexion = NOW() WHERE id_gerant = ?");
        $stmt->execute([$gerant['id_gerant']]);
        
        // Stocker les informations de session
        $_SESSION['gerant_id'] = $gerant['id_gerant'];
        $_SESSION['gerant_nom'] = $gerant['nom_complet'];
        $_SESSION['gerant_email'] = $gerant['email'];
        $_SESSION['gerant_identifiant'] = $gerant['identifiant'];
        $_SESSION['boutique_id'] = $gerant['id_boutique'] ?? null;
        $_SESSION['logged_in'] = true;
        
        // Si "rester connecté" est coché, créer un cookie
        if ($resterConnecte) {
            $token = bin2hex(random_bytes(32));
            $expire = time() + (30 * 24 * 60 * 60); // 30 jours
            
            // Stocker le token en base
            $stmt = $pdo->prepare("UPDATE gerants SET token_remember = ?, token_expire = ? WHERE id_gerant = ?");
            $stmt->execute([$token, date('Y-m-d H:i:s', $expire), $gerant['id_gerant']]);
            
            // Créer le cookie
            setcookie('gerant_remember', $token, $expire, '/', '', false, true);
        }
        
        sendResponse(true, 'Connexion réussie', [
            'redirect' => 'gest.php'
        ]);
        
    } catch (PDOException $e) {
        sendResponse(false, 'Erreur de base de données: ' . $e->getMessage());
    }
}

// Gestion de l'inscription
function handleRegistration() {
    // Récupérer les données du formulaire
    $data = [
        'nomBoutique' => sanitize($_POST['nomBoutique'] ?? ''),
        'nomGerant' => sanitize($_POST['nomGerant'] ?? ''),
        'email' => sanitize($_POST['email'] ?? ''),
        'telephone' => sanitize($_POST['telephone'] ?? ''),
        'adresse' => sanitize($_POST['adresse'] ?? ''),
        'produitsVendus' => sanitize($_POST['produitsVendus'] ?? ''),
        'specialites' => sanitize($_POST['specialites'] ?? ''),
        'methodeProduction' => sanitize($_POST['methodeProduction'] ?? ''),
        'frequenceApprovisionnement' => sanitize($_POST['frequenceApprovisionnement'] ?? ''),
        'descriptionBoutique' => sanitize($_POST['descriptionBoutique'] ?? ''),
        'identifiant' => sanitize($_POST['identifiant'] ?? ''),
        'motdepasse' => $_POST['motdepasse'] ?? '',
        'confirmation' => $_POST['confirmation'] ?? '',
    ];
    
    // Validation des données
    $errors = [];
    
    // Vérifier les champs obligatoires
    $requiredFields = ['nomBoutique', 'nomGerant', 'email', 'telephone', 'adresse', 'produitsVendus', 'specialites', 'descriptionBoutique', 'identifiant', 'motdepasse'];
    
    foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
            $errors[] = "Le champ " . ucfirst($field) . " est obligatoire";
        }
    }
    
    if ($data['motdepasse'] !== $data['confirmation']) {
        $errors[] = "Les mots de passe ne correspondent pas";
    }
    
    if (strlen($data['motdepasse']) < 6) {
        $errors[] = "Le mot de passe doit contenir au moins 6 caractères";
    }
    
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'adresse email n'est pas valide";
    }
    
    if (!empty($errors)) {
        sendResponse(false, implode('<br>', $errors));
    }
    
    $pdo = getDatabaseConnection();
    
    try {
        $pdo->beginTransaction();
        
        // Vérifier si l'identifiant existe déjà
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM gerants WHERE identifiant = ?");
        $stmt->execute([$data['identifiant']]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("Cet identifiant est déjà utilisé");
        }
        
        // Vérifier si l'email existe déjà
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM gerants WHERE email = ?");
        $stmt->execute([$data['email']]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("Cet email est déjà utilisé");
        }
        
        // Vérifier si le téléphone existe déjà
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM gerants WHERE telephone = ?");
        $stmt->execute([$data['telephone']]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("Ce numéro de téléphone est déjà utilisé");
        }
        
        // Vérifier si le nom de boutique existe déjà
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM boutiques WHERE nom_boutique = ?");
        $stmt->execute([$data['nomBoutique']]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("Ce nom de boutique est déjà utilisé");
        }
        
        // Créer le gérant
        $stmt = $pdo->prepare("
            INSERT INTO gerants (nom_complet, email, telephone, identifiant, mot_de_passe, date_inscription, statut) 
            VALUES (?, ?, ?, ?, ?, NOW(), 'en_attente')
        ");
        
        $motdepasse_hash = password_hash($data['motdepasse'], PASSWORD_DEFAULT);
        $stmt->execute([
            $data['nomGerant'],
            $data['email'],
            $data['telephone'],
            $data['identifiant'],
            $motdepasse_hash
        ]);
        
        $gerant_id = $pdo->lastInsertId();
        
        // Gérer l'upload des fichiers (simplifié pour l'exemple)
        $photo_boutique = null;
        $piece_identite = null;
        
        // Gestion de la photo de boutique
        if (isset($_FILES['photoBoutique']) && $_FILES['photoBoutique']['error'] == 0) {
            $photo_boutique = handleFileUpload($_FILES['photoBoutique'], 'boutiques', $gerant_id);
        }
        
        // Gestion de la pièce d'identité
        if (isset($_FILES['pieceIdentite']) && $_FILES['pieceIdentite']['error'] == 0) {
            $piece_identite = handleFileUpload($_FILES['pieceIdentite'], 'identites', $gerant_id);
        }
        
        // Déterminer la ville (par défaut Moroni pour l'exemple)
        $id_ville = 1; // Moroni
        
        // Créer la boutique
        $stmt = $pdo->prepare("
            INSERT INTO boutiques (
                id_gerant, nom_boutique, description, produits_vendus, specialites,
                methode_production, frequence_approvisionnement, logo_url, photo_boutique,
                id_ville, adresse_complete, telephone_boutique, email_boutique,
                horaires, qualite, date_creation, statut
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'en_attente')
        ");
        
        $stmt->execute([
            $gerant_id,
            $data['nomBoutique'],
            $data['descriptionBoutique'],
            $data['produitsVendus'],
            $data['specialites'],
            $data['methodeProduction'] ?: 'traditionnel',
            $data['frequenceApprovisionnement'] ?: 'hebdomadaire',
            '../assets/images/default-store.png',
            $photo_boutique,
            $id_ville,
            $data['adresse'],
            $data['telephone'],
            $data['email'],
            'Lun-Sam: 8h-18h',
            'standard'
        ]);
        
        $pdo->commit();
        
        // Journaliser l'activité
        logActivity($gerant_id, 'inscription', 'Nouvelle inscription gérant et boutique: ' . $data['nomBoutique']);
        
        // Connexion automatique
        $_SESSION['gerant_id'] = $gerant_id;
        $_SESSION['gerant_nom'] = $data['nomGerant'];
        $_SESSION['gerant_email'] = $data['email'];
        $_SESSION['gerant_identifiant'] = $data['identifiant'];
        $_SESSION['logged_in'] = true;
        
        sendResponse(true, 'Inscription réussie ! Votre compte est en attente de vérification.', [
            'redirect' => 'gest.php'
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        sendResponse(false, 'Erreur lors de l\'inscription: ' . $e->getMessage());
    }
}

// Vérifier la disponibilité de l'identifiant
function checkUsername() {
    $identifiant = sanitize($_GET['identifiant'] ?? '');
    
    if (empty($identifiant)) {
        sendResponse(false, 'Identifiant non fourni');
    }
    
    $pdo = getDatabaseConnection();
    
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM gerants WHERE identifiant = ?");
        $stmt->execute([$identifiant]);
        $exists = $stmt->fetchColumn() > 0;
        
        sendResponse(true, '', ['available' => !$exists]);
        
    } catch (PDOException $e) {
        sendResponse(false, 'Erreur de base de données');
    }
}

// Gestion de la déconnexion
function handleLogout() {
    // Supprimer la session
    session_destroy();
    
    // Supprimer le cookie "rester connecté"
    if (isset($_COOKIE['gerant_remember'])) {
        setcookie('gerant_remember', '', time() - 3600, '/', '', false, true);
    }
    
    sendResponse(true, 'Déconnexion réussie', [
        'redirect' => 'gerant.php'
    ]);
}

// Récupérer les informations du gérant
function getGerantInfo() {
    if (!isset($_SESSION['gerant_id'])) {
        sendResponse(false, 'Non connecté');
    }
    
    $pdo = getDatabaseConnection();
    
    try {
        $stmt = $pdo->prepare("
            SELECT g.*, b.nom_boutique, b.statut as statut_boutique 
            FROM gerants g 
            LEFT JOIN boutiques b ON g.id_gerant = b.id_gerant 
            WHERE g.id_gerant = ?
        ");
        $stmt->execute([$_SESSION['gerant_id']]);
        $gerant = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$gerant) {
            sendResponse(false, 'Gérant non trouvé');
        }
        
        // Masquer le mot de passe
        unset($gerant['mot_de_passe']);
        
        sendResponse(true, '', $gerant);
        
    } catch (PDOException $e) {
        sendResponse(false, 'Erreur de base de données');
    }
}

// Fonction pour gérer l'upload de fichiers
function handleFileUpload($file, $type, $gerant_id) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];
    $max_size = 2 * 1024 * 1024; // 2MB
    
    // Vérifier le type
    if (!in_array($file['type'], $allowed_types)) {
        throw new Exception('Type de fichier non autorisé. Types acceptés: JPG, PNG, GIF, PDF');
    }
    
    // Vérifier la taille
    if ($file['size'] > $max_size) {
        throw new Exception('Fichier trop volumineux. Taille maximum: 2MB');
    }
    
    // Vérifier les erreurs
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Erreur lors du téléchargement du fichier');
    }
    
    // Créer le répertoire de destination s'il n'existe pas
    $upload_dir = "../uploads/$type/";
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Générer un nom de fichier unique
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = "gerant_" . $gerant_id . "_" . time() . "." . $extension;
    $destination = $upload_dir . $filename;
    
    // Déplacer le fichier
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new Exception('Erreur lors du déplacement du fichier');
    }
    
    return $destination;
}

// Fonction pour journaliser les activités
function logActivity($gerant_id, $action, $details = null) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("
            INSERT INTO historique_activites (id_gerant, type_action, action, details, date_action) 
            VALUES (?, 'parametre', ?, ?, NOW())
        ");
        $stmt->execute([$gerant_id, $action, $details]);
    } catch (Exception $e) {
        // Ne pas bloquer le processus principal en cas d'erreur de journalisation
        error_log("Erreur journalisation: " . $e->getMessage());
    }
}
?>