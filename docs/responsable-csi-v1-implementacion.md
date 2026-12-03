# Responsable CSI V1 — implementación integrada

## Resultado

Se integró el alcance funcional de Responsable CSI V1 sobre la base que contiene Locador V1. La integración conserva los flujos técnicos existentes y cubre el panel operativo, la bandeja de intervención, asignaciones y transferencias seguras, atención propia, disponibilidad, supervisión y tareas, historial, notificaciones, reportes, administración de usuarios y catálogos.

La aplicación conserva las rutas existentes y concentra las reglas en autorización del servidor, casos de uso y repositorios. Las cuatro migraciones nuevas son aditivas. Se agregó un seed posterior al catálogo base porque el ejecutor crea los roles mediante seeds después de las migraciones; así las instalaciones limpias reciben los permisos base del Responsable.

## Decisiones de acceso

- `request.assign` y `report.view` quedan reservados al rol `csi_manager`. La autorización también comprueba el rol para neutralizar grants antiguos que pudieran seguir guardados en una base existente.
- `request.self_assign`, `request.self_assign_registered` y `request.retrospective` son capacidades separadas y se verifican en cada ruta. Tomar una solicitud elegible no habilita la bandeja global ni el expediente antes de asignarse.
- La clasificación delegada sigue limitada al recurso asignado. El reporte personal no da acceso a reportes globales.
- La transferencia de tareas exige elegir una política por tarea; no cancela trabajo pendiente silenciosamente.
- El estado `waiting` y las tareas enviadas a validación son conceptos separados.
- Los registros históricos conservan la fecha efectiva y la fecha de captura; la autorización para abrir un expediente depende de la asignación activa.

## Cambios principales

- Migraciones `015_responsable_csi_foundations.sql` a `018_responsable_csi_audit_and_continuity.sql` y seed `003_responsable_csi_permissions.sql`.
- Vistas funcionales del Responsable y de solicitudes; sin incorporar paneles de demostración ni imágenes con casos ficticios.
- Registro de solicitudes en nombre de trabajadores, clasificación y asignación inicial, así como registro retrospectivo auditado.
- Continuidad de cuentas con trabajo pendiente, transferencia de tareas con política explícita, disponibilidad y supervisión.
- Historial, reportes operativos y exportaciones con autorización por rol y filtros.
- Paleta azul institucional acordada para la interfaz del Responsable, compartida con Locador; no representa una certificación de colores oficiales.

## Verificación ejecutada

Ejecución: 3 de diciembre de 2026. Entorno Docker aislado, PostgreSQL 16.15, PHP 8.3.37, PHPUnit 11.5.57.

- `composer test`: **64 pruebas, 1,023 aserciones, 0 fallos**.
- Las pruebas de integración cubren las rutas HTTP, autorización, asignación, clasificación, exportaciones, cuentas, tareas, validaciones, notificaciones y operaciones persistentes.
- `php -l` en los archivos PHP de `src`, `public`, `bin` y `tests`: sin errores.
- `docker compose config --quiet`: correcto.
- `npm.cmd run build:assets`: correcto; Tailwind informó que `caniuse-lite` está desactualizado.
- Revisión visual de la vista general en 1440, 1024, 768 y 390 px: no se detectó desbordamiento horizontal de página. La inspección visual encontró columnas comprimidas en la tarjeta de carga; se ajustó la distribución del ancho y se comprobó de nuevo el componente renderizado en escritorio y móvil.
- Instalación limpia: las migraciones y seeds terminaron sin error. La base existente del proyecto no se utilizó para las pruebas.

La suite se ejecutó en una base temporal sin puertos publicados y en un proyecto Compose distinto del entorno de desarrollo. El volumen y los contenedores de ese proyecto se conservaron para evitar borrar datos por automatismo.

## Estado y límites

- Publicado en `main` el 3 de diciembre de 2026, sin force-push. El SHA remoto se confirma en la entrega de esta implementación.
- GitHub no reportó status checks para el commit publicado (`statuses: []`); la ausencia de checks no se considera una aprobación de CI.
- Las políticas que dependen de aprobación institucional siguen identificadas como provisionales: alcance de autoasignación, política de transferencia, altas delegadas, catálogos y formato oficial de reportes.
- La aprobación expresada previamente sobre la revisión del Locador no se presenta como aceptación institucional del panel Responsable.
- La cuenta Responsable real, sus credenciales y permisos deben configurarse en el entorno propio. No se incluyen usuarios de prueba ni datos personales en el repositorio.
