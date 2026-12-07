<?php
/* ==========================================================
   api_bibliotheque.php : gère côté serveur le catalogue
   (ouvrages & mémoires PDF), l'espace admin, l'algorithme
   de validation automatique, la durée et l'expiration.
   ========================================================== */

require "connexion.php";

header("Content-Type: application/json; charset=utf-8");

$action = $_REQUEST["action"] ?? "lister";

/**
 * Formate lisiblement une durée en jours (ou fraction de jour pour les tests courts).
 */
function formaterDureePhp($jours) {
    $jours = (float) $jours;
    if ($jours < 1) {
        $minutes = max(1, (int) round($jours * 24 * 60));
        return $minutes . " minute(s)";
    }
    $joursArrondis = (int) round($jours);
    return $joursArrondis . " jour(s)";
}

/**
 * Met à jour automatiquement les emprunts dont la date d'expiration est dépassée.
 */
function synchroniserExpirations(PDO $pdo) {
    $stmt = $pdo->prepare(
        "UPDATE emprunts_bibliotheque
         SET statut = 'expire'
         WHERE statut = 'actif' AND date_expiration <= NOW()"
    );
    $stmt->execute();
}

/**
 * Vérifie la disponibilité réelle d'un document dans la base.
 */
function verifierDisponibilitePhp(array $doc) {
    if ($doc["format_doc"] === "PDF") {
        if (empty($doc["fichier_pdf"])) {
            return ["disponible" => false, "raison" => "Aucun fichier PDF disponible pour ce document."];
        }
        return ["disponible" => true, "raison" => "Document numérique PDF disponible."];
    }

    if ($doc["format_doc"] === "physique") {
        $dispo = (int) ($doc["exemplaires_dispo"] ?? 0);
        if ($dispo > 0) {
            return ["disponible" => true, "raison" => "$dispo exemplaire(s) physique(s) disponible(s)."];
        }
        return ["disponible" => false, "raison" => "Aucun exemplaire physique disponible actuellement."];
    }

    return ["disponible" => false, "raison" => "Format de document non pris en charge."];
}

// 1. Statut de session (Admin ou Étudiant)
if ($action === "statut") {
    $estAdmin = !empty($_SESSION["utilisateur_id"]) && (($_SESSION["utilisateur_role"] ?? "") === "admin");
    repondreJson(200, true, "Statut récupéré.", [
        "est_admin" => $estAdmin,
        "nom_admin" => $estAdmin ? ($_SESSION["utilisateur_nom"] ?? "Administrateur") : null
    ]);
}

// 2. Connexion Administrateur
if ($action === "connexion_admin") {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        repondreJson(405, false, "Méthode non autorisée.");
    }

    $identifiant = trim($_POST["identifiant"] ?? "");
    $motDePasse  = $_POST["mot_de_passe"] ?? "";

    if ($identifiant === "" || $motDePasse === "") {
        repondreJson(400, false, "Veuillez saisir l'identifiant (email ou matricule) et le mot de passe.");
    }

    $stmt = $pdo->prepare(
        "SELECT id, nom, email, matricule, mot_de_passe, role
         FROM etudiants
         WHERE role = 'admin' AND (email = :id1 OR matricule = :id2)
         LIMIT 1"
    );
    $stmt->execute([
        ":id1" => $identifiant,
        ":id2" => strtoupper($identifiant)
    ]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($motDePasse, $admin["mot_de_passe"])) {
        repondreJson(401, false, "Identifiants administrateur invalides.");
    }

    session_regenerate_id(true);
    $_SESSION["utilisateur_id"]   = (int) $admin["id"];
    $_SESSION["utilisateur_nom"]  = $admin["nom"];
    $_SESSION["utilisateur_role"] = $admin["role"];

    repondreJson(200, true, "Connexion administrateur réussie.", [
        "est_admin" => true,
        "nom_admin" => $admin["nom"]
    ]);
}

// 3. Déconnexion Administrateur
if ($action === "deconnexion_admin") {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            "",
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    session_destroy();

    repondreJson(200, true, "Déconnexion effectuée.", [
        "est_admin" => false
    ]);
}

