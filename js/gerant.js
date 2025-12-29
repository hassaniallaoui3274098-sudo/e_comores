// Gestion de la navigation entre les sections
document.addEventListener('DOMContentLoaded', function() {
    // Initialiser les formulaires
    initialiserFormulaires();
    
    // Vérifier s'il y a une redirection depuis une autre page
    const urlParams = new URLSearchParams(window.location.search);
    const section = urlParams.get('section');
    
    if (section === 'connexion') {
        afficherConnexion();
    } else if (section === 'inscription') {
        afficherInscription();
    }
});

// Fonction pour retourner à l'accueil
function retourAccueil() {
    window.location.href = 'index.php';
}

// Fonction pour retourner au choix principal
function retourChoix() {
    cacherToutesSections();
    document.getElementById('sectionChoix').classList.add('active');
}

// Afficher la section inscription
function afficherInscription() {
    cacherToutesSections();
    document.getElementById('sectionInscription').classList.add('active');
}

// Afficher la section connexion
function afficherConnexion() {
    cacherToutesSections();
    document.getElementById('sectionConnexion').classList.add('active');
}

// Cacher toutes les sections
function cacherToutesSections() {
    const sections = document.querySelectorAll('.gerant-choice-section, .gerant-form-section');
    sections.forEach(section => {
        section.classList.remove('active');
    });
}

