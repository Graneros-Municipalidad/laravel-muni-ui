<?php

/*
 * El README dice cuándo `comoSeBusca()` es obligatorio en el buscador.
 *
 * El contrato `BuscaTitulares` no declara ese método: nadie lo exige, el panel
 * no lo puede tipar y PHPStan no lo ve. Por eso la obligatoriedad depende de
 * la versión del paquete, y el único lugar donde un adoptante lo puede leer
 * antes de montar el panel es el README.
 *
 * Hasta la 0.23.1 el método era obligatorio de verdad: el panel lo llamaba a
 * ciegas y un buscador sin él dejaba la pantalla de «Nueva solicitud» —la
 * recepción de la Ley 21.719— respondiendo 500. Siete sistemas municipales
 * nacieron con un buscador que cumplía el contrato y nada más, y se enteraron
 * cuando un vecino pidió acceso a sus datos.
 *
 * La nota que faltaba era la de compatibilidad: qué versión lo exige, qué
 * versión lo vuelve opcional y qué pasa con la interfaz `DescribeComoSeBusca`
 * cuando la shared es anterior a la 1.27 (declararla es un error fatal al
 * cargar la clase). Esta prueba la mantiene escrita.
 */

/** La sección del README que habla del panel ARCOP. */
function seccionArcopDelReadme(): string
{
    $readme = (string) file_get_contents(__DIR__.'/../README.md');

    $inicio = strpos($readme, '## Panel ARCOP');
    $fin = strpos($readme, '## Roadmap');

    if ($inicio === false) {
        return '';
    }

    return substr($readme, $inicio, $fin === false ? null : $fin - $inicio);
}

it('el README dice cuándo el buscador tiene que declarar comoSeBusca()', function () {
    $seccion = seccionArcopDelReadme();

    expect($seccion)
        ->not->toBeEmpty('el README ya no tiene la sección del panel ARCOP')
        // El método y la interfaz opcional.
        ->toContain('comoSeBusca')
        ->toContain('DescribeComoSeBusca')
        // El síntoma: el alta respondía 500.
        ->toContain('500')
        // La frontera de versiones: con la 0.23.0 o anterior era obligatorio.
        ->toContain('0.23.0')
        // La trampa de declarar la interfaz con una shared anterior a la 1.27.
        ->toContain('fatal');
});
