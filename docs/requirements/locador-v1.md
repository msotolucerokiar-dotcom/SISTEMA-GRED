# Especificación funcional inicial — Locador CSI
**Proyecto:** SISTEMA-GRED · GRED Lambayeque
**Versión:** 1.0 — propuesta de trabajo, 29/11/2026
**Estado:** lista para implementación incremental y posterior validación con el responsable del CSI y el locador. No equivale a aprobación institucional.

## 1. Objetivo y alcance
Centralizar la recepción, asignación, atención, seguimiento y documentación de solicitudes de servicios TI. El locador tiene múltiples responsabilidades y normalmente trabaja solo (en ocasiones hay dos locadores). Se optimiza la rapidez, la trazabilidad y la comunicación con el ingeniero responsable, sin imponer aprobaciones repetitivas ni limitar la cantidad de locadores a uno.

El término general es **solicitud**; una incidencia, una consulta o un servicio solicitado son variantes. El sistema registra intervenciones; no ejecuta operaciones sobre redes, servidores, antivirus o cuentas externas. No incluye inventario integral, compras, integraciones con Patrimonio o WhatsApp, monitoreo de infraestructura, mantenimiento preventivo autónomo, actividades internas no vinculadas a solicitudes ni informes contractuales específicos hasta validar su necesidad.

## 2. Actores y responsabilidades
| Actor | Responsabilidad |
|---|---|
| Responsable del CSI | Asigna/reasigna, supervisa, autoriza permisos, recibe comunicaciones, gestiona impedimentos que requieren coordinación institucional; puede asumir atenciones cuando el locador está ausente. |
| Locador | Atiende solicitudes asignadas; registra intervenciones y resultados; informa al responsable. Puede corregir clasificación y registrar solicitudes recibidas directamente si dispone de permisos; supervisa a practicantes asignados a él. |
| Practicante | Realiza tareas de una solicitud bajo supervisión; presenta resultados para validación. |
| Trabajador GRED | Solicita ayuda y consulta el progreso y la solución que le corresponde. |

**Rol visible:** Locador. **Código interno:** `technician` (representa el perfil de autorización, no una modalidad contractual). Mantener IDs y referencias existentes. No crear un segundo rol equivalente.

