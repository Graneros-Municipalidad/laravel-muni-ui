<?php

namespace Muni\Ui\Filament\Privacidad;

use Muni\Shared\Privacidad\Contratos\TitularDeDatos;

/**
 * Lo que el panel ARCOP entrega al navegador sin el documento completo de nadie,
 * aunque el texto venga del sistema adoptante.
 *
 * Las etiquetas del buscador del alta (`BuscaTitulares::buscar()`) y los
 * motivos del verificador (`VerificadorIdentidad`) los escribe el adoptante, y
 * un adoptante descuidado pone ahí el documento entero: es la misma fuga que el
 * panel cierra en sus propias etiquetas ({@see DocumentoEnmascarado}). Se
 * sanea en dos pasadas:
 *
 * 1. el documento del propio titular, tal como lo devuelve
 *    `titularDocumento()`, se reemplaza por su versión enmascarada, tenga la
 *    forma que tenga (un padrón, un pasaporte);
 * 2. todo lo que tenga forma de RUN chileno —con o sin puntos, con o sin
 *    guion, verificador k o K— se enmascara igual.
 *
 * Límite: un documento extranjero que el adoptante escriba de otra forma que
 * `titularDocumento()` no se reconoce. Eso solo lo protege el buscador del
 * adoptante, entregando la etiqueta ya enmascarada.
 */
final class EtiquetaSaneada
{
    /**
     * Un cuerpo de RUN (7-8 dígitos, con o sin puntos de miles) y, opcional, su
     * verificador con o sin guion. No empieza pegado a otro número ni a un
     * punto, y no sigue en otro dígito o letra: un teléfono de diez dígitos no
     * es un RUN.
     */
    private const RUN_EN_TEXTO = '/(?<![\p{N}.])(?:\d{1,2}\.\d{3}\.\d{3}|\d{7,8})(?:-?[\dkK])?(?![\p{L}\p{N}])/u';

    public static function texto(string $texto): string
    {
        return (string) preg_replace_callback(
            self::RUN_EN_TEXTO,
            fn (array $coincidencia): string => DocumentoEnmascarado::de($coincidencia[0]),
            $texto,
        );
    }

    public static function deTitular(string $etiqueta, ?TitularDeDatos $titular): string
    {
        $documento = $titular === null ? '' : trim($titular->titularDocumento());

        if ($documento !== '') {
            $etiqueta = str_replace($documento, DocumentoEnmascarado::de($documento), $etiqueta);
        }

        return self::texto($etiqueta);
    }
}
