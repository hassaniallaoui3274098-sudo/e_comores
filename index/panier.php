<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panier - E-Comores</title>
  <link rel="stylesheet" href="../css/prod.css">
  <link rel="stylesheet" href="../css/panier.css">
  <link rel="stylesheet" href="../css/header.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<!-- HEADER -->
<header>
  <div class="header-inner">
      <a href="index.php" class="logo">
        <img src="../assets/images/logo.png" alt="E-Comores Logo">
        <h1>Djuzo</h1>
      </a>

      <nav class="main-nav" id="mainNav">
        <a href="index.php">Accueil</a>
        <a href="bout.php">Entreprises</a>
        <a href="prod.php">Produits</a>
        <a href="actuel.php">Actualités</a>
      </nav>

      <div class="header-actions">
        <div class="cart-icon">
          <a href="panier.php">
            🛒 Panier
            <span class="cart-count" id="cartCount">
              <?php
              session_start();
              require_once 'db_config.php';
              
              $count = 0;
              if(isset($_SESSION['id_client'])) {
                  $id_client = $_SESSION['id_client'];
                  $sql = "SELECT SUM(quantite) as total FROM panier WHERE id_client = ?";
                  $stmt = $conn->prepare($sql);
                  $stmt->bind_param("i", $id_client);
                  $stmt->execute();
                  $result = $stmt->get_result();
                  if($row = $result->fetch_assoc()) {
                      $count = $row['total'] ?: 0;
                  }
                  $stmt->close();
              } else {
                  $count = isset($_SESSION['panier']) ? array_sum(array_column($_SESSION['panier'], 'quantite')) : 0;
              }
              echo $count;
              ?>
            </span>
          </a>
        </div>
        <a href="gerant.php" class="btn-gerant">🔐 Connexion Gérant</a>
      </div>

      <button class="mobile-menu-btn" id="mobileMenuBtn">☰</button>
    </div>
</header>

<!-- Overlay pour menu mobile -->
<div class="mobile-nav-overlay" id="mobileNavOverlay"></div>