// 4. Ajout d'un ouvrage ou mémoire (réservé à l'Admin)
if ($action === "ajouter_document") {
    exigerAdmin();

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        repondreJson(405, false, "Méthode non autorisée.");
    }

    $categorie  = trim($_POST["categorie"] ?? "");
    $titre      = trim($_POST["titre"] ?? "");
    $auteur     = trim($_POST["auteur"] ?? "");
    $formatDoc  = trim($_POST["format_doc"] ?? "PDF");
    $dureeJours = (float) ($_POST["duree_jours"] ?? 7);

    if (!in_array($categorie, ["ouvrage", "memoire"], true)) {
        repondreJson(400, false, "Catégorie invalide (ouvrage ou memoire).");
    }
    if ($titre === "" || $auteur === "") {
        repondreJson(400, false, "Le titre et l'auteur sont obligatoires.");
    }
    if (!in_array($formatDoc, ["PDF", "physique"], true)) {
        repondreJson(400, false, "Format invalide (PDF ou physique).");
    }
    if ($dureeJours <= 0 || $dureeJours > 365) {
        repondreJson(400, false, "La durée allouée doit être comprise entre 1 minute et 365 jours.");
    }

    $cheminPdf = null;
    $exTotal   = null;
    $exDispo   = null;

    if ($formatDoc === "PDF") {
        if (empty($_FILES["fichier_pdf"]) || $_FILES["fichier_pdf"]["error"] !== UPLOAD_ERR_OK) {
            repondreJson(400, false, "Veuillez joindre un fichier PDF valide.");
        }

        $fichier     = $_FILES["fichier_pdf"];
        $extension   = strtolower(pathinfo($fichier["name"], PATHINFO_EXTENSION));
        $finfo       = finfo_open(FILEINFO_MIME_TYPE);
        $typeMime    = finfo_file($finfo, $fichier["tmp_name"]);
        finfo_close($finfo);

        if ($extension !== "pdf" || $typeMime !== "application/pdf") {
            repondreJson(400, false, "Seuls les fichiers au format PDF sont acceptés.");
        }
        if ($fichier["size"] > 20 * 1024 * 1024) {
            repondreJson(400, false, "Le fichier PDF ne doit pas dépasser 20 Mo.");
        }

        $dossierUpload = __DIR__ . "/uploads/bibliotheque";
        if (!is_dir($dossierUpload) && !mkdir($dossierUpload, 0755, true)) {
            repondreJson(500, false, "Impossible de créer le dossier de stockage des PDF.");
        }

        $nomSecurise = "doc_" . time() . "_" . bin2hex(random_bytes(6)) . ".pdf";
        $destination = $dossierUpload . "/" . $nomSecurise;

        if (!move_uploaded_file($fichier["tmp_name"], $destination)) {
            repondreJson(500, false, "Échec de l'enregistrement du fichier PDF sur le serveur.");
        }

        $cheminPdf = "uploads/bibliotheque/" . $nomSecurise;
    } else {
        $exTotal = max(1, (int) ($_POST["exemplaires_total"] ?? 1));
        $exDispo = $exTotal;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO documents_bibliotheque
          (categorie, titre, auteur, format_doc, fichier_pdf, exemplaires_total, exemplaires_dispo, duree_jours)
         VALUES
          (:categorie, :titre, :auteur, :format_doc, :fichier_pdf, :ex_total, :ex_dispo, :duree_jours)"
    );
    $stmt->execute([
        ":categorie"   => $categorie,
        ":titre"       => $titre,
        ":auteur"      => $auteur,
        ":format_doc"  => $formatDoc,
        ":fichier_pdf" => $cheminPdf,
        ":ex_total"    => $exTotal,
        ":ex_dispo"    => $exDispo,
        ":duree_jours" => (int) ceil($dureeJours)
    ]);

    repondreJson(201, true, "Document ajouté au catalogue avec succès.", [
        "id" => (int) $pdo->lastInsertId()
    ]);
}

