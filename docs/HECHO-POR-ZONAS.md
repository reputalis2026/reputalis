# Lo que está hecho

Fecha: 16 de diciembre de 2026.

Ordenado por zona. El checklist numerado sigue en `docs/CHECKPOINT.md`. Aquí está lo cerrado de ese checklist y lo que se ha tocado aparte.

## Web pública y acceso

- `reputalis.org` muestra el logo, el texto «Tu reputación se construye cada día.» y el botón Acceder.
- Acceder abre `https://reputalis.org/login`. La dirección antigua `/admin/login` lleva ahí.
- Si entra un cliente, ve el logo y «Descargar Reputalis». No entra en el panel y la sesión no se queda abierta.
- En Android el botón pide instalar la aplicación. En el iPhone explica Compartir y «Añadir a pantalla de inicio».
- El distribuidor y el superadmin entran en Clientes y sí quedan dentro.

## Lista de clientes

La ven igual el distribuidor y el superadmin.

- La primera pantalla es Clientes. El dashboard ya no sale en el menú.
- Filtros: Activos, Inactivos y Baja próxima. Baja próxima son los activos que terminan en los dos próximos meses.
- Columnas: nombre comercial, razón social, fecha de inicio, fecha de fin y estado. Sin logo ni inicial.
- Ya no sale el rastro del tipo «Clientes > Crear».
- Arriba hay un botón «Volver» en crear, editar y ver.

## Ficha del cliente

- «Datos de facturación» pasa a «Datos del cliente». «Fecha de inicio de alta» pasa a «Fecha de alta». El orden de los campos sigue igual: falta que se diga cómo reordenarlos.
- Teléfono negocio, teléfono cliente y correo del administrador están en Datos del cliente. En lo que queda del administrador solo están el DNI y el nombre, y el bloque «Datos del administrador» ya no se muestra.
- Hay personas de contacto: nombre, teléfono y correo, con «Añadir persona».
- Ya no se sube el logo del cliente.
- El distribuidor elige 6, 12, 18, 24 o 36 meses, u otra fecha, al crear el cliente. Puede cambiarla mientras siga inactivo.
- Solo el superadmin enciende el activo. Antes de hacerlo ve la duración contratada. Los meses cuentan desde el día de la activación: si tarda dos días, la fecha de fin suma esos dos días. Con otra fecha se queda la fecha indicada.
- El distribuidor ve la fecha de fin en la lista y en la ficha.
- Los sectores de alta son Farmacias, Clínica medicina estética, Clínicas dentales y Gimnasio.

## Distribuidores

- La lista queda como la de clientes: nombre comercial, razón social, fecha de inicio, fecha de fin y estado. Filtros Activos e Inactivos. Baja próxima no aplica. Pulsar una fila abre la ficha.
- Al crear hay «Condiciones de distribución», un texto que se guarda y se ve al editar y en la ficha.
- Al crear ya no sale «Soporte en la app». Ese contacto se pone después.
- El contacto de la aplicación se llama «Contacto de soporte en app»: nombre, teléfono, correo y WhatsApp. Lo edita el distribuidor en su menú y el superadmin en la ficha del distribuidor. Si el cliente no tiene distribuidor, lo rellena el superadmin en el cliente.

## Dentro del cliente

- Las cards de la entrada son azules y grises: resumen, ficha, encuesta, empleados y llamadas. Cada una en un tono distinto.
- Dentro del resumen ya no salen Empleados, Certificados ni Informes.
- Al entrar un distribuidor o un superadmin, el menú no muestra el cierre de sesión del cliente. Se vuelve con «Volver a clientes».
- En el menú lateral del cliente, «Ver aplicación» abre en el centro un marco de móvil con la PWA de ese cliente. Se ven las mismas pantallas, sin el cierre de sesión.

## Encuesta

- En la encuesta de cada cliente se elige de 1 a 5: es el tope de encuestas que un mismo dispositivo puede enviar de esa cuenta en 24 horas. Las que ya existían quedan en 5.
- El superadmin ve «Encuestas indefinidas» en ese cliente. Mientras esté encendido no hay tope. El distribuidor no ve ese interruptor.
- Se quitaron el título «Encuesta» y el texto de ayuda de debajo. Se quedan el modo de puntuación, el idioma, las valoraciones positivas, la pregunta, el título del bloque y las respuestas.
- «Encuestas CSAT» ya no sale en el menú lateral. La encuesta que rellena el cliente y la de la aplicación se quedan.

## Empleados

