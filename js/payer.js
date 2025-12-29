const paymentForm = document.getElementById("paymentForm");

const phoneDetails = document.getElementById("phoneDetails");
const cardDetails = document.getElementById("cardDetails");
const cashDetails = document.getElementById("cashDetails");

const phoneInput = document.getElementById("phoneNumber");
const cashPhoneInput = document.getElementById("cashPhoneNumber");
const cashAddressInput = document.getElementById("cashAddress");

const receipt = document.getElementById("receipt");
const receiptContent = document.getElementById("receiptContent");
const closeReceiptBtn = document.getElementById("closeReceipt");

// Affiche ou masque les champs selon la méthode choisie
function updatePaymentFields() {
  const selectedMethod = paymentForm.paymentMethod.value;

  if (["orangeMoney", "mvola", "huriMoney"].includes(selectedMethod)) {
    phoneDetails.classList.remove("hidden");
    phoneInput.required = true;

    cardDetails.classList.add("hidden");
    cardDetails.querySelectorAll("input").forEach(i => i.required = false);

    cashDetails.classList.add("hidden");
    cashPhoneInput.required = false;
    cashAddressInput.required = false;

  } else if (selectedMethod === "carteBancaire","carteVisa") {
    cardDetails.classList.remove("hidden");
    cardDetails.querySelectorAll("input").forEach(i => i.required = true);

    phoneDetails.classList.add("hidden");
    phoneInput.required = false;

    cashDetails.classList.add("hidden");
    cashPhoneInput.required = false;
    cashAddressInput.required = false;

  } else if (selectedMethod === "especes") {
    cashDetails.classList.remove("hidden");
    cashPhoneInput.required = true;
    cashAddressInput.required = true;

    phoneDetails.classList.add("hidden");
    phoneInput.required = false;

    cardDetails.classList.add("hidden");
    cardDetails.querySelectorAll("input").forEach(i => i.required = false);

  } else {
    // Aucun champ
    phoneDetails.classList.add("hidden");
    cardDetails.classList.add("hidden");
    cashDetails.classList.add("hidden");

    phoneInput.required = false;
    cashPhoneInput.required = false;
    cashAddressInput.required = false;
    cardDetails.querySelectorAll("input").forEach(i => i.required = false);
  }
}

// Écoute les changements sur les radios
paymentForm.paymentMethod.forEach(radio => {
  radio.addEventListener("change", updatePaymentFields);
});

// Soumission du formulaire
paymentForm.addEventListener("submit", e => {
  e.preventDefault();

  const selectedMethod = paymentForm.paymentMethod.value;
  let paymentData = { méthode: selectedMethod };

  if (["orangeMoney", "mvola", "huriMoney"].includes(selectedMethod)) {
    const phone = phoneInput.value.trim();
    if (!phone) {
      alert("Veuillez entrer un numéro de téléphone valide.");
      phoneInput.focus();
      return;
    }
    paymentData.numeroTelephone = phone;

  } else if (selectedMethod === "carteBancaire","carteVisa") {
    const cardNumber = document.getElementById("cardNumber").value.trim();
    const cardExpiry = document.getElementById("cardExpiry").value;
    const cardCvc = document.getElementById("cardCvc").value.trim();

    if (!cardNumber || !cardExpiry || !cardCvc) {
      alert("Veuillez remplir tous les champs de la carte bancaire.");
      return;
    }

    paymentData.detailsCarte = {
      numero: cardNumber,
      expiration: cardExpiry,
      cvc: cardCvc
    };

  } else if (selectedMethod === "especes") {
    const cashPhone = cashPhoneInput.value.trim();
    const cashAddress = cashAddressInput.value.trim();

    if (!cashPhone) {
      alert("Veuillez entrer un numéro de téléphone valide pour le paiement en espèces.");
      cashPhoneInput.focus();
      return;
    }
    if (!cashAddress) {
      alert("Veuillez entrer une adresse pour la livraison.");
      cashAddressInput.focus();
      return;
    }

    paymentData.numeroTelephone = cashPhone;
    paymentData.adresseLivraison = cashAddress;
  }

  // Affichage du reçu
  afficherRecu(paymentData);

  // Reset formulaire
  paymentForm.reset();
  updatePaymentFields();
});

function afficherRecu(data) {
  let texte = "=== Reçu de paiement ===\n\n";
  texte += 'Méthode de paiement : ${formatMethod(data.méthode)}\n';

  if (data.numeroTelephone) {
    texte += 'Numéro de téléphone : ${data.numeroTelephone}\n';
  }
  if (data.adresseLivraison) {
    texte += 'Adresse de livraison : ${data.adresseLivraison}\n';
  }
  if (data.detailsCarte) {
    texte += "Détails carte bancaire :\n";
    texte += `  - Numéro : ${data.detailsCarte.numero}\n`;
    texte += `  - Expiration : ${data.detailsCarte.expiration}\n`;
    texte += `  - CVC : ***\n`;
  }

  receiptContent.textContent = texte;
  receipt.classList.remove("hidden");
}

// Pour convertir valeur en texte lisible
function formatMethod(method) {
  switch (method) {
    case "orangeMoney": return "Orange Money";
    case "mvola": return "Mvola";
    case "huriMoney": return "Huri Money";
    case "carteBancaire": return "Carte Bancaire";
    case  "cartevisa": return "Carte Visa";
    case "especes": return "Espèces";
    default: return method;
  }
}

// Fermer le reçu
const goHomeBtn = document.getElementById("goHome");
goHomeBtn.addEventListener("click", () => {
  window.location.href = "acceuil.html";

  const downloadBtn = document.getElementById("downloadReceipt");

downloadBtn.addEventListener("click", () => {
  const text = receiptContent.textContent;
  const blob = new Blob([text], { type: "text/plain" });
  const url = URL.createObjectURL(blob);

  const a = document.createElement("a");
  a.href = url;
  a.download = "reçu-paiement.txt";
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);

  URL.revokeObjectURL(url);
});
});