# Guía para Reiniciar la Base de Datos desde Cero

Esta guía explica cómo eliminar por completo la base de datos actual en MongoDB para limpiar colecciones antiguas ("basura" de versiones pasadas) y volver a inicializarla únicamente con los datos estructurados para el sistema actual.

## Paso 1: Eliminar la Base de Datos en MongoDB

1. Abre tu gestor de base de datos (por ejemplo, el que estás usando en la imagen, como **MongoDB Compass**).
2. Localiza la base de datos de este proyecto (por ejemplo `ep4_microcohorts` o `ep1_microshorts`).
3. Elimina la base de datos completa. Usualmente puedes hacerlo pasando el mouse sobre el nombre de la base de datos, dando clic en el ícono de bote de basura o seleccionando **Drop Database**.
4. Te pedirá que escribas el nombre de la base de datos para confirmar la eliminación. Escríbelo y confirma.

## Paso 2: Reconstruir las Estructuras del Sistema (Migraciones)

Una vez eliminada, la base de datos ya no existe. Vamos a hacer que Laravel la construya de nuevo correctamente. Abre la terminal en **Visual Studio Code** (asegúrate de estar en la carpeta de tu backend) y ejecuta:

```bash
php artisan migrate
```

**¿Qué hace esto?** 
Laravel detectará que no hay base de datos, la creará de nuevo automáticamente y va a generar las **colecciones de sistema** que necesita para funcionar, tales como `sessions`, `cache`, `jobs` y la tabla de control `migrations`.

## Paso 3: Inyectar los Datos de Prueba (Seeders)

Ahora que la base de datos tiene su estructura base, vamos a inyectarle tu Administrador, Profesor, Cliente y los Cursos de prueba. En la misma terminal de VS Code, ejecuta:

```bash
php artisan db:seed
```

**¿Qué hace esto?**
Ejecutará el archivo `database/seeders/DatabaseSeeder.php`, creando las colecciones de negocio (`users`, `courses`, `citas`, `pagos`, `audit_logs`) e inyectando exactamente:

- **1 Administrador:** `admin@skillreserve.co` (admin123)
- **1 Proveedor/Profesor:** `juan@provider.co` (provider123)
- **1 Cliente:** `gerardo@client.co` (client123)
- **2 Cursos:** 1 Curso Verificado (APPROVED) y 1 Curso Por Verificar (PENDING_APPROVAL) pertenecientes al proveedor.

¡Listo! Si actualizas la vista en tu gestor de MongoDB, notarás que todas las colecciones basura desaparecieron y tu proyecto ahora está 100% en limpio.