# Bolsa de horas — 0.5.1-dev

Aplicar 007_time_bank.sql tras las migraciones anteriores. La comparación usa días civiles locales, asignaciones nominales (reparte turnos nocturnos a medianoche) y fichajes efectivos rectificados, con minutos completos. Los días abiertos, sin planificación completa, con incidencias pendientes, festivos, ausencias o cambio horario quedan excluidos del cálculo automático y señalados para revisión. No implica calificación jurídica de horas extraordinarias ni descuenta salarios.

RRHH puede autorizar parte del exceso positivo comparable, bien como crédito en bolsa, bien como horas para liquidación externa. No se genera nómina. La compensación registra minutos de descanso ya disfrutado, previa comprobación humana, sin alterar el turno. El saldo no puede quedar negativo por compensación o anulación de crédito. Una anulación añade un movimiento enlazado y no elimina el original. Cada decisión conserva su cálculo o saldo de referencia, fecha, autor y justificación. Los empleados consultan solo sus datos.

Una modificación posterior del horario o fichaje puede dejar desactualizada una autorización; la comparación muestra discrepancias cuando el día sigue siendo comparable. La conciliación posterior exige revisión humana. Pendientes: políticas por convenio, cierre mensual, solicitud y planificación de compensaciones, tratamiento de días excepcionales, saldo negativo autorizado, límites legales, pruebas MariaDB y seguridad. No utilizar con datos reales.

Pruebas: php tests/time_bank_test.php.