<!-- CONTENU PRINCIPAL -->
<main class="container">
  <div class="panier-container">
    <!-- En-tête du panier -->
    <section class="panier-header">
      <h1>🛒 Votre Panier</h1>
      <p class="panier-subtitle">Vérifiez vos articles avant de passer commande</p>
    </section>

    <div class="panier-layout">
      <!-- Liste des articles -->
      <section class="panier-articles">
        <div class="articles-header">
          <h2>Articles sélectionnés</h2>
          <button id="btnViderPanier" class="btn-ghost btn-small">🗑️ Vider le panier</button>
        </div>

        <div id="panierItems" class="panier-items">
          <!-- Articles chargés dynamiquement -->
          <?php
          require_once 'db_config.php';
          session_start();
          
          $sous_total = 0;
          $items_count = 0;
          $panier_vide = true;
          
          if(isset($_SESSION['id_client'])) {
              // Utilisateur connecté - panier en base de données
              $id_client = $_SESSION['id_client'];
              $sql = "SELECT p.*, pan.quantite, pan.id_panier, b.nom_boutique
                      FROM panier pan
                      JOIN produits p ON pan.id_produit = p.id_produit
                      JOIN boutiques b ON p.id_boutique = b.id_boutique
                      WHERE pan.id_client = ? AND p.statut = 'disponible'";
              $stmt = $conn->prepare($sql);
              $stmt->bind_param("i", $id_client);
              $stmt->execute();
              $result = $stmt->get_result();
              
              while($row = $result->fetch_assoc()) {
                  $panier_vide = false;
                  $items_count += $row['quantite'];
                  $prix_actuel = $row['en_solde'] && $row['prix_solde'] ? $row['prix_solde'] : $row['prix'];
                  $sous_total_item = $prix_actuel * $row['quantite'];
                  $sous_total += $sous_total_item;
                  
                  echo '<div class="panier-item" data-id="'.$row['id_produit'].'" data-panier-id="'.$row['id_panier'].'">';
                  echo '  <div class="item-image">';
                  echo '    <img src="'.htmlspecialchars($row['image_principale']).'" alt="'.htmlspecialchars($row['nom_produit']).'">';
                  echo '  </div>';
                  echo '  <div class="item-details">';
                  echo '    <h3>'.htmlspecialchars($row['nom_produit']).'</h3>';
                  echo '    <p class="item-boutique">Boutique: '.htmlspecialchars($row['nom_boutique']).'</p>';
                  echo '    <div class="item-actions">';
                  echo '      <button class="btn-quantity minus" onclick="updateQuantity('.$row['id_produit'].', -1)">-</button>';
                  echo '      <span class="item-quantity">'.$row['quantite'].'</span>';
                  echo '      <button class="btn-quantity plus" onclick="updateQuantity('.$row['id_produit'].', 1)">+</button>';
                  echo '      <button class="btn-remove" onclick="removeFromCart('.$row['id_produit'].')">🗑️ Supprimer</button>';
                  echo '    </div>';
                  echo '  </div>';
                  echo '  <div class="item-price">';
                  echo '    <span class="price-current">'.number_format($prix_actuel, 0, ',', ' ').' Ar</span>';
                  if($row['en_solde'] && $row['prix_solde']) {
                      echo '    <span class="price-old">'.number_format($row['prix'], 0, ',', ' ').' Ar</span>';
                  }
                  echo '    <span class="price-total">'.number_format($sous_total_item, 0, ',', ' ').' Ar</span>';
                  echo '  </div>';
                  echo '</div>';
              }
              $stmt->close();
          } elseif(isset($_SESSION['panier']) && !empty($_SESSION['panier'])) {
              // Utilisateur non connecté - panier en session
              foreach($_SESSION['panier'] as $id_produit => $item) {
                  $sql = "SELECT p.*, b.nom_boutique FROM produits p 
                          JOIN boutiques b ON p.id_boutique = b.id_boutique
                          WHERE p.id_produit = ? AND p.statut = 'disponible'";
                  $stmt = $conn->prepare($sql);
                  $stmt->bind_param("i", $id_produit);
                  $stmt->execute();
                  $result = $stmt->get_result();
                  
                  if($row = $result->fetch_assoc()) {
                      $panier_vide = false;
                      $items_count += $item['quantite'];
                      $prix_actuel = $row['en_solde'] && $row['prix_solde'] ? $row['prix_solde'] : $row['prix'];
                      $sous_total_item = $prix_actuel * $item['quantite'];
                      $sous_total += $sous_total_item;
                      
                      echo '<div class="panier-item" data-id="'.$row['id_produit'].'">';
                      echo '  <div class="item-image">';
                      echo '    <img src="'.htmlspecialchars($row['image_principale']).'" alt="'.htmlspecialchars($row['nom_produit']).'">';
                      echo '  </div>';
                      echo '  <div class="item-details">';
                      echo '    <h3>'.htmlspecialchars($row['nom_produit']).'</h3>';
                      echo '    <p class="item-boutique">Boutique: '.htmlspecialchars($row['nom_boutique']).'</p>';
                      echo '    <div class="item-actions">';
                      echo '      <button class="btn-quantity minus" onclick="updateQuantity('.$row['id_produit'].', -1)">-</button>';
                      echo '      <span class="item-quantity">'.$item['quantite'].'</span>';
                      echo '      <button class="btn-quantity plus" onclick="updateQuantity('.$row['id_produit'].', 1)">+</button>';
                      echo '      <button class="btn-remove" onclick="removeFromCart('.$row['id_produit'].')">🗑️ Supprimer</button>';
                      echo '    </div>';
                      echo '  </div>';
                      echo '  <div class="item-price">';
                      echo '    <span class="price-current">'.number_format($prix_actuel, 0, ',', ' ').' Ar</span>';
                      if($row['en_solde'] && $row['prix_solde']) {
                          echo '    <span class="price-old">'.number_format($row['prix'], 0, ',', ' ').' Ar</span>';
                      }
                      echo '    <span class="price-total">'.number_format($sous_total_item, 0, ',', ' ').' Ar</span>';
                      echo '  </div>';
                      echo '</div>';
                  }
                  $stmt->close();
              }
          }
          
          // Calcul des frais de livraison (par défaut standard)
          $frais_livraison = 5000;
          $remise = 0;
          $total_general = $sous_total + $frais_livraison - $remise;
          
          $_SESSION['panier_total'] = $sous_total;
          $_SESSION['panier_items'] = $items_count;
          
          $conn->close();
          ?>
        </div>

        <div id="panierVide" class="panier-vide" <?php echo $panier_vide ? '' : 'hidden'; ?>>
          <div class="empty-state">
            <h3>Votre panier est vide</h3>
            <p>Ajoutez des produits depuis nos boutiques pour commencer vos achats.</p>
            <a href="bout.php" class="btn-primary">Découvrir les boutiques</a>
          </div>
        </div>
      </section>

      <!-- Récapitulatif de commande -->
      <aside class="panier-resume">
        <div class="resume-card">
          <h3>Récapitulatif</h3>
          
          <div class="resume-lignes">
            <div class="resume-ligne">
              <span>Sous-total</span>
              <span id="sousTotal"><?php echo number_format($sous_total, 0, ',', ' '); ?> Ar</span>
            </div>
            <div class="resume-ligne">
              <span>Livraison</span>
              <span id="livraison"><?php echo number_format($frais_livraison, 0, ',', ' '); ?> Ar</span>
            </div>
            <div class="resume-ligne">
              <span>Remise</span>
              <span id="remise">-<?php echo number_format($remise, 0, ',', ' '); ?> Ar</span>
            </div>
            <div class="resume-ligne total">
              <strong>Total</strong>
              <strong id="totalGeneral"><?php echo number_format($total_general, 0, ',', ' '); ?> Ar</strong>
            </div>
          </div>

          <div class="code-promo">
            <input type="text" id="inputCodePromo" placeholder="Code promo">
            <button id="btnAppliquerCode" class="btn-ghost">Appliquer</button>
          </div>

          <button id="btnCommander" class="btn-primary btn-large" <?php echo $panier_vide ? 'disabled' : ''; ?>>
            🚀 Passer la commande
          </button>

          <div class="securite-info">
            <p>🔒 Paiement sécurisé • Livraison rapide • Support 24/7</p>
          </div>
        </div>

        <!-- Informations de livraison -->
        <div class="livraison-info">
          <h4>🚚 Options de livraison</h4>
          <div class="livraison-options">
            <label class="livraison-option">
              <input type="radio" name="livraison" value="standard" checked onchange="updateDelivery(5000)">
              <span>Livraison standard - 5,000 Ar (3-5 jours)</span>
            </label>
            <label class="livraison-option">
              <input type="radio" name="livraison" value="express" onchange="updateDelivery(10000)">
              <span>Livraison express - 10,000 Ar (24h)</span>
            </label>
            <label class="livraison-option">
              <input type="radio" name="livraison" value="retrait" onchange="updateDelivery(0)">
              <span>Retrait en boutique - Gratuit</span>
            </label>
          </div>
        </div>
      </aside>
    </div>
  </div>
