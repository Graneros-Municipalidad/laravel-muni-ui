# Análisis de brechas

Qué se comparó: los **60 candidatos** que cinco analistas
propusieron tras cruzar los 53 componentes del paquete contra las 262 piezas y las 122
composiciones catalogadas en las nueve familias de referencias MIT.

Después de fundir los que describían la misma pieza desde dominios distintos quedaron **55
fichas**: 16 reparaciones de lo que ya existe, 27 componentes nuevos y 12 composiciones de
pantalla.

**Este documento se poda a medida que se cierra trabajo.** Todas las fichas salieron del cuerpo y
están resumidas en la sección 0 con su commit. **No queda ninguna ficha abierta** (poda del
2026-11-30, contrastando cada una con su componente, su prueba y su commit). Lo que quedó sin
comprobar de las últimas siete está dicho en la sección 1.

## Antes de leer: dos advertencias sobre este documento

**El panel de jueces no rechazó nada.** Los 45 jueces que alcanzaron a correr dieron el
mismo veredicto, «va, pero corregido», sin una sola exclusión. Un filtro que aprueba el cien por
ciento no está filtrando. Lo que sí produjeron, y es lo valioso, es una objeción concreta y una
corrección exigida por candidato: eso está publicado en cada ficha y conviene leerlo antes de
aceptar la propuesta del analista.

**12 fichas no tienen juez.** Se agotó el límite de sesión antes de evaluarlas. Están
marcadas y su prioridad está vacía, no inventada.

La consecuencia práctica de las dos advertencias es la misma: **este documento propone, no
decide**. El orden de la última sección es una sugerencia.

## 0. Ya está hecho

Estas fichas se retiraron del cuerpo del documento: ya no son trabajo pendiente. Se dejan
acá con su commit para no volver a proponerlas y para poder auditar qué cerró cada una.

