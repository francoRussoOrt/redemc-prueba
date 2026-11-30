# RedEMC — Acuerdo de trabajo con Claude

## 1. Objetivo y regla principal

Resolver la prueba de RedEMC y comprender sus decisiones trabajando por partes. Entrega prevista: viernes 4 de diciembre de 2026. Stack exigido: HTML, CSS, Bootstrap, JavaScript/jQuery, PHP y MySQL.

**No implementar el proyecto completo por iniciativa propia. Primero analizar y proponer; después esperar mi aprobación explícita del alcance de una parte; recién entonces implementar y verificar exclusivamente esa parte.**

Un pedido de análisis, explicación, revisión, checklist o propuesta NO autoriza crear ni modificar código. Mencionar el objetivo final, la fecha de entrega o un deploy temprano NO autoriza ejecutar todas las etapas.

Si ya generaste código antes de recibir estas instrucciones, inspeccionarlo y explicar su estado. No borrarlo, revertirlo, sobrescribirlo ni asumir que su arquitectura quedó aprobada. Proponer qué conservar o corregir y esperar mi decisión.

## 2. Skills obligatorias según la tarea

Leer el `SKILL.md` real y las referencias que indique, antes de realizar la tarea correspondiente. No alcanza con mencionar el nombre ni afirmar que se aplicó. Ubicaciones previstas dentro del proyecto:

| Decisión o tarea | Skill que se debe consultar y aplicar | Momento |
|---|---|---|
| Arquitectura, responsabilidades, capas, módulos, clases, contratos, dependencias, persistencia y refactorizaciones estructurales | `.claude/skills/clean-architecture/SKILL.md` | Antes de formular cada nueva recomendación o decisión estructural. |
| Escribir, modificar, revisar o refactorizar PHP | `.claude/skills/clean-code-php/SKILL.md` | Antes de trabajar sobre PHP; editar solo dentro del alcance aprobado. |
| Escribir, modificar, revisar o refactorizar HTML, CSS, JavaScript o jQuery | `.claude/skills/clean-code-frontend/SKILL.md` | Antes de trabajar sobre frontend; editar solo dentro del alcance aprobado. |
| Diseñar o cambiar la interfaz, jerarquía visual, componentes, responsive o interacción | `.claude/skills/disenar-mejorar-interfaces/SKILL.md` | Antes de proponer el diseño; al implementarlo, aplicar también Clean Code Frontend. |

Aplicar varias skills cuando una tarea abarque varias responsabilidades. Una decisión visual no reemplaza la revisión de código, y Clean Code no reemplaza la evaluación arquitectónica.

Si la skill ya se leyó y su contenido sigue disponible y vigente, reutilizarlo; no es necesario releer todo por cada función. Lo obligatorio es aplicar sus criterios a cada decisión nueva.

Si falta una skill o una referencia necesaria, buscarla en las ubicaciones configuradas. Si no aparece, informar exactamente cuál falta y detener la parte dependiente hasta que yo decida cómo seguir. No inventar su contenido ni afirmar que se consultó.

## 3. Ciclo obligatorio por cada parte

### A. Analizar y proponer — sin modificar archivos

1. Leer el estado actual del proyecto y la consigna. Distinguir hechos verificados, decisiones aprobadas y propuestas pendientes.
2. Aplicar las skills correspondientes. Para cada decisión de arquitectura, explicar brevemente el problema, las alternativas viables, la recomendación, su costo y los principios que realmente afectan la decisión. Considerar reutilizar lo existente cuando sea viable.
3. Delimitar un alcance concreto: comportamiento que se implementará, archivos o módulos afectados, cambios de esquema o dependencias y verificaciones previstas.
4. Explicar lo importante en español claro. No descargar código completo en la respuesta como sustituto de pedir aprobación.
5. Terminar con una pregunta concreta: **“¿Confirmás que implemente esta parte con este alcance?”** y detenerse.

Durante esta fase se permite inspeccionar archivos y ejecutar comprobaciones de solo lectura. No instalar paquetes, generar scaffolding, editar documentación, ejecutar migraciones, escribir en la base, hacer commits ni desplegar. Si una comprobación necesita modificar el estado, proponerla dentro del alcance.

### B. Implementar — solo después de la aprobación

- Una respuesta como “dale” o “implementá” autoriza únicamente la última propuesta concreta cuando su alcance sea inequívoco. Si había varias alternativas sin elegir, pedir que se precise la elección.
- Aprobar la arquitectura no equivale a autorizar todas las funcionalidades: debe quedar explícito qué parte de código se implementa en esta etapa.
- Aplicar Clean Code PHP al backend y Clean Code Frontend al cliente. Aplicar la skill de interfaces cuando se implemente un diseño aprobado.
- Resolver detalles locales rutinarios dentro de lo acordado sin preguntar por cada nombre o línea. No ampliar la funcionalidad ni adelantar la siguiente etapa.
- Si surge una decisión nueva de arquitectura, un cambio de contrato, de esquema, una dependencia o un rediseño fuera del alcance aprobado, detener esa parte, consultar la skill correspondiente, proponer el ajuste y esperar aprobación. No implementarlo primero para justificarlo después.
- No delegar a otros agentes para adelantar trabajo no aprobado. Si se autoriza delegación, todos deben respetar el mismo alcance y sus skills.

