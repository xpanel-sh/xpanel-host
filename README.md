<h1 align="center">XPanel Host</h1>

<p align="center">
  Panel de hosting libre y autohospedable para administrar sitios, dominios, SSL,<br>
  bases de datos, archivos y correo desde tu propio servidor Linux.
</p>

<p align="center">
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-Apache--2.0-blue" alt="Licencia Apache-2.0"></a>
  <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4" alt="PHP 8.3 o posterior">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20" alt="Laravel 13">
  <img src="https://img.shields.io/badge/status-desarrollo_activo-f59e0b" alt="Estado: desarrollo activo">
</p>

<p align="center">
  <a href="#inicio-rápido">Inicio rápido</a> ·
  <a href="#capacidades">Capacidades</a> ·
  <a href="#correo">Correo</a> ·
  <a href="#actualizaciones">Actualizaciones</a> ·
  <a href="CONTRIBUTING.md">Contribuir</a> ·
  <a href="SECURITY.md">Seguridad</a>
</p>

---

> [!WARNING]
> XPanel Host está en desarrollo activo y todavía no tiene una versión estable. Pruébalo primero en un VDS limpio y conserva respaldos externos antes de utilizarlo con datos importantes.

## Qué es XPanel Host

XPanel Host funciona de manera independiente en un VPS, VDS o servidor dedicado. También puede ejecutarse dentro de una MicroVM creada por [XPanel VM](https://github.com/xpanel-sh/xpanel-vm) o como una instancia aislada administrada por XPanel VPS.

Host no vende planes ni crea revendedores. Cada instalación pertenece a un propietario, que puede invitar colaboradores y utilizar los recursos del servidor, los asignados a su cuenta por XPanel VPS o los disponibles dentro de una MicroVM.

```text
Servidor Linux o MicroVM
        │
        ├── Nginx público :80/:443
        ├── PHP-FPM / Node.js systemd / Apache / OpenLiteSpeed
        ├── MariaDB
        ├── Postfix + Dovecot + OpenDKIM
        ├── Roundcube + XMail
        └── XPanel Host + xpanel CLI
```

## Capacidades

| Área | Incluido actualmente |
| --- | --- |
| **Sitios** | PHP, Node.js y estáticos, document root aislado, subdominios, dominios aparcados, redirecciones y páginas de error |
| **Motores web** | Nginx inicial; Apache y OpenLiteSpeed instalables bajo demanda |
| **SSL** | Let's Encrypt con Certbot, SAN por HTTP-01 y wildcard DNS-01 mediante Cloudflare |
| **Bases de datos** | MariaDB, PostgreSQL y MongoDB aislados por sitio, Adminer y accesos remotos limitados por IPv4 |
| **Correo** | Postfix, Dovecot, Maildir, Roundcube y XMail, SPF, DKIM, DMARC y verificación DNS |
| **Archivos** | Gestor general confinado al hogar de la cuenta y gestor independiente confinado por dominio |
| **Backups** | Copias manuales o programadas, retención, descarga y restauración segura de archivos y bases |
| **PHP y tareas** | Límites y perfiles PHP-FPM por sitio, selección aislada de extensiones y tareas Cron administradas sin ejecución como root |
| **Tráfico y seguridad** | Analítica desde logs, caché, listado de carpetas, protección Hotlink y reglas IPv4/IPv6 por sitio |
| **Acceso y equipo** | Propietario, roles, permisos, chat interno, notificaciones persistentes, SFTP confinado, FTPS opcional y SSH por llaves |
| **Automatización** | XFlow visual global o por sitio, disparadores manuales, programados, por eventos y webhooks, condiciones, historial y acciones seguras |
| **Operación** | Instalador idempotente, CLI compartida, actualizaciones y smoke tests |
| **Despliegue** | Standalone, MicroVM administrada por VM o instancia aislada administrada por VPS |

## Métricas y límites

El dashboard consulta CPU, RAM, procesos, red e I/O sin recargar la página. La fuente cambia con el despliegue, pero Host conserva la misma interfaz y continúa funcionando de forma autónoma:

| Modo | Fuente y alcance |
| --- | --- |
| **Standalone** | `/proc`, memoria y filesystem del servidor donde está instalado Host |
| **Instancia VPS** | cgroups v2 de `xpanel-instance-<uuid>.slice`; nunca presenta CPU o RAM de otra cuenta como consumo propio |
| **MicroVM** | `/proc` y filesystem vistos desde el sistema operativo invitado |

Las métricas por dominio y subdominio se recopilan cada cinco minutos y la interfaz recibe las muestras nuevas automáticamente. Los límites duros pertenecen a la cuenta de hosting o a la MicroVM; el desglose por web es observabilidad para localizar consumo. En una instancia VPS, RAM, CPU y procesos ya se leen desde la slice; disco e inodos se muestran frente al plan mientras se completa la aplicación de cuotas nativas XFS/ext4.

## Modo de instancia XPanel VPS

XPanel VPS reutiliza releases inmutables de este repositorio en vez de mantener una copia modificada por cliente. En modo `vps-instance`, el plano de control inyecta `XPANEL_INSTANCE_ID` y `XPANEL_INSTANCE_ROOT`; Host mueve allí storage, SQLite, sesiones y sus cachés compiladas. Cada instancia recibe además un usuario Unix, pool PHP-FPM, socket, dominio y `APP_KEY` distintos.

Este modo no se instala ejecutando `install.sh` dentro de cada cuenta. Lo aprovisiona XPanel VPS. Aunque Host mantiene activado su flujo de cambios, `ServerCommandRunner` intercepta las llamadas al helper y las envía firmadas al broker central: el proceso del cliente nunca recibe sudo. El broker autoriza sitios, runtimes Node, puertos internos, certificados y bases de datos con validación de pertenencia. Los puertos y dominios —incluidos wildcard— se reservan globalmente para impedir cruces entre instancias. VPS inyecta además la slice systemd y el destino PHP-FPM administrado: los pools PHP usan el master independiente de la instancia y las unidades Node.js reciben `Slice=`. Las operaciones globales, como correo, permanecen bloqueadas hasta contar con agregación multi-instancia.

El propietario entra desde la cuenta central de XPanel VPS mediante un token SSO HMAC de un solo uso y duración corta. Host valida firma, instancia, vencimiento y repetición antes de abrir la sesión de un usuario local ya existente; no comparte cookies, sesiones ni bases de datos con Cloud. Por eso distintas cuentas pueden continuar fijadas a releases diferentes de Host.

## Servidor recomendado

Para la primera instalación se recomienda un VDS limpio con:

- Ubuntu Server 24.04 o posterior, o Debian 13 o posterior. Versiones anteriores sólo son válidas si ya proporcionan PHP 8.3+ con FPM y las extensiones requeridas.
- Acceso `root` o `sudo`.
- Una IP pública.
- Al menos 2 GB de RAM; utiliza más memoria si activas Apache, OpenLiteSpeed o varias cuentas PHP.
- Puertos 22, 80 y 443 permitidos.
- Puertos 25, 587 y 993 si utilizarás correo.
- El puerto HTTP 80 permitido para el acceso inicial por IP y la verificación posterior del dominio.

No publiques los puertos internos 8082, 8083, 7080 u 8088. Host limita los backends opcionales a loopback.

## Inicio rápido

Conéctate a un VDS limpio y ejecuta:

```bash
ssh root@IP_DEL_SERVIDOR
git clone https://github.com/xpanel-sh/xpanel-host.git /opt/xpanel-host
cd /opt/xpanel-host
bash install.sh
```

El instalador no hace preguntas: configura el acceso inicial por `IP:80`, instala dependencias, servicios, migraciones y la CLI global, crea el primer administrador y muestra la URL, correo y contraseña al finalizar. No solicita dominio, Gmail, correo ACME, SSL ni variables `XPANEL_*`.

Antes de mostrar esas credenciales ejecuta una verificación física del servidor. Si SQLite, sudoers, Laravel, Nginx, PHP-FPM, MariaDB, correo, protección SMTP, cron, renovación SSL, CLI o la página de acceso no están operativos, el proceso se detiene con el componente exacto que debe corregirse y puede ejecutarse nuevamente sin destruir datos. La terminal web permanece desactivada en una instalación predeterminada; para incluirla desde el primer arranque usa `XPANEL_TERMINAL_ENABLED=true bash install.sh`.

### Acceso inicial y dominio del panel

Antes de ejecutar este comando, crea el registro DNS:

```text
example.com A IP_DEL_SERVIDOR
```

El panel queda disponible inmediatamente en:

```text
http://IP_DEL_SERVIDOR:80/login
```

Después entra en **Ajustes → Acceso al panel**, escribe el dominio o subdominio, verifica su registro A y aplica el cambio. Host redirige a la nueva dirección; desde la misma pantalla puedes instalar el certificado SSL. El DNS y SSL de correo siguen siendo posteriores e independientes.

## Primer acceso

El instalador crea automáticamente el primer propietario y muestra sus credenciales una sola vez. Guárdalas antes de cerrar la terminal. La ruta `/setup` queda bloqueada y el acceso normal continúa por `/login`.

Si la terminal se cerró antes de mostrar las credenciales, genera una contraseña nueva como `root`:

```bash
cd /opt/xpanel-host
php artisan xpanel:admin-password --generate
```

## Primer sitio

1. Apunta el registro `A` del dominio a la IP del servidor.
2. Entra en **Websites → Nuevo sitio**.
3. Escribe el dominio, tipo de sitio, versión PHP y document root.
4. Elige uno de los motores instalados.
5. Crea el sitio y copia los archivos al document root o usa el file manager.
6. Abre **Seguridad → SSL** y emite el certificado.
7. Crea una base desde **Bases de datos → Administración** si la aplicación la necesita.
8. Ajusta memoria, subidas, tiempo de ejecución y el perfil de extensiones desde **Avanzado → Configuración PHP**. Los perfiles se comparten sólo cuando tú los asignas expresamente; usar PHP 8.3 en dos sitios no obliga a que ambos carguen las mismas extensiones.
9. Si la aplicación necesita procesos periódicos, créalos desde **Avanzado → Cron Jobs**.

## XFlow: automatizaciones visuales

**XFlow** automatiza operaciones repetibles sin permitir scripts arbitrarios ni entregar privilegios del sistema al navegador. La entrada del menú principal administra los workflows de toda la cuenta; **Sitio → Avanzado → XFlow** muestra únicamente los que están confinados a ese sitio. Un flujo de cuenta puede actuar sobre un sitio elegido o sobre todos, mientras que uno de sitio nunca puede escapar de su dominio asignado.

El builder permite arrastrar nodos, conectarlos y definir ramas de éxito, fallo, verdadero o falso. Incluye:

- Inicio manual, programación cada cinco minutos/hora/día/semana, eventos internos y webhook privado.
- Condiciones por estado del sitio, estado SSL y tipo de aplicación.
- Backups, despliegue Git con backup previo, purga de caché, reinicio, malware, reintento SSL y notificaciones al equipo.
- Reintentos limitados por nodo, prevención de ciclos, exclusión de acciones desconocidas y bloqueo de ejecuciones simultáneas.
- Historial de ejecuciones con estado, duración, intento, salida y error de cada nodo.

El programador existente ejecuta `xpanel:xflow-run` cada minuto. Los webhooks aceptan como máximo 64 KiB, requieren el token opaco de la URL y conservan el mismo aislamiento de alcance que una ejecución manual. Las acciones pasan por los servicios nativos de Host y, cuando la instalación pertenece a XPanel VPS, continúan atravesando su broker privilegiado.

### Cuenta de alojamiento y gestores de archivos

Cada instalación dispone de una cuenta Unix de alojamiento con raíz en `/home/<cuenta>`. El código de XPanel y sus releases permanece en `/opt`; los archivos del cliente nunca se guardan allí.

```text
/home/<cuenta>/
├── .trash/
├── .xpanel/             # metadatos auxiliares, nunca secretos vitales
├── etc/
├── logs/
├── mail/
├── public_ftp/incoming/
├── public_html/
│   ├── example.com/
│   └── blog.example.com/
├── ssl/{certs,csrs}/
└── tmp/
```

Host ofrece dos accesos al mismo motor de archivos, sin selector ambiguo dentro del editor:

- **Administrador general** abre `/home/<cuenta>` y permite trabajar con todo el alojamiento. Las carpetas estructurales no pueden eliminarse ni renombrarse.
- **Administrador del dominio principal** muestra una raíz virtual con una carpeta para el dominio y otra para cada subdominio asociado (`example.com`, `blog.example.com`, etc.); no expone otros dominios de la cuenta. Cada carpeta conserva su raíz e identidad Unix independiente.
- **Administrador de un subdominio** permanece limitado exclusivamente al proyecto de ese subdominio.

Las instalaciones heredadas no dejan `public_html` como una carpeta decorativa: durante `xpanel update`, la sincronización mueve cada raíz conocida `/var/www/<dominio>`, `/srv/www/<dominio>`, el formato anidado anterior, una identidad de cuenta `xpa…` reemplazada o el antiguo sandbox `storage/app/sites/<dominio>` a este árbol, actualiza el registro del sitio y vuelve a generar su virtual host. Solo acepta rutas que coinciden exactamente con el FQDN registrado. Si el destino ya contiene datos, la migración se detiene sin sobrescribirlo para que el administrador resuelva el conflicto.

La terminal general inicia en el hogar completo de la cuenta. La terminal de un dominio principal inicia en `/family`, donde únicamente ese dominio y sus subdominios aparecen como carpetas hermanas; cada carpeta sigue siendo un bind mount de su raíz FQDN real y conserva su identidad Unix. La terminal directa de un subdominio permanece limitada a ese entorno. Directorios propios de productos no instalados —como `.cagefs`, `.softaculous` o `.spamassassin`— no se simulan.

iKode permite selección múltiple por casillas, teclado o arrastre. El menú contextual cambia según el elemento, y la barra de selección ofrece copiar, mover, crear ZIP y enviar a la papelera. La copia y compresión aceptan hasta 100 entradas seleccionadas, 5000 elementos internos y 512 MiB de contenido; rechazan enlaces simbólicos y conflictos de nombre. La papelera se guarda fuera de las raíces públicas en `.trash/ikode`, separa el alcance de cuenta y sitio y permite restaurar o eliminar definitivamente. En modo VPS, las sincronizaciones de propiedad y acceso SSH pasan por el broker firmado, que valida el dominio, usuario y ruta física. VPS instala el agente de la terminal web; Host independiente sigue usando su propio agente opcional.

### Aplicaciones SaaS y Node.js

Al crear o editar un sitio puedes declarar cómo funciona el tenancy de tu propia aplicación: por ruta, subdominio, dominios personalizados o una combinación. Esta opción no crea clientes dentro de tu SaaS; prepara correctamente el hosting para que Laravel, Node.js u otra aplicación implemente su propia lógica tenant.

- **Por ruta** no necesita DNS adicional (`example.com/cliente`).
- **Por subdominio** activa `*.example.com`; crea también un registro DNS wildcard hacia el servidor.
- **Dominios personalizados** se agregan desde **Dominios → Dominios aparcados** y conservan el encabezado `Host` original hacia la aplicación.
- **Node.js** corre como el usuario Unix del sitio en una unidad systemd propia, escucha sólo en un puerto interno reservado y recibe tráfico de Nginx con WebSockets. Al aprovisionar un proyecto con `package.json`, Host usa `npm ci` cuando existe `package-lock.json` (o `npm install` como alternativa), ejecuta `npm run build` si está declarado y conserva marcas de dependencias/build para no repetir trabajo sin cambios.
- En la terminal web, ejecutar `npm start`, `npm run start`, `npm run serve`, `npm run production` o una entrada convencional como `node server.js` no crea un proceso temporal: XPanel identifica el sitio por el directorio actual, registra el comando permitido, prepara dependencias y reinicia su servicio systemd. El resto de npm y Node.js sigue funcionando directamente para instalar, compilar, probar o ejecutar herramientas. La capacidad dura ocho horas y sólo puede administrar el sitio —o familia/cuenta— autorizado para esa terminal.

Para HTTPS wildcard conecta primero Cloudflare desde **Avanzado → Editor DNS**. Host usa DNS-01, pasa el token cifrado al helper sólo por stdin y nunca lo guarda en la unidad systemd ni en los argumentos del broker. Sin esa conexión, el panel bloquea la emisión wildcard con una explicación clara.

### Alias, redirecciones y errores

- **Dominios → Dominios aparcados** añade alias y permite enlazarlos con el entorno del dominio principal o con cualquiera de sus subdominios. El destino seleccionado aporta sus archivos, runtime y configuración. Cada alias necesita su propio registro `A`/`AAAA`; al reemitir el SSL del destino, Certbot lo incorpora a su certificado SAN.
- **Dominios → Redirecciones** crea reglas exactas o por prefijo con códigos 301, 302, 307 o 308. Se aplican en el Nginx público y por ello funcionan con cualquiera de los motores internos.
- **Sitio web → Páginas de error** administra HTML estático para 403, 404, 500, 502 y 503. Los archivos quedan dentro de `.xpanel-errors` y no ejecutan PHP.
- **Avanzado → Corregir propietarios** restaura el usuario/grupo de servicio sin seguir enlaces simbólicos, cruzar montajes ni convertir archivos privados en públicos.
- **Análisis** resume solicitudes, IPs únicas, transferencia, errores y rutas desde las últimas 10 000 entradas del log del gateway, sin insertar rastreadores en las páginas.
- **Avanzado → Caché** limpia únicamente ubicaciones conocidas de Laravel, WordPress y cachés convencionales; no elimina sesiones ni archivos subidos.
- **Avanzado → Protección Hotlink** protege extensiones elegidas y permite referentes adicionales.
- **Avanzado → Administrador de IP** trabaja en modo blocklist o allowlist con IPv4, IPv6 y CIDR. ACME permanece permitido para no romper renovaciones.
- **Avanzado → Git** despliega ramas de repositorios públicos o privados de GitHub, GitLab o Bitbucket. Antes de actualizar archivos crea un backup `pre_deploy`; publica desde una caché privada, rechaza symlinks y conserva archivos locales ausentes de Git, `.env`, ACME, páginas de error y sesiones. Un archivo con la misma ruta en Git sí se actualiza.
- **Avanzado → Directorios protegidos** aplica HTTP Basic antes del backend; las contraseñas se almacenan únicamente como hashes bcrypt legibles por Nginx.

En una MicroVM administrada por VM, cada alias también debe registrarse como dominio de entrada en VM/Traefik. Host configura el servicio interno, pero no modifica automáticamente el enrutamiento del servidor padre.

Cada sitio recibe una identidad Unix estable y distinta. PHP-FPM, Cron, despliegues Git, restauraciones y reparaciones de propiedad utilizan ese usuario; Nginx/Apache reciben acceso mediante el grupo del sitio.

**Archivos → Cuentas FTP** habilita SFTP confinado en un jail cuya carpeta `/site` enlaza únicamente el document root. FTPS explícito es opcional, utiliza vsftpd, una allowlist de usuarios y los puertos 21/40000-40100; FTP anónimo o sin TLS permanece desactivado. La contraseña Linux se entrega al helper por entrada estándar y Host sólo registra cuándo se rotó.

**Avanzado → Acceso SSH** habilita terminal exclusivamente después de registrar una llave Ed25519 o RSA. La terminal no acepta contraseña y bloquea forwarding TCP, X11, túneles y gateway ports. SSH, SFTP y la terminal web permanecen dentro de `ChrootDirectory`; el dominio principal recibe solamente los bind mounts declarados de su familia y ningún dominio ajeno. ACL heredables permiten trabajar en un subdominio desde esa terminal sin quitar acceso a su identidad Unix propia.

La sincronización diaria de SSL no accede directamente a `/etc/letsencrypt` desde Laravel. Solicita al helper privilegiado únicamente estado, emisor y vencimiento —nunca la clave privada—, repara automáticamente estados `error` cuando el certificado sigue vigente y no invalida HTTPS por una interrupción temporal de sudo o del broker. Certbot conserva su timer de renovación y su deploy hook recarga los servicios y vuelve a sincronizar los metadatos.

El **chat del equipo** de la cabecera permite conversaciones directas entre dos usuarios y grupos internos con varios miembros. El grupo general «Equipo» incorpora automáticamente las cuentas locales, conserva los mensajes existentes y mantiene la lectura por usuario y conversación. Las **notificaciones** registran acciones administrativas importantes y alertas automáticas de backups o certificados; cada miembro sólo puede modificar el estado de sus propias notificaciones. La comunicación con usuarios de otro servidor requerirá en el futuro un servicio federado explícito y no está habilitada por defecto.

El **buscador global** de la cabecera (`Ctrl/Cmd + K`) localiza sitios, subdominios, dominios, buzones, bases de datos, usuarios, páginas y módulos del sitio. Los resultados respetan los permisos de la cuenta activa y pueden recorrerse con las flechas y abrirse con Enter; la búsqueda profunda de contenido permanece dentro de ikode y XMail.

La pestaña **Codex** de iKode usa el inicio de sesión de ChatGPT mediante código de dispositivo, sin pedir claves API. Su CLI es opcional: desde Ajustes de Codex se comprueba su disponibilidad y se instala una sola vez en el servidor cuando se solicita. La sesión se guarda en `.xpanel/codex` dentro del hogar de cada cuenta Host. Desde Ajustes se inicia o cierra sesión; el código y enlace de verificación aparecen en el panel. Las tareas se ejecutan en segundo plano como usuario Linux del hosting, con sandbox `workspace-write`, y el estado se recupera al volver a abrir iKode. En Host administrado, las operaciones pasan por el broker firmado de VPS porque PHP-FPM no puede elevar privilegios con `sudo`. El iKode general trabaja en `public_html`; el de un sitio usa la raíz de ese dominio o subdominio. Los historiales se separan por sitio, aunque la sesión de ChatGPT y los permisos Unix pertenecen a la cuenta Host completa. La cuenta de ChatGPT debe permitir el inicio de sesión por código de dispositivo.

El contexto automático contiene un árbol acotado y, cuando corresponde, el archivo activo. XPanel excluye `.env`, claves privadas, correo, SSL, repositorios, dependencias y archivos binarios o excesivamente grandes. La sesión web queda representada como una capacidad futura porque sólo podrá activarse mediante OAuth oficial del proveedor; XPanel no captura cookies ni sesiones de ChatGPT o Claude.

### Escáner de malware

**Seguridad → Escáner de malware** ejecuta ClamAV sobre el document root real, registra cuántos archivos revisó, conserva los últimos resultados y muestra la firma exacta de cada detección. El escaneo no sigue enlaces simbólicos ni cruza otros sistemas de archivos. Las definiciones se mantienen mediante `clamav-freshclam`.

La acción de cuarentena sólo puede aplicarse a un hallazgo del mismo sitio. El helper vuelve a resolver y confinar la ruta antes de mover el archivo a `/var/lib/xpanel-host/quarantine/<dominio>/<escaneo>/`; no lo elimina ni lo deja accesible desde la web. Los falsos positivos deben revisarse antes de borrar o restaurar manualmente un archivo.

### WordPress e instalador automático

**Sitio web → Instalador automático** muestra únicamente provisionadores disponibles; inicialmente ofrece WordPress. El flujo descarga WordPress con [WP-CLI oficial](https://make.wordpress.org/cli/handbook/guides/installing/), verifica los checksums del core, crea una base y usuario MariaDB exclusivos y configura el administrador e idioma elegidos.

Antes de publicar la instalación se crea un backup `pre_install`. WordPress se prepara en una carpeta temporal y sólo después de instalarse correctamente reemplaza el contenido web, conservando ACME y las páginas de error de Host. Si falla después del backup, Host intenta restaurarlo y marca cualquier limpieza manual pendiente. Las contraseñas de WordPress y MariaDB viajan por entrada estándar: la primera queda bajo control de WordPress y la segunda sólo en `wp-config.php`; ninguna se guarda en la base de XPanel Host.

El instalador y cada actualización descargan el PHAR estable de WP-CLI junto con su SHA-512 publicado y rechazan el archivo si no coincide. La operación usa la versión PHP seleccionada para el sitio y su identidad Unix independiente.

### Migración de sitios

**Sitio web → Migrar sitio web** acepta archivos `.zip`, `.tar.gz` o `.tgz` de hasta 2 GiB comprimidos y 4 GiB extraídos. Rechaza rutas absolutas, `..`, enlaces, archivos especiales, más de 200 000 entradas y archivos que salgan del staging privado. Si el paquete sólo contiene una carpeta superior, importa automáticamente su contenido. ACME, páginas de error y sesiones administradas permanecen fuera del reemplazo.

El respaldo de base debe ser `.sql.gz`. Host crea una base y usuario nuevos, importa con esa identidad limitada y nunca pisa una base existente. Para migraciones genéricas, el usuario coloca después esas credenciales en su aplicación. Para WordPress, Host actualiza `wp-config.php`, comprueba que la base contiene una instalación, sustituye URLs mediante WP-CLI respetando datos serializados, ajusta `home`/`siteurl` y valida checksums antes de publicar.

Cada migración conserva historial, cantidad de archivos, bytes, base creada y token del backup `pre_migration`. Ante un error se intenta restaurar ese backup y retirar la base nueva; si el servidor impide completar el rollback, ambos recursos se conservan y el panel marca la limpieza pendiente. Los paquetes subidos se eliminan del staging al terminar.

El panel configura Nginx y su PHP-FPM para cargas grandes. Cuando Host vive dentro de una MicroVM administrada por VM, el ingress exterior de VM/Traefik también debe permitir el tamaño y tiempo de carga elegidos; Host no puede ampliar por sí solo el límite del servidor padre.

### PageSpeed y diagnóstico

**Rendimiento → PageSpeed** consulta la [API oficial PageSpeed Insights v5](https://developers.google.com/speed/docs/insights/v5/get-started) con la URL pública derivada del sitio; el usuario no puede proporcionar destinos arbitrarios. Conserva mediciones móvil/escritorio, puntuaciones Lighthouse, FCP, LCP, TBT, CLS, Speed Index y las oportunidades principales. Los fallos o límites de cuota quedan registrados como fallos, nunca como puntuaciones ficticias. La API admite consultas sin clave; un propietario con permiso de servidor puede guardar, reemplazar o retirar `PAGESPEED_API_KEY` directamente desde esta vista sin exponer su valor actual.

**Rendimiento → Diagnóstico del sitio** ejecuta comprobaciones deterministas dentro del Host: document root, propietario Unix, gateway Nginx, backend elegido, PHP-FPM/LSPHP, respuesta HTTP y HTTPS local, resolución DNS, uso de disco, estado SSL registrado, último malware y existencia de backup. Cada resultado queda como correcto, aviso o fallo con historial. No envía archivos ni logs a servicios de IA.

### DNS y CDN mediante Cloudflare

La primera integración de **Avanzado → Editor DNS** es Cloudflare. El usuario crea un [API Token limitado](https://developers.cloudflare.com/fundamentals/api/get-started/create-token/) a la zona con `Zone DNS Edit`, copia el Zone ID y Host verifica ambos contra la API. El token se cifra mediante el cast `encrypted` de Laravel y `APP_KEY`; nunca se vuelve a mostrar ni se guarda como texto legible. No se admite Global API Key.

El editor consulta registros reales y permite crear, actualizar o eliminar A, AAAA, CNAME, MX y TXT. Aunque el token tenga acceso a toda la zona, Host filtra y vuelve a verificar que cada nombre pertenezca al dominio del sitio o a uno de sus subdominios; esto incluye nombres de correo como `_dmarc` y `selector._domainkey`. Los identificadores enviados manualmente no permiten modificar registros de otro dominio ni tipos estructurales como NS.

**Rendimiento → CDN** reutiliza la conexión para cambiar `proxied` en los registros A/AAAA/CNAME del dominio exacto, siguiendo la [API DNS de Cloudflare](https://developers.cloudflare.com/api/resources/dns/subresources/records/methods/list/). La purga completa usa el endpoint oficial de [purga de caché](https://developers.cloudflare.com/api/go/resources/cache/methods/purge/) y requiere el permiso adicional `Cache Purge`; afecta a toda la zona, por lo que el panel lo indica antes de ejecutarla. Desconectar elimina el token cifrado de Host, pero no modifica registros remotos.

### Adminer y acceso remoto

XPanel instala Adminer con cada versión de Host como administrador visual para MariaDB, PostgreSQL, MongoDB y archivos SQLite registrados. Se abre desde la sesión autenticada del Host y solicita la contraseña del usuario de cada base con servidor. No recibe credenciales root. El diseño se personaliza en public/adminer.css.

**Bases de datos → Acceso remoto** autoriza una IPv4 exacta para una base concreta y reconstruye una allowlist nftables para el puerto del motor. MariaDB crea una identidad `usuario@IP`; PostgreSQL y MongoDB verifican la contraseña actual sin cambiarla ni guardarla. No utiliza comodines, rangos ni identidades administrativas. Al retirar el último acceso de un motor, éste vuelve a escuchar únicamente en loopback. Si el proveedor del VPS tiene un firewall exterior, la misma IP debe permitirse también allí.

### Subdominios

Desde **Sitio → Dominios → Subdominios** escribe sólo la etiqueta (`blog`, `tienda`, `api`). Host asigna sin intervención del cliente un document root seguro y crea el entorno con la configuración inicial del dominio principal. Después, **Configurar** abre la ruta contextual `/sites/<dominio>/domains/<etiqueta>`, donde ese subdominio puede cambiar independientemente a PHP, Node.js o estático, con su propia versión, proceso, puerto interno y publicación. SSL y el explorador familiar de archivos permanecen centralizados en el dominio principal.

Cada entorno utiliza una raíz hermana por FQDN: `public_html/<dominio-principal>` y `public_html/<etiqueta>.<dominio-principal>`. La relación familiar vive en la base de datos y en el explorador, no en una carpeta técnica. Por eso una carpeta llamada `subdomains` dentro de cualquier proyecto es contenido normal. WordPress, Git, migraciones, restauraciones, backups y permisos quedan aislados por sitio e identidad Unix. La sincronización reconoce raíces anteriores en `/var/www`, `/srv/www` y `public_html/<dominio>/subdomains/<etiqueta>`, y las migra automáticamente al aplicar cambios reales del sistema.

Para publicarlo debes crear fuera de Host un registro DNS `A`/`AAAA` hacia la IP del servidor, o un wildcard como `*.example.com`. Cuando resuelva, abre **Seguridad → SSL** en el dominio principal: esa única pantalla lista el principal y todos sus subdominios, permite activar cada certificado por separado o procesar todos los pendientes. Cada certificado sigue siendo independiente internamente. Crear el subdominio en Host no registra automáticamente DNS en Cloudflare ni en otro proveedor; esa integración requerirá credenciales/API del proveedor en una fase posterior.

Nginx es la única opción inicial. Para agregar otro motor abre **Ajustes → Motores web**:

- En Host independiente, Apache se instala como backend en `127.0.0.1:8082` y OpenLiteSpeed con LSPHP/LSAPI en `127.0.0.1:8083`.
- En Host administrado por XPanel VPS, la pantalla consulta los motores autorizados por el broker. VPS instala los paquetes; cada hosting habilitado ejecuta su Apache en un servicio y puerto interno propios. OpenLiteSpeed permanece deshabilitado hasta disponer de aislamiento equivalente.
- El motor aparece en el formulario del sitio solamente después de superar la instalación y validación.

Los archivos del sitio no se eliminan al cambiar de motor. Las reglas `.htaccess` funcionan con Apache/OpenLiteSpeed; Nginx necesita reglas equivalentes.

## Correo

Host configura:

```text
SMTP entrante       25
SMTP submission     587 + STARTTLS
IMAP seguro         993 + TLS
Maildir             /home/<cuenta>/mail/<dominio>/<usuario>/Maildir
```

El instalador despliega Roundcube en `XPANEL_WEBMAIL_HOSTNAME` y XMail dentro del panel en `/xmail`; ambos se conectan por loopback al mismo Dovecot/Postfix. Cada persona entra con su dirección completa y la contraseña creada en Host. Ninguno mantiene buzones alternativos: todos los mensajes continúan en el Maildir de la cuenta.

Antes de instalar crea:

```text
mail.example.com A IP_DEL_SERVIDOR
```

La instalación inicial no exige que `mail.example.com` ya exista. Cuando el usuario active correo, Host muestra los registros A, MX, SPF, DKIM y DMARC que debe crear. Después de apuntar `mail.example.com` a la IP, emite su certificado y lo aplica al webmail, IMAP y SMTP con:

```bash
cd /opt/xpanel-host
sudo bash scripts/enable-webmail-ssl.sh
```

Accesos disponibles:

```text
Navegador           https://mail.example.com
IMAP                 mail.example.com:993 SSL/TLS
SMTP submission      mail.example.com:587 STARTTLS
Usuario              direccion-completa@example.com
```

Para correo público debes configurar externamente:

- `A` o `AAAA` para `mail.example.com`;
- `MX` del dominio hacia `mail.example.com`;
- PTR/rDNS de la IP;
- SPF, DKIM y DMARC;
- permiso del proveedor para tráfico por el puerto 25.

Host muestra estos valores exactos en **Correos → DNS del correo** para cada dominio. Desde ese modal puedes copiarlos y comprobar en DNS público los registros A, MX, SPF, DKIM, DMARC, PTR y el certificado TLS. En Cloudflare, `mail.example.com` debe permanecer en **DNS only** (nube gris); el PTR se solicita al proveedor del VDS y no se crea en Cloudflare.

Cada dominio recibe al sincronizar su primera cuenta una clave RSA DKIM independiente. La clave privada queda fuera del directorio público y OpenDKIM firma el correo saliente; el panel solo enseña la clave pública que debe copiarse en `xpanel._domainkey`.

Cada buzón dispone además de límites configurables de destinatarios salientes por hora y por día (100 y 500 por defecto). El control se aplica en Postfix usando la identidad SMTP autenticada, no la IP compartida del cliente. Al alcanzar el cupo se rechazan nuevos destinatarios hasta el siguiente periodo. Las aplicaciones alojadas deben usar SMTP autenticado local en el puerto 587: los usuarios de sitios no pueden evadir la política mediante `sendmail` ni conectándose directamente a los puertos SMTP externos; nftables reserva esa entrega al proceso de Postfix.

Si el servidor tenía una versión anterior sin OpenDKIM, actualiza el repositorio y ejecuta una vez el instalador idempotente para añadir el servicio y su conexión con Postfix:

```bash
cd /opt/xpanel-host
sudo bash install.sh
```

No crees `mail.example.com` como un sitio normal: el instalador reserva ese hostname para Roundcube. XMail está disponible en `/xmail`, usa autenticación propia por buzón y no reutiliza la sesión administrativa. Ambos clientes trabajan sobre el mismo Maildir sin duplicar mensajes; consulta `docs/XMAIL.md`.

<a id="actualizaciones"></a>

## CLI y actualizaciones

La CLI detecta el producto desde el directorio actual:

```bash
cd /opt/xpanel-host
xpanel status
xpanel version
xpanel git
```

`VERSION` indica el hito de desarrollo del producto; el hash que muestra la CLI identifica el código exacto del checkout. No se incrementa la versión por cada commit. Antes de publicar una versión, se revisa `CHANGELOG.md`, se cambia `VERSION` al número final y se crea la etiqueta Git `vN.N.N` sobre la revisión aprobada. Los hitos `alpha` anteriores del registro son retrospectivos y no equivalen a versiones publicadas.

También puedes indicar la raíz explícitamente:

```bash
xpanel status --root=/opt/xpanel-host
```

Actualizar Host:

```bash
cd /opt/xpanel-host
xpanel update
```

`xpanel update` actualiza primero `xpanel-cli` y luego el clon de Host usando sus ramas remotas configuradas. Es incremental: compara la revisión instalada con la nueva y solo reconcilia los componentes afectados. La actualización de Host:

1. se detiene si existen cambios locales rastreados por Git;
2. crea un respaldo fechado de `.env` y de la base SQLite en `storage/app/backups/updates`;
3. activa temporalmente el modo mantenimiento;
4. instala las dependencias de producción de Composer;
5. ejecuta `npm ci` o Vite únicamente cuando cambiaron sus dependencias o recursos;
6. aplica migraciones y reconstruye las cachés;
7. resincroniza sitios, accesos o correo únicamente cuando cambió su configuración;
8. actualiza Roundcube o WP-CLI solo cuando faltan o cambió su instalador; Adminer se prepara con cada actualización;
9. vuelve a habilitar el panel incluso si una etapa falla.

Tras actualizar, Host independiente verifica servicios, configuración, permisos, migraciones y acceso local. Si falta infraestructura, la actualización rápida se detiene sin recorrer ni reconfigurar silenciosamente todo el servidor. El administrador puede ejecutar `xpanel repair` (equivalente a `xpanel update --repair`) para actualizar y realizar la reconciliación completa. Esa reparación reaplica espacios, ACL, sitios, accesos, correo, utilidades y el instalador idempotente si aún falta un requisito. El instalador también proporciona Node.js 22 LTS desde los binarios oficiales y verifica su checksum antes de compilar el panel.

Para que una dependencia futura se aplique también a servidores existentes, añádela tanto al instalador idempotente como a `scripts/verify-host-installation.sh`. Si el cambio exige una operación fuera de línea o destructiva, el verificador debe informar la acción pendiente; la actualización no debe ejecutarla automáticamente.

Los respaldos automáticos de actualización no sustituyen una copia externa de `/home/<cuenta>/public_html`, `/home/<cuenta>/mail`, `/etc/letsencrypt` y las bases MariaDB.

Los backups por sitio se gestionan desde **Sitio → Archivos → Backups**. En producción se guardan en `/var/lib/xpanel-host/backups`, fuera del document root, con lectura restringida. La restauración exige escribir el dominio y crea primero una copia `pre_restore`. Configura además una copia externa: la retención local no protege frente a una pérdida completa del servidor.

Cuando Roundcube está habilitado, la reparación o un cambio de su instalador verifica/reinstala la versión fijada del webmail sin reemplazar su base SQLite, configuración, sesiones temporales ni logs persistentes.

`xpanel serve` utiliza el servidor de desarrollo de Laravel y no debe utilizarse para producción. La desinstalación automática permanece deshabilitada para evitar eliminar datos accidentalmente.

## Comprobación del servidor

Justo después de instalar —incluso antes de crear el primer sitio— puedes repetir la validación base:

```bash
cd /opt/xpanel-host
sudo bash scripts/verify-host-installation.sh
```

Esta comprobación no crea ni modifica sitios. Valida que el panel standalone y todos sus servicios obligatorios sigan listos.

Después de crear un sitio, SSL y una cuenta de correo puedes ejecutar:

```bash
cd /opt/xpanel-host
sudo XPANEL_SMOKE_DOMAIN=www.example.com \
  XPANEL_SMOKE_SITE_USER=xps... \
  XPANEL_SMOKE_MAIL_ACCOUNT=test@example.com \
  XPANEL_SMOKE_MAIL_PASSWORD='CONTRASENA_REAL' \
  bash scripts/smoke-host-services.sh
```

La prueba comprueba Nginx y los motores opcionales instalados, MariaDB, Postfix, Dovecot, HTTPS, autenticación, una entrega SMTP → LMTP y el recorrido IMAP/SMTP propio de XMail.

## Instalación dentro de XPanel VM

VM utiliza el mismo `install.sh`, pero entrega variables como:

```text
XPANEL_MANAGEMENT_MODE=vm
XPANEL_VM_URL=https://vm.example.com
XPANEL_VM_SERVICE_ID=<identificador>
XPANEL_PANEL_DOMAIN=host-cliente.example.com
XPANEL_ASSIGNED_CPU=<cantidad>
XPANEL_ASSIGNED_MEMORY_MIB=<memoria>
XPANEL_ASSIGNED_DISK_GIB=<disco>
```

VM controla la MicroVM, sus recursos, estado y acceso exterior. Host controla sitios, dominios, correo y bases dentro de la MicroVM. En este modo el TLS público pertenece a VM/Traefik y Host no ejecuta Certbot local para esa entrada.

## Desarrollo

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan test
php artisan serve --port=8081
```

El instalador web `get.xpanel.sh` se documentará cuando la distribución pública esté lista. Hasta entonces, el método soportado es Git + `install.sh`.

## Proyecto y comunidad

- Consulta los cambios en [CHANGELOG.md](CHANGELOG.md).
- Lee cómo participar en [CONTRIBUTING.md](CONTRIBUTING.md).
- Sigue el [Código de conducta](CODE_OF_CONDUCT.md).
- Para preguntas de uso consulta [SUPPORT.md](SUPPORT.md).
- Para vulnerabilidades utiliza el proceso privado de [SECURITY.md](SECURITY.md); no abras un issue público.

## Licencia

XPanel Host se distribuye bajo la [Apache License 2.0](LICENSE). Puedes usarlo, modificarlo y distribuirlo, incluso comercialmente, respetando los avisos y condiciones de la licencia. Los nombres y marcas de XPanel no se conceden mediante esta licencia.