## 3. Requisitos funcionales y aceptación
| ID | Requisito | Criterio de aceptación | Base |
|---|---|---|---|
| RF-L01 | Consultar bandeja propia, buscar por código/asunto/oficina y filtrar/ordenar | Solo asignaciones autorizadas; urgentes primero, sin prioridad al final; desempate por antigüedad cuando se ordena por prioridad; filtros y paginación conservados. | Confirmado + orden propuesto |
| RF-L02 | Registrar solicitudes en nombre de terceros, por permiso | Solicitante y registrador diferenciados; oficina y canal documentados; no autoasignar sin autorización; avisar al responsable. | Necesidad confirmada; permiso propuesto |
| RF-L03 | Corregir tipo/categoría/prioridad con permiso | Cambios auditados y comunicados al responsable; no modificar identificador. | Confirmado |
| RF-L04 | Iniciar atención | Solo responsable asignado autorizado; historial y aviso al ingeniero; admite concurrencia de atenciones sin exclusividad provisional. | Confirmado + concurrencia provisional |
| RF-L05 | Registrar atención rápida | Una única operación puede iniciar y solucionar una solicitud pendiente asignada; exige solución breve útil, diagnóstico cuando aporta valor y modalidad; registra eventos y resultado atómicamente, sin inventar duración ni obligar a repetir textos. | Propuesto, basado en atenciones sencillas |
| RF-L06 | Registrar avances | Opcionales; no cambian el estado; conservan actor, fecha y nota. | Confirmado |
| RF-L07 | Poner en espera y reanudar | Motivo y descripción obligatorios; no se considera resuelta; conserva responsable; aviso al ingeniero al entrar en espera; reanudación registrada. | Confirmado |
| RF-L08 | Comunicar impedimento/derivación | Registra hechos y comunica al responsable; no crea un proceso de compra o trámite externo ni asigna culpas. | Confirmado; detalle propuesto |
| RF-L09 | Registrar solución | Solo responsable autorizado; solución obligatoria; si hay tareas abiertas o pendientes de validación, bloquear con explicación; comunicar al responsable y trabajador. | Confirmado; cierre sin aprobación provisional |
| RF-L10 | Cancelar solicitud | Permiso específico, justificación obligatoria, confirmación, tratamiento explícito de tareas abiertas y auditoría; no borrar registros. | Provisional |
| RF-L11 | Reabrir solicitud solucionada | Permiso específico, justificación, conservar soluciones anteriores, restablecer atención bajo asignación válida; notificar. | Provisional |
| RF-L12 | Gestionar colaboración | Solo practicantes asignados bajo supervisión autorizada; delegar, revisar, devolver con motivo, validar y cancelar conforme a permisos; conservar versiones o eventos de trabajo. | Confirmado; mecanismo de relación propuesto |
| RF-L13 | Consultar validaciones pendientes | Solo tareas bajo su responsabilidad; acceso al expediente autorizado; contador de tareas, no de solicitudes. | Confirmado |
| RF-L14 | Consultar Mi actividad | Eventos propios y resúmenes de intervenciones anteriores, incluso tras reasignación; no recuperar acceso al expediente completo de terceros por ese solo hecho. | Propuesto |
| RF-L15 | Consultar notificaciones | Avisos dirigidos a la cuenta, estado leído/no leído, enlaces autorizados. | Confirmado |
| RF-L16 | Registrar código patrimonial | Opcional, cuando sea pertinente; texto, no integración ni inventario obligatorio; no usar como código de solicitud. | Confirmado |
| RF-L17 | Consultar expediente y evidencias del solicitante | Datos de ubicación, descripción, clasificación, intervenciones y adjuntos según autorización; notas internas separadas de resumen visible al solicitante. | Confirmado + visibilidad propuesta |
| RF-L18 | Resumen operativo | Contar por atender, en atención, en espera y tareas por validar; filtros coherentes con cada número; distinguir solicitudes de tareas. | Propuesto |

## 4. Reglas de negocio y ciclo de vida
Estado de atención y asignación son dimensiones distintas. La etiqueta «Registrada» se deriva de solicitud pendiente sin asignación; «Por atender» de pendiente asignada. No crear estados redundantes por esas etiquetas.

| Estado interno | Etiqueta | Regla |
|---|---|---|
| `pending` | Registrada / Por atender | Sin asignación / con asignación vigente, respectivamente. |
| `in_progress` | En atención | Intervención iniciada. Permitir varias en paralelo provisionalmente. |
| `waiting` | En espera | Existe impedimento documentado; conserva responsable. |
| `resolved` | Solucionada | Solución documentada; avisar, sin aprobación adicional obligatoria provisionalmente. |
| `cancelled` | Cancelada | Solo permiso y motivo; terminal. |
| `closed` | Cerrada | Compatibilidad con datos históricos; no añadir cierre formal hasta validar su política. |

Transiciones propuestas: `pending → in_progress → resolved`; `in_progress → waiting → in_progress`; atención rápida `pending → in_progress → resolved` en una transacción y sin tiempos ficticios; cancelación desde estados activos por permiso; reapertura `resolved → in_progress` por permiso con asignación válida. No permitir cerrar directamente una espera sin reanudarla o una solución con tareas pendientes. No borrar casos ni soluciones. La reasignación es independiente y conserva eventos, incluyendo tratamiento de tareas abiertas explícito; no eliminar sus resultados. Evitar cambios de estado o asignación sin autorización. Si se revoca acceso o se reasigna durante una edición, rechazar la mutación y comunicarlo.

**Comunicar no equivale a aprobar.** Informar al ingeniero sobre inicio, reclasificación, impedimento, solución, registro por tercero, cancelación y reapertura; avances disponibles en historial, sin notificar cada edición menor. Evitar duplicar notificaciones o exponer notas internas al trabajador. El trabajador recibe progreso comprensible y solución, no credenciales ni detalles de infraestructura sensibles.

