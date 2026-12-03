# Área Profesores - Colegio Casa de la Virgen

Plugin a medida para WordPress desarrollado para el **Colegio Casa de la Virgen**. Integra el Área Docente corporativa, autenticación con Nextend Social Login (sin logo de Google), gestión de solicitudes de acceso con pre-aprobación, control de tutorías y registro diario de comedor escolar.

---

## 🚀 Características Principales

1. **Shortcode de Acceso y Solicitud `[loginprofesores]`**:
   - Tarjeta institucional con la **Tribanda corporativa superior** y el **Logotipo oficial** de Casa de la Virgen.
   - **Botón institucional**: *"Accede usando tu cuenta de profesor"* (conectado al motor de autenticación Google de Nextend Social Login, sin logotipo de Google para evitar confusiones).
   - **Solicitud de acceso**: Formulario integrado para que los nuevos profesores soliciten su alta indicando su nombre, apellidos, cuenta corporativa `@casadelavirgen.es`, tutoría deseada y observaciones.
   - Envío asíncrono vía AJAX con confirmación inmediata.

2. **Gestión en el Backend (`Área Profesores`)**:
   - Menú renovado en WordPress: **Área Profesores**.
   - **Profesores**: Listado del claustro con interruptores rápidos para marcar profesores y asignar tutorías (1ºA a 6ºB o especialista).
   - **Solicitudes de Acceso**: Bandeja de entrada con **contador de pendientes** (*badge* en el menú). Permite **Aprobar** con un clic (vinculando la cuenta y enviando un email de bienvenida al docente) o **Rechazar**.
   - **Comedor Diario**: Resumen en tiempo real de comensales, dietas y alérgicos ausentes, con exportación a CSV e impresión.
   - **Ajustes**: Configuración del dominio corporativo (`casadelavirgen.es`), URLs de tribanda y logo, correos de notificación para dirección y selección de páginas.

3. **Notificaciones Automáticas por Email**:
   - Cada vez que un profesor solicita acceso, la dirección del centro recibe un correo formateado con todos los datos y un botón directo para revisar la solicitud en el panel de WordPress.
   - Al aprobar la solicitud, el profesor recibe un correo confirmándole que ya puede entrar con su cuenta.

4. **Shortcode del Área Docente `[area_profesores]`**:
   - Panel restringido accesible únicamente para usuarios aprobados como profesores.
   - Formulario de **"Apuntar Comedor"** con preselección automática de la tutoría del docente, recuento de alumnos, dietas especiales y aviso de alérgicos ausentes.
   - Pestaña **"Mis Registros de Hoy"** para editar o consultar envíos realizados durante la jornada.

5. **Restricción de acceso a toda la web**:
   - Con la opción *Restringir toda la web* (activada por defecto en **Área Profesores > Ajustes**), solo los usuarios registrados con sesión iniciada pueden ver cualquier página del sitio.
   - Los visitantes sin sesión son redirigidos a la **Página de Login** configurada (con `redirect_to` para volver a la página que querían ver). Si no hay página configurada se usa `wp-login.php`.
   - También se bloquean la API REST y los feeds RSS para visitantes anónimos.
   - Se pueden marcar **páginas públicas** como excepción (la página de login siempre es pública).

6. **Enlaces Útiles** (*Área Profesores > Enlaces Útiles*):
   - Alta, edición, ocultación y borrado de enlaces desde el backend: título, URL, descripción, categoría, icono (emoji), orden, destacado, abrir en pestaña nueva y visibilidad (todos / solo tutores / solo especialistas).
   - Los profesores los ven en la pestaña **Enlaces Útiles** de su área, agrupados por categoría, con los destacados arriba como *Accesos rápidos* y un buscador cuando hay muchos.
   - Se puede abrir directamente la pestaña con `#enlaces` al final de la URL del Área de Profesores.

7. **Inicio tras el login y experiencia del profesor** (*Ajustes*):
   - Página de inicio tras iniciar sesión (o URL personalizada), con opción de volver a la página que el profesor intentaba abrir.
   - Al cerrar sesión se vuelve a la página de login.
   - Aviso destacado configurable en la parte superior del Área de Profesores.
   - Ocultar la barra de WordPress y bloquear `/wp-admin` a los profesores (no afecta a administradores ni editores).

8. **Shortcode de Cocina `[comedorhoy]`**:
   - Pensada para el personal de cocina, catering e inspección. Si la restricción global está activa, márcala como **página pública** en *Ajustes* para que se pueda ver sin login.
   - Tipografía grande y cómoda, adaptada a teléfonos móviles y tablets.
   - Alerta destacada de **Alérgicos ausentes** para no preparar menús especiales innecesariamente.
   - Resumen agrupado de dietas especiales y desglose completo clase por clase.
   - Navegación rápida por fechas y botón **"Imprimir para Cocina"**.

