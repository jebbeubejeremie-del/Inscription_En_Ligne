<?php
/* ==========================================================
   inscription.php : reçoit le formulaire et enregistre l'étudiant.
   Il répond en JSON, que script.js affiche à l'écran.
   ========================================================== */

header("Content-Type: application/json; charset=utf-8");

// Petite fonction pour répondre et arrêter le script
function repondre($code, $succes, $message) {
    http_response_code($code);
    echo json_encode(["succes" => $succes, "message" => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

// 1. On n'accepte que les envois de formulaire (méthode POST)
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    repondre(405, false, "Méthode non autorisée.");
}

// 2. On récupère les champs (le nom entre crochets = l'attribut name du HTML)
$nom   = trim($_POST["nom"]   ?? "");
$email = trim($_POST["email"] ?? "");
$mdp   = $_POST["mdp"] ?? "";

// 3. Vérification CÔTÉ SERVEUR (celle du navigateur peut être contournée)
if ($nom === "" || $email === "" || $mdp === "") {
    repondre(400, false, "Tous les champs sont obligatoires.");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    repondre(400, false, "L'adresse email n'est pas valide.");
}
if (strlen($mdp) < 6) {
    repondre(400, false, "Le mot de passe doit contenir au moins 6 caractères.");
}

// 4. On ouvre la connexion à la base
require "connexion.php";

// 5. On crypte le mot de passe : on ne stocke JAMAIS un mot de passe en clair
$mdpCrypte = password_hash($mdp, PASSWORD_DEFAULT);

// 6. On enregistre. Les ":nom", ":email"... sont des emplacements protégés
//    (requête préparée) qui empêchent les attaques par injection SQL.
try {
    $requete = $pdo->prepare(
        "INSERT INTO etudiants (nom, email, mot_de_passe) VALUES (:nom, :email, :mdp)"
    );
    $requete->execute([
        ":nom"   => $nom,
        ":email" => $email,
        ":mdp"   => $mdpCrypte
    ]);

    repondre(201, true, "Merci $nom, votre inscription est bien enregistrée.");

} catch (PDOException $e) {
    // Le code 23000 = la contrainte UNIQUE sur l'email a été violée
    if ($e->getCode() === "23000") {
        repondre(409, false, "Cet email est déjà inscrit.");
    }
    repondre(500, false, "Erreur du serveur. Réessayez plus tard.");
}
