# Matriz de cumplimiento de la rúbrica

| Punto | Evidencia principal |
|---:|---|
| 1–8 | `app/Views/colaboradores/create.php`, tabla `colaboradores` y catálogos de sangre/ruta. |
| 9–10 | Campos correo/celular, validación PHP y restricciones `UNIQUE`/`CHECK` en SQL. |
| 11–15 | Tabla `perfiles_laborales`: ocupación, salario, fechas y `cargo_activo`. |
| 16 | `IntegritySigner.php`: firma RSA-SHA256 de salario, código, tipo, planilla, ocupación y fecha. |
| 17 | Baja/promoción asignan `empleado_activo = 0` cuando existe `fecha_fin`; default 1. |
| 18 | Formulario de baja exige `motivo_baja`. |
| 19 | Footer dinámico con año actual y contacto en `Views/layouts/app.php`. |
| 20 | CSS completo y responsivo en `public/assets/css/app.css`. |
| 21 | `database/schema.sql` crea la base importable en phpMyAdmin. |
| 22 | `app/Core/Database.php` centraliza conexión PDO y transacciones. |
| 23 | Tablas de colaborador, perfil y catálogos de planilla, ocupación, etc. |
| 24 | Todas las llaves foráneas usan `ON DELETE RESTRICT ON UPDATE CASCADE`. |
| 25 | Reporte web, vista SQL y columna `resumen_csv` separada por comas. |
| 26 | `XlsxExporter.php` genera un `.xlsx` OpenXML sin bibliotecas externas. |
| 27 | Reporte verifica firma y muestra verde para íntegro, rojo para adulterado. |
| 28 | `Validator.php` es una clase de métodos estáticos. |
| 29 | `DataSanitizer.php` es una clase de métodos estáticos. |
| 30 | `DataSanitizer::title()` estandariza nombre, apellido y nacionalidad. |
| 31 | Carpetas MVC separadas por responsabilidad. |
| 32 | Proyecto incluye SQL, `.gitignore` y comandos de Git en el README. |

## Escenario obligatorio de promoción

`ColaboradorController::promote()` ejecuta una transacción que:

1. bloquea el perfil vigente;
2. lo desactiva con `fecha_fin`, `cargo_activo = 0`, `empleado_activo = 0` y motivo “Promoción interna”;
3. crea un nuevo perfil firmado con `cargo_activo = 1`;
4. conserva ambos perfiles enlazados por el código autonumérico del colaborador.

El reporte usa `LEFT OUTER JOIN`, por lo que también aparecen colaboradores que todavía no tengan un perfil asociado.
