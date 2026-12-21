<?php

// Nederlandse foutmeldingen voor de controles die we in de app gebruiken.
// Staat een melding hier niet in, dan gebruikt Laravel de Engelse.
return [
    'confirmed' => 'De twee wachtwoorden zijn niet hetzelfde.',
    'current_password' => 'Het wachtwoord klopt niet.',
    'email' => 'Vul een geldig e-mailadres in.',
    'exists' => 'De gekozen :attribute bestaat niet.',
    'file' => ':Attribute moet een bestand zijn.',
    'in' => 'De gekozen :attribute is niet toegestaan.',
    'integer' => ':Attribute moet een heel getal zijn.',
    'lowercase' => ':Attribute mag alleen kleine letters bevatten.',
    'max' => [
        'array' => ':Attribute mag niet meer dan :max onderdelen hebben.',
        'file' => ':Attribute mag niet groter zijn dan :max kilobytes.',
        'numeric' => ':Attribute mag niet hoger zijn dan :max.',
        'string' => ':Attribute mag niet langer zijn dan :max tekens.',
    ],
    'mimes' => ':Attribute moet een bestand zijn van het type: :values.',
    'min' => [
        'array' => ':Attribute moet minstens :min onderdelen hebben.',
        'file' => ':Attribute moet minstens :min kilobytes zijn.',
        'numeric' => ':Attribute moet minstens :min zijn.',
        'string' => ':Attribute moet minstens :min tekens lang zijn.',
    ],
    'regex' => ':Attribute heeft niet de goede vorm.',
    'required' => 'Vul het veld :attribute in.',
    'string' => ':Attribute moet tekst zijn.',
    'unique' => 'Dit :attribute is al in gebruik.',
    'uploaded' => ':Attribute is niet goed geüpload.',

    // Extra eisen voor een sterk wachtwoord
    'password' => [
        'letters' => 'Het wachtwoord moet minstens één letter bevatten.',
        'mixed' => 'Het wachtwoord moet minstens één hoofdletter en één kleine letter bevatten.',
        'numbers' => 'Het wachtwoord moet minstens één cijfer bevatten.',
        'symbols' => 'Het wachtwoord moet minstens één leesteken bevatten.',
        'uncompromised' => 'Dit wachtwoord is gelekt. Kies een ander wachtwoord.',
    ],

    // Nederlandse namen van de velden, die komen op de plek van :attribute
    'attributes' => [
        'name' => 'naam',
        'email' => 'e-mailadres',
        'password' => 'wachtwoord',
        'password_confirmation' => 'herhaling van het wachtwoord',
        'current_password' => 'huidige wachtwoord',
        'role' => 'rol',
        'category_id' => 'groep',
        'price' => 'prijs',
        'image' => 'foto',
    ],
];
