# Pendientes

Estado leído el **2026-11-30** sobre `develop` (`89602e9`, versión 0.23.0). Cada línea dice de
dónde sale; lo que no se pudo comprobar va marcado «sin verificar». Quien cierre algo lo mueve a
«Cerrado» con su commit o PR y la fecha.

## Abierto

| Qué | Evidencia | Estado | Dueño |
|---|---|---|---|
| Los workflows `CI` y `Secretos` están desactivados a mano en GitHub (`disabled_manually`), por eso nada corre desde el 2026-11-14: los PR #48, #49 y #50 (0.22.2 a 0.23.0) y el #51 se fusionaron o quedaron sin ninguna verificación; la última corrida es la de `97a9df5` | `gh workflow list --all`, `gh run list --workflow ci.yml`, `gh pr view 48 --json statusCheckRollup` | causa verificada 2026-11-30; verificado 2026-11-30 en local sobre 0.23.0: Pint, PHPStan, gitleaks (0.22.1..0.23.0) y Pest en verde (1.561 pasaron, 28 omitidas), con Filament 5.10.3 y con 5.12.2; sin verificar: quién los desactivó y por qué, los bancos de Chromium y el catálogo | César (reactivarlos es decisión suya) |
| `package.json` dice `"version": "0.17.1"` y el paquete va en 0.23.0 | `package.json`, `git tag` | verificado 2026-11-30; es un metadato sin efecto (el paquete es privado en npm y se versiona por etiqueta de Composer), pero confunde | sesión que publique la próxima versión |
| `docs/GAP-ANALYSIS.md` dice «quedan 3 pendientes» y todavía lista `combobox`, `popover`, `checkbox-group`, `tooltip`, `borde-de-superficie`, `ficha-persona` y `vitrina`. Los tres primeros ya existen como componentes con prueba (`BuscadorEnListaLargaTest`, `PanelFlotanteTest`, `GrupoDeCasillasTest`); los otros tienen commits que parecen cerrarlos (`e2986c1` tokens de superficie flotante, `425c6f7` ficha de persona como composición, `d7cc99b` vitrina) | `resources/views/components/`, `tests/`, `git log` | sin verificar: nadie contrastó cada ficha con su «corrección exigida»; hay que podar el documento ficha por ficha | sesión de muni-ui |
| `docs/superpowers/plans/2026-08-18-accesibilidad-warn-y-title.md` sigue con sus casillas sin marcar aunque el trabajo está hecho (ver «Cerrado») | el propio plan | verificado 2026-11-30; falta archivarlo o marcarlo | sesión de muni-ui |
| PR #38 de Dependabot (grupo «menores», 2 actualizaciones en 2 directorios) abierto y sin verificaciones | `gh pr list` | sin verificar | sesión de dependencias (dev-5d) |
| Versión 0.23.1 (`DescribeComoSeBusca` y ARCOP `comoSeBusca`) lista en la rama `bugfix/claude-arcop-como-se-busca-20261129`, todavía fuera de `develop` | aviso de la sesión que la lleva | en curso | dev-5d |
| Kit React para las consolas Inertia y sincronización del sistema de diseño con Claude Design: hoy el paquete no tiene componentes React ni `dist/`, y las consolas de `inventario-graneros` y `seguridad-graneros` llevan cada una su copia divergente del kit del scaffold | `git ls-files` (ningún `.tsx`), comparación de `resources/js/consola/components/ui/` en ambos repos | falta decidir dónde vive el kit (paquete npm en este repo o el scaffold) | César |

## Cerrado

| Qué | Cierre |
|---|---|
| Ámbar de aviso bajo AA en claro (plan del 2026-08-18) | `a658cf5`; lo sostiene `tests/ContrasteTokensTest.php` |
| `<title>` de `auth-shell` contaminado con la meta de Reverb (plan del 2026-08-18) | `9d3d11a`; lo sostiene `tests/ShellsTituloTest.php` |
| La versión 0.21.0 no estaba en el CHANGELOG | entrada reconstruida el 2026-11-30 desde la etiqueta y `docs/UPGRADE-0.21.0.md` |
| El README decía que los interactivos usan Alpine «sin plugins» | corregido el 2026-11-30: ocho componentes usan `x-trap` (plugin Focus) |
