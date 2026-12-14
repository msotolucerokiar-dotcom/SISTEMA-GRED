# Informe ejecutivo

**Fecha de cierre local:** 14/12/2026 (mediciones iniciadas el 13/12). **Base:** `b34378bbb11e49a6a3b01d76ae1f530ea37f3513`. **Alcance:** preparación técnica para validación institucional, exclusivamente en entornos efímeros.

Se inspeccionaron autenticación, sesiones, permisos, privacidad de recursos, cabeceras/configuración web, dependencias, accesibilidad automatizable, comportamiento responsive, rendimiento, concurrencia, integridad y restauración. La auditoría no modificó PHP/CSS/JavaScript/SQL del producto ni instaló dependencias. Se corrigió el generador de fixtures porque producía claves de adjunto incompatibles con el formato del almacenamiento privado; se repararon únicamente registros y archivos sintéticos.

## Resultado

- PHPUnit: **81 pruebas, 1.861 aserciones, 0 fallos/errores**; 6:59.084, PHP 8.3.37 y PHPUnit 11.5.57.
- E01–E26: escenarios vinculados a pruebas de integración existentes y matriz Fase 5; regresión completa ejecutada en una base limpia. La tabla fuente sigue disponible en [`../v2-phase-5-integracion/escenarios-integrales.md`](../v2-phase-5-integracion/escenarios-integrales.md).
- Seguridad de dependencias: Composer sin advisories; npm sin vulnerabilidades reportadas (77 dependencias auditadas).
- Visual autenticado: 4 perfiles, 17 pantallas/variantes, 6 tamaños nominales entre 320 y 1440 px, 102 observaciones y 34 capturas. Cero desbordamientos; cero controles de formulario sin nombre detectados; sin excepciones JS ni violaciones CSP. Un 403 de reportes del técnico es esperado por falta de `report.personal`.
- Concurrencia: autoasignación simultánea de dos técnicos produjo un ganador/409; dos envíos simultáneos con el mismo token de trabajador convergieron al mismo caso. A 5/10/20 sesiones HTTP, 0 respuestas fallidas en 5 rondas por nivel.
- Restauración: los conteos y hashes de 10.000 solicitudes/100 archivos coinciden; trabajador autenticado consultó un caso y descargó el PDF; anónimo y otro trabajador recibieron 404; el CSV de informes restaurado coincide byte por byte con el origen. Dump/staging: 4,36 s; pg_restore: 3,82 s; almacenamiento: 1,53 s en Docker Desktop.
- Build de assets y comprobación de los seis pares de color documentados pasaron. Se conservó la advertencia no bloqueante de `caniuse-lite` desactualizado.

## Dictamen y pendientes

**B — apto condicionado a pendientes no bloqueantes.** No se confirmaron vulnerabilidades críticas/altas ni defectos esenciales pendientes. Se condiciona la siguiente puerta a: validar políticas de sesión/HTTPS y operación institucional; evaluación humana de contraste, lector de pantalla, ampliación 200/400% y comprensión por trabajadores; análisis de rendimiento frente a requisitos aprobados; ampliar concurrencia de escrituras; aceptar el sistema con usuarios/product owner. No se declara conformidad WCAG, SLA, RPO/RTO, disponibilidad ni despliegue.

Detalle en [`dictamen.md`](dictamen.md), [`matriz-riesgos.md`](matriz-riesgos.md) y [`limitaciones.md`](limitaciones.md).
