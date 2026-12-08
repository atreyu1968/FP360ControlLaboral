# FP360 Control Laboral en Coolify

## 1. Antes de empezar
Esta alternativa Docker Compose es independiente del instalador tradicional de Ubuntu. No convierte automáticamente un despliegue existente ni copia los datos de otro recurso Coolify o LXC. Si ya hay empresas, fichajes o documentos, conserve ese recurso y sus copias; prepare primero una migración supervisada a un recurso de prueba. No elimine volúmenes ni cambie de proyecto para actualizar una instalación con datos.

El repositorio contiene Dockerfile, docker-compose.yml y el arranque en docker/entrypoint.sh. Se ejecuta una instancia Apache/PHP 8.3, el trabajador periódico de Resend dentro de esa instancia y MariaDB 11.4 en otra. No necesita systemd dentro de Docker.

## 2. Alta del recurso
En Coolify: Projects > proyecto y entorno > New Resource > Public Repository (o la opción Git correspondiente a su versión). Repositorio:
https://github.com/atreyu1968/FP360ControlLaboral.git

Rama main, Build Pack Docker Compose, Base Directory / y Compose Location /docker-compose.yml. Asociar el dominio HTTPS a la única aplicación pública, **app**, puerto interno 80. No asignar dominio ni puerto publicado a db. No activar Raw ni Swarm para este procedimiento. Revise las configuraciones que su versión de Coolify propone.

## 3. Variables
En Environment Variables, configurar antes del primer despliegue:

| Variable | Valor |
|---|---|
| FP360_PUBLIC_ORIGIN | Origen HTTPS exacto, por ejemplo https://laboral.atreyu.net (sin ruta) |
| FP360_ADMIN_EMAIL | Correo del superadministrador inicial |
| FP360_ADMIN_NAME | Nombre del superadministrador inicial |
| FP360_ADMIN_PASSWORD | Contraseña inicial de 12–72 bytes |
| SERVICE_PASSWORD_64_FP360_APP | Contraseña MariaDB de aplicación, generada por Coolify |
| SERVICE_PASSWORD_64_FP360_ROOT | Contraseña root de MariaDB, generada por Coolify |
| SERVICE_PASSWORD_64_FP360_SECRET | Secreto persistente para QR y cifrado Resend, generado por Coolify |

Los tres secretos deben ser distintos, alfanuméricos, de 32–128 caracteres. Si Coolify no los genera, genere tres valores independientes con openssl rand -hex 32. No utilice ejemplos ni publique credenciales. Son variables de ejecución, no argumentos de compilación. Mantenga los tres valores sin cambios en posteriores despliegues; la contraseña de MariaDB no se cambia editando una variable sobre un volumen inicializado. Conservar el secreto de cifrado en una copia externa segura. Si se pierde el secreto, la clave de Resend no podrá recuperarse.

Pulse Deploy. La primera compilación instala las extensiones PHP y ejecuta las pruebas unitarias. El arranque espera a MariaDB, aplica las migraciones, crea la cuenta SQL limitada y el superadministrador inicial solo si no existe ningún usuario. Después arranca Apache y la cola Resend. Revise los logs y el healthcheck. No es necesario instalar Apache ni MariaDB en el host manualmente.

Después de comprobar el primer acceso, retire FP360_ADMIN_PASSWORD y las otras variables FP360_ADMIN_* del entorno de Coolify, y aplique un redespliegue. No se recrea el administrador ni se cambia su contraseña al actualizar.

## 4. Dominios y aplicaciones
Si usa el dominio de ejemplo, las rutas serían:

- https://laboral.atreyu.net/ : administración.
- https://laboral.atreyu.net/worker/install.php : instalación de la PWA de trabajador.
- https://laboral.atreyu.net/worker/ : aplicación del trabajador.
- https://laboral.atreyu.net/tablet/ : PWA de terminal QR.

El dominio y el túnel se configuran externamente en Coolify/Cloudflare; el Compose no modifica el túnel existente ni presupone el dominio real. Verifique que el origen público y el certificado coincidan con FP360_PUBLIC_ORIGIN, especialmente para la cámara y las cookies Secure. No publicar MariaDB. El navegador no debe acceder directamente al HTTP interno.

Resend se configura desde el panel del superadministrador. El proceso de cola se ejecuta en el contenedor cada 60 segundos tras terminar la pasada anterior, sin cron ni systemd; la clave permanece cifrada en la base de datos. No active el correo hasta realizar una prueba controlada con su cuenta.

## 5. Persistencia y actualización
Verificar en Persistent Storages que se mantienen:
- fp360-db: /var/lib/mysql (servicio db).
- fp360-data: /var/lib/fp360 (documentos, bloqueo y marcador de migración).
- fp360-backups: /var/backups/fp360 (copias previas).

Coolify puede añadir prefijos a los nombres físicos de los volúmenes. No renombrar, desvincular ni borrar esos volúmenes. Mantener el mismo recurso y destino de Docker. No usar docker compose down -v en una instalación con datos.

Mantener Auto Deploy desactivado durante el piloto. Tras revisar los cambios, exportar una copia externa de datos y configuración y pulsar Redeploy en el recurso existente. Si Coolify no detiene la instancia anterior, detener la aplicación primero y volver a desplegar. No se admite actualización sin parada ni escalado horizontal. El bloqueo impide dos instancias que compartan el volumen local simultáneamente.

Antes de iniciar la nueva versión sobre una base existente, se genera una copia SQL y de los documentos con SHA256SUMS. Se validan las migraciones históricas, se aplican las pendientes y solo después se acepta tráfico. Si una migración falla, el servicio no queda disponible y un marcador impide reintentos automáticos. No borrar el marcador sin restaurar o revisar profesionalmente el estado de la base; el DDL puede haber quedado parcialmente aplicado. Las copias también se generan al reiniciar una instalación existente; vigilar el espacio libre. No hay purga automática.

## 6. Copias y recuperación
Las copias de arranque quedan en /var/backups/fp360, fuera del directorio web. No están cifradas y no contienen las variables secretas de Coolify. Guarde copias externas cifradas, historial de revisión de Git y configuración de despliegue por separado. Una copia en el mismo servidor no cubre pérdida del disco o del host. Verifique SHA256SUMS antes de usarla.

Para recuperar, primero crear un recurso aislado de prueba con la revisión de código correspondiente al historial de migraciones, restaurar la base y los documentos con permisos correctos, preservar el secreto original, desactivar Resend antes de permitir el arranque y revocar credenciales de tabletas no vigentes. No sustituir automáticamente datos del recurso original. No usar scripts/restore.sh ni scripts/update.sh de LXC en Docker: son procedimientos distintos.

La adaptación no incluye importación automática de volúmenes de otro recurso ni recuperación automática ante migraciones DDL fallidas. El acceso a los secretos de Docker/Coolify debe reservarse a operadores autorizados. El arranque usa credenciales de MariaDB privilegiadas para migrar; se retiran del entorno de Apache y del trabajador de correo antes de iniciarlos, pero un operador de Docker puede consultar la configuración del contenedor.

## 7. Validación
El workflow Docker Compose deployment comprueba compilación, arranque con MariaDB real, creación de superadministrador, limitación del usuario SQL, manifiestos PWA, datos persistentes y copia tras recrear el contenedor. El entorno de CI es desechable y no representa el servidor Coolify del usuario. Consulte el resultado del workflow para la revisión exacta antes de desplegar.

Referencias: https://coolify.io/docs/applications/builds/docker-compose y https://coolify.io/docs/applications/configuration/persistent-storage .
