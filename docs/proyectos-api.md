# Proyectos, costes e integraciones — 0.8.0-dev

Aplicar 010_projects.sql. RRHH crea clientes y proyectos, asigna empleados y configura un coste interno por hora en euros. El empleado imputa minutos a sus proyectos asignados en días cerrados. No puede superar el tiempo efectivo del día al sumar imputaciones pendientes y aprobadas. La aprobación vuelve a validar el límite. Las jornadas abiertas al cierre civil y las rectificaciones pendientes bloquean nuevas imputaciones hasta revisión. Una corrección posterior puede invalidar asignaciones ya aprobadas: la conciliación queda pendiente. Los costes son estimaciones, no nóminas ni facturación. Cada imputación conserva la tarifa vigente al solicitarla, y los importes se redondean al céntimo por registro.

## API de consulta v1
El administrador de empresa crea una clave con vigencia de 1 a 90 días. Se muestra una sola vez; se conserva únicamente SHA-256 en la tabla de claves. Revocable y limitada a la empresa emisora. Solo consultar mediante HTTPS.

GET /api.php?resource=projects

Cabecera Authorization: Bearer <clave>

Respuesta JSON: version, projects (id, code, name, client, budget_cents, approved_minutes, cost_cents). No se devuelven fichajes ni datos individuales de empleados. Los costes y nombres de clientes son información empresarial confidencial. El servidor debe transmitir la cabecera Authorization a PHP y excluirla de logs. Respuestas: 200, 401, 404, 405, 500. No existe API de escritura ni conexión efectiva con FP Dual Conecta. Configurar límites de peticiones en el proxy antes de producción.

Pendientes: gestión de ciclo de vida de proyectos, rectificación de imputaciones aprobadas, conciliación con fichajes modificados, jornadas nocturnas abiertas a medianoche, filtros y paginación, límites de API, asesoría con delegaciones, modo didáctico aislado, correo y pruebas de integración. No utilizar con datos reales.
