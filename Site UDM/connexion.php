<?php
/* ==========================================================
   connexion.php : ouvre la connexion avec la base MySQL
   et fournit des fonctions utilitaires pour les endpoints JSON.
   Les autres fichiers PHP l'appellent avec : require "connexion.php";
   ========================================================== */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Réglages par défaut de XAMPP (à adapter si nécessaire)
$hote        = "localhost";
$base        = "universite_moundou";
$utilisateur = "root";
$motdepasse  = "";

/**
 * Envoie une réponse JSON propre et arrête l'exécution du script.
 */
function repondreJson($code, $succes, $message, $donnees = []) {
    http_response_code($code);
    header("Content-Type: application/json; charset=utf-8");

    $reponse = [
        "succes"  => (bool) $succes,
        "message" => $message
    ];

    if (!empty($donnees)) {
        $reponse = array_merge($reponse, $donnees);
    }

    echo json_encode($reponse, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Vérifie que l'utilisateur connecté possède le rôle administrateur.
 */
function exigerAdmin() {
    if (empty($_SESSION["utilisateur_id"]) || ($_SESSION["utilisateur_role"] ?? "") !== "admin") {
        repondreJson(403, false, "Accès refusé : action réservée à l'administrateur de la bibliothèque.");
    }
}

try {
    $pdo = new PDO(
        "mysql:host=$hote;dbname=$base;charset=utf8mb4",
        $utilisateur,
        $motdepasse,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false
        ]
    );
} catch (PDOException $e) {
    repondreJson(
        500,
        false,
        "Connexion à la base impossible. Vérifiez que MySQL est démarré dans XAMPP et que database.sql est importé."
    );
}