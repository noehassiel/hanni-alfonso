<?php

return [
    'groom' => 'Diego',
    'bride' => 'Elizabeth',
    'names' => 'Diego & Elizabeth',

    // TODO: confirm the real date and times with the couple.
    'date' => '2027-03-06',

    // Last day guests can send or change their RSVP (inclusive, Mexico City time).
    'rsvp_deadline' => '2027-01-06',
    'start_time' => '16:00',
    'end_time' => '23:59',

    'venue' => 'Hacienda Xochicíhuatl',
    'venue_address' => 'Atlixco, Puebla, México',
    'maps_url' => 'https://www.google.com/maps/place/Hacienda+Xochic%C3%ADhuatl/@18.8665791,-98.4800563,17z/data=!3m1!4b1!4m6!3m5!1s0x85cfb4113cf3b39d:0xfce575d997e64d24!8m2!3d18.8665791!4d-98.4800563!16s%2Fg%2F11bxg4v9pl',

    'verse' => 'Sobre todo, vístanse de amor, que es el vínculo perfecto.',
    'verse_ref' => 'Colosenses 3:14',

    'parents_groom' => ['María de la Cruz Macías Alferes', 'José Manuel Luciano Carlos'],
    'parents_bride' => ['Alejandro Álvarez Santos', 'Leonorilda Zenteno'],

    // TODO: Dana must send the final itinerary. Items flagged `civil` only show to guests invited to the civil ceremony.
    'itinerary' => [
        ['time' => '1:00 PM', 'label' => 'Boda civil', 'icon' => 'civil', 'civil' => true],
        ['time' => '4:00 PM', 'label' => 'Cocktail', 'icon' => 'cocktail', 'civil' => false],
        ['time' => '5:30 PM', 'label' => 'Cena', 'icon' => 'dinner', 'civil' => false],
        ['time' => '7:30 PM', 'label' => 'Baile', 'icon' => 'dance', 'civil' => false],
    ],

    'gifts' => [
        ['name' => 'Liverpool', 'note' => 'Evento N.º 60079901', 'url' => 'https://mesaderegalos.liverpool.com.mx/milistaderegalos/60079901'],
        ['name' => 'Amazon', 'note' => 'Mesa de regalos', 'url' => 'https://www.amazon.com.mx/wedding/share/BodaDyE'],
        [
            'name' => 'Transferencia bancaria',
            'note' => 'Revolut',
            'url' => null,
            'transfer' => [
                'Beneficiario' => 'D Luciano Macias & D Alvarez Zenteno',
                'CLABE' => '170180026597923754',
                'Banco' => 'Revolut Bank',
            ],
        ],
    ],

    'hotels' => [
        'https://share.google/W3jaN7re55N1fvfGI',
        'https://share.google/FVz5XTW9hZ670dHQY',
        'https://share.google/tD63mZbqi8kQXjdar',
        'https://share.google/gPcfMystgb9p5ngXl',
        'https://share.google/9HHYJQPANgQ9aZtLu',
        'https://share.google/jGw1fzFqQnSQs3uRb',
    ],

    'admin_emails' => ['danaeli_2000@hotmail.com', 'diegolum25@gmail.com'],
];
