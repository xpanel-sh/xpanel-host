# Registro de cambios

Los cambios importantes de XPanel Host se documentarán aquí. El formato sigue [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y las versiones estables seguirán [Versionado Semántico](https://semver.org/lang/es/).

## [0.2.0-beta.1] - En preparación

- El despliegue Git muestra los archivos nuevos y modificados antes de publicar, permite comparar el contenido local con el del repositorio y aplicar solo los seleccionados. La revisión fija el commit y detecta cambios locales posteriores.
- El despliegue Git conserva los archivos añadidos localmente que no están en el repositorio. Los archivos con la misma ruta sí reciben la versión del commit y el backup previo permite recuperar su contenido anterior.
- Al cambiar un sitio a Apache, Host comprueba que el backend escuche en su puerto privado antes de recargar Nginx; si no arranca, informa del fallo y permite revertir el cambio.
- Adminer procesa los SQL y SQL.GZ subidos de uno en uno desde el archivo temporal, en fragmentos, evitando cargar en memoria todo el respaldo antes de importarlo.
- El worker de Codex se versiona como ejecutable, igual que lo deja el instalador; una instalación nueva ya no bloquea `xpanel update` por un cambio de permiso artificial.
- Git muestra el modo de acceso guardado y explica cómo pasar un repositorio privado de HTTPS a la llave SSH del sitio cuando GitHub rechaza el clon sin credenciales.
- La versión de desarrollo se lee de `VERSION` en la consola y en `/version`. El hash de Git identifica cada revisión sin inventar una nueva versión para cada commit.
- Cada base MariaDB, PostgreSQL o MongoDB activa puede descargarse completa desde su fila. La exportación se limita al hosting y se limpia al terminar la transferencia.
- La descarga ya no devuelve 429 tras varios intentos seguidos; mantiene la sesión, el permiso de gestión y la comprobación de pertenencia de la base.
- Adminer reemplaza DbGate: se instala con Host, se abre desde la sesión autenticada del panel y ofrece un CSS propio. SQLite solo admite archivos registrados fuera de la carpeta pública.
- El CSS independiente de Adminer adopta la apariencia de XPanel en navegación, formularios y tablas, sin modificar el archivo descargado del proveedor.
- Adminer organiza la navegación en una barra superior fija, un menú lateral y un contenido con desplazamiento propio; reúne idioma y salida en el menú de cuenta, compacta el encabezado de la base y centra el formulario de acceso.
- El lateral de Adminer ocupa toda la altura y puede contraerse; la barra superior reúne la ruta y la búsqueda rápida, las tablas anchas se desplazan dentro de su propio contenedor y el tema sigue la preferencia claro/oscuro de XPanel.
- Adminer toma las variables de color de la hoja de estilos de Host. El logotipo y las acciones laterales permanecen fijos mientras se desplaza la lista de tablas; el lateral y la barra superior ya no muestran líneas de separación.
- El nombre de cada tabla en el lateral abre sus registros y la acción contigua abre su estructura; la tabla activa se marca correctamente. La barra superior mide 50 px y el menú de cuenta reúne el perfil, el modo oscuro, el idioma y la salida.
- La barra superior sitúa el botón del lateral antes de la búsqueda plegable y muestra la cuenta como icono. Idioma y apariencia comparten filas compactas; el lateral mantiene su scroll pese al estilo inline de Adminer, y la tabla de resultados usa el scroll vertical del contenido con acciones fijas al pie.
- Los encabezados de las tablas permanecen visibles al desplazar el contenido y siguen el desplazamiento horizontal de la tabla. Las acciones del pie vuelven a mostrarse como tarjetas flotantes, con sombra suave alrededor y más cerca del borde inferior.
- Los filtros plegados de las tablas se muestran como controles compactos en vez de cajas vacías. Los resultados reducen su altura y usan encabezados neutros y filas legibles tanto en el tema claro como en el oscuro.
- El acceso de Adminer muestra solo una tarjeta centrada, sin la barra de navegación ni el menú de cuenta. Sus campos y acciones ocupan una columna compacta.
- Adminer oculta el marcado original hasta que XPanel termina de preparar la vista, evitando el cambio visible de diseño al cargar; si el script falla, la página vuelve a mostrarse.
- Git permite elegir el dominio principal o cualquiera de sus subdominios como destino independiente. Corrige los permisos de la caché, admite cambiar el repositorio conectado y conserva el tiempo de espera necesario para el backup previo y el despliegue en instancias VPS.
- La actualización retira el servicio y proxy antiguos de DbGate sin borrar bases de datos.
- Codex pasa a ser una extensión opcional de iKode: Host deja de instalar su CLI durante la instalación o actualización y ofrece instalarlo desde Ajustes de Codex cuando se usa.

Versión de pruebas coordinada con VPS. Los hitos `alpha.1` y `alpha.2` inferiores organizan retrospectivamente el trabajo anterior; no representan etiquetas publicadas.

### Añadido

- iKode integra Codex CLI con inicio de sesión de ChatGPT por código de dispositivo para cada cuenta Host. Las consultas se ejecutan como el usuario Linux del hosting, en segundo plano, con progreso recuperable tras recargar; cada sitio y subdominio conserva su historial y la sesión de Codex se comparte dentro de la cuenta.
- En instancias administradas, el inicio de sesión y las tareas Codex pasan por el broker de VPS, compatible con el aislamiento `NoNewPrivileges` del panel.
- iKode muestra y permite cambiar los permisos octales de archivos y carpetas mediante un modal centrado; conserva las ACL necesarias para que el panel siga gestionándolos. También permite descomprimir TAR.GZ y TGZ con validación de rutas, enlaces y tamaño.
- La preferencia «Mostrar ocultos» filtra el árbol y la cuadrícula y se conserva al volver. La selección completa incluye la carpeta contenedora, y arrastrar una selección desplaza el listado cerca de sus bordes.
- Los diálogos de archivos se centran sobre todo iKode y desplazan internamente el contenido largo; la vista de pantalla completa tiene prioridad visual sobre el resto del panel.
- La compresión ZIP inicia un worker dedicado para esta tarea, procesa las tareas pendientes consecutivamente y marca como fallida una cola que no arranca, evitando que quede indefinidamente en espera.
- El selector de sitios del encabezado conserva la vista actual al cambiar entre dominios principales, por ejemplo Archivos, Analítica o Bases de datos. En páginas ligadas a un subdominio o recurso concreto abre el inicio del sitio elegido.
- La compresión ZIP inicia el servicio de tareas al enviarse desde iKode, tanto en Host independiente como en una instancia de VPS. Si una tarea antigua sigue en cola, la consulta de estado intenta reactivarla; el panel muestra el avance real de escritura y avisa cuando el servicio no la recoge.
- iKode comprime ZIP en una tarea de fondo en Host independiente o administrado. El panel muestra entradas procesadas, recupera el estado tras recargar y publica el archivo completo sin sobrescribir uno creado entretanto. La compresión ya no tiene topes fijos de 5000 entradas ni 512 MB; siguen aplicándose la cuota de espacio y la capacidad real del servidor. Copiar archivos conserva sus límites preventivos.
- iKode permite elegir el dominio o un subdominio del mismo hosting para Codex; separa historial y contexto por sitio y rechaza sitios ajenos.
- Las instancias administradas aceptan la creación idempotente del primer sitio PHP solicitada por VPS, respetando el límite del plan. El ajuste de acceso al panel muestra por separado el dominio propio, la dirección técnica y la recuperación por IP:puerto; Host independiente mantiene su configuración autónoma.
- Bases y usuarios nuevos usan el prefijo corto de la cuenta (`xp_<instancia>_`) también al importar sitios o instalar WordPress. Las bases existentes conservan su nombre.
- La conexión SQLite registrada muestra la sincronización con DbGate junto a Desconectar y aclara que hay que cargarla antes de verla en el gestor.
- Archivos SQLite existentes de cada sitio pueden conectarse a DbGate desde Bases de datos sin instalar otro motor. Se validan la ruta, el formato y que queden fuera de la carpeta pública; desconectar conserva los datos. DbGate puede escribir en el espacio web de su propia cuenta para permitir journaling y WAL, tanto en Host independiente como administrado. Cada archivo registrado cuenta dentro del máximo de bases del plan.
- DbGate conserva el archivo de conexiones bajo la identidad del panel después de sincronizarlo; así una segunda visita puede incorporar o quitar conexiones sin fallar por permisos.
- Motores de datos MariaDB, PostgreSQL y MongoDB administrables desde Ajustes. Host independiente puede instalarlos localmente; una instancia consulta los motores compartidos que habilitó XPanel VPS.
- Creación de bases por sitio con selección de motor, credenciales aisladas, acceso remoto por IP exacta y medición de espacio por tecnología. Redis no se presenta como base persistente.
- DbGate reemplaza phpMyAdmin como gestor visual común. Cada Host usa un proceso y credencial de acceso propios; las contraseñas de las bases no se guardan en su configuración y se solicitan al conectar.
- DbGate forma parte de la instalación estándar y las actualizaciones existentes lo incorporan automáticamente de forma idempotente.
- DbGate se detecta por sus rutas de sistema aunque el panel se ejecute con un `PATH` restringido. Host independiente puede habilitarlo o deshabilitarlo; una instancia refleja la decisión global del VPS sin ofrecer una instalación local imposible.
- Copias y restauraciones de sitios incluyen volcados MariaDB, PostgreSQL y MongoDB con formatos nativos.
- Preparación de mapas de correo sin aplicar cambios durante una recuperación administrada y soporte para que VPS consolide el catálogo global sin mezclar los Maildir de cada cuenta.
- Métricas anónimas configurables por categoría para Host independiente. Las instancias administradas no duplican el heartbeat informado por VPS y el envío nunca bloquea el panel.
- Ajustes → General permite definir la identidad visual de cada Host. Una instancia administrada recibe el nombre inicial de VPS, pero guarda su propia modificación y Host independiente conserva control total de su entorno.
- La creación de sitios PHP y estáticos aplica el nombre efectivo del hosting a su página de bienvenida sin permitir inyección HTML. Títulos, cabecera, pie y correo visual dejan de fijar `xpanel-host` como marca comercial.
- Los formularios de sitios, dominios, subdominios y SSL muestran la IP pública detectada y explican el registro A y el modo Solo DNS de Cloudflare durante la validación.
- Ajustes → Actualizaciones ejecuta ahora una actualización rápida e incremental: conserva servicios sin cambios, evita recorridos recursivos innecesarios y muestra el tiempo consumido por cada etapa en el registro. La reconciliación completa queda disponible para administradores mediante `xpanel repair`.
- Host administrado mide solicitudes y transferencia a través del broker, confinados a la cuenta y a sus sitios registrados. La lectura del access log conserva un cursor separado por instancia; Host independiente mantiene su ruta anterior.
- Avisos únicos al 80 % y 100 % de transferencia mensual. Al llegar al 100 %, los sitios de esa cuenta siguen disponibles con respuestas Nginx limitadas a 128 KiB/s por petición; la revisión programada restaura la velocidad al comenzar el mes siguiente. No constituye una cuota exacta de red.
- Los vhosts de Host administrado comparten únicamente la configuración de velocidad de su propia instancia. Los vhosts de Host independiente no incluyen ese ajuste.

### Corregido

- Las copias de Host independiente usan la misma ruta configurada para el helper y el panel. Las copias creadas antes en la ruta antigua siguen disponibles para descargar, restaurar y eliminar.
- Host independiente conecta `/dbgate/` al vhost activo `xpanel-host-panel.conf` y conserva el proxy al actualizar, regenerar la dirección del panel o reinstalar, evitando el 404 después de iniciar DbGate.
- DbGate puede entrar en su directorio de trabajo aunque `storage` pertenezca al usuario del panel: la sincronización concede solo permiso de paso al usuario del hosting y verifica la escritura antes de iniciar systemd. Corrige `200/CHDIR` en Host independiente y administrado sin abrir el resto de los datos.
- iKode selecciona el contenido de la carpeta indicada sin incluir la raíz protegida del dominio. El menú contextual muestra creación dentro de carpetas y limita pegar a carpetas o espacios vacíos. La Papelera permite seleccionar, restaurar o eliminar varios elementos, con refrescar junto a Volver. La descompresión muestra la etapa y el tiempo transcurrido mientras el servidor procesa el archivo.
- El cortafuegos del acceso remoto a bases de datos conserva las conexiones por loopback de VPS y de las aplicaciones Host antes de rechazar orígenes no autorizados. El formulario aclara qué IP corresponde autorizar y por qué solicita una contraseña.
- iKode conserva los elementos ya marcados al seleccionar todo el contenido de la carpeta, actualiza el árbol tras cargarla y desplaza la lista mientras se arrastra una selección hacia sus bordes. El límite de compresión indica ahora que cuenta también el contenido de las carpetas.
- Host independiente conserva `/terminal-ws` al cambiar la dirección del panel; las actualizaciones reparan la ruta WebSocket si una configuración anterior la había omitido, sin rehacer los vhosts de los sitios.
- La actualización rápida repara la propiedad y lectura de `bootstrap/cache` después de Composer y vuelve legibles el código generado de `vendor` y los recursos de `public/build`. Composer y npm crean sus archivos con una umask adecuada aunque el proceso de actualización herede una restrictiva.
- Los sitios PHP y estáticos conceden a Nginx acceso de solo lectura a la subcarpeta pública y permiso de atravesar sus directorios padres. Se conserva privado el resto del proyecto y se evita el 403 tras publicar Laravel en `public`. Una actualización del helper reaplica los permisos a los sitios existentes también en el modo de actualización rápida.
- La terminal del dominio principal inicia en `/family`, donde `ls` muestra el dominio y sus subdominios como carpetas hermanas. El prompt distingue la raíz (`~`) de cada proyecto (`~/dominio`), incluido el dominio principal. `HOME` apunta por separado al proyecto escribible del dominio principal para que npm y otras herramientas no intenten crear su caché en la raíz protegida `/family`. La actualización vuelve a generar los perfiles de terminal al cambiar su helper.
- El agente de terminal envía señales WebSocket periódicas y detecta conexiones inactivas rotas, evitando que las pulsaciones queden retenidas durante varios minutos sin indicar una desconexión.
- Las bases del dominio principal y sus subdominios se administran desde una sola sección del hosting. SQLite detecta archivos existentes de proyectos PHP y Node.js, configura su conexión DbGate sin pedir rutas del servidor y conserva el límite y aislamiento de cada cuenta.
- La sincronización puntual de permisos usa la sintaxis correcta de `setfacl` para ACL actuales y heredadas; conectar un archivo SQLite ya no falla al interpretar una regla como ruta inexistente.
- La configuración PHP global enumera las extensiones de la versión del sitio y, cuando puede inspeccionar PHP-FPM, distingue módulos activos de paquetes solo instalados. Aclara que el perfil es opcional y que un perfil compartido afecta a varios sitios; los perfiles nuevos incluyen SQLite si está instalado.
- Los ajustes PHP del dominio principal Node.js enlazan a los subdominios PHP independientes; la ficha de cada subdominio ofrece acceso directo a su configuración PHP y aclara cuándo se necesita un perfil aislado o basta el PHP global.
- En Host independiente, la instalación de motores de bases corre en segundo plano con estado visible para evitar `502` y reintentos mientras `apt` sigue activo; una instancia administrada continúa usando los motores compartidos del VPS.
- DbGate instalado globalmente queda accesible para los usuarios aislados de Host incluso cuando la instalación heredó `umask 027`; al iniciar se reparan los permisos del paquete y se comprueba su ejecución con la identidad de la cuenta antes de activar el servicio.
- La reparación de DbGate fija el prefijo npm en `/usr/local`, comprueba que exista el ejecutable y deja de mostrar un éxito falso cuando npm termina sin una instalación detectable.
- Cada sesión DbGate usa ahora un directorio de datos escribible y aislado dentro de su Host, recupera el puerto de instancias antiguas y espera una respuesta HTTP real antes de habilitar el enlace, evitando el `502` de Nginx.
- La actualización retira la configuración y el paquete phpMyAdmin únicamente cuando reconoce una instalación anterior administrada por XPanel; las bases y sus usuarios no se modifican.
- Ajustes → Bases de datos normaliza la respuesta correcta del broker antes de renderizarla; una instancia administrada ya no responde 500 por una clave de diagnóstico ausente.
- DbGate aparece separado bajo «Administrador visual» en lugar de presentarse como un motor de base de datos.
- Las copias PostgreSQL usan entrada y salida estándar para conservar privado el directorio temporal de `root` sin impedir que la identidad `postgres` genere o restaure el volcado.
- El asistente DNS de correo reutiliza las clases de la plantilla con un cuadro de 500 px y un cuerpo desplazable de hasta 400 px, manteniendo fuera del scroll la cabecera y el pie. La solicitud SSL deja de responder `429` tras tres intentos, el botón se bloquea mientras Certbot trabaja y el servidor impide ejecuciones simultáneas.
- Los proyectos Node.js de instancias VPS pueden atravesar con una ACL mínima los directorios padre de su caché npm privada. Al guardar un sitio también se repara de forma recursiva la propiedad de cachés antiguas bajo un bloqueo exclusivo, evitando el error `EACCES` sin compartir su contenido con otros sitios.
- El modal DNS de correo ocupa un ancho y alto más compactos. La verificación MX consulta DNS público para evitar cachés obsoletas del VPS, y el SSL de `mail.<cloud-domain>` usa HTTP-01 por webroot, configura el vhost HTTPS de Roundcube y reutiliza el certificado en Postfix y Dovecot sin depender del plugin Nginx de Certbot.
- La reaplicación de sitios repara cachés npm antiguas con archivos de `root`, concede acceso inmediato a una subcarpeta pública recién creada y permite descomprimir proyectos grandes de hasta 100 000 entradas y 2 GB sin retirar las validaciones contra rutas inseguras y enlaces simbólicos.
- El asistente DNS de correo usa un modal centrado y compacto, muestra el destino y la prioridad MX reales sin duplicar filas, y permite solicitar desde el panel el certificado compartido de Roundcube, SMTP e IMAP. XMail presenta un error controlado si IMAP no está disponible y su acceso recupera el ancho del diseño de autenticación.
- Roundcube se instala y configura automáticamente sobre el hostname canónico de correo en instalaciones administradas; las actualizaciones rápidas reutilizan sus paquetes existentes y no repiten la instalación del sistema.
- La transición de PHP a Node.js prepara una aplicación inicial funcional para sitios vacíos, evita el 502 transitorio del panel administrado y conserva los archivos existentes del cliente.
- La raíz pública `public` para Laravel y el flujo de activación de la terminal iKode quedan explicados con claridad; la consola muestra un error visible si su componente no pudo cargarse.
- El gestor de archivos traduce los rechazos 413 y otros errores de carga a mensajes legibles, sin imprimir páginas HTML internas de Nginx.
- Las operaciones privilegiadas de una instancia aceptan una CA fallback explícita únicamente cuando el broker usa la IP configurada del VPS; al cambiar a un dominio público se conserva la verificación TLS normal del sistema.
- El instalador independiente guarda el idioma fuera del árbol Git, conserva limpio el repositorio y traslada automáticamente un checkout nuevo bajo `/root` a `/opt/xpanel-host`; el script vuelve a publicarse como ejecutable.
- La verificación final autoriza Composer de forma no interactiva cuando se ejecuta como `root`; actualizar desde SSH o desde la web ya no se detiene esperando `Continue as root/super user [yes]?`.
- La instalación y actualización de Host independiente configuran la política de correo saliente mediante una referencia válida de Postfix, evitando que `postconf -P` detenga el proceso al encontrar espacios en la restricción del servicio `submission`.
- Ajustes → Actualizaciones detecta la revisión instalada en Host independiente aunque el repositorio pertenezca a `root`; la consulta confía únicamente en la ruta exacta de XPanel y conserva la protección de Git para cualquier otro directorio.
- La eliminación de un sitio Node.js valida únicamente los datos necesarios para retirar sus servicios y configuraciones; una versión Node heredada o ya no soportada deja de bloquear el borrado después de limpiar bases, backups y demás dependencias.
- Las actualizaciones iniciadas desde Ajustes definen un hogar privado para Composer dentro de su unidad systemd, por lo que ya no fallan al carecer de `HOME`; cuando otro paso falla, el panel descarta la ayuda genérica del comando y conserva el diagnóstico útil.
- Host independiente registra atómicamente la última revisión aplicada con éxito en un archivo root-owned y Ajustes la usa como fuente principal. La interfaz deja de depender de que PHP-FPM pueda inspeccionar el repositorio Git propiedad de `root`; las instancias VPS conservan la revisión proporcionada por su broker.
- Ajustes inicia la actualización mediante una solicitud en segundo plano y mantiene cargada la pantalla de progreso mientras Laravel entra temporalmente en mantenimiento. Los 502/503 transitorios se reintentan y la interfaz vuelve sola al estado final, sin quedar atrapada en la página estática de mantenimiento.
- La actualización normaliza los modos de los archivos versionados antes de cargar el nuevo código, incluso si systemd heredó una `umask` restrictiva, y vuelve a endurecer el helper privilegiado. La verificación final comprueba como `www-data` que la clase de Actualizaciones sea legible, evitando un 500 tardío al abrir esa pantalla.

## [0.1.0-alpha.2] - Hito de desarrollo retrospectivo

- Ajustes → Actualizaciones muestra las etapas reales tanto en Host administrado como independiente sin recargar la página y actualiza el hash instalado al terminar. La lista de cambios de GitHub usa una caché breve que se invalida al iniciar una actualización.

- Ajustes → Actualizaciones muestra la revisión instalada y los cambios recientes del repositorio oficial. En Host independiente inicia su propia actualización; cuando lo administra VPS solicita por el broker firmado actualizar únicamente esa cuenta.

- En Host administrado por VPS, la emisión SSL concede a Nginx únicamente acceso de recorrido hasta el webroot y lectura del reto HTTP-01; antes de llamar a Certbot comprueba la respuesta local con un archivo temporal. El webroot original se conserva, por lo que las renovaciones existentes y Host independiente no cambian.
- La eliminación de sitios en Host administrado completa la limpieza de su identidad de acceso a través del broker; si alguna etapa falla, la página de Sitios muestra la causa en vez de parecer que el botón no hizo nada. Los archivos del sitio se conservan como antes.
- En Host administrado, el alta de sitios prepara primero el hogar Unix de la cuenta y `public_html` con el usuario correcto, sin cambiar recursivamente archivos del cliente. iKode ya no usa un sandbox local cuando falta el hogar real y comunica el problema de permisos al listar carpetas.
- iKode incorpora acciones visibles para selección múltiple, menú contextual según archivo/carpeta/espacio vacío, copiar o mover con pegar, ZIP de hasta 100 elementos de entrada y papelera recuperable por ámbito. La sincronización de permisos recursiva se limita a los árboles copiados o restaurados; la consola de Host administrado permanece desactivada hasta disponer de un agente aislado.
- Host administrado consulta motores habilitados mediante el broker y no ofrece instalar paquetes globales; Apache usa el puerto interno asignado a su propia instancia. Host independiente conserva la instalación local de motores.
### Cambiado

- El dominio de acceso continúa configurándose dentro de Host tanto en instalaciones independientes como administradas; en modo VPS la solicitud firmada coordina Nginx y SSL con el plano de control sin exponer privilegios al cliente.
- Dominios aparcados enlaza directamente con Seguridad → SSL y explica que debe reemitirse el certificado del sitio destino; la pantalla SSL enumera los alias incluidos en cada certificado y la confirmación de emisión informa todos los nombres protegidos.
- La instalación standalone crea y protege SQLite antes de ejecutar migraciones, valida PHP 8.3+ y sus extensiones, fija `.env` a `root:www-data` 0640 y sólo anuncia éxito después de comprobar CLI, sudoers, Laravel, Nginx/PHP-FPM, MariaDB, correo, firewall SMTP, scheduler, renovación SSL, WordPress, phpMyAdmin/Roundcube y la respuesta HTTP del login.
- Dominios aparcados se administra desde el dominio principal para toda su familia y permite elegir como destino el entorno independiente de cualquier subdominio; la tabla identifica qué sitio, runtime y archivos atienden cada alias.
- La sincronización diaria de SSL inspecciona los certificados mediante el helper privilegiado, diferencia ausencia, formato inválido y expiración de un fallo transitorio del broker/sudo, conserva el último estado conocido ante errores de lectura y recupera automáticamente registros que habían quedado en `error`.
- La terminal web reconoce `npm start`, `npm run start/serve/production` y entradas Node convencionales como solicitudes de arranque: prepara el proyecto y levanta la unidad systemd administrada del sitio en vez de dejar un proceso atado a la sesión. Los demás comandos npm/node conservan su comportamiento nativo.
- Los subdominios se administran ahora dentro del dominio principal: el alta sólo solicita la etiqueta y XPanel asigna la raíz; cada hijo dispone de una ruta contextual para configurar PHP, Node.js o publicación estática sin aparecer como sitio independiente en la cabecera. SSL y archivos continúan centralizados por familia, y la vista compacta recupera desplazamiento vertical.
- Correo saliente protegido por cuenta: cada buzón tiene límites configurables de destinatarios por hora y día, aplicados por un policy service local de Postfix sobre la identidad SASL. Las webs alojadas ya no pueden evadirlos mediante `sendmail` ni SMTP externo directo; nftables reserva esa salida a Postfix y la instalación o actualización despliega todo automáticamente.
- El builder de XFlow utiliza ahora un lienzo navegable sin barras de desplazamiento, con paneo, zoom, ajuste automático, paneles laterales plegables y conectores visibles. Las condiciones disponen de salidas Verdadero/Falso, las líneas incluyen contraste y flechas, y las instrucciones aparecen como avisos temporales; también traduce sus estados y oculta campos de programación que no aplican a la frecuencia elegida.
- Las vistas de SSH, PHP, Cron, Git, IP, phpMyAdmin, backups, FTP, errores, dominios, malware, SSL y analítica comparten ahora una composición compacta: indicadores horizontales, campos cortos con ancho proporcional y acciones alineadas al final del formulario.
- Avanzado agrupa listado de carpetas, protección Hotlink y purga de caché en una única vista «Configuración web»; las rutas de lectura anteriores redirigen a la nueva sección para conservar compatibilidad.
- Dashboard y resumen del servidor actualizan CPU, RAM, red, procesos e I/O sin recargar. Standalone y VM leen su propio sistema; una instancia VPS queda confinada a su slice cgroups v2 y avisa explícitamente si esa fuente no está disponible.
- Uso de recursos agrega el dominio principal y sus subdominios, recibe nuevas muestras automáticamente y ofrece desglose por sitio sin confundir estadísticas observadas con límites comerciales de la cuenta.
- El gestor de archivos del dominio principal presenta su familia como carpetas hermanas con nombres completos —principal y subdominios— y excluye dominios no asociados. Las raíces físicas también son ahora hermanas por FQDN; la actualización migra el formato anidado anterior y una carpeta de proyecto llamada `subdomains` vuelve a ser contenido normal. iKode prepara automáticamente el ACL de cada raíz al entrar y repara de forma puntual el directorio de una operación si perdió acceso.
- iKode incorpora selección múltiple tipo explorador mediante casillas, `Ctrl/Cmd`, `Shift`, `Ctrl/Cmd+A` y marco de arrastre; un clic selecciona, doble clic abre y la eliminación conjunta confirma una sola vez, muestra progreso y conserva seleccionados únicamente los elementos que fallen.
- La sincronización de raíces se autorrepara si la base de datos ya apunta al FQDN plano pero los archivos continúan en el árbol anidado heredado. También reemplaza de forma segura una raíz plana vacía creada durante un intento anterior, pero detiene la migración si el destino contiene datos.
- Las instalaciones que llegaron a mostrar dominios desde el sandbox local `storage/app/sites` o conservan raíces bajo una identidad de cuenta anterior recuperan ese contenido hacia su FQDN actual durante la actualización. iKode ya no disfraza una raíz física ausente: la marca como pendiente de sincronización. La terminal del dominio principal abre una carpeta `/family` con el dominio y sus subdominios como hermanos, montados explícitamente dentro de su cárcel y sin exponer otros dominios de la cuenta.
- La sincronización prepara primero los pools PHP-FPM y servicios Node.js de todos los sitios y recién después valida o reinicia runtimes. Así, un `chdir` o `WorkingDirectory` heredado de la antigua carpeta `subdomains` no puede detener la actualización antes de que los demás dominios reciban su nueva raíz plana.
- La reconstrucción de SSH/SFTP/terminal ya no intenta cambiar con `usermod -d` el home de una identidad que mantiene procesos web activos. La cárcel monta de forma compatible cualquier home heredado y el perfil entra inmediatamente al workspace canónico, sin detener PHP-FPM, Node.js ni sesiones abiertas. PHP-FPM, Node.js y la terminal reciben también un `HOME` explícito con la raíz FQDN vigente, evitando escrituras en la antigua carpeta `subdomains`.
- Seguridad → SSL del dominio principal centraliza ahora el estado y las acciones de todos sus subdominios, permite activar pendientes o reemitirlos en conjunto y redirige allí cualquier acceso desde la ficha de un subdominio.
- Los buzones Maildir conservan a `vmail` como propietario pero usan setgid y ACL heredables para el usuario de la cuenta y el panel; la actualización repara árboles existentes y el explorador devuelve un diagnóstico útil si una carpeta no puede leerse. En la terminal, estado y reconexión forman ahora un bloque compacto alineado al extremo derecho.
- La reparación manual de propietarios desaparece del panel: el gestor sincroniza automáticamente propietario, permisos y ACL únicamente sobre cada archivo o carpeta que crea, guarda, sube o renombra, y hace una revisión completa sólo después de descomprimir. El Maildir real migra a `mail/<dominio>/<cuenta>`, los registros públicos a `logs/<dominio>`, y los certificados públicos emitidos a `ssl/certs/<dominio>` sin exponer claves privadas.
- El estado y la reconexión de cada terminal se integran en su propia fila lateral, con truncado legible en paneles estrechos; se elimina la barra duplicada sobre la consola.
- La instalación y la actualización normalizan Node.js y npm en `/usr/local/bin` aunque Ubuntu los haya instalado en `/usr/bin`; los fallos al preparar o guardar un runtime vuelven al formulario con diagnóstico en lugar de responder con un error 500 genérico.
- Los formularios para crear y editar sitios ahora tienen desplazamiento propio, una cabecera informativa y secciones de configuración condicionadas por runtime; Node.js ya no muestra controles de PHP y fija Nginx como proxy.
- El modo de MicroVM administrada pasa de la identidad heredada `core` a `vm`, incluidas las variables `XPANEL_VM_*`, el contexto del servidor, las vistas y las validaciones SSL.

### Añadido

- Inicio de sesión desde XPanel VPS mediante token SSO HMAC de un solo uso, limitado a la instancia y a un usuario local existente, compatible con releases Host independientes.

- XFlow, constructor visual de automatizaciones disponible tanto para la cuenta completa como dentro de cada sitio. Incluye disparadores manuales, programados, eventos y webhooks privados; condiciones, ramas, reintentos, trazabilidad por nodo y acciones nativas para backups, Git, caché, reinicio, malware, SSL y notificaciones, sin ejecución arbitraria de shell.
- Perfiles PHP-FPM aislados y reutilizables por versión: cada sitio puede heredar el runtime global o elegir exactamente sus extensiones, sin imponer esa selección a otros sitios que usan la misma versión de PHP. Configuración PHP concentra creación, asignación, instalación y edición en una sola vista compacta.
- Servicios systemd independientes para perfiles PHP, limpieza segura al retirar un perfil y compatibilidad con la slice cgroups de una instancia VPS. OpenLiteSpeed conserva LSAPI y declara explícitamente que esta modalidad requiere Nginx o Apache.
- Chat de agentes contenido por completo en el panel derecho de Ikode, con pestañas para conexiones cifradas de Codex/OpenAI y Claude/Anthropic, varios chats por agente, historial y ajustes internos. Cada conversación permanece separada por cuenta o sitio y el contexto se limita en el servidor; secretos, correo, SSL y dependencias voluminosas quedan fuera.
- Hogar Unix de alojamiento en `/home/<cuenta>` con estructura `public_html`, correo, logs, SSL, temporales y metadatos auxiliares `.xpanel`; el administrador general queda confinado a toda la cuenta y el administrador por dominio a un único proyecto.
- Terminal general de la cuenta, independiente de las terminales aisladas por sitio.

- Contrato de ejecución administrada por XPanel VPS para colocar pools PHP-FPM y servicios Node.js dentro de la slice systemd/cgroups de su instancia.

- Hosting de aplicaciones Node.js 22 LTS mediante servicios systemd por sitio, usuario Unix aislado, puerto loopback reservado, proxy Nginx y WebSockets; los comandos de inicio se limitan a formas seguras de `npm` y `node`.
- Modos declarativos para aplicaciones multi-tenant por ruta, wildcard de subdominios, dominios personalizados o modo híbrido.
- Certificados wildcard Let's Encrypt por DNS-01 usando la conexión Cloudflare cifrada del sitio.

- Buscador global funcional con resultados de sitios, subdominios, dominios, correo, bases de datos, equipo, ajustes y módulos; respeta permisos y admite navegación completa con teclado mediante `Ctrl/Cmd + K`.
- Chat interno del equipo en la cabecera, con conversaciones directas, grupos de varios miembros, mensajes persistentes, lectura independiente por conversación e indicador total de pendientes.
- Notificaciones persistentes para acciones administrativas importantes, fallos de backups programados y errores de certificados SSL, con estado leído/no leído.

- Configuración protegida de `PAGESPEED_API_KEY` desde la propia vista PageSpeed: la clave entra al helper por stdin, permanece oculta, actualiza la caché de configuración y restaura `.env` si la activación falla.
- Medición real por sitio con muestras cada cinco minutos: archivos e inodos del `document_root`, tamaño de sus bases MariaDB, CPU/RAM/procesos e I/O de su identidad Unix, además de solicitudes y transferencia de su access log. La vista conserva 31 días de historial y distingue estas métricas observadas de los límites globales que administra VM.
- Subcarpeta pública opcional por sitio (`public_path`, ej. `public` para Laravel): la raíz del proyecto sigue siendo el límite del gestor de archivos, SSH/SFTP y la terminal real, mientras nginx/Apache/OpenLiteSpeed, el pool PHP-FPM, el desafío ACME de Certbot y las páginas de error personalizadas sirven únicamente desde esa subcarpeta cuando está configurada.
- IP dedicada opcional por dominio de correo (al estilo del `mailips` de cPanel/Exim, adaptado a Postfix): además de la IP/hostname compartidos del servidor, se puede dar de alta una IP ya asignada al servidor con su propio PTR/HELO y asignarla a uno o varios dominios desde "Correos" — Postfix enruta el correo saliente de esos dominios por esa IP mediante `sender_dependent_default_transport_maps`, sin afectar a los dominios que siguen en modo compartido. La guía de registros DNS por dominio ahora refleja la IP/PTR dedicada cuando aplica.
- Recuperación local de la contraseña del propietario mediante `php artisan xpanel:admin-password --generate`.
- Backups manuales y programados de archivos y bases MariaDB, con retención, descarga y restauración protegida por un punto de seguridad previo.
- Registro de actividad por sitio sin almacenar contraseñas ni contenido de formularios.
- Límites PHP por sitio para PHP-FPM y OpenLiteSpeed, junto con una vista segura de información del runtime.
- Tareas Cron administradas por sitio, instaladas en `/etc/cron.d` con usuario de servicio sin privilegios root y log independiente.
- Reinicio controlado de los servicios asociados a un sitio desde su panel.
- Dominios aparcados compartidos entre los tres motores, incluidos como nombres SAN al reemitir certificados locales.
- Redirecciones exactas o por prefijo en el gateway público y páginas HTML propias para errores 403/404/500/502/503.
- Reparación confinada de propietarios y permisos del document root, sin seguir symlinks ni cruzar sistemas de archivos.
- Analítica reciente sin tracking, calculada desde un log público separado por sitio y leído de forma confinada.
- Purga segura de cachés conocidas, listado de carpetas configurable, protección Hotlink y reglas IP/CIDR en el gateway.
- Despliegues manuales desde repositorios Git HTTPS públicos y autenticación Basic para directorios seleccionados.
- phpMyAdmin con autenticación por cookies, root bloqueado y servidor MariaDB fijo en loopback.
- Acceso MariaDB remoto por base e IPv4 exacta, con identidades limitadas y allowlist nftables persistente.
- Identidad Unix estable por sitio aplicada a PHP-FPM, Cron, Git, restauraciones, ACME y reparación de propietarios.
- SFTP confinado por sitio, FTPS opcional con TLS y SSH por llaves públicas sin forwarding.
- Escaneos ClamAV con historial de hallazgos y cuarentena recuperable fuera del document root.
- Instalación WordPress mediante WP-CLI verificado, base exclusiva, backup previo y rollback ante fallos.
- Migración ZIP/TAR.GZ y SQL.GZ con límites anti-bomba, base nueva, historial y adaptación automática de WordPress.
- PageSpeed Insights móvil/escritorio e historial de diagnóstico técnico del sitio con pruebas locales reales.
- Editor DNS Cloudflare para A/AAAA/CNAME/MX/TXT y control CDN con proxy y purga de caché.
- XMail funcional junto a Roundcube: autenticación propia por buzón, carpetas, lectura, envío SMTP autenticado, adjuntos y acciones IMAP.

### Cambiado

- Los sitios Node.js preparan automáticamente sus dependencias como el usuario Unix aislado (`npm ci` con lockfile, `npm install` sin él), ejecutan el script `build` cuando existe y evitan reinstalar o recompilar proyectos sin cambios antes de reiniciar su unidad systemd.
- iKode elimina la terminal simulada y la pestaña duplicada «Terminal real»: el diseño original de sesiones aloja ahora directamente terminales xterm.js conectadas a shells Linux con PTY. El agente Go permanece sólo como transporte sin privilegios y no interpreta comandos.
- El actualizador conserva `/var/lib/xpanel-host` como un namespace atravesable (`0755`) y restringe sólo su subcarpeta `backups`; esto permite que el usuario aislado de la terminal lea su llave privada sin exponer los respaldos.
- La sincronización migra las raíces de dominios principales desde `/var/www` o `/srv/www` al hogar real de la cuenta y procesa primero todos los movimientos antes de regenerar servicios.
- Dominios y subdominios viven como raíces independientes `public_html/<fqdn>`; la sincronización migra tanto raíces externas heredadas como el formato anidado anterior.

- Se retiró por completo el Builder visual abandonado —accesos global y por sitio, ruta y vistas— para no presentar módulos que ya no forman parte del producto.

- Los selectores activos de sitio y subdominio eliminan iconos redundantes para ganar espacio; el desplegable de sitios incorpora un switch persistente que muestra u oculta el selector independiente de subdominios de la cabecera.
- El ancho del sidebar se declara como una variable CSS inline real, por lo que sus consumidores de ancho y margen heredan `310px` sin depender de que Tailwind haya generado una utilidad arbitraria específica.
- El historial global de CPU, RAM, solicitudes HTTP, transferencia e I/O vive ahora en «Resumen del servidor»; «Uso de recursos» queda enfocado en la huella real del sitio, con indicadores circulares de disco e inodos y sus métricas propias.
- El inicio muestra KPIs, recursos, sitios y actividad real del servidor; correo y XMail tienen una jerarquía visual más clara, ajustes comparte el contenedor principal y la cabecera permite navegar sitios y subdominios por separado.
- Los indicadores pequeños de las páginas internas de un sitio se agrupan en franjas compactas junto a su encabezado, aprovechando mejor el espacio disponible con el menú secundario abierto.
- PageSpeed presenta los resultados Lighthouse con puntuaciones, métricas, oportunidades e historial mejor jerarquizados; Uso de recursos muestra disco, memoria, carga de CPU y entorno mediante lecturas reales del servidor, sin gráficas históricas simuladas.

### Corregido

- La barra de pestañas de iKode ya no se oculta al abrir imágenes, documentos o formatos sin vista previa; sólo se oculta el cuerpo de Monaco y el panel de previsualización comienza debajo de la pestaña activa.
- El API del gestor detecta texto por contenido además de la extensión, por lo que `.env`, `.env.local` y otros nombres compuestos llegan explícitamente como editables.
- Las actualizaciones de instalaciones anteriores crean el hogar Unix y las carpetas de la cuenta, reparan llaves privadas inválidas del agente, regeneran su llave pública y resincronizan el acceso de la cuenta y de cada sitio.
- Restaurar el diseño de iKode ya no abre automáticamente la terminal SSH varias veces mientras carga Monaco, evitando consumir capacidades de un solo uso y alcanzar el limitador.
- iKode reconoce `.env.local` y variantes `.env.*` como texto editable, dibuja la pestaña antes de leer el archivo y respeta el fondo del tema claro en las previsualizaciones.
- La terminal real no intenta crear tokens durante el desarrollo visual sin servicios Linux, limita los reintentos desde la interfaz y el agente acepta las identidades Unix de cuenta `xpa*` y de instancia `xhi*` además de los usuarios por sitio.
- El gestor general deriva de forma segura su usuario y hogar cuando una caché de configuración anterior todavía no contiene las nuevas claves de cuenta.

- `xpanel update` y todos los procesos del servidor fijan el directorio accesible del proyecto antes de ejecutar helpers; iniciar la actualización desde `/root` ya no provoca `proc_open(): posix_spawn() failed: Permission denied` al cambiar a `www-data`.

- PageSpeed ya no reintenta respuestas 429 ni muestra el error JSON de Google: diferencia entre cuota pública agotada, cuota propia agotada y una clave rechazada; la vista informa además qué tipo de cuota está utilizando.
- Las operaciones de sitios y SSL ya no interrumpen su propia respuesta HTTP al recargar PHP-FPM; la recarga se ejecuta de forma diferida.
- La sincronización de sitios repara dominios principales ausentes en el portafolio de Dominios.
- El editor iKode puede crear, guardar, mover y subir archivos mediante ACL confinadas al document root de cada sitio.
- WordPress verifica el núcleo oficial antes de configurarlo, funciona sin terminal interactivo e instala después el idioma seleccionado.
- Las vistas de Ajustes comparten navegación y estructura visual.
- iKode crea archivos vacíos mediante su operación dedicada y respeta la carpeta actual tanto desde la barra como desde el menú contextual.
- Los hosts HTTPS sin certificado propio se rechazan y nunca heredan el contenido ni el certificado del primer sitio de Nginx.
- Los subdominios usan raíces independientes por FQDN; la sincronización migra el formato anterior anidado sin sobrescribir destinos.
- Un fallo auxiliar de instalación de la CLI ya no impide mostrar la URL y el estado final del panel.
- El helper privilegiado se versiona como ejecutable para que el instalador no ensucie el árbol Git ni bloquee `git pull`/`xpanel update`.
- Primera instalación completamente no interactiva por `IP:80`, sin solicitar dominio/correo ni intentar certificados del panel o webmail.
- Terminal real por sitio en iKode (`Avanzado → Acceso SSH → Terminal real desde el navegador`), opcional y apagada por defecto (`XPANEL_TERMINAL_ENABLED`). Un agente Go sin privilegios de root (`xpanel-terminal-agent`) hace de puente entre un token opaco de un solo uso y una sesión SSH real; una orden forzada de sshd consume el token en Laravel y verifica la identidad Unix antes de abrir la shell, por lo que ni la llave de servicio ni el agente pueden autorizar otro sitio por sí solos.
- La terminal real (SSH por llave propia o terminal web) queda enjaulada con `ChrootDirectory` de sshd: cada sesión solo alcanza el document root propio de ese sitio o subdominio — nada de ningún otro sitio del servidor es visible ni accesible desde ahí, cada identidad Unix queda completamente independiente. Los binarios del sistema montados dentro de la jaula quedan de solo lectura, y el prompt muestra el dominio en vez del usuario críptico del sistema.
- `xpanel update` recompila y reinicia el agente de terminal de forma atómica, migra las instalaciones antiguas sin conservar la clave HMAC compartida y vuelve a aplicar las restricciones SSH de cada sitio.
- Las IP dedicadas de correo se limitan a IPv4 realmente asignadas al servidor. Los cambios de Postfix respaldan y restauran `main.cf`, `master.cf` y los mapas si la validación o recarga falla; al eliminar un dominio también se retira su transporte saliente.

### Corregido

- El gestor de archivos (iKode) admite subidas hasta 2GB, igual que "Migrar sitio web", en vez de un tope artificial de 20MB — Nginx y PHP-FPM del panel ya estaban configurados para esa capacidad.
- Extraer un ZIP ahora pregunta antes de reemplazar archivos existentes con el mismo nombre, en vez de sobrescribirlos en silencio.
- Los errores de validación de rutas AJAX (gestor de archivos y otras) devolvían una página HTML en vez de JSON porque la detección de "el cliente quiere JSON" comparaba contra rutas `api/*` que no existen en esta app; ahora usa `wantsJson()`.
- El script que desmonta la jaula de la terminal ya no usa `findmnt -R --target`: cuando la carpeta de la jaula no es en sí misma un punto de montaje (nunca lo es), esa combinación resuelve al montaje raíz `/` y lista *todo* el árbol de montajes del sistema como si fueran parte de la jaula, incluido `/proc`. Ahora se filtra por coincidencia literal de prefijo en Bash, que no puede expandirse más allá de la ruta de la jaula.
- Reactivar la jaula de un sitio (por ejemplo tras cambiar su document root) ya no falla si un intento anterior quedó a medio montar: systemd solo ejecuta `ExecStop` al detener una unidad activa, nunca como limpieza automática de un `ExecStart` fallido, así que los montajes huérfanos se desmontan explícitamente con el mismo script ya reforzado antes de cada (re)inicio.
- Eliminar un archivo o carpeta desde el gestor de archivos ya no reporta éxito cuando el borrado falla en el sistema de archivos; ahora la operación devuelve un error explícito en vez de dejar el elemento en su sitio en silencio.
- El script que desmonta la jaula ya no enumera montajes con `findmnt`: en un servidor cuya tabla de montajes creció mucho (por ejemplo tras varios intentos de montaje fallidos que apilan bind mounts sobre el mismo destino, algo que `mount --bind` permite sin error), la resolución de cada entrada que hace `findmnt` puede tardar minutos y saturar los workers de PHP-FPM del panel en cada sincronización. Ahora se lee directamente `/proc/self/mountinfo`, sin pasar por `findmnt`.
- Dovecot rechazaba la sesión IMAP justo después de un login válido ("Plugin quota must be loaded also") porque el bloque `protocol imap` cargaba `imap_quota` sin el plugin base `quota` en el mismo protocolo; XMail interpretaba ese corte de conexión como credenciales incorrectas. Ahora `protocol imap` carga ambos plugins.
- XMail ya no usa STARTTLS (puerto 143) para conectarse a Dovecot: la librería IMAP de PHP corta la conexión durante el handshake STARTTLS con cierta frecuencia (un problema conocido de esa librería), reportando el corte como credenciales incorrectas. Ahora usa SSL directo (puerto 993), mucho más estable con esa librería.
- El instalador de phpMyAdmin angostaba `/etc/xpanel-host` a `root:www-data 0750` cada vez que se ejecutaba, un directorio compartido que otros servicios (la autenticación por `passwd-file` de Dovecot, entre otros) necesitan poder atravesar como sus propios usuarios sin privilegios. Rompía por completo el login de correo (Roundcube y XMail) hasta corregirlo a mano. Ahora solo se restringe el archivo del secreto de phpMyAdmin, no el directorio compartido.
- Instalación obligatoria y comprobación de la CLI global durante el despliegue de Host.
- Instalación inicial con sólo el dominio del panel; el correo ACME y el DNS de webmail quedan opcionales y no bloquean el proceso.
- Inicio de OpenDKIM en Ubuntu y Debian mediante un PID y directorio de ejecución compatibles con su unidad systemd.
- Validación temprana del correo ACME para impedir instalaciones con valores de ejemplo sin reemplazar.
- Navegación del menú de Sitios hacia las pantallas funcionales de archivos, backups, bases, actividad, PHP y Cron.
- Estados dinámicos de SSL y backups en el resumen; las acciones aún no implementadas ya no se presentan como enlaces activos.
- Conservación del estado SSL activo cuando una reemisión falla y soporte de certificados para sitios OpenLiteSpeed.
- Bloqueo de eliminación directa de dominios vinculados para evitar vhosts, alias o certificados inconsistentes.

### Seguridad

- Confinamiento del gestor de archivos al espacio administrado.
- Validación de acciones privilegiadas y backends internos limitados a loopback.
- Cada terminal SSH utiliza la identidad Unix exclusiva del sitio, llaves públicas y forwarding desactivado.
- MySQL remoto rechaza comodines, CIDR y hostnames; las contraseñas viajan por entrada estándar y no se persisten en Host.
- Las contraseñas SFTP/FTPS no se guardan y SSH interactivo rechaza autenticación por contraseña.
- La cuarentena de malware sólo acepta hallazgos persistidos, vuelve a validar su ruta real y no sigue symlinks.
- XMail usa una cookie restringida a `/xmail`, cifra la credencial temporal, limita intentos por IP y buzón y nunca hereda la sesión administrativa.
- XMail usa una cookie restringida a `/xmail`, cifra la credencial temporal, limita intentos por IP y buzón y nunca hereda la sesión administrativa.
- Las contraseñas del instalador WordPress se entregan por entrada estándar y no se persisten en Host ni aparecen en argumentos de procesos.
- Los importadores rechazan rutas externas, enlaces y tipos especiales; el SQL usa una identidad limitada y las cargas temporales se eliminan al finalizar.
- Los tokens DNS se verifican, cifran con `APP_KEY`, se ocultan del modelo y no permiten operar fuera del dominio del sitio.

## [0.1.0-alpha.1] - Hito inicial retrospectivo

### Añadido

- Instalación sin variables de entorno, acceso inicial por `IP:80`, propietario automático y resumen de credenciales.
- Ajustes para verificar y cambiar el dominio del panel, volver al acceso por IP e instalar SSL posteriormente.
- Gestión de sitios PHP y estáticos, subdominios y raíces aisladas; Nginx como motor inicial y Apache/OpenLiteSpeed opcionales.
- Certificados Let's Encrypt, bases MariaDB, gestor de archivos y correo con Postfix, Dovecot, OpenDKIM y Roundcube.
- Propietarios, colaboradores, roles, permisos, instalador, actualizador y operación mediante XPanel CLI.

[Sin publicar]: https://github.com/xpanel-sh/xpanel-host/commits/main
