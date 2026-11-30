<?php

namespace Muni\Ui\Tests\Fixtures;

/**
 * Tiene un `comoSeBusca()` que el panel NO puede llamar. `method_exists()` dice
 * que sí existe; invocarlo desde `SolicitudResource` es un `Error` (otro 500).
 */
class BuscadorConMetodoProtegido extends BuscadorSinAyuda
{
    protected function comoSeBusca(): string
    {
        return 'Este texto no se puede leer desde el panel.';
    }
}
