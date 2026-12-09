# Revisión técnica de cumplimiento laboral y protección de datos — 8 de diciembre de 2026

Ámbito: FP360 Control Laboral 0.9.9.2-dev, revisión de código, no auditoría independiente del servidor ni certificación jurídica. Conclusión: base técnica para registro de jornada; no declarar cumplimiento integral ni habilitar explotación real sin resolver los puntos críticos y las obligaciones organizativas.

## Marco vigente consultado
- Estatuto de los Trabajadores, texto consolidado actualizado 25/11/2026: https://www.boe.es/buscar/act.php?id=BOE-A-2015-11430 (arts. 12.4.c, 20.3, 34, 35, 37, 38). Art. 34.9: inicio y fin reales, cuatro años, disponibilidad a trabajador, representación e Inspección, organización y documentación mediante negociación/acuerdo o decisión previa consulta a representantes.
- RGPD: https://eur-lex.europa.eu/legal-content/ES/TXT/?uri=CELEX%3A32016R0679 (arts. 5, 6, 9, 12–22, 25, 28, 30, 32–35, 44 y ss.).
- LOPDGDD: https://www.boe.es/buscar/act.php?id=BOE-A-2018-16673 (arts. 32, 87–90).
- Ley 10/2021: https://www.boe.es/eli/es/l/2021/07/09/10/con (arts. 11, 14, 17, 18).
- AEPD: https://www.aepd.es/preguntas-frecuentes/3-tratamiento-de-datos-en-el-ambito-laboral/FAQ-0311-es-necesario-el-consentimiento-del-trabajador-para-implantar-un-sistema-de-control-horario
- Proyecto de RD de registro: https://expinterweb.mites.gob.es/participa/form/2025014 ; consulta técnica https://expinterweb.mites.gob.es/participa/form/2026010 . No se ha localizado publicación definitiva en BOE en esta revisión; no tratar borradores como norma vigente.
- Resend DPA: https://resend.com/legal/dpa ; Cloudflare DPA: https://www.cloudflare.com/cloudflare-customer-dpa/ . Revisar contratos realmente aplicables, subencargados, ubicaciones y transferencias antes de utilizar datos reales.

## Hallazgos laborales
| Prioridad | Hallazgo | Evidencia y cierre requerido |
|---|---|---|
| Alta | Registro y correcciones | src/clock.php, src/corrections.php conservan original y revisión. Reforzar privilegios SQL (actualmente DML general), auditoría de accesos y modificaciones, evidencia verificable y copias externas. No confundir hash o log con inmutabilidad. |
| Alta | Cuatro años y disponibilidad | No se ha identificado una política operativa integral de conservación/purga. src/reports.php permite hasta 31 días, 100 empleados; incluye plantilla histórica. Acceso temporal de inspector hasta 168 h y periodo autorizado de hasta 366 días. Asegurar acceso inmediato a todo el histórico exigible sin depender de un único administrador, exportación por lotes, y procedimientos para extrabajadores. |
| Alta | Representación | No hay rol de representante con ámbito, mandato y consulta limitada a registros necesarios. El acceso auditor/asesor no sustituye la obligación de facilitar el acceso a la representación. |
| Alta | Tiempo parcial y horas extra | Informe diario y totales no distinguen automáticamente horas ordinarias/complementarias/extraordinarias por modalidad de contrato y convenio. Art. 12.4.c: resumen mensual con recibo salarial y conservación mínima de cuatro años; art. 35.5: totalización por periodo de pago y entrega de resumen. |
| Alta | Dispositivos | La tableta muestra QR pero no permite fichar directamente sin móvil; ofrecer terminal empresarial o procedimiento de registro alternativo seguro, también para avería, falta de conexión, accesibilidad o QR caducado. El art. 17.2 Ley 10/2021 prohíbe exigir aplicaciones en dispositivos propios en trabajo a distancia. |
| Alta | Reglas de jornada | Turnos y bolsa no garantizan límites legales, descansos, jornada parcial, menores, compensaciones y excepciones de convenio; vacaciones por días naturales configurables no equivalen a aplicación integral de art. 38. Añadir avisos configurables y revisión humana; nunca descartar trabajo real por exceder un límite. |
| Media | Historial de centros | El centro asignado actual no representa todos los cambios históricos. Guardar centro y zona efectivos por movimiento y asignaciones con vigencia. |
| Media | Desconexión | Avisos y documentos no deben imponer disponibilidad fuera de horario. Política empresarial y horarios de avisos no urgentes. |

