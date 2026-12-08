# FP360 Trabajador y FP360 Terminal QR

## Trabajador
Abrir en Chrome Android o Safari iPhone el dominio HTTPS de la instalación, seguido de /worker/install.php. Pulsar Instalar aplicación si aparece o utilizar el menú de instalación del navegador. En iOS, Compartir > Añadir a pantalla de inicio. Abrir el nuevo icono e iniciar sesión con las credenciales de trabajador. El servidor rechaza cuentas administrativas en este acceso. El fichaje, horario, ausencias, documentos e informes propios se mantienen dentro del portal. No se almacenan datos privados para uso sin conexión.

## Tableta
1. El administrador de empresa abre Registro horario > Terminales QR.
2. En la tableta, abrir /tablet/ en el dominio HTTPS e instalar FP360 Terminal QR. En Safari, añadir a pantalla de inicio; en Chrome, instalar desde el menú.
3. Abrir la aplicación instalada. En el panel de empresa, elegir centro, nombre de tableta y Generar código de activación. Introducir el código en la tableta antes de diez minutos. Solo sirve una vez.
4. Dejar visible la pantalla QR. Activar pantalla completa y, cuando el dispositivo lo admita, Mantener pantalla encendida. Para un terminal permanente, configurar también la alimentación y el tiempo de pantalla del sistema operativo.
5. Cada trabajador escanea el QR con su PWA y selecciona su movimiento. La política Exigir QR se habilita por centro una vez comprobado el funcionamiento.
6. Si se pierde o cambia la tableta, revocar el dispositivo en el panel. El terminal dejará de generar nuevos códigos en la siguiente actualización. Los códigos ya emitidos caducan en un máximo de 90 segundos.

Puede haber varios dispositivos por centro y varios centros por empresa. La tableta utiliza una credencial propia aleatoria, almacenada como hash en MariaDB y en una cookie HttpOnly de ámbito /tablet/; no necesita sesión de administrador. La eliminación de datos del navegador o caducidad de la cookie exige vincular de nuevo. Tras restaurar una copia, revisar y revocar credenciales de tabletas no vigentes antes de reabrir el servicio. No usar la tableta para otros servicios ni dejar sesiones administrativas abiertas. El QR no constituye una prueba infalible de presencia física.

## Validación
Las pruebas automáticas comprueban la vinculación, ámbito de empresa y centro, revocación y el recorrido de navegador con QR. La instalación como PWA, lectura con cámaras físicas, pantalla siempre encendida y comportamiento de modo quiosco requieren validación en los dispositivos que se van a utilizar. El navegador no puede impedir que se cierre o apague una tableta; para bloquear el equipo en modo quiosco, utilizar la configuración de Android/iPadOS o una solución de gestión del dispositivo.
