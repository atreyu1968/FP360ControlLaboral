# Correo electrónico mediante Resend — 0.9.7.1-dev

## Configuración desde el panel
1. Entre en https://resend.com/domains, añada y verifique el dominio remitente con los registros DNS indicados por Resend.
2. En https://resend.com/api-keys cree una clave con permiso de envío y, si está disponible, limitada al dominio remitente.
3. En FP360, acceda con un administrador de plataforma a Organización > Correo · Resend. No hace falta seleccionar una empresa.
4. Introduzca nombre del remitente, dirección de un dominio verificado y clave API. Guarde dejando desactivado el envío automático.
5. Pulse Enviar correo de prueba. Se envía exclusivamente a la dirección de la cuenta administradora. Compruebe el buzón y el registro en Resend.
6. Active el envío automático cuando haya comprobado la cola de avisos pendientes. Se procesan tanto los avisos nuevos como los pendientes anteriores.

La configuración es global de la instalación, no por empresa. Cada destinatario se comprueba dentro de su empresa y afiliación activa. Los responsables solo encolan avisos expresamente seleccionados. Resend recibe la dirección de correo, remitente y texto genérico con enlace al portal, sin adjuntos, credenciales ni contenido laboral. Revisar tratamiento de datos, contrato de encargado y transferencias antes de producción.

## Seguridad
La clave se cifra con AES-256-GCM y una subclave derivada del secreto de servidor FP360_TERMINAL_SECRET; nunca se muestra de nuevo, ni se incluye en el repositorio, auditoría o HTML. Dejar el campo vacío conserva la clave. Para rotarla, sustituirla y revocar la anterior desde Resend. Proteger y respaldar por separado el secreto de servidor; una copia de MariaDB sin él no permite recuperar la clave. Si se rota dicho secreto hay que volver a introducir la clave. La protección no cubre un compromiso completo del servidor.
La petición HTTPS usa el endpoint fijo https://api.resend.com/emails, validación TLS, tiempos de espera y clave de idempotencia. No se reintenta automáticamente un envío incierto. Se guarda el identificador de Resend y estado HTTP, sin copiar el cuerpo de respuesta. Aceptado significa aceptado por API, no entregado. No se han incorporado webhooks de entrega.

## Envío automático
El instalador y el actualizador instalan PHP cURL y el temporizador systemd fp360-resend.timer. El trabajador revisa la cola aproximadamente cada minuto tras cada ejecución, hasta 20 avisos por pasada. Solo envía cuando se habilita expresamente en administración. Comparte bloqueo con copias, actualización y restauración. El servicio se ejecuta en el contenedor dedicado con restricciones systemd.
Para comprobar el temporizador:

    systemctl status fp360-resend.timer
    journalctl -u fp360-resend.service -n 50 --no-pager

En instalación anterior, actualizar desde GitHub con el procedimiento habitual. Para una instalación ya actualizada cuyo temporizador falte, ejecutar como root:

    bash /opt/fp360-control-laboral/scripts/resend-timer.sh

Tras una restauración, el envío queda desactivado para evitar duplicados de avisos enviados después de la copia. Revisar la cola antes de volver a activar. No reenviar a ciegas un resultado incierto.

## Validación
Las pruebas automáticas utilizan claves ficticias y verifican cifrado, permisos, guardado, ausencia de clave en HTML, interpretación de respuestas y cola. No hacen peticiones reales a Resend. La prueba real se realiza desde el panel con la cuenta del titular y su dominio. El funcionamiento del temporizador debe verificarse en el contenedor instalado.
