# Kit React de muni-ui para las apps Inertia

**Estado: borrador, sin aprobar.** César pidió el 2026-11-30 «componentes React para Inertia
React». La pregunta de dónde vive el kit quedó sin respuesta; este documento adopta la opción
recomendada (paquete npm dentro de este repo) y la deja marcada como decisión abierta. Nada se
construye hasta que César lo apruebe o lo corrija.

## Por qué

`laravel-muni-ui` tiene 90 componentes Blade y ninguno React (`git ls-files` no lista ningún
`.tsx`). La regla del ecosistema desde el 2026-09-11 es que la app pública de todo sistema nuevo
va en Inertia + React + TypeScript, y esa capa hoy no tiene de dónde sacar la identidad municipal.

Lo que existe es el kit que escribe el preset `--frontend=inertia-react` del scaffold, copiado
dentro de cada sistema en `resources/js/consola/components/ui/`. Ya hay dos copias y divergieron:

| Archivo | `seguridad-graneros` | `inventario-graneros` |
|---|---|---|
| `Boton.tsx` | igual | igual |
| `Campo.tsx` | distinto | distinto |
| `Marco.tsx` | 297 líneas, con prueba | 193 líneas, sin prueba |
| `Modal.tsx` | 319 líneas | 198 líneas |
| `Tabla.tsx` | 246 líneas | 244 líneas |
| `SelectorDeTema.tsx` | 83 líneas | 78 líneas |
| `MarcaInstitucional.tsx`, `dialogoActivo.ts` | existen | no existen |

Cada arreglo de foco o de contraste hecho en una copia no llega a la otra. Con un tercer sistema
serán tres.

Un segundo motivo: `/design-sync` solo sabe publicar sistemas de diseño React compilados. Sin un
kit React con `dist/`, el sistema de diseño municipal no se puede sincronizar con Claude Design.

## Qué se quiere

- Una sola fuente de los componentes React municipales, con pruebas, que los sistemas instalan
  en vez de copiar.
- Que se vean idénticos a los componentes Blade: mismos tokens, mismos radios, mismas duraciones.
- Que el arreglo de un defecto de accesibilidad llegue a todos los sistemas al subir una versión.

## Qué no se quiere

- **No es un port de los 90 componentes.** Se portan los que las consolas usan hoy y los de marca
  institucional. El resto entra cuando un sistema lo pida.
- **No reemplaza a los componentes Blade** ni cambia nada de Livewire o Filament.
- **No se comparte con Hefesto ni con muni-kit.** El paquete lleva la marca de Graneros.
- No trae Radix, shadcn ni ninguna librería de primitivas en el primer corte: las seis piezas
  actuales no las usan y cada dependencia nueva se audita.

## Lo que haría fracasar esto aunque funcione

- Que el kit redefina colores propios y deje de coincidir con el Blade. Ya pasó con
  `demo/showcase.html`, que se borró por eso.
- Que un sistema lo instale y además conserve su copia local: quedarían tres fuentes.
- Que el paquete npm rompa el build de Docker de los sistemas.

## Restricciones comprobadas

- **Nada se puede importar desde `vendor/`.** `resources/css/consola.css` de `seguridad-graneros`
  lo documenta: la etapa `assets` del Dockerfile no copia `vendor/`. Por eso el kit no puede
  viajar dentro del paquete Composer; tiene que llegar por `npm ci`.
- **Este repo es público** y `demo-engine` también. `licencias-graneros` ya consume `demo-engine`
  como tarball de etiqueta de GitHub desde `package.json`, sin registro npm ni credenciales. El
  mismo camino sirve acá. Los dos consumidores son repos privados, lo que no afecta: descargan
  desde un repo público.
- **Los tokens ya tienen puente.** `consola.css` define `--muni-*` a partir de las 20 variables
  `--marca-*` que escribe el scaffold. Los componentes del kit consumen `--muni-*`, igual que el
  Blade.
- Versiones que usan hoy las consolas: React 19.3, Inertia 3.7, Tailwind 4.3, TypeScript 7.0,
  Vite 7.3, Vitest 4.1.
- El workflow `CI` de este repo está desactivado a mano desde el 2026-11-14. Mientras siga así,
  el kit no tendría verificación automática.

## Caminos considerados

**A. Paquete npm en una carpeta `react/` de este repo (recomendado).** Un `package.json` propio
con nombre `@muni-graneros/muni-ui-react`, versionado con la misma etiqueta que el paquete
Composer y consumido como tarball de la etiqueta. Los tokens y los componentes viven en el mismo
repo, así que un cambio de token y su efecto en React se revisan en un solo PR.
Costo: el repo pasa a tener dos cadenas de herramientas (Composer y npm) y el tarball trae todo
el repo, no solo `react/`.

**B. Repo nuevo `muni-ui-react`.** Tarball limpio y CI propio. Costo: los tokens quedan en otro
repo y hay que sincronizar dos versiones; es la divergencia que se quiere eliminar, movida de
lugar.