// Initialiser les formulaires
function initialiserFormulaires() {
    // Initialiser les zones d'upload
    initialiserUploads();
    
    // Formulaire d'inscription
    const formInscription = document.getElementById('formInscription');
    const erreurInscription = document.getElementById('erreurInscription');
    
    if (formInscription) {
        formInscription.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Validation des champs
            const nomBoutique = document.getElementById('nomBoutique').value;
            const nomGerant = document.getElementById('nomGerant').value;
            const email = document.getElementById('email').value;
            const telephone = document.getElementById('telephone').value;
            const adresse = document.getElementById('adresse').value;
            const identifiant = document.getElementById('identifiant').value;
            const motdepasse = document.getElementById('motdepasse').value;
            const confirmation = document.getElementById('confirmation').value;
            const descriptionBoutique = document.getElementById('descriptionBoutique').value;
            const photoBoutique = document.getElementById('photoBoutique').files[0];
            const pieceIdentite = document.getElementById('pieceIdentite').files[0];
            const acceptConditions = document.getElementById('acceptConditions').checked;
            
            // NOUVEAUX CHAMPS
            const produitsVendus = document.getElementById('produitsVendus').value;
            const specialites = document.getElementById('specialites').value;
            const methodeProduction = document.getElementById('methodeProduction').value;
            const frequenceApprovisionnement = document.getElementById('frequenceApprovisionnement').value;
            
            // Validation basique
            if (!nomBoutique || !nomGerant || !email || !telephone || !adresse || !identifiant || !motdepasse || !confirmation || !descriptionBoutique || !produitsVendus || !specialites) {
                afficherErreur(erreurInscription, 'Veuillez remplir tous les champs obligatoires.');
                return;
            }
            
            if (!photoBoutique) {
                afficherErreur(erreurInscription, 'Veuillez télécharger une photo de votre boutique.');
                return;
            }
            
            if (!pieceIdentite) {
                afficherErreur(erreurInscription, 'Veuillez télécharger votre pièce d\'identité.');
                return;
            }
            
            if (!acceptConditions) {
                afficherErreur(erreurInscription, 'Veuillez accepter les conditions générales.');
                return;
            }
            
            if (motdepasse !== confirmation) {
                afficherErreur(erreurInscription, 'Les mots de passe ne correspondent pas.');
                return;
            }
            
            if (motdepasse.length < 6) {
                afficherErreur(erreurInscription, 'Le mot de passe doit contenir au moins 6 caractères.');
                return;
            }
            
            // Validation de la description des produits
            if (produitsVendus.length < 30) {
                afficherErreur(erreurInscription, 'Veuillez décrire plus en détail vos produits (au moins 30 caractères).');
                return;
            }
            
            // Vérifier si l'identifiant existe déjà
            const boutiques = JSON.parse(localStorage.getItem('boutiques')) || [];
            const identifiantExiste = boutiques.some(b => b.identifiant === identifiant);
            
            if (identifiantExiste) {
                afficherErreur(erreurInscription, 'Cet identifiant est déjà utilisé. Veuillez en choisir un autre.');
                return;
            }
            
            // Créer la nouvelle boutique avec les NOUVEAUX CHAMPS
            const nouvelleBoutique = {
                id: Date.now(),
                nom: nomBoutique,
                gerant: nomGerant,
                email: email,
                telephone: telephone,
                adresse: adresse,
                description: descriptionBoutique,
                produitsVendus: produitsVendus,
                specialites: specialites,
                methodeProduction: methodeProduction,
                frequenceApprovisionnement: frequenceApprovisionnement,
                photoBoutique: photoBoutique ? photoBoutique.name : null,
                pieceIdentite: pieceIdentite ? pieceIdentite.name : null,
                identifiant: identifiant,
                motdepasse: motdepasse,
                dateCreation: new Date().toISOString(),
                statut: 'active',
                statutVerification: 'en_attente',
                produits: [],
                commandes: []
            };
            
            // Sauvegarder dans le localStorage
            boutiques.push(nouvelleBoutique);
            localStorage.setItem('boutiques', JSON.stringify(boutiques));
            
            // Rediriger vers le tableau de bord
            localStorage.setItem('gerantConnecte', JSON.stringify(nouvelleBoutique));
            window.location.href = 'gest.php';
        });
    }
    
    // Formulaire de connexion
    const formConnexion = document.getElementById('formConnexion');
    const erreurConnexion = document.getElementById('erreurConnexion');
    
    if (formConnexion) {
        formConnexion.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const identifiant = document.getElementById('loginIdentifiant').value;
            const motdepasse = document.getElementById('loginMotdepasse').value;
            const resterConnecte = document.getElementById('resterConnecte').checked;
            
            // Validation basique
            if (!identifiant || !motdepasse) {
                afficherErreur(erreurConnexion, 'Veuillez remplir tous les champs.');
                return;
            }
            
            // Récupérer la liste des boutiques
            const boutiques = JSON.parse(localStorage.getItem('boutiques')) || [];
            
            // Vérifier les identifiants
            const gerant = boutiques.find(b => 
                b.identifiant === identifiant && b.motdepasse === motdepasse
            );
            
            if (gerant) {
                // Sauvegarder la connexion
                localStorage.setItem('gerantConnecte', JSON.stringify(gerant));
                
                // Option "rester connecté"
                if (resterConnecte) {
                    const expiration = new Date();
                    expiration.setDate(expiration.getDate() + 30); // 30 jours
                    localStorage.setItem('sessionExpiration', expiration.toISOString());
                }
                
                // Rediriger vers le tableau de bord
                window.location.href = 'gest.php';
            } else {
                afficherErreur(erreurConnexion, 'Identifiant ou mot de passe incorrect.');
            }
        });
    }
    
    // Gestion du mot de passe oublié
    const lienMotdepasse = document.querySelector('.lien-motdepasse');
    if (lienMotdepasse) {
        lienMotdepasse.addEventListener('click', function(e) {
            e.preventDefault();
            alert('Fonctionnalité "Mot de passe oublié" en cours de développement.\nContactez le support au +269 327 40 98');
        });
    }
    
    // Gestion des conditions générales
    const lienConditions = document.querySelector('.lien-conditions');
    if (lienConditions) {
        lienConditions.addEventListener('click', function(e) {
            e.preventDefault();
            alert('Conditions générales d\'utilisation\n\n1. Votre boutique doit proposer des produits locaux et authentiques\n2. Les informations fournies doivent être exactes et vérifiables\n3. Vous êtes responsable de la qualité de vos produits\n4. Le non-respect des règles peut entraîner la suspension de votre compte');
        });
    }
}

