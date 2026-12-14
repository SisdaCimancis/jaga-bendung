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
        'bolang' => [
            'match'        => ['bolang'],
            'normal_label' => 'AMAN',
            'normal'       => 33.100,
            'waspada'      => 33.200,
            'siaga'        => 33.350,
            'awas'         => 33.650,
        ],
        'jatigede' => [
            'match'        => ['jatigede'],
            'normal_label' => 'AMAN',
            'normal'       => 260.000,
            'waspada'      => 262.000,
            'siaga'        => 262.400,
            'awas'         => 262.500,
        ],
        'malahayu' => [
            'match'        => ['malahayu'],
            'normal_label' => 'AMAN',
            'normal'       => 55.750,
            'waspada'      => 55.800,
            'siaga'        => 56.000,
            'awas'         => 57.000,
        ],
        'setupatok' => [
            'match'        => ['setupatok'],
            'normal_label' => 'AMAN',
            'normal'       => 32.200,
            'waspada'      => 32.500,
            'siaga'        => 32.800,
            'awas'         => 33.200,
        ],
    ],
];