# Actualización histórica del esquema — 4 de diciembre de 2026

Ejecución reproducible: `bin/verify-historical-upgrade.ps1` desde la raíz del proyecto, con Docker y el servicio Compose `app` disponibles.

La comprobación creó un contenedor PostgreSQL 16 efímero en la red Compose, sin montar ni utilizar el volumen persistente del proyecto. El esquema anterior provino del commit Locador V1 `02c2d38aeddf3b1c5c80bda3611e3995622d88b1`. Se aplicaron sus migraciones y seeds, se insertaron datos sintéticos y luego se aplicó dos veces el esquema/seeds de la rama actual.

## Datos sintéticos antes de actualizar

| Registro | Cantidad |
| --- | ---: |
| Usuarios (trabajador, responsable, locador, practicante) | 4 |
| Solicitudes | 1 |
| Asignaciones | 1 |
| Historial | 1 |
| Tareas | 1 |
| Relaciones de supervisión | 1 |

## Resultado

| Verificación | Resultado |
| --- | --- |
| Conservación de usuarios, solicitud, asignación, historial, tarea y supervisión | Pasó |
| Autor, fecha, oficina y estado capturados en el movimiento histórico | Pasó |
| Permiso base `request.create` del rol trabajador | Pasó |
| El locador conserva acceso a la solicitud con asignación activa | Pasó |
| Reaplicar migraciones no duplica registros ni operaciones | Pasó; 23 migraciones/seeds registradas en ambas ejecuciones |

El script termina con error si falla alguno de estos chequeos. El contenedor temporal se detuvo al terminar; no se borraron contenedores ni volúmenes persistentes del proyecto.