9. **Comunicados a familias en Google Chat** (*Área Profesores > Espacios de Chat*):
   - Publica **el mismo comunicado (texto + imagen) en varios espacios de Google Chat a la vez**, firmado como *Colegio Casa de la Virgen*, **ahora o programado** para un día y hora.
   - Solo pueden publicar los profesores marcados como **Dirección** (columna *Dirección* en *Área Profesores > Profesores* o en el perfil del usuario) y los administradores.
   - Pestaña **Comunicados** en el Área de Profesores: título, mensaje con formato de Chat (`*negrita*`, `_cursiva_`, `~tachado~`), imagen JPG/PNG/GIF (máx. 8 MB), espacios agrupados por etapa (con "Todo el colegio" y casilla por etapa), vista previa y programación (atajos *Mañana 8:00*, *Lunes 8:00*, *Hoy 17:00*).
   - **Programados**: se pueden editar, enviar ya o cancelar. Si al enviarse falla algún espacio, el autor recibe un email.
   - **Historial** con el resultado por espacio, **reintento de los fallidos** y **Usar como plantilla**.
   - Cada espacio de familias tiene su **promoción**, su grupo y el **curso asignado**. El curso **no cambia solo**: se cambia con **Aulas › Pasar de curso**.
   - El plugin comprueba que cada webhook es del espacio correcto y avisa de los cursos sin espacio, de la zona horaria y de HTTPS.

10. **Etapas y tutorías del profesorado**:
   - **Todos los usuarios de la web son profesores** (ya no hay casilla "¿Es profesor?"): el acceso lo controlan las solicitudes y el login con la cuenta del colegio.
   - Cada profesor es **tutor/a de un curso** (su etapa es la del curso) o **especialista**. Los especialistas **no tienen una etapa fija**: con el botón *Clases* de *Profesores* se les asignan clases de una o varias etapas (Primer Ciclo, Infantil, Primaria, Secundaria), y esas son sus etapas (para "Mis alumnos", los enlaces por etapa y el filtro de etapa). Se asigna con un único desplegable en *Profesores*, en el perfil, en las *Solicitudes de acceso* y en el formulario de solicitud del login.
   - Cursos: 1 año A/B, 2 años A/B, 3-5 años A/B, 1º-6º EP A/B, 1º-4º ESO A/B, 1º y 2º Bachillerato.
   - Filtro por etapa en *Profesores*; *Apuntar Comedor* muestra los cursos de la etapa del profesor (con su curso preseleccionado y la etapa rellenada sola); los *Enlaces Útiles* pueden limitarse a una etapa.
   - Las tutorías antiguas (1A…6B) se convierten automáticamente a 1º-6º EP A/B de Primaria.
   - En *Profesores* se puede **eliminar** a un usuario (no a administradores ni a uno mismo); sus comunicados pasan a quien lo elimina.

11. **Aulas** (*Área Profesores > Aulas*):
   - Tabla editable con cada aula, su **tutor/a** y su **espacio de familias** (estado del webhook, enlace y nombre en Google Chat).
   - **Pasar de curso…**: muestra antes una lista con el curso actual y el curso nuevo de cada espacio (editable), avisa de cursos repetidos o sin espacio y, si hay conexión con Google, el **nuevo nombre del espacio en Google Chat**. Se puede **deshacer**.
   - **Conexión con Google Chat (opcional)**: con la API de Google Chat y una cuenta de administrador de Workspace se pueden **leer y cambiar los nombres de los espacios** (plantilla configurable, p. ej. `{curso} (PROMOCIÓN {promocion})`).

12. **Espacios de aula** (pestaña del Área de Profesores): todos los espacios de Google Chat de las familias, por etapa y curso, con el tutor/a, un buscador y la clase del propio tutor/a destacada arriba ("Tu clase"). Al final, las promociones anteriores (plegadas). La página para las familias está ahora en la web de familias (plugin **Área Familias**).

15. **Alumnos y familias** (*Área Profesores > Alumnos y familias*):
   - Base de datos de **alumnos** (curso, alta/baja), **familias** (correos familiares, normalmente una cuenta compartida por los padres) con sus **padres/tutores**, cada uno con **su teléfono de emergencia** y su dirección. Un alumno puede estar en dos familias (padres separados, con una segunda cuenta).
   - **Importación del "Listado de familias" de Alexia** tal cual (.xls, también .xlsx/.csv), una etapa cada vez (Infantil, Primaria, ESO, Bachillerato), con **vista previa** de altas, cambios y posibles bajas antes de aplicar. Reimportar el mismo fichero no duplica nada. Lector de Excel propio, sin librerías externas.
   - Edición en cualquier momento (alumnos, familias, vincular a otra familia, bajas) e **historial** de cambios (backend, importación o la propia familia).
   - Si la familia cambia un teléfono o una dirección desde el Área Familias, **se actualiza al momento** aquí y en "Mis alumnos", y se avisa por correo al tutor/a y a Secretaría (para cambiarlo en Alexia). Mientras Alexia tenga los datos antiguos, la importación no los deshace; cuando coinciden, todo vuelve a la normalidad solo.
