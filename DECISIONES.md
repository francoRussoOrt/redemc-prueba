# Registro de decisiones

Decisiones confirmadas durante el desarrollo de la prueba. Cada una indica qué se decidió, por qué y cuándo convendría revisarla.

## D1 · Controles de seguridad adicionales

- **Decisión:** usar un token CSRF en el formulario, cargar Bootstrap y jQuery desde CDN con `integrity` (SRI) y exponer por web solo la carpeta `public/`.
- **Motivo:** la consigna evalúa seguridad. Son controles de bajo costo que protegen contra envíos desde otros sitios, contra librerías alteradas y contra el acceso al código o al SQL desde el navegador.
- **Revisar si:** se agrega login o se cambian las librerías externas.

## D2 · Diseño

- **Decisión:** el diseño se hace con la skill `disenar-mejorar-interfaces`. RedEMC confirmó que queda a nuestro criterio.

## D3 · Caracteres permitidos en el nombre

- **Decisión:** letras del alfabeto latino con cualquier acento o signo (á à â ä ã, é è ê ë, í ì î ï, ó ò ô ö õ ø, ú ù û ü, ñ, ç, ý ÿ…), en mayúsculas y minúsculas, y espacios. Se rechazan números, símbolos y letras de otros alfabetos (griego, cirílico, chino…).
- **Motivo:** la consigna exige tildes y ñ, pero no prohíbe otros acentos. Aceptarlos evita rechazar nombres reales como "Güemes", "François" o "Müller". La base de datos no impone ninguna restricción porque usa `utf8mb4`.
- **Descartado:** aceptar solo á é í ó ú ñ (más literal, pero rechaza nombres reales) y aceptar cualquier alfabeto (va más allá de lo que pide la consigna).
- **Revisar si:** RedEMC aclara que quiere solo los caracteres del español.

## D4 · Definición del esquema de base de datos

- **Decisión:** la estructura se define a mano en un único archivo `sql/schema.sql` (SQL primero), que se ejecuta en MySQL local y en Railway.
- **Motivo:** PHP sin framework no tiene un ORM que genere migraciones desde clases (code first). Para una sola tabla, un archivo SQL es lo más claro, y la consigna pide justamente ese `.sql` como parte de la entrega.
- **Descartado:** migraciones numeradas desde el inicio (agregan un script de control sin uso actual) y Phinx u otro ORM (suman Composer y una dependencia para una sola tabla).
- **Escalabilidad:** si se agregan tablas o cambios al esquema, `schema.sql` pasa a ser `sql/migraciones/001_crear_personas.sql` y cada cambio nuevo se agrega como `002_…`, `003_…`. El código PHP no depende de cómo se aplique el esquema, así que el cambio no lo afecta.
- **Revisar si:** el esquema pasa a tener más de una tabla o cambios frecuentes.

## D5 · Verificación del dominio del email (extra)

- **Decisión:** además de la regex y la unicidad, el servidor comprueba que el dominio del email pueda recibir correo (registro MX o, si no lo tiene, una dirección A/AAAA, como indica el estándar de correo). Funciona con cualquier dominio (`gmail.com`, `adinet.com.uy`, dominios de empresas, etc.) y no le pide ninguna acción al usuario.
- **Si el dominio declara que no recibe correo** (un único MX con destino `.`, como `example.com`): el email se rechaza.
- **Si el DNS no responde:** el email se acepta. Es preferible aceptar un email dudoso que bloquear a alguien por una falla ajena.
- **Motivo:** frena dominios inexistentes o mal escritos (`ana@gmial.con`), cosa que la regex no puede detectar. Es la misma comprobación que ofrece Laravel con la regla `email:dns`.
- **Descartado:** el mail de confirmación (obliga al usuario a actuar y contradice que la persona aparezca al instante en el listado) y consultar al servidor de correo por SMTP (Gmail, Outlook y otros lo bloquean, así que no es confiable).
- **Límite conocido:** confirma que el dominio recibe correo, no que la casilla exista. Por ejemplo, `inventado123456@gmail.com` se acepta.
- **Revisar si:** produce rechazos de emails válidos o demoras notorias al guardar.

## D6 · Email único sin distinguir mayúsculas

- **Decisión:** PHP guarda el email en minúsculas (`Ana@Mail.com` → `ana@mail.com`) y la columna mantiene la collation `utf8mb4_0900_ai_ci` (no distingue mayúsculas). El índice único sobre `email` impide los duplicados.
- **Motivo:** la regla no depende de un solo mecanismo. Si uno falla o cambia, el otro sigue protegiendo.
- **Descartado:**
  - *Solo la collation:* si alguien la cambia (por ejemplo a `_bin`), la regla deja de funcionar sin avisar.
  - *Solo minúsculas en PHP:* sin el respaldo de la base, cualquier inserción que no pase por ese código podría duplicar.
- **Consecuencia:** se pierde cómo escribió el email la persona, lo que no tiene impacto práctico porque los emails no distinguen mayúsculas.
- **Revisar si:** se necesitara mostrar el email exactamente como se ingresó.

## D7 · Entorno de ejecución con Docker

