/* ==========================================================
   script.js : comportement du formulaire d'inscription
   (utilisé uniquement par accueil.html)
   Il vérifie les champs, envoie les données à inscription.php
   et affiche la réponse du serveur.
   ========================================================== */

// 1. On récupère les éléments de la page grâce à leur id
const formulaire = document.getElementById("form-inscription");
const message = document.getElementById("message-formulaire");

// Affiche un message coloré sous le formulaire
function afficher(texte, type) {
  message.textContent = texte;
  message.className = "message " + type;   // type = "erreur", "succes" ou ""
}

// 2. Cette vérification évite une erreur sur les pages sans formulaire
if (formulaire) {

  // 3. On "écoute" le clic sur S'inscrire (async : on attend la réponse du serveur)
  formulaire.addEventListener("submit", async function (event) {
    event.preventDefault();   // empêche la page de se recharger

    // 4. Vérification rapide côté navigateur
    const motDePasse = document.getElementById("mdp").value;
    if (motDePasse.length < 6) {
      afficher("Le mot de passe doit contenir au moins 6 caractères.", "erreur");
      return;
    }

    afficher("Envoi en cours...", "");

    try {
      // 5. On envoie le formulaire à inscription.php (fetch = "aller chercher / envoyer")
      const reponse = await fetch("inscription.php", {
        method: "POST",
        body: new FormData(formulaire)   // regroupe nom, email, mdp
      });

      // 6. Le serveur répond en JSON : { succes: true/false, message: "..." }
      const donnees = await reponse.json();

      if (donnees.succes) {
        formulaire.reset();   // on vide les champs D'ABORD (reset efface le message)
        afficher(donnees.message, "succes");
      } else {
        afficher(donnees.message, "erreur");
      }

    } catch (erreur) {
      // Arrive si le serveur est éteint ou si la page est ouverte hors de localhost
      afficher("Impossible de contacter le serveur. Ouvrez le site avec http://localhost/moundou/accueil.html", "erreur");
    }
  });

  // 7. Le bouton Réinitialiser efface aussi le message
  formulaire.addEventListener("reset", function () {
    afficher("", "");
  });
}