16. **Mis alumnos** (pestaña del Área de Profesores): el tutor/a ve su clase; los especialistas, las clases que se les asignan (botón *Clases* en *Profesores*), de cualquier etapa; Dirección y **Secretaría** (nueva columna en *Profesores*), todos los cursos. Cada padre/madre en su línea con su propio teléfono de emergencia (sin direcciones), buscador e impresión.
17. **API para el Área Familias**: hijos y datos de la familia que ha iniciado sesión, y actualización del teléfono de emergencia y la dirección de cada padre/madre, con aviso por correo al tutor/a y a Secretaría.
18. **Avisos** (*Área Profesores > Avisos*, antes "Correos automáticos"): una tabla con **todos los avisos que la web envía por correo**, agrupados (Profesores, Alumnos y familias, Comedor, Reservas, Comunicados), a quién se envían siempre y a qué **cuentas especiales** van. En cada aviso se marcan las cuentas especiales que lo reciben (Dirección, Secretaría, Cocina, Portería, Administración, Comunicación), los tutores cuando corresponde, otros correos, si se envía o no, y su asunto y texto con variables como `{nombre}` o `{cambios}`; también se puede enviar una prueba. Si un aviso no tiene a nadie, llega al administrador de la web.
19. **Reservas de las familias** (servicios que las familias reservan en el Área Familias: ampliación de horario con o sin desayuno, comedor con o sin dieta, ludoteca, dieta, salida anticipada y retraso justificado):
   - Se guardan aquí (una por alumno) y se avisa por correo al tutor/a, a Secretaría, a los correos de aviso del servicio y a la familia (confirmación). Si el tutor/a responde al correo, le llega a la familia.
   - *Área Profesores > Reservas de familias*: vista por día (agrupada por servicio, para imprimir) y listado completo con filtros, descarga en CSV y botón para anular (avisa a la familia).
   - Pestaña **Reservas** del Área Docente: las reservas de los alumnos de cada profesor (todos los cursos para Dirección y Secretaría), por día, con los próximos días de un vistazo.
   - El listado de cocina (`[comedorhoy]`) muestra el comedor, las dietas y los desayunos reservados por las familias para ese día.
   - Los servicios, horarios, plazos y preguntas se configuran en el Área Familias (*Área Familias > Reservas de servicios*).
20. **Cuentas especiales** (*Área Profesores > Cuentas especiales*): se eligen las cuentas de **Dirección** (comunicados y todos los alumnos), **Secretaría** (todos los alumnos y pestaña *Comensales*), **Cocina**, **Portería** (pestaña *Reservas* de todos los cursos), **Administración** (pestaña *Comensales*) y **Comunicación** (pestaña *Comunicados*, igual que Dirección). Qué correos recibe cada una se elige en *Avisos*. Ya no se marcan en la lista de *Profesores*.
21. **Comedor diario por alumnos** (solo Primer Ciclo, Infantil y Primaria; Secundaria y Bachillerato no lo ven):
   - Pestaña **Comedor**: el tutor/a ve la lista de su clase con los **comensales fijos** ya marcados (cada alumno con los días de la semana que se queda), marca las excepciones (un alumno que se queda un día = **extra**; un fijo que hoy no se queda) y **valida**. Si no hay cambios, basta con validar.
   - Los alumnos cuya familia ha reservado comedor en el Área Familias aparecen marcados con "Reserva de la familia" (y su dieta, si la piden) y se suman; si la reserva llega después de validar, se suma sola.
   - **Dietas**: se reservan siempre como servicio (la familia desde el Área Familias, o el profesor con el botón "🥗 Dieta" de cada alumno en la pestaña Comedor o desde Reservas; al hacerlo el profesor se avisa a la familia por correo). Solo se pueden reservar los días que el alumno come (fijo, con comedor reservado o marcado en la clase validada); si no, hay que reservar el Comedor y marcar en él que necesita dieta. Una dieta reservada o anulada después de validar se actualiza sola en cocina y, tras el resumen de las 12:00, se avisa a cocina del cambio. La página de cocina y el resumen muestran el número de dietas a preparar por tipo y alumno.
   - **Poner el comedor de un compañero**: cualquier profesor de estas etapas puede poner o validar el comedor de otra clase (queda registrado quién lo valida).
   - A las **10:30** se avisa por correo a los tutores que no han validado; a las **12:00** se envía a **Cocina** el resumen (total, por clases, clases sin validar, dietas y observaciones), y después cada cambio. Horas, avisos y **días sin clase** en *Comedor Diario* (los días sin clase también los usa el Área Familias).
   - La página de cocina (`[comedorhoy]`) se actualiza sola en cuanto un profesor valida o una familia reserva, y muestra las clases pendientes.
   - Pestaña **Administración** (antes *Comensales*; Secretaría, Administración y Dirección): por meses, comidas de cada día y **comidas extra de cada alumno** (las marcadas por el profesor y las reservadas por la familia) con sus días, para hacer los cobros; descarga para Excel.
   - En *Comensales fijos* hay botones para **marcar o desmarcar a todos** (toda la semana), además de marcar por alumno o por día.
