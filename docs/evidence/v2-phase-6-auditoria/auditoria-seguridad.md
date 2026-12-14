# Auditoría de seguridad

**Referencias:** OWASP ASVS **5.0.0** como catálogo técnico y OWASP Top 10 **2025** como taxonomía de riesgos ([ASVS](https://asvs.owasp.org/), [Top 10](https://owasp.org/Top10/)). Es una revisión selectiva por código, pruebas negativas y configuración; no es certificación ASVS, pentest ni auditoría externa. Fecha de cierre: 14/12/2026.

## Controles observados

| Área | Evidencia observada | Estado / límite |
|---|---|---|
| Credenciales | `password_hash` con Argon2id en usuarios y pruebas de autenticación/cambio inicial | Probado con PHPUnit; no se evaluó política institucional de complejidad/rotación |
| Inicio de sesión | Límite de intentos por usuario/IP, CSRF en formularios, sesiones regeneradas tras login | Pruebas negativas y flujos HTTP de integración |
| Sesiones/revocación | Cookie HttpOnly, SameSite=Lax, strict mode; cambio de rol/desactivación invalida contexto en petición posterior | Revocación validada; tiempo inactivo no definido por la aplicación |
| Autorización/IDOR | Guardas backend por rol, permiso, propiedad, asignación/supervisión; errores 403/404 en recursos ajenos | Pruebas de flujos cruzados y descarga; no se amplió permiso |
| CSRF/XSS/SQLi | Tokens comparados en acciones mutables, respuestas HTML escapadas y repositorios PDO parametrizados observados | Revisión estática focalizada + PHPUnit; sin fuzzing o pentest |
| Archivos privados | `storage/private` fuera de `public`; clave aleatoria de 48 hex, validación de MIME/tamaño y rutas autenticadas | Descarga propia 200; anónimo/otro trabajador 404; la recuperación se verificó |
| CSP/cabeceras | `default-src 'self'`, bloqueo de object/frame, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `server_tokens off`; archivos punto denegados | Cero violaciones CSP en recorridos de Edge |
| Configuración runtime | `display_errors=Off`, `log_errors=On`, `expose_php=Off`, `APP_DEBUG=0` en prueba | Solo contenedor local; proxy/TLS destino fuera de alcance |
| Secretos/logs | Secretos de pruebas por variables efímeras; salidas/JSON de evidencia sin contraseña ni cookies | No se escanearon sistemas externos de secretos ni infraestructura |
| Dependencias | `composer audit --locked` sin advisories; npm 0 vulnerabilities | Ver [`dependencias.md`](dependencias.md) |

## Autorización y privacidad

Ver [`matriz-autorizacion.md`](matriz-autorizacion.md). La integración final conserva denegaciones por perfil, revocación y propiedad; el resultado HTTP 403 para `/technician/reports` sin `report.personal` fue esperado y no se concedió acceso durante la auditoría.

## Riesgos de despliegue pendientes

- Compose de desarrollo permite el valor predeterminado `change-me-local` si no se configura `.env`; es de uso local y los puertos se limitan a loopback. La guía requiere una contraseña única antes del despliegue.
- `SESSION_SECURE=1`, HTTPS/HSTS y cabeceras del proxy deben validarse en el destino real. No se comprobó TLS institucional.
- No se verificó la política de expiración de sesión, gestión de llaves fuera del repositorio ni alertas centralizadas.

No se confirmó vulnerabilidad de severidad alta/crítica dentro del alcance revisado. Las comprobaciones no sustituyen un pentest ni una validación de infraestructura.