// Initialiser les zones d'upload
function initialiserUploads() {
    // Upload photo boutique
    const uploadBoutique = document.getElementById('photoBoutique');
    const uploadAreaBoutique = document.getElementById('uploadAreaBoutique');
    const previewBoutique = document.getElementById('previewBoutique');
    
    if (uploadBoutique && uploadAreaBoutique) {
        initialiserZoneUpload(uploadBoutique, uploadAreaBoutique, previewBoutique, true);
    }
    
    // Upload pièce d'identité
    const uploadIdentite = document.getElementById('pieceIdentite');
    const uploadAreaIdentite = document.getElementById('uploadAreaIdentite');
    const infoIdentite = document.getElementById('infoIdentite');
    
    if (uploadIdentite && uploadAreaIdentite) {
        initialiserZoneUpload(uploadIdentite, uploadAreaIdentite, infoIdentite, false);
    }
}

// Initialiser une zone d'upload
function initialiserZoneUpload(input, zone, preview, estImage) {
    // Gestion du clic
    zone.addEventListener('click', () => input.click());
    
    // Gestion du drag and drop
    zone.addEventListener('dragover', (e) => {
        e.preventDefault();
        zone.classList.add('dragover');
    });
    
    zone.addEventListener('dragleave', () => {
        zone.classList.remove('dragover');
    });
    
    zone.addEventListener('drop', (e) => {
        e.preventDefault();
        zone.classList.remove('dragover');
        
        if (e.dataTransfer.files.length > 0) {
            input.files = e.dataTransfer.files;
            gererFichierSelectionne(input.files[0], preview, estImage);
        }
    });
    
    // Gestion du changement de fichier
    input.addEventListener('change', (e) => {
        if (e.target.files.length > 0) {
            gererFichierSelectionne(e.target.files[0], preview, estImage);
        }
    });
}

// Gérer le fichier sélectionné
function gererFichierSelectionne(file, container, estImage) {
    // Vérifier la taille du fichier (max 2MB)
    if (file.size > 2 * 1024 * 1024) {
        alert('Le fichier est trop volumineux. Taille maximum : 2MB');
        return;
    }
    
    if (estImage) {
        // Aperçu pour les images
        const reader = new FileReader();
        reader.onload = (e) => {
            if (container) {
                container.innerHTML = `
                    <img src="${e.target.result}" alt="Aperçu">
                    <p class="preview-info">✓ Photo sélectionnée : ${file.name}</p>
                `;
            }
        };
        reader.readAsDataURL(file);
    } else {
        // Info pour les documents
        if (container) {
            container.innerHTML = `
                <p>✓ Document sélectionné : ${file.name}</p>
                <p><small>Taille : ${(file.size / 1024).toFixed(1)} KB - Type : ${file.type}</small></p>
            `;
        }
    }
}

// Fonction pour afficher les erreurs
function afficherErreur(element, message) {
    if (element) {
        element.textContent = message;
        element.classList.add('active');
        
        // Masquer l'erreur après 5 secondes
        setTimeout(() => {
            element.classList.remove('active');
        }, 5000);
    }
}

// Vérifier si un gérant est déjà connecté
function verifierConnexionAuto() {
    const gerantConnecte = localStorage.getItem('gerantConnecte');
    const expiration = localStorage.getItem('sessionExpiration');
    
    if (gerantConnecte && expiration) {
        const maintenant = new Date();
        const dateExpiration = new Date(expiration);
        
        if (maintenant < dateExpiration) {
            // Rediriger automatiquement vers le tableau de bord
            window.location.href = 'gest.php';
        } else {
            // Session expirée, nettoyer
            localStorage.removeItem('gerantConnecte');
            localStorage.removeItem('sessionExpiration');
        }
    }
}

// Exécuter la vérification de connexion auto au chargement
verifierConnexionAuto();

// Fonction pour déconnecter (utile pour d'autres pages)
function deconnecter() {
    localStorage.removeItem('gerantConnecte');
    localStorage.removeItem('sessionExpiration');
    window.location.href = 'gerant.php';
}

