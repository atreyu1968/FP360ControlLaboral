# Instalación y mantenimiento — 0.9.0-dev

## Requisitos
Contenedor Ubuntu 24.04 LTS dedicado, con systemd, acceso root, salida a Internet y repositorio público accesible. Como dimensionamiento inicial orientativo: 2 vCPU, 2–4 GB RAM y 20 GB de disco, ampliables según documentos y usuarios. No instalar en el nodo Proxmox. No instala ni modifica Cloudflare Tunnel. Es un prototipo para pruebas, no producción.

## Instalación inicial
Desde la consola root del contenedor limpio:

    apt-get update
    apt-get install -y --no-install-recommends curl ca-certificates
    curl -fsSL https://raw.githubusercontent.com/atreyu1968/FP360ControlLaboral/main/scripts/install.sh -o /root/fp360-install.sh
    less /root/fp360-install.sh
    bash /root/fp360-install.sh

El instalador solicita dominio público, correo, nombre y contraseña del administrador (oculta). Descarga el repositorio main, instala dependencias, crea base de datos y usuario restringido, configura Apache y el almacén documental. No sobrescribe una instalación previa. Si falla, no volver a ejecutarlo a ciegas: conservar el registro y revisar el paso fallido. El código de main es mutable; revisar la revisión antes de instalar o actualizar.

## Cloudflare
Configurar un hostname HTTPS en el túnel existente de Proxmox, apuntando al servicio HTTP en la IP privada del contenedor y puerto 80. Restringir el acceso directo a ese puerto a la máquina del túnel y red administrativa de confianza. No redirigir puertos públicos ni publicar MariaDB. No activar QR obligatorio hasta probar HTTPS y la generación local. El proxy debe pasar Authorization a Apache; ajustar límites de peticiones. El código no configura reglas de red ni valida el certificado externo.

## Operaciones
Código: /opt/fp360-control-laboral. Configuración de root: /etc/fp360-control-laboral/env. Documentos privados: /var/lib/fp360-control-laboral/documents. No publicar estos datos.

    bash /opt/fp360-control-laboral/scripts/backup.sh
    bash /opt/fp360-control-laboral/scripts/update.sh

Las operaciones usan un bloqueo exclusivo y detienen Apache temporalmente. El actualizador exige árbol limpio y avance rápido, crea copia de base de datos, documentos y revisión, comprueba sintaxis y pruebas, y aplica migraciones pendientes con registro SHA-256. Si falla después de detener Apache, se mantiene detenido para evitar servir un esquema incompatible. MariaDB ejecuta DDL con commits implícitos: las migraciones no se revierten automáticamente. No modificar migraciones históricas.

Restauración (destructiva, solo desde copia local confiable, con confirmación):

    bash /opt/fp360-control-laboral/scripts/restore.sh /var/backups/fp360-control-laboral/NOMBRE-DE-COPIA

La restauración conserva una copia previa, restaura la revisión del código y reemplaza la base de datos y documentos. No elimina los documentos anteriores de la carpeta de recuperación. Verificar permisos y funcionamiento. Probar primero en un contenedor separado. Las copias locales no están cifradas, no incluyen el secreto de configuración ni la cuenta de MariaDB y no protegen contra la pérdida del contenedor. Respaldar esos secretos por separado con cifrado y acceso restringido, realizar copias externas y definir retención. No enviar copias por correo ni GitHub.

## Empresa de demostración
Solo para una instalación de pruebas sin empresas. Con un administrador creado:

    set -a
    source /etc/fp360-control-laboral/env
    set +a
    FP360_DEMO=1 php /opt/fp360-control-laboral/scripts/seed-demo.php correo-del-administrador

Se crean dos empleados ficticios, una empresa, horarios, fichajes históricos, saldo de vacaciones y una circular. Las contraseñas aleatorias se muestran una vez. Guardarlas de forma privada. No combinar la demostración con una instalación real.

## Verificación
El menú Organización > Estado del sistema muestra dependencias y migraciones, sin secretos. GitHub Actions incluye pruebas unitarias, sintaxis Bash/PHP y una base de datos MariaDB desechable con pruebas de aislamiento, fichajes, vacaciones, proyectos, API, mensajes e informes. No equivale a una ejecución completa del instalador, actualización o restauración en un LXC real. Pendientes: prueba extremo a extremo HTTP, copias/restauración real, seguridad, concurrencia, rendimiento, requisitos laborales y protección de datos.

## Correo mediante Resend
El instalador y el actualizador incorporan el temporizador de cola Resend. Configure y pruebe desde Organización > Correo · Resend, conforme a [la guía](resend.md). Las copias restauradas mantienen el envío desactivado hasta revisión. Guarde de forma segura el secreto de servidor necesario para descifrar la clave API.

## Separación de administración global y empresa (0.9.8-dev)
La cuenta creada por el instalador es la de superadministrador. Desde Administración global · Empresas cree cada empresa junto a su administrador independiente. Las cuentas ordinarias entran directamente en su empresa, sin selector. La migración 019 conserva los datos y vincula las cuentas con una única afiliación. Si una cuenta antigua tiene varias afiliaciones, no se autoriza el acceso hasta que el superadministrador seleccione una afiliación activa en Cuentas pendientes de vincular. La asesoría usa una cuenta por empresa. Solo el superadministrador puede crear empresas y entrar explícitamente en distintas empresas; cada acceso se audita.
