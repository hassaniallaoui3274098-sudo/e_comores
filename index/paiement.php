<?php
session_start();
require_once 'db_config.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['id_client'])) {
    // Rediriger vers la connexion ou traiter comme invité
    header('Location: connexion.php?redirect=paiement');
    exit();
}

$id_client = $_SESSION['id_client'];

// Récupérer les informations du client
try {
    $client_query = "SELECT nom_complet, telephone, email, id_ville, adresse_livraison 
                     FROM clients 
                     WHERE id_client = :id_client";
    $client_stmt = $db->prepare($client_query);
    $client_stmt->execute(['id_client' => $id_client]);
    $client = $client_stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur client: " . $e->getMessage());
    $client = null;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Paiement avec Sélection de Produits - Ecomores</title>
    <link rel="stylesheet" href="../css/payer.css" />
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <style>
        .hidden { display: none; }
        .loading { opacity: 0.5; pointer-events: none; }
        .error { color: #dc3545; font-size: 0.9em; margin-top: 5px; }
        .success { color: #28a745; font-size: 0.9em; margin-top: 5px; }
        .product-image { max-width: 100px; max-height: 100px; object-fit: cover; }
        .quantity-control { display: flex; align-items: center; gap: 10px; }
        .quantity-btn { width: 30px; height: 30px; border: 1px solid #ddd; background: #f8f9fa; cursor: pointer; }
        .quantity-input { width: 50px; text-align: center; }
        .remove-btn { background: #dc3545; color: white; border: none; padding: 5px 10px; cursor: pointer; }
        .product-item { border: 1px solid #ddd; padding: 15px; margin-bottom: 15px; border-radius: 8px; display: flex; gap: 15px; align-items: center; }
        .product-info { flex: 1; }
        .price { font-weight: bold; font-size: 1.2em; }
        .old-price { text-decoration: line-through; color: #888; margin-right: 10px; }
        .sale-price { color: #dc3545; }
        .total-section { margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 8px; }
        .btn-primary { background: #007bff; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-secondary { background: #6c757d; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        .payment-option { display: block; padding: 15px; margin-bottom: 10px; border: 2px solid #ddd; border-radius: 8px; cursor: pointer; }
        .payment-option input[type="radio"] { margin-right: 10px; }
        .payment-option.selected { border-color: #007bff; background: #f0f8ff; }
        .receipt-content { background: white; padding: 20px; border: 1px solid #ddd; border-radius: 8px; margin: 20px 0; }
        .empty-cart { text-align: center; padding: 40px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Finaliser votre Commande</h1>
        
        <!-- Section des produits sélectionnés -->
        <section id="productsSection" class="section">
            <h2>Produits dans votre panier</h2>
            <div id="selectedProducts" class="products-grid">
                <!-- Chargement dynamique via AJAX -->
                <div class="loading-cart">Chargement du panier...</div>
            </div>
            
            <div class="total-section">
                <div class="totals">
                    <p>Sous-total produits: <span id="subtotalProducts">0 KMF</span></p>
                    
                    <div class="delivery-options">
                        <h4>Options de livraison:</h4>
                        <label>
                            <input type="radio" name="deliveryMethod" value="standard" checked>
                            <span>Standard (<span id="feeStandard">5 000</span> KMF) - 2-3 jours</span>
                        </label>
                        <label>
                            <input type="radio" name="deliveryMethod" value="express">
                            <span>Express (<span id="feeExpress">10 000</span> KMF) - 24h</span>
                        </label>
                        <label>
                            <input type="radio" name="deliveryMethod" value="retrait">
                            <span>Retrait en boutique (Gratuit)</span>
                        </label>
                    </div>
                    
                    <p class="delivery-fee">Frais de livraison: <span id="deliveryFee">5 000 KMF</span></p>
                    <h3>Total: <span id="totalAmount">0 KMF</span></h3>
                </div>
                
                <button type="button" id="continueToOrder" class="btn-primary" disabled>
                    Continuer la commande
                </button>
            </div>
        </section>

        <!-- Informations client et livraison -->
        <section id="clientInfoSection" class="section hidden">
            <h2>Informations de livraison</h2>
            <form id="clientInfoForm">
                <div class="form-group">
                    <label for="clientName">Nom complet *</label>
                    <input type="text" 
                           id="clientName" 
                           name="clientName" 
                           value="<?= isset($client['nom_complet']) ? htmlspecialchars($client['nom_complet']) : '' ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="clientPhone">Numéro de téléphone *</label>
                    <input type="tel" 
                           id="clientPhone" 
                           name="clientPhone" 
                           value="<?= isset($client['telephone']) ? htmlspecialchars($client['telephone']) : '' ?>" 
                           placeholder="Ex: 269xxxxxxxx" 
                           pattern="[0-9]{9,12}" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="deliveryAddress">Adresse de livraison *</label>
                    <textarea id="deliveryAddress" 
                              name="deliveryAddress" 
                              rows="3" 
                              required><?= isset($client['adresse_livraison']) ? htmlspecialchars($client['adresse_livraison']) : '' ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="deliveryNotes">Notes de livraison (optionnel)</label>
                    <textarea id="deliveryNotes" name="deliveryNotes" rows="2"></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="button" id="backToProducts" class="btn-secondary">
                        Retour aux produits
                    </button>
                    <button type="button" id="continueToPayment" class="btn-primary">
                        Continuer vers le paiement
                    </button>
                </div>
            </form>
        </section>

        <!-- Section de paiement -->
        <section id="paymentSection" class="section hidden">
            <h2>Méthode de paiement</h2>
            
            <!-- Récapitulatif de la commande -->
            <div class="order-summary">
                <h3>Récapitulatif de votre commande</h3>
                <div id="orderSummaryContent">
                    <!-- Chargement dynamique -->
                </div>
                <div class="order-total">
                    <strong>Total à payer: <span id="paymentTotalAmount">0 KMF</span></strong>
                </div>
            </div>
            
            <form id="paymentForm">
                <div class="payment-methods">
                    <label class="payment-option orange-money">
                        <input type="radio" name="paymentMethod" value="orangeMoney" required />
                        <span class="payment-icon">📱</span>
                        Orange Money
                    </label>
                    
                    <label class="payment-option mvola">
                        <input type="radio" name="paymentMethod" value="mvola" />
                        <span class="payment-icon">📱</span>
                        Mvola
                    </label>
                    
                    <label class="payment-option holo-money">
                        <input type="radio" name="paymentMethod" value="huriMoney" />
                        <span class="payment-icon">📱</span>
                        Huri Money
                    </label>
                    
                    <label class="payment-option carte-bancaire">
                        <input type="radio" name="paymentMethod" value="carteBancaire" />
                        <span class="payment-icon">💳</span>
                        Carte Bancaire
                    </label>
                    
                    <label class="payment-option carte-visa">
                        <input type="radio" name="paymentMethod" value="cartevisa" />
                        <span class="payment-icon">💳</span>
                        Carte Visa
                    </label>
                    
                    <label class="payment-option especes">
                        <input type="radio" name="paymentMethod" value="especes" />
                        <span class="payment-icon">💰</span>
                        Espèces (paiement à la livraison)
                    </label>
                </div>

                <!-- Informations communes -->
                <div id="commonPaymentDetails" class="payment-details">
                    <h3>Informations de paiement</h3>
                    <div class="form-group">
                        <label for="payerName">Nom complet du payeur *</label>
                        <input type="text" id="payerName" name="payerName" required 
                               placeholder="Votre nom complet" value="<?= isset($client['nom_complet']) ? htmlspecialchars($client['nom_complet']) : '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="paymentAmount">Montant du paiement *</label>
                        <div class="amount-input">
                            <input type="number" id="paymentAmount" name="paymentAmount" required min="0" step="100">
                            <span class="currency">KMF</span>
                        </div>
                        <small>Le montant doit correspondre au total de votre commande</small>
                    </div>
                </div>

                <!-- Champs spécifiques pour paiement mobile -->
                <div id="mobileMoneyDetails" class="payment-details hidden">
                    <h3>Détails du paiement mobile</h3>
                    <div class="form-group">
                        <label for="phoneNumber">Numéro de téléphone *</label>
                        <input type="tel" id="phoneNumber" name="phoneNumber" 
                               placeholder="Ex: 269xxxxxxxx" pattern="[0-9]{9,12}" 
                               value="<?= isset($client['telephone']) ? htmlspecialchars($client['telephone']) : '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="transactionCode">Code de transaction (optionnel)</label>
                        <input type="text" id="transactionCode" name="transactionCode" 
                               placeholder="Code reçu par SMS">
                    </div>
                </div>

                <!-- Champs Carte Bancaire -->
                <div id="cardDetails" class="payment-details hidden">
                    <h3>Détails de la carte</h3>
                    <div class="form-group">
                        <label for="cardNumber">Numéro de carte *</label>
                        <input type="text" id="cardNumber" name="cardNumber" 
                               placeholder="0000 0000 0000 0000" maxlength="19" 
                               pattern="\d{13,19}" required />
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="cardExpiry">Date d'expiration *</label>
                            <input type="month" id="cardExpiry" name="cardExpiry" required />
                        </div>

                        <div class="form-group">
                            <label for="cardCvc">CVC *</label>
                            <input type="password" id="cardCvc" name="cardCvc" maxlength="4" 
                                   pattern="\d{3,4}" placeholder="123" required />
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="cardHolderName">Nom du titulaire de la carte *</label>
                        <input type="text" id="cardHolderName" name="cardHolderName" 
                               required placeholder="Nom comme sur la carte">
                    </div>
                </div>

                <!-- Champs pour Paiement en espèces -->
                <div id="cashDetails" class="payment-details hidden">
                    <h3>Confirmation de commande</h3>
                    <div class="form-group">
                        <label for="cashPhoneNumber">Numéro de téléphone pour confirmation *</label>
                        <input type="tel" id="cashPhoneNumber" name="cashPhoneNumber" 
                               placeholder="Ex: 269xxxxxxxx" pattern="[0-9]{9,12}" required 
                               value="<?= isset($client['telephone']) ? htmlspecialchars($client['telephone']) : '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="preferredTime">Heure de livraison préférée</label>
                        <select id="preferredTime" name="preferredTime">
                            <option value="">Choisissez une heure</option>
                            <option value="08:00-12:00">Matin (8h-12h)</option>
                            <option value="12:00-16:00">Après-midi (12h-16h)</option>
                            <option value="16:00-20:00">Soir (16h-20h)</option>
                        </select>
                    </div>
                </div>

                <div class="payment-confirmation">
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" id="termsAgreement" name="termsAgreement" required />
                            <span>Je confirme que les informations fournies sont exactes et j'accepte les conditions générales *</span>
                        </label>
                    </div>
                </div>

                <div class="payment-actions">
                    <button type="button" id="backToInfo" class="btn-secondary">
                        Retour aux informations
                    </button>
                    <button type="submit" id="submitPayment" class="btn-primary">
                        Confirmer et Payer
                    </button>
                </div>
            </form>
        </section>

        <!-- Reçu de paiement -->
        <div id="receipt" class="section hidden">
            <h2>Reçu de paiement</h2>
            <div id="receiptContent" class="receipt-content"></div>
            <div class="receipt-actions">
                <button id="goHome" class="btn-secondary">Retour à l'accueil</button>
                <button id="downloadReceipt" class="btn-primary">Télécharger le reçu</button>
                <button id="shareReceipt" class="btn-secondary">Partager</button>
            </div>
        </div>
    </div>

    <script>
    // Variables globales
    let panierData = [];
    let totalAmount = 0;
    let fraisLivraison = 5000;
    let orderId = null;
    let currentOrder = null;
    
    // Configuration
    const API_URL = 'payment_processor.php';

    // Fonction pour formater les montants
    function formatCurrency(amount) {
        return new Intl.NumberFormat('fr-FR').format(amount) + ' KMF';
    }

    // Fonction pour charger le panier
    async function loadCart() {
        try {
            const response = await fetch(`${API_URL}?action=get_cart`);
            const data = await response.json();
            
            if (data.success) {
                panierData = data.panier;
                totalAmount = data.total;
                displayCart();
                updateTotals();
                $('#continueToOrder').prop('disabled', data.count === 0);
            } else {
                showError('Erreur lors du chargement du panier: ' + data.message);
            }
        } catch (error) {
            console.error('Erreur:', error);
            showError('Erreur de connexion au serveur');
        }
    }

    // Fonction pour afficher le panier
    function displayCart() {
        const container = $('#selectedProducts');
        
        if (panierData.length === 0) {
            container.html('<div class="empty-cart"><p>Votre panier est vide</p><a href="boutique.php">Continuer vos achats</a></div>');
            return;
        }
        
        let html = '';
        
        panierData.forEach(item => {
            const prixFinal = item.prix_final;
            const sousTotal = prixFinal * item.quantite;
            const image = item.image_principale || '../assets/images/default-product.png';
            
            html += `
                <div class="product-item" data-id="${item.id_produit}">
                    <img src="${image}" alt="${item.nom_produit}" class="product-image">
                    
                    <div class="product-info">
                        <h4>${item.nom_produit}</h4>
                        <p>${item.nom_boutique}</p>
                        <p class="price">
                            ${item.en_solde && item.prix_solde ? 
                                `<span class="old-price">${formatCurrency(item.prix)}</span>
                                 <span class="sale-price">${formatCurrency(item.prix_solde)}</span>` :
                                formatCurrency(item.prix)
                            }
                        </p>
                        
                        <div class="quantity-control">
                            <button class="quantity-btn minus" data-id="${item.id_produit}">-</button>
                            <input type="number" class="quantity-input" 
                                   value="${item.quantite}" min="1" max="${Math.min(item.quantite_stock, 10)}"
                                   data-id="${item.id_produit}">
                            <button class="quantity-btn plus" data-id="${item.id_produit}">+</button>
                            <span>Stock: ${item.quantite_stock}</span>
                        </div>
                        
                        <p class="subtotal">Sous-total: <span>${formatCurrency(sousTotal)}</span></p>
                    </div>
                    
                    <button class="remove-btn" data-id="${item.id_produit}">Supprimer</button>
                </div>
            `;
        });
        
        container.html(html);
    }

    // Fonction pour mettre à jour les totaux
    function updateTotals() {
        const deliveryMethod = $('input[name="deliveryMethod"]:checked').val();
        
        // Mettre à jour les frais selon la méthode
        if (deliveryMethod === 'standard') {
            fraisLivraison = parseInt($('#feeStandard').text().replace(/\s/g, ''));
        } else if (deliveryMethod === 'express') {
            fraisLivraison = parseInt($('#feeExpress').text().replace(/\s/g, ''));
        } else {
            fraisLivraison = 0;
        }
        
        // Mettre à jour l'affichage
        $('#subtotalProducts').text(formatCurrency(totalAmount));
        $('#deliveryFee').text(formatCurrency(fraisLivraison));
        const total = totalAmount + fraisLivraison;
        $('#totalAmount').text(formatCurrency(total));
        $('#paymentTotalAmount').text(formatCurrency(total));
        $('#paymentAmount').val(total);
    }

    // Fonction pour créer une commande
    async function createOrder() {
        const deliveryMethod = $('input[name="deliveryMethod"]:checked').val();
        const clientName = $('#clientName').val();
        const clientPhone = $('#clientPhone').val();
        const deliveryAddress = $('#deliveryAddress').val();
        const deliveryNotes = $('#deliveryNotes').val();
        
        // Validation
        if (!clientName || !clientPhone || !deliveryAddress) {
            showError('Veuillez remplir tous les champs obligatoires');
            return;
        }
        
        const orderData = {
            nom_livraison: clientName,
            telephone_livraison: clientPhone,
            adresse_livraison: deliveryAddress,
            notes_livraison: deliveryNotes,
            methode_livraison: deliveryMethod
        };
        
        try {
            const response = await fetch(API_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'create_order',
                    ...orderData
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                orderId = data.order_id;
                currentOrder = data.order_details;
                showSection('payment');
                updateOrderSummary();
                loadPaymentMethods();
            } else {
                showError('Erreur: ' + data.message);
            }
        } catch (error) {
            console.error('Erreur:', error);
            showError('Erreur de connexion au serveur');
        }
    }

    // Fonction pour mettre à jour le récapitulatif
    function updateOrderSummary() {
        if (!currentOrder) return;
        
        let html = `
            <div class="summary-items">
                <p>Numéro de commande: <strong>${currentOrder.numero_commande}</strong></p>
                <p>Boutique: ${currentOrder.nom_boutique}</p>
                <p>Adresse de livraison: ${currentOrder.adresse_livraison}</p>
                <p>Méthode de livraison: ${formatDeliveryMethod(currentOrder.methode_livraison)}</p>
            </div>
            <div class="summary-totals">
                <div class="summary-line">
                    <span>Sous-total produits:</span>
                    <span>${formatCurrency(currentOrder.montant_total)}</span>
                </div>
                <div class="summary-line">
                    <span>Frais de livraison:</span>
                    <span>${formatCurrency(currentOrder.frais_livraison)}</span>
                </div>
                <div class="summary-line total">
                    <strong>Total:</strong>
                    <strong>${formatCurrency(currentOrder.montant_final)}</strong>
                </div>
            </div>
        `;
        
        $('#orderSummaryContent').html(html);
    }

    // Fonction pour traiter le paiement
    async function processPayment() {
        const paymentMethod = $('input[name="paymentMethod"]:checked').val();
        const payerName = $('#payerName').val();
        const paymentAmount = parseFloat($('#paymentAmount').val());
        const totalAPayer = totalAmount + fraisLivraison;
        
        // Validation
        if (!payerName) {
            showError('Veuillez entrer le nom du payeur');
            return;
        }
        
        if (Math.abs(paymentAmount - totalAPayer) > 1) {
            showError(`Le montant doit être exactement ${formatCurrency(totalAPayer)}`);
            return;
        }
        
        // Préparer les données
        const paymentData = {
            action: 'process_payment',
            order_id: orderId,
            payment_method: paymentMethod,
            payer_name: payerName,
            phone_number: $('#phoneNumber').val() || $('#cashPhoneNumber').val(),
            transaction_code: $('#transactionCode').val(),
            preferred_time: $('#preferredTime').val()
        };
        
        // Ajouter les données de carte si nécessaire
        if (['carteBancaire', 'cartevisa'].includes(paymentMethod)) {
            paymentData.card_number = $('#cardNumber').val();
            paymentData.card_expiry = $('#cardExpiry').val();
            paymentData.card_cvc = $('#cardCvc').val();
            paymentData.card_holder = $('#cardHolderName').val();
        }
        
        try {
            const response = await fetch(API_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(paymentData)
            });
            
            const data = await response.json();
            
            if (data.success) {
                showReceipt(data.receipt);
                // Vider le panier local
                panierData = [];
                totalAmount = 0;
            } else {
                showError('Erreur de paiement: ' + data.message);
            }
        } catch (error) {
            console.error('Erreur:', error);
            showError('Erreur de connexion au serveur');
        }
    }

    // Fonction pour afficher le reçu
    function showReceipt(receipt) {
        let html = `
            <div class="receipt-header">
                <h3>Ecomores - Reçu de paiement</h3>
                <p>Numéro de commande: ${receipt.order_number}</p>
                <p>Date: ${receipt.date}</p>
            </div>
            
            <div class="receipt-details">
                <div class="receipt-section">
                    <h4>Informations client</h4>
                    <p>Nom: ${receipt.client_name}</p>
                    <p>Téléphone: ${receipt.client_phone}</p>
                    <p>Adresse: ${receipt.delivery_address}</p>
                </div>
                
                <div class="receipt-section">
                    <h4>Articles commandés</h4>
                    ${receipt.items.map(item => `
                        <div class="receipt-item">
                            <span>${item.nom_produit} x${item.quantite}</span>
                            <span>${formatCurrency(item.sous_total)}</span>
                        </div>
                    `).join('')}
                </div>
                
                <div class="receipt-totals">
                    <div class="receipt-line">
                        <span>Sous-total:</span>
                        <span>${formatCurrency(receipt.subtotal)}</span>
                    </div>
                    <div class="receipt-line">
                        <span>Frais de livraison:</span>
                        <span>${formatCurrency(receipt.delivery_fee)}</span>
                </div>
                    <div class="receipt-line total">
                        <strong>Total payé:</strong>
                        <strong>${formatCurrency(receipt.total_paid)}</strong>
                    </div>
                </div>
                
                <div class="receipt-section">
                    <h4>Méthode de paiement</h4>
                    <p>${receipt.payment_method}</p>
                    ${receipt.transaction_id ? `<p>Référence: ${receipt.transaction_id}</p>` : ''}
                </div>
                
                <div class="receipt-section">
                    <h4>Livraison</h4>
                    <p>${receipt.delivery_method}</p>
                    ${receipt.delivery_time ? `<p>Heure préférée: ${receipt.delivery_time}</p>` : ''}
                </div>
            </div>
            
            <div class="receipt-footer">
                <p>Merci pour votre commande!</p>
                <p>Un email de confirmation vous a été envoyé.</p>
            </div>
        `;
        
        $('#receiptContent').html(html);
        showSection('receipt');
    }

    // Fonction pour charger les méthodes de paiement
    async function loadPaymentMethods() {
        try {
            const response = await fetch(`${API_URL}?action=get_payment_methods`);
            const data = await response.json();
            
            if (data.success) {
                // On pourrait désactiver certaines méthodes ici si nécessaire
                console.log('Méthodes de paiement chargées:', data.methods);
            }
        } catch (error) {
            console.error('Erreur chargement méthodes:', error);
        }
    }

    // Fonction pour charger les frais de livraison
    async function loadDeliveryFees() {
        try {
            const response = await fetch(`${API_URL}?action=get_delivery_fees`);
            const data = await response.json();
            
            if (data.success) {
                $('#feeStandard').text(formatCurrency(data.frais.standard).replace(' KMF', ''));
                $('#feeExpress').text(formatCurrency(data.frais.express).replace(' KMF', ''));
            }
        } catch (error) {
            console.error('Erreur frais livraison:', error);
        }
    }

    // Fonction utilitaire pour afficher les erreurs
    function showError(message) {
        alert(message); // Remplacer par un système de notification plus élégant
    }

    // Fonction utilitaire pour formater la méthode de livraison
    function formatDeliveryMethod(method) {
        const methods = {
            'standard': 'Livraison Standard',
            'express': 'Livraison Express',
            'retrait': 'Retrait en boutique'
        };
        return methods[method] || method;
    }

    // Fonction pour changer de section
    function showSection(sectionName) {
        $('.section').addClass('hidden');
        $(`#${sectionName}Section`).removeClass('hidden');
    }

    // Gestion des événements
    $(document).ready(function() {
        // Charger les données initiales
        loadCart();
        loadDeliveryFees();
        
        // Navigation entre sections
        $('#continueToOrder').click(() => showSection('clientInfo'));
        $('#backToProducts').click(() => showSection('products'));
        $('#continueToPayment').click(createOrder);
        $('#backToInfo').click(() => showSection('clientInfo'));
        
        // Gestion des méthodes de livraison
        $(document).on('change', 'input[name="deliveryMethod"]', updateTotals);
        
        // Gestion des méthodes de paiement
        $(document).on('change', 'input[name="paymentMethod"]', function() {
            const method = $(this).val();
            
            // Masquer tous les détails
            $('#mobileMoneyDetails, #cardDetails, #cashDetails').addClass('hidden');
            
            // Afficher les détails appropriés
            if (['orangeMoney', 'mvola', 'huriMoney'].includes(method)) {
                $('#mobileMoneyDetails').removeClass('hidden');
            } else if (['carteBancaire', 'cartevisa'].includes(method)) {
                $('#cardDetails').removeClass('hidden');
            } else if (method === 'especes') {
                $('#cashDetails').removeClass('hidden');
            }
        });
        
        // Gestion du formulaire de paiement
        $('#paymentForm').submit(function(e) {
            e.preventDefault();
            processPayment();
        });
        
        // Gestion des quantités (déléguée)
        $(document).on('click', '.quantity-btn', async function() {
            const productId = $(this).data('id');
            const input = $(`input[data-id="${productId}"]`);
            let newQuantity = parseInt(input.val());
            
            if ($(this).hasClass('minus')) {
                if (newQuantity > 1) newQuantity--;
            } else if ($(this).hasClass('plus')) {
                const max = parseInt(input.attr('max'));
                if (newQuantity < max) newQuantity++;
            }
            
            input.val(newQuantity);
            await updateProductQuantity(productId, newQuantity);
        });
        
        // Gestion du changement direct de quantité
        $(document).on('change', '.quantity-input', async function() {
            const productId = $(this).data('id');
            const newQuantity = parseInt($(this).val());
            const max = parseInt($(this).attr('max'));
            const min = parseInt($(this).attr('min'));
            
            if (newQuantity >= min && newQuantity <= max) {
                await updateProductQuantity(productId, newQuantity);
            } else {
                $(this).val(min);
            }
        });
        
        // Gestion de la suppression
        $(document).on('click', '.remove-btn', async function() {
            const productId = $(this).data('id');
            
            if (!confirm('Voulez-vous vraiment supprimer ce produit du panier?')) {
                return;
            }
            
            await removeProduct(productId);
        });
        
        // Actions du reçu
        $('#goHome').click(() => window.location.href = 'index.php');
        
        $('#downloadReceipt').click(function() {
            const receiptText = $('#receiptContent').text();
            const blob = new Blob([receiptText], { type: 'text/plain' });
            const url = URL.createObjectURL(blob);
            
            const a = document.createElement('a');
            a.href = url;
            a.download = `recu-${orderId || 'commande'}.txt`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            
            URL.revokeObjectURL(url);
        });
        
        $('#shareReceipt').click(function() {
            if (navigator.share) {
                const receiptText = $('#receiptContent').text();
                navigator.share({
                    title: 'Reçu de commande Ecomores',
                    text: receiptText.substring(0, 100) + '...',
                    url: window.location.href
                });
            } else {
                alert('Le partage n\'est pas supporté par votre navigateur');
            }
        });
    });

    // Fonctions AJAX pour les opérations panier
    async function updateProductQuantity(productId, quantity) {
        try {
            const formData = new FormData();
            formData.append('action', 'update_cart');
            formData.append('id_produit', productId);
            formData.append('quantite', quantity);
            
            const response = await fetch(API_URL, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Recharger le panier
                await loadCart();
            } else {
                showError(data.message);
                // Recharger pour avoir l'état correct
                await loadCart();
            }
        } catch (error) {
            console.error('Erreur:', error);
            showError('Erreur de connexion');
        }
    }

    async function removeProduct(productId) {
        try {
            const formData = new FormData();
            formData.append('action', 'remove_cart');
            formData.append('id_produit', productId);
            
            const response = await fetch(API_URL, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                await loadCart();
                if (data.panier_vide) {
                    showSection('products');
                }
            } else {
                showError(data.message);
            }
        } catch (error) {
            console.error('Erreur:', error);
            showError('Erreur de connexion');
        }
    }
    </script>
</body>
</html>