## 5. Matriz de permisos propuesta
| Operación | Locador | Responsable CSI |
|---|---|---|
| Leer asignadas, iniciar, avances, espera/reanudación, resolver, actividad propia | Base; restricción de propiedad y estado | Sí, según atribuciones; puede atender asignaciones propias |
| Registrar por tercero | Concesión específica | Sí |
| Clasificar y priorizar | Concesión específica | Sí |
| Cancelar/reabrir | Concesión específica, provisional | Sí, provisional |
| Asignar/reasignar | Concesión específica, no automática | Sí |
| Delegar tareas | Concesión + practicante autorizado bajo supervisión | Sí |
| Devolver/validar trabajo | Relación de supervisión y tarea autorizada | Sí |
| Reportes institucionales | Concesión específica | Sí |
| Administrar usuarios, permisos y relaciones de supervisión | No | Sí |

Reutilizar permisos actuales cuando representen exactamente la misma operación. Añadir únicamente los permisos que falten; documentar si categoría y prioridad comparten `request.classify`. Una concesión no debe ampliar implícitamente el alcance de lectura a todos los expedientes. Aplicar autorización en servidor y no solo en botones. No permitir autoasignación por defecto al registrar una solicitud; requiere permiso de asignación.

## 6. Datos y clasificación
| Dato | Regla |
|---|---|
| ID interno | Inmutable, clave técnica. |
| Código público | Nuevos: `CSI-AAAA-NNNNNN` (secuencia atómica vigente, año America/Lima). No reiniciar correlativo ni renumerar registros de uso real; aceptar SOL heredados y mantener enlaces/notificaciones anteriores. |
| Solicitante / registrado por | Identidades independientes; si es autorregistro coinciden. Para histórico no atribuir un registrador sin evidencia; reutilizar actor de creación cuando sea verificable. |
| Oficina | Obligatoria; sugerir la del solicitante si existe, permitir ubicación efectiva distinta. |
| Asunto / descripción | Obligatorios; comprensibles para usuarios no técnicos. |
| Canal | Web, llamada, WhatsApp, presencial, otro; históricos desconocidos quedan como no registrados. |
| Tipo | Incidencia, solicitud de servicio, consulta; requerimiento técnico puede ser subtipo de servicio (evitar duplicidad). Clasificación por CSI. |
| Categoría | Dominio tecnológico, independiente del tipo y prioridad. |
| Prioridad | P1 Crítica, P2 Alta, P3 Media, P4 Baja. Valores internos compatibles `urgent`, `high`, `normal`, `low`; no invertir los códigos existentes ni su significado. |
| Modalidad | Presencial o remota; informar al registrar intervención, no exigir al trabajador. |
| Código patrimonial | Opcional. No almacenar contraseña ni secretos en campos libres. |
| Registro / intervención | Timestamps del servidor; fecha efectiva opcional si se registra posteriormente y se conoce. No derivar duración a partir de un registro retroactivo. |
| Diagnóstico / solución / notas | Solución obligatoria; diagnóstico y avances proporcionales a la complejidad; separar contenido interno y visible al trabajador. |

Categorías propuestas: hardware y periféricos; software y sistemas; redes y conectividad; impresión y escaneo; cuentas y accesos; correo corporativo; seguridad informática; servidores y servicios TI; orientación y capacitación; otros servicios TI. Mantenimiento preventivo/correctivo se registra como tipo de trabajo o intervención, no necesariamente como categoría tecnológica paralela. Catálogo histórico debe conservarse; mapear solo equivalencias verificadas y permitir desactivar sin perder referencias. P1: impacto crítico o servicio esencial interrumpido; P2: trabajo importante bloqueado; P3: afectación parcial; P4: programable. Criterios orientativos a validar, no SLA.

