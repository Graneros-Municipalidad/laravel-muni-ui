<?php

return [

    /*
    | Identidad del municipio que pintan <x-muni::gob-bar> y <x-muni::gob-escudo>.
    | Por omisión, Graneros. Otro municipio publica este archivo
    | (php artisan vendor:publish --tag=muni-ui-config) y cambia los dos valores.
    | `escudo` es una ruta bajo public/ (pasa por asset()) o una URL absoluta.
    */
    'municipio' => [
        'nombre' => 'Graneros',
        'escudo' => 'vendor/muni-ui/logo-graneros.png',
    ],

];
