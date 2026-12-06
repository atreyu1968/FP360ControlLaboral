# Cierre funcional y guía de operación — 0.9.7-dev

Esta entrega conserva el alcance aprobado; no certifica que el producto esté listo para producción.

## Administrador y RRHH
1. Inicie sesión y elija Empresa activa. Cree centros y departamentos antes de importar.
2. Organización > Administración de plantilla: descargue la plantilla XLSX o CSV, complete las cinco columnas y valide. Excel: una hoja, 100 empleados, sin fórmulas ni macros; códigos como texto. Compruebe la vista previa y confirme. Entregue las credenciales iniciales individualmente por canal seguro. Las cuentas existentes no se reasignan automáticamente.
3. Abra la ficha de un empleado desde Plantilla. Configure departamento, centro, código, foto y, como administrador, teletrabajo. No introduzca fotos reales hasta completar la evaluación de privacidad.
4. Organización > Administración de plantilla > Imagen corporativa: seleccione paleta, nombre, distintivo y logotipo. El logotipo aparece en la cabecera principal y el informe imprimible. La pantalla de acceso no identifica empresa antes de autenticar.
5. Registro horario > Terminales QR: configure QR y, si está justificado, coordenadas y radio (20–5000 m). No active geolocalización sin informar a los trabajadores. No se almacenan coordenadas personales; ubicación ausente, imprecisa o fuera del radio queda anotada. No debe emplearse como única prueba disciplinaria.
6. Planificación: cree plantillas y asigne turnos; use el calendario anual y rotaciones para patrones repetidos. Revise festivos y convenios. Vacaciones: asigne saldo natural y resuelva peticiones. Bolsa de horas: revise jornadas comparables antes de autorizar.
7. Portal: entregue PDF individual, marque acuse si procede; para contratos puede solicitar aceptación expresa. No confunda recepción con aceptación. Revise la evidencia desde el documento.
8. Informes: elija periodo y formato. Los informes imprimibles se guardan en PDF desde el navegador. El administrador puede autorizar inspección temporal o asesoría revocable; no comparta cuentas.
9. Proyectos: cree cliente y proyecto, asigne empleados y coste, revise imputaciones. No son importes de nómina.

## Trabajador
Seleccione empresa, abra Fichaje, registre entrada, pausas, reanudación y salida. Si se requiere QR, escanee el del centro y seleccione movimiento antes de caducar. Si se autoriza teletrabajo, declárelo expresamente en cada movimiento. Si la ubicación falla, el registro se conserva para revisión (salvo otras restricciones, como QR obligatorio). Consulte ficha, horarios, vacaciones, bolsa y documentos. Para corregir un fichaje, solicite rectificación con motivo. Para aceptar un contrato, descargue y lea el PDF, marque la declaración expresa y confirme su contraseña; podrá imprimir la evidencia. No acepte si discrepa del contenido.

## Asesoría
La empresa cliente autoriza la cuenta desde Organización > Delegaciones de asesoría. Una cuenta puede recibir varias delegaciones, pero solo consulta y exporta los registros de la empresa activa. La revocación en una empresa no afecta a las otras. No permite modificar fichajes ni consultar expedientes documentales o fotografías.

## Correo opcional
En documentos y circulares, marcar expresamente el aviso por correo. Se encola un mensaje genérico, sin adjuntos, asunto original, credenciales ni datos laborales. En una circular se usa la plantilla activa en ese momento; en el envío se comprueba que la afiliación siga activa. No existe reenvío automático de estados inciertos. Los correos se envían individualmente, no mediante listas CC.
El operador debe configurar un transporte local compatible con PHP mail() (por ejemplo un relay autenticado configurado fuera de la aplicación) y un remitente verificado. No se incluye ni activa un servidor SMTP automáticamente.

Ejecutar desde una consola root solo tras configurar el transporte y verificarlo con cuentas de prueba:

    set -a
    source /etc/fp360-control-laboral/env
    set +a
    export FP360_MAIL_FROM='remitente-verificado@example.invalid'
    flock -n /run/lock/fp360-mail.lock php8.3 /opt/fp360-control-laboral/scripts/send-notifications.php

Sustituya el remitente de ejemplo. Puede programar el comando en el servidor una vez probado; revise los estados de cola. Aceptado significa que el transporte aceptó el mensaje, no que el destinatario lo haya recibido. Un fallo o interrupción incierta requiere revisión del operador antes de cualquier reenvío. No se han enviado correos reales en CI.

## Aceptación y firma
La aceptación interna conserva el texto, su versión, la identidad de cuenta, fecha UTC y SHA-256 del documento. Exige contraseña y manifestación expresa. No modifica el PDF original. No constituye por sí misma firma avanzada o cualificada ni certifica la eficacia contractual; para esos requisitos se necesita un servicio de firma adecuado y revisión jurídica.

## Criterios de cierre
Pruebas PHP, MariaDB y Chromium sobre base desechable y datos ficticios. El flujo de CI incluye copia y restauración en una base desechable, no ejecución del instalador completo en Proxmox. Pendientes de aceptación: instalación limpia y actualización/restauración con los scripts reales en LXC; HTTPS/túnel, dispositivos reales y QR, envío de correo real controlado, seguridad, concurrencia, conservación, copias externas cifradas, adecuación normativa y manuales definitivos con capturas del entorno instalado. La aplicación no debe tratar datos reales hasta su validación. La modalidad de simulación está cubierta por una instalación separada con datos ficticios; no existe integración efectiva con FP Dual Conecta.
