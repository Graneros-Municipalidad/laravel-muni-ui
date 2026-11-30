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
 * verificador (`•••678-5`, el formato del buscador de inventario-graneros);
 * con cualquier otro documento, sus últimos tres caracteres, y solo si quedan
 * al menos cuatro ocultos.
 *
 * Se mira el último bloque del documento («Padrón 54321» → «54321»): un rótulo
 * delante no cuenta como parte de lo que hay que adivinar.
 *
 * Solo para mostrar. `titularDocumento()` sigue devolviendo el documento
 * completo: lo necesitan la exportación de datos, la supresión y la retención
 * del módulo.
 */
final class DocumentoEnmascarado
{
    public const SIN_DOCUMENTO = 'sin documento';

    public const MASCARA = '•••';

    /**
     * Con seis caracteres o menos, mostrar tres deja a lo sumo mil
     * combinaciones (un padrón de cinco dígitos, cien): se oculta entero. Con
     * siete o más quedan al menos cuatro ocultos, diez mil combinaciones, y el
     * alta limita los intentos (`CreateSolicitud::MAXIMO_FALLOS_DE_CREDENCIAL`).
     */
    public const MINIMO_PARA_MOSTRAR_LA_COLA = 7;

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

        $bloques = preg_split('/\s+/u', $documento) ?: [$documento];
        $ultimo = (string) end($bloques);

        if (preg_match(self::RUN, $ultimo, $partes) === 1) {
            $cuerpo = str_replace('.', '', $partes[1]);

            return self::MASCARA.substr($cuerpo, -3).'-'.strtoupper($partes[2]);
        }

        $significativo = (string) preg_replace('/[^\p{L}\p{N}]/u', '', $ultimo);

        if (mb_strlen($significativo) < self::MINIMO_PARA_MOSTRAR_LA_COLA) {
            return self::MASCARA;
        }

        return self::MASCARA.mb_substr($significativo, -3);
    }
}
