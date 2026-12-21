<?php

// Instellingen voor adres zoeken en bezorgen
return [

    // PDOK Locatieserver: zoekt een adres bij postcode en huisnummer
    'pdok_url' => env('PDOK_URL', 'https://api.pdok.nl/bzk/locatieserver/search/v3_1/free'),

    // OSRM met het fietsprofiel (niet router.project-osrm.org, die rekent met de auto)
    'osrm_url' => env('OSRM_URL', 'https://routing.openstreetmap.de/routed-bike/route/v1/driving'),

    // De tijdzone voor tijden op het scherm (de database bewaart UTC)
    'tijdzone' => 'Europe/Amsterdam',

    // Hoe lang we maximaal wachten op een antwoord, in seconden
    'timeout' => 5,

    // Waar het restaurant staat: Dam 1, Amsterdam
    'restaurant' => [
        'adres' => 'Dam 1, Amsterdam',
        'lengtegraad' => 4.8937175,
        'breedtegraad' => 52.3732926,
    ],

];
