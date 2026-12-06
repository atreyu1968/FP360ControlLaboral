# FP360 Control Laboral

Sistema multiempresa de registro horario y gestión laboral, autohospedado, con una modalidad didáctica para Formación Profesional.

**Estado:** versión 0.9.7.1-dev. Código inicial de autenticación, multiempresa, fichajes, rectificaciones, terminal QR, planificación semanal y gestión de vacaciones y permisos. Incluye instalador para Ubuntu 24.04 LTS y pruebas iniciales de integración MariaDB. No es todavía un producto validado para producción.

## Objetivos
- Registro de entrada, salida, pausas e incidencias mediante navegador, PWA y terminal QR.
- Gestión de empresas, centros, empleados, horarios, turnos, vacaciones, permisos y bolsa de horas.
- Informes, exportación, auditoría, acceso restringido a inspección y API.
- Gestión documental, comunicaciones y modalidad de asesoría multiempresa.
- Modo de simulación docente separado de datos reales e integración opcional con FP Dual Conecta.
- Instalación y actualización automatizadas en Ubuntu LTS sobre Proxmox, con HTTPS mediante proxy o Cloudflare Tunnel.

## Arquitectura prevista
PHP 8.3+, MariaDB, HTML/CSS/JavaScript, PWA, API REST. Aislamiento por empresa, control de roles, sesiones seguras, migraciones de esquema, copias de seguridad verificables y pruebas automatizadas.

## Seguridad y privacidad
Los registros originales serán inmutables para usuarios ordinarios; las correcciones serán eventos adicionales con motivo, autor y fecha. El servidor asignará la hora de recepción en UTC y presentará la zona horaria del centro. Se diferenciarán la hora declarada y la hora recibida. No se almacenarán credenciales ni datos de trabajadores en GitHub. Geolocalización opcional, limitada al fichaje y sometida a evaluación de necesidad y proporcionalidad. No se contempla biometría en la primera versión.

La normativa aplicable y la seguridad deberán revisarse antes de cualquier puesta en producción. La conservación de registros se diseñará para cumplir los plazos legales aplicables.

## Instalación de pruebas

Siga la [guía de instalación y mantenimiento](docs/instalacion.md) en un contenedor Ubuntu 24.04 LTS dedicado. No utilice datos reales.

## Interfaz

Navegación por pantallas con menú lateral plegable, panel de inicio con indicadores calculados a partir de la empresa activa, buscador de plantilla y diseño adaptable. Si JavaScript no está disponible, los formularios y secciones siguen accesibles en una única página. La navegación visual no reemplaza los controles de autorización del servidor.

La ficha individual de trabajador ofrece siete pestañas de consulta y acceso a sus informes y documentos. El centro de notificaciones reúne recuentos de trámites y accesos directos. No incluye notificaciones push ni correo.

El panel de dirección incluye indicadores filtrados por centro y departamento, evolución diaria, presencia actual y puntualidad en jornadas comparables. Los datos se calculan para la plantilla actualmente activa; las jornadas sin fichaje no se clasifican automáticamente como absentismo.

La planificación anual muestra el calendario individual por colores y permite generar ciclos de hasta 28 días, con un máximo de 366 días por intervalo y 10.000 asignaciones por operación. La rotación no modifica días anteriores a hoy y comprueba solapamientos nocturnos con las asignaciones adyacentes. La edición profesional modifica código, departamento y centro dentro de la empresa activa, sin cambiar la identidad global de la cuenta.

## Administración de plantilla

Aplicar la migración 011_company_brand.sql. El administrador de empresa dispone de un directorio con filtros, altas CSV UTF-8 de hasta 100 empleados, vista previa válida durante diez minutos y confirmación de lote transaccional. Las contraseñas aleatorias se muestran una vez y deben entregarse individualmente por canal seguro. También se admite XLSX de una sola hoja, sin fórmulas, macros ni celdas combinadas, con plantilla descargable. Las bajas y reactivaciones afectan a la afiliación, conservan el historial y requieren motivo. No se permite dar de baja con una jornada abierta. Los departamentos son un catálogo complementario, no una restricción de las fichas existentes. La personalización comprende nombre visible, distintivo de iniciales y cuatro paletas en la cabecera principal y administración; admite además un logotipo gráfico en la cabecera principal y el informe imprimible. La pantalla de acceso anterior a seleccionar empresa conserva la identidad FP360.

## Desarrollo
- [Arquitectura y requisitos](docs/arquitectura.md)
- [Plan de desarrollo](docs/hoja-de-ruta.md)
- [Registro horario](docs/registro-horario.md)
- [Terminales QR y PWA](docs/terminal-pwa.md)
- [Horarios y cuadrantes](docs/horarios.md)
- [Vacaciones y permisos](docs/vacaciones.md)
- [Bolsa de horas](docs/bolsa-horas.md)
- [Informes de jornada y acceso de consulta](docs/informes.md)
- [Portal del empleado y comunicaciones](docs/portal-empleado.md)
- [Proyectos e integraciones API](docs/proyectos-api.md)

El proyecto se desarrolla con código e identidad visual propios. No incluye código ni recursos propietarios de terceros. No se concede una licencia de reutilización mediante este README.

## Fotografías de empleados

Migración 012_employee_photos.sql. RRHH y administración pueden añadir, sustituir y eliminar la fotografía desde la ficha individual. El trabajador consulta solo su propia imagen. La foto se almacena como JPEG normalizado (máximo 512 px en su dimensión mayor) en MariaDB, separada por empresa, y queda incluida en las copias de base de datos. Se descartan metadatos EXIF durante la recodificación; no se realiza reconocimiento facial. Las fotografías originales no se conservan. Se admiten JPEG, PNG y WebP hasta 5 MB y 12 megapíxeles. En instalaciones previas, ejecutar como root: apt-get update && apt-get install -y php8.3-gd antes de actualizar y reiniciar Apache. El instalador nuevo incluye GD. La eliminación de la foto activa no elimina las copias históricas de seguridad: aplicar su política de retención. Revisar la base jurídica, finalidad, necesidad y protección de datos antes de usar fotografías reales. No hay corrección automática de orientación EXIF en esta versión.

## Cierre de funcionalidades 0.9.7-dev

- Migraciones 013–017: geolocalización opcional durante el fichaje y teletrabajo declarado, logotipo, cola de correo, asesoría y aceptación documental. No se almacenan coordenadas personales; el resultado de ubicación no es prueba de presencia física. Una incidencia no elimina el registro.
- Excel: máximo 100 filas, 2 MB comprimidos, una hoja, cinco columnas de la plantilla. Códigos con ceros iniciales deben ser texto. Se rechazan fórmulas, macros y estructuras no admitidas.
- Avisos por correo: selección expresa en entrega documental o publicación de circular. Cola sin adjuntos, contenido genérico y acceso al portal. El administrador de plataforma configura Resend desde Organización > Correo · Resend. El instalador y actualizador incorporan el temporizador de envío; no se envía correo sin selección expresa y activación global. Consultar [guía Resend](docs/resend.md).
- Asesoría: delegaciones independientes por empresa, revocables; exclusivamente consulta y exportación de jornada. No se conceden permisos RRHH ni acceso a documentos privados.
- Aceptación documental: confirmación expresa y reautenticación mediante contraseña, huella SHA-256, declaración y evidencia imprimible. No equivale por sí sola a firma avanzada o cualificada ni certifica la validez jurídica del contrato.
- Estado: desarrollo estabilizado, sujeto a pruebas de instalación, seguridad, concurrencia, funcionamiento móvil y revisión jurídica antes de producción. El correo necesita configuración y comprobación con el transporte real.
