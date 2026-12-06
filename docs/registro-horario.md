# Registro horario — 0.2.0-dev

Aplicar 001_initial.sql y después 002_clock.sql en la base de datos MariaDB. Configurar FP360_DSN, FP360_DB_USER y FP360_DB_PASSWORD como variables de entorno del servidor. Servir únicamente public/ mediante HTTPS.

El administrador de plataforma crea una empresa y, desde ella, centros y empleados. El trabajador inicia sesión, selecciona su empresa y registra entrada, pausa, reanudación o salida. El panel calcula los tiempos del día local al cargar la página; los eventos se almacenan en UTC. El reloj visual del navegador es orientativo: la hora del fichaje la asigna la base de datos.

El administrador de empresa y RRHH consultan la situación de la plantilla al cargar la página. No se refresca automáticamente en esta versión.

Las transiciones no válidas son rechazadas. Las operaciones repetidas con el mismo identificador son idempotentes. Se conserva el evento original y se añade una auditoría dentro de la misma transacción. No existe aún un flujo de rectificación, una API, un modo offline ni una garantía de inmutabilidad frente al administrador de base de datos. No utilizar datos reales hasta realizar pruebas de integración, revisión jurídica y auditoría de seguridad.

Prueba unitaria: php tests/clock_test.php. La automatización de GitHub comprueba sintaxis y lógica; no sustituye pruebas con MariaDB.
