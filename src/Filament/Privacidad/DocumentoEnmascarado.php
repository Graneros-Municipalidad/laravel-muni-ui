<?php

namespace Muni\Ui\Filament\Privacidad;

/**
 * El documento del titular tal como se puede mostrar en el panel ARCOP.
 *
 * El alta verifica la identidad pidiendo la cédula en el mesón: si el panel
 * mostrara el documento completo, quien lo viera podría copiarlo al campo
 * «credencial» sin tener la cédula delante, y la verificación presencial
 * dejaría de verificar. Se muestra lo justo para distinguir a dos vecinos del
 * mismo nombre: con un RUN, los últimos tres dígitos del cuerpo y el
 * verificador (`•••678-5`); con cualquier otro documento (pasaporte, padrón),
 * sus últimos tres caracteres. Es el mismo formato del buscador de
 * inventario-graneros.
 *
 * Solo para mostrar. `titularDocumento()` sigue devolviendo el documento
 * completo: lo necesitan la exportación de datos, la supresión y la retención
 * del módulo.
 */
final class DocumentoEnmascarado
{
    public const SIN_DOCUMENTO = 'sin documento';

    private const MASCARA = '•••';

    /**
     * Un RUN se reconoce solo con su guion: sin él no se puede saber si el
     * último carácter es el verificador, y se trata como un documento más.
     */
    private const RUN = '/^(\d{1,2}(?:\.?\d{3}){2})-([\dkK])$/';

    public static function de(?string $documento): string
    {
        $documento = trim((string) $documento);

        if ($documento === '') {
            return self::SIN_DOCUMENTO;
        }

        if (preg_match(self::RUN, $documento, $partes) === 1) {
            $cuerpo = str_replace('.', '', $partes[1]);

            return self::MASCARA.substr($cuerpo, -3).'-'.strtoupper($partes[2]);
        }

        // Un documento de tres caracteres o menos se mostraría entero.
        if (mb_strlen($documento) <= 3) {
            return self::MASCARA;
        }

        return self::MASCARA.mb_substr($documento, -3);
    }
}