// Simulation de données de test (pour développement)
function initialiserDonneesTest() {
    const boutiques = JSON.parse(localStorage.getItem('boutiques')) || [];
    
    if (boutiques.length === 0) {
        const donneesTest = [
            {
                id: 1,
                nom: "Ferme Bio Comores",
                gerant: "Ahmed Ali",
                email: "ferme.bio@example.com",
                telephone: "+269 123 45 67",
                adresse: "Medina, Moroni, Ngazidja",
                description: "Une ferme familiale dédiée à l'agriculture biologique depuis 3 générations",
                produitsVendus: "Œufs frais de poules élevées en plein air, tomates, oignons, carottes, laitue, choux, persil, coriandre. Tous nos légumes sont cultivés sans pesticides ni produits chimiques.",
                specialites: "Œufs bio, Légumes frais, Agriculture durable",
                methodeProduction: "bio",
                frequenceApprovisionnement: "quotidien",
                photoBoutique: "boutique1.jpg",
                pieceIdentite: "identite_ahmed.jpg",
                identifiant: "fermebio",
                motdepasse: "password123",
                dateCreation: new Date().toISOString(),
                statut: "active",
                statutVerification: "verifie",
                produits: [],
                commandes: []
            },
            {
                id: 2,
                nom: "Miel Naturel Anjouan",
                gerant: "Fatima Mohamed",
                email: "miel.anjouan@example.com",
                telephone: "+269 234 56 78",
                adresse: "Mutsamudu, Anjouan",
                description: "Spécialiste du miel pur des montagnes d'Anjouan et produits dérivés",
                produitsVendus: "Miel pur de montagne, miel de forêt, pollen frais, propolis, gelée royale. Nous récoltons notre miel dans les zones préservées des montagnes d'Anjouan.",
                specialites: "Miel artisanal, Produits de la ruche, Apiculture traditionnelle",
                methodeProduction: "traditionnel",
                frequenceApprovisionnement: "saisonniere",
                photoBoutique: "boutique2.jpg",
                pieceIdentite: "identite_fatima.jpg",
                identifiant: "mielanjouan",
                motdepasse: "password123",
                dateCreation: new Date().toISOString(),
                statut: "active",
                statutVerification: "verifie",
                produits: [],
                commandes: []
            }
        ];
        
        localStorage.setItem('boutiques', JSON.stringify(donneesTest));
        console.log('Données de test initialisées avec les nouveaux champs');
    }
}

// gerant.js - Version dynamique avec base de données
// Gestion de la navigation entre les sections
document.addEventListener('DOMContentLoaded', function() {
    // Vérifier l'auto-connexion par cookie
    checkAutoLogin();
    
    // Initialiser les formulaires
    initFormValidation();
    
    // Vérifier si l'utilisateur est déjà connecté (via session PHP)
    checkExistingSession();
});

