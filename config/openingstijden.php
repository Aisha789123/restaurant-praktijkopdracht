<?php

// Instellingen voor de openingstijden
return [

    // We rekenen altijd in Nederlandse tijd
    'tijdzone' => 'Europe/Amsterdam',

    // Feestdagen ophalen bij Nager.Date: {url}/{jaar}/NL
    'feestdagen_url' => env('FEESTDAGEN_URL', 'https://date.nager.at/api/v3/PublicHolidays'),

    // Hoe lang we maximaal wachten op een antwoord, in seconden
    'timeout' => 5,

];