// 5. Algorithme de vérification des critères + disponibilité + validation automatique
if ($action === "demander_emprunt") {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        repondreJson(405, false, "Méthode non autorisée.");
    }

    synchroniserExpirations($pdo);

    $documentId = (int) ($_POST["document_id"] ?? 0);
    $nom        = trim($_POST["nom_etudiant"] ?? "");
    $matricule  = strtoupper(trim($_POST["matricule_etudiant"] ?? ""));
    $motif      = trim($_POST["motif"] ?? "");

    if ($documentId <= 0 || $nom === "" || $matricule === "" || $motif === "") {
        repondreJson(400, false, "Tous les champs de critères et de requête sont obligatoires.");
    }

    // Vérification du critère matricule
    if (!preg_match('/^UM-[A-Z0-9-]{4,30}$/', $matricule)) {
        repondreJson(400, false, "Critère non rempli : le matricule doit respecter le format UM-2026-XXXX.");
    }

    // Vérification du critère d'absence de retard sur un exemplaire physique
    $stmtRetard = $pdo->prepare(
        "SELECT COUNT(*) AS nb_retards
         FROM emprunts_bibliotheque e
         INNER JOIN documents_bibliotheque d ON d.id = e.document_id
         WHERE e.matricule_etudiant = :matricule
           AND d.format_doc = 'physique'
           AND e.statut = 'expire'"
    );
    $stmtRetard->execute([":matricule" => $matricule]);
    if ((int) $stmtRetard->fetchColumn() > 0) {
        repondreJson(403, false, "Critère non rempli : vous avez un exemplaire physique en retard. Restituez-le avant toute nouvelle requête.");
    }

    try {
        $pdo->beginTransaction();

        $stmtDoc = $pdo->prepare("SELECT * FROM documents_bibliotheque WHERE id = :id FOR UPDATE");
        $stmtDoc->execute([":id" => $documentId]);
        $doc = $stmtDoc->fetch();

        if (!$doc) {
            $pdo->rollBack();
            repondreJson(404, false, "Document introuvable dans le catalogue.");
        }

        // Vérification qu'il n'y a pas déjà un emprunt actif non expiré pour ce matricule et ce document
        $stmtActif = $pdo->prepare(
            "SELECT id, date_expiration
             FROM emprunts_bibliotheque
             WHERE document_id = :doc_id
               AND matricule_etudiant = :matricule
               AND statut = 'actif'
               AND date_expiration > NOW()
             LIMIT 1"
        );
        $stmtActif->execute([
            ":doc_id"    => $documentId,
            ":matricule" => $matricule
        ]);
        if ($existant = $stmtActif->fetch()) {
            $pdo->rollBack();
            repondreJson(409, false, "Vous disposez déjà d'un accès ou emprunt actif pour ce document jusqu'au " . date("d/m/Y H:i", strtotime($existant["date_expiration"])) . ".");
        }

        // Algorithme de vérification de disponibilité avant validation
        $dispo = verifierDisponibilitePhp($doc);
        if (!$dispo["disponible"]) {
            $pdo->rollBack();
            repondreJson(409, false, "Requête refusée automatiquement : " . $dispo["raison"]);
        }

        if ($doc["format_doc"] === "physique") {
            $stmtStock = $pdo->prepare(
                "UPDATE documents_bibliotheque
                 SET exemplaires_dispo = exemplaires_dispo - 1
                 WHERE id = :id AND exemplaires_dispo > 0"
            );
            $stmtStock->execute([":id" => $documentId]);
            if ($stmtStock->rowCount() === 0) {
                $pdo->rollBack();
                repondreJson(409, false, "Requête refusée automatiquement : plus aucun exemplaire physique disponible.");
            }
        }

        // Calcul de la durée allouée et de la date d'expiration
        $dureeJours     = (int) $doc["duree_jours"];
        $dureeTexte     = formaterDureePhp($dureeJours);
        $secondesAllouees = max(60, $dureeJours * 86400);
        $dateExpiration = date("Y-m-d H:i:s", time() + $secondesAllouees);

        $etudiantId = $_SESSION["utilisateur_id"] ?? null;

        $stmtInsert = $pdo->prepare(
            "INSERT INTO emprunts_bibliotheque
              (document_id, etudiant_id, nom_etudiant, matricule_etudiant, motif, duree_allouee_jours, date_validation, date_expiration, statut)
             VALUES
              (:doc_id, :etudiant_id, :nom, :matricule, :motif, :duree_jours, NOW(), :date_expiration, 'actif')"
        );
        $stmtInsert->execute([
            ":doc_id"          => $documentId,
            ":etudiant_id"     => $etudiantId,
            ":nom"             => $nom,
            ":matricule"       => $matricule,
            ":motif"           => $motif,
            ":duree_jours"     => $dureeJours,
            ":date_expiration" => $dateExpiration
        ]);

        $empruntId = (int) $pdo->lastInsertId();
        $pdo->commit();

        repondreJson(201, true, "Requête validée automatiquement. Durée allouée : $dureeTexte.", [
            "emprunt_id"      => $empruntId,
            "titre"           => $doc["titre"],
            "format_doc"      => $doc["format_doc"],
            "duree_allouee"   => $dureeTexte,
            "date_expiration" => $dateExpiration
        ]);

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        repondreJson(500, false, "Erreur lors de la validation automatique de la requête.");
    }
}

