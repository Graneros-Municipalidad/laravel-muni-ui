<?php

namespace Muni\Ui\Tests\Fixtures;

/**
 * Como los buscadores de discapacidad y seguridad hoy: tienen `comoSeBusca()`
 * pero no implementan `DescribeComoSeBusca` (no existía). El panel respeta su
 * texto mientras dure la transición (se quita en muni-ui 0.24.0).
 *
 * Sin la interfaz nada garantiza el tipo de retorno: por eso el texto es
 * configurable y puede no ser un texto.
 */
class BuscadorConMetodoSinInterfaz extends BuscadorSinAyuda
{
    public function __construct(private readonly mixed $ayuda = 'Busca por RUT o por nombre, como en discapacidad.') {}

    public function comoSeBusca(): mixed
    {
        return $this->ayuda;
    }
}