- **Decisión:** PHP 8.3 con Apache en Docker, tanto en local como en Railway. En local se conecta al MySQL instalado en la máquina.
- **Motivo:** el mismo entorno en desarrollo y en producción evita fallas del tipo "en mi máquina andaba".
- **Descartado:** instalar PHP en Windows (entorno distinto al de producción) y XAMPP (trae MariaDB y choca con MySQL en el puerto 3306).

## D8 · Estructura del código

- **Decisión:** `src/` se organiza por capas: `Dominio/`, `Aplicacion/`, `Infraestructura/` y `Http/`.
- **Motivo:** las capas se ven en las carpetas, y los casos de uso no dependen de MySQL (regla de dependencias de Clean Architecture). Además, se pueden probar sin base de datos.
- **Descartado:** todo suelto en `src/` (no muestra las capas) y carpetas por funcionalidad (no aporta con una sola funcionalidad).

## D9 · Carga de clases con Composer

- **Decisión:** autoload PSR-4 con Composer (`App\` → `src/`), sin paquetes externos.
- **Motivo:** es el estándar de PHP y cada clase nueva se carga sola.
- **Descartado:** cargador propio (reinventa Composer) y `require_once` a mano (se rompe si se olvida una línea).

## D10 · Usuario de base con permisos mínimos

- **Decisión:** la app se conecta con `redemc_app`, que solo puede hacer `SELECT` e `INSERT` sobre `personas`.
- **Motivo:** si se filtran las credenciales o hay una falla, no se puede borrar ni modificar nada.

## D11 · Reglas de validación en la entidad

- **Decisión:** la clase `Persona` valida cada atributo en su constructor, cada uno con su propio método. Las propiedades son `readonly`.
- **Motivo:** no puede existir una `Persona` inválida, y las reglas viven en la entidad.
- **Descartado:** una clase validadora aparte (permite crear personas sin validar) y objetos de valor por campo (más clases sin un uso actual que lo justifique).

## D12 · Errores con excepciones propias

- **Decisión:** una clase padre abstracta `ErrorDeCampos` (en `Dominio/`), con los errores por campo. De ella heredan `DatosInvalidos` (en `Dominio/`, reglas de formato) y `DatosDuplicados` (en `Aplicacion/`, unicidad). Son genéricas y reutilizables por cualquier entidad. La capa `Http/` traduce cada excepción a su código HTTP con una tabla, sin `if`.
- **Motivo:** el constructor de `Persona` (D11) solo puede informar errores lanzando una excepción, y el dominio no debe depender de HTTP.
- **Descartado:** un objeto resultado (obliga a cambiar el constructor) y guardar el código HTTP dentro de la excepción (acopla el dominio a HTTP).

## D13 · Tests con PHPUnit

- **Decisión:** PHPUnit, instalado con Composer solo para desarrollo (no entra en la imagen de producción) y ejecutado dentro de Docker. Se prueban las reglas de `Persona` y el caso de uso de registro con un repositorio falso.
- **Fuera de los tests automáticos:** el repositorio contra MySQL real, que se verifica de punta a punta. El usuario `redemc_app` no puede borrar los datos que dejaría un test.
- **Descartado:** scripts de prueba caseros (no son el estándar).

## D14 · Fechas en UTC

- **Decisión:** MySQL guarda la fecha en UTC y el navegador la muestra en la hora local de quien mira.
- **Motivo:** la máquina local está en hora de Uruguay y Railway en UTC. Sin una regla fija, la misma alta mostraría horas distintas según dónde se guardó.
- **Descartado:** guardar en hora de Uruguay (se rompe si el servidor o quien mira está en otra zona).

## D15 · Limpieza de datos antes de validar

- **Decisión:** al nombre se le quitan los espacios de los extremos y los repetidos se dejan en uno. Al email se le quitan los espacios de los extremos y se pasa a minúsculas (D6). El teléfono no se limpia: si trae espacios o guiones, se rechaza.
- **Motivo:** limpiar no convierte un dato inválido en válido, solo saca espacios que no cambian el dato. El teléfono queda estricto porque la consigna lo pide así.

## D16 · Casos de uso en un servicio

- **Decisión:** `ServicioPersona` en `Aplicacion/` agrupa las operaciones de personas (`registrar()` y, más adelante, `listar()`).
- **Descartado:** una clase por caso de uso (más archivos para dos operaciones).
- **Revisar si:** el servicio suma muchas operaciones o reglas que cambian por motivos distintos.

## D17 · Ramas de git

- **Decisión:** `main` es producción (lo que despliega Railway) y `develop` es integración. Cada parte se trabaja en `feature/parte-N-descripcion`, sale de `develop` y vuelve con un PR. Cuando `develop` está estable, se une a `main`.
- **Convenciones:** commits en imperativo y un PR por parte, con qué se hizo y cómo se probó.
- **Descartado:** GitHub Flow (solo `main` y ramas de funcionalidad); es más simple, pero se eligió `develop` por familiaridad.

## D18 · Endpoint con controlador

- **Decisión:** `public/api/personas.php` arma los objetos y `ControladorPersonas` atiende la petición.
- **Descartado:** todo en un archivo (mezcla responsabilidades) y Slim (dependencias innecesarias).
