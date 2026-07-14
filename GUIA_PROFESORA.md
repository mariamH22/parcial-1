# Guía para la profesora

Proyecto: **iTECH Contrataciones**  
Entrega: **Parcial práctico #1 - PHP/MySQL**  

Esta guía explica cómo instalar, ejecutar y evaluar la aplicación desde cero.

## 1. Requisitos

- PHP 8.1 o superior.
- MySQL 8.x o MariaDB reciente.
- Servidor web Apache con `mod_rewrite`, WampServer, XAMPP o el servidor incorporado de PHP.
- Extensiones PHP requeridas:
  - `pdo_mysql`
  - `openssl`
- Extensiones recomendadas:
  - `mbstring`
  - `zip`

El proyecto no usa Composer ni dependencias externas.

## 2. Archivos importantes

- `database/schema.sql`: crea la base de datos, tablas, catálogos, restricciones, llaves foráneas y vista de reporte.
- `app/Config/local.php.example`: plantilla de configuración local.
- `scripts/generate_keys.php`: genera las llaves RSA para la firma de integridad.
- `tests/integrity_demo.php`: prueba de firma y detección de adulteración.
- `tests/export_demo.php`: prueba de exportación a Excel real.
- `tests/validation_demo.php`: prueba de sanitización y validación.
- `README.md`: descripción general, arquitectura y flujo de demostración.
- `INFORME_TECNICO.md`: resumen técnico de decisiones de diseño.
- `MATRIZ_RUBRICA.md`: relación entre requisitos y archivos implementados.
- `PRUEBAS_REALIZADAS.md`: evidencia resumida de pruebas.

## 3. Instalación en WampServer

1. Copiar la carpeta `itech_contrataciones` dentro de:

   ```text
   C:\wamp64\www\
   ```

2. Iniciar WampServer y verificar que el icono esté en verde.

3. Abrir phpMyAdmin, normalmente en:

   ```text
   http://localhost/phpmyadmin/
   ```

4. Importar el archivo:

   ```text
   database/schema.sql
   ```

   El script crea la base de datos `itech_contrataciones` automáticamente.

5. Copiar:

   ```text
   app/Config/local.php.example
   ```

   como:

   ```text
   app/Config/local.php
   ```

6. Ajustar usuario y contraseña según el MySQL/MariaDB local. En una instalación típica de WampServer puede quedar así:

   ```php
   <?php

   return [
       'database' => [
           'host' => '127.0.0.1',
           'port' => 3306,
           'name' => 'itech_contrataciones',
           'user' => 'root',
           'password' => '',
       ],
   ];
   ```

7. Generar las llaves de integridad desde una terminal ubicada en la carpeta del proyecto:

   ```bash
   php scripts/generate_keys.php
   ```

   La aplicación también puede generarlas automáticamente cuando se firma el primer perfil laboral.

8. Abrir la aplicación:

   ```text
   http://localhost/itech_contrataciones/public/
   ```

## 4. Instalación con servidor incorporado de PHP

Desde la raíz del proyecto:

```bash
php -S 127.0.0.1:8000 -t public public/index.php
```

Luego abrir:

```text
http://127.0.0.1:8000/
```

## 5. Flujo recomendado de evaluación

1. Abrir **Nuevo registro**.
2. Registrar un colaborador con sus datos personales, contacto y perfil laboral inicial.
3. Volver al directorio y confirmar que aparece el colaborador activo.
4. Entrar en **Promover**.
5. Crear un nuevo cargo con otra ocupación, salario o planilla.
6. Entrar en **Reporte e integridad** y verificar que existen dos filas históricas para el colaborador.
7. Entrar en **Baja** desde el directorio.
8. Registrar fecha final y motivo.
9. Revisar el reporte y confirmar:
   - `Cargo_Activo = 0`
   - `Empleado_Activo = 0`
   - el historial se conserva
10. Pulsar **Exportar a Excel** y abrir el archivo `.xlsx` descargado.

## 6. Prueba de adulteración

Después de registrar al menos un colaborador, ejecutar en phpMyAdmin:

```sql
USE itech_contrataciones;

UPDATE perfiles_laborales
SET salario = salario + 100
WHERE id = 1;
```

Al recargar **Reporte e integridad**, la fila modificada debe aparecer como **Adulterado** porque la firma ya no coincide con los datos actuales.

## 7. Pruebas rápidas por terminal

Desde la raíz del proyecto:

```bash
php tests/integrity_demo.php
php tests/export_demo.php
php tests/validation_demo.php
```

Resultados esperados:

```text
OK: registro original = íntegro.
OK: registro con salario adulterado = rechazado.
Excel de prueba creado en .../storage/reporte_demo.xlsx
OK: sanitización, formato título, teléfono, correo, decimal y validaciones.
```

Para revisar sintaxis PHP:

```bash
find . -name "*.php" -print0 | xargs -0 -n1 php -l
```

## 8. Seguridad y archivos no incluidos en el repositorio

No se deben subir estos archivos:

- `app/Config/local.php`
- `storage/keys/private.pem`
- `storage/keys/public.pem`
- `storage/logs/*.log`
- `storage/*.xlsx`

Estos archivos están cubiertos por `.gitignore`.

## 9. Puntos técnicos implementados

- Arquitectura MVC sin dependencias externas.
- PDO con sentencias preparadas.
- Token CSRF en operaciones de escritura.
- Sanitización de entradas.
- Escape de salida con `htmlspecialchars`.
- Validación de edad, teléfono, correo, salario y fechas.
- Identidad y correo únicos.
- Catálogos normalizados.
- Llaves foráneas con `ON DELETE RESTRICT` y `ON UPDATE CASCADE`.
- Historial laboral completo.
- Restricción única para impedir más de un perfil activo por colaborador.
- Transacciones para alta, promoción y baja.
- Firma RSA con SHA-256 usando OpenSSL.
- Verificación de integridad en reporte.
- Exportación a `.xlsx` real.

## 10. Nota sobre la columna de perfil activo

La columna generada `perfil_activo_guard` se define como `VIRTUAL` para mantener compatibilidad con MySQL 8.4 y MariaDB recientes al usar llaves foráneas con cascada. Su índice único sigue cumpliendo la regla de negocio: un colaborador no puede tener más de un perfil activo.
