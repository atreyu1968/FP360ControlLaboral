<p align="center">
  <img src="public/assets/icon-192.svg" width="92" alt="FP360 Control Laboral">
</p>

<h1 align="center">FP360 Control Laboral</h1>

<p align="center"><strong>Registro horario · Gestión de personas · Planificación laboral</strong></p>
<p align="center">Plataforma multiempresa autohospedada, accesible desde ordenador, tableta y teléfono móvil.</p>

<p align="center">
  <img src="https://img.shields.io/badge/versión-0.9.10--dev-2177a5" alt="Versión 0.9.10-dev">
  <img src="https://img.shields.io/badge/PHP-8.3-777BB4" alt="PHP 8.3">
  <img src="https://img.shields.io/badge/MariaDB-base_de_datos-003545" alt="MariaDB">
  <img src="https://img.shields.io/badge/Ubuntu-24.04_LTS-E95420" alt="Ubuntu 24.04 LTS">
  <a href="https://github.com/atreyu1968/FP360ControlLaboral/actions/workflows/tests.yml"><img src="https://github.com/atreyu1968/FP360ControlLaboral/actions/workflows/tests.yml/badge.svg" alt="Pruebas PHP"></a>
  <a href="https://github.com/atreyu1968/FP360ControlLaboral/actions/workflows/integration.yml"><img src="https://github.com/atreyu1968/FP360ControlLaboral/actions/workflows/integration.yml/badge.svg" alt="Integración MariaDB y navegador"></a>
</p>

<p align="center">
  <a href="#capturas-de-pantalla">Capturas</a> ·
  <a href="#funcionalidades">Funcionalidades</a> ·
  <a href="#instalación">Instalación</a> ·
  <a href="#configuración-del-correo-con-resend">Resend</a> ·
  <a href="#documentación">Documentación</a>
</p>

> **Estado del proyecto:** versión de desarrollo para un piloto con datos ficticios. Se han superado pruebas automatizadas de PHP, MariaDB y Chromium. Aún requiere validación de instalación, seguridad, concurrencia, dispositivos reales y adecuación normativa antes de tratar datos laborales reales. No se afirma certificación ni equivalencia con un producto comercial consolidado.

## Capturas de pantalla

Las imágenes siguientes corresponden a revisiones previas de la interfaz y son **capturas reales de la aplicación conectada a una base de datos MariaDB de pruebas**, realizadas por Chromium en GitHub Actions los días 6 y 8 de diciembre de 2026. Los nombres, correos `example.invalid`, imágenes de prueba, recuentos y estados de envío son ficticios. No se han enviado correos reales. No son maquetas ni contienen datos de trabajadores reales.

### 1. Panel principal y control de presencia

![Panel principal de administración con indicadores, menú y presencia](docs/screenshots/admin.png)

La empresa activa dispone de indicadores de plantilla, incidencias, ausencias e imputaciones pendientes, junto a los accesos rápidos y el estado de presencia. La cabecera utiliza la paleta corporativa seleccionada para la empresa ficticia.

### 2. Ficha integral del trabajador

![Ficha individual del empleado con pestañas, indicadores y fotografía de prueba](docs/screenshots/employee.png)

Siete pestañas de consulta: resumen, jornada, horarios, ausencias, bolsa de horas, documentos y proyectos. Los responsables autorizados pueden editar datos profesionales y añadir, sustituir o retirar la fotografía. En la prueba automatizada se utiliza una imagen geométrica de color, no un retrato real.

### 3. Fichaje desde el teléfono móvil y lector QR

<p align="center">
  <img src="docs/screenshots/mobile.png" width="320" alt="Fichaje con menú inferior, reloj y botón QR">
  <img src="docs/screenshots/mobile-camera.png" width="320" alt="Visor integrado de la cámara para leer el QR">
</p>

La navegación del trabajador se sitúa en una barra fija inferior: Fichar, Horario, Ausencias, Documentos y Más. Las acciones principales, el reloj y el acceso al lector QR están visibles sin desplazarse por el historial. Los movimientos se consultan en una vista separada. Se ha comprobado el ajuste de la pantalla principal en cuatro tamaños de ventana móvil: 320 × 568, 360 × 640, 390 × 844 y 430 × 932. Los listados, avisos largos y formularios conservan desplazamiento cuando es necesario.

