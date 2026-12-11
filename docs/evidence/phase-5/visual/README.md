# Inspección visual autenticada

Fecha: 10 de diciembre de 2026. Entorno: Compose `gred-phase5-validation`, con PostgreSQL y uploads en volúmenes de prueba aislados; Edge headless inició sesión por los formularios reales. La base contiene únicamente usuarios, solicitudes y tareas sintéticos.

## Responsable CSI

`manager/` conserva 21 capturas de escritorio a 1440 px y cinco pantallas principales a 320, 375, 768, 1024 y 1280 px: 46 PNG en total. Las rutas comprobadas cubren vista general, bandeja, expediente, alta ordinaria y retrospectiva, Mis atenciones, atención técnica propia, Equipo CSI, transferencias individual y por lote, tareas y validaciones, informes, usuarios, roles, oficinas/catálogos, auditoría, actividad, ayuda, notificaciones y perfil.

La captura `individual-transfer-1440.png` enfoca el disclosure de asignación del expediente. `batch-transfer-1440.png` muestra el formulario transaccional con tareas abiertas. Los fragmentos de oficinas y categorías usan la misma pantalla de administración con sus anclas.

## Locador CSI V1

`locador/` conserva 11 capturas de escritorio y cuatro pantallas principales a 320, 375, 768, 1024 y 1280 px: 31 PNG. Incluye jornada, Mis atenciones, expediente, atención rápida, validaciones de tareas, actividad, informes personales, perfil y notificaciones. Se comprobó que `/csi/intern-supervision` continúa restringida al locador (403 esperado); la validación de tareas asignadas sí está disponible en `/technician/validations`.

`quick-attention-1440.png` muestra la página operativa enfocada para autoasignación, con identidad CSI y retorno al panel. Es la única pantalla del flujo capturada sin sidebar técnico, por diseño de esa ruta.

## Métricas del navegador

Las inspecciones JSON indican cero estados HTTP inesperados y cero desbordamientos horizontales del documento en las 77 capturas. Informes se midió a 320, 375, 768, 1024, 1280 y 1440 px. Los carriles y tablas que precisan más anchura mantienen desplazamiento local.

Cada `inspection.json` guarda URL, título, rol de layout, navegación activa, viewport y dimensiones del documento, cantidad de controles, estructura de landmarks, y hallazgos de teclado y movimiento reducido. `manager/inspection.json` también registra resultados de exportación.

No hay capturas de cuentas reales, ni cookies, sesiones o credenciales en esta carpeta.
