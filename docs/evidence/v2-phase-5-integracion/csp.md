# Verificación CSP e interacciones locales

Se conserva la política CSP existente (`script-src 'self'`). Se retiraron scripts inline de creación de solicitudes y administración de usuarios, y handlers inline en filtros CSI, formulario de reportes, fila de usuarios, filtros y acciones del Locador. El comportamiento se delega al recurso local `public/assets/csp-interactions.js`, cargado por los shells existentes de Responsable CSI y Locador CSI.

Comprobaciones:

- `rg -n '<script(?![^>]*src=)|\bon(click|change|submit|input|keydown|load|error)=' src/Presentation public --pcre2`: sin hallazgos en las vistas objetivo.
- `node --check public/assets/csp-interactions.js`: correcto.
- Navegador Edge autenticado: formularios dependientes, selector de período, divulgación de fila de usuario, filtros que envían por cambio y formularios de confirmación; cero violaciones CSP reportadas por los recorridos.
- Prueba HTTP CSI confirma el recurso externo y ausencia de scripts inline en las páginas verificadas.

Esto acredita interacciones cubiertas por la suite visual y rutas enumeradas; no es auditoría completa de CSP de cada página/tercero ni prueba de penetración.