El lector QR intenta utilizar la cámara trasera y permite usar una fotografía como alternativa. La imagen se analiza localmente mediante jsQR, sin enviar imágenes al servidor. El servidor verifica firma, caducidad, empresa y centro asignado antes de habilitar el movimiento correspondiente. Requiere HTTPS y permisos del navegador. La prueba automatizada utiliza cámara simulada y un QR real generado por el terminal; queda pendiente la validación óptica en teléfonos físicos.

[Pruebas de la interfaz móvil y QR](https://github.com/atreyu1968/FP360ControlLaboral/actions/runs/48132571509) · [Guía de fichaje móvil](docs/terminal-pwa.md).

### 4. Administración del correo mediante Resend

![Panel de configuración Resend, clave oculta y estado de cola](docs/screenshots/resend.png)

El administrador de plataforma configura el remitente, guarda la clave API cifrada, solicita una prueba a su propia cuenta y activa o desactiva el envío periódico. Los estados de cola de la captura son de prueba; no acreditan correos reales enviados ni entregados.

**Evidencia:** [ejecución satisfactoria de integración y navegador](https://github.com/atreyu1968/FP360ControlLaboral/actions/runs/47680103151) · [publicación de las cuatro capturas en el repositorio](https://github.com/atreyu1968/FP360ControlLaboral/actions/runs/47680421796). Las imágenes PNG de escritorio y móviles se conservan en [docs/screenshots](docs/screenshots) para no depender de la caducidad de los artefactos de CI.

## Aplicaciones independientes (0.9.10-dev)

| Aplicación | Ruta del dominio de instalación | Uso |
|---|---|---|
| Administración | `/` | Superadministrador, administración de empresa y perfiles autorizados |
| FP360 Trabajador | `/worker/` | PWA exclusiva para trabajadores, navegación móvil inferior |
| Instalar FP360 Trabajador | `/worker/install.php` | Página pública para instalación Android/iPhone |
| FP360 Terminal QR | `/tablet/` | PWA dedicada a una tableta de un centro, sin sesión administrativa |

El administrador de empresa entra en Registro horario > Terminales QR, selecciona centro y nombre de dispositivo y genera un código de activación de un solo uso, válido durante diez minutos. Instale primero la PWA de tableta y vincúlela desde la aplicación instalada. Los dispositivos pueden revocarse individualmente. El terminal renueva el QR cada 30 segundos, oculta la imagen si falla la conexión, no descarga datos de empleados y no necesita cuenta de administrador. Los QR ya emitidos pueden seguir siendo válidos hasta su caducidad (90 segundos). El permiso para mantener la pantalla encendida depende del dispositivo y navegador.

Desde Inicio u Organización > Instalar aplicaciones, el administrador dispone de dos QR permanentes de instalación, enlaces copiables y descarga PNG. No son QR de fichaje ni códigos de vinculación. Los manifiestos e iconos de trabajador y tableta son independientes. Las funciones existentes del trabajador se mantienen en el ámbito de su PWA; no se amplían los permisos del servidor. Requiere HTTPS y conexión. La instalación y lectura óptica deben verificarse en dispositivos Android/iOS reales; véase [guía de instalación de las PWA](docs/pwa-dispositivos.md).

## Funcionalidades

| Área | Funciones implementadas |
|---|---|
| Organización multiempresa | Empresas, centros, departamentos, roles y separación de datos por empresa. |
| Plantilla | Altas individuales, importación CSV/XLSX con vista previa, bajas y reactivaciones conservando el historial. |
| Ficha individual | Datos profesionales, fotografía privada, jornada, horarios, ausencias, bolsa, documentos y proyectos. |
| Registro horario | Entradas, salidas, descansos, reanudaciones, rectificaciones con motivo y aprobación, control de presencia. |
| Modalidades de fichaje | Navegador, PWA, lector de QR con cámara, terminal QR temporal, comprobación opcional de ubicación y teletrabajo autorizado. |
| Planificación | Jornadas fijas, flexibles y partidas, turnos nocturnos, cuadrantes semanales, calendario anual y rotaciones repetitivas. |
| Vacaciones y permisos | Saldos en días naturales, solicitudes, resoluciones, festivos configurables y calendario. |
| Bolsa de horas | Comparación de jornadas aptas, autorizaciones, compensaciones y registro de liquidación externa. |
| Dirección | Horas registradas, presencia, puntualidad, filtros por mes, centro y departamento. |
| Documentación | Entrega privada de PDF, nóminas, contratos, certificados y acuses de recibo. |
| Aceptación documental | Manifestación expresa, reautenticación mediante contraseña, huella SHA-256 y evidencia imprimible. |
| Comunicaciones | Circulares, avisos individuales, confirmación de lectura y cola de correo mediante Resend. |
| Informes | Registros originales y rectificados, exportaciones CSV/XLSX y PDF mediante impresión del navegador. |
| Asesoría e inspección | Delegaciones revocables de consulta y acceso temporal de inspección con periodo delimitado. |
| Proyectos | Clientes, proyectos, imputación y autorización de tiempos y estimación de costes. |
| API REST | Consulta de agregados de proyectos mediante claves revocables de ámbito empresarial. |
| Imagen corporativa | Nombre visible, distintivo, logotipo gráfico y cuatro paletas; cabecera principal e informe imprimible. |
| Operación del servidor | Instalador, actualizador, migraciones, copias, restauración y diagnóstico. |

### Límites funcionales relevantes

- El resultado de ubicación no es prueba de presencia física. No se conservan coordenadas personales; los fichajes con incidencias de ubicación se mantienen para revisión. No existe reconocimiento facial ni fichaje biométrico.
- Las jornadas sin movimientos no se clasifican automáticamente como absentismo. Los informes distinguen jornadas comparables y situaciones que requieren revisión.
- La aceptación electrónica interna no equivale por sí sola a firma avanzada o cualificada. No se integra un proveedor de firma especializado.
- La liquidación de horas y estimación de costes no constituyen una nómina ni una liquidación fiscal.
- El modo didáctico consiste en una instalación separada con datos ficticios. La integración efectiva con FP Dual Conecta sigue pendiente.

## Perfiles de acceso

| Perfil | Ámbito |
|---|---|
| Superadministrador | Único perfil con directorio global, creación de empresas y administradores propios, acceso explícito a empresas, diagnóstico y Resend. |
| Administrador de empresa | Gestión exclusivamente de su empresa, sin selector ni directorio de empresas. |
| Recursos Humanos | Gestión autorizada de personal, planificación, solicitudes, documentos e informes. |
| Trabajador | Su propio fichaje, ficha, horario, solicitudes, documentos e informes. |
| Asesoría | Consulta y exportación de jornada de una única empresa autorizada por cuenta. |
| Inspección / auditoría | Consulta temporal de registros dentro del periodo autorizado. |

Cada cuenta ordinaria queda vinculada a una única empresa. El acceso es directo después de iniciar sesión, sin selector de empresas. La migración 019 asigna cuentas con una única afiliación previa y bloquea las ambiguas hasta que el superadministrador las vincule expresamente desde el panel global. No se eliminan afiliaciones ni registros históricos. Los permisos se comprueban en servidor, no únicamente mediante ocultación visual.

## Arquitectura

```mermaid
flowchart TD
    U["Ordenador · Móvil · Tableta"] --> H["HTTPS / Cloudflare Tunnel"]
    H --> A["LXC Ubuntu 24.04 · Apache"]
    A --> P["FP360 · PHP 8.3 · PWA"]
    P --> DB[("MariaDB")]
    P --> D["Documentos privados"]
    P --> Q["Cola de avisos"]
    Q --> W["Trabajador systemd"]
    W --> R["API Resend"]
    DB --> B["Copias de seguridad"]
    D --> B
```

**Tecnología:** PHP 8.3, MariaDB, Apache, HTML/CSS/JavaScript, PWA, QR y API REST. No requiere contratar una licencia de servidor web de terceros. Los servicios externos, como Resend y Cloudflare, se configuran y contratan por separado si procede.

## Instalación

**Rama de despliegue existente: `coolify-pilot`.** Esta rama conserva el Compose original (servicios web, db, init y worker; volúmenes db-data y documents; variables FP360_DB_ROOT_PASSWORD, FP360_DB_PASSWORD, FP360_TERMINAL_SECRET y FP360_PUBLIC_ORIGIN). No cambiar a la rama main ni recrear el recurso en una instalación existente. Antes de Redeploy, realizar copia externa con web y worker detenidos, siguiendo la guía. No se ha incorporado aquí el Compose alternativo de main, para no cambiar los nombres de volúmenes ni la configuración de Coolify.

[Guía de Coolify](docs/coolify.md).

### Instalación tradicional en LXC

### Requisitos recomendados

| Recurso | Configuración inicial orientativa |
|---|---|
| Entorno | Contenedor LXC dedicado sobre Proxmox, con systemd |
| Sistema | Ubuntu 24.04 LTS limpio |
| CPU | 2 vCPU |
| Memoria | 4 GB |
| Disco | 30 GB ampliables según volumen documental |
| Red | Acceso a Internet, HTTPS externo y puerto 80 interno restringido |
| Permisos | Consola root del contenedor, no del nodo Proxmox |

### 1. Instalación desde GitHub

Ejecutar **dentro del contenedor dedicado**, como root. Revisar el código descargado antes de ejecutarlo:

```bash
apt-get update
apt-get install -y --no-install-recommends curl ca-certificates
curl -fsSL https://raw.githubusercontent.com/atreyu1968/FP360ControlLaboral/main/scripts/install.sh -o /root/fp360-install.sh
less /root/fp360-install.sh
bash /root/fp360-install.sh
```

El asistente solicita el dominio público, nombre, correo y contraseña inicial del administrador. Instala dependencias, crea una base de datos y cuenta restringida, aplica migraciones, configura Apache, el almacén documental y el temporizador de correo. No debe sobrescribir una instalación existente. La rama `main` es mutable: revise el código y la revisión que va a instalar.

### 2. Acceso HTTPS

Configure el dominio en el túnel existente de Cloudflare hacia la IP privada del contenedor y puerto 80. El instalador no modifica el túnel de Proxmox. Limite el acceso directo al puerto 80 y no publique MariaDB.

### 3. Primer acceso

Entre como superadministrador con las credenciales creadas por el instalador. Desde Administración global · Empresas cree la empresa junto a su administrador independiente. Inicie sesión con esa nueva cuenta para configurar centros, plantilla, horarios y permisos. El superadministrador puede entrar explícitamente en una empresa desde el directorio global y volver al panel global. Para las pruebas utilice exclusivamente datos ficticios.

[Guía completa de instalación y mantenimiento](docs/instalacion.md).

## Despliegue en Coolify (piloto)

**Historial del primer despliegue (8/12/2026):** primer despliegue satisfactorio en Proxmox, LXC Debian no privilegiado, Coolify 4.7.10 y Docker 29.10.1. A las 12:50:41 (Canarias), el registro confirmó MariaDB healthy, inicializador completado, web healthy y worker iniciado; duración 44 segundos desde las 12:49:57. Resueltos el disco lleno y la discrepancia de credenciales. En aquel momento quedaban pendientes crear administrador, verificar HTTPS externo, funcionamiento real y persistencia. Solo datos ficticios.

Esta modalidad es independiente del instalador Ubuntu/systemd. Usar la rama [coolify-pilot](https://github.com/atreyu1968/FP360ControlLaboral/tree/coolify-pilot). No ejecutar los scripts nativos dentro de Docker.

### 1. Preparar Proxmox y Coolify

Instalar [Docker LXC de Community Scripts](https://community-scripts.org/scripts/docker), seguido de su complemento Coolify. Revisar los scripts antes de ejecutarlos; no reinstalar sobre un servicio existente. Docker dentro de LXC es experimental; valorar una VM dedicada.

```bash
# En el nodo Proxmox:
curl -fsSL https://raw.githubusercontent.com/community-scripts/ProxmoxVE/main/ct/docker.sh -o /root/docker-lxc.sh
cat /root/docker-lxc.sh
var_os=debian bash /root/docker-lxc.sh
```

Elegir LXC no privilegiado con nesting y keyctl, 4 vCPU según capacidad, 4096 MiB RAM, 2048 MiB swap, 100 GiB de disco, IP privada estable y arranque automático. No exponer el socket Docker.

```bash
# Dentro del LXC Docker:
curl -fsSL https://raw.githubusercontent.com/community-scripts/ProxmoxVE/main/tools/addon/coolify.sh -o /root/coolify-addon.sh
cat /root/coolify-addon.sh
bash /root/coolify-addon.sh
```

Acceder a http://IP-LXC:8000 desde la red de administración. Comprobar almacenamiento disponible antes del primer despliegue.

### 2. Crear el recurso

1. Projects → New Project → production → New Resource → Public Git Repository.
2. URL: `https://github.com/atreyu1968/FP360ControlLaboral/tree/coolify-pilot`. En la interfaz probada la rama se detectó por la URL.
3. Docker Compose; base `/`; Compose `/docker-compose.yml`. Nombre: FP360 Control Laboral. Dejar vacíos los comandos pre/post-despliegue y desactivar auto-deploy durante el piloto.

### 3. Variables antes del primer Deploy

Generar tres claves únicas desde una consola privada:

```bash
for nombre in FP360_DB_ROOT_PASSWORD FP360_DB_PASSWORD FP360_TERMINAL_SECRET; do printf '%s=' "$nombre"; openssl rand -hex 32; done
```

En Environment Variables, introducir los valores reales (64 caracteres hexadecimales en minúsculas, distintos, sin espacios ni comillas). Completar esta plantilla antes de guardar:

```dotenv
FP360_DB_ROOT_PASSWORD=
FP360_DB_PASSWORD=
FP360_TERMINAL_SECRET=
FP360_PUBLIC_ORIGIN=https://laboral.example.com
```

Adaptar el dominio, sin barra final. Activar Runtime Variable y desactivar Build Variable. No incluir secretos en argumentos de compilación, GitHub ni registros. Guardar copia segura externa. Coolify añadió env_file a todos los servicios en el piloto; revisar el aislamiento real de secretos antes de producción.

### 4. Dominio y despliegue

Asignar exclusivamente a web el dominio interno HTTP (ejemplo: http://laboral.example.com), puerto 80. Con TLS en Cloudflare, evitar redirecciones HTTPS internas y dominios www innecesarios. Mantener el origen público HTTPS. Pulsar Deploy.

| Servicio | Estado esperado |
|---|---|
| db (MariaDB 11.4) | Healthy |
| init (migraciones y permisos) | Exited (0), normal |
| web (PHP 8.3/Apache) | Healthy |
| worker (cola de avisos) | Running |

En Terminal de web ejecutar `bash /opt/fp360/docker/admin.sh` para crear el primer administrador. No existe usuario predeterminado. No publicar el acceso antes de crear administrador y restringirlo.

Configurar un hostname independiente en Cloudflare Tunnel hacia http://IP-LXC:80, no localhost del nodo. Mantener intacta la ruta de administración de Proxmox. Restringir el piloto mediante Cloudflare Access. Probar primero `curl -I -H 'Host: laboral.example.com' http://IP-LXC:80/`, después HTTPS, fichaje, documentos y persistencia con datos ficticios. El acceso externo aún no está verificado.

### 5. Diagnóstico de incidencias reales

**Disco lleno / Redis MISCONF:** el LXC se creó con 4 GiB y llegó al 100 %. Redis no podía guardar RDB (No space left on device); Coolify y Redis estaban unhealthy. Desde Proxmox comprobar CT y almacenamiento (100 es el ejemplo):

```bash
pct list
pct config 100
pvesm status
pct exec 100 -- df -h /
```

Si el disco actual es menor que 100 GiB, hay capacidad suficiente y copia previa cuando corresponda:

```bash
pct resize 100 rootfs 100G
pct set 100 --memory 4096 --swap 2048 --cores 4
pct exec 100 -- df -h /
pct exec 100 -- free -h
pct exec 100 -- docker ps -a
```

Tras ampliar el disco, Coolify y Redis recuperaron el estado healthy. No borrar imágenes o volúmenes ni desactivar la protección de escritura de Redis. Detenerse ante errores del resize.

**init exit 1:** identificar los contenedores actuales mediante `pct exec 100 -- docker ps -a`. Consultar `pct exec 100 -- docker logs --tail 50 NOMBRE_INIT`. Los nombres cambian con cada despliegue.

Si la clave no tiene 64 caracteres, revisar longitud y formato sin imprimir valores:

```bash
pct exec 100 -- docker inspect --format '{{range .Config.Env}}{{println .}}{{end}}' NOMBRE_INIT | awk -F= '/^FP360_(DB_ROOT_PASSWORD|DB_PASSWORD|TERMINAL_SECRET)=/ {v=substr($0,index($0,"=")+1); print $1 ": " length(v) " caracteres | " (length(v)==64 && v ~ /^[0-9a-f]+$/ ? "CORRECTO" : "INCORRECTO")}'
```

**Access denied después de cambiar claves:** MariaDB inicializa credenciales solo en un volumen nuevo. Cambiar la variable no modifica la contraseña existente. Verificar con el nombre actual de db:

```bash
pct exec 100 -- docker exec NOMBRE_DB sh -c 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb --protocol=socket -uroot -Nse "SELECT 1;"'
```

Si falla, detener los redeploys y realizar una rotación coordinada con la contraseña anterior o una recuperación controlada y respaldada. En el piloto se comprobaron cero tablas antes de cambiar las claves. Se indicó detener db, guardar una copia fría del volumen y arrancar temporalmente la misma versión de MariaDB con `--skip-grant-tables --skip-networking`, red Docker `none`, volumen existente y usuario mysql. Tras verificar las cuentas root, se indicó ejecutar FLUSH PRIVILEGES y ALTER USER para root@localhost y root@%, usando el nuevo secreto hexadecimal de Coolify sin mostrarlo, detener y retirar el contenedor temporal (sin borrar volúmenes), arrancar db normalmente y comprobar SELECT 1. El operador confirmó la recuperación y el despliegue posterior fue satisfactorio. No se ha inspeccionado directamente la copia ni el resultado de cada comando de recuperación. No arrancar simultáneamente dos servidores MariaDB sobre el mismo volumen. Para instalaciones con datos reales, validar respaldo y procedimiento específico antes de intervenir. No borrar volúmenes para resolver un error de contraseña.

### 6. Actualizaciones y copias

Conservar los volúmenes db-data y documents y los secretos originales (el secreto de terminal también protege la clave Resend). No usar docker compose down -v. Antes de actualizar, respaldar MariaDB, documentos, variables y revisión Git fuera del almacenamiento del servidor; ensayar restauración. El inicializador verifica hashes de migraciones; DDL puede quedar parcialmente aplicado si falla. No reintentar a ciegas. Mantener una sola instancia de worker y Resend desactivado hasta verificar su configuración.

[Guía técnica complementaria](docs/coolify.md).

## Configuración del correo con Resend

1. Verifique su dominio en [Resend Domains](https://resend.com/domains).
2. Cree una [clave API](https://resend.com/api-keys) con permiso de envío y, si está disponible, limitada al dominio remitente.
3. En FP360, como administrador de plataforma, abra **Organización → Correo · Resend**.
4. Introduzca nombre, dirección remitente y clave API. Guarde con los envíos desactivados.
5. Solicite un correo de prueba y compruebe su buzón y el registro en Resend.
6. Revise la cola antes de activar el envío periódico.

No es necesario configurar un servidor SMTP. Los mensajes son genéricos, sin documentos adjuntos, credenciales ni contenido laboral. La clave se cifra con AES-256-GCM; conserve de forma segura el secreto del servidor necesario para descifrarla. El temporizador procesa la cola aproximadamente cada minuto tras cada ejecución. La aceptación de la API no confirma entrega al buzón. No se han validado envíos con una cuenta Resend real.

[Manual completo de Resend](docs/resend.md).

## Actualización y mantenimiento

Para el despliegue LXC tradicional, desde la consola root del contenedor (en Coolify utilice Redeploy según la guía):

```bash
# Actualización desde GitHub con copia previa
bash /opt/fp360-control-laboral/scripts/update.sh

# Copia manual
bash /opt/fp360-control-laboral/scripts/backup.sh
```

La restauración reemplaza la base de datos y documentos; exige una confirmación expresa y crea una copia previa. Use solo copias locales confiables y pruebe primero en un contenedor separado.

```bash
bash /opt/fp360-control-laboral/scripts/restore.sh /var/backups/fp360-control-laboral/NOMBRE-DE-COPIA
```

Las copias locales no están cifradas y no incluyen todos los secretos de configuración. Proteja los secretos por separado, configure copias externas cifradas y defina su retención. Después de una restauración, revise la cola antes de volver a activar Resend.

## Seguridad y privacidad

**Fase 1 de adaptación normativa (0.9.10-dev):** fichaje directo con credenciales en tableta vinculada al centro, sin sesión personal; avisos de privacidad por empresa con historial y confirmación de recepción no condicionante. La geolocalización requiere información específica publicada y no se recoge en el fichaje directo por tableta. Esta fase no acredita cumplimiento integral. Consulte [manual de la fase 1](docs/cumplimiento-fase1.md).

[Revisión técnica de cumplimiento laboral y RGPD (8/12/2026)](docs/cumplimiento-normativo.md). La revisión identifica requisitos pendientes antes de producción y no constituye una certificación jurídica.

- Control de acceso por empresa y rol, validación de sesiones y protección CSRF.
- Contraseñas almacenadas mediante hash; clave Resend cifrada y fuera de los registros.
- Registros originales conservados; rectificaciones con motivo, autor y fecha.
- Hora de registro del servidor en UTC y presentación según zona horaria configurada.
- Fotografías JPEG normalizadas de hasta 512 px, sin metadatos originales; acceso privado. Sin corrección automática de orientación EXIF en esta versión.
- Documentos almacenados fuera del directorio web; verificación de huella SHA-256 y descargas autorizadas.
- Geolocalización opcional, solo al fichar, sin conservación de coordenadas personales.
- No se almacenan credenciales ni información laboral real en GitHub.

La seguridad, las obligaciones de registro de jornada, conservación, protección de datos, información a trabajadores y tratamiento por proveedores externos requieren validación previa a la explotación real. Las medidas técnicas descritas no constituyen una garantía de cumplimiento normativo ni una auditoría independiente.

## Pruebas y estado de validación

| Comprobación | Estado |
|---|---|
| Sintaxis PHP y Bash | Superada en CI |
| Integración de MariaDB y migraciones | Superada en CI |
| Navegador Chromium conectado a MariaDB | Superada en CI |
| Aislamiento multiempresa y roles | Casos automatizados superados |
| Fichajes, fotografías, documentos, informes, Excel y aceptación | Casos automatizados superados |
| Configuración de Resend y protección de clave | Casos automatizados superados con datos ficticios |
| Exportación y recuperación de datos | Superada en base desechable de CI |
| Instalador, actualizador y restauración en LXC real | Pendiente |
| Correo Resend con dominio y cuenta reales | Pendiente |
| Dispositivos móviles físicos y QR en entorno real | Pendiente |
| Seguridad, concurrencia, carga, normativa y manuales definitivos | Pendiente de validación integral |

[Consultar GitHub Actions](https://github.com/atreyu1968/FP360ControlLaboral/actions). Los resultados de CI cubren casos concretos, no todos los escenarios de explotación.

## Documentación

| Documento | Contenido |
|---|---|
| [Coolify y Docker Compose](docs/coolify.md) | Instalación, variables, volúmenes, actualizaciones y recuperación |
| [Instalación y mantenimiento](docs/instalacion.md) | Despliegue, túnel, actualización y copias |
| [Guía de operación](docs/cierre-funcional.md) | Procedimientos para administración, trabajador y asesoría |
| [Configuración Resend](docs/resend.md) | Correo, seguridad, cola y diagnóstico |
| [Registro horario](docs/registro-horario.md) | Fichajes y trazabilidad |
| [Terminal QR y PWA](docs/terminal-pwa.md) | Fichaje presencial y acceso móvil |
| [Horarios y cuadrantes](docs/horarios.md) | Planificación de jornadas |
| [Vacaciones y permisos](docs/vacaciones.md) | Saldos, solicitudes y resoluciones |
| [Bolsa de horas](docs/bolsa-horas.md) | Autorizaciones y compensaciones |
| [Informes](docs/informes.md) | Exportación y acceso de consulta |
| [Portal del empleado](docs/portal-empleado.md) | Documentos, acuses y comunicaciones |
| [Proyectos e API](docs/proyectos-api.md) | Imputaciones e integraciones |
| [Arquitectura](docs/arquitectura.md) | Diseño técnico |
| [Hoja de ruta](docs/hoja-de-ruta.md) | Alcance de desarrollo |

## Identidad y derechos

FP360 Control Laboral se desarrolla con código e identidad visual propios. No incluye código ni recursos propietarios de terceros. La biblioteca abierta [jsQR](https://github.com/cozmo/jsQR) se distribuye bajo [Apache-2.0](docs/licenses/jsQR-LICENSE.txt). Este README no concede una licencia de reutilización.

---

<p align="center"><strong>FP360 Control Laboral</strong><br>Plataforma de registro horario y gestión laboral · Proyecto en desarrollo</p>
