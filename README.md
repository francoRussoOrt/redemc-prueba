# Registro de personas

Prueba técnica para RedEMC. Es un formulario para registrar personas con validaciones y un listado paginado que se actualiza al instante, sin recargar la página.

Demo en vivo: https://redemc-prueba-production-6bbd516d.up.railway.app

## Qué hace

El formulario pide nombre, email y teléfono, que es opcional. Los datos se validan en el navegador para avisar al instante y se vuelven a validar en el servidor, que es el que tiene la última palabra.

1. El nombre es obligatorio y solo acepta letras y espacios. Se aceptan tildes, ñ y otros acentos latinos.
2. El email es obligatorio, tiene que tener un formato válido y no puede repetirse, aunque cambien las mayúsculas. Además el dominio tiene que existir y recibir correo.
3. El teléfono es opcional. Si se completa, tiene que ser un celular uruguayo de 9 dígitos que empiece con 09, sin espacios, guiones ni +598. Tampoco puede repetirse.

Si algún dato está mal, el error aparece debajo del campo correspondiente y no se borra nada de lo que ya se escribió. Cuando todo está bien, la persona se guarda por Ajax en MySQL junto con la fecha en que se ingresó.

El listado muestra 8 personas por página, de la más nueva a la más vieja. Cuando se guarda alguien, aparece primero y resaltado, sin recargar. En escritorio el formulario y el listado quedan uno al lado del otro, y en el celular uno debajo del otro.

## Stack

| Capa | Tecnología |
|---|---|
| Frontend | HTML, CSS, Bootstrap 5.3, JavaScript y jQuery 3.7 |
| Backend | PHP 8.3 sin framework, con PDO y Composer (solo para el autoload) |
| Base de datos | MySQL 8 |
| Tests | PHPUnit 11 |
| Ejecución | Docker (PHP con Apache), igual en local y en producción |
| Hosting | Railway, con la app y MySQL en el mismo proyecto |

## Cómo lo deployé en Railway

La app corre con el `Dockerfile` del repositorio y la base es un MySQL dentro del mismo proyecto de Railway. La base nunca quedó expuesta a internet. Solo se accede por un túnel cifrado.

### 1. Crear el proyecto desde GitHub

1. Inicié sesión en Railway con mi cuenta de GitHub.
2. Fui a New Project y elegí Deploy from GitHub repo. Cuando GitHub preguntó a qué repositorios darle acceso, elegí Only select repositories y marqué solo este.
3. Railway detectó el `Dockerfile` y construyó la imagen solo.
4. En Settings, en la sección Source, dejé la rama `main`, que es la de producción. Cada vez que hago push a `main`, Railway vuelve a desplegar la app.

### 2. Agregar MySQL

Dentro del mismo proyecto toqué Add, después Database y MySQL. Railway crea el servicio con un volumen llamado `mysql-volume`, que es donde quedan los datos. Por eso no se pierden cuando la app se reinicia o se despliega de nuevo.

### 3. Conectarme a la base sin exponerla

Railway ofrece activar un acceso público a la base (Add Public Access), pero así cualquiera que tenga la dirección podría intentar conectarse. En lugar de eso usé un túnel cifrado con la CLI de Railway, que solo funciona con mi sesión.

