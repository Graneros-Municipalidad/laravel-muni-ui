# Pendientes

Estado leído el **2026-12-01** sobre `develop` (`5e4b711`, versión 0.24.0). Cada línea dice de
dónde sale; lo que no se pudo comprobar va marcado «sin verificar». Quien cierre algo lo mueve a
«Cerrado» con su commit o PR y la fecha.

## Abierto

| Qué | Evidencia | Estado | Dueño |
|---|---|---|---|
| Los workflows `CI` y `Secretos` están desactivados a mano en GitHub (`disabled_manually`), por eso nada corre desde el 2026-11-14: los PR #48, #49, #50, #52, #55 y #56 (0.22.2 a 0.24.0) se fusionaron sin ninguna verificación; la última corrida es la de `97a9df5` | `gh workflow list --all`, `gh run list --workflow ci.yml`, `gh pr view 48 --json statusCheckRollup` | causa verificada 2026-11-30; verificado 2026-11-30 en local sobre 0.23.0: Pint, PHPStan, gitleaks (0.22.1..0.23.0) y Pest en verde (1.561 pasaron, 28 omitidas), con Filament 5.10.3 y con 5.12.2; y sobre 0.23.1: Pint, PHPStan y Pest en verde (1.573 pasaron, 28 omitidas) con Filament 5.12.2; sin verificar: quién los desactivó y por qué, los bancos de Chromium y el catálogo | César (reactivarlos es decisión suya) |
| `package.json` dice `"version": "0.17.1"` y el paquete va en 0.24.0 | `package.json`, `git tag` | verificado 2026-11-30; es un metadato sin efecto (el paquete es privado en npm y se versiona por etiqueta de Composer), pero confunde | sesión que publique la próxima versión |
| PR #38 de Dependabot (grupo «menores», 2 actualizaciones en 2 directorios) abierto y sin verificaciones | `gh pr list` | sin verificar | sesión de dependencias (dev-5d) |
| Kit React para las consolas Inertia y sincronización del sistema de diseño con Claude Design: hoy el paquete no tiene componentes React ni `dist/`, y las consolas de `inventario-graneros` y `seguridad-graneros` llevan cada una su copia divergente del kit del scaffold | `git ls-files` (ningún `.tsx`), comparación de `resources/js/consola/components/ui/` en ambos repos | borrador de especificación en el PR #54 (asume paquete npm en este repo); falta que César decida dónde vive el kit y lo apruebe | César |
| 0.24.1: foco del botón primario, `focus-visible` de la barra lateral y enmascarado de documento en ARCOP, en la rama local `bugfix/claude-foco-boton-primario-20261130` | aviso de la sesión que la lleva | el enmascarado toca zona sensible y espera la confirmación de un segundo revisor | dev-5d |

## Cerrado

| Qué | Cierre |
|---|---|
| Ámbar de aviso bajo AA en claro (plan del 2026-08-18) | `a658cf5`; lo sostiene `tests/ContrasteTokensTest.php` |
| `<title>` de `auth-shell` contaminado con la meta de Reverb (plan del 2026-08-18) | `9d3d11a`; lo sostiene `tests/ShellsTituloTest.php` |
| La versión 0.21.0 no estaba en el CHANGELOG | entrada reconstruida el 2026-11-30 desde la etiqueta y `docs/UPGRADE-0.21.0.md` |
| El README decía que los interactivos usan Alpine «sin plugins» | corregido el 2026-11-30: ocho componentes usan `x-trap` (plugin Focus) |
| `docs/GAP-ANALYSIS.md` decía «quedan 3 pendientes» con siete fichas ya hechas | podado el 2026-11-30: las siete pasaron a la sección 0 con su commit y su prueba; lo que no se contrastó quedó escrito en su sección 1 |
| El plan del 2026-08-18 seguía con las casillas sin marcar | nota de cierre al inicio del plan, 2026-11-30 |
| Notas internas e infraestructura en el repo público: plan de `docs/superpowers/`, IPs y modelos de terminales en `demo/intranet-control-acceso.html`, correo personal en ejemplos | retirados el 2026-12-11 (rama `chore/claude-higiene-publica-20261211`) |
| Versión 0.23.1 fuera de `develop` | PR #52 fusionado el 2026-11-30; etiqueta `v0.23.1` |
| El poder del representante se guardaba y ninguna pantalla lo entregaba | acción «Descargar el poder», PR #55; publicada en 0.24.0 el 2026-12-01 |
