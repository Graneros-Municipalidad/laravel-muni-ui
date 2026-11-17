# Actualizar a 0.23.0

Versión anterior: **0.22.1**. Si vienes de `^0.19`, lee primero
[`UPGRADE-0.20.0.md`](UPGRADE-0.20.0.md) y [`UPGRADE-0.21.0.md`](UPGRADE-0.21.0.md) (lo que esa
nota llama 0.21 se publicó como 0.22.0): todo lo que dicen sigue valiendo y no se repite acá.
Las tres exigen republicar el tema, así que en la práctica se republica una sola vez, al final.

Esta versión no renombra ni quita ninguna prop, slot, clase ni evento, y no agrega tokens. Son
tres cambios en la hoja del tema del panel, que es una copia publicada.

## Por qué es 0.23.0 y no 0.22.2

Porque **cambia el aspecto del panel sin que nadie toque una línea**: el botón con foco de
teclado gana un anillo, la casilla y el botón de radio cambian de borde, y en teléfonos y
tabletas los botones y los campos crecen de 36 a 44 px. Un sistema con capturas de regresión
visual o con un parche propio para el foco de los botones va a notar la diferencia.

## Lo obligatorio

    # 1. El constraint: en versionado 0.x, ^0.22 NO cruza a 0.23
    composer require "muni-graneros/laravel-muni-ui:^0.23"

    # 2. El tema del panel, que es una copia publicada
    php artisan vendor:publish --tag=muni-ui-filament --force
    php artisan view:clear

    # 3. La copia publicada se versiona: commitearla
    git add public/vendor/muni-ui/filament.css

Comprobación: `diff public/vendor/muni-ui/filament.css vendor/muni-graneros/laravel-muni-ui/resources/css/muni-ui-filament.css`
no debe imprimir nada.

## Qué cambia a la vista

| Qué | Antes | Ahora |
|---|---|---|
| Foco de teclado en `.fi-btn` | nada visible en el botón primario | anillo de 2 px (`--muni-focus`) separado 2 px |
| Borde de casilla y radio en reposo | gris de Filament, 1,25:1 (claro) y 1,65:1 (oscuro) | `--muni-field-border`, 3,24:1 o más |
| Botón, campo y botón de icono del campo con puntero grueso | 36 px (el ojo de la contraseña, 28 px) | 44 px |

## Qué revisar en el sistema

- **Parches propios del foco de botones** (un `.fi-btn:focus-visible` en la hoja del sistema): ya
  no hacen falta; si se quedan, que no declaren `outline:none`.
- **Botones dentro de un contenedor con `overflow:hidden`**: el anillo ocupa 4 px hacia afuera
  (2 de separación y 2 de trazo). Si se corta, el contenedor necesita 4 px de relleno.
- **Formularios densos en tableta**: los campos miden 44 px con puntero grueso. Una utilidad del
  host (`min-h-9`) le gana al tema si alguna pantalla necesita conservar la densidad.
