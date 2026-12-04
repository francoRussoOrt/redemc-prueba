# Proceso con IA

## Herramientas y para qué las usé

Usé Claude Code, en la app de escritorio de Claude, durante todo el proyecto. Antes de escribir código armé un acuerdo de trabajo en el archivo `CLAUDE.md`: la IA tenía que analizar cada parte, proponerme las decisiones con sus alternativas y esperar mi aprobación antes de implementar. También le cargué cuatro skills, que son guías con mis criterios para que la IA las aplique en cada decisión:

| Skill | Qué le indica a la IA |
|---|---|
| Clean Architecture | Cómo separar responsabilidades en capas y hacia dónde pueden ir las dependencias. Antes de recomendar algo tiene que comparar alternativas y justificarlas con SOLID, sin agregar capas o interfaces que no hagan falta |
| Clean Code PHP | Nombres claros, funciones chicas, validar todo en el servidor, consultas preparadas, errores que no muestren datos internos y unicidad garantizada también en la base |
| Clean Code Frontend | HTML semántico y accesible, mostrar los datos siempre como texto, no perder lo que se escribió ante un error y evitar envíos dobles o respuestas que lleguen fuera de orden |
| Diseño de interfaces | Partir de lo que hay, priorizar los problemas de uso sobre la decoración, revisar todos los estados (carga, error, vacío) y probar en celular |

Así la IA programaba dentro de ese marco, como yo quería que se hicieran las cosas, y no con su propio criterio. Cuando una propuesta no seguía las skills, se lo marcaba.

Con Claude Code analicé la consigna, discutí y decidí la arquitectura, escribí el código PHP, JavaScript y CSS con sus tests, hice los bocetos del diseño, una auditoría de seguridad antes del primer deploy y esta documentación. También lo usé como guía paso a paso para lo que hice a mano: la base de datos en MySQL Workbench, los commits, ramas y merges en git, y la configuración de Railway.

Para probar la app como lo haría un evaluador usé Claude en Chrome. Le pasé una lista de casos funcionales y de seguridad, la probó en el navegador y me devolvió un informe. De ese informe salieron algunos ajustes de usabilidad que después implementé.

## Prompts que me resultaron clave

1. El acuerdo de trabajo del `CLAUDE.md`. Al principio le pegué la consigna y la IA armó el proyecto entero de una vez, sin que yo pudiera seguir ni decidir nada. Lo frené, empecé de cero y escribí este acuerdo, que fue lo que cambió todo el proceso:

   > No implementar el proyecto completo por iniciativa propia. Primero analizar y proponer; después esperar mi aprobación explícita del alcance de una parte; recién entonces implementar y verificar exclusivamente esa parte.

   Desde ahí cada parte arrancó con una propuesta de alternativas y la decisión fue mía. Todas quedaron anotadas en `DECISIONES.md`.

2. Cuando propuso poner la clase de conexión a la base suelta en `src/`, le planteé separar el código en partes propias, como haría con proyectos separados en .NET, en vez de tirar todo junto en la misma carpeta. Eso abrió la discusión de cómo organizar el código. Terminamos separándolo en capas (Dominio, Aplicación, Infraestructura y HTTP). Al hacerlo apareció un problema: si el servicio usaba el repositorio de MySQL directamente, la capa de Aplicación quedaba dependiendo de Infraestructura. Por eso el repositorio pasó a tener una interfaz, y así puedo probar el servicio con un repositorio en memoria, sin base de datos.

3. Revisando el diagrama de dependencias ya terminado, cuestioné que la capa HTTP dependiera directamente del Dominio. No rompía la regla de dependencias, porque las flechas iban hacia adentro, pero el controlador conocía la entidad `Persona` solo para convertirla en JSON. Separé la persona ya guardada (`PersonaRegistrada`, que tiene solo datos) de la entidad, y HTTP quedó dependiendo del Dominio solo por los errores de validación.

## Algo que le corregí y por qué

Para informar los errores, la IA propuso dos excepciones pensadas solo para personas: `DatosPersonaInvalidos` para los datos con formato incorrecto y `PersonaDuplicada` para cuando el email o el teléfono ya existían. Las planteaba juntas, como si las dos fueran reglas de la propia entidad.