22. **Alergias** (ficha de cada alumno en *Alumnos y familias*): **alergias alimentarias** y **no alimentarias** por separado.
   - Las alimentarias aparecen en la lista del comedor de la clase (⚠️) y en cocina: en la página `[comedorhoy]` y en el correo de las 12:00 salen los comensales con alergia alimentaria y, destacado en rojo, los **comensales habituales con alergia alimentaria que hoy NO comen** (para no preparar su menú especial). Si cambia después del resumen, Cocina recibe el aviso.
   - En **Mis alumnos** los profesores ven las dos alergias y pueden **editar** las alergias y el nombre y el teléfono de emergencia de los padres (o añadir otro). Es obligatorio escribir el **motivo**, que se envía a **Secretaría** en el correo "Un profesor cambia datos de un alumno o su familia" (en *Avisos* se elige quién más lo recibe). Todo queda en el *Historial*.
23. **Comidas del profesorado** (pestaña *Comedor*, recuadro *Mi comida en el colegio*): se da por hecho que todos los profesores comen en el colegio; cada uno marca los días que **no** come (hoy con un botón, o cualquier día de las próximas 5 semanas). El resumen diario a cocina incluye **cuántos profesores no comen y quiénes** (variable `{profesores}`), la página de cocina lo muestra y, si alguien cambia el día de hoy después del resumen, cocina recibe el aviso *Un profesor cambia su comida de hoy después del resumen*. En la pestaña *Comensales* (Dirección, Secretaría y **Administración**) se ven los días de cada profesor por mes, también en el Excel.
24. **Ayuda**: pestaña con el manual de las pestañas que ve cada profesor y botón *Manual completo (imprimir o PDF)*, que abre el manual entero listo para imprimir o guardar en PDF y repartir al claustro.
25. **Reservas desde Portería** (pestaña *Reservas*, cuentas de *Portería*): botón *Nueva reserva para una familia* para reservar cualquier servicio a cualquier alumno cuando los padres lo piden en persona o por teléfono (buscador de alumnos, hermanos, servicio, uno o varios días y las mismas preguntas que en el Área Familias, sin plazos). Queda anotado *Reservada por: Portería (nombre) — lo ha pedido: …*, se avisa igual que una reserva de la familia, la familia puede recibir la confirmación y la ve en su Área Familias. Portería también puede **anular** reservas. El Área Familias envía al Área de Profesores la configuración de sus servicios (al guardarla y cada hora si cambia).
26. **Comensales por comedor** (página de cocina `[comedorhoy]` y correo del resumen, variable `{comedores}`): total de cada comedor y de cada curso, con el detalle de cada grupo (A/B) y las clases que faltan por validar. **Comedor 1**: Primer Ciclo y 3 años · **Comedor 2**: 4 años, 5 años y 1º EP · **Comedor 3**: 2º a 6º EP (se cambia en `Area_Profesores_Comensales::comedores()`). Secundaria y Bachillerato no entran.
27. **Comedor extra registrado como servicio**: cuando al validar el comedor el tutor/a apunta a un alumno que ese día no es fijo ni tiene reserva de la familia, se registra como una **reserva de comedor de ese día** (origen *profesor*), que la familia ve en su Área Familias. Avisos: *Un profesor apunta alumnos extra al comedor* (al profesor que lo apunta como confirmación y, de serie, a **Administración**) y *Aviso a la familia: su hijo/a come hoy en el colegio*. Si se desmarca, la reserva se anula.
28. **Pestaña Administración** (sustituye a *Comensales*; Administración, Secretaría y Dirección), por meses y en dos bloques: **1. Comidas de los alumnos para cotejar con cocina** (cada día por Comedor 1, 2 y 3, extras, clases validadas y profesores que no comen, con totales) y **2. Cobros a las familias** (una línea por familia con lo que hay que cobrarle; al desplegarla, cada alumno, servicio y días, y cómo se pidió). El comedor se cobra por las comidas extra reales; salidas y retrasos no se cobran. *Descargar (Excel)* trae los cobros (una línea por alumno y servicio) y las comidas por día.
29. **Reservas desde los tutores**: el mismo formulario de Portería (*Nueva reserva para una familia*, pestaña *Reservas*) lo tienen todos los profesores para cualquier alumno del colegio (por ejemplo, cuando el tutor no está y lo hace un compañero; el tutor recibe el aviso), para cuando los padres lo piden de palabra o por correo. Queda anotado *Reservada por: Profesor/a (nombre)*; cada profesor puede anular las reservas que ha hecho él. En la pestaña *Reservas* cada profesor ve las de sus alumnos y, con el selector *Mis alumnos / Todo el centro*, puede consultar puntualmente las de todos los cursos.
30. **Remitente de los correos**: los avisos a las familias llegan como *Área de Familias* y el resto como *Área de Profesores* (en lugar de *WordPress*). Se ve en cada aviso de *Avisos*.
31. **Capturas en la Ayuda**: el manual (pestaña *Ayuda* y versión para imprimir) lleva capturas de pantalla con datos ficticios (`assets/img/ayuda/`).
32. **Profesores que comen** (*Área Profesores › Profesores*, casilla *Come en el colegio*, marcada por defecto): se cuenta que todos los profesores comen todos los días salvo los días que ellos avisan en *Mi comida* (ahora disponible para todo el profesorado, también Secundaria y Bachillerato). Los desmarcados no comen nunca y no cuentan. Cocina ve cada día *Hoy comen N profesores* (página y correo) y Administración tiene la columna *Profesores que comen* para cotejar con cocina.
33. **PDF en los comunicados** (por ejemplo, el menú): además de una imagen se puede adjuntar un PDF de hasta 20 MB. Como los webhooks de Google Chat no permiten adjuntar archivos, el PDF se guarda en la web y en el espacio aparece una tarjeta con la primera página (si el servidor tiene Imagick y Ghostscript) y el botón *Abrir el PDF*.
34. **Publicar con la API de Google Chat** (*Área Profesores › Conexiones › Cuentas para publicar los comunicados*): se conecta una cuenta del colegio **compartida** (p. ej. colegio@, la usan Dirección y Comunicación sin conocer su contraseña) y cuentas **personales** (solo las ve quien las conecta). En *Comunicados* se elige *Publicar como*; el mensaje sale enviado por esa cuenta y la imagen o el PDF van **adjuntos y guardados en Google**; después se borran de la web. La cuenta compartida se añade sola a los espacios nuevos como **administradora** (para poder publicar también en los espacios de anuncios), y con el botón *Añadir a todos los espacios*, usando la conexión de administrador con el permiso `chat.admin.memberships`. Sin cuenta conectada se sigue usando el webhook de cada espacio, que también es el último recurso si la API falla en un espacio.
35. **Pestañas** (*Área Profesores › Pestañas*): para cada pestaña del Área (Comedor, Administración, Enlaces Útiles, Mis alumnos, Reservas, Espacios de aula, Comunicados, Ayuda) se puede cambiar el **nombre**, el **orden** (↑ ↓), **activarla o desactivarla** y elegir **qué grupos la ven**: todo el profesorado, tutores, especialistas, profesores con alumnos, profesores de cada etapa y las cuentas especiales (Dirección, Secretaría, Cocina, Portería, Administración, Comunicación). Basta con pertenecer a uno de los grupos; los administradores de la web ven todas las activas. Los permisos de Administración y Comunicados siguen esta configuración. *Restablecer todo* vuelve a la configuración de siempre.

