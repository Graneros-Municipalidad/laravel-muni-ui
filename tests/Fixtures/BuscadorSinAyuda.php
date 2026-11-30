<?php

namespace Muni\Ui\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Muni\Shared\Privacidad\Contratos\BuscaTitulares;
use Muni\Shared\Privacidad\Contratos\TitularDeDatos;

/**
 * Un buscador que cumple el contrato del módulo AL PIE DE LA LETRA y nada más:
 * no dice cómo se busca. Con él el alta ARCOP daba 500, porque el panel llamaba
 * a `comoSeBusca()`, que el contrato nunca declaró.
 */
class BuscadorSinAyuda implements BuscaTitulares
{
    /** @return array<int|string, string> */
    public function buscar(string $termino): array
    {
        return (new BuscadorDeVecinos)->buscar($termino);
    }

    public function encontrar(int|string $clave): (Model&TitularDeDatos)|null
    {
        return Vecino::query()->whereKey($clave)->first();
    }
}
