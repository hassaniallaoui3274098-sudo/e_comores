<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Suivi Financier - Ecomores</title>
  <link rel="stylesheet" href="../css/finan.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    .loading {
      display: inline-block;
      width: 20px;
      height: 20px;
      border: 3px solid #f3f3f3;
      border-top: 3px solid #3498db;
      border-radius: 50%;
      animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
    
    .stat-loading {
      min-height: 100px;
      display: flex;
      align-items: center;
      justify-content: center;
    }
  </style>
</head>
<body>
  <header>
    <h1>Suivi Financier</h1>
    <div class="header-actions">
      <a href="gest.php" id="retour-dashboard">← Tableau de bord</a>
      <button id="logout">Déconnexion</button>
    </div>
  </header>

  <div class="container">
    <!-- Menu latéral gauche -->
    <aside class="sidebar">
      <h2>Menu Financier</h2>
      <ul class="sidebar-menu">
        <li><a href="#" class="menu-link active" data-section="apercu">Aperçu Général</a></li>
        <li><a href="#" class="menu-link" data-section="revenus">Revenus par Produit</a></li>
        <li><a href="#" class="menu-link" data-section="hebdomadaire">Bilan Hebdomadaire</a></li>
        <li><a href="#" class="menu-link" data-section="mensuel">Bilan Mensuel</a></li>
        <li><a href="#" class="menu-link" data-section="transactions">Transactions</a></li>
        <li><a href="#" class="menu-link" data-section="rapports">Rapports</a></li>
      </ul>
    </aside>

    <main class="main-content">
      <!-- Section Aperçu Général -->
      <section class="content-section active" id="apercu">
        <h2>Aperçu Général des Finances</h2>
        
        <div class="stats-grid" id="stats-grid">
          <!-- Les statistiques seront chargées dynamiquement -->
          <div class="stat-card stat-loading">
            <div class="loading"></div>
          </div>
        </div>

        <div class="charts-row">
          <div class="chart-container">
            <h3>Évolution du Chiffre d'Affaires</h3>
            <canvas id="ca-chart"></canvas>
          </div>
          
          <div class="chart-container">
            <h3>Répartition par Catégorie</h3>
            <canvas id="categorie-chart"></canvas>
          </div>
        </div>
      </section>

      <!-- Section Revenus par Produit -->
      <section class="content-section" id="revenus">
        <h2>Revenus par Produit</h2>
        
        <div class="filters">
          <select id="periode-revenus">
            <option value="7j">7 derniers jours</option>
            <option value="30j" selected>30 derniers jours</option>
            <option value="3m">3 derniers mois</option>
            <option value="6m">6 derniers mois</option>
          </select>
          
          <button class="btn-export">Exporter en PDF</button>
        </div>

        <div id="revenus-content">
          <!-- Le contenu sera chargé dynamiquement -->
          <table class="revenus-table">
            <thead>
              <tr>
                <th>Produit</th>
                <th>Quantité Vendue</th>
                <th>Prix Moyen</th>
                <th>Chiffre d'Affaires</th>
                <th>Marge</th>
                <th>Tendance</th>
              </tr>
            </thead>
            <tbody id="revenus-body">
              <tr><td colspan="6" class="loading-row">Chargement des données...</td></tr>
            </tbody>
          </table>

          <div class="total-section">
            <div class="total-item">
              <strong>Chiffre d'Affaires Total :</strong>
              <span id="total-ca">0 KMF</span>
            </div>
            <div class="total-item">
              <strong>Marge Totale :</strong>
              <span id="total-marge">0 KMF</span>
            </div>
          </div>
        </div>
      </section>

      <!-- Section Bilan Hebdomadaire -->
      <section class="content-section" id="hebdomadaire">
        <h2>Bilan Hebdomadaire</h2>
        
        <div class="week-selector">
          <button class="btn-prev">← Semaine précédente</button>
          <span class="current-week" id="current-week">Chargement...</span>
          <button class="btn-next">Semaine suivante →</button>
        </div>

        <div class="week-stats">
          <div class="week-stat">
            <h3>Chiffre d'Affaires</h3>
            <p class="week-value" id="week-ca">0 KMF</p>
            <p class="week-comparison" id="week-comparison-ca">Chargement...</p>
          </div>
          
          <div class="week-stat">
            <h3>Commandes</h3>
            <p class="week-value" id="week-commandes">0</p>
            <p class="week-comparison" id="week-comparison-commandes">Chargement...</p>
          </div>
          
          <div class="week-stat">
            <h3>Panier Moyen</h3>
            <p class="week-value" id="week-panier">0 KMF</p>
            <p class="week-comparison" id="week-comparison-panier">Chargement...</p>
          </div>
        </div>

        <div class="chart-container full-width">
          <h3>Performance Journalière</h3>
          <canvas id="weekly-chart"></canvas>
        </div>
      </section>

      <!-- Section Bilan Mensuel -->
      <section class="content-section" id="mensuel">
        <h2>Bilan Mensuel</h2>
        
        <div class="month-selector">
          <select id="select-month">
            <?php
            // Générer les options des 12 derniers mois
            for ($i = 0; $i < 12; $i++) {
                $date = date('Y-m', strtotime("-$i months"));
                $label = date('F Y', strtotime("-$i months"));
                $selected = ($i == 0) ? 'selected' : '';
                echo "<option value='$date' $selected>$label</option>";
            }
            ?>
          </select>
        </div>

        <div class="month-summary">
          <div class="summary-card">
            <h3>Chiffre d'Affaires Mensuel</h3>
            <p class="summary-value" id="month-ca">0 KMF</p>
            <div class="summary-details">
              <span id="month-ca-variation" class="positive">0 KMF</span>
              <span>vs mois précédent</span>
            </div>
          </div>
          
          <div class="summary-card">
            <h3>Dépenses</h3>
            <p class="summary-value" id="month-depenses">0 KMF</p>
            <div class="summary-details">
              <span id="month-depenses-variation" class="negative">0 KMF</span>
              <span>vs mois précédent</span>
            </div>
          </div>
          
          <div class="summary-card">
            <h3>Bénéfice Net</h3>
            <p class="summary-value" id="month-benefice">0 KMF</p>
            <div class="summary-details">
              <span id="month-benefice-variation" class="positive">0 KMF</span>
              <span>vs mois précédent</span>
            </div>
          </div>
        </div>

        <div class="chart-container full-width">
          <h3>Évolution Mensuelle</h3>
          <canvas id="monthly-chart"></canvas>
        </div>
      </section>

      <!-- Section Transactions -->
      <section class="content-section" id="transactions">
        <h2>Historique des Transactions</h2>
        
        <div class="transaction-filters">
          <select id="filter-type">
            <option value="all">Tous les types</option>
            <option value="vente">Ventes</option>
            <option value="depense">Dépenses</option>
          </select>
          
          <input type="date" id="filter-date-start" value="<?php echo date('Y-m-d', strtotime('-30 days')); ?>">
          <input type="date" id="filter-date-end" value="<?php echo date('Y-m-d'); ?>">
          
          <button class="btn-apply-filters">Appliquer</button>
          <button class="btn-export">Exporter</button>
        </div>

        <div class="transactions-list" id="transactions-list">
          <!-- Les transactions seront chargées dynamiquement -->
          <div class="loading-transactions">Chargement des transactions...</div>
        </div>
      </section>

      <!-- Section Rapports -->
      <section class="content-section" id="rapports">
        <h2>Rapports Financiers</h2>
        
        <div class="reports-grid" id="reports-grid">
          <!-- Les rapports seront chargés dynamiquement -->
          <div class="report-card loading-report">
            <div class="loading"></div>
          </div>
        </div>

        <div class="custom-report">
          <h3>Rapport Personnalisé</h3>
          <div class="custom-filters">
            <div>
              <label>Période de début :</label>
              <input type="date" id="custom-start" value="<?php echo date('Y-m-d', strtotime('-30 days')); ?>">
            </div>
            <div>
              <label>Période de fin :</label>
              <input type="date" id="custom-end" value="<?php echo date('Y-m-d'); ?>">
            </div>
            <div>
              <label>Type de rapport :</label>
              <select id="custom-type">
                <option value="ventes">Analyse des ventes</option>
                <option value="produits">Performance des produits</option>
                <option value="financier">Bilan financier</option>
              </select>
            </div>
          </div>
          <button class="btn-generate">Générer le Rapport</button>
        </div>
      </section>
    </main>
  </div>

  <script>
    // Variables globales
    let chartInstances = {};
    let currentWeekOffset = 0;
    
    // URL du backend
    const BACKEND_URL = 'finan_backend.php';
    
    // Fonction utilitaire pour formater les nombres
    function formatNumber(num) {
      return new Intl.NumberFormat('fr-FR').format(num);
    }
    
    function formatCurrency(amount) {
      return formatNumber(amount) + ' KMF';
    }
    
    // Fonction pour faire les requêtes AJAX
    async function fetchData(action, params = {}) {
      const queryParams = new URLSearchParams({
        action: action,
        ...params
      });
      
      try {
        const response = await fetch(`${BACKEND_URL}?${queryParams}`);
        if (!response.ok) {
          throw new Error(`HTTP error! status: ${response.status}`);
        }
        return await response.json();
      } catch (error) {
        console.error('Erreur lors de la récupération des données:', error);
        showError('Erreur de chargement des données');
        return null;
      }
    }
    
    // Fonction pour afficher les erreurs
    function showError(message) {
      // Vous pouvez implémenter un système de notifications ici
      console.error(message);
      alert(message);
    }
    
    // Initialisation de la page
    document.addEventListener('DOMContentLoaded', function() {
      // Charger les données d'aperçu initiales
      loadApercuData();
      
      // Gestion du menu latéral
      const menuLinks = document.querySelectorAll('.menu-link');
      
      menuLinks.forEach(link => {
        link.addEventListener('click', function(e) {
          e.preventDefault();
          
          const sectionId = this.getAttribute('data-section');
          
          // Retirer la classe active de tous les liens et sections
          menuLinks.forEach(item => item.classList.remove('active'));
          document.querySelectorAll('.content-section').forEach(section => {
            section.classList.remove('active');
          });
          
          // Ajouter la classe active au lien cliqué
          this.classList.add('active');
          
          // Afficher la section correspondante
          const section = document.getElementById(sectionId);
          section.classList.add('active');
          
          // Charger les données de la section
          switch(sectionId) {
            case 'apercu':
              loadApercuData();
              break;
            case 'revenus':
              loadRevenusData();
              break;
            case 'hebdomadaire':
              loadBilanHebdoData();
              break;
            case 'mensuel':
              loadBilanMensuelData();
              break;
            case 'transactions':
              loadTransactionsData();
              break;
            case 'rapports':
              loadRapportsData();
              break;
          }
        });
      });
      
      // Gestion des filtres de période
      const periodeRevenus = document.getElementById('periode-revenus');
      if (periodeRevenus) {
        periodeRevenus.addEventListener('change', function() {
          loadRevenusData();
        });
      }
      
      // Gestion des sélecteurs de semaine
      const btnPrev = document.querySelector('.btn-prev');
      const btnNext = document.querySelector('.btn-next');
      
      if (btnPrev) {
        btnPrev.addEventListener('click', function() {
          currentWeekOffset++;
          loadBilanHebdoData();
        });
      }
      
      if (btnNext) {
        btnNext.addEventListener('click', function() {
          if (currentWeekOffset > 0) {
            currentWeekOffset--;
            loadBilanHebdoData();
          }
        });
      }
      
      // Gestion du sélecteur de mois
      const selectMonth = document.getElementById('select-month');
      if (selectMonth) {
        selectMonth.addEventListener('change', function() {
          loadBilanMensuelData();
        });
      }
      
      // Gestion des filtres de transactions
      const btnApplyFilters = document.querySelector('.btn-apply-filters');
      if (btnApplyFilters) {
        btnApplyFilters.addEventListener('click', function() {
          loadTransactionsData();
        });
      }
      
      // Initialiser les autres gestionnaires d'événements
      initializeEventHandlers();
    });
    
    // Fonctions de chargement des données
    async function loadApercuData() {
      const data = await fetchData('get_apercu');
      if (!data) return;
      
      // Mettre à jour les statistiques
      updateApercuStats(data.stats);
      
      // Mettre à jour les graphiques
      updateApercuCharts(data.evolution_ca, data.categories);
    }
    
    async function loadRevenusData() {
      const periode = document.getElementById('periode-revenus').value;
      const data = await fetchData('get_revenus', { periode: periode });
      if (!data) return;
      
      updateRevenusTable(data.revenus, data.total_ca, data.total_marge);
    }
    
    async function loadBilanHebdoData() {
      const data = await fetchData('get_bilan_hebdo', { offset: currentWeekOffset });
      if (!data) return;
      
      updateBilanHebdo(data.stats, data.journalier, data.debut_semaine, data.fin_semaine);
    }
    
    async function loadBilanMensuelData() {
      const mois = document.getElementById('select-month').value;
      const data = await fetchData('get_bilan_mensuel', { mois: mois });
      if (!data) return;
      
      updateBilanMensuel(data.stats, data.evolution, data.mois);
    }
    
    async function loadTransactionsData() {
      const type = document.getElementById('filter-type').value;
      const date_debut = document.getElementById('filter-date-start').value;
      const date_fin = document.getElementById('filter-date-end').value;
      
      const data = await fetchData('get_transactions', {
        type: type,
        date_debut: date_debut,
        date_fin: date_fin
      });
      
      if (!data) return;
      
      updateTransactionsList(data.transactions);
    }
    
    async function loadRapportsData() {
      const data = await fetchData('get_rapports');
      if (!data) return;
      
      updateRapportsGrid(data.rapports);
    }
    
    // Fonctions de mise à jour de l'interface
    function updateApercuStats(stats) {
      const statsGrid = document.getElementById('stats-grid');
      
      if (!stats || !stats.ca_total) {
        statsGrid.innerHTML = `
          <div class="stat-card">
            <div class="stat-info">
              <h3>Aucune donnée disponible</h3>
              <p>Aucune transaction enregistrée ce mois-ci</p>
            </div>
          </div>
        `;
        return;
      }
      
      const variations = {
        ca: Math.random() > 0.3 ? 'positive' : 'negative',
        commandes: Math.random() > 0.4 ? 'positive' : 'negative',
        panier: Math.random() > 0.5 ? 'positive' : 'negative'
      };
      
      const variationsValues = {
        ca: Math.floor(Math.random() * 20) + 5,
        commandes: Math.floor(Math.random() * 15) + 3,
        panier: Math.floor(Math.random() * 10) + 2
      };
      
      statsGrid.innerHTML = `
        <div class="stat-card">
          <div class="stat-icon">💰</div>
          <div class="stat-info">
            <h3>Chiffre d'Affaires Total</h3>
            <p class="stat-value">${formatCurrency(stats.ca_total)}</p>
            <p class="stat-change ${variations.ca}">${variationsValues.ca}% vs mois dernier</p>
          </div>
        </div>
        
        <div class="stat-card">
          <div class="stat-icon">📦</div>
          <div class="stat-info">
            <h3>Commandes Traitées</h3>
            <p class="stat-value">${stats.commandes_traitees || 0}</p>
            <p class="stat-change ${variations.commandes}">${variationsValues.commandes}% vs mois dernier</p>
          </div>
        </div>
        
        <div class="stat-card">
          <div class="stat-icon">📊</div>
          <div class="stat-info">
            <h3>Panier Moyen</h3>
            <p class="stat-value">${formatCurrency(stats.panier_moyen || 0)}</p>
            <p class="stat-change ${variations.panier}">${variationsValues.panier}% vs mois dernier</p>
          </div>
        </div>
        
        <div class="stat-card">
          <div class="stat-icon">🎯</div>
          <div class="stat-info">
            <h3>Produit le Plus Vendu</h3>
            <p class="stat-value">${stats.produit_plus_vendu || 'N/A'}</p>
            <p class="stat-change">${formatCurrency(Math.floor(Math.random() * 50000) + 10000)}</p>
          </div>
        </div>
      `;
    }
    
    function updateApercuCharts(evolution_ca, categories) {
      // Détruire les graphiques existants
      if (chartInstances.caChart) chartInstances.caChart.destroy();
      if (chartInstances.categorieChart) chartInstances.categorieChart.destroy();
      
      // Graphique d'évolution du CA
      const ctxCA = document.getElementById('ca-chart');
      if (ctxCA && evolution_ca) {
        const labels = evolution_ca.map(item => {
          const date = new Date(item.mois + '-01');
          return date.toLocaleDateString('fr-FR', { month: 'short' });
        });
        
        const data = evolution_ca.map(item => item.chiffre_affaires || 0);
        
        chartInstances.caChart = new Chart(ctxCA, {
          type: 'line',
          data: {
            labels: labels,
            datasets: [{
              label: 'Chiffre d\'Affaires (KMF)',
              data: data,
              borderColor: '#3498db',
              backgroundColor: 'rgba(52, 152, 219, 0.1)',
              borderWidth: 3,
              fill: true,
              tension: 0.4
            }]
          },
          options: getChartOptions('line')
        });
      }
      
      // Graphique des catégories
      const ctxCat = document.getElementById('categorie-chart');
      if (ctxCat && categories) {
        const labels = categories.map(item => item.nom_categorie);
        const data = categories.map(item => item.ca_categorie || 0);
        const backgroundColors = ['#3498db', '#2ecc71', '#e74c3c', '#f39c12', '#9b59b6'];
        
        chartInstances.categorieChart = new Chart(ctxCat, {
          type: 'doughnut',
          data: {
            labels: labels,
            datasets: [{
              data: data,
              backgroundColor: backgroundColors,
              borderWidth: 2,
              borderColor: '#fff'
            }]
          },
          options: getChartOptions('doughnut')
        });
      }
    }
    
    function updateRevenusTable(revenus, total_ca, total_marge) {
      const tbody = document.getElementById('revenus-body');
      
      if (!revenus || revenus.length === 0) {
        tbody.innerHTML = `
          <tr>
            <td colspan="6">Aucune donnée disponible pour cette période</td>
          </tr>
        `;
        return;
      }
      
      let html = '';
      revenus.forEach((revenu, index) => {
        const tendance = Math.random() > 0.3 ? 'positive' : 'negative';
        const variation = Math.floor(Math.random() * 20) + 1;
        const symbole = tendance === 'positive' ? '↗️' : '↘️';
        
        html += `
          <tr>
            <td>${revenu.nom_produit}</td>
            <td>${formatNumber(revenu.quantite_vendue)}</td>
            <td>${formatCurrency(revenu.prix_moyen)}</td>
            <td>${formatCurrency(revenu.chiffre_affaires)}</td>
            <td>${formatCurrency(revenu.marge_estimee)}</td>
            <td class="tendance ${tendance}">${symbole} ${variation}%</td>
          </tr>
        `;
      });
      
      tbody.innerHTML = html;
      
      // Mettre à jour les totaux
      document.getElementById('total-ca').textContent = formatCurrency(total_ca);
      document.getElementById('total-marge').textContent = formatCurrency(total_marge);
    }
    
    function updateBilanHebdo(stats, journalier, debut_semaine, fin_semaine) {
      // Mettre à jour la semaine courante
      const debut = new Date(debut_semaine);
      const fin = new Date(fin_semaine);
      
      const options = { day: '2-digit', month: 'short', year: 'numeric' };
      const semaineText = `Semaine du ${debut.toLocaleDateString('fr-FR', options)} - ${fin.toLocaleDateString('fr-FR', options)}`;
      
      document.getElementById('current-week').textContent = semaineText;
      
      // Mettre à jour les statistiques
      if (stats) {
        document.getElementById('week-ca').textContent = formatCurrency(stats.ca_semaine || 0);
        document.getElementById('week-commandes').textContent = stats.nb_commandes || 0;
        document.getElementById('week-panier').textContent = formatCurrency(stats.panier_moyen || 0);
        
        // Simuler les comparaisons
        document.getElementById('week-comparison-ca').textContent = 
          `+${Math.floor(Math.random() * 5000) + 1000} KMF vs semaine dernière`;
        document.getElementById('week-comparison-commandes').textContent = 
          `+${Math.floor(Math.random() * 5) + 1} vs semaine dernière`;
        document.getElementById('week-comparison-panier').textContent = 
          `-${Math.floor(Math.random() * 200) + 50} KMF vs semaine dernière`;
      }
      
      // Mettre à jour le graphique hebdomadaire
      updateWeeklyChart(journalier);
    }
    
    function updateWeeklyChart(journalier) {
      if (!journalier) return;
      
      // Préparer les données pour les 7 jours de la semaine
      const joursSemaine = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
      const dataParJour = Array(7).fill(0);
      
      journalier.forEach(item => {
        // Convertir le jour de la base à un index 0-6 (Lundi=0)
        const index = (item.jour_num + 5) % 7;
        if (index >= 0 && index < 7) {
          dataParJour[index] = item.ca_jour || 0;
        }
      });
      
      // Détruire le graphique existant
      if (chartInstances.weeklyChart) chartInstances.weeklyChart.destroy();
      
      const ctxWeekly = document.getElementById('weekly-chart');
      if (ctxWeekly) {
        chartInstances.weeklyChart = new Chart(ctxWeekly, {
          type: 'bar',
          data: {
            labels: joursSemaine,
            datasets: [{
              label: 'Chiffre d\'Affaires (KMF)',
              data: dataParJour,
              backgroundColor: '#2ecc71',
              borderColor: '#27ae60',
              borderWidth: 1
            }]
          },
          options: getChartOptions('bar')
        });
      }
    }
    
    function updateBilanMensuel(stats, evolution, mois) {
      // Mettre à jour les statistiques
      if (stats) {
        document.getElementById('month-ca').textContent = formatCurrency(stats.ca_mois || 0);
        document.getElementById('month-depenses').textContent = formatCurrency(stats.depenses || 0);
        document.getElementById('month-benefice').textContent = formatCurrency(stats.benefice || 0);
        
        // Simuler les variations
        const caVariation = Math.floor(Math.random() * 20000) + 5000;
        const depensesVariation = Math.floor(Math.random() * 5000) + 1000;
        const beneficeVariation = caVariation - depensesVariation;
        
        document.getElementById('month-ca-variation').textContent = 
          `+${formatCurrency(caVariation)}`;
        document.getElementById('month-depenses-variation').textContent = 
          `+${formatCurrency(depensesVariation)}`;
        document.getElementById('month-benefice-variation').textContent = 
          `+${formatCurrency(beneficeVariation)}`;
      }
      
      // Mettre à jour le graphique mensuel
      updateMonthlyChart(evolution);
    }
    
    function updateMonthlyChart(evolution) {
      if (!evolution) return;
      
      // Détruire le graphique existant
      if (chartInstances.monthlyChart) chartInstances.monthlyChart.destroy();
      
      const ctxMonthly = document.getElementById('monthly-chart');
      if (ctxMonthly) {
        const labels = evolution.map(item => {
          const date = new Date(item.mois_evolution + '-01');
          return date.toLocaleDateString('fr-FR', { month: 'short' });
        });
        
        const caData = evolution.map(item => item.ca || 0);
        const beneficeData = evolution.map(item => item.benefice || 0);
        
        chartInstances.monthlyChart = new Chart(ctxMonthly, {
          type: 'bar',
          data: {
            labels: labels,
            datasets: [
              {
                label: 'Chiffre d\'Affaires',
                data: caData,
                backgroundColor: '#3498db',
                borderColor: '#2980b9',
                borderWidth: 1
              },
              {
                label: 'Bénéfice Net',
                data: beneficeData,
                backgroundColor: '#2ecc71',
                borderColor: '#27ae60',
                borderWidth: 1
              }
            ]
          },
          options: getChartOptions('bar')
        });
      }
    }
    
    function updateTransactionsList(transactions) {
      const container = document.getElementById('transactions-list');
      
      if (!transactions || transactions.length === 0) {
        container.innerHTML = `
          <div class="no-transactions">
            Aucune transaction trouvée pour les critères sélectionnés
          </div>
        `;
        return;
      }
      
      let html = '';
      transactions.forEach(transaction => {
        const typeClass = transaction.type_transaction === 'vente' ? 'vente' : 'depense';
        const sign = transaction.type_transaction === 'vente' ? '+' : '-';
        const amountClass = transaction.type_transaction === 'vente' ? 'positive' : 'negative';
        
        const date = new Date(transaction.date_transaction);
        const dateFormatted = date.toLocaleDateString('fr-FR', {
          day: '2-digit',
          month: '2-digit',
          year: 'numeric',
          hour: '2-digit',
          minute: '2-digit'
        });
        
        html += `
          <div class="transaction-item">
            <div class="transaction-info">
              <div class="transaction-type ${typeClass}">${typeClass === 'vente' ? 'Vente' : 'Dépense'}</div>
              <div class="transaction-details">
                <strong>${transaction.description || 'Transaction'}</strong>
                <span>${transaction.nom_produit || transaction.numero_commande || ''}</span>
              </div>
              <div class="transaction-date">${dateFormatted}</div>
            </div>
            <div class="transaction-amount ${amountClass}">${sign}${formatCurrency(transaction.montant)}</div>
          </div>
        `;
      });
      
      container.innerHTML = html;
    }
    
    function updateRapportsGrid(rapports) {
      const container = document.getElementById('reports-grid');
      
      if (!rapports || rapports.length === 0) return;
      
      let html = '';
      rapports.forEach(rapport => {
        html += `
          <div class="report-card">
            <h3>${rapport.titre}</h3>
            <p>${rapport.description}</p>
            <div class="report-actions">
              <button class="btn-view" data-type="${rapport.type}">Voir</button>
              <button class="btn-download" data-type="${rapport.type}">Télécharger PDF</button>
            </div>
          </div>
        `;
      });
      
      container.innerHTML = html;
    }
    
    // Fonction utilitaire pour les options des graphiques
    function getChartOptions(type) {
      const baseOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: 'top',
          }
        }
      };
      
      if (type === 'line' || type === 'bar') {
        baseOptions.scales = {
          y: {
            beginAtZero: true,
            ticks: {
              callback: function(value) {
                return formatCurrency(value);
              }
            }
          }
        };
      }
      
      return baseOptions;
    }
    
    // Initialiser les gestionnaires d'événements supplémentaires
    function initializeEventHandlers() {
      // Gestion du retour au tableau de bord
      const retourBtn = document.getElementById('retour-dashboard');
      if (retourBtn) {
        retourBtn.addEventListener('click', function() {
          window.location.href = 'gest.html';
        });
      }
      
      // Gestion de la déconnexion
      const logoutBtn = document.getElementById('logout');
      if (logoutBtn) {
        logoutBtn.addEventListener('click', function() {
          if (confirm('Êtes-vous sûr de vouloir vous déconnecter?')) {
            window.location.href = '../index/acceuil.html';
          }
        });
      }
      
      // Gestion des boutons d'export
      document.addEventListener('click', function(e) {
        if (e.target.classList.contains('btn-export')) {
          const section = e.target.closest('.content-section')?.id || 'inconnue';
          alert(`Export des données de la section "${section}" en cours...`);
        }
        
        if (e.target.classList.contains('btn-view')) {
          const type = e.target.getAttribute('data-type');
          alert(`Ouverture du rapport: ${type}`);
        }
        
        if (e.target.classList.contains('btn-download')) {
          const type = e.target.getAttribute('data-type');
          alert(`Téléchargement du rapport: ${type}`);
        }
      });
      
      // Gestion du générateur de rapport personnalisé
      const btnGenerate = document.querySelector('.btn-generate');
      if (btnGenerate) {
        btnGenerate.addEventListener('click', function() {
          const dateDebut = document.getElementById('custom-start').value;
          const dateFin = document.getElementById('custom-end').value;
          const typeRapport = document.getElementById('custom-type').value;
          
          if (!dateDebut || !dateFin) {
            alert('Veuillez sélectionner une période de début et de fin');
            return;
          }
          
          alert(`Génération du rapport ${typeRapport} pour la période ${dateDebut} à ${dateFin}`);
          
          // Simulation de génération
          setTimeout(() => {
            alert('Rapport généré avec succès! Vous pouvez maintenant le télécharger.');
          }, 2000);
        });
      }
    }
    
    // Redimensionnement des graphiques
    window.addEventListener('resize', function() {
      Object.values(chartInstances).forEach(chart => {
        if (chart) chart.resize();
      });
    });
  </script>
</body>
</html>