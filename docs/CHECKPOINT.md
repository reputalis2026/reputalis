# Checkpoint de trabajo

Fecha: 22 de noviembre de 2026.  
Estado: anotado. No está hecho. No empezar nada hasta que se diga cuál.

Los matices se hablan al abordar cada tarea. Aquí solo queda apuntado y ordenado por dificultad.

## Cosas que decirle al cliente

1. ~~En reputación externa, «Actualizado hoy» solo en los filtros que no son Ayer.~~ OK

## Orden por dificultad

De menos a más.

1. [~~A1. Horas del cron.~~](#a1) OK
2. [~~A3. «Código postal» por «competidores cercanos» en la PWA.~~](#a3) OK
3. [~~A4. «Asesoramiento y soporte» por «Análisis de resultado».~~](#a4) OK
4. [~~C1. Renombrar las dos bandejas.~~](#c1) OK
5. [~~D2. Quitar Encuestas CSAT del menú lateral.~~](#d2) OK
6. [~~D5. Sectores iniciales.~~](#d5) OK
7. [~~A2. Filtro Ayer en reputación externa.~~](#a2) OK
8. [~~B6. Quitar restos de breadcrumb.~~](#b6) OK
9. [~~B7. Botón de volver arriba.~~](#b7) OK
10. [~~C7. Quitar el botón de empleado duplicado.~~](#c7) OK
11. [~~D8. Quitar «Soporte en la app» al crear un distribuidor.~~](#d8) OK
12. [B8. Textos y orden al crear un cliente.](#b8)
13. [~~B3. Quitar los logos de cliente.~~](#b3) OK
14. [~~C5. Quitar Empleados, Certificados e Informes del dashboard del cliente.~~](#c5) OK
15. [~~D9. Condiciones de distribución.~~](#d9) OK
Hecho aparte. [~~Cierre de sesión al ver el panel del cliente.~~](#sesion-panel) OK
16. [~~B5. Columnas de la tabla de clientes.~~](#b5) OK
17. [~~B9. Teléfono y correo dentro de los datos del cliente.~~](#b9) OK
18. [~~B1. Web pública más sencilla, con Acceder.~~](#b1) OK
19. [~~C6. Ficha de empleado: solo nombre y apellidos.~~](#c6) OK
20. [~~B11. Duraciones de 6, 12, 18, 24 y 36 meses, y otra fecha.~~](#b11) OK
21. [~~D1. Llamadas: tabla corta y punto en el menú.~~](#d1) OK
22. [~~A5~~](#a5), [~~A6~~](#a6) y [~~D3~~](#d3). Contacto de soporte en la app: WhatsApp y nombre. OK
23. [~~C3. Mensajes del distribuidor: fecha, tipo y cliente.~~](#c3) OK
24. [~~B10. Personas de contacto, y quitar los datos del administrador.~~](#b10) OK
25. [~~D4. Imágenes de herramientas: una imagen con nombre y descarga.~~](#d4) OK
26. [~~B4~~](#b4) y [~~D6~~](#d6). Entrar en Clientes, igual para distribuidor y superadmin. OK
27. [~~D7. Distribuidores, igual que Clientes.~~](#d7) OK
28. [~~C8. Empleados en tabla, con activos e inactivos.~~](#c8) OK
29. [~~A10. Textos de la encuesta, cuando se señalen.~~](#a10) OK
30. [~~A9. Tope de encuestas por dispositivo.~~](#a9) OK
31. [~~C4. Gama azul o gris en las cards del cliente.~~](#c4) OK
32. [~~B2. El cliente entra y descarga la PWA.~~](#b2) OK
33. [~~C2. Pendientes de activación: ir a activar y quitar la línea al activar.~~](#c2) OK
34. [~~B12. El distribuidor contrata la duración y el superadmin la ve al activar.~~](#b12) OK
35. [A7. Códigos postales de la comparativa, por cliente.](#a7)
36. [~~A8. Ver la PWA del cliente en un marco de móvil.~~](#a8) OK
37. [~~E1. Tres cuentas demo y monitoreo de Google desde ya.~~](#e1) OK
38. [E2. Scraping de diciembre y coste de Outscraper.](#e2)
39. [~~E3. Subir el Excel en Herramientas, solo el superadmin.~~](#e3) OK

## Primera tanda

<a id="a1"></a>

### A1. Horas del cron. OK

La reputación de Google se pide a las 12:00, las 18:00 y las 23:55, hora de Madrid.

<a id="a2"></a>

### A2. Filtros de reputación externa en la PWA. OK

En reputación externa el orden es Acumulado, Hoy, Ayer, 7 días y 30 días.

Ayer usa el día anterior completo, en hora de Madrid. El resto de pantallas de la PWA no llevan ese filtro.

<a id="a3"></a>

### A3. Textos de código postal en la PWA. OK

En la PWA, Inicio, Comparativa sector y la lista dicen «Competidores cercanos». El panel no se ha tocado.

<a id="a4"></a>

### A4. Textos de Soporte en la PWA. OK

En Soporte, la lista dice «Análisis de resultado». El WhatsApp de esta pantalla va con A5.

<a id="a5"></a>

### A5. WhatsApp en el panel. OK

Donde el distribuidor y el superadmin guardan el teléfono y el correo de soporte, también está el número de WhatsApp.

Ese número se enseña en Soporte de la PWA, debajo del teléfono y del correo.

<a id="a6"></a>

### A6. Nombre en el contacto de la PWA. OK

En Soporte, el bloque de contacto dice «Contacto: » y el nombre guardado.

Si quien creó la farmacia es un distribuidor, salen sus datos. Si no, salen los que guardó el superadmin en ese cliente.

<a id="a7"></a>

### A7. Códigos postales de la comparativa, por cliente

En el dashboard del cliente, en la comparativa de sector, el distribuidor y el superadmin pueden cargar varios códigos postales.

Se ve «Cod Postal 1» con un campo. Un botón añade «Cod Postal 2» y los que hagan falta. Otro botón guarda. La lista es de ese cliente.

Hasta que no haya un listado real, los números de la PWA siguen siendo de demostración. Este punto guarda los códigos.

<a id="a8"></a>

### A8. Ver la PWA dentro del panel. OK

En el menú lateral del cliente, el distribuidor y el superadmin pulsan «Ver aplicación». En el centro se abre un marco con forma de móvil y enseña la PWA tal como la ve ese cliente.

No pide el usuario de la farmacia. La vista no tiene el cierre de sesión de la aplicación. El cliente, en su propia sesión, sigue viendo ese botón.

<a id="a9"></a>

### A9. Tope de encuestas por dispositivo. OK

En la encuesta de cada cliente se elige de 1 a 5. Es el número de encuestas que un mismo dispositivo puede enviar de esa farmacia en 24 horas. Las que ya existían quedan en 5.

El superadmin ve además «Encuestas indefinidas» en ese cliente. Mientras esté encendido, el desplegable de 1 a 5 queda bloqueado y no hay tope en las encuestas de ese cliente. El distribuidor no ve ese interruptor. El cliente, en solo lectura, ve el número o «Sin límite».

<a id="a10"></a>

### A10. Textos de la encuesta. OK

En la encuesta de cada cliente se quitaron el título «Encuesta» y el texto de debajo: «Escala visual de la encuesta (1–5), título y respuestas cuando la puntuación sea baja (1–3). Mínimo 2 respuestas.»

Los campos se quedan: modo de puntuación, idioma, valoraciones positivas, pregunta, título del bloque y respuestas.

## Segunda tanda

<a id="b1"></a>

### B1. Web pública. OK

`reputalis.org` muestra el logo de Reputalis, el texto «Tu reputación se construye cada día.» y el botón Acceder. No lleva nombre de cliente. Acceder abre el login del panel. La descarga queda para el punto 32.

<a id="b2"></a>

### B2. El cliente entra y descarga. OK

Acceder abre el login en /login. La dirección antigua /admin/login lleva ahí. Si entra un cliente, ve una pantalla con el logo y el botón «Descargar Reputalis». No entra en el panel y no queda la sesión abierta: al volver a Acceder sale otra vez el login. El distribuidor y el superadmin siguen entrando en Clientes y sí quedan dentro.

En Android el botón pide instalar la aplicación. En el iPhone explica Compartir y «Añadir a pantalla de inicio». El icono abre la aplicación, y ahí se inicia sesión como hasta ahora.

<a id="b3"></a>

### B3. Quitar logos de cliente. OK

Al editar un cliente o un distribuidor ya no se sube el logo. En la lista de clientes el nombre va solo, sin logo ni inicial, y el panel no muestra el logo del cliente.

<a id="b4"></a>

### B4. Entrar en Clientes. OK

Al entrar un distribuidor o un superadmin, la primera pantalla es Clientes. El dashboard ya no sale en el menú.

En esa página están los filtros Activos, Inactivos y Baja próxima. Baja próxima son los activos que terminan en los dos próximos meses.

<a id="b5"></a>

### B5. Columnas de clientes. OK

En la tabla quedan Nombre comercial, Razón social, fecha de inicio, fecha de fin y estado. Delante del nombre ya no sale el logo ni la inicial.

<a id="b6"></a>

### B6. Restos de breadcrumb. OK

El rastro del tipo «Clientes > Crear» ya no sale. Tampoco en sectores, empleados ni tokens, ni en la pantalla desde la que se borra.

<a id="b7"></a>

### B7. Volver arriba. OK

Arriba de la pantalla hay un botón «Volver». Está en crear cliente y en las fichas de crear, editar y ver que no lo tenían. No es un botón para subir el scroll.

<a id="b8"></a>

### B8. Textos al crear un cliente

«Datos de facturación» pasa a «Datos del cliente», también al crear o ver un distribuidor. «Fecha de inicio de alta» pasa a «Fecha de alta».

El orden de los campos sigue igual. Falta que se diga cómo reordenarlos.

<a id="b9"></a>

### B9. Teléfono y correo del cliente. OK

Teléfono negocio, teléfono cliente y correo del administrador están en Datos del cliente, al crear, al editar y en la ficha. En Datos del administrador quedan el DNI y el nombre.

<a id="b10"></a>

### B10. Personas de contacto. OK

«Datos del administrador» ya no está al crear, editar ni ver un cliente. El correo del administrador sigue en Datos del cliente.

Hay una card de personas de contacto: nombre, teléfono y correo. El botón «Añadir persona» suma otra.

<a id="b11"></a>

### B11. Duración de la activación. OK

Al activar, las opciones son 6, 12, 18, 24 y 36 meses, y otra fecha. El interruptor de activo solo lo mueve el superadmin.

El distribuidor elige esa duración y el superadmin la ve antes de activar. Está en el punto 34.

<a id="b12"></a>

### B12. Activar con la duración contratada. OK

Al crear el cliente, el distribuidor elige 6, 12, 18, 24 o 36 meses, u otra fecha. Puede cambiarla mientras el cliente siga inactivo.

En la ficha de activación el superadmin ve esa duración antes de pulsar activo. Los meses se cuentan desde el día en que lo activa: si tarda dos días, la fecha de fin es esos dos días más los meses contratados. Con otra fecha se queda la fecha indicada. El distribuidor la ve en la lista de clientes y en la ficha.

## Tercera tanda

<a id="c1"></a>

### C1. Nombres de las bandejas. OK

La del distribuidor se llama «Mensaje con el administrador».

La del administrador se llama «Pendientes de activación».

<a id="c2"></a>

### C2. Pendientes de activación. OK

La bandeja del superadmin muestra fecha, cliente y distribuidor. No hay tipo, icono de leído ni botón Ver.

Al pulsar la fila se abre la edición de ese cliente, donde se activa.

Si el cliente ya está activo, la fila no sale. Al activarlo desaparece de Pendientes de activación.

<a id="c3"></a>

### C3. Mensajes del distribuidor. OK

La tabla muestra fecha, tipo y cliente. No hay botón Ver ni marca de visto en la fila. Si hay mensajes sin leer, el menú muestra un aviso verde con el número. Al entrar en la pantalla se marcan como leídos y el aviso desaparece.

<a id="c4"></a>

### C4. Colores dentro del cliente. OK

Las cards de la entrada del cliente pasan a azules y grises, cada una en un tono distinto: dashboard en azul, ficha en gris, encuesta en gris azulado, empleados en gris claro y llamadas en azul más oscuro. Ya no están en cian, verde, naranja ni violeta.

<a id="c5"></a>

### C5. Quitar apartados del dashboard del cliente. OK

Dentro del dashboard del cliente ya no salen Empleados, Certificados ni Informes.

La gestión de empleados del distribuidor, la de C6, C7 y C8, se queda.

<a id="c6"></a>

### C6. Ficha de empleado. OK

Al crear y al editar un empleado solo queda el campo «Nombre y apellidos». Se quitaron el puesto, la foto y el interruptor de activo. La lista de empleados no cambia.

<a id="c7"></a>

### C7. Botón duplicado de empleado. OK

En empleados de un cliente sin empleados queda un solo botón «Añadir empleado», el de arriba. El del centro vacío ya no sale.

<a id="c8"></a>

### C8. Lista de empleados. OK

Ya no sale «Empleados (número)». Arriba están Activos (número) e Inactivos (número).

La lista es una tabla: nombre del empleado, editar y copiar enlace. Al entrar, Activos queda marcado. En inactivos sigue el botón de eliminar.

## Cuarta tanda

<a id="d1"></a>

### D1. Llamadas del cliente. OK

Se quitaron los textos informativos, la columna de estado y el botón Ver.

La tabla queda con cliente, próxima llamada y última llamada. Las dos fechas se leen más grandes. La de hoy va en verde claro, la de los tres días siguientes en ámbar claro y la vencida en rojo claro. Al pulsar la línea se entra en las llamadas de ese cliente. Si se ha entrado desde esta tabla, el botón de abajo dice «Volver a llamadas». Si se ha entrado desde el cliente, dice «Volver a clientes».

En el menú de la izquierda sale el número de llamadas que hacer. Rojo si hay vencidas, con ese número. Verde, con las de hoy, si no hay vencidas. Si no hay ninguna para ahora, no sale nada.

<a id="d2"></a>

### D2. Encuestas CSAT del menú. OK

«Encuestas CSAT» ya no sale en el menú lateral del distribuidor ni del superadmin.

La lista sigue en el sistema. La encuesta que rellena el cliente y la de la PWA se quedan.

<a id="d3"></a>

### D3. Contacto de soporte en la app. OK

El apartado se llama «Contacto de soporte en app». Lo edita el distribuidor en su menú y el superadmin en la ficha del distribuidor. Si el superadmin crea un cliente sin distribuidor, también lo rellena ahí.

Se quitó el texto informativo. Dentro están el nombre, el teléfono, el correo y el WhatsApp.

<a id="d4"></a>

### D4. Imágenes en herramientas. OK

En Herramientas adicionales, Imágenes sirve para subir una imagen con un nombre. Ya no muestra logos ni fotos de empleados.

La imagen se guarda con ese nombre. La lista es una tabla con buscador por nombre. Cada una tiene un botón para descargarla y otro para eliminarla.

<a id="d5"></a>

### D5. Sectores iniciales. OK

Los sectores de alta son Farmacias, Clínica medicina estética, Clínicas dentales y Gimnasio.

Las fichas que estaban en Farmacia o en Carnicería quedan en Farmacias. Herbolario, Parafarmacia, Centro de salud, Otro y Carnicería ya no salen.

<a id="d6"></a>

### D6. Primera pantalla del superadmin. OK

La primera pantalla de Clientes del superadmin es la misma que la del distribuidor: sin dashboard al entrar, y con los filtros Activos, Inactivos y Baja próxima y las mismas columnas.

<a id="d7"></a>

### D7. Lista de distribuidores. OK

Distribuidores queda como Clientes en columnas: nombre comercial, razón social, fecha de inicio, fecha de fin y estado. Los filtros son Activos e Inactivos. Baja próxima no aplica a un distribuidor. Pulsar una fila abre la ficha.

<a id="d8"></a>

### D8. Soporte al crear un distribuidor. OK

Al crear un distribuidor ya no sale «Soporte en la app».

Ese contacto se pone después, desde la cuenta del distribuidor o desde la del superadmin. En editar el distribuidor el apartado sigue.

<a id="d9"></a>

### D9. Condiciones de distribución. OK

Al crear un distribuidor hay un apartado «Condiciones de distribución», con un campo de texto para escribirlas. El texto se guarda en la base de datos. También se ve y se puede cambiar al editar, y sale en la ficha.

<a id="sesion-panel"></a>

### Cierre de sesión al ver el panel del cliente. OK

Cuando un distribuidor o un superadmin entra en el dashboard del cliente, el menú lateral ya no muestra el cierre de sesión como si fuera el cliente.

Se vuelve atrás con «Volver a clientes». El cliente, en su propia sesión, sigue viendo el cierre de sesión.

## Quinta tanda. Demos y Outscraper

<a id="e1"></a>

### E1. Tres cuentas demo. OK

Las tres están en el distribuidor `distri1`. La reputación interna queda vacía hasta que haya encuestas reales. La externa es la de Google y entra en el mismo monitoreo que Casa Balbino.

Farmacia Cañadas (`CLIEN000020`) ya existía. Se completó y se pasó de `distriJordi` a `distri1`. El acceso sigue siendo `cañadas`. Clínica Dra. Sandra Hermida es `CLIEN000022`, acceso `hermida`. Apollo Fitness Center es `CLIEN000023`, acceso `apollo`.

Cada una tiene la pregunta, las respuestas, los empleados y el código postal del negocio. Los códigos extra de la comparativa siguen para el punto 35.

**Demo 1. Farmacias.** Farmacia Cañadas. Avenida Sabinar, 1, 04740 Roquetas de Mar, Almería.

Pregunta: «¿Cómo te hemos atendido hoy?»

Respuestas: Simpatía del personal. Claridad de la información. Disponibilidad de productos. Tiempo de espera.

Códigos: 04741 y 04743.

Empleados: Almudena Lozano, Carmen Rosado, Daniel Prieto, Félix Montañés, Julieta Domínguez, Lola Sánchez, Ramón Montes.

**Demo 2. Clínicas medicina estética.** Clínica Dra. Sandra Hermida. Calle del General Díaz Porlier, 9, Salamanca, 28001 Madrid.

Pregunta: «¿Cómo ha sido tu experiencia hoy?»

Respuestas: Trato del profesional. Claridad de la información. Comodidad durante el tratamiento. Tiempo de espera.

Códigos, tal como los pasó el cliente: 28001, 28006, 21007, 28009, 28028, 28046.

Empleados: Clemente Morán, Jorge Gálvez, Valentín Villegas, Alexia Barrera, Dora Ruíz, María Noriega.

**Demo 3. Gimnasios.** Apollo Fitness Center. C.C. La Colonia, local 27 s/n, 29670 San Pedro Alcántara, Málaga.

Pregunta: «¿Cómo ha sido tu experiencia hoy?»

Respuestas: Trato del personal. Apoyo del personal durante el entrenamiento. Limpieza y mantenimiento. Disponibilidad de máquinas y material.

Códigos: 29670, 29601, 29602, 29600, 29603, 29604, 29660.

Empleados: Entreno solo, Kaito Nakamura, Oliver Romero, Ricardo Peláez, Sophia Brown, Valeria López.

<a id="e2"></a>

### E2. Scraping de diciembre

Primera semana de diciembre: scraping de farmacias de toda España. Quedarse con nombre, dirección, código postal, número de reseñas de Google y nota. Sirve para validar el sistema y las comparativas.

En diciembre, también: gimnasios de la provincia de Málaga, para la demo de gimnasios.

En diciembre, también: clínicas de medicina estética de la ciudad de Madrid, para la demo de clínicas.

Antes, valorar el coste e ingresar saldo en la cuenta del proveedor.

Una búsqueda de «farmacia, España» no trae el país entero. El archivo sale de buscar por códigos postales, sin duplicados, en Excel elegido antes de lanzar la tarea.

La comparativa usa el sector de la cuenta y los códigos de E1. El número de reseñas es el de Google, no las encuestas internas.

<a id="e3"></a>

### E3. Subir el Excel. OK

En Herramientas adicionales, solo el superadmin, está «Listado del sector».

Al subir el Excel elige el sector. Se guardan el nombre, la dirección, el código postal, las reseñas de Google y la nota. Cada archivo se añade: no borra los Excel ya subidos de ese sector, así se pueden juntar gimnasios de distintos sitios.

El distribuidor no sube nada. Si el sector tiene listado, la comparativa del panel y la de la PWA usan esos negocios, filtrados por los códigos de ese cliente. Si todavía no hay archivo, siguen los datos de demostración.

Apollo ya tiene guardados 29670, 29601, 29602, 29600, 29603, 29604 y 29660.
