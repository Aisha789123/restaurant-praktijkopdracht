<?php

// Instellingen voor de voorraad en de streepjescodes
return [

    // Open Food Facts: {url}/{code}.json
    'openfoodfacts_url' => env('OPENFOODFACTS_URL', 'https://world.openfoodfacts.org/api/v2/product'),

    // Open Food Facts vraagt een eigen User-Agent: "AppNaam/Versie (contact)".
    // Zet je eigen contactadres in .env bij OPENFOODFACTS_USER_AGENT.
    'user_agent' => env('OPENFOODFACTS_USER_AGENT', 'BakkiePasta/1.0 (stageproject)'),

    // Hoe lang we maximaal wachten op een antwoord, in seconden
    'timeout' => 5,

];
