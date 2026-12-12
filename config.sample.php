<?php
// Copy this file to config.php and fill in your own details.
// config.php is listed in .gitignore, so your real passwords are never uploaded to GitHub.
return [
    // --- Database (required) ---
    'host' => 'localhost',     // InfinityFree: use the "MySQL Host Name" from the control panel (e.g. sqlXXX.infinityfree.com)
    'user' => 'root',          // InfinityFree: your MySQL username
    'pass' => '',              // InfinityFree: your MySQL password
    'name' => 'museum_db',     // InfinityFree: the full database name shown in the panel (it has a prefix)

    // --- Confirmation emails (optional) ---
    // InfinityFree blocks PHP mail(), so emails go through an external SMTP service on port 587.
    // Gmail example: turn on 2-Step Verification, create an "App password", and use it below.
    // Leave 'smtp_host' empty to turn emails off; bookings and tickets still work.
    'smtp_host'      => '',                      // e.g. 'smtp.gmail.com'
    'smtp_port'      => 587,
    'smtp_secure'    => 'tls',                   // 'tls' (STARTTLS, port 587) or 'none' (local testing only)
    'smtp_user'      => '',                      // e.g. 'yourname@gmail.com'
    'smtp_pass'      => '',                      // the app password, NOT your normal Gmail password
    'mail_from'      => '',                      // defaults to smtp_user
    'mail_from_name' => 'The Dacca Automobile Museum',

    // Optional: long random text used to sign ticket QR codes (a safe default is derived if empty).
    // 'secret' => '',
];
