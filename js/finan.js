// Gestion de la navigation entre les sections
document.addEventListener('DOMContentLoaded', function() {
    // Initialiser les graphiques
    initialiserGraphiques();
    
    // Gestion du menu latéral
    const menuLinks = document.querySelectorAll('.menu-link');
    
    menuLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Récupérer l'ID de la section à afficher
            const sectionId = this.getAttribute('data-section');
            
            // Retirer la classe active de tous les liens et sections
            menuLinks.forEach(item => item.classList.remove('active'));
            document.querySelectorAll('.content-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Ajouter la classe active au lien cliqué
            this.classList.add('active');
            
            // Afficher la section correspondante
            document.getElementById(sectionId).classList.add('active');
            
            // Recalculer les graphiques si nécessaire
            if (sectionId === 'apercu' || sectionId === 'hebdomadaire' || sectionId === 'mensuel') {
                setTimeout(initialiserGraphiques, 100);
            }
        });
    });
    
    // Gestion du retour au tableau de bord
    document.getElementById('retour-dashboard').addEventListener('click', function() {
        window.location.href = 'gest.php';
    });
    
    // Gestion de la déconnexion
    document.getElementById('logout').addEventListener('click', function() {
        if (confirm('Êtes-vous sûr de vouloir vous déconnecter?')) {
            window.location.href = '../index/index.php';
        }
    });
    
    // Gestion des filtres de période
    const periodeRevenus = document.getElementById('periode-revenus');
    if (periodeRevenus) {
        periodeRevenus.addEventListener('change', function() {
            actualiserDonneesRevenus(this.value);
        });
    }
    
    // Gestion des sélecteurs de semaine
    const btnPrev = document.querySelector('.btn-prev');
    const btnNext = document.querySelector('.btn-next');
    
    if (btnPrev) {
        btnPrev.addEventListener('click', function() {
            naviguerSemaine('prev');
        });
    }
    
    if (btnNext) {
        btnNext.addEventListener('click', function() {
            naviguerSemaine('next');
        });
    }
    
    // Gestion du sélecteur de mois
    const selectMonth = document.getElementById('select-month');
    if (selectMonth) {
        selectMonth.addEventListener('change', function() {
            actualiserDonneesMensuelles(this.value);
        });
    }
    
    // Gestion des boutons d'export
    document.querySelectorAll('.btn-export').forEach(button => {
        button.addEventListener('click', function() {
            exporterDonnees(this);
        });
    });
    
    // Gestion des boutons de rapport
    document.querySelectorAll('.btn-view').forEach(button => {
        button.addEventListener('click', function() {
            voirRapport(this);
        });
    });
    
    document.querySelectorAll('.btn-download').forEach(button => {
        button.addEventListener('click', function() {
            telechargerRapport(this);
        });
    });
    
    // Gestion du générateur de rapport personnalisé
    const btnGenerate = document.querySelector('.btn-generate');
    if (btnGenerate) {
        btnGenerate.addEventListener('click', function() {
            genererRapportPersonnalise();
        });
    }
});

// Variables pour stocker les instances de graphiques
let chartInstances = {};

