<?php

namespace Muni\Ui\Tests\Fixtures;

/**
 * Un titular de un sistema que identifica por RUN: `titularDocumento()` devuelve
 * el RUN tal cual lo guarda el adoptante, con puntos y guion.
 *
 * Reutiliza la tabla de `Vecino` (el RUN va en la columna `padron`) para no
 * agregar migraciones de prueba: lo que importa es lo que devuelve el contrato.
 */
class VecinoConRun extends Vecino
{
    public function titularDocumento(): string
    {
        return (string) $this->padron;
    }
}