// Vérifier l'auto-connexion via cookie
function checkAutoLogin() {
    const rememberToken = getCookie('gerant_remember');
    
    if (rememberToken) {
        // Vérifier le token avec le backend
        fetch(`${BACKEND_URL}?action=check_token&token=${rememberToken}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Rediriger vers le tableau de bord
                    window.location.href = 'gest.php';
                }
            })
            .catch(() => {
                // Erreur silencieuse
            });
    }
}

// Vérifier la session existante
function checkExistingSession() {
    fetch(`${BACKEND_URL}?action=check_session`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data.logged_in) {
                // Rediriger vers le tableau de bord
                window.location.href = 'gest.php';
            }
        })
        .catch(() => {
            // Erreur silencieuse
        });
}

// Fonction pour obtenir un cookie
function getCookie(name) {
    const value = `; ${document.cookie}`;
    const parts = value.split(`; ${name}=`);
    if (parts.length === 2) return parts.pop().split(';').shift();
    return null;
}

// Initialiser la validation des formulaires
function initFormValidation() {
    // Validation en temps réel pour l'inscription
    const inscriptionFields = document.querySelectorAll('#formInscription input, #formInscription textarea, #formInscription select');
    
    inscriptionFields.forEach(field => {
        field.addEventListener('blur', validateField);
        field.addEventListener('input', clearFieldError);
    });
    
    // Validation en temps réel pour la connexion
    const connexionFields = document.querySelectorAll('#formConnexion input');
    
    connexionFields.forEach(field => {
        field.addEventListener('blur', validateField);
        field.addEventListener('input', clearFieldError);
    });
}

// Valider un champ individuel
function validateField(e) {
    const field = e.target;
    const fieldId = field.id;
    const value = field.value.trim();
    
    // Supprimer les anciennes erreurs
    clearFieldError(e);
    
    // Validation selon le type de champ
    switch(fieldId) {
        case 'email':
        case 'loginEmail':
            if (value && !isValidEmail(value)) {
                showFieldError(field, 'Adresse email invalide');
            }
            break;
            
        case 'telephone':
            if (value && !isValidPhone(value)) {
                showFieldError(field, 'Numéro de téléphone invalide. Format: +269 XXX XX XX');
            }
            break;
            
        case 'identifiant':
            if (value && value.length < 3) {
                showFieldError(field, 'L\'identifiant doit contenir au moins 3 caractères');
            }
            break;
            
        case 'motdepasse':
            if (value && value.length < 6) {
                showFieldError(field, 'Le mot de passe doit contenir au moins 6 caractères');
            }
            break;
            
        case 'produitsVendus':
            if (value && value.length < 30) {
                showFieldError(field, 'Décrivez plus en détail vos produits (minimum 30 caractères)');
            }
            break;
            
        case 'descriptionBoutique':
            if (value && value.length < 20) {
                showFieldError(field, 'La description est trop courte (minimum 20 caractères)');
            }
            break;
    }
}

// Afficher une erreur sur un champ
function showFieldError(field, message) {
    field.classList.add('input-error');
    
    // Créer ou mettre à jour le message d'erreur
    let errorElement = field.nextElementSibling;
    
    while (errorElement && !errorElement.classList.contains('field-error')) {
        errorElement = errorElement.nextElementSibling;
    }
    
    if (!errorElement || !errorElement.classList.contains('field-error')) {
        errorElement = document.createElement('div');
        errorElement.className = 'field-error';
        field.parentNode.insertBefore(errorElement, field.nextSibling);
    }
    
    errorElement.textContent = message;
    errorElement.style.color = '#c00';
    errorElement.style.fontSize = '12px';
    errorElement.style.marginTop = '5px';
}

// Effacer l'erreur d'un champ
function clearFieldError(e) {
    const field = e.target;
    field.classList.remove('input-error');
    
    // Supprimer le message d'erreur
    let errorElement = field.nextElementSibling;
    
    while (errorElement && !errorElement.classList.contains('field-error')) {
        errorElement = errorElement.nextElementSibling;
    }
    
    if (errorElement && errorElement.classList.contains('field-error')) {
        errorElement.remove();
    }
}

// Validation des données avant soumission
function validateForm(formId) {
    const form = document.getElementById(formId);
    const fields = form.querySelectorAll('input, textarea, select');
    let isValid = true;
    const errors = [];
    
    fields.forEach(field => {
        const value = field.value.trim();
        const isRequired = field.hasAttribute('required');
        const fieldId = field.id;
        
        // Vérifier les champs obligatoires
        if (isRequired && !value) {
            showFieldError(field, 'Ce champ est obligatoire');
            isValid = false;
            errors.push(`Le champ "${field.previousElementSibling.textContent}" est obligatoire`);
        }
        
        // Validation spécifique
        switch(fieldId) {
            case 'email':
                if (value && !isValidEmail(value)) {
                    showFieldError(field, 'Adresse email invalide');
                    isValid = false;
                    errors.push('Adresse email invalide');
                }
                break;
                
            case 'telephone':
                if (value && !isValidPhone(value)) {
                    showFieldError(field, 'Numéro de téléphone invalide');
                    isValid = false;
                    errors.push('Numéro de téléphone invalide');
                }
                break;
                
            case 'identifiant':
                if (value && value.length < 3) {
                    showFieldError(field, 'Identifiant trop court');
                    isValid = false;
                    errors.push('L\'identifiant doit contenir au moins 3 caractères');
                }
                break;
                
            case 'motdepasse':
                if (value && value.length < 6) {
                    showFieldError(field, 'Mot de passe trop court');
                    isValid = false;
                    errors.push('Le mot de passe doit contenir au moins 6 caractères');
                }
                break;
                
            case 'confirmation':
                const password = document.getElementById('motdepasse').value;
                if (value && value !== password) {
                    showFieldError(field, 'Les mots de passe ne correspondent pas');
                    isValid = false;
                    errors.push('Les mots de passe ne correspondent pas');
                }
                break;
                
            case 'produitsVendus':
                if (value && value.length < 30) {
                    showFieldError(field, 'Description trop courte');
                    isValid = false;
                    errors.push('Veuillez décrire plus en détail vos produits');
                }
                break;
        }
    });
    
    // Vérification supplémentaire pour l'inscription
    if (formId === 'formInscription') {
        // Vérifier les fichiers
        const photoBoutique = document.getElementById('photoBoutique').files[0];
        const pieceIdentite = document.getElementById('pieceIdentite').files[0];
        
        if (!photoBoutique) {
            errors.push('Veuillez sélectionner une photo de votre boutique');
            isValid = false;
        }
        
        if (!pieceIdentite) {
            errors.push('Veuillez sélectionner votre pièce d\'identité');
            isValid = false;
        }
        
        // Vérifier les conditions
        if (!document.getElementById('acceptConditions').checked) {
            errors.push('Veuillez accepter les conditions générales');
            isValid = false;
        }
    }
    
    return { isValid, errors };
}

// Fonctions utilitaires
function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function isValidPhone(phone) {
    const re = /^(\+?269)?[0-9]{2,4}[ .-]?[0-9]{2,3}[ .-]?[0-9]{2,3}$/;
    return re.test(phone);
}

// Gestion des messages
function showNotification(type, message, duration = 5000) {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <span class="notification-icon">${type === 'success' ? '✓' : '✗'}</span>
            <span class="notification-message">${message}</span>
        </div>
    `;
    
    // Style de la notification
    Object.assign(notification.style, {
        position: 'fixed',
        top: '20px',
        right: '20px',
        padding: '15px 20px',
        borderRadius: '4px',
        backgroundColor: type === 'success' ? '#d4edda' : '#f8d7da',
        color: type === 'success' ? '#155724' : '#721c24',
        border: `1px solid ${type === 'success' ? '#c3e6cb' : '#f5c6cb'}`,
        zIndex: '10000',
        minWidth: '300px',
        maxWidth: '400px',
        boxShadow: '0 2px 10px rgba(0,0,0,0.1)',
        animation: 'slideIn 0.3s ease'
    });
    
    document.body.appendChild(notification);
    
    // Animation d'entrée
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, duration);
}

// Ajouter les styles d'animation
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    
    @keyframes slideOut {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
    
    .field-error {
        color: #c00;
        font-size: 12px;
        margin-top: 5px;
    }
    
    .notification-success {
        background-color: #d4edda;
        color: #155724;
        border-color: #c3e6cb;
    }
    
    .notification-error {
        background-color: #f8d7da;
        color: #721c24;
        border-color: #f5c6cb;
    }
`;
document.head.appendChild(style);

// Fonction pour tester la connexion à la base de données
function testDatabaseConnection() {
    return fetch(`${BACKEND_URL}?action=test_connection`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log('Connexion à la base de données: OK');
                return true;
            } else {
                console.error('Connexion à la base de données: ÉCHEC');
                return false;
            }
        })
        .catch(() => {
            console.error('Impossible de tester la connexion à la base de données');
            return false;
        });
}

// Exécuter le test de connexion au chargement (optionnel)
window.addEventListener('load', () => {
    // testDatabaseConnection(); // Décommenter pour tester
});

// Décommenter la ligne suivante pour initialiser les données de test
// initialiserDonneesTest();