</main>

<!-- SECTION BOUTIQUES SUGGÉRÉES -->
<section class="suggestions-section container">
  <h2>💡 Vous aimerez peut-être</h2>
  <div id="suggestionsProduits" class="liste-produits">
    <!-- Produits suggérés -->
    <?php
    require_once 'db_config.php';
    
    // Récupérer 4 produits populaires
    $sql = "SELECT p.*, b.nom_boutique, b.logo_url 
            FROM produits p 
            JOIN boutiques b ON p.id_boutique = b.id_boutique
            WHERE p.statut = 'disponible' AND p.quantite_stock > 0
            ORDER BY p.ventes_count DESC, p.date_publication DESC 
            LIMIT 4";
    
    $result = $conn->query($sql);
    
    if($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $prix_actuel = $row['en_solde'] && $row['prix_solde'] ? $row['prix_solde'] : $row['prix'];
            $pourcentage_reduction = $row['en_solde'] && $row['prix_solde'] ? round((($row['prix'] - $row['prix_solde']) / $row['prix']) * 100) : 0;
            
            echo '<div class="produit-card">';
            echo '  <div class="produit-image">';
            echo '    <img src="'.htmlspecialchars($row['image_principale']).'" alt="'.htmlspecialchars($row['nom_produit']).'">';
            if($row['en_solde'] && $row['prix_solde']) {
                echo '    <span class="badge-solde">-'.$pourcentage_reduction.'%</span>';
            }
            echo '    <button class="btn-ajouter-panier" onclick="addToCart('.$row['id_produit'].')">+</button>';
            echo '  </div>';
            echo '  <div class="produit-info">';
            echo '    <h3>'.htmlspecialchars($row['nom_produit']).'</h3>';
            echo '    <p class="produit-boutique">'.htmlspecialchars($row['nom_boutique']).'</p>';
            echo '    <div class="produit-prix">';
            echo '      <span class="prix-actuel">'.number_format($prix_actuel, 0, ',', ' ').' Ar</span>';
            if($row['en_solde'] && $row['prix_solde']) {
                echo '      <span class="prix-original">'.number_format($row['prix'], 0, ',', ' ').' Ar</span>';
            }
            echo '    </div>';
            echo '  </div>';
            echo '</div>';
        }
    } else {
        echo '<p>Aucun produit suggéré pour le moment.</p>';
    }
    
    $conn->close();
    ?>
  </div>
