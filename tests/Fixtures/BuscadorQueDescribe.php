<?php

namespace Muni\Ui\Tests\Fixtures;

use Muni\Shared\Privacidad\Contratos\DescribeComoSeBusca;

/**
 * El buscador que declara cómo se busca con la interfaz opcional de
 * laravel-muni-shared 1.27. Solo carga con shared ≥ 1.27.
 */
class BuscadorQueDescribe extends BuscadorSinAyuda implements DescribeComoSeBusca
{
    public function __construct(private readonly string $ayuda = 'Busca por número de padrón.') {}

    public function comoSeBusca(): string
    {
        return $this->ayuda;
    }
}
