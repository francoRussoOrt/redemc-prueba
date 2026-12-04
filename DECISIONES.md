# Registro de decisiones

Decisiones confirmadas durante el desarrollo de la prueba. Cada una indica qué se decidió, por qué y cuándo convendría revisarla.

El campo **Origen** separa lo que exige la consigna de lo que decidimos nosotros:

- **Consigna:** lo pide la letra de la prueba.
- **Propia:** la consigna no lo pide; lo decidimos nosotros.
- **Mixta:** la consigna pide el resultado y nosotros decidimos cómo lograrlo o agregamos algo.

| Decisión | Origen |
|---|---|
| D1 · Controles de seguridad adicionales | Propia |
| D2 · Diseño | Mixta |
| D3 · Caracteres permitidos en el nombre | Mixta |
| D4 · Definición del esquema de base de datos | Mixta |
| D5 · Verificación del dominio del email | Propia |
| D6 · Email único sin distinguir mayúsculas | Mixta |
| D7 · Entorno de ejecución con Docker | Propia |
| D8 · Estructura del código | Propia |
| D9 · Carga de clases con Composer | Propia |
| D10 · Usuario de base con permisos mínimos | Propia |
| D11 · Reglas de validación en la entidad | Propia |
| D12 · Errores con excepciones propias | Propia |
| D13 · Tests con PHPUnit | Propia |
| D14 · Fechas en UTC | Mixta |
| D15 · Limpieza de datos antes de validar | Mixta |
| D16 · Casos de uso en un servicio | Propia |
| D17 · Ramas de git | Propia |
| D18 · Endpoint con controlador | Propia |
| D19 · Página en PHP | Propia |
| D20 · Protección CSRF | Propia |
| D21 · Validación también en el navegador | Mixta |
| D22 · Deploy en Railway | Mixta |
| D23 · Endurecimiento del servidor | Propia |
| D24 · Listado paginado de a 8 | Mixta |
| D25 · Persona guardada como dato simple | Propia |
| D26 · Orden del listado | Mixta |
| D27 · Lectura paginada por GET | Propia |
| D28 · Límite de envíos | Propia |
| D29 · Identidad visual de RedEMC | Propia |

## D1 · Controles de seguridad adicionales

- **Origen:** propia. La consigna dice que evalúa la seguridad, pero no pide estos controles.
- **Decisión:** usar un token CSRF en el formulario, cargar Bootstrap y jQuery desde CDN con `integrity` (SRI) y exponer por web solo la carpeta `public/`.
- **Motivo:** son controles de bajo costo que protegen contra envíos desde otros sitios, contra librerías alteradas y contra el acceso al código o al SQL desde el navegador.
- **Revisar si:** se agrega login o se cambian las librerías externas.

## D2 · Diseño

- **Origen:** mixta. La consigna valora un diseño "acorde al diseño brindado", pero no se recibió ninguno. Usar la skill es decisión nuestra.
- **Decisión:** el diseño se hace con la skill `disenar-mejorar-interfaces`. RedEMC confirmó que queda a nuestro criterio.

## D3 · Caracteres permitidos en el nombre

- **Origen:** mixta. La consigna pide letras y espacios, con tildes y ñ, validados con regex. Aceptar otros acentos es decisión nuestra.
- **Decisión:** letras del alfabeto latino con cualquier acento o signo (á à â ä ã, é è ê ë, í ì î ï, ó ò ô ö õ ø, ú ù û ü, ñ, ç, ý ÿ…), en mayúsculas y minúsculas, y espacios. Se rechazan números, símbolos y letras de otros alfabetos (griego, cirílico, chino…).
- **Motivo:** la consigna exige tildes y ñ, pero no prohíbe otros acentos. Aceptarlos evita rechazar nombres reales como "Güemes", "François" o "Müller". La base de datos no impone ninguna restricción porque usa `utf8mb4`.
- **Descartado:** aceptar solo á é í ó ú ñ (más literal, pero rechaza nombres reales) y aceptar cualquier alfabeto (va más allá de lo que pide la consigna).
- **Revisar si:** RedEMC aclara que quiere solo los caracteres del español.

## D4 · Definición del esquema de base de datos

