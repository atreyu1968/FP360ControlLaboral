# FP360 Control Laboral en Coolify (piloto)

Esta modalidad es independiente del instalador Ubuntu. No ejecutar scripts/install.sh, update.sh, restore.sh ni backup.sh dentro de los servicios Docker: fueron diseñados para un sistema con systemd. Usar exclusivamente datos ficticios hasta validar instalación, seguridad, concurrencia, dispositivos y cumplimiento.

## Despliegue
1. Projects > New Project > production > New Resource > Public Repository. URL https://github.com/atreyu1968/FP360ControlLaboral.git. Rama coolify-pilot (mantener esta rama en el recurso existente).
2. Build Pack Docker Compose, Base Directory /, Docker Compose Location /docker-compose.yml. Guardar y cargar Compose.
3. En Environment Variables, introducir tres secretos distintos de 64 caracteres hexadecimales: FP360_DB_ROOT_PASSWORD, FP360_DB_PASSWORD y FP360_TERMINAL_SECRET. Generar cada uno con openssl rand -hex 32 en una consola privada. No publicar los valores ni guardarlos en GitHub. Marcar los secretos como variables de ejecución, no de compilación. En Advanced > Build, seleccionar Managed manually para los build arguments si está disponible.
4. FP360_PUBLIC_ORIGIN=https://laboral.atreyu.net (ejemplo: adaptar al dominio real, sin barra final).
5. En Domains seleccionar únicamente web, puerto interno 80. Para Cloudflare Tunnel con terminación TLS en el borde, configurar la ruta hacia http://IP-LXC:80 (proxy de Coolify) y el dominio del servicio como http://laboral.atreyu.net, sin redirección HTTPS en el proxy que cause bucles. En Cloudflare activar HTTPS exterior y protección Access durante el piloto. No publicar db, init ni worker. Comprobar Host y encaminamiento; no cambiar el túnel de administración existente.
6. Deploy. db debe estar healthy; init debe terminar con código 0; web y worker deben ejecutarse. init detenido tras éxito es normal. Revisar logs. No abrir el acceso público antes de crear administrador.
7. En Terminal del servicio web ejecutar: bash /opt/fp360/docker/admin.sh. El asistente solicita credenciales sin mostrar la contraseña. Solo crea el primer administrador si la tabla users está vacía.
8. Acceder por HTTPS. Las cookies son seguras; HTTP directo no sirve para probar el inicio de sesión. Crear empresa ficticia, comprobar fichaje, documentos, y actualización. No habilitar Resend hasta validar el remitente y la cola.

## Datos y actualizaciones
Los volúmenes db-data y documents deben mantenerse entre despliegues. No eliminar la aplicación, ni ejecutar docker compose down -v. Guardar los tres secretos fuera del servidor: FP360_TERMINAL_SECRET también protege la clave Resend y los tokens. Cambiarlo invalida o inutiliza datos cifrados. No rotar contraseñas de MariaDB cambiando variables sin un procedimiento coordinado.

Antes de cada redeploy, guardar copia lógica MariaDB y del volumen documents, con web y worker detenidos para consistencia. Conservar también las variables de configuración y revisión Git, cifradas y fuera del SSD experimental. En una instalación Compose local, desde el directorio del proyecto, se puede detener web y worker con docker compose stop web worker; obtener un dump usando docker compose exec -T db sh -c 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb-dump -uroot --single-transaction --hex-blob fp360_laboral' > database.sql; obtener los documentos con docker compose run --rm --no-deps web tar -C /var/lib/fp360-control-laboral/documents -czf - . > documents.tar.gz. Verificar ambos archivos antes de reiniciar. En Coolify usar los nombres/rutas efectivos del proyecto, no ejecutar estos comandos a ciegas en Proxmox. La restauración y copia automática al HDD USB quedan pendientes de ensayo.

El inicializador comprueba hash de las migraciones ya aplicadas y aplica las nuevas. Las migraciones DDL no son atómicas; si falla una, no reintentar a ciegas. El worker procesa la cola cada minuto tras finalizar la ejecución. No ejecutar dos réplicas del worker. Mantener el despliegue automático desactivado durante el piloto.

## Validación
Consultar GitHub Actions (Docker Compose pilot). La prueba automatizada no demuestra compatibilidad con el LXC real ni sustituye una auditoría de seguridad.

## Actualización 0.9.10-dev desde la rama existente
Esta sincronización integra el código funcional de main (incluidas las migraciones 019–022), pero conserva los servicios, variables y volúmenes del piloto. No hay que cambiar la rama, el dominio, las contraseñas ni crear un nuevo recurso. Antes del redespliegue, realizar copia externa comprobada de MariaDB y documentos con web y worker detenidos. El init aplica las migraciones pendientes. Verificar los logs de init y web, y la versión 0.9.10-dev en el escritorio. El apartado Organización > Instalar aplicaciones muestra los QR permanentes de las dos PWA. La aplicación del trabajador es /worker/ y el terminal /tablet/. Mantener la geolocalización desactivada hasta revisar y publicar el aviso de privacidad. Las copias automáticas del Compose alternativo de main no se han trasladado a esta rama: se conserva el procedimiento manual del piloto. No se ha validado este redespliegue en el servidor del operador.
