<?php

// Instellingen voor het rooster van keuken en bezorgers
return [

    // Hoeveel weken terug we kijken voor het aantal bestellingen (dezelfde weekdag)
    'weken_terug' => 4,

    // Eén bezorger kan zoveel bestellingen per dag aan
    'bestellingen_per_bezorger' => 8,

    // Eén kok kan zoveel bestellingen per dag aan
    'bestellingen_per_kok' => 12,

    // Op een open dag is er altijd minstens zoveel nodig
    'minimaal' => 1,

    // Niemand krijgt meer diensten per week dan dit
    'max_diensten_per_week' => 4,

    // Over hoeveel dagen we de snelheid berekenen
    'dagen_snelheid' => 30,

    // Voor hoeveel dagen vooruit een medewerker zijn beschikbaarheid invult
    'dagen_beschikbaarheid' => 14,

];