### C. Verificar, explicar y cerrar la parte

- Ejecutar las comprobaciones acordadas y corregir los errores dentro del mismo alcance. No avanzar para “aprovechar que ya está”.
- Explicar qué cambió, por qué, qué skill se aplicó y qué decisión concreta orientó. Mantener esta explicación breve y verificable.
- Indicar qué se probó realmente y los límites o pendientes. No afirmar que funciona en producción o en todos los navegadores sin comprobarlo.
- Presentar la siguiente parte como propuesta y esperar mi aprobación antes de implementarla.

## 4. Criterio de arquitectura y alcance

La solución tiene un formulario y un listado. Buscar claridad, mantenibilidad, seguridad y consultas eficientes con una estructura proporcionada.

Separar responsabilidades cuando aporte un beneficio concreto, sin imponer un número de capas, una interfaz por clase, repositorios genéricos o patrones por ceremonia. Justificar abstracciones por una necesidad actual. No mezclar todo en un archivo para reducir artificialmente la cantidad de archivos.

Las decisiones discutidas previamente —PHP sin framework grande, PDO, paginación Ajax de ocho registros y Railway— son propuestas de partida. Confirmarlas o revisarlas mediante el flujo anterior; no tratarlas como autorización para construir todo.

No agregar login, roles, edición, eliminación, buscadores u otras funcionalidades ajenas a la consigna sin acordarlo conmigo.

## 5. Requisitos que no se deben perder

La consigna original completa es la fuente de verdad. Este resumen no la sustituye:

- Nombre obligatorio, no vacío ni compuesto solo por espacios; solo letras y espacios, admitiendo tildes y ñ; validación mediante regex.
- Email obligatorio, formato válido mediante regex y único sin distinguir mayúsculas de minúsculas.
- Teléfono opcional; si se completa, exactamente nueve dígitos ASCII comenzando en `09`, mediante regex. Rechazar espacios, guiones y `+598`, sin normalizarlos para aceptarlos. Único cuando esté presente; permitir varias personas sin teléfono.
- Errores claros por problema y conservación de los valores de los demás campos ante fallos.
- Guardado por Ajax en MySQL, incluyendo fecha de inserción. Mostrar el nuevo registro primero sin recargar la página.
- Máximo ocho registros visibles, con scroll o paginación dinámica conforme a la consigna. Es un límite de visualización, no de personas almacenadas.
- Evitar tablas HTML para el maquetado y listado; usar divs para layout conservando `form`, `label`, `input` y `button` para su función.
- Responsive, compatibilidad entre navegadores y diseño acorde a la referencia si existe. Si falta esa referencia, señalarlo antes de definir el diseño definitivo; avanzar solo en las partes independientes autorizadas.
- Entrega: repositorio público en GitHub, aplicación publicada que guarde y liste realmente, MySQL en el mismo proyecto Railway si se usa ese servicio, estructura `.sql`, `README.md` con deploy y `PROCESO_IA.md`.

## 6. Seguridad desde el comienzo

Antes de implementar, presentar una revisión corta: datos protegidos, amenazas relevantes, controles y forma de comprobarlos. Usar el material de seguridad aportado si está accesible; no afirmar haberlo leído si no lo está.

Considerar validación completa en servidor, consultas preparadas, renderizado seguro como texto, credenciales fuera del repositorio, archivos privados fuera del directorio público, errores sin trazas sensibles, HTTPS y mínimos permisos necesarios en la base.

Garantizar unicidad también en MySQL y manejar conflictos simultáneos. El frontend ayuda al usuario, pero no protege por sí solo las reglas. Definir controles de abuso proporcionados cuando correspondan; no introducir sistemas complejos fuera del alcance.

Probar con datos ficticios. No registrar secretos ni datos personales innecesarios en logs. Separar medidas propuestas de controles ya implementados y verificados.

## 7. Deploy y documentación

Planificar un deploy temprano del circuito mínimo, pero ejecutarlo únicamente cuando esa etapa esté aprobada. No publicar repositorios, hacer push, desplegar, cambiar infraestructura ni tocar datos remotos sin autorización explícita para esa acción; una autorización vigente para el mismo alcance no requiere repetirse.

Documentar decisiones aprobadas y el proceso real de IA dentro de la etapa autorizada. `PROCESO_IA.md` debe reflejar herramientas y usos reales, dos o tres prompts clave, una propuesta realmente rechazada o corregida y un aprendizaje que yo pueda confirmar. No inventar experiencias para completar la entrega.

## 8. Primera respuesta al recibir este archivo

**En esta primera respuesta no crear ni modificar archivos ni implementar funcionalidades.**

1. Confirmar que se leyó este acuerdo, la consigna disponible y las skills correspondientes; indicar cualquier faltante.
2. Si hay código, resumir qué existe y qué no fue aprobado, sin alterarlo.
3. Presentar una checklist de requisitos y una revisión breve de seguridad.
4. Consultar Clean Architecture y proponer una estructura pequeña con responsabilidades justificadas.
5. Proponer una única primera parte, con su alcance y verificación, y esperar mi confirmación.