- **Origen:** mixta. La consigna pide entregar el archivo `.sql` con la estructura de la tabla. Escribirlo a mano en un único archivo es decisión nuestra.
- **Decisión:** la estructura se define a mano en un único archivo `sql/schema.sql` (SQL primero), que se ejecuta en MySQL local y en Railway.
- **Motivo:** PHP sin framework no tiene un ORM que genere migraciones desde clases (code first). Para una sola tabla, un archivo SQL es lo más claro.
- **Descartado:** migraciones numeradas desde el inicio (agregan un script de control sin uso actual) y Phinx u otro ORM (suman Composer y una dependencia para una sola tabla).
- **Escalabilidad:** si se agregan tablas o cambios al esquema, `schema.sql` pasa a ser `sql/migraciones/001_crear_personas.sql` y cada cambio nuevo se agrega como `002_…`, `003_…`. El código PHP no depende de cómo se aplique el esquema, así que el cambio no lo afecta.
- **Revisar si:** el esquema pasa a tener más de una tabla o cambios frecuentes.

## D5 · Verificación del dominio del email (extra)

- **Origen:** propia. La consigna pide formato con regex y unicidad; esta verificación es un extra.
- **Decisión:** además de la regex y la unicidad, el servidor comprueba que el dominio del email pueda recibir correo (registro MX o, si no lo tiene, una dirección A/AAAA, como indica el estándar de correo). Funciona con cualquier dominio (`gmail.com`, `adinet.com.uy`, dominios de empresas, etc.) y no le pide ninguna acción al usuario.
- **Si el dominio declara que no recibe correo** (un único MX con destino `.`, como `example.com`): el email se rechaza.
- **Si el DNS no responde:** el email se acepta. Es preferible aceptar un email dudoso que bloquear a alguien por una falla ajena.
- **Motivo:** frena dominios inexistentes o mal escritos (`ana@gmial.con`), cosa que la regex no puede detectar. Es la misma comprobación que ofrece Laravel con la regla `email:dns`.
- **Descartado:** el mail de confirmación (obliga al usuario a actuar y contradice que la persona aparezca al instante en el listado) y consultar al servidor de correo por SMTP (Gmail, Outlook y otros lo bloquean, así que no es confiable).
- **Límite conocido:** confirma que el dominio recibe correo, no que la casilla exista. Por ejemplo, `inventado123456@gmail.com` se acepta.
- **Revisar si:** produce rechazos de emails válidos o demoras notorias al guardar.

## D6 · Email único sin distinguir mayúsculas

- **Origen:** mixta. La consigna pide que el email sea único sin distinguir mayúsculas. Cómo se garantiza es decisión nuestra.
- **Decisión:** PHP guarda el email en minúsculas (`Ana@Mail.com` → `ana@mail.com`) y la columna mantiene la collation `utf8mb4_0900_ai_ci` (no distingue mayúsculas). El índice único sobre `email` impide los duplicados.
- **Motivo:** la regla no depende de un solo mecanismo. Si uno falla o cambia, el otro sigue protegiendo.
- **Descartado:**
  - *Solo la collation:* si alguien la cambia (por ejemplo a `_bin`), la regla deja de funcionar sin avisar.
  - *Solo minúsculas en PHP:* sin el respaldo de la base, cualquier inserción que no pase por ese código podría duplicar.
- **Consecuencia:** se pierde cómo escribió el email la persona, lo que no tiene impacto práctico porque los emails no distinguen mayúsculas.
- **Revisar si:** se necesitara mostrar el email exactamente como se ingresó.

## D7 · Entorno de ejecución con Docker

- **Origen:** propia. La consigna pide publicar en Railway u otro servicio similar, pero no dice cómo ejecutar PHP.
- **Decisión:** PHP 8.3 con Apache en Docker, tanto en local como en Railway. En local se conecta al MySQL instalado en la máquina.
- **Motivo:** el mismo entorno en desarrollo y en producción evita fallas del tipo "en mi máquina andaba".
- **Descartado:** instalar PHP en Windows (entorno distinto al de producción) y XAMPP (trae MariaDB y choca con MySQL en el puerto 3306).

