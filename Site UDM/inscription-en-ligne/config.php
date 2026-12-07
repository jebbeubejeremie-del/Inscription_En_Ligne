<?php
/**
 * CONFIGURATION — à adapter avant la mise en ligne.
 */
return [
    'etablissement'  => 'Nom de votre établissement',
    'annee_scolaire' => '2026-2027',
    'contact_email'  => 'contact@votre-etablissement.td',
    'contact_tel'    => '+235 00 00 00 00',

    // Classes / filières proposées dans le formulaire
    'classes' => [
        '6ème', '5ème', '4ème', '3ème',
        '2nde', '1ère', 'Terminale',
    ],

    // Base de données MySQL / MariaDB
    'db' => [
        'host'    => 'localhost',
        'name'    => 'inscriptions',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],

    // Envoi des e-mails : 'smtp' (recommandé) ou 'mail' (fonction mail() du serveur)
    'mail' => [
        'mode'        => 'smtp',
        'from_email'  => 'inscriptions@votre-etablissement.td',
        'from_name'   => 'Service des inscriptions',
        'smtp_host'   => 'smtp.votre-hebergeur.com',
        'smtp_port'   => 587,
        'smtp_secure' => 'tls',      // 'tls' (port 587), 'ssl' (port 465) ou '' (aucun)
        'smtp_user'   => 'inscriptions@votre-etablissement.td',
        'smtp_pass'   => 'MOT_DE_PASSE_SMTP',
    ],

    // Dépôt des bulletins
    'upload_dir' => __DIR__ . '/storage/bulletins',
    'max_pdf_mo' => 5,
];
