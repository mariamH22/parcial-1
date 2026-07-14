# Informe técnico resumido

## Problema

Se requiere administrar colaboradores y su historial laboral sin sobrescribir cargos anteriores. Además, los datos sensibles del perfil deben poder auditarse para detectar modificaciones directas en la base de datos.

## Diseño de datos

`colaboradores` contiene identidad y contacto. `perfiles_laborales` se relaciona por `colaborador_id`, que es autonumérico; no se usa la identidad como llave foránea. Los valores repetibles se normalizan en tablas catálogo. El esquema protege las relaciones con `ON DELETE RESTRICT` y propaga cambios de llave con `ON UPDATE CASCADE`.

## Regla de historial

Un colaborador puede tener muchos perfiles, pero solo uno activo. La aplicación realiza la promoción en una transacción y una columna generada con restricción única evita dos perfiles activos aunque otra herramienta intente insertarlos.

## Integridad criptográfica

Antes de insertar el perfil se construye un JSON canónico con los campos sensibles. Ese contenido se firma con una llave RSA privada y SHA-256. El reporte reconstruye el mismo JSON y verifica la firma con la llave pública. Una diferencia produce el estado “Adulterado”.

## Validación y limpieza

La validación y la sanitización son servicios estáticos independientes del controlador. Se normalizan espacios, mayúsculas/minúsculas, formato título, teléfono y decimales. La base de datos repite las restricciones críticas para aplicar defensa en profundidad.

## Exportación

La exportación genera un libro Open XML `.xlsx` con encabezados, autofiltro, fila congelada, formato monetario y celdas de integridad en verde o rojo.
