# Auditoría correctiva — Responsable CSI V1

Este documento registra correcciones de la rama de desarrollo anterior. El estado integrado y las comprobaciones vigentes se mantienen en [Responsable CSI V1 — implementación integrada](responsable-csi-v1-implementacion.md).

## Hallazgos corregidos

- Las reasignaciones con tareas abiertas requieren una política explícita; la cancelación con motivo queda registrada.
- La carga de trabajo distingue el estado de solicitud `waiting` de las tareas pendientes de validación e incluye las solicitudes en espera en los totales activos.
- El indicador de 48 horas se presenta como ausencia de actualización, no como incumplimiento de un SLA no aprobado.
- Se conectaron a rutas funcionales la autoasignación autorizada, la disponibilidad, el registro retrospectivo, las altas delegadas de trabajadores, la auditoría administrativa y la gestión de catálogos.
- Los permisos globales `request.assign` y `report.view` quedan reservados a `csi_manager`, incluso si existen grants antiguos en una base actualizada.
- La instalación limpia asigna permisos iniciales del responsable mediante un seed posterior a la creación de roles.

## Verificación integrada

- Fecha: 3 de diciembre de 2026.
- Docker Compose de pruebas aislado de la base local persistente.
- PHP 8.3.37, PostgreSQL 16.15 y PHPUnit 11.5.57.
- `composer test`: **64 pruebas, 1,023 aserciones, 0 fallos**.
- `composer validate --no-check-publish`: válido.
- `npm.cmd run build:assets`: correcto. Tailwind informa que `caniuse-lite` está desactualizado.
- `php -l` en `src`, `public`, `bin` y `tests`: sin errores de sintaxis.
- Migraciones y seeds aplicados a base temporal limpia; no se usó ni modificó la base persistente local.
- La vista del responsable se inspeccionó a 1440, 1024, 768 y 390 px. Se ajustaron las anchuras de la tabla compacta de carga; el componente actualizado se volvió a renderizar a escritorio y móvil.

## Límites

La revisión técnica no equivale a aceptación institucional. Siguen pendientes de confirmación las políticas de autoasignación y alta delegada, la política preferida de transferencia de tareas, los catálogos oficiales y el formato institucional de reportes. No se publicaron credenciales, datos personales reales ni capturas con información de usuarios.