Para esto hace falta tener instalado [Node.js](https://nodejs.org), que trae `npm`, y [MySQL Workbench](https://dev.mysql.com/downloads/workbench/).

Los comandos van en una terminal abierta en la carpeta del proyecto. En Windows usé Git Bash. En macOS o Linux sirve la Terminal.

1. Instalé la CLI, esto se hace una sola vez:
   ```bash
   npm install -g @railway/cli
   ```
2. Inicié sesión. Se abre el navegador para autorizar:
   ```bash
   railway login
   ```
3. Asocié la carpeta con el proyecto. Con las flechas y Enter elegí el workspace, el proyecto, el environment `production` y el servicio `MySQL`:
   ```bash
   railway link
   ```
4. Abrí el túnel:
   ```bash
   railway connect MySQL --tunnel-only
   ```
   La primera vez me avisó que faltaba una clave SSH. La creé con `ssh-keygen -t ed25519`, apretando Enter en todas las preguntas, volví a correr el comando y acepté registrarla en Railway con `Y`.

El túnel muestra el host (`127.0.0.1`), el puerto, el usuario `root` y su contraseña. Esa terminal tiene que quedar abierta mientras se usa la base, y se cierra con `Ctrl + C`.

Para conectar Workbench, en la pantalla de inicio toqué el + que está al lado de MySQL Connections. Puse `127.0.0.1` como Hostname, el puerto del túnel en Port, `root` como Username, y guardé la contraseña con Store in Vault. Con Test Connection comprobé que conectaba y con OK la guardé.

### 4. Crear la tabla y el usuario de la app

Abrí la conexión de `root` en Workbench e hice doble clic en el schema `railway`, en el panel Schemas, para que quede en negrita. Así los comandos se ejecutan en esa base.

1. Para crear la tabla fui a File, Open SQL Script, elegí [`sql/schema.sql`](sql/schema.sql) y lo ejecuté con el rayo. Al refrescar Schemas aparece la tabla `personas`.
2. Después creé el usuario que usa la app, que solo puede leer e insertar en `personas`. En una pestaña nueva de consultas ejecuté:

```sql
CREATE USER 'redemc_app'@'%' IDENTIFIED BY 'CONTRASEÑA_GENERADA';
GRANT SELECT, INSERT ON railway.personas TO 'redemc_app'@'%';
```

En `CONTRASEÑA_GENERADA` va la contraseña que se elija para `redemc_app`, entre las comillas simples. Puede ser cualquier contraseña fuerte. Generarla al azar es opcional, pero lo recomiendo. Yo lo hice desde Git Bash (en macOS o Linux sirve la Terminal) con este comando:

```bash
openssl rand -hex 24
```

Devuelve una contraseña de 48 caracteres con números y letras de la a a la f. La copié, la pegué en el `CREATE USER` y la guardé en un lugar seguro, porque se vuelve a usar en el paso 5.

Conviene que tenga solo letras y números. Si tiene `/`, `+` o `=`, como las que genera `openssl rand -base64`, Railway falla al armar sus direcciones de conexión (`mysql://usuario:contraseña@servidor/base`) y el túnel deja de abrir. Me pasó, por eso lo aclaro.

### Opcional: cambiar la contraseña de root

El túnel muestra la contraseña de `root` cada vez que se abre, así que conviene cambiarla si alguna vez se compartió una captura o esa salida quedó pegada en algún lado. Hay que cambiarla en dos lugares y con la misma contraseña nueva.

1. En la base, desde Workbench conectado como `root`:
   ```sql
   ALTER USER 'root'@'%' IDENTIFIED BY 'NUEVA_CONTRASEÑA';
   ALTER USER 'root'@'localhost' IDENTIFIED BY 'NUEVA_CONTRASEÑA';
   ```
2. En Railway, en el servicio MySQL, pestaña Variables, puse la misma contraseña en `MYSQL_ROOT_PASSWORD` y en `MYSQLPASSWORD`, y apliqué el cambio con Deploy.

Si se cambia en un lugar y no en el otro, el túnel muestra una contraseña que la base ya no acepta.

### 5. Conectar la app con la base

En el lienzo del proyecto toqué la tarjeta de la app (no la de MySQL), fui a la pestaña Variables y cargué estas cinco con New Variable:

```
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_NAME=${{MySQL.MYSQLDATABASE}}
DB_USER=redemc_app
DB_PASSWORD=(la contraseña de redemc_app)
```

Las tres primeras se escriben tal cual, con las llaves. Son referencias que Railway reemplaza por los datos del servicio MySQL, y así la app se conecta por la red privada de Railway. Las dos últimas llevan el usuario y la contraseña del paso 4, sin comillas.

Railway puede mostrarlas como Suggested Variables porque las encuentra en [`.env.example`](.env.example), pero con los valores de mi máquina (`host.docker.internal`, `redemc`). Hay que reemplazarlos por los de arriba antes de agregarlas. Al terminar aparece un aviso de cambios pendientes, que se aplican con Deploy.

### 6. Publicar

En la tarjeta de la app fui a Settings, sección Networking, y toqué Generate Domain. Cuando pidió el puerto puse 80, que es donde escucha Apache. Railway devolvió el link público que termina en `up.railway.app`.

### 7. Verificar desde el link público

Con el link funcionando comprobé que la página cargara por HTTPS y que el HTTP redirigiera a HTTPS. Después hice un alta válida, que respondió 201 y apareció primera en el listado. También probé los casos de error: un duplicado da 409, un dato inválido 422, un pedido sin token CSRF 403 y demasiados envíos seguidos 429. Por último hice un Redeploy y confirmé que los datos seguían ahí.

Si la API responde 500, el comando `railway logs --service <servicio-de-la-app>` muestra el tipo de error y su código, sin datos personales. A mí me apareció `PDOException [1045]`, que significa que el usuario o la contraseña de la base no coinciden. En mi caso la contraseña de la variable `DB_PASSWORD` no era la misma que tenía `redemc_app` en la base.

## Cómo está organizado el código

Separé el código en capas siguiendo la idea de Clean Architecture. Lo principal es que las reglas de la consigna no dependan de MySQL ni de HTTP. Eso tiene dos ventajas. La primera es que puedo probarlas con tests sin levantar la base de datos ni el servidor. Por ejemplo, para comprobar que se rechace el teléfono `097 680 102`, el test crea una `Persona` con ese dato y verifica el error, nada más. La segunda es que si cambio algo técnico, como la base de datos, las reglas no se tocan.

| Capa | Carpeta | Qué tiene | Por qué está separada |
|---|---|---|---|
| Dominio | `src/Dominio` | `Persona`, que limpia y valida sus datos en el constructor, y los errores de validación | Son las reglas del negocio. No saben que existe una base de datos ni una página web, así que no se puede crear una persona inválida desde ningún lado |
| Aplicación | `src/Aplicacion` | `ServicioPersona` (registrar y listar), las interfaces `RepositorioPersonas` y `VerificadorDominioEmail`, y los datos que devuelve el listado | Coordina cada operación: verifica el dominio del email, controla duplicados y arma las páginas. Pide lo que necesita con interfaces, sin saber cómo se resuelve |
| Infraestructura | `src/Infraestructura` | El repositorio con las consultas a MySQL, la verificación del dominio por DNS y la conexión | Son los detalles técnicos. Implementan las interfaces de Aplicación, y si mañana cambiara la base de datos, solo cambiaría esta capa |
| HTTP | `src/Http` | El controlador, las respuestas JSON, el token CSRF y el límite de envíos | Traduce los pedidos del navegador a llamadas al servicio, y los errores a códigos HTTP (422, 409). La seguridad propia de la web queda acá |
| Entrada | `public/` | La página, el endpoint `api/personas.php`, el CSS y el JavaScript | Es lo único que se puede abrir desde el navegador. El endpoint arma los objetos de las otras capas y le pasa el pedido al controlador |

Las flechas del diagrama indican de quién depende cada capa. Todas apuntan hacia el Dominio, y el Dominio no depende de nadie:

```mermaid
flowchart TB
    Entrada["Entrada<br>public/api/personas.php"]
    Http["HTTP<br>controlador, CSRF, límite de envíos"]
    Infra["Infraestructura<br>MySQL, DNS, conexión"]
    Aplicacion["Aplicación<br>ServicioPersona e interfaces"]
    Dominio["Dominio<br>Persona y sus reglas"]

    Entrada --> Http
    Entrada --> Infra
    Http --> Aplicacion
    Infra -- implementa sus interfaces --> Aplicacion
    Http --> Dominio
    Infra --> Dominio
    Aplicacion --> Dominio
```

La flecha de Infraestructura hacia Aplicación es la clave. `ServicioPersona` no sabe nada de MySQL: recibe algo que cumple la interfaz `RepositorioPersonas`. En producción, `public/api/personas.php` le pasa el repositorio de MySQL. En los tests le paso uno que guarda en memoria, y así puedo probar toda la lógica sin una base de datos.

Así se recorre un alta, desde que se toca Guardar:

1. El JavaScript valida los campos y manda los datos por Ajax a `api/personas.php`.
2. El endpoint revisa el límite de envíos y el token CSRF, y le pasa el pedido al controlador.
3. El controlador llama a `ServicioPersona`, que crea una `Persona`. Si algún dato no cumple las reglas, el constructor lo rechaza.
4. El servicio verifica que el dominio del email reciba correo, que el email y el teléfono no estén registrados, y guarda.
5. El controlador devuelve la persona guardada en JSON, y el listado la muestra primera.

Los tests están en `tests/` y siguen las mismas carpetas que `src/`.
