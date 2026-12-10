<?php

/*
 * Opciones propias de la agenda. Se usan en las vistas (selects),
 * en la validación (Rule::in) y en el JavaScript (window.MEMENTO).
 * Si quieres agregar una categoría nueva, solo se agrega aquí.
 */
return [
    'categorias' => [
        'personal' => 'Personal',
        'trabajo'  => 'Trabajo',
        'estudio'  => 'Estudio',
        'salud'    => 'Salud',
        'familia'  => 'Familia',
    ],

    'zonas_horarias' => [
        'America/Lima'                   => 'Lima · UTC−5',
        'America/Bogota'                 => 'Bogotá · UTC−5',
        'America/Mexico_City'            => 'Ciudad de México',
        'America/Santiago'               => 'Santiago',
        'America/Argentina/Buenos_Aires' => 'Buenos Aires',
        'Europe/Madrid'                  => 'Madrid',
        'UTC'                            => 'UTC',
    ],

    'temas' => [
        'light'      => 'Claro',
        'dark'       => 'Oscuro',
        'colorblind' => 'Accesible',
    ],

    'prioridades' => [
        'baja'   => 'Baja',
        'normal' => 'Normal',
        'alta'   => 'Alta',
    ],
];