## D8 · Estructura del código

- **Origen:** propia. La consigna evalúa la prolijidad y la escalabilidad, pero no indica una estructura.
- **Decisión:** `src/` se organiza por capas: `Dominio/`, `Aplicacion/`, `Infraestructura/` y `Http/`.
- **Motivo:** las capas se ven en las carpetas, y los casos de uso no dependen de MySQL (regla de dependencias de Clean Architecture). Además, se pueden probar sin base de datos.
- **Descartado:** todo suelto en `src/` (no muestra las capas) y carpetas por funcionalidad (no aporta con una sola funcionalidad).

## D9 · Carga de clases con Composer

- **Origen:** propia.
- **Decisión:** autoload PSR-4 con Composer (`App\` → `src/`), sin paquetes externos.
- **Motivo:** es el estándar de PHP y cada clase nueva se carga sola.
- **Descartado:** cargador propio (reinventa Composer) y `require_once` a mano (se rompe si se olvida una línea).

## D10 · Usuario de base con permisos mínimos

- **Origen:** propia.
- **Decisión:** la app se conecta con `redemc_app`, que solo puede hacer `SELECT` e `INSERT` sobre `personas`.
- **Motivo:** si se filtran las credenciales o hay una falla, no se puede borrar ni modificar nada.

## D11 · Reglas de validación en la entidad

- **Origen:** propia. La consigna pide las validaciones, pero no dónde ubicarlas.
- **Decisión:** la clase `Persona` valida cada atributo en su constructor, cada uno con su propio método. Las propiedades son `readonly`.
- **Motivo:** no puede existir una `Persona` inválida, y las reglas viven en la entidad.
- **Descartado:** una clase validadora aparte (permite crear personas sin validar) y objetos de valor por campo (más clases sin un uso actual que lo justifique).

## D12 · Errores con excepciones propias

- **Origen:** propia. La consigna pide mostrar un mensaje claro por cada problema; cómo se representan los errores es decisión nuestra.
- **Decisión:** una clase padre abstracta `ErrorDeCampos` (en `Dominio/`), con los errores por campo. De ella heredan `DatosInvalidos` (en `Dominio/`, reglas de formato) y `DatosDuplicados` (en `Aplicacion/`, unicidad). Son genéricas y reutilizables por cualquier entidad. La capa `Http/` traduce cada excepción a su código HTTP con una tabla, sin `if`.
- **Motivo:** el constructor de `Persona` (D11) solo puede informar errores lanzando una excepción, y el dominio no debe depender de HTTP.
- **Descartado:** un objeto resultado (obliga a cambiar el constructor) y guardar el código HTTP dentro de la excepción (acopla el dominio a HTTP).

## D13 · Tests con PHPUnit

- **Origen:** propia. La consigna no pide tests.
- **Decisión:** PHPUnit, instalado con Composer solo para desarrollo (no entra en la imagen de producción) y ejecutado dentro de Docker. Se prueban las reglas de `Persona` y el caso de uso de registro con un repositorio falso.
- **Fuera de los tests automáticos:** el repositorio contra MySQL real, que se verifica de punta a punta. El usuario `redemc_app` no puede borrar los datos que dejaría un test.
- **Descartado:** scripts de prueba caseros (no son el estándar).

## D14 · Fechas en UTC

- **Origen:** mixta. La consigna pide guardar la fecha de inserción. Guardarla en UTC es decisión nuestra.
- **Decisión:** MySQL guarda la fecha en UTC y el navegador la muestra en la hora local de quien mira.
- **Motivo:** la máquina local está en hora de Uruguay y Railway en UTC. Sin una regla fija, la misma alta mostraría horas distintas según dónde se guardó.
- **Descartado:** guardar en hora de Uruguay (se rompe si el servidor o quien mira está en otra zona).

## D15 · Limpieza de datos antes de validar

- **Origen:** mixta. La consigna pide que un nombre de solo espacios cuente como vacío y que el teléfono no acepte espacios, guiones ni `+598`. Limpiar el email y unir los espacios repetidos del nombre es decisión nuestra.
- **Decisión:** al nombre se le quitan los espacios de los extremos y los repetidos se dejan en uno. Al email se le quitan los espacios de los extremos y se pasa a minúsculas (D6). El teléfono no se limpia: si trae espacios o guiones, se rechaza.
- **Motivo:** limpiar no convierte un dato inválido en válido, solo saca espacios que no cambian el dato. El teléfono queda estricto porque la consigna lo pide así.

## D16 · Casos de uso en un servicio

- **Origen:** propia.
- **Decisión:** `ServicioPersona` en `Aplicacion/` agrupa las operaciones de personas (`registrar()` y, más adelante, `listar()`).
- **Descartado:** una clase por caso de uso (más archivos para dos operaciones).
- **Revisar si:** el servicio suma muchas operaciones o reglas que cambian por motivos distintos.

## D17 · Ramas de git

- **Origen:** propia. La consigna solo pide un repositorio público en GitHub.
- **Decisión:** `main` es producción (lo que despliega Railway) y `develop` es integración. Cada parte se trabaja en `feature/parte-N-descripcion`, sale de `develop` y vuelve con un PR. Cuando `develop` está estable, se une a `main`.
- **Convenciones:** commits en imperativo y un PR por parte, con qué se hizo y cómo se probó.
- **Descartado:** GitHub Flow (solo `main` y ramas de funcionalidad); es más simple, pero se eligió `develop` por familiaridad.

## D18 · Endpoint con controlador

- **Origen:** propia. La consigna pide guardar por Ajax, pero no cómo organizar el endpoint.
- **Decisión:** `public/api/personas.php` arma los objetos y `ControladorPersonas` atiende la petición.
- **Descartado:** todo en un archivo (mezcla responsabilidades) y Slim (dependencias innecesarias).

## D19 · Página en PHP

- **Origen:** propia.
- **Decisión:** `public/index.php` genera la página y deja el token CSRF en una etiqueta `<meta>`.
- **Descartado:** un `index.html` más otra ruta para pedir el token (un pedido extra sin beneficio).

## D20 · Protección CSRF

- **Origen:** propia (D1).
- **Decisión:** un token aleatorio por sesión. El JavaScript lo manda en la cabecera `X-CSRF-Token` y el endpoint lo compara antes de llamar al controlador. Si no coincide, responde `403`. La cookie de sesión es `HttpOnly` y `SameSite=Strict`, y además `Secure` cuando hay HTTPS.
- **Motivo:** ningún otro sitio puede enviar el formulario usando el navegador de otra persona.

## D21 · Validación también en el navegador

- **Origen:** mixta. La consigna pide errores claros por campo sin perder lo cargado. Validar también en el navegador es decisión nuestra.
- **Decisión:** el JavaScript aplica las mismas reglas y mensajes que `Persona`, para avisar al instante. El servidor sigue siendo la autoridad.
- **Costo:** las regex quedan en dos lugares, PHP y JS. Si cambia una regla, hay que cambiar las dos.
- **Descartado:** validar solo en el servidor (cumple la consigna, pero cada error tarda un viaje al servidor) y usar los atributos HTML como `required` o `pattern` (los mensajes los decide el navegador y varían entre navegadores).

## D22 · Deploy en Railway

- **Origen:** mixta. La consigna pide Railway, con MySQL en el mismo proyecto.
- **Decisión:** la app se construye con el `Dockerfile` desde la rama `main`. La tabla se crea ejecutando `sql/schema.sql` una vez, y la app se conecta con `redemc_app` (D10).
- **Descartado:** que la app cree la tabla sola al arrancar (un script de migración para algo que se hace una vez) y conectarse con `root` (rompe D10).

## D23 · Endurecimiento del servidor

- **Origen:** propia.
- **Decisión:** configuración de Apache y PHP en `docker/`:
  - **No publicar versiones** (`ServerTokens Prod`, `expose_php = Off`): las respuestas no dicen qué versión de Apache y PHP corren, para no facilitar ataques a fallas conocidas.
  - **Pedidos de hasta 64 KB** y sin subida de archivos: el formulario pesa menos de 1 KB, así que se rechazan los pedidos gigantes.
  - **CSP** (*Content Security Policy*): el navegador solo ejecuta código de nuestros archivos y de los CDN de Bootstrap y jQuery. Si alguien lograra inyectar un script, no se ejecutaría.
  - **`frame-ancestors 'none'`**: ningún sitio puede mostrar la página dentro de un iframe, lo que evita el *clickjacking*.
  - **`nosniff`**: el navegador no "adivina" el tipo de un archivo, así que un texto no se interpreta como código.
  - **`Referrer-Policy`**: no se le informa a otros sitios desde qué página se los llamó.

## D24 · Listado paginado de a 8

- **Origen:** mixta. La consigna pide máximo 8 a la vista, con scroll o paginado dinámico.
- **Decisión:** paginado en el servidor, 8 por página, con Ajax y sin recargar. Al guardar una persona se vuelve a la página 1. El pie muestra "Anterior · Página X de Y · Siguiente" y se oculta si hay 8 o menos.
- **Descartado:** scroll (no garantiza 8 a la vista y trae todo) y "Cargar más" (supera los 8 a la vista).

## D25 · Persona guardada como dato simple

- **Origen:** propia.
- **Decisión:** una persona ya guardada se representa con `PersonaRegistrada` (en `Aplicacion/`), una clase de solo datos con `id` y fecha, sin validaciones. La usan el alta, para devolver lo que se guardó, y el listado. `Persona`, con sus reglas, representa solo los datos nuevos a registrar y no tiene `id` ni fecha.
- **Motivo:** un cambio de reglas no puede romper el listado de lo que ya está guardado. Además, la capa `Http/` no conoce la entidad `Persona`: depende del Dominio solo por los errores de validación, para traducirlos a códigos HTTP.
- **Descartado:** reusar `Persona` (revalida al leer y expone la entidad a HTTP), devolver las filas de la base (ata la pantalla a la tabla) y mover las excepciones a una carpeta aparte (cambia la dependencia de lugar sin eliminarla, y haría depender al Dominio de esa carpeta).

## D26 · Orden del listado

- **Origen:** mixta. La consigna pide el último primero.
- **Decisión:** `ORDER BY id DESC`.
- **Motivo:** el `id` refleja el orden de guardado, no tiene empates y está indexado.
- **Descartado:** ordenar por fecha (los empates en el mismo segundo desordenan las páginas).

## D27 · Lectura paginada por GET

- **Origen:** propia.
- **Decisión:** `GET /api/personas.php?pagina=N` devuelve las personas de la página y los totales. Una página inválida da `400` y una que no existe devuelve la última.
- **Descartado:** un endpoint aparte para el listado (con dos métodos en el mismo recurso alcanza).

## D28 · Límite de envíos

- **Origen:** propia (auditoría previa al deploy).
- **Decisión:** como máximo 20 altas por minuto por IP, contadas en memoria (APCu). Al superarlo, la API responde `429` con `Retry-After: 60`. Detrás de Railway, la IP sale de la cabecera `X-Real-IP` que agrega su proxy, y solo se toma en cuenta si el pedido viene de su red interna (`100.64.0.0/10`); así nadie puede inventarla para esquivar el límite.
- **Descartado:** por sesión (se esquiva sin cookie) y por MySQL (tabla y permisos nuevos para `redemc_app`).
- **Revisar si:** Railway cambia la red de su proxy o se agregan réplicas de la app (cada una contaría por separado).

## D29 · Identidad visual de RedEMC

- **Origen:** propia.
- **Decisión:** colores de RedEMC (azul `#263ED6` en acciones y textos `#2E2E2E` y `#5F6263`), una franja de bienvenida con una línea fina con los colores del logo y un pie con el autor y el link al repositorio. No se usa el logo, y el subtítulo aclara que es una prueba técnica. Se mantiene la tipografía del sistema.
- **Motivo:** dar sentido de pertenencia sin agregar clics antes de lo que se evalúa. Todos los textos cumplen el contraste mínimo de accesibilidad (4,5:1).
- **Descartado:** una página de inicio aparte (agrega un clic antes del formulario), usar el logo (puede parecer un sitio oficial) y las tipografías Montserrat o Raleway de Google Fonts (obligan a abrir la CSP de D23 y no admiten SRI).
