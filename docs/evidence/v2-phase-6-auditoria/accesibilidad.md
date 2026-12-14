# Evaluación de accesibilidad y responsive

**Referencia:** WCAG 2.2 AA como objetivo de calidad, no como certificación.

## Verificado en navegador

Edge headless autenticado en cuatro perfiles. Se recorrieron 17 pantallas/variantes a anchos nominales de 320, 375, 768, 1024, 1280 y 1440 px: **102 observaciones, 34 capturas** (1440 y 375 por pantalla). Cero overflow horizontal, cero controles de formulario sin nombre accesible detectados, cero excepciones JavaScript, cero solicitudes fallidas y cero violaciones CSP. Se comprobó un primer Tab visible hacia `#contenido` con outline de 2–3 px en cada perfil. Inter cargó. El 403 del informe técnico es una denegación esperada por permiso.

La diferencia de un pixel que registró una observación en `innerWidth` (374 frente a la ventana nominal 375 por scrollbar) no produjo desbordamiento.

## Contraste de tokens y cobertura previa

Se ejecutó `node bin/check-design-tokens.cjs`: seis pares principales dieron 15.23:1, 6.13:1, 6.36:1, 5.47:1, 11.14:1 y 6.46:1. La evidencia de Fase 2 ya contiene este cálculo y la Fase 6 lo repitió. Estos pares no representan todos los textos, estados, overlays, gráficas ni variaciones de fondo.

## Pendiente de evaluación manual

- No hubo lector de pantalla disponible ni pruebas con tecnología asistiva/usuarios.
- No se ejecutó zoom real al 200%/400%; los viewports estrechos no son sustituto completo.
- No se automatizó contraste de cada componente/estado, movimiento reducido, diálogo/foco retornante ni objetivos táctiles.
- No se hizo evaluación de alfabetización digital ni prueba con trabajadores reales.
- Solo se usó Microsoft Edge headless; no Safari, Firefox, Chrome estable independiente ni dispositivo físico.

Por estas limitaciones, no se afirma conformidad WCAG 2.2 AA. Para herramientas y capturas, ver `visual/{csi_manager,worker,technician,intern}/inspection.json` y PNG correspondientes.
