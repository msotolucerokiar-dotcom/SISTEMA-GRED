# Actualización histórica aislada — Fase 5

Ejecución final: 10 de diciembre de 2026. Script: `bin/verify-historical-upgrade.ps1`.

## Resultado

La verificación terminó correctamente en PostgreSQL efímero, sin montar ni modificar los volúmenes persistentes del proyecto. Se actualizó una base de datos sintética desde el commit histórico `02c2d38aeddf3b1c5c80bda3611e3995622d88b1` hasta el esquema vigente, y se comparó con una instalación limpia. Ambas rutas aplicaron 23 migraciones; la repetición de las migraciones resultó idempotente.

El fixture incluyó 6 usuarios, 6 solicitudes, 3 asignaciones, 8 acciones de historial, 4 tareas, 2 relaciones de supervisión, 1 permiso delegado, 2 eventos de permisos y 1 solución. Los controles verificaron la conservación de usuarios activos e inactivos, casos y estados, relaciones y reasignaciones, autoría/fecha/contexto del historial, estados de tareas, supervisión, permisos y su auditoría, soluciones, identificadores y acceso del Locador. Los 23 controles de la actualización histórica y los 23 controles de la instalación limpia finalizaron en verdadero.

La prueba es reproducible desde PowerShell en la raíz del repositorio:

```powershell
.\bin\verify-historical-upgrade.ps1
```

## Límite del esquema histórico

El commit inicial no contiene `requests.effective_at`. No se inventó una fecha efectiva para completar el fixture: el esquema histórico solo permite comprobar el registro retrospectivo mediante su acción de historial. Por tanto, la conservación de una fecha efectiva retrospectiva dedicada no puede probarse para ese esquema de origen. La atribución por fecha efectiva sí está cubierta por las pruebas de persistencia del esquema vigente.

## Aislamiento y datos

Todos los registros usados son sintéticos. La ejecución usó un contenedor PostgreSQL temporal sin volumen del proyecto; no borró volúmenes existentes ni accedió a la base persistente local.
