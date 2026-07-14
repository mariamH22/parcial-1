# iTECH Contrataciones — Parcial práctico PHP/MySQL

Aplicación MVC sin dependencias externas para registrar colaboradores, administrar perfiles laborales históricos, aplicar validación y sanitización, verificar integridad con firmas OpenSSL y exportar el reporte a un archivo `.xlsx` real.

## Requisitos

- PHP 8.1 o superior.
- MySQL 8.x o MariaDB reciente.
- Extensiones PHP: `pdo_mysql` y `openssl`. `mbstring` y `zip` son recomendadas, pero el proyecto incluye alternativas cuando no están disponibles.
- Apache con `mod_rewrite`, o el servidor incorporado de PHP.

## Guía para revisión

La guía paso a paso para la profesora está en `GUIA_PROFESORA.md`. Incluye instalación en WampServer, importación de la base de datos, configuración local, flujo de evaluación, prueba de adulteración y comandos de verificación.

## Instalación en XAMPP

1. Copia la carpeta `itech_contrataciones` dentro de `C:\xampp\htdocs\`.
2. Inicia **Apache** y **MySQL** desde el panel de XAMPP.
3. Abre phpMyAdmin. Normalmente está en `http://127.0.0.1/phpmyadmin/`; si el laboratorio exige `127.1.1.1`, usa ese host.
4. Importa `database/schema.sql`. El script crea la base `itech_contrataciones`, tablas, catálogos, llaves foráneas, restricciones, una restricción única para el perfil activo y una vista de reporte.
5. Copia `app/Config/local.php.example` como `app/Config/local.php` y ajusta usuario, contraseña, host y puerto.
6. Genera las llaves de firma:

   ```bash
   php scripts/generate_keys.php
   ```

   La aplicación también las genera automáticamente al firmar el primer perfil.
7. Abre `http://localhost/itech_contrataciones/public/`.

## Ejecución con el servidor de PHP

Desde la raíz del proyecto:

```bash
php -S 127.0.0.1:8000 -t public public/index.php
```

Luego abre `http://127.0.0.1:8000/`.

## Flujo de demostración

1. En **Nuevo registro**, guarda un colaborador y su perfil laboral inicial.
2. En **Promover**, crea un cargo nuevo. El sistema desactiva el anterior, registra su fecha final y conserva ambas filas.
3. En **Baja**, coloca la fecha final y el motivo. El perfil queda con `Cargo_Activo = 0` y `Empleado_Activo = 0`.
4. Abre **Reporte e integridad**. Los perfiles correctos aparecen en verde.
5. Para demostrar adulteración, cambia directamente un dato firmado en phpMyAdmin:

   ```sql
   USE itech_contrataciones;
   UPDATE perfiles_laborales
   SET salario = salario + 100
   WHERE id = 1;
   ```

   Al recargar el reporte, esa fila aparecerá en rojo porque la firma ya no coincide.
6. Pulsa **Exportar a Excel** para descargar el reporte con todas las filas del historial.

## Datos incluidos en la firma

La carga canónica firmada contiene:

- salario;
- código autonumérico del colaborador;
- tipo de empleado;
- planilla;
- ocupación;
- fecha de inicio.

La firma usa RSA con SHA-256 mediante `openssl_sign`. La verificación usa la llave pública y `openssl_verify`.

## Arquitectura MVC

```text
app/
├── Config/       configuración de aplicación y BD
├── Controllers/  solicitudes y flujo de casos de uso
├── Core/         router, controlador base, PDO y helpers
├── Models/       consultas y persistencia
├── Services/     validación, sanitización, firma y Excel
└── Views/        formularios, reporte y layout
public/           front controller, CSS y JavaScript
database/         esquema SQL completo
storage/keys/     llaves RSA; la privada no se sube al repositorio
```

## Controles aplicados

- PDO y sentencias preparadas.
- Token CSRF en todas las operaciones de escritura.
- Escape de salida con `htmlspecialchars`.
- Validación estática en `Validator`.
- Sanitización estática en `DataSanitizer`.
- Nombres y apellidos en formato título.
- Identidad y correo únicos.
- Restricciones de edad, teléfono, salario y fechas.
- Llaves foráneas con `ON DELETE RESTRICT` y `ON UPDATE CASCADE`.
- Columna generada con índice único que impide más de un perfil activo por colaborador.
- Transacciones para alta, promoción y baja.
- Clave privada fuera de `public/` y excluida por `.gitignore`.

## Pruebas rápidas

Firma e intento de adulteración:

```bash
php tests/integrity_demo.php
```

Exportación Excel:

```bash
php tests/export_demo.php
```

El segundo comando genera `storage/reporte_demo.xlsx`.

## Repositorio

Antes de entregar:

```bash
git init
git add .
git commit -m "Parcial práctico iTECH Contrataciones"
```

No subas `app/Config/local.php`, `storage/keys/private.pem` ni archivos de log. Ya están cubiertos por `.gitignore`.
