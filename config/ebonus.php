<?php

return [
    'layout' => [
        'header_row' => 1,
        'employee_column' => 2,
        'first_shift_column' => 4,
    ],

    'colors' => [
        // Valores aproximados ARGB para detectar festivo en cabecera.
        'festive_header_prefixes' => ['FFFF0000', 'FFC00000', 'FFEA9999', 'FFF4CCCC'],
        // Valores ARGB para días no computables (baja/baja empresa).
        // Tambien acepta FAMILY:ORANGE y FAMILY:GREEN para capturar variaciones del mismo color.
        'non_computable_prefixes' => [
            'FFFFA500',
            'FFFFC000',
            'FFFF9900',
            'FFF4B183',
            'FFFFE699',
            'FF00B050',
            'FF92D050',
            'FF70AD47',
            'FF548235',
            'FFC6E0B4',
            'FAMILY:ORANGE',
            'FAMILY:GREEN',
        ],
    ],
];
