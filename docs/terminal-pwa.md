# Terminales QR, cámara y aplicación móvil

## Pantalla de fichaje móvil (0.9.7.2-dev)

La aplicación presenta una barra inferior con **Fichar, Horario, Ausencias, Documentos y Más**. El botón Más abre el menú complementario desde la parte inferior. La pantalla principal prioriza el reloj, el estado, los totales y las acciones de jornada. Los movimientos se consultan en una vista separada; no es necesario desplazarse por el historial para fichar.

Se ha comprobado el ajuste sin desplazamiento de la pantalla principal en Chromium con ventanas de 320 × 568, 360 × 640, 390 × 844 y 430 × 932. Los listados, avisos largos, formularios, tamaños de texto ampliados o pantallas más pequeñas pueden requerir desplazamiento; se conserva el acceso a su contenido.

## Fichaje mediante cámara

1. El responsable abre el terminal QR del centro desde el menú de registro horario.
2. El trabajador inicia sesión y abre **Fichar → Escanear QR con cámara**.
3. Autoriza el acceso a la cámara y enfoca el código del terminal.
4. Una vez validado el QR, selecciona el movimiento de jornada.
5. Para otro movimiento, si el centro exige QR, debe leer un código vigente nuevamente.

Se intenta abrir la cámara trasera con `getUserMedia`; si no se puede abrir, se ofrece la opción de usar una fotografía del QR o abrir el enlace con la cámara externa del dispositivo. La cámara requiere HTTPS y permisos del navegador. La imagen se analiza localmente con jsQR; no se envían fotografías ni vídeo. Se detienen las pistas al cerrar el lector, salir de la página o pasar a segundo plano.

El servidor verifica el código firmado, empresa, centro asignado y caducidad; no se navega a URL externas obtenidas por escaneo. La lectura no registra automáticamente una entrada o salida: el trabajador debe elegir el movimiento correspondiente.

## Configuración del terminal

La migración 004_terminal.sql incorpora el soporte QR. Instalar el paquete qrencode en Ubuntu y habilitar proc_open en PHP para generar los códigos localmente. Configurar FP360_PUBLIC_ORIGIN con el dominio HTTPS (sin ruta), FP360_TERMINAL_SECRET con un secreto aleatorio de al menos 32 caracteres (por ejemplo, openssl rand -hex 32). No publicar el secreto. Servir exclusivamente public/ y evitar el registro de parámetros de consulta de los QR en los logs de acceso.

El responsable de empresa abre un terminal supervisado para cada centro. Los QR son enlaces firmados con HMAC-SHA256, caducan en 90 segundos y se renuevan cada 30 segundos. El administrador puede exigir QR en un centro. No habilitar esa opción hasta probar el terminal. No usar terminales con sesión administrativa en dispositivos accesibles sin supervisión.

El QR no garantiza presencia física: puede compartirse durante su validez. No es un código de autenticación ni una prueba de geolocalización. El fichaje requiere la cuenta del empleado y conexión al servidor.

## PWA y pruebas

La PWA incorpora manifiesto, iconos SVG, service worker y pantalla sin conexión. No almacena respuestas privadas ni fichajes offline. La instalación y comportamiento en Android/iOS dependen del navegador y deben probarse en dispositivos reales.

Pruebas: `php tests/terminal_test.php`, integración MariaDB y recorrido Chromium con dispositivo de cámara simulado, imagen de QR generada por el terminal y validación de fichajes. [Ejecución satisfactoria](https://github.com/atreyu1968/FP360ControlLaboral/actions/runs/48132571509). La prueba de cámara simulada y lectura de una imagen no sustituye la comprobación óptica con cámaras físicas de Android e iOS.

## Dependencia de lectura QR

[jsQR](https://github.com/cozmo/jsQR) 1.4.0, licencia Apache-2.0. Distribución JavaScript incorporada localmente, sin CDN ni conexión a un servicio de análisis de imágenes. Véase [texto de licencia](licenses/jsQR-LICENSE.txt).