## Protección de datos
| Prioridad | Hallazgo | Acción |
|---|---|---|
| Alta | Información al interesado | No consta módulo de aviso de privacidad personalizado por empresa, versionado y accesible antes del tratamiento. Facilitar identidad/contacto del responsable, finalidades, bases, destinatarios, transferencias, conservación, derechos, reclamación y contacto DPD si procede. La base del registro obligatorio es art. 6.1.c RGPD, no consentimiento. |
| Alta | Retención y derechos | Diseñar plazos por categorías, bloqueo cuando corresponda, supresión segura de datos no necesarios y revisión de copias; preservar cuatro años y otras obligaciones/defensa de reclamaciones. Procedimiento verificable de derechos (no borrar registros exigibles por petición automática). |
| Alta | Geolocalización | src/location.php minimiza datos y no conserva coordenadas personales, por defecto desactivada. Requiere finalidad legítima diferenciada, necesidad, proporcionalidad, información previa a trabajadores y representantes, evaluación de riesgo e impacto si procede. Distancia y precisión siguen siendo datos personales. No utilizar como prueba única ni sanción automática. |
| Alta | Documentos y ausencias | PDF privados, acceso por empresa y hash, pero sin garantía de cifrado en reposo ni antimalware; evitar campos libres con diagnósticos; restringir documentos sensibles y registro de accesos, plazos específicos. |
| Alta | Multiempresa | Comprobaciones de ámbito en servidor y pruebas CI; superadministrador puede entrar en empresas. Si se opera como SaaS, limitar y auditar acceso de soporte con justificación, privilegio mínimo y contrato art. 28; no basta ser superadmin técnico. |
| Alta | Seguridad operativa | Contraseñas hash, CSRF, sesiones, TLS previsto y API Resend cifrada. Copias locales no cifradas, cuenta SQL con DML general, sin auditoría independiente, MFA administrativa no identificada. Reforzar autenticación, recuperación, rotación, copias externas cifradas, pruebas de restauración y pentest; medidas proporcionadas al riesgo. |
| Alta | Proveedores | Resend y Cloudflare reciben/tratan datos según configuración. Formalizar DPA, subencargados, transferencias internacionales y medidas suplementarias si proceden; avisos genéricos sin adjuntos; confirmar región y tratamiento reales. |
| Media | Fotografía | JPEG normalizada no es por sí sola tratamiento biométrico de identificación. Justificar finalidad y minimizar uso; no incorporar reconocimiento facial. |
| Media | Firma | src/acceptance.php registra manifestación, contraseña, huella y fecha. No afirmar firma avanzada/cualificada ni que todo contrato se formalice válidamente de esa manera. |
| Alta | Organización | Cada empresa responsable debe documentar registro de actividades, consulta laboral, análisis de riesgos, EIPD cuando alto riesgo, derechos, brechas (notificación a autoridad en 72 h cuando proceda y afectados si alto riesgo), formación, contratos y revisión periódica. El software no sustituye estas actuaciones. |

## Prioridad de cierre
1. Acceso alternativo sin móvil y contingencia; privacidad e información previa; control de acceso de superadministrador y representación.
2. Archivo de cuatro años, exportación histórica, integridad, recuperación y controles de retención.
3. Resúmenes mensuales, clasificación contractual, límites y descansos configurables, historial de centros.
4. Seguridad, derechos, proveedores, revisión jurídica por empresa y pruebas en instalación real.
5. Validar nueva normativa cuando se publique; no asumir obligatoriedad de API remota de Inspección o firma cualificada de cada fichaje sin texto definitivo.

No se ha comprobado el servidor Coolify real, contratos de proveedores, convenios concretos ni políticas organizativas de empresas. Los cambios de cumplimiento aquí descritos son recomendaciones pendientes, no funcionalidades implementadas en esta revisión.