36. **Nuevas familias** (solicitudes de matrícula online; pestaña *Nuevas familias*, de serie para Secretaría, Dirección y Administración):
   - Las familias sin cuenta rellenan en el **Área Familias** (botón en su pantalla de acceso) los datos de las tres hojas de papel: **ficha de matrícula**, **reserva de plaza** del Primer Ciclo y **hoja de datos económicos SEPA** (o pago por ventanilla). Confirman su correo con un **código de 6 números** y la solicitud llega aquí por la API (`POST /area-profesores/v1/matriculas`, cabecera `X-Area-Key`).
   - Todo lo que escribe la familia (DNI/NIE, IBAN…) se guarda **cifrado** (sodium) en la tabla `wp_ap_matriculas`; en claro solo queda un resumen para la lista (apellidos, alumnos, curso, contacto). La clave es la constante `AP_MATRICULAS_KEY` de `wp-config.php` o, si no existe, una derivada de las claves de WordPress. **Recomendado:** definir `AP_MATRICULAS_KEY` (una frase larga aleatoria) antes de abrir el plazo: si cambian las claves de `wp-config.php` sin ella, las solicitudes guardadas no se podrían leer.
   - Estados: *Nueva → En revisión → Aprobada · pendiente de firma → Completada*, o *Rechazada / lista de espera*. Al aprobar se puede enviar a la familia el correo para venir a firmar y traer los originales.
   - **Imprimir la ficha para firmar**: las mismas hojas que en papel, ya rellenas, por alumno: ficha de matrícula, **información del centro a la familia** (apartados A–G y **manifestaciones de los padres/tutores** 1º–6º con lo que han contestado y las firmas del padre, la madre y el representante del centro), **información de protección de datos** de la Fundación con sus casillas *Consiento / No consiento* marcadas, reserva de plaza (solo 1 y 2 años) y orden SEPA. Cada solicitud guarda **el texto exacto que aceptó la familia**, así que se imprime aunque después cambie el texto en el Área Familias.
   - En la ficha se ven las manifestaciones y los consentimientos; si la familia contesta distinto sobre las imágenes en la manifestación 4º y en protección de datos, sale un aviso para aclararlo al firmar.
   - Casillas de la **documentación entregada en papel** (libro de familia, DNI/NIE, ficha y SEPA firmadas, matrícula pagada), notas internas e historial de cada solicitud.
   - **Cuenta de la familia propuesta** con la regla del colegio: `primerapellido.segundoapellido.cvm@` del alumno (sin tildes, ñ → n, apellidos compuestos juntos: `delafuente`); padres separados: segunda cuenta con un `1` antes de `.cvm`; alumnos con un solo apellido: `apellido.nombre.cvm@`. Si otra familia ya la usa (o otra solicitud en curso), se añade la inicial del nombre del alumno mayor (`garcia.lopez.m.cvm@`, luego `.ma.`…). **Hermanos en el colegio:** si uno de los *hermanos en el centro* que escribe la familia es alumno del colegio (un único alumno con ese nombre, aunque esté escrito incompleto o en otro orden, y que comparta apellido), o si un padre, madre o tutor coincide con los de la familia que ya tiene la cuenta de esos apellidos, se propone **la cuenta de esa familia** (o las dos, si los padres están separados) y no se crea otra. Si la cuenta existe pero no coinciden ni padres ni hermanos, es otra familia con los mismos apellidos y se añaden letras. Si la familia dice tener hermanos que no se encuentran, o el nombre coincide con varios alumnos, sale un aviso para Secretaría. Se puede corregir a mano.
   - **Alta en Alumnos y familias** (al pasar la solicitud a *Completada*, o con el botón *Dar de alta ahora*): crea la familia con su cuenta y los padres (teléfono móvil y dirección) y los alumnos en su curso (nivel + grupo que elige Secretaría), con sus alergias y una nota si no autorizan el uso de la imagen. Padres separados: una familia por cuenta, cada una con su padre o madre, y los alumnos en las dos. Si la cuenta ya es de una familia del colegio (hermanos), los alumnos se vinculan a ella sin cambiar sus datos. No se puede hacer dos veces. Antes pide la cuenta y el grupo de cada alumno.
   - Los alumnos que empiezan más adelante quedan **«Pendientes de incorporación»** hasta su *fecha de ingreso* (si no se pone, el 1 de septiembre del curso escolar): no salen en las listas de clase, comedor, reservas ni *Mis alumnos*, y su familia los ve en el Área Familias con la fecha en que empiezan (sin tutor ni espacio, y sin poder reservar servicios). Ese día pasan solos a *De alta* (se comprueba una vez al día, con la primera visita a la web; no depende del cron). En *Alumnos y familias* hay un filtro *Pendientes de incorporación* y la fecha se puede cambiar en la ficha del alumno.
   - El importador de Alexia compara los nombres de los alumnos sin importar el orden de las palabras («García López, Lucía» = «Lucía García López»), así reconoce a los alumnos dados de alta desde la matrícula online; si estaban pendientes, pasan a *De alta*. Nunca propone como baja a un alumno pendiente.
   - **Cuentas de Google de las familias** (*Área Profesores › Conexiones › Cuentas de las familias nuevas*): un administrador conecta una vez la cuenta con el rol delegado de Google Admin (p. ej. `areaprofesores@`, rol *Alta de familias* solo en la unidad `/MADRID/Familias`: Usuarios › Leer, Crear, Cambiar contraseña, Forzar el cambio de contraseña; Unidades organizativas › Leer). Necesita la *Admin SDK API* habilitada en el mismo proyecto de Google Cloud que la conexión de Google Chat. Se configuran la unidad organizativa, si se crea la cuenta sola al aprobar y la dirección del Área Familias (para el QR).
     - Al pasar una solicitud a *Aprobada* (o con *Crear la cuenta en Google*) se crea la cuenta en la unidad de las familias con una **contraseña temporal fácil de leer** (p. ej. `Faro-Nube-4827`) que Google obliga a cambiar al entrar. No se crea si hay dudas con los hermanos.
     - Antes de crearla se pregunta a Google si ya existe: si existe y no es de ninguna familia de la web, **no se toca**; se propone la siguiente libre y Secretaría elige *Es otra familia: crear …* o *Es de esta familia: usar esa cuenta*.
     - Hermanos en el colegio: se usa su cuenta de siempre, sin crear nada ni cambiar su contraseña.
     - **Hoja de credenciales** para imprimir y entregar el día de la firma: cuenta, contraseña temporal, pasos para entrar en el Área Familias (con código QR) y en Google Chat. La contraseña se guarda cifrada solo hasta que se marca *Credenciales entregadas* o la solicitud pasa a *Completada*; después se borra. *Nueva contraseña* pone otra (la anterior deja de valer) para reimprimir la hoja.
     - Una vez creada, la cuenta de la solicitud ya no se puede cambiar desde aquí.
     - **Grupo de familias**: cada cuenta nueva (o la que ya existía y Secretaría confirma) se añade como miembro al grupo `familias.cvm@casadelavirgen.es` (configurable en *Conexiones*; vacío = ninguno). Necesita el permiso `admin.directory.group.member` (volver a conectar la cuenta tras actualizar) y, en Google Admin, que esa cuenta pueda gestionar los miembros del grupo (rol con *Grupos › Leer y Actualizar*, o administradora del grupo). Si falla, la ficha lo dice y tiene un botón *Añadir al grupo*.
     - **Google Chat**: cuando el alumno empieza (al darlo de alta, o el día de su incorporación si estaba pendiente), su familia entra en el espacio de su clase como miembro normal (no como administradora), con la conexión de administrador de Google Chat.
   - **Declaración responsable** (cuando firma un solo padre, madre o tutor): la familia marca en el formulario los motivos (los del modelo de la Comunidad de Madrid, y *Otras circunstancias* con su texto) y lee la información de protección de datos de la Comunidad de Madrid. En la ficha se ven los motivos; se imprime la declaración ya rellena (quién firma, su documento, si es padre, madre o tutor/a y el alumno) y su página de protección de datos, una por alumno, y se añade a la documentación que se comprueba.
   - Documentación original: también el **certificado de empadronamiento** (correo para venir a firmar, casillas de Secretaría y reserva de plaza). Si el texto del correo se había guardado sin cambios, se actualiza solo.
   - Avisos nuevos (grupo *Nuevas familias* en *Avisos*): *Nueva solicitud de matrícula* (de serie a Secretaría, Dirección y Administración), *solicitud recibida* y *venir a firmar* (a la familia).
   - Ayuda: nueva sección en el manual.