</section>

<!-- FOOTER -->
<footer class="site-footer">
  <div class="container">
    <p>© <span id="year"></span> E-Comores — Marché naturel des Comores</p>
  </div>
</footer>

<script src="../js/panier.js"></script>
<script src="../js/header.js"></script>
<script>
// Variables globales
let sousTotal = <?php echo $sous_total; ?>;
let livraison = <?php echo $frais_livraison; ?>;
let remise = <?php echo $remise; ?>;
let totalGeneral = <?php echo $total_general; ?>;

function updateDelivery(price) {
    livraison = price;
    updateTotals();
}

function updateTotals() {
    totalGeneral = sousTotal + livraison - remise;
    
    document.getElementById('sousTotal').textContent = formatCurrency(sousTotal);
    document.getElementById('livraison').textContent = formatCurrency(livraison);
    document.getElementById('remise').textContent = '-' + formatCurrency(remise);
    document.getElementById('totalGeneral').textContent = formatCurrency(totalGeneral);
}

function formatCurrency(amount) {
    return amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' Ar';
}

function addToCart(productId) {
    fetch('ajax/add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'id_produit=' + productId + '&quantite=1'
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            alert('Produit ajouté au panier !');
            location.reload();
        } else {
            alert('Erreur: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Une erreur est survenue');
    });
}

function updateQuantity(productId, change) {
    fetch('ajax/update_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'id_produit=' + productId + '&change=' + change
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            location.reload();
        } else {
            alert('Erreur: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Une erreur est survenue');
    });
}

function removeFromCart(productId) {
    if(confirm('Êtes-vous sûr de vouloir retirer ce produit du panier ?')) {
        fetch('ajax/remove_from_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'id_produit=' + productId
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                location.reload();
            } else {
                alert('Erreur: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Une erreur est survenue');
        });
    }
}

// Gestion du code promo
document.getElementById('btnAppliquerCode').addEventListener('click', function() {
    const code = document.getElementById('inputCodePromo').value.trim();
    
    if(!code) {
        alert('Veuillez entrer un code promo');
        return;
    }
    
    fetch('ajax/apply_promo.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'code=' + encodeURIComponent(code) + '&montant=' + sousTotal
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            remise = data.remise;
            alert('Code promo appliqué ! Remise: ' + formatCurrency(data.remise));
            updateTotals();
        } else {
            alert('Erreur: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Une erreur est survenue');
    });
});

// Vider le panier
document.getElementById('btnViderPanier').addEventListener('click', function() {
    if(confirm('Êtes-vous sûr de vouloir vider complètement votre panier ?')) {
        fetch('ajax/clear_cart.php', {
            method: 'POST'
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                alert('Panier vidé !');
                location.reload();
            } else {
                alert('Erreur: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Une erreur est survenue');
        });
    }
});

// Passer commande
document.getElementById('btnCommander').addEventListener('click', function() {
    window.location.href = 'checkout.php';
});

// Mettre à jour l'année du footer
document.getElementById('year').textContent = new Date().getFullYear();
</script>
</body>
</html>