Le corregí dos cosas. La primera es que un duplicado no es una regla de la entidad: una `Persona` sola no puede saber si su email ya está registrado, para eso hay que consultar a las demás, y eso lo coordina el caso de uso. Por eso esa excepción tenía que ir en la capa de Aplicación y no en el Dominio. La segunda es el nombre. Si mañana aparece otra entidad, no tiene sentido crear `EmpresaDuplicada` o `DatosEmpresaInvalidos`. Lo correcto era una excepción genérica que se reutilice, así que quedaron `DatosInvalidos` y `DatosDuplicados`, con una clase padre en común.

## Discusiones que tuvimos

No todo fue aceptar o rechazar. Muchas decisiones salieron de discutir alternativas, y algunas ideas mías no quedaron.

1. Propuse que la clase padre de las excepciones guardara el código HTTP de cada error, para no tener que escribir `if` al traducirlos. La IA me mostró que así el Dominio iba a depender de HTTP. Lo resolvimos con una tabla en la capa HTTP que asocia cada excepción con su código (422 o 409): no hay `if` y el Dominio queda limpio. Mi idea no quedó, pero el objetivo sí.
2. Para que HTTP no dependiera del Dominio propuse mover las excepciones a una carpeta aparte. Discutimos que eso solo cambiaba la flecha de lugar y que el Dominio pasaba a depender de esa carpeta. El acuerdo fue sacar de HTTP la entidad `Persona` y dejar solo los errores, que son parte del contrato del Dominio.
3. Para las validaciones, la IA recomendó una clase por campo (`Nombre`, `Email`, `Telefono`). Yo preferí una sola clase `Persona` en la que cada atributo valida su regla en el constructor. Quedó mi versión, porque cumple lo mismo (no puede existir una persona inválida) con menos clases.
4. Vengo de trabajar con code first y migraciones en .NET, así que pregunté si escribir el SQL a mano era correcto y si escalaba. Lo comparamos con usar un ORM: para una sola tabla quedó un `schema.sql` escrito a mano, y dejamos anotado cómo pasar a migraciones numeradas si el esquema crece.
5. Pensé en agregar edición de personas para sumar. La IA me hizo ver que, sin login, cualquiera podría modificar los datos de otro, y que habría que darle permisos de más al usuario de la base. Lo dejé como posible mejora, después de la autenticación.

## Qué aprendí

1. Sobre credenciales. Al abrir el túnel a la base, la terminal mostró la contraseña de `root` y la pegué en el chat. Aprendí que una contraseña que pasa por un chat o una captura deja de ser secreta y hay que cambiarla, y que hay que hacerlo en todos los lugares donde está, en mi caso la base y las variables de Railway. También aprendí que una contraseña con `/`, `+` o `=` puede romper las direcciones de conexión que arma Railway, y por eso ahora las genero con solo letras y números.
2. Sobre dónde se garantizan las reglas. La validación en el navegador ayuda al usuario, pero no protege nada. Tampoco alcanza con consultar antes de guardar si el email ya existe: si dos altas iguales llegan al mismo tiempo, las dos pueden pasar esa consulta. La garantía real es el índice único de MySQL. Lo comprobé mandando 6 altas iguales a la vez, de las que se guardó una sola, y también insertando directo en la base sin la consulta previa, donde el índice rechazó el duplicado.
3. Sobre PHP sin framework, viniendo de .NET. Muchas cosas que en .NET hace el framework acá las tuve que armar a mano: el autoload con Composer, el archivo de entrada que crea las implementaciones y se las pasa al servicio (lo que en .NET resuelve el contenedor de inyección de dependencias) y la conversión de los datos a JSON, que hago a mano en el controlador.
4. Sobre el deploy. La base de datos no tiene por qué estar expuesta a internet aunque la app sí lo esté. En Railway la app se conecta a MySQL por la red privada del proyecto, usando variables que hacen referencia al servicio de la base, y yo entro a la base solo por un túnel cifrado.

## Sobre el largo de este archivo

Sé que la consigna decía que alcanzaba con una página. Lo dejé más largo a propósito, porque las discusiones y las correcciones explican mejor cómo trabajé con la IA que un resumen corto.
