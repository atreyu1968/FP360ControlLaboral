# Vacaciones y permisos — 0.5.0-dev

Aplicar 006_leave.sql después de las migraciones anteriores. RRHH configura individualmente el saldo anual en días naturales. No existe un derecho predeterminado: el responsable debe comprobar contrato, convenio y normativa. El sistema incluye solicitudes de vacaciones, permisos retribuidos, no retribuidos y otras ausencias, resolución motivada, retirada de solicitudes pendientes y auditoría. Los empleados solo consultan sus propios datos. No se deben incluir datos médicos.

El saldo aprobado se descuenta por días naturales inclusivos. Las solicitudes pendientes reservan disponibilidad al solicitar, sin descontar el saldo aprobado. Las vacaciones que cruzan el año deben dividirse. Las solicitudes solapadas se rechazan. El saldo no puede reducirse por debajo de lo aprobado. No se permite cancelar una ausencia ya aprobada en esta versión.

El calendario mensual muestra ausencias aprobadas y festivos introducidos manualmente para cada centro. Los ámbitos nacional, autonómico, insular y municipal son etiquetas de clasificación, no fuentes oficiales automáticas. Los festivos aún no modifican las jornadas previstas. Pendientes: vacaciones en días laborables, prorrateo, arrastre de saldo, permisos por horas, bajas médicas con controles específicos, cancelación de aprobaciones, edición de festivos, bolsa de horas, integración con planificación y pruebas MariaDB.

Pruebas: php tests/leave_test.php. No utilizar con datos reales antes de las pruebas de integración y revisión jurídica.