// 6. Contrôle de l'accès PDF (bloqué dès que la durée est écoulée)
if ($action === "lire_pdf") {
    synchroniserExpirations($pdo);

    $empruntId = (int) ($_GET["emprunt_id"] ?? 0);
    if ($empruntId <= 0) {
        repondreJson(400, false, "Identifiant d'emprunt invalide.");
    }

    $stmt = $pdo->prepare(
        "SELECT e.id, e.date_expiration, e.statut, d.titre, d.format_doc, d.fichier_pdf
         FROM emprunts_bibliotheque e
         INNER JOIN documents_bibliotheque d ON d.id = e.document_id
         WHERE e.id = :id
         LIMIT 1"
    );
    $stmt->execute([":id" => $empruntId]);
    $emp = $stmt->fetch();

    if (!$emp || $emp["format_doc"] !== "PDF" || empty($emp["fichier_pdf"])) {
        repondreJson(404, false, "Document PDF introuvable.");
    }

    if ($emp["statut"] !== "actif" || strtotime($emp["date_expiration"]) <= time()) {
        repondreJson(403, false, "Votre durée d'accès au PDF est expirée. Soumettez une nouvelle requête pour réobtenir l'accès.");
    }

    repondreJson(200, true, "Accès PDF autorisé.", [
        "titre"           => $emp["titre"],
        "fichier_pdf"     => $emp["fichier_pdf"],
        "date_expiration" => $emp["date_expiration"]
    ]);
}

// 7. Restitution d'un exemplaire physique
if ($action === "restituer") {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        repondreJson(405, false, "Méthode non autorisée.");
    }

    $empruntId = (int) ($_POST["emprunt_id"] ?? 0);
    if ($empruntId <= 0) {
        repondreJson(400, false, "Identifiant d'emprunt invalide.");
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "SELECT e.id, e.document_id, e.statut, d.format_doc
             FROM emprunts_bibliotheque e
             INNER JOIN documents_bibliotheque d ON d.id = e.document_id
             WHERE e.id = :id FOR UPDATE"
        );
        $stmt->execute([":id" => $empruntId]);
        $emp = $stmt->fetch();

        if (!$emp || $emp["format_doc"] !== "physique") {
            $pdo->rollBack();
            repondreJson(404, false, "Emprunt physique introuvable.");
        }

        if ($emp["statut"] === "restitue") {
            $pdo->rollBack();
            repondreJson(409, false, "Cet exemplaire a déjà été restitué.");
        }

        $pdo->prepare("UPDATE emprunts_bibliotheque SET statut = 'restitue' WHERE id = :id")
            ->execute([":id" => $empruntId]);

        $pdo->prepare(
            "UPDATE documents_bibliotheque
             SET exemplaires_dispo = LEAST(COALESCE(exemplaires_total, exemplaires_dispo + 1), exemplaires_dispo + 1)
             WHERE id = :doc_id"
        )->execute([":doc_id" => $emp["document_id"]]);

        $pdo->commit();
        repondreJson(200, true, "Exemplaire physique restitué et remis en disponibilité.");

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        repondreJson(500, false, "Erreur lors de la restitution.");
    }
}

// 8. Liste des documents et des emprunts
synchroniserExpirations($pdo);

$docs = $pdo->query(
    "SELECT id, categorie, titre, auteur, format_doc, fichier_pdf, exemplaires_total, exemplaires_dispo, duree_jours, date_ajout
     FROM documents_bibliotheque
     ORDER BY date_ajout DESC"
)->fetchAll();

foreach ($docs as &$doc) {
    $doc["duree_texte"] = formaterDureePhp($doc["duree_jours"]);
    $dispo = verifierDisponibilitePhp($doc);
    $doc["disponible"] = $dispo["disponible"];
    $doc["raison_dispo"] = $dispo["raison"];
}
unset($doc);

$matriculeFiltre = strtoupper(trim($_GET["matricule"] ?? ""));
if ($matriculeFiltre !== "") {
    $stmtEmp = $pdo->prepare(
        "SELECT e.id, e.document_id, e.nom_etudiant, e.matricule_etudiant, e.motif,
                e.duree_allouee_jours, e.date_validation, e.date_expiration, e.statut,
                d.titre, d.format_doc
         FROM emprunts_bibliotheque e
         INNER JOIN documents_bibliotheque d ON d.id = e.document_id
         WHERE e.matricule_etudiant = :matricule
         ORDER BY e.id DESC"
    );
    $stmtEmp->execute([":matricule" => $matriculeFiltre]);
    $emprunts = $stmtEmp->fetchAll();
} else {
    $emprunts = $pdo->query(
        "SELECT e.id, e.document_id, e.nom_etudiant, e.matricule_etudiant, e.motif,
                e.duree_allouee_jours, e.date_validation, e.date_expiration, e.statut,
                d.titre, d.format_doc
         FROM emprunts_bibliotheque e
         INNER JOIN documents_bibliotheque d ON d.id = e.document_id
         ORDER BY e.id DESC
         LIMIT 30"
    )->fetchAll();
}

repondreJson(200, true, "Catalogue récupéré.", [
    "documents" => $docs,
    "emprunts"  => $emprunts
]);