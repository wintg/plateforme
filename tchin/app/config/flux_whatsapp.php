<?php

// La connexion à Tchin depuis WhatsApp (Flow « tchin account ») : voir App\Support\FluxWhatsApp.
return [
    // Signe le jeton du Flow : la même clé est dans le .env de l'espace Wintg (WA_FLUX_CLE).
    'cle' => env('FLUX_WHATSAPP_CLE'),
    // Le secret de l'application Meta « Wintg » : vérifie que la requête vient bien de WhatsApp.
    'app_secret' => env('WA_APP_SECRET'),
];