**C. Seguir en el scaffold.** El preset sigue copiando el kit en cada sistema nuevo. No cuesta
nada hoy. No resuelve la divergencia de los sistemas ya generados y no sirve a `/design-sync`.

**Elegido en este borrador: A.** Es el único que deja tokens y componentes juntos. **Decisión
abierta de César.**

### Un problema de A que hay que resolver en el plan

Un tarball de etiqueta de GitHub trae el repo entero y npm lee el `package.json` de la raíz, no
el de `react/`. Hay dos salidas y el plan debe elegir midiendo:

1. El `package.json` de la raíz pasa a ser el del kit (hoy es privado y solo corre la reja de
   accesibilidad), con `exports` apuntando a `react/dist/` y `files` acotado.
2. Cada versión publica un tarball propio como archivo adjunto del release de GitHub, generado
   con `npm pack` dentro de `react/`.

La segunda deja el tarball chico y la raíz intacta, pero exige que `dist/` se construya al
publicar, y hoy no hay CI. La primera funciona sin CI si `dist/` se versiona.

## Diseño

### Primer corte: trece piezas

| Pieza | De dónde sale | Equivalente Blade |
|---|---|---|
| `Boton` | kit actual (idéntico en las dos copias) | `button` |
| `Campo` | kit actual, fundiendo las dos versiones | `field` + `input` |
| `Modal` | versión de `seguridad-graneros` (con `dialogoActivo`) | `modal` |
| `Tabla` | kit actual | `data-table` |
| `SelectorDeTema` | kit actual | `selector-tema` |
| `Marco` | versión de `seguridad-graneros` | `app-shell` |
| `MarcaInstitucional` | `seguridad-graneros` | `gob-escudo` |
| `BarraGob` | nuevo | `gob-bar` |
| `PieGob` | nuevo | `gob-footer` |
| `CampoRut` | nuevo | `rut-input` |
| `ResumenDeErrores` | nuevo | `error-summary` |
| `Aviso` | nuevo | `alert` |
| `EstadoVacio` | nuevo | `empty-state` |

Cuando las dos copias difieren se parte de la de `seguridad-graneros`, que tiene pruebas, y se
revisa la otra línea por línea para no perder un arreglo que solo esté allá.

### Contrato de cada pieza

- TypeScript estricto, props tipadas y exportadas (`<Nombre>Props`).
- Solo variables `--muni-*`. Ningún hex en TSX.
- Sin `dangerouslySetInnerHTML`, sin estilos inline generados por JS, sin `<script>`: la consola
  corre con CSP sin `'unsafe-inline'`.
- Lo que se abre atrapa el foco, cierra con `Esc` y devuelve el foco a quien lo abrió.
- Área táctil mínima de 24×24 px, foco visible con `:focus-visible`, `prefers-reduced-motion`
  respetado.
- Los errores de formulario van en texto y atados al campo con `aria-describedby`.
- `CampoRut` valida el dígito verificador igual que el componente Blade. La validación del
  cliente es ayuda; la que cuenta es la del servidor.

### Estilos

El kit publica una hoja `muni-ui-react.css` con las clases de sus componentes. No redefine
tokens: los espera ya definidos por la hoja del sistema (el puente `--marca-*` → `--muni-*` de
`consola.css`). Una prueba del kit falla si la hoja declara alguna variable `--muni-*`.

### Pruebas

- Vitest + Testing Library por componente: nombre accesible, teclado, foco de ida y vuelta,
  estados de error.
- Una prueba de paridad que lee los tokens del CSS Blade y comprueba que el kit no usa ninguna
  variable que el Blade no declare.
- axe en claro y oscuro sobre una página de muestra, cuando la reja de navegador vuelva a correr.

### Adopción en los sistemas

Un sistema por PR, primero `seguridad-graneros`. Cada PR instala el paquete, cambia los imports
de `@/consola/components/ui/…` al paquete y **borra la copia local** en el mismo PR. Si quedan
las dos, el PR no cierra.

El preset del scaffold deja de copiar el kit cuando la entidad es `muni` e instala el paquete.
Eso es trabajo en `hefesto-scaffold` y va en un plan aparte; para las demás entidades el preset
no cambia.

### `/design-sync`

Queda desbloqueado cuando exista `react/dist/`. Falta que César diga con qué cuenta de claude.ai
se publica: la sesión actual está con su cuenta personal y el sistema de diseño es de la
municipalidad.

## Lo que queda para quien construya

- Elegir entre las dos salidas del tarball, midiendo tamaño y que el build de Docker pase.
- La herramienta de empaquetado (Vite en modo librería es la opción natural: ya está en las
  consolas).
- El orden de las trece piezas, salvo que `Boton`, `Campo` y `Modal` van primero porque las
  demás los usan.

## Decisiones que solo César puede tomar

1. **Dónde vive el kit:** A, B o C. Este borrador asume A.
2. **Con qué cuenta se sincroniza** el sistema de diseño en Claude Design.
3. **Si se reactiva el CI** de este repo antes de construir. Sin CI, la salida 2 del tarball no
   es viable y cada versión del kit se verifica solo en local.
