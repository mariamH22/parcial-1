# Pruebas realizadas

Fecha de verificación: 14 de julio de 2026.

- **Sintaxis PHP:** 29 archivos revisados con `php -l`; sin errores.
- **Sanitización y validación:** OK: sanitización, formato título, teléfono, correo, decimal y validaciones.
- **Firma e integridad:**
  - OK: registro original = íntegro.
  - OK: registro con salario adulterado = rechazado.
- **Exportación Excel:** OK: estructura OpenXML válida, ZIP sin errores y contenido esperado.
- **Conexión MySQL:** OK: PHP consultó los catálogos importados en `itech_contrataciones`.
- **Servidor incorporado:** rutas `/`, `/colaboradores/crear`, `/reportes` y `/reportes/exportar` respondieron HTTP 200.
- **Exportación desde la aplicación:** OK: `/reportes/exportar` devolvió `application/vnd.openxmlformats-officedocument.spreadsheetml.sheet` y el archivo descargado pasó `unzip -t`.
