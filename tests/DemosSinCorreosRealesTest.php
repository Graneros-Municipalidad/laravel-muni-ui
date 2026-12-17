<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| SIN CORREOS REALES EN LAS DEMOS NI EN LOS RECURSOS DEL PAQUETE
|--------------------------------------------------------------------------
|
| El catálogo de ajustes de cuenta mostraba el correo real de un funcionario.
| Un correo de ejemplo va en un dominio reservado (RFC 2606 / RFC 6761), que no
| puede llegar a ningún buzón. Las únicas excepciones son buzones de oficina que
| el municipio publica, y van por dirección exacta, nunca por dominio: así una
| dirección personal en municipalidadgraneros.cl también se detecta.
*/

const DSC_TLD_RESERVADOS = ['invalid', 'example', 'test', 'localhost'];

const DSC_DOMINIOS_RESERVADOS = ['example.com', 'example.net', 'example.org'];

const DSC_BUZONES_INSTITUCIONALES = [
    'contacto@municipalidadgraneros.cl',
    'transito@municipalidadgraneros.cl',
    'inclusion@municipalidadgraneros.cl',
    'informatica@municipalidadgraneros.cl',
    'rentas@municipalidadgraneros.cl',
    'nombre@municipalidadgraneros.cl', // marcador de formato del campo de acceso de la intranet
];

function dscCorreoPermitido(string $correo): bool
{
    $correo = strtolower($correo);

    if (in_array($correo, DSC_BUZONES_INSTITUCIONALES, true)) {
        return true;
    }

    $dominio = substr($correo, strrpos($correo, '@') + 1);
    $partes = explode('.', $dominio);

    // `logo@2x.png` no es un correo: es el sufijo de densidad de una imagen.
    if (preg_match('/\.(png|jpe?g|webp|svg|gif|avif)$/', $dominio)) {
        return true;
    }

    return in_array(end($partes), DSC_TLD_RESERVADOS, true)
        || in_array($dominio, DSC_DOMINIOS_RESERVADOS, true);
}

/** @return list<string> "ruta: correo" de cada correo no permitido. */
function dscCorreosNoPermitidos(): array
{
    $raiz = realpath(__DIR__.'/..');
    $hallados = [];

    foreach (['demo', 'resources'] as $carpeta) {
        $archivos = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($raiz.'/'.$carpeta, FilesystemIterator::SKIP_DOTS),
            fn (SplFileInfo $f) => ! ($f->isDir() && in_array($f->getFilename(), ['node_modules', 'vendor', 'test-results', 'playwright-report'], true))
        ));

        foreach ($archivos as $archivo) {
            $ruta = $archivo->getPathname();

            if (! preg_match('/\.(php|html|md|js|mjs|css|json|txt)$/', $ruta)) {
                continue;
            }

            preg_match_all('/[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}/', (string) file_get_contents($ruta), $m);

            foreach (array_unique($m[0]) as $correo) {
                if (! dscCorreoPermitido($correo)) {
                    $hallados[] = substr($ruta, strlen($raiz) + 1).': '.$correo;
                }
            }
        }
    }

    sort($hallados);

    return $hallados;
}

it('el detector rechaza correos reales y acepta los ficticios y los buzones publicados', function () {
    expect(dscCorreoPermitido('funcionario@graneros.cl'))->toBeFalse();
    expect(dscCorreoPermitido('vecino@graneros.cl'))->toBeFalse();
    expect(dscCorreoPermitido('ana@correo.cl'))->toBeFalse();
    expect(dscCorreoPermitido('ana@ejemplo.cl'))->toBeFalse();
    expect(dscCorreoPermitido('juan.perez@municipalidadgraneros.cl'))->toBeFalse();
    expect(dscCorreoPermitido('funcionaria@ejemplo.invalid'))->toBeTrue();
    expect(dscCorreoPermitido('ana@example.com'))->toBeTrue();
    expect(dscCorreoPermitido('contacto@municipalidadgraneros.cl'))->toBeTrue();
    expect(dscCorreoPermitido('logo@2x.png'))->toBeTrue();
});

it('demo/ y resources/ no traen correos fuera de dominios reservados', function () {
    expect(dscCorreosNoPermitidos())->toBe([],
        'Hay correos que pueden llegar a un buzón real. Usa un dominio reservado (p. ej. @ejemplo.invalid).'
    );
});