37. **Menú ordenado y página «Conexiones»**: el menú *Área Profesores* tiene arriba lo del día a día (Profesores, Solicitudes de acceso, Alumnos y familias, Reservas de familias, Comedor Diario, Aulas, Espacios de Chat, Enlaces Útiles) y, bajo el separador **Configuración**, todos los ajustes: *Ajustes generales*, **Conexiones (Google y Familias)**, *Cuentas especiales*, *Pestañas* y *Avisos por correo*. *Conexiones* reúne en una página, con un índice de estado, las credenciales de Google y la cuenta de administrador (Chat), las cuentas de las familias nuevas (Google Admin y su grupo), las cuentas para publicar los comunicados y la clave del Área Familias (antes repartidas entre *Aulas* y *Espacios de Chat*). *Ajustes generales* empieza con la tabla **«¿Dónde se cambia cada cosa?»**. En *Aulas* quedan los botones para leer y cambiar los nombres de los espacios en Google Chat.

38. **Protección de datos** (pestaña del Área de Profesores para todos y *Área Profesores › Protección de datos*):
   - Hay **una autorización de imagen** (fotos y vídeos en espacios de aula, web, redes, orlas, anuarios, revistas y medios) y otra de **cesión de datos al AMPA**, las mismas casillas que la matrícula online. Lo que cuenta es lo que la familia marca al matricular y queda vigente hasta que la familia lo cambie: **no se vuelve a pasar la hoja cada curso**.
   - Cada cambio es una línea nueva en `wp_ap_consentimientos` (nunca se sobrescribe), con fecha, origen (hoja 2026/27, matrícula, familia, Secretaría…), quién y el detalle: es la prueba de qué autorizó la familia y cuándo. Las peticiones de las familias están en `wp_ap_consent_solicitudes`.
   - **Estados**: ✅ autorizado · ⛔ no autorizado · ⏳ en revisión (la familia pidió retirarla) · ⚪ sin dato. Para los profesores, todo lo que no es ✅ es «no se le puede sacar».
   - **Pestaña «Protección de datos»** (todos): arriba la clase del tutor/a (y sus clases asignadas) con los alumnos que no se pueden sacar en tarjetas; abajo **todo el colegio** por cursos, con buscador y filtro «Solo los que no se pueden sacar». Botón **Imprimir** por clase. A los alumnos sin autorización se les puede poner una **foto interna** (la suben sus profesores, Secretaría o Dirección; se guarda en `uploads/ap-privado/`, protegida, reducida a 480 px, y solo se ve con sesión iniciada en el Área). Secretaría, Dirección, Comunicación y Administración ven además el AMPA, desde cuándo, los totales y la descarga para Excel.
   - **Retiradas pedidas por las familias** (desde el Área Familias): quedan *En revisión* y Secretaría (o un administrador) las **confirma o rechaza** en la pestaña, con una nota. Hay un plazo (3 días laborables de serie, en *Área Profesores › Protección de datos*); si pasa, Secretaría recibe un recordatorio cada día. Nunca se confirma sola. Volver a autorizar es inmediato. Al confirmar una retirada de imagen, **Comunicación** ve un aviso para revisar las fotos ya publicadas y marcarlo como *Hecho*.
   - Secretaría puede **cambiar a mano** cualquier autorización (hoja en papel, correo…) con el motivo, y ve el **historial** del alumno.
   - **Avisos** (grupo *Protección de datos*): petición de retirada, nueva autorización, confirmación o cambio de Secretaría (de serie a Secretaría, Administración, Comunicación, Dirección y el tutor/a), recordatorio del plazo, la lista de su clase al tutor/a (al asignarle una tutoría o con el botón *Enviar la lista a todos los tutores*), los correos a la familia y un **recordatorio anual opcional a las familias** (se lanza a mano, de 40 en 40).
   - **Matrícula online**: al dar de alta a los alumnos se registran sus autorizaciones (si la casilla de protección de datos y la manifestación 4º se contradicen, se toma la más restrictiva) en lugar de la nota de texto de antes.
   - **Importación de la hoja de cesión de datos 2026/27** (una sola vez, en *Área Profesores › Protección de datos*): el Excel de respuestas del formulario, con vista previa. Si en cualquiera de las columnas de imagen pone «No consiento», queda como no autorizado; si un alumno aparece dos veces, vale la respuesta más reciente; los que no aparecen quedan como que lo consienten todo.
   - En **Mis alumnos** los alumnos sin autorización llevan la marca 📵, y en **Comunicados**, al adjuntar una foto, se avisa de los alumnos sin autorización de las clases elegidas (y se pide confirmarlo).
   - API: `GET /familia` devuelve las autorizaciones de cada hijo y `POST /familia/consentimientos` (`email`, `alumno_id`, `tipo` imagen|ampa, `accion` revocar|autorizar|anular, `motivo`).