| Pieza | Commit | Qué se cerró |
|---|---|---|
| `skip-link` (era `enlace-salto`) | `b47d036` | Nuevo. Los tres armazones lo traen cableado con el destino enfocable. |
| `tabs` | `f98fd3a` | Las flechas mueven el foco, más Home y End, y la relación pestaña–panel en las dos direcciones. |
| `sortable-table` | `c769aed` | El orden sale de un botón real: alcanzable con teclado, con aria-sort y región viva. |
| `segmented` | `62a51a2` | Respaldo de foco fuera de @supports y role=radiogroup con nombre. |
| `drawer + modal` (era `drawer`) | `d83e67d` | Ids deterministas, nombre accesible de respaldo y movimiento reducido respetado. |
| `file-dropzone` | `29bf1a8` | Se cierra la inyección en Alpine, aparece el foco, se anuncia el resultado y se valida el límite. |
| `input + select + switch` (era `input`) | `55d73ca` | El error se ata al campo con aria-describedby, convive con la ayuda, se anuncia por región viva y el id deja de salir de uniqid(). |
| `announcer` (era `anuncios`) | `12d9359` | Región viva compartida de la página, con polite y assertive separadas y presentes desde el primer render. |
| `error-summary` (era `resumen-errores`) | `12d9359` | Resumen tras un envío fallido: recuento en texto, cada error enlazado a su campo, y recibe el foco. |
| `textarea` (era `area-texto`) | `87deb6b` | Campo largo con contador en texto, error atado y anunciado, y crecimiento como mejora sobre el rows. |
| `checkbox` (era `casilla`) | `87deb6b` | Casilla nativa, nunca premarcada, con descripción atada y blanco de pulsación de 24 px. |
| `rut-input` (era `campo-rut`) | `370b625` | Formatea mientras se escribe y valida el dígito verificador con módulo 11; el error se dice en texto. |
| `date-input` (era `campo-fecha`) | `370b625` | Control de fecha nativo, con la ayuda en formato chileno y el rango desde/hasta coherente. |
| `sortable-table (selección en lote)` (era `seleccion-lote`) | `7ccdc3a` | Casillas nativas, selección por clave del registro y no por índice, y «seleccionar todo» que exige el conteo del servidor. |
| `table-header` (era `cabecera-tabla`) | `18bf15e` | La franja entre el título y la tabla, con el contador en texto que distingue el filtrado del total. |
| `empty-state` | `18bf15e` | Separa «no hay datos» de «el filtro no encontró nada», que para el funcionario son problemas opuestos. |
| `data-table` | `5881996` | La región desplazable se alcanza con teclado, las celdas saben su encabezado, y cabecera y primera columna fijas como opt-in. |
| `pagination` | `5881996` | Los extremos inertes dejan de ser enlaces, el apagado sale de un token y la página actual lleva aria-current. |
| `timeline` | `09cbf98` | El estado del hito deja de vivir solo en el color: etiqueta visible, más actor, aria-current=step, datetime ISO y el detalle en <details> nativo. |
| `diff-campos` (era parte de `bitacora-auditoria`) | `4d52ab2` | La tabla antes/después por campo, con agregado/modificado/suprimido legibles en texto. La pantalla completa sale del paquete: va en laravel-arcop-panel. |
| `stat` | `3e925f9` | 1) Correcciones #3 y #4 del juez (promover `.muni-num` y la clase oculta a resources/css/muni-ui.css): NO las implementé, y sostengo que el revisor tiene razón en que no es un problema de código sino de dictamen |
| `alert` | `dfe6f4d` | Acepto los cinco puntos del revisor; ninguno está objetivamente mal |
| `calendar` | `d7b7ca2` | Los tres defectos del revisor eran reales y los reproduje antes de tocar el componente: escribí primero las pruebas y fallaron exactamente en los tres (rejilla con `<template x-if>`, última regla `:hover` = `--off:hover` |
| `kbd` | `e9c459b` | Sobre lo refutado |
| `confirmar` | `9ad7807` | Sobre cada punto del revisor: (1) README, bloqueante: tiene razón en el hecho —el README no cambió—, pero el README está en la lista de archivos compartidos que no toco; la vía es `readmeFila`, y la del implementador ant |
| `cargando` | `e22e0fa` | Punto por punto del revisor |
| `conmutador-tema` | `15f156e` | 1) Bloqueante «(A) en muni-ui.css sin hacer»: el problema del revisor choca frontalmente con la regla del encargo «No edites resources/css/**», así que NO lo hice y lo entrego como parche exacto en pendiente |
| `sesion-expira` | `fe49e16` | QUÉ SE CORRIGIÓ Y POR QUÉ, punto por punto del revisor.

(1) TodosRenderican rojo por `expiraEn` sin defecto — NO le puse defecto: un `expiraEn` opcional dejaría una guardia inactiva en silencio (solo un console.warn) cu |
| `toast-host` | `f99a10e` | BLOQUEANTE (duration anula la persistencia y el piso): confirmado y arreglado |
| `densidad` | `c9e84e0` | QUÉ ARREGLÉ DEL REVISOR

1) BLOQUEANTE de la banda muerta (importante en su lista, pero es el defecto real): `.muni-st__danger td:first-child` no casaba con ninguna celda porque las filas salen de un `<template x-for>` q |
| `breadcrumb` | `95a1ee2` | BLOQUEANTE (slot `migas` en page-header) — aceptado y hecho |
| `tabs-ruta` | `95a1ee2` | Acepté cinco de los siete hallazgos, uno lo cerré de forma distinta a como lo pedía el revisor y otro lo cerré más allá de lo que pedía |
| `lista-descripcion` | `00e3930` | Los seis hallazgos del revisor son ciertos; ninguno estaba objetivamente mal, así que no descarté ninguno |
| `lista-registros` | `f147f4d` | CORREGIDO EL BLOQUEANTE (punto 4 de la corrección exigida, la parte de `timeline`) |
| `campo-clave` | `d4be1e2` | 1) MENOR #5 (borde en línea que «mata» el hover del botón base): el hallazgo está OBJETIVAMENTE MAL en su premisa y no lo «arreglé» como pedía |
| `pantalla-resultado` | `5262836` | El revisor tenía razón en todo lo que pude tocar |
| `pantalla-bloqueo` | `fcee017` | CÓMO CIERRO CADA PUNTO DEL REVISOR.

1) BLOQUEANTE (suite roja por `nombre` sin defecto y sin entrada en `propsObligatorias()`) |
| `formulario-tramite` | `5d078f2` | Acepto los cinco hallazgos menos uno, que explico abajo |
| `ajustes-cuenta` | `94b8b3a` | CORREGIDO EL BLOQUEANTE, Y ES EXACTAMENTE COMO LO DESCRIBIÓ EL REVISOR |
| `bandeja-trabajo` | `c9e84e0` | Hallazgo por hallazgo del revisor:

(1) Punto 5 del juez, «no hay pantalla fuera de Filament»: el REVISOR SE EQUIVOCA |
| `agenda-horas` | `58d6a93` | Cómo resolví cada punto del revisor:

1) BLOQUEANTE (una hora de otro día queda elegida) |
| `asistente` | `8f4c0b5` | Los bloqueantes e importantes del revisor eran correctos y los reproduje antes de arreglarlos.

1 |
| `plantilla-pantalla` | `75a5027` | Qué cambió respecto de la revisión:

1) **Bloqueante TodosRendericanTest.** No puedo editar ese archivo |
| `ring` | `e2986c1` | Cierre de lo que refutó el revisor.

BLOQUEANTE 1, barrida de las duraciones (punto 4 del juez):
- progress (.5s), chart-donut (.7s) y chart-bar (.6s) pasan a var(--muni-dur-slow, 600ms), igual que ring |
| `gob-escudo` | `e2986c1` | 1) Bloqueante (paso 3 entregado aunque estaba bloqueado): el revisor tiene razón |
| `nav-menu` + `nav-grupo` | `3e628ea` | El menú sale de un árbol con la regla de activo escrita una vez. El paquete no consulta permisos: los recibe ya evaluados, y esconder un ítem es cosmético, nunca autorización. |
| `dashboard-shell` + `sidebar` | `eb446a0` | El menú móvil no abría —el burger tenía @click sin ningún x-data antecesor— y la lateral cerrada seguía recibiendo el foco. Reproducido en vivo: Tab aterrizaba en un enlace a x=-228px. |
| `field` (prop muerta) | `d79d390` | Medido: cero consumidores pasan `name`. Se documenta como aceptada y sin efecto; emitir un `for` colgando habría convertido un contrato roto e inofensivo en una falla real de 4.1.2. |
| `hoja` (era `doc-imprimible`) | `b12f1db` | El paquete aprende a imprimir: hoja carta con membrete, folio, firma y pie numerado, más las reglas base de @media print en las dos hojas de estilo. Sin plantillas de certificado, acta ni oficio: esas las fija la Ley 19.880 y el municipio. |
| `tooltip` | `789d2a6` | La burbuja deja de ser decorativa, sin convertirse en el nombre del botón. Prueba: `AyudaBreveTest`. |
| `combobox` | `f16359e` | Solo la fase A: formularios fuera de Filament. Prueba: `BuscadorEnListaLargaTest`. |
| `popover` | `fab8085` | Sobre el atributo nativo `popover`, no sobre una reimplementación. Prueba: `PanelFlotanteTest`. |
| `checkbox-group` | `d79d390` | Grupo de casillas como un solo campo, con fieldset y legend. Prueba: `GrupoDeCasillasTest`. |
| `borde-de-superficie` | `e2986c1` | Token propio para el borde de las superficies flotantes. Prueba: `BordeDeSuperficieTest`. |
| `ficha-persona` | `425c6f7` | Como pidió el juez, no es componente: es la composición `demo/persona.html` sobre `description-list`, `pii`, `tabs` y `timeline`, con reglas de impresión. Prueba de las pestañas: `PatronPestanasTest`. |
| `vitrina` | `84f3568` | En `workbench/`, servida con `testbench serve` y generada recorriendo el directorio de componentes; `showcase.html` se borró en `425c6f7`. Pruebas: `VitrinaNavegableTest`, `GeneraVitrinaTest`. |

Todas llevan prueba que falla si el defecto vuelve, y la suite pasó de 48 a 100 pruebas.

## 1. Lo que quedó sin comprobar al podar

Las secciones 1 a 3 (reparaciones, componentes y composiciones que faltaban) quedaron vacías el
2026-11-30. El texto completo de cada ficha, con la objeción y la corrección exigida por su juez,
sigue en el historial de git de este archivo.

La poda comprobó, para cada una de las últimas siete fichas, que existe el componente o la
composición, su prueba y el commit que la cerró. **No se comprobó punto por punto la «corrección
exigida»** de `ficha-persona` (que al imprimir salgan todos los paneles; el evento
`muni-pii-revelado` sí está en `pii`) ni la de `vitrina` (el aviso de «no copiar tokens» en cada archivo de
`demo/`). Tampoco se midió nada en navegador. `combobox` cubre solo la fase A; la fase dentro de
Filament nunca se abrió como ficha.

## 4. Orden propuesto

Las ocho tandas están cerradas. Se dejan como registro del orden en que se hizo el trabajo.

Ocho tandas. La agrupación no es por tamaño sino por lo que comparten: piezas que se resuelven con
el mismo trabajo de foco, o que forman parte de la misma pantalla, van juntas porque separarlas
obliga a rehacer dos veces lo mismo.

### Tanda 1 — lo que hoy deja a alguien fuera

Son los defectos que impiden operar sin mouse o que dejan a un funcionario sin indicador de foco. No son mejoras: son cosas que hoy no se pueden hacer con el teclado. Van juntas porque las cinco se resuelven con el mismo trabajo de foco y de roles, y porque conviene medirlas de una sola pasada con la reja de accesibilidad.

- ~~`enlace-salto`~~ — hecho en `b47d036`
- ~~`sortable-table`~~ — hecho en `c769aed`
- ~~`tabs`~~ — hecho en `f98fd3a`
- ~~`file-dropzone`~~ — hecho en `29bf1a8`
- ~~`segmented`~~ — hecho en `62a51a2`
- ~~`drawer`~~ — hecho en `d83e67d`

### Tanda 2 — el cimiento de los formularios

Todo esto comparte una sola pieza: atar el error al campo y anunciarlo cuando llega por Livewire. Hacerlo una vez y aplicarlo a los siete es mucho más barato que repetirlo. El campo de RUT y el de fecha van acá porque son los dos formatos que el municipio escribe todos los días y hoy se resuelven a mano en cada sistema.

- ~~`input`~~ — hecho en `55d73ca`
- ~~`resumen-errores`~~ — hecho en `12d9359`
- ~~`anuncios`~~ — hecho en `12d9359`
- ~~`area-texto`~~ — hecho en `87deb6b`
- ~~`casilla`~~ — hecho en `87deb6b`
- ~~`campo-rut`~~ — hecho en `370b625`
- ~~`campo-fecha`~~ — hecho en `370b625`

### Tanda 3 — la tabla, que es la pantalla más usada del ecosistema

La tabla es donde el funcionario pasa el día. Van juntas porque la cabecera, la paginación y la selección en lote son piezas de la misma pantalla, y separarlas obliga a rehacer el mismo encabezado tres veces.

- ~~`data-table`~~ — hecho en `5881996`
- ~~`cabecera-tabla`~~ — hecho en `18bf15e`
- ~~`pagination`~~ — hecho en `5881996`
- ~~`seleccion-lote`~~ — hecho en `7ccdc3a`
- ~~`empty-state`~~ — hecho en `18bf15e`
- ~~`lista-registros`~~ — hecho, ver la sección 0

### Tanda 4 — lo que el municipio imprime y lo que la ley exige registrar

El paquete no tiene una sola regla de impresión y el municipio emite certificados, actas y oficios todos los días. La bitácora va en la misma tanda porque la Ley 21.719 pide trazabilidad de accesos y porque comparte con la línea de tiempo la forma de presentar sucesos fechados.

- ~~`doc-imprimible`~~ — hecho a medias a propósito en `b12f1db`: va la hoja, no las plantillas
- ~~`bitacora-auditoria`~~ — la pantalla sale del paquete a `laravel-arcop-panel`; de las tres piezas que dejó, `sortable-table` se cerró en `c769aed` y `diff-campos` en `4d52ab2`
- ~~`timeline`~~ — hecho en `09cbf98`

### Tanda 5 — buscar dentro de listas largas

El selector con búsqueda es el componente más caro de la lista y el que más se pide: hoy elegir a un vecino entre miles se hace con un `select` nativo. Va con el panel flotante y la ayuda breve porque los tres comparten el mismo problema de posicionamiento y de foco.

- ~~`combobox`~~ — hecho en `f16359e` (solo la fase A: formularios fuera de Filament)
- ~~`popover`~~ — hecho en `fab8085`
- ~~`tooltip`~~ — hecho en `789d2a6`

### Tanda 6 — armazón, navegación y densidad

El menú alimentado por configuración con permiso por ítem es lo que evita que cada sistema reescriba su navegación. La plantilla de pantalla va al final de la tanda porque solo tiene sentido cuando las piezas que compone ya existen.

- ~~`nav-menu`~~ — hecho, ver la sección 0
- ~~`nav-grupo`~~ — hecho, ver la sección 0
- ~~`sidebar`~~ — hecho, ver la sección 0
- ~~`dashboard-shell`~~ — hecho, ver la sección 0
- ~~`breadcrumb`~~ — hecho, ver la sección 0
- ~~`tabs-ruta`~~ — hecho, ver la sección 0
- ~~`densidad`~~ — hecho, ver la sección 0
- ~~`plantilla-pantalla`~~ — hecho, ver la sección 0

### Tanda 7 — pantallas completas

Composiciones que se arman con lo anterior. Ninguna se puede hacer bien antes de tener sus piezas, así que van al final. La vitrina cierra el ciclo: es lo que permite a otro equipo ver qué existe antes de inventar un componente nuevo.

- ~~`ficha-persona`~~ — hecho, ver la sección 0
- ~~`formulario-tramite`~~ — hecho, ver la sección 0
- ~~`bandeja-trabajo`~~ — hecho, ver la sección 0
- ~~`ajustes-cuenta`~~ — hecho, ver la sección 0
- ~~`asistente`~~ — hecho, ver la sección 0
- ~~`pantalla-resultado`~~ — hecho, ver la sección 0
- ~~`vitrina`~~ — hecho, ver la sección 0

### Tanda 8 — lo que puede esperar

Mejoras reales pero que no bloquean a nadie hoy, más dos piezas caras (el calendario y la agenda de horas) que conviene mirar recién cuando el resto esté firme.

- ~~`conmutador-tema`~~ — hecho, ver la sección 0
- ~~`campo-clave`~~ — hecho, ver la sección 0
- ~~`lista-descripcion`~~ — hecho, ver la sección 0
- ~~`cargando`~~ — hecho, ver la sección 0
- ~~`confirmar`~~ — hecho, ver la sección 0
- ~~`sesion-expira`~~ — hecho, ver la sección 0
- ~~`pantalla-bloqueo`~~ — hecho, ver la sección 0
- ~~`ring`~~ — hecho, ver la sección 0
- ~~`stat`~~ — hecho, ver la sección 0
- ~~`alert`~~ — hecho, ver la sección 0
- ~~`toast-host`~~ — hecho, ver la sección 0
- ~~`gob-escudo`~~ — hecho, ver la sección 0
- ~~`calendar`~~ — hecho, ver la sección 0
- ~~`agenda-horas`~~ — hecho, ver la sección 0
- ~~`kbd`~~ — hecho, ver la sección 0


## 5. Lo que se descartó

Ninguno. Es un resultado que hay que mirar con desconfianza, no un elogio de los candidatos: como
dice la advertencia inicial, ningún juez rechazó nada. Los analistas sí descartaron opciones dentro
de sus propios informes de dominio, que están en la carpeta de trabajo de la fase.

Si algo de esta lista no debe construirse, la decisión es tuya y este documento no la tomó por ti.
