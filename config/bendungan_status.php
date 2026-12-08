<?php

return [
    'default' => [
        'normal_label' => 'NORMAL',
        'normal'       => 712.500,
        'waspada'      => 712.650,
        'siaga'        => 712.800,
        'awas'         => 713.570,
    ],

    'profiles' => [
        'darma' => [
            'match'        => ['darma'],
            'normal_label' => 'NORMAL',
            'normal'       => 712.500,
            'waspada'      => 712.650,
            'siaga'        => 712.800,
            'awas'         => 713.570,
        ],
        'kuningan' => [
            'match'        => ['kuningan'],
            'normal_label' => 'AMAN',
            'normal'       => 118.000,
            'waspada'      => 118.500,
            'siaga'        => 119.000,
            'awas'         => 119.500,
        ],
        'sedong' => [
            'match'        => ['sedong'],
            'normal_label' => 'AMAN',
            'normal'       => 205.500,
            'waspada'      => 205.640,
            'siaga'        => 205.780,
            'awas'         => 206.050,
        ],
    ],
];