39. **Superadministrador**: los administradores de WordPress pueden hacer en el Área todo lo que hacen las cuentas especiales (Secretaría, Dirección, Portería, Administración, Comunicación, Cocina) además de ver todas las pestañas: confirmar retiradas de autorizaciones, ver todos los alumnos, reservar y anular, etc. No reciben los correos de esas cuentas (solo los de *administrador de la web* cuando un aviso no tiene destinatarios).

13. **Envío automático (cron)**: el plugin revisa cada 5 minutos si hay comunicados programados. En *Espacios de Chat* se ve si el cron funciona y el comando para crearlo en cPanel:
   `wget -q -O /dev/null "https://TU-WEB/wp-cron.php?doing_wp_cron" >/dev/null 2>&1`

---

## 📦 Instalación

1. Sube o clona la carpeta `Area-Profesores` en el directorio de plugins:
   `wp-content/plugins/area-profesores`
2. En el panel de WordPress > **Plugins**, activa **Área Profesores - Colegio**.
3. El plugin creará automáticamente las tablas necesarias en la base de datos:
   - `wp_ap_comedor_registros`
   - `wp_ap_solicitudes_acceso`
   - `wp_ap_matriculas` (solicitudes de matrícula de las familias nuevas, cifradas)

---

## ⚙️ Configuración Inicial Paso a Paso

1. **Ajustes Generales:**
   - Ve a **Área Profesores > Ajustes**.
   - Verifica que el dominio corporativo sea `casadelavirgen.es`.
   - Comprueba las URLs de la tribanda y el logotipo.
   - Añade el correo o correos donde la dirección desea recibir las alertas de nuevas solicitudes de docentes.

2. **Crear las páginas (sin shortcodes):**
   - Crea y publica tres páginas vacías, por ejemplo *Acceso Profesores*, *Área Profesores* y *Comedor Diario*.
   - En **Área Profesores > Ajustes > Páginas y Redirecciones del Sistema** selecciona cada una como *Página de Login*, *Página del Área de Profesores* y *Página de Comedor / Cocina*.
   - El plugin inyecta automáticamente la pantalla correspondiente en cada página; no hace falta pegar ningún shortcode (el contenido del editor se sustituye).
   - Si la página de cocina debe verse sin iniciar sesión, márcala en *Páginas públicas*.
   - Los shortcodes `[loginprofesores]`, `[area_profesores]` y `[comedorhoy]` siguen funcionando por compatibilidad.
