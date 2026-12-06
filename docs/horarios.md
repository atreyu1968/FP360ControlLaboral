# Horarios y cuadrantes — 0.4.0-dev

Aplicar 005_schedules.sql después de las migraciones anteriores. Los administradores de empresa y RRHH crean plantillas y asignan turnos a empleados por intervalo de fechas y días de la semana. Los trabajadores consultan exclusivamente su cuadrante. La asignación por lotes es transaccional, registra cada cambio y no sustituye asignaciones diferentes sin confirmación explícita. Las plantillas son inmutables en esta versión para conservar el significado de las asignaciones históricas.

Modalidades: horario continuo, partido (dos tramos en el mismo día), nocturno (un tramo que finaliza al día siguiente), flexible por minutos nominales y descanso explícito. La rotación se configura asignando cada semana el turno correspondiente. Un día sin asignar no significa descanso.

El cuadrante semanal permite navegar entre semanas y muestra el total nominal de horas previsto. Los minutos se calculan a partir de horas de reloj locales, no de duraciones UTC reales en días de cambio horario. No se aplica automáticamente normativa de descansos, convenios ni vacaciones. Pendientes: rotación automática, calendario mensual y festivos, detección de solapamiento entre asignaciones contiguas, cálculo de desviaciones con jornadas nocturnas y horario de verano, pruebas de integración y revisión jurídica.

Pruebas: php tests/schedules_test.php. No utilizar el prototipo con datos reales.