- Al crear y al editar solo queda «Nombre y apellidos». Se quitaron el puesto, la foto y el interruptor de activo.
- Si no hay empleados, queda un solo botón «Añadir empleado».
- La lista es una tabla: nombre, editar y copiar enlace. Arriba, Activos e Inactivos, con el número. Al entrar se ven los activos. En inactivos sigue el botón de eliminar.

## Llamadas

- La tabla queda con cliente, próxima llamada y última llamada. Hoy en verde claro, los tres días siguientes en ámbar y la vencida en rojo.
- Al pulsar la línea se entra en las llamadas de ese cliente. Si se llegó desde la tabla, el botón dice «Volver a llamadas». Si se llegó desde el cliente, dice «Volver a clientes».
- En el menú sale el número de llamadas que hacer: rojo si hay vencidas, verde con las de hoy si no las hay. Si no hay ninguna para ahora, no sale nada.

## Mensajes

- La bandeja del distribuidor se llama «Mensaje con el administrador». La tabla muestra fecha, tipo y cliente. Si hay mensajes sin leer, el menú muestra un aviso verde con el número. Al entrar se marcan como leídos.
- La del superadmin se llama «Pendientes de activación». Muestra fecha, cliente y distribuidor. Al pulsar la fila se abre la edición de ese cliente. Si el cliente ya está activo, la fila no sale.

## Aplicación

- En reputación externa el orden de filtros es Acumulado, Hoy, Ayer, 7 días y 30 días. Ayer es el día anterior completo, en hora de Madrid. El resto de pantallas no llevan ese filtro.
- «Actualizado hoy» sale en Acumulado, Hoy, 7 días y 30 días. En Ayer no sale.
- Inicio, Comparativa sector y la lista dicen «Competidores cercanos».
- En Soporte, la lista dice «Análisis de resultado». El bloque de contacto dice «Contacto: » y el nombre guardado, con teléfono, correo y WhatsApp. Si quien creó la cuenta es un distribuidor, salen sus datos. Si no, los del superadmin en ese cliente.
- La reputación de Google se pide a las 12:00, las 18:00 y las 23:55, hora de Madrid.

## Reputación externa y siguiente estrella

- El número de reseñas de 5★ para la siguiente nota ya no apunta a la décima entera. Apunta al punto en el que Google cambia lo que enseña: 4,6 se cuenta hasta 4,55, 4,7 hasta 4,65 y 5,0 hasta 4,95.
- El texto del objetivo sigue diciendo la décima, por ejemplo 4,6.
- Ese número es el mismo en la reputación externa del panel, en el resumen del cliente y en el inicio y la reputación externa de la aplicación.

## Herramientas adicionales

- Imágenes: se sube una imagen con un nombre. La lista tiene buscador, descarga y eliminar. Ya no muestra logos ni fotos de empleados.
- Listado del sector, solo el superadmin. Al subir el Excel se elige el sector. Se guardan el nombre, la dirección, el código postal, las reseñas de Google y la nota.
- La tabla muestra Sector, Negocios y Subido. La hora de subida es la de Madrid.
- Cada Excel se añade. No borra los anteriores, para poder juntar gimnasios de distintos sitios.
- Si el mismo negocio vuelve con el mismo nombre y el mismo código postal, en la comparativa cuenta una vez y se queda la ficha con más reseñas.
- El distribuidor no sube archivos. Si el sector tiene listado y el cliente tiene códigos, la comparativa del panel y la de la aplicación usan esos negocios. Si no, siguen los datos de demostración.
- Las tres cards de Herramientas adicionales usan los mismos azules y grises que las cards de dentro del cliente.
- De gimnasios ya hay un Excel cargado: 1.315 negocios, de diciembre de 2026. Apollo tiene guardados los códigos 29670, 29601, 29602, 29600, 29603, 29604 y 29660.

## Cuentas demo

Las tres están en el distribuidor `distri1`. La reputación interna queda vacía hasta que haya encuestas reales. La externa es la de Google.

- Farmacia Cañadas, acceso `cañadas`.
- Clínica Dra. Sandra Hermida, acceso `hermida`.
- Apollo Fitness Center, acceso `apollo`.

## Lo que falta del checklist

1. **B8. Orden de los campos al crear un cliente.** Los nombres ya están cambiados («Datos del cliente» y «Fecha de alta»). Falta que se diga en qué orden deben ir los campos.
2. **A7. Códigos postales de la comparativa.** Falta la pantalla para añadir y guardar varios códigos en cada cliente. Los siete de Apollo ya están guardados. El resto de cuentas no tiene esa pantalla.
3. **E2. Scraping de diciembre.** Faltan las farmacias de toda España y las clínicas de medicina estética de Madrid, y la valoración del coste de Outscraper. El Excel de gimnasios de Málaga ya está subido.