// Fonction pour initialiser tous les graphiques
function initialiserGraphiques() {
    // Détruire les graphiques existants
    Object.values(chartInstances).forEach(chart => {
        if (chart) chart.destroy();
    });
    chartInstances = {};

    // Graphique du chiffre d'affaires (Aperçu)
    const ctxCA = document.getElementById('ca-chart');
    if (ctxCA) {
        chartInstances.caChart = new Chart(ctxCA, {
            type: 'line',
            data: {
                labels: ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun', 'Jul', 'Aoû', 'Sep', 'Oct', 'Nov'],
                datasets: [{
                    label: 'Chiffre d\'Affaires (KMF)',
                    data: [85000, 92000, 78000, 95000, 110000, 105000, 120000, 115000, 125000, 135000, 125400],
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString() + ' KMF';
                            }
                        }
                    }
                }
            }
        });
    }
    
    // Graphique des catégories (Aperçu)
    const ctxCat = document.getElementById('categorie-chart');
    if (ctxCat) {
        chartInstances.categorieChart = new Chart(ctxCat, {
            type: 'doughnut',
            data: {
                labels: ['Œufs & Volailles', 'Légumes Frais', 'Produits Laitiers', 'Miel & Dérivés', 'Autres'],
                datasets: [{
                    data: [35, 25, 20, 15, 5],
                    backgroundColor: [
                        '#3498db',
                        '#2ecc71',
                        '#e74c3c',
                        '#f39c12',
                        '#9b59b6'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
    
    // Graphique hebdomadaire
    const ctxWeekly = document.getElementById('weekly-chart');
    if (ctxWeekly) {
        chartInstances.weeklyChart = new Chart(ctxWeekly, {
            type: 'bar',
            data: {
                labels: ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'],
                datasets: [{
                    label: 'Chiffre d\'Affaires (KMF)',
                    data: [5800, 6200, 7100, 6500, 8200, 9500, 4200],
                    backgroundColor: '#2ecc71',
                    borderColor: '#27ae60',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString() + ' KMF';
                            }
                        }
                    }
                }
            }
        });
    }
    
    // Graphique mensuel
    const ctxMonthly = document.getElementById('monthly-chart');
    if (ctxMonthly) {
        chartInstances.monthlyChart = new Chart(ctxMonthly, {
            type: 'bar',
            data: {
                labels: ['Août', 'Septembre', 'Octobre', 'Novembre'],
                datasets: [
                    {
                        label: 'Chiffre d\'Affaires',
                        data: [115000, 125000, 135000, 125400],
                        backgroundColor: '#3498db',
                        borderColor: '#2980b9',
                        borderWidth: 1
                    },
                    {
                        label: 'Bénéfice Net',
                        data: [69100, 80100, 90100, 80200],
                        backgroundColor: '#2ecc71',
                        borderColor: '#27ae60',
                        borderWidth: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString() + ' KMF';
                            }
                        }
                    }
                }
            }
        });
    }
}

// Fonction pour actualiser les données des revenus
function actualiserDonneesRevenus(periode) {
    console.log('Actualisation des données pour la période:', periode);
    
    // Simuler le chargement de nouvelles données
    const donnees = {
        '7j': {
            labels: ['Œufs Bio', 'Tomates', 'Lait', 'Fromage', 'Miel'],
            quantites: [45, 32, 28, 15, 12],
            chiffreAffaires: [11250, 12800, 16800, 18000, 18000]
        },
        '30j': {
            labels: ['Œufs Bio', 'Tomates', 'Lait', 'Fromage', 'Miel'],
            quantites: [181, 125, 89, 45, 32],
            chiffreAffaires: [45250, 50000, 53400, 54000, 48000]
        },
        '3m': {
            labels: ['Œufs Bio', 'Tomates', 'Lait', 'Fromage', 'Miel', 'Poulet'],
            quantites: [520, 380, 250, 120, 85, 45],
            chiffreAffaires: [130000, 152000, 150000, 144000, 127500, 67500]
        },
        '6m': {
            labels: ['Œufs Bio', 'Tomates', 'Lait', 'Fromage', 'Miel', 'Poulet', 'Légumes'],
            quantites: [1050, 780, 520, 250, 170, 95, 120],
            chiffreAffaires: [262500, 312000, 312000, 300000, 255000, 142500, 48000]
        }
    };
    
    const data = donnees[periode] || donnees['30j'];
    
    // Mettre à jour le tableau
    const tbody = document.querySelector('.revenus-table tbody');
    if (tbody) {
        tbody.innerHTML = '';
        
        data.labels.forEach((produit, index) => {
            const quantite = data.quantites[index];
            const ca = data.chiffreAffaires[index];
            const prixMoyen = Math.round(ca / quantite);
            const marge = Math.round(ca * 0.8); // Simulation de marge
            const tendance = Math.random() > 0.3 ? 'positive' : 'negative';
            const variation = Math.floor(Math.random() * 20) + 1;
            const symbole = tendance === 'positive' ? '↗️' : '↘️';
            
            const row = `
                <tr>
                    <td>${produit}</td>
                    <td>${quantite}</td>
                    <td>${prixMoyen} KMF</td>
                    <td>${ca.toLocaleString()} KMF</td>
                    <td>${marge.toLocaleString()} KMF</td>
                    <td class="tendance ${tendance}">${symbole} ${variation}%</td>
                </tr>
            `;
            tbody.innerHTML += row;
        });
    }
    
    // Mettre à jour les totaux
    const totalCA = data.chiffreAffaires.reduce((sum, ca) => sum + ca, 0);
    const totalMarge = Math.round(totalCA * 0.8);
    
    const totalGeneral = document.querySelector('#total-general');
    if (totalGeneral) {
        totalGeneral.textContent = totalCA.toLocaleString() + ' KMF';
    }
    
    const elementsTotal = document.querySelectorAll('.total-section .total-item span');
    if (elementsTotal.length >= 2) {
        elementsTotal[0].textContent = totalCA.toLocaleString() + ' KMF';
        elementsTotal[1].textContent = totalMarge.toLocaleString() + ' KMF';
    }
}

// Fonction pour naviguer entre les semaines
function naviguerSemaine(direction) {
    const currentWeekElement = document.querySelector('.current-week');
    if (!currentWeekElement) return;
    
    // Simulation simple de navigation entre semaines
    const weeks = [
        'Semaine du 28 Oct - 03 Nov 2025',
        'Semaine du 04 Nov - 10 Nov 2025',
        'Semaine du 11 Nov - 17 Nov 2025'
    ];
    
    let currentIndex = weeks.indexOf(currentWeekElement.textContent);
    if (currentIndex === -1) currentIndex = 1;
    
    if (direction === 'prev' && currentIndex > 0) {
        currentIndex--;
    } else if (direction === 'next' && currentIndex < weeks.length - 1) {
        currentIndex++;
    }
    
    currentWeekElement.textContent = weeks[currentIndex];
    
    // Mettre à jour les données de la semaine
    const weekData = [
        { ca: 40400, commandes: 15, panier: 2693 },
        { ca: 42800, commandes: 18, panier: 2378 },
        { ca: 39500, commandes: 16, panier: 2469 }
    ];
    
    const data = weekData[currentIndex];
    
    // Mettre à jour les statistiques de la semaine
    document.querySelector('.week-value:nth-child(1)').textContent = data.ca.toLocaleString() + ' KMF';
    document.querySelector('.week-value:nth-child(2)').textContent = data.commandes;
    document.querySelector('.week-value:nth-child(3)').textContent = data.panier.toLocaleString() + ' KMF';
    
    // Mettre à jour le graphique hebdomadaire
    if (chartInstances.weeklyChart) {
        const dailyData = [
            [5200, 5800, 6500, 5900, 7500, 8800, 3800],
            [5800, 6200, 7100, 6500, 8200, 9500, 4200],
            [5100, 5900, 6800, 6100, 7800, 9100, 3700]
        ];
        
        chartInstances.weeklyChart.data.datasets[0].data = dailyData[currentIndex];
        chartInstances.weeklyChart.update();
    }
}

// Fonction pour actualiser les données mensuelles
function actualiserDonneesMensuelles(mois) {
    console.log('Chargement des données pour:', mois);
    
    const monthlyData = {
        '2025-11': { ca: 125400, depenses: 45200, benefice: 80200 },
        '2025-10': { ca: 135000, depenses: 44900, benefice: 90100 },
        '2025-09': { ca: 125000, depenses: 44900, benefice: 80100 },
        '2025-08': { ca: 115000, depenses: 45900, benefice: 69100 }
    };
    
    const data = monthlyData[mois] || monthlyData['2025-11'];
    
    // Mettre à jour les cartes de résumé
    const summaryCards = document.querySelectorAll('.summary-card');
    if (summaryCards.length >= 3) {
        summaryCards[0].querySelector('.summary-value').textContent = data.ca.toLocaleString() + ' KMF';
        summaryCards[1].querySelector('.summary-value').textContent = data.depenses.toLocaleString() + ' KMF';
        summaryCards[2].querySelector('.summary-value').textContent = data.benefice.toLocaleString() + ' KMF';
    }
    
    // Mettre à jour le graphique mensuel si disponible
    if (chartInstances.monthlyChart) {
        // Simulation de mise à jour des données
        const historiqueData = {
            '2025-11': { ca: [115000, 125000, 135000, 125400], benefice: [69100, 80100, 90100, 80200] },
            '2025-10': { ca: [105000, 115000, 125000, 135000], benefice: [63100, 69100, 80100, 90100] },
            '2025-09': { ca: [95000, 105000, 115000, 125000], benefice: [57100, 63100, 69100, 80100] },
            '2025-08': { ca: [85000, 95000, 105000, 115000], benefice: [51100, 57100, 63100, 69100] }
        };
        
        const chartData = historiqueData[mois] || historiqueData['2025-11'];
        chartInstances.monthlyChart.data.datasets[0].data = chartData.ca;
        chartInstances.monthlyChart.data.datasets[1].data = chartData.benefice;
        chartInstances.monthlyChart.update();
    }
}

// Fonction pour exporter les données
function exporterDonnees(button) {
    const section = button.closest('.content-section').id;
    alert(`Export des données de la section "${section}" en cours...`);
    // Ici, vous implémenteriez la logique d'export réelle
}

// Fonction pour voir un rapport
function voirRapport(button) {
    const rapport = button.closest('.report-card').querySelector('h3').textContent;
    alert(`Ouverture du rapport: ${rapport}`);
}

// Fonction pour télécharger un rapport
function telechargerRapport(button) {
    const rapport = button.closest('.report-card').querySelector('h3').textContent;
    alert(`Téléchargement du rapport: ${rapport}`);
}

// Fonction pour générer un rapport personnalisé
function genererRapportPersonnalise() {
    const dateDebut = document.getElementById('custom-start').value;
    const dateFin = document.getElementById('custom-end').value;
    const typeRapport = document.getElementById('custom-type').value;
    
    if (!dateDebut || !dateFin) {
        alert('Veuillez sélectionner une période de début et de fin');
        return;
    }
    
    alert(`Génération du rapport ${typeRapport} pour la période ${dateDebut} à ${dateFin}`);
    
    // Simulation de génération de rapport
    setTimeout(() => {
        alert('Rapport généré avec succès! Vous pouvez maintenant le télécharger.');
    }, 2000);
}

// Redimensionnement des graphiques lors du redimensionnement de la fenêtre
window.addEventListener('resize', function() {
    Object.values(chartInstances).forEach(chart => {
        if (chart) chart.resize();
    });
});

// finan_ajax.js - Fonctions AJAX spécifiques
const FinancialData = {
    // Récupérer les données d'aperçu
    async getApercu() {
        return await this.fetchData('get_apercu');
    },
    
    // Récupérer les revenus par produit
    async getRevenus(periode = '30j') {
        return await this.fetchData('get_revenus', { periode });
    },
    
    // Récupérer le bilan hebdomadaire
    async getBilanHebdo(offset = 0) {
        return await this.fetchData('get_bilan_hebdo', { offset });
    },
    
    // Récupérer le bilan mensuel
    async getBilanMensuel(mois = null) {
        if (!mois) {
            mois = new Date().toISOString().slice(0, 7); // YYYY-MM
        }
        return await this.fetchData('get_bilan_mensuel', { mois });
    },
    
    // Récupérer les transactions
    async getTransactions(filters = {}) {
        return await this.fetchData('get_transactions', filters);
    },
    
    // Récupérer les rapports
    async getRapports() {
        return await this.fetchData('get_rapports');
    },
    
    // Fonction générique pour faire les requêtes
    async fetchData(action, params = {}) {
        const queryParams = new URLSearchParams({
            action: action,
            ...params
        });
        
        try {
            const response = await fetch(`finan_backend.php?${queryParams}`);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return await response.json();
        } catch (error) {
            console.error(`Erreur lors de la récupération des données (${action}):`, error);
            throw error;
        }
    },
    
    // Formater les données pour les graphiques
    formatChartData(data, type) {
        switch(type) {
            case 'evolution_ca':
                return {
                    labels: data.map(item => {
                        const date = new Date(item.mois + '-01');
                        return date.toLocaleDateString('fr-FR', { month: 'short' });
                    }),
                    datasets: [{
                        data: data.map(item => item.chiffre_affaires || 0)
                    }]
                };
                
            case 'categories':
                return {
                    labels: data.map(item => item.nom_categorie),
                    datasets: [{
                        data: data.map(item => item.ca_categorie || 0)
                    }]
                };
                
            case 'weekly':
                const joursSemaine = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
                const dataParJour = Array(7).fill(0);
                
                data.forEach(item => {
                    const index = (item.jour_num + 5) % 7;
                    if (index >= 0 && index < 7) {
                        dataParJour[index] = item.ca_jour || 0;
                    }
                });
                
                return {
                    labels: joursSemaine,
                    datasets: [{
                        data: dataParJour
                    }]
                };
                
            case 'monthly':
                return {
                    labels: data.map(item => {
                        const date = new Date(item.mois_evolution + '-01');
                        return date.toLocaleDateString('fr-FR', { month: 'short' });
                    }),
                    datasets: [
                        {
                            label: 'Chiffre d\'Affaires',
                            data: data.map(item => item.ca || 0)
                        },
                        {
                            label: 'Bénéfice Net',
                            data: data.map(item => item.benefice || 0)
                        }
                    ]
                };
                
            default:
                return data;
        }
    },
    
    // Calculer les tendances
    calculateTrend(current, previous) {
        if (!previous || previous === 0) return { direction: 'neutral', percentage: 0 };
        
        const change = ((current - previous) / previous) * 100;
        const direction = change > 0 ? 'positive' : change < 0 ? 'negative' : 'neutral';
        
        return {
            direction,
            percentage: Math.abs(Math.round(change)),
            value: Math.abs(current - previous)
        };
    }
};

// Exporter pour utilisation globale
if (typeof window !== 'undefined') {
    window.FinancialData = FinancialData;
}