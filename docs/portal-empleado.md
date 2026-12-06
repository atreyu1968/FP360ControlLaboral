# Portal del empleado — 0.7.0-dev

Aplicar 009_portal.sql. Configurar FP360_DOCUMENT_ROOT con un directorio dedicado, fuera del repositorio y de la raíz web, accesible exclusivamente por el usuario del servicio PHP (permisos 0700). Configurar upload_max_filesize=10M y post_max_size=12M o superior. Habilitar fileinfo. Incluir el directorio en copias cifradas y probar restauración conjunta con MariaDB.

RRHH puede entregar PDF individuales (nóminas, contratos, certificados u otros) de hasta 10 MB. Los nombres de almacenamiento son aleatorios; se conserva SHA-256, tamaño, destinatario y autor. La descarga exige sesión, CSRF, empresa y autorización por destinatario. El acuse voluntario registra identidad, versión del texto, fecha y hash del documento. No implica conformidad, firma contractual, firma avanzada o cualificada. No se realiza análisis antimalware ni validación estructural completa del PDF: comprobar los archivos y utilizar un escáner antes de producción.

Las comunicaciones son avisos de texto publicados por RRHH a toda la plantilla o individualmente, con confirmación de lectura. Las circulares generales son visibles a futuros empleados de la misma empresa. No hay envío de correo, chat bidireccional ni notificaciones push. No almacenar información sensible en avisos generales.

Pendientes: pruebas de integración MariaDB y carga/descarga HTTP, antivirus, cifrado en reposo, política de conservación y borrado, paginación, sustitución documental, solicitud de certificados, mensajería bidireccional y firma electrónica conforme al caso de uso. No introducir documentos reales en esta versión de desarrollo.
