# Arquitectura y requisitos

## Capas
- public/: punto de entrada HTTP y recursos públicos, manifiesto PWA.
- src/: dominio, servicios, autenticación, repositorios y controladores.
- database/migrations/: migraciones numeradas.
- tests/: pruebas unitarias, integración y aislamiento multiempresa.
- scripts/: instalación, actualización, copias y restauración.
- docs/: manuales y decisiones técnicas.
- var/: datos privados fuera del directorio público, no versionados.

## Roles
Administrador de plataforma; administrador de empresa; responsable de centro; responsable de RRHH; empleado; inspector autorizado de solo lectura; asesor con delegación explícita. Los permisos se comprobarán en servidor en cada operación y para cada empresa.

## Modelo de datos inicial
Empresas, centros, usuarios, afiliaciones y roles, empleados, horarios, turnos, eventos de fichaje, solicitudes de rectificación, resoluciones, permisos, vacaciones, proyectos, documentos y eventos de auditoría. Toda entidad de negocio llevará identificador de empresa y relaciones que impidan cruces entre empresas.

## Motor de fichaje
Estados: fuera, trabajando y pausa. Entrada desde fuera; pausa desde trabajando; reanudación desde pausa; salida desde trabajando o pausa con cierre explícito. Rechazo de transiciones inválidas. Hora del servidor en UTC, zona IANA del centro y clave idempotente por operación. Transacción y bloqueo por empleado para evitar duplicados concurrentes. Jornadas nocturnas y descansos tendrán pruebas específicas. Rectificaciones no sobrescribirán el evento original.

## Seguridad
Contraseñas con Argon2id si está disponible; cookies seguras y protección CSRF; consultas parametrizadas; límites de intentos; autorización por objeto y empresa; secretos fuera del repositorio; registro de auditoría sin datos innecesarios. QR temporales firmados, de alcance limitado y no sustitutivos de autenticación. No se realizará seguimiento de ubicación continuo.

## Despliegue
Ubuntu LTS, PHP 8.3+, MariaDB, Apache o Nginx. Exposición HTTPS mediante proxy de confianza; túnel Cloudflare opcional. Los instaladores se diseñarán para entornos limpios y no modificarán el túnel existente. Actualizaciones con backup, migraciones y procedimiento de recuperación.

## Criterios de aceptación inicial
1. Un empleado no puede consultar registros de otra empresa.
2. Una solicitud repetida no duplica fichajes.
3. Una rectificación conserva original y autorización.
4. Informes reproducibles a partir de eventos originales y rectificaciones autorizadas.
5. Pruebas de zona horaria Atlantic/Canary, cambio de hora y jornadas que cruzan medianoche.
6. Acceso de auditoría de solo lectura y exportación controlada.
7. Validación de seguridad y normativa antes de uso real.

## Ámbito de cuenta (migración 019)
Las cuentas ordinarias tienen una empresa exclusiva (users.company_scope_id); la afiliación activa sigue siendo obligatoria. Las cuentas antiguas sin ámbito y con múltiples afiliaciones se bloquean por defecto hasta resolución expresa por superadministración. El directorio global, el alta de empresa y la creación de su administrador son operaciones reservadas a platform_admin. No se eliminan registros previos. Las sesiones ordinarias se asignan a su empresa automáticamente; los QR no pueden cambiarla. El permiso de API se vuelve a verificar contra el ámbito de cuenta. La asesoría no permite cambiar de empresa con la misma cuenta.

## Centros de trabajo
La relación empresa-centros es uno a muchos. El administrador de empresa gestiona todos los centros de su propia empresa, sin convertir sucursales en empresas distintas. Cada centro dispone de su QR, política de geolocalización y festivos configurados. La ficha de cada empleado referencia un centro asignado (o ninguno); puede cambiarse a otro centro de la misma empresa. Actualmente no se admite la asignación simultánea a varios centros ni el fichaje indistinto en ellos cuando se exige QR. El ámbito de cuenta es la empresa, no el centro. Los identificadores de centros de otra empresa se rechazan.
