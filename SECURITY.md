# Política de seguridad

## Cómo reportar una vulnerabilidad

**No abras un issue público ni un pull request para reportar una vulnerabilidad.**
Un reporte público deja expuestos a los sistemas que instalan este paquete antes de
que exista una corrección.

Repórtala de forma privada con el **reporte privado de vulnerabilidades de GitHub**:

1. Entra a la pestaña **Security** de este repositorio.
2. Elige **Report a vulnerability** (en *Advisories*).
3. Completa el formulario: el aviso queda visible solo para quienes mantienen el
   repositorio y para ti.

Si esa opción no aparece en el repositorio, abre un issue que diga solo que necesitas
un canal privado para reportar un problema de seguridad, **sin detalles técnicos**, y
quien mantiene el paquete te indicará cómo seguir.

## Qué incluir

- El componente, archivo o clase afectada y la versión (etiqueta) en que lo viste.
- Los pasos para reproducirlo o una prueba de concepto mínima.
- El impacto que crees que tiene (por ejemplo, XSS, filtración de datos personales,
  omisión de un permiso).

No incluyas datos personales reales de terceros en el reporte; usa datos de ejemplo.

## Qué esperar

Quien mantiene el paquete confirma la recepción, evalúa el reporte y coordina contigo
la corrección y su publicación por el mismo aviso privado. La corrección sale en una
versión nueva del paquete y se anota en `CHANGELOG.md`.

## Versiones con soporte

Este paquete usa versionado 0.x: solo la última versión publicada recibe correcciones
de seguridad.
