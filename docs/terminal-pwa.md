# Terminales QR y PWA — 0.3.0-dev

Aplicar la migración 004_terminal.sql después de las tres anteriores. Instalar el paquete qrencode en Ubuntu y habilitar proc_open en PHP para generar los códigos localmente. Configurar FP360_PUBLIC_ORIGIN con el dominio HTTPS (sin ruta), FP360_TERMINAL_SECRET con un secreto aleatorio de al menos 32 caracteres (por ejemplo, openssl rand -hex 32). No publicar el secreto. Servir exclusivamente public/ y evitar el registro de parámetros de consulta de los QR en los logs de acceso.

El responsable de empresa abre un terminal supervisado para cada centro. Los QR son enlaces firmados con HMAC-SHA256, caducan en 90 segundos y se renuevan cada 30 segundos. El trabajador inicia sesión en su móvil, y elige una acción; el servidor comprueba empresa, centro asignado, caducidad y firma. El administrador puede exigir QR en un centro. No se debe habilitar esa opción hasta probar el terminal. No usar terminales con sesión administrativa en dispositivos accesibles sin supervisión.

El QR no garantiza presencia física: puede compartirse durante su validez. No es un código de autenticación ni una prueba de geolocalización. El fichaje requiere la cuenta del empleado y conexión al servidor. El modo quiosco con credenciales limitadas, los códigos manuales y la geolocalización están pendientes.

La PWA incorpora manifiesto, iconos SVG, service worker y pantalla sin conexión. No almacena respuestas privadas, ni fichajes offline. La instalación y comportamiento en Android/iOS dependen del navegador y deben probarse en dispositivos reales; no se ha verificado la instalación en iOS. 

Pruebas: php tests/terminal_test.php. Pendientes: integración MariaDB, prueba real de qrencode y terminal, concurrencia, seguridad y aceptación en dispositivos.
