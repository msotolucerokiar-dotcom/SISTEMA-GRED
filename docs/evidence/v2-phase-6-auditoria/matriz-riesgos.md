# Matriz de riesgos residuales

| Riesgo | Probabilidad / impacto | Nivel | Tratamiento / dueño recomendado | Condición |
|---|---|---|---|---|
| Portal expuesto con cookies sin `Secure` o sin TLS | Posible / alto | Medio | Operaciones: TLS, proxy confiable, `SESSION_SECURE=1`, verificar redirecciones/cabeceras en el destino | Antes de acceso externo |
| Política de expiración de sesión no definida/validada | Posible / medio | Medio | Seguridad/CSI: acordar inactividad y duración absoluta; configurar y probar entorno destino | Antes de aceptación operativa |
| Interacción inaccesible para algunos usuarios | Posible / alto | Medio | UX/accesibilidad: lector de pantalla, ampliación, contraste completo, foco de diálogos y pruebas con trabajadores | Antes de declarar WCAG o aceptación inclusiva |
| Latencia percibida con datos crecientes | Posible / medio | Medio | Desarrollo/operaciones: baseline de infraestructura aprobada, planes de consulta y perfil representativo | Acordar objetivos; no existe SLA actualmente |
| Escrituras simultáneas no cubiertas en todos los casos | Posible / medio | Bajo | QA: ampliar pruebas concurrentes de transferencia, validación, revocación y almacenamiento fallido | Antes de cargas institucionales |
| Reinicio/pérdida del almacenamiento temporal de prueba | Cierta por tmpfs / bajo | Informativo | QA: resembrar desde artefactos; no usar tmpfs para persistencia de producción | Entornos de auditoría únicamente |

En pruebas no se hallaron defectos críticos o altos confirmados. La etiqueta “medio” no equivale a bloqueo técnico de los recorridos sintéticos, pero sí limita la afirmación de preparación a un dictamen B.
