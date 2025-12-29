<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Espace Gérant - Djuzo-Comores</title>
  <link rel="stylesheet" href="../css/gerant.css">
  <style>
    .loading {
      display: inline-block;
      width: 20px;
      height: 20px;
      border: 3px solid #f3f3f3;
      border-top: 3px solid #3498db;
      border-radius: 50%;
      animation: spin 1s linear infinite;
      vertical-align: middle;
      margin-right: 10px;
    }
    
    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
    
    .message-erreur {
      background-color: #fee;
      border: 1px solid #fcc;
      border-radius: 4px;
      padding: 10px;
      margin: 10px 0;
      color: #c00;
      display: none;
    }
    
    .message-erreur.active {
      display: block;
    }
    
    .message-success {
      background-color: #dfd;
      border: 1px solid #afa;
      border-radius: 4px;
      padding: 10px;
      margin: 10px 0;
      color: #080;
      display: none;
    }
    
    .message-success.active {
      display: block;
    }
    
    .input-error {
      border-color: #f00 !important;
      background-color: #fff8f8 !important;
    }
    
    .input-success {
      border-color: #0a0 !important;
    }
    
    .username-check {
      font-size: 12px;
      margin-top: 5px;
      display: none;
    }
    
    .username-check.available {
      color: #090;
    }
    
    .username-check.unavailable {
      color: #900;
    }
    
    .password-strength {
      height: 4px;
      width: 0%;
      background-color: #c00;
      margin-top: 5px;
      border-radius: 2px;
      transition: width 0.3s, background-color 0.3s;
    }
    
    .password-strength.weak { width: 33%; background-color: #f00; }
    .password-strength.medium { width: 66%; background-color: #f90; }
    .password-strength.strong { width: 100%; background-color: #0a0; }
    
    .upload-area.dragover {
      border-color: #3498db;
      background-color: #f0f8ff;
    }
    
    .image-preview {
      max-width: 200px;
      margin-top: 10px;
    }
    
    .image-preview img {
      width: 100%;
      height: auto;
      border-radius: 4px;
      border: 1px solid #ddd;
    }
    
    .file-info {
      margin-top: 10px;
      padding: 10px;
      background-color: #f9f9f9;
      border-radius: 4px;
      border: 1px solid #ddd;
    }
    
    .field-hint {
      font-size: 12px;
      color: #666;
      margin-top: 5px;
      display: block;
    }
    
    .btn:disabled {
      opacity: 0.6;
      cursor: not-allowed;
    }
  </style>
</head>
<body>
  <!-- Header avec bouton retour -->
  <header class="gerant-header">
    <div class="container">
      <button class="btn-retour" onclick="window.location.href='index.php'">
        ← Retour à l'accueil
      </button>
      <div class="logo">
        <img src="../assets/images/logo.png" alt="Logo Marché Naturel des Comores">
        <h1>Marché Naturel des Comores</h1>
      </div>
    </div>
  </header>

  <!-- Section principale -->
  <main class="gerant-main">
    <div class="container">
      <!-- Section choix principal -->
      <section class="gerant-choice-section active" id="sectionChoix">
        <div class="gerant-hero">
          <h1>Espace Gérant</h1>
          <p class="sous-titre">
            Bienvenue dans la zone dédiée aux gérants d'entreprises<br>
            <strong>Marché Naturel des Comores</strong>
          </p>
          <p class="description">
            Gérez votre boutique en ligne, suivez vos commandes et développez votre activité
          </p>
        </div>

        <div class="choice-cards">
          <div class="choice-card" id="cardNouveau">
            <div class="card-icon">🚀</div>
            <h3>Nouveau Gérant</h3>
            <p>Créez votre boutique en ligne et commencez à vendre vos produits</p>
            <ul class="avantages-list">
              <li>✓ Inscription simple et rapide</li>
              <li>✓ Page boutique personnalisée</li>
              <li>✓ Support technique inclus</li>
            </ul>
            <button class="btn-choice" onclick="afficherInscription()">
              Créer ma boutique
            </button>
          </div>

          <div class="choice-card" id="cardExistant">
            <div class="card-icon">🔐</div>
            <h3>Déjà Inscrit</h3>
            <p>Accédez à votre tableau de bord pour gérer votre activité</p>
            <ul class="avantages-list">
              <li>✓ Gestion des produits</li>
              <li>✓ Suivi des commandes</li>
              <li>✓ Statistiques de vente</li>
            </ul>
            <button class="btn-choice" onclick="afficherConnexion()">
              Se connecter
            </button>
          </div>
        </div>

        <div class="info-supplementaire">
          <div class="info-card">
            <h4>💡 Pourquoi rejoindre ?</h4>
            <p>Augmentez votre visibilité et vendez plus facilement vos produits locaux</p>
          </div>
          <div class="info-card">
            <h4>📞 Besoin d'aide ?</h4>
            <p>Contactez-nous : <a href="tel:+2693274098">+269 327 40 98</a></p>
          </div>
        </div>
      </section>

      <!-- Section inscription -->
      <section class="gerant-form-section" id="sectionInscription">
        <div class="form-header">
          <button class="btn-retour-form" onclick="retourChoix()">
            ← Retour
          </button>
          <h2>Création de Boutique</h2>
          <p>Remplissez le formulaire pour créer votre espace gérant</p>
          <p class="info-verification">📋 <strong>Vérification requise :</strong> Une pièce d'identité est nécessaire pour valider votre boutique</p>
          <div id="messageInscription" class="message-erreur"></div>
          <div id="successInscription" class="message-success"></div>
        </div>

        <form id="formInscription" class="gerant-form" enctype="multipart/form-data">
          <div class="form-grid">
            <div class="form-group">
              <label for="nomBoutique">Nom de la boutique *</label>
              <input type="text" id="nomBoutique" name="nomBoutique" required 
                     placeholder="Ex: Ferme Bio Comores">
              <span class="field-hint">Le nom officiel de votre boutique</span>
            </div>

            <div class="form-group">
              <label for="nomGerant">Nom du gérant *</label>
              <input type="text" id="nomGerant" name="nomGerant" required 
                     placeholder="Votre nom complet">
            </div>

            <div class="form-group">
              <label for="email">Email *</label>
              <input type="email" id="email" name="email" required 
                     placeholder="votre@email.com">
              <span class="field-hint">Utilisez une adresse email valide</span>
            </div>

            <div class="form-group">
              <label for="telephone">Téléphone *</label>
              <input type="tel" id="telephone" name="telephone" required 
                     placeholder="+269 XXX XX XX">
              <span class="field-hint">Format: +269 3XX XX XX</span>
            </div>

            <div class="form-group full-width">
              <label for="adresse">Adresse de la boutique *</label>
              <input type="text" id="adresse" name="adresse" required 
                     placeholder="Rue, quartier, ville, île">
            </div>

            <!-- Description des produits vendus -->
            <div class="form-group full-width">
              <label for="produitsVendus">Que vendez-vous dans votre boutique ? *</label>
              <textarea id="produitsVendus" name="produitsVendus" 
                       required placeholder="Décrivez en détail les produits que vous proposez..."
                       rows="6"></textarea>
              <span class="field-hint">Décrivez précisément vos produits. Minimum 30 caractères.</span>
              <div id="produitsVendusCounter" class="field-hint">0 caractères</div>
            </div>

            <!-- Spécialités de la boutique -->
            <div class="form-group full-width">
              <label for="specialites">Vos spécialités uniques *</label>
              <input type="text" id="specialites" name="specialites" 
                     required placeholder="Ex: Miel artisanal, Légumes bio, Œufs fermiers..."
                     class="specialites-input">
              <span class="field-hint">Séparez par des virgules (Ex: Œufs bio, Lait frais, Miel naturel)</span>
            </div>

            <!-- Méthodes de production -->
            <div class="form-group">
              <label for="methodeProduction">Méthode de production</label>
              <select id="methodeProduction" name="methodeProduction">
                <option value="">Choisissez une méthode</option>
                <option value="bio">Agriculture Biologique</option>
                <option value="traditionnel">Traditionnelle</option>
                <option value="raisonnee">Raisonnée</option>
                <option value="permaculture">Permaculture</option>
                <option value="autre">Autre</option>
              </select>
            </div>

            <!-- Fraîcheur des produits -->
            <div class="form-group">
              <label for="frequenceApprovisionnement">Fréquence d'approvisionnement</label>
              <select id="frequenceApprovisionnement" name="frequenceApprovisionnement">
                <option value="">Choisissez une fréquence</option>
                <option value="quotidien">Quotidienne</option>
                <option value="hebdomadaire">Hebdomadaire</option>
                <option value="mensuelle">Mensuelle</option>
                <option value="saisonniere">Saisonnière</option>
              </select>
            </div>

            <!-- Photo de la boutique -->
            <div class="form-group full-width">
              <label for="photoBoutique">Photo de la boutique *</label>
              <div class="upload-container">
                <input type="file" id="photoBoutique" name="photoBoutique" 
                       accept="image/*" required class="file-input">
                <div class="upload-area" id="uploadAreaBoutique">
                  <div class="upload-icon">📷</div>
                  <p>Cliquez pour télécharger une photo de votre boutique</p>
                  <span class="upload-hint">Format JPG, PNG - Max 2MB</span>
                </div>
                <div class="image-preview" id="previewBoutique"></div>
              </div>
            </div>

            <!-- Description de la boutique -->
            <div class="form-group full-width">
              <label for="descriptionBoutique">Description de la boutique *</label>
              <textarea id="descriptionBoutique" name="descriptionBoutique" 
                       required placeholder="Décrivez votre boutique, votre histoire, vos valeurs..."
                       rows="4"></textarea>
              <div id="descriptionCounter" class="field-hint">0 caractères</div>
            </div>

            <!-- Pièce d'identité -->
            <div class="form-group full-width">
              <label for="pieceIdentite">Pièce d'identité *</label>
              <div class="upload-container">
                <input type="file" id="pieceIdentite" name="pieceIdentite" 
                       accept="image/*,.pdf" required class="file-input">
                <div class="upload-area" id="uploadAreaIdentite">
                  <div class="upload-icon">🆔</div>
                  <p>Cliquez pour télécharger votre pièce d'identité</p>
                  <span class="upload-hint">Carte d'identité, passeport ou permis de conduire</span>
                </div>
                <div class="file-info" id="infoIdentite"></div>
              </div>
              <p class="info-legal">🔒 <small>Votre pièce d'identité sera utilisée uniquement pour la vérification de votre compte et ne sera pas visible publiquement.</small></p>
            </div>

            <div class="form-group">
              <label for="identifiant">Identifiant *</label>
              <input type="text" id="identifiant" name="identifiant" required 
                     placeholder="Choisissez un identifiant">
              <div id="usernameCheck" class="username-check"></div>
              <span class="field-hint">Utilisez des lettres et chiffres uniquement</span>
            </div>

            <div class="form-group">
              <label for="motdepasse">Mot de passe *</label>
              <input type="password" id="motdepasse" name="motdepasse" required 
                     placeholder="Créez un mot de passe sécurisé">
              <div id="passwordStrength" class="password-strength"></div>
              <span class="field-hint">Minimum 6 caractères</span>
            </div>

            <div class="form-group">
              <label for="confirmation">Confirmer le mot de passe *</label>
              <input type="password" id="confirmation" name="confirmation" required 
                     placeholder="Répétez le mot de passe">
              <div id="passwordMatch" class="field-hint"></div>
            </div>
          </div>

          <!-- Conditions générales -->
          <div class="conditions">
            <label class="checkbox-label">
              <input type="checkbox" id="acceptConditions" required>
              <span class="checkmark"></span>
              J'accepte les <a href="#" class="lien-conditions" onclick="showConditions()">conditions générales</a> et je certifie que les informations fournies sont exactes.
            </label>
          </div>

          <div class="form-actions">
            <button type="submit" class="btn-primaire" id="btnSubmitInscription">
              <span id="submitTextInscription">Créer ma boutique</span>
              <span id="submitLoadingInscription" class="loading" style="display:none;"></span>
            </button>
            <button type="button" class="btn-secondaire" onclick="retourChoix()">Annuler</button>
          </div>
        </form>
      </section>

      <!-- Section connexion -->
      <section class="gerant-form-section" id="sectionConnexion">
        <div class="form-header">
          <button class="btn-retour-form" onclick="retourChoix()">
            ← Retour
          </button>
          <h2>Connexion Gérant</h2>
          <p>Accédez à votre tableau de bord</p>
          <div id="messageConnexion" class="message-erreur"></div>
          <div id="successConnexion" class="message-success"></div>
        </div>

        <form id="formConnexion" class="gerant-form">
          <div class="form-group">
            <label for="loginIdentifiant">Identifiant *</label>
            <input type="text" id="loginIdentifiant" name="identifiant" required 
                   placeholder="Votre identifiant">
          </div>

          <div class="form-group">
            <label for="loginMotdepasse">Mot de passe *</label>
            <input type="password" id="loginMotdepasse" name="motdepasse" required 
                   placeholder="Votre mot de passe">
          </div>

          <div class="form-options">
            <label class="checkbox-label">
              <input type="checkbox" id="resterConnecte">
              <span class="checkmark"></span>
              Rester connecté
            </label>
            <a href="#" class="lien-motdepasse" onclick="showPasswordRecovery()">Mot de passe oublié ?</a>
          </div>

          <div class="form-actions">
            <button type="submit" class="btn-primaire" id="btnSubmitConnexion">
              <span id="submitTextConnexion">Se connecter</span>
              <span id="submitLoadingConnexion" class="loading" style="display:none;"></span>
            </button>
            <button type="button" class="btn-secondaire" onclick="retourChoix()">Annuler</button>
          </div>
        </form>
      </section>
    </div>
  </main>

  <!-- Footer -->
  <footer class="gerant-footer">
    <div class="container">
      <p>&copy; <?php echo date('Y'); ?> Marché Naturel des Comores. Tous droits réservés.</p>
      <p>
        <a href="mailto:hassaniallaoui3274098@gmail.com">Contact support</a> | 
        <a href="tel:+2693274098">+269 327 40 98</a>
      </p>
    </div>
  </footer>

  <script>
    // Configuration
    const BACKEND_URL = 'gerant_backend.php';
    let currentSection = 'choix';
    
    // Initialisation
    document.addEventListener('DOMContentLoaded', function() {
      // Vérifier si l'utilisateur est déjà connecté
      checkLoginStatus();
      
      // Initialiser les formulaires
      initForms();
      
      // Initialiser les événements
      initEvents();
      
      // Vérifier les paramètres URL
      const urlParams = new URLSearchParams(window.location.search);
      const section = urlParams.get('section');
      
      if (section === 'connexion') {
        afficherConnexion();
      } else if (section === 'inscription') {
        afficherInscription();
      }
    });
    
    // Vérifier le statut de connexion
    function checkLoginStatus() {
      // Vérifier si une session PHP existe
      fetch(`${BACKEND_URL}?action=get_gerant_info`)
        .then(response => response.json())
        .then(data => {
          if (data.success && data.data) {
            // Rediriger vers le tableau de bord si déjà connecté
            window.location.href = 'gest.php';
          }
        })
        .catch(() => {
          // Erreur silencieuse
        });
    }
    
    // Afficher la section inscription
    function afficherInscription() {
      document.querySelectorAll('.gerant-choice-section, .gerant-form-section').forEach(section => {
        section.classList.remove('active');
      });
      document.getElementById('sectionInscription').classList.add('active');
      currentSection = 'inscription';
      
      // Réinitialiser le formulaire
      document.getElementById('formInscription').reset();
      document.getElementById('messageInscription').classList.remove('active');
      document.getElementById('successInscription').classList.remove('active');
    }
    
    // Afficher la section connexion
    function afficherConnexion() {
      document.querySelectorAll('.gerant-choice-section, .gerant-form-section').forEach(section => {
        section.classList.remove('active');
      });
      document.getElementById('sectionConnexion').classList.add('active');
      currentSection = 'connexion';
      
      // Réinitialiser le formulaire
      document.getElementById('formConnexion').reset();
      document.getElementById('messageConnexion').classList.remove('active');
    }
    
    // Retour au choix
    function retourChoix() {
      document.querySelectorAll('.gerant-choice-section, .gerant-form-section').forEach(section => {
        section.classList.remove('active');
      });
      document.getElementById('sectionChoix').classList.add('active');
      currentSection = 'choix';
    }
    
    // Initialiser les formulaires
    function initForms() {
      // Formulaire d'inscription
      const formInscription = document.getElementById('formInscription');
      if (formInscription) {
        formInscription.addEventListener('submit', handleRegistration);
      }
      
      // Formulaire de connexion
      const formConnexion = document.getElementById('formConnexion');
      if (formConnexion) {
        formConnexion.addEventListener('submit', handleLogin);
      }
    }
    
    // Initialiser les événements
    function initEvents() {
      // Vérification de l'identifiant en temps réel
      const identifiantInput = document.getElementById('identifiant');
      if (identifiantInput) {
        identifiantInput.addEventListener('input', debounce(checkUsernameAvailability, 500));
      }
      
      // Force du mot de passe
      const passwordInput = document.getElementById('motdepasse');
      if (passwordInput) {
        passwordInput.addEventListener('input', checkPasswordStrength);
      }
      
      // Confirmation du mot de passe
      const confirmInput = document.getElementById('confirmation');
      if (confirmInput) {
        confirmInput.addEventListener('input', checkPasswordMatch);
      }
      
      // Compteurs de caractères
      const produitsVendusTextarea = document.getElementById('produitsVendus');
      if (produitsVendusTextarea) {
        produitsVendusTextarea.addEventListener('input', function() {
          const counter = document.getElementById('produitsVendusCounter');
          counter.textContent = this.value.length + ' caractères';
        });
      }
      
      const descriptionTextarea = document.getElementById('descriptionBoutique');
      if (descriptionTextarea) {
        descriptionTextarea.addEventListener('input', function() {
          const counter = document.getElementById('descriptionCounter');
          counter.textContent = this.value.length + ' caractères';
        });
      }
      
      // Upload de fichiers
      initFileUploads();
    }
    
    // Vérifier la disponibilité de l'identifiant
    function checkUsernameAvailability() {
      const identifiant = document.getElementById('identifiant').value;
      const checkElement = document.getElementById('usernameCheck');
      
      if (identifiant.length < 3) {
        checkElement.textContent = 'Minimum 3 caractères';
        checkElement.className = 'username-check';
        return;
      }
      
      if (!/^[a-zA-Z0-9_]+$/.test(identifiant)) {
        checkElement.textContent = 'Caractères autorisés: lettres, chiffres et underscore';
        checkElement.className = 'username-check unavailable';
        return;
      }
      
      checkElement.textContent = 'Vérification...';
      checkElement.className = 'username-check';
      
      fetch(`${BACKEND_URL}?action=check_username&identifiant=${encodeURIComponent(identifiant)}`)
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            if (data.data.available) {
              checkElement.textContent = '✓ Disponible';
              checkElement.className = 'username-check available';
            } else {
              checkElement.textContent = '✗ Déjà utilisé';
              checkElement.className = 'username-check unavailable';
            }
          }
        })
        .catch(() => {
          checkElement.textContent = 'Erreur de vérification';
          checkElement.className = 'username-check unavailable';
        });
    }
    
    // Vérifier la force du mot de passe
    function checkPasswordStrength() {
      const password = this.value;
      const strengthElement = document.getElementById('passwordStrength');
      
      let strength = 0;
      
      // Longueur minimum
      if (password.length >= 6) strength++;
      
      // Contient des lettres minuscules et majuscules
      if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
      
      // Contient des chiffres
      if (/[0-9]/.test(password)) strength++;
      
      // Contient des caractères spéciaux
      if (/[^a-zA-Z0-9]/.test(password)) strength++;
      
      // Mettre à jour la barre de force
      strengthElement.className = 'password-strength';
      if (strength === 1) strengthElement.classList.add('weak');
      else if (strength === 2 || strength === 3) strengthElement.classList.add('medium');
      else if (strength >= 4) strengthElement.classList.add('strong');
    }
    
    // Vérifier la correspondance des mots de passe
    function checkPasswordMatch() {
      const password = document.getElementById('motdepasse').value;
      const confirmation = this.value;
      const matchElement = document.getElementById('passwordMatch');
      
      if (confirmation === '') {
        matchElement.textContent = '';
        return;
      }
      
      if (password === confirmation) {
        matchElement.textContent = '✓ Les mots de passe correspondent';
        matchElement.style.color = '#090';
      } else {
        matchElement.textContent = '✗ Les mots de passe ne correspondent pas';
        matchElement.style.color = '#900';
      }
    }
    
    // Initialiser les uploads de fichiers
    function initFileUploads() {
      // Photo de boutique
      const photoBoutiqueInput = document.getElementById('photoBoutique');
      const uploadAreaBoutique = document.getElementById('uploadAreaBoutique');
      const previewBoutique = document.getElementById('previewBoutique');
      
      if (photoBoutiqueInput && uploadAreaBoutique) {
        initFileUpload(photoBoutiqueInput, uploadAreaBoutique, previewBoutique, true);
      }
      
      // Pièce d'identité
      const pieceIdentiteInput = document.getElementById('pieceIdentite');
      const uploadAreaIdentite = document.getElementById('uploadAreaIdentite');
      const infoIdentite = document.getElementById('infoIdentite');
      
      if (pieceIdentiteInput && uploadAreaIdentite) {
        initFileUpload(pieceIdentiteInput, uploadAreaIdentite, infoIdentite, false);
      }
    }
    
    // Initialiser un upload de fichier
    function initFileUpload(input, zone, preview, isImage) {
      // Cliquer sur la zone déclenche l'input
      zone.addEventListener('click', () => input.click());
      
      // Drag and drop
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
          handleFileSelect(input.files[0], preview, isImage);
        }
      });
      
      // Changement de fichier
      input.addEventListener('change', (e) => {
        if (e.target.files.length > 0) {
          handleFileSelect(e.target.files[0], preview, isImage);
        }
      });
    }
    
    // Gérer la sélection de fichier
    function handleFileSelect(file, container, isImage) {
      // Vérifier la taille (max 2MB)
      if (file.size > 2 * 1024 * 1024) {
        showMessage('error', 'Le fichier est trop volumineux. Maximum 2MB autorisés.', container);
        return;
      }
      
      if (isImage) {
        // Aperçu pour les images
        const reader = new FileReader();
        reader.onload = (e) => {
          if (container) {
            container.innerHTML = `
              <img src="${e.target.result}" alt="Aperçu">
              <p class="preview-info">✓ ${file.name}</p>
            `;
          }
        };
        reader.readAsDataURL(file);
      } else {
        // Info pour les documents
        if (container) {
          container.innerHTML = `
            <p>✓ ${file.name}</p>
            <p><small>Taille: ${(file.size / 1024).toFixed(1)} KB</small></p>
          `;
        }
      }
    }
    
    // Gérer l'inscription
    async function handleRegistration(e) {
      e.preventDefault();
      
      const form = document.getElementById('formInscription');
      const messageElement = document.getElementById('messageInscription');
      const successElement = document.getElementById('successInscription');
      const submitBtn = document.getElementById('btnSubmitInscription');
      const submitText = document.getElementById('submitTextInscription');
      const submitLoading = document.getElementById('submitLoadingInscription');
      
      // Validation avant envoi
      if (!validateRegistrationForm()) {
        return;
      }
      
      // Désactiver le bouton pendant l'envoi
      submitBtn.disabled = true;
      submitText.style.display = 'none';
      submitLoading.style.display = 'inline-block';
      
      try {
        const formData = new FormData(form);
        formData.append('action', 'register');
        
        const response = await fetch(BACKEND_URL, {
          method: 'POST',
          body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
          successElement.textContent = data.message;
          successElement.classList.add('active');
          messageElement.classList.remove('active');
          
          // Redirection après 2 secondes
          setTimeout(() => {
            if (data.data.redirect) {
              window.location.href = data.data.redirect;
            }
          }, 2000);
        } else {
          messageElement.textContent = data.message;
          messageElement.classList.add('active');
          successElement.classList.remove('active');
        }
      } catch (error) {
        messageElement.textContent = 'Erreur de connexion au serveur';
        messageElement.classList.add('active');
      } finally {
        submitBtn.disabled = false;
        submitText.style.display = 'inline';
        submitLoading.style.display = 'none';
      }
    }
    
    // Valider le formulaire d'inscription
    function validateRegistrationForm() {
      const errors = [];
      const messageElement = document.getElementById('messageInscription');
      
      // Vérifier les champs obligatoires
      const requiredFields = [
        'nomBoutique', 'nomGerant', 'email', 'telephone', 'adresse',
        'produitsVendus', 'specialites', 'descriptionBoutique',
        'identifiant', 'motdepasse', 'confirmation'
      ];
      
      requiredFields.forEach(fieldId => {
        const field = document.getElementById(fieldId);
        if (!field || !field.value.trim()) {
          errors.push(`Le champ "${field.previousElementSibling.textContent}" est obligatoire`);
          field.classList.add('input-error');
        } else {
          field.classList.remove('input-error');
        }
      });
      
      // Vérifier l'email
      const emailField = document.getElementById('email');
      if (emailField.value && !isValidEmail(emailField.value)) {
        errors.push('Adresse email invalide');
        emailField.classList.add('input-error');
      }
      
      // Vérifier le téléphone
      const phoneField = document.getElementById('telephone');
      if (phoneField.value && !isValidPhone(phoneField.value)) {
        errors.push('Numéro de téléphone invalide. Format: +269 XXX XX XX');
        phoneField.classList.add('input-error');
      }
      
      // Vérifier les mots de passe
      const password = document.getElementById('motdepasse').value;
      const confirmation = document.getElementById('confirmation').value;
      
      if (password && password.length < 6) {
        errors.push('Le mot de passe doit contenir au moins 6 caractères');
      }
      
      if (password && confirmation && password !== confirmation) {
        errors.push('Les mots de passe ne correspondent pas');
      }
      
      // Vérifier les fichiers
      const photoBoutique = document.getElementById('photoBoutique').files[0];
      const pieceIdentite = document.getElementById('pieceIdentite').files[0];
      
      if (!photoBoutique) {
        errors.push('Veuillez sélectionner une photo de votre boutique');
      }
      
      if (!pieceIdentite) {
        errors.push('Veuillez sélectionner votre pièce d\'identité');
      }
      
      // Vérifier les conditions
      if (!document.getElementById('acceptConditions').checked) {
        errors.push('Veuillez accepter les conditions générales');
      }
      
      // Afficher les erreurs
      if (errors.length > 0) {
        messageElement.innerHTML = errors.join('<br>');
        messageElement.classList.add('active');
        return false;
      }
      
      messageElement.classList.remove('active');
      return true;
    }
    
    // Gérer la connexion
    async function handleLogin(e) {
      e.preventDefault();
      
      const form = document.getElementById('formConnexion');
      const messageElement = document.getElementById('messageConnexion');
      const submitBtn = document.getElementById('btnSubmitConnexion');
      const submitText = document.getElementById('submitTextConnexion');
      const submitLoading = document.getElementById('submitLoadingConnexion');
      
      // Validation
      const identifiant = document.getElementById('loginIdentifiant').value;
      const motdepasse = document.getElementById('loginMotdepasse').value;
      
      if (!identifiant || !motdepasse) {
        messageElement.textContent = 'Veuillez remplir tous les champs';
        messageElement.classList.add('active');
        return;
      }
      
      // Désactiver le bouton
      submitBtn.disabled = true;
      submitText.style.display = 'none';
      submitLoading.style.display = 'inline-block';
      
      try {
        const formData = new FormData();
        formData.append('action', 'login');
        formData.append('identifiant', identifiant);
        formData.append('motdepasse', motdepasse);
        formData.append('resterConnecte', document.getElementById('resterConnecte').checked);
        
        const response = await fetch(BACKEND_URL, {
          method: 'POST',
          body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
          messageElement.classList.remove('active');
          
          // Redirection
          if (data.data.redirect) {
            window.location.href = data.data.redirect;
          }
        } else {
          messageElement.textContent = data.message;
          messageElement.classList.add('active');
        }
      } catch (error) {
        messageElement.textContent = 'Erreur de connexion au serveur';
        messageElement.classList.add('active');
      } finally {
        submitBtn.disabled = false;
        submitText.style.display = 'inline';
        submitLoading.style.display = 'none';
      }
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
    
    function debounce(func, wait) {
      let timeout;
      return function executedFunction(...args) {
        const later = () => {
          clearTimeout(timeout);
          func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
      };
    }
    
    function showMessage(type, message, element) {
      const msgElement = document.createElement('div');
      msgElement.className = type === 'error' ? 'message-erreur' : 'message-success';
      msgElement.textContent = message;
      msgElement.classList.add('active');
      
      if (element) {
        element.appendChild(msgElement);
        setTimeout(() => msgElement.remove(), 5000);
      }
    }
    
    // Fonctions pour les liens
    function showConditions() {
      alert(`Conditions Générales d'Utilisation

1. Votre boutique doit proposer des produits locaux et authentiques
2. Les informations fournies doivent être exactes et vérifiables
3. Vous êtes responsable de la qualité de vos produits
4. Le non-respect des règles peut entraîner la suspension de votre compte

Pour plus d'informations, contactez le support.`);
    }
    
    function showPasswordRecovery() {
      alert('Pour réinitialiser votre mot de passe, contactez le support au +269 327 40 98 ou envoyez un email à hassaniallaoui3274098@gmail.com');
    }
  </script>
</body>
</html>