## 7. UX y diseño
Identidad: Refined Industrial Tech / Graphite & Petroleum. Tokens: grafito #222B2B, petróleo #164E4A, acento #287D76, mineral #DDE8E4, fondo #F4F5F2, superficie #FFFFFF, texto secundario #5C6965, borde #DCE2DE. Inter y IBM Plex Mono (fallback local si no disponibles), iconos SVG lineales consistentes. Sin dependencias de pago. Componentes claros, foco visible, WCAG 2.2 AA como objetivo, interacción por teclado y responsive desktop-first. No comunicar un estado únicamente por color.

- Inicio: cuatro indicadores de trabajo (por atender, en atención, en espera, tareas por validar), atención destacada con acceso a las demás, bandeja de trabajo maestro-detalle. Si no hay atención activa, mostrar siguiente acción útil; no destacar una espera como atención en curso.
- Mis atenciones: bandeja completa con expedientes; filtros activos, pendientes, en atención, en espera y solucionadas/canceladas si corresponde. Evitar duplicar una bandeja idéntica: inicio puede ser vista resumida del mismo módulo.
- Validaciones: visible solo si la relación/permiso lo permite; distinguir tareas de solicitudes.
- Mi actividad: historial personal con acceso limitado, no un listado de asignaciones vigentes renombrado.
- Notificaciones y perfil: reutilizar módulos reales, tematizar su contexto. Registrar solicitud visible únicamente con permiso.
- Acciones: pendiente → iniciar o registrar atención rápida; en atención → resolver, avance, espera; espera → reanudar; solucionada → reapertura autorizada. Cancelar como acción secundaria con motivo, no CTA principal. Expediente ofrece datos completos, tareas e historial.

## 8. Decisiones pendientes y límites
| ID | Pendiente | Tratamiento inicial |
|---|---|---|
| P01 | Evidencias del locador | No desarrollar subida específica; usar evidencias del solicitante. |
| P02 | Informes contractuales | No implementar módulo nuevo; conservar trazabilidad para futuros informes. |
| P03 | SLA o plazos formales | No inventar tiempos límite, semáforos de vencimiento ni sanciones. |
| P04 | Actividades internas / mantenimiento programado | Fuera de alcance. |
| P05 | Política de cierre y reapertura | Reapertura provisional con permiso y motivo; resolución notificada sin aprobación formal. |
| P06 | Cancelación y permisos exactos | Provisional; concesión por responsable, no otorgar extras automáticamente. |
| P07 | Atención simultánea | Admitir provisionalmente; revisar con usuarios. |
| P08 | Supervisión y reasignación de tareas | Validar relación de supervisión y qué hacer con trabajos abiertos al reasignar; hasta entonces preservar reglas existentes y no ampliar acceso. |
| P09 | Catálogos y oficinas reales | No inventar datos oficiales; validar catálogo y usar datos existentes. |

## 9. Referencias de la versión preliminar
Lectura estática de rama main, árbol 3e84ba99b2c3f1de66fb9b2fc770d882d6607e90; no se ejecutó el sistema. Revalidar HEAD antes de editar.
- [Modelo y migraciones](https://github.com/msotolucerokiar-dotcom/SISTEMA-GRED/tree/main/database)
- [Panel actual](https://github.com/msotolucerokiar-dotcom/SISTEMA-GRED/blob/main/src/Presentation/Views/technician-dashboard.php)
- [Repositorio de asignaciones](https://github.com/msotolucerokiar-dotcom/SISTEMA-GRED/blob/main/src/Infrastructure/Persistence/PdoAssignedRequestRepository.php)
- [Rutas](https://github.com/msotolucerokiar-dotcom/SISTEMA-GRED/blob/main/public/index.php)
- [Decisiones anteriores](https://github.com/msotolucerokiar-dotcom/SISTEMA-GRED/blob/main/docs/decisiones.md)

Fuente funcional: descripción de funciones del locador y respuestas a las 19 preguntas proporcionadas por la estudiante. Las propuestas de ingeniería no constituyen requisitos aprobados por la GRED.
