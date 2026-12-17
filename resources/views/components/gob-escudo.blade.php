@props([
    'size' => 40, // lado en px
    'src' => null, // URL alternativa del escudo (CDN, R2)
])

@php
    // Escudo OFICIAL del municipio. La ruta y el nombre salen de `muni-ui.municipio.*`
    // (por omisión, Graneros: PNG del sitio institucional, que se publica con
    // `php artisan vendor:publish --tag=muni-ui-images` en public/vendor/muni-ui/).
    // `?:` y no el segundo argumento de config(): el catálogo se arma sin el provider
    // y una config publicada con '' o null debe seguir mostrando Graneros.
    // `src` permite apuntar a otra ruta (CDN, R2, etc.) y gana sobre la config.
    $municipio = config('muni-ui.municipio.nombre') ?: 'Graneros';
    $url = $src ?? asset(config('muni-ui.municipio.escudo') ?: 'vendor/muni-ui/logo-graneros.png');
@endphp

<img
    src="{{ $url }}"
    width="{{ $size }}"
    height="{{ $size }}"
    alt="Escudo de la Municipalidad de {{ $municipio }}"
    {{ $attributes->merge(['style' => 'flex-shrink:0;display:block;object-fit:contain;']) }}
>
