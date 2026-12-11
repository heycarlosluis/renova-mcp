# Changelog

Todas las versiones notables de **Renova MCP Control**.

## 1.5.1

Corrige las herramientas de ACF que fallaron al probar 1.5.0 en producción y publica el
proyecto como código abierto. Se actualiza reemplazando el plugin. MCP Adapter no cambia
y el resto de herramientas se comporta igual.

- **`acf-export-field-group` funciona**: llamaba a `acf_export_field_group()`, que no
  existe en ACF, y siempre devolvía «no está disponible». Ahora une el grupo y sus campos
  y usa `acf_prepare_field_group_for_export()`, como la herramienta de exportación de ACF.
  El resultado no lleva IDs del sitio y se puede importar con `acf-create-field-group`.
- **`acf-get-field-group` incluye los campos**: devolvía `fields` vacío porque ACF los
  guarda aparte del grupo.
- **Búsqueda por slug**: `acf-get-post-type`, `acf-get-taxonomy` y sus exportadores
  aceptan el slug (`artista`), como ya decía su descripción. Antes solo respondían a la
  key interna o al ID.
- **`acf-save-post-type` y `acf-save-taxonomy` generan la key al crear**: ACF solo la
  genera desde su pantalla, así que se creaban CPT y taxonomías sin key, imposibles de
  consultar por ella. Además, ya no crean un duplicado si el slug existe.
- **Pruebas**: `tests/acf.php` ejecuta las herramientas de definiciones con ACF real y se
  incluye en `tests/run.sh` (114 comprobaciones).
- **Código abierto**: `LICENSE` contiene el texto completo de la GPL-2.0, que GitHub
  reconoce. Añade también:
  - en el README, la sección «Código abierto» con lo que permite la licencia;
  - `CONTRIBUTING.md`, sobre forks, pull requests y cómo evitar credenciales y datos
    personales;
  - `SECURITY.md`, con el aviso privado de vulnerabilidades;
  - plantillas de issues y pull requests.
- **Protección del repositorio**: el workflow «Secretos» analiza todo el historial con
  gitleaks en cada push y pull request. Dependabot mantiene las acciones de GitHub al día y
  `.gitignore` excluye credenciales, `wp-config.php`, volcados SQL y archivos `.env`.
- **Documentación**: comportamiento de ACF y diagnóstico de los `503` por concurrencia,
  que proceden del hosting y no del plugin.

## 1.5.0

**Antes de actualizar:** instala y activa el plugin **MCP Adapter** (0.7.3 o posterior)
desde **Plugins → Añadir nuevo**. Si Renova 1.5.0 se despliega sin él, el endpoint MCP
deja de existir hasta que se instale.

- **MCP Adapter como plugin**: Renova deja de incluir MCP Adapter en `vendor/` y pasa a
  depender del plugin oficial de WordPress.org, declarado con `Requires Plugins:
  mcp-adapter`. Desde 0.7.0, incluir el adaptador como librería está obsoleto y genera
  avisos. Se eliminan `vendor/`, `composer.json`, `composer.lock` y Jetpack Autoloader.
- **MCP Adapter 0.7.3**: versión mínima admitida. Incluye las correcciones de seguridad
  de las sesiones (0.6.2 y 0.7.1) y la de clientes que omiten `MCP-Protocol-Version`
  (0.7.2). Además, valida la entrada antes de comprobar permisos.
- **MCP 2026-07-28**: el servidor admite la nueva versión del protocolo, sin sesión y con
  `server/discover`, además de `2025-11-25`, `2025-06-18` y `2024-11-05`. Herramientas,
  permisos, alcances de token, OAuth, límites y resultados no cambian; las respuestas de
  MCP 2025 son las mismas que en 1.4.0.
- **Registro de actividad**: anota también `server/discover`, la conexión de MCP
  2026-07-28, junto a `initialize`.
- **Aviso sin adaptador**: si MCP Adapter falta o es anterior a 0.7.3, el escritorio lo
  indica con un enlace a su ficha y Renova no registra el servidor, sin errores fatales.
- **`run-update` reactiva el plugin**: WordPress desactiva un plugin activo al actualizarlo
  fuera del panel, y antes quedaba desactivado. Ahora se reactiva al terminar, como hace el
  panel, y la respuesta indica `reactivated`. Evita que actualizar MCP Adapter desde
  Renova detenga el servidor MCP.
- **Compatibilidad**: `Tested up to: 7.2`.
- **Pruebas**: `tests/run.sh` instala MCP Adapter desde WordPress.org y valida las 117
  herramientas en ambas versiones del protocolo (`tests/catalog.php`). También prueba MCP
  2026-07-28 de extremo a extremo, que Renova no se activa sin el adaptador y el
  comportamiento cuando se desactiva. La integración continua usa `actions/checkout` v7
  y añade PHP 8.5.
- **ZIP de instalación**: `scripts/build-zip.sh` genera `renova-mcp-<versión>.zip` desde Git,
  sin archivos de desarrollo (`.gitattributes`), y verifica versión, contenido y sintaxis.
- **Documentación**: README y guías de conexión, seguridad, comportamiento y desarrollo
  actualizadas para la instalación con MCP Adapter, la subida por ZIP y el protocolo
  2026-07-28. Incluye además la revisión
  de la documentación de 1.4.0: referencia completa de las 117 herramientas con
  catálogo JSON, generador y comprobación de sincronización en GitHub Actions, y
  precisiones de uso.

## 1.4.0

- **Tokens de acceso**: nueva autenticación `Authorization: Bearer` con tokens creados
  desde la administración, guardados solo como hash y revocables. Permite conectar
  clientes que no aceptan Basic Auth (Poke, entre otros). Las contraseñas de aplicación
  siguen funcionando.
- **Alcances por token**: cada token puede limitarse a grupos de herramientas, a solo
  lectura y tener caducidad. Un token limitado solo ve en `tools/list` lo que puede usar.
- **Menos herramientas expuestas**: las de ACF, Elementor y Rank Math ya no se publican si
  su plugin no está activo, y cada grupo puede desactivarse. Nuevo modo solo lectura global.
- **Anotaciones completas**: las 117 herramientas declaran `readOnlyHint` y, las de
  escritura, `destructiveHint` e `idempotentHint`.
- **Registro de actividad**: sustituye al manejador nulo del adaptador; anota llamadas,
  sesiones y tokens rechazados sin volcar el contenido de los argumentos.
- **Límite de peticiones** por credencial, con respuesta `429` y `Retry-After`.
- **OAuth 2.1 opcional**: metadatos de descubrimiento, registro dinámico de clientes, PKCE
  S256, pantalla de consentimiento y rotación del token de refresco. Desactivado por defecto.
- **Descubrimiento de autenticación**: las respuestas `401` del endpoint incluyen
  `WWW-Authenticate: Bearer`.
- **Administración**: nuevas secciones Tokens, Herramientas y seguridad, y Actividad; la
  guía de conexión añade Poke y conectores con OAuth.
- **Pruebas**: `tests/run.sh` recorre el protocolo de extremo a extremo sobre un WordPress
  desechable, y se ejecuta en GitHub Actions.
- **Base de datos**: dos tablas nuevas (`renova_mcp_tokens`, `renova_mcp_audit`) que se
  crean al cargar el plugin y se eliminan al desinstalarlo.

## 1.3.1

- **Guía de conexión rediseñada**: nueva composición visual inspirada en herramientas
  para desarrolladores, con endpoint destacado, selector de clientes y panel de código.
- **Mejor accesibilidad**: navegación de clientes con teclado, estados de copia anunciados,
  foco visible, controles táctiles más amplios y mejor adaptación móvil.
- **Iconografía consistente**: Lucide se incluye localmente con un paquete reducido de iconos.
- **Carga de assets corregida**: los estilos y scripts administrativos usan la URL pública
  del plugin en vez de la ruta interna del servidor.
- **Flujo más claro**: acceso directo a las contraseñas de aplicación, usuario actual
  precargado y credencial generada solo cuando ambos campos están completos.

## 1.3.0

- **Página de administración**: nueva entrada "Renova MCP" en el menú con una guía
  de configuración visual (endpoint con copiar, generación en vivo del header Basic,
  y configuraciones listas para Claude Desktop, Claude Code, Cursor y Codex/ChatGPT).

## 1.2.0

- **Dependencias**: `wordpress/mcp-adapter` sube a `^0.6` (v0.6.1) y `wordpress/php-mcp-schema` a v0.1.3.
- **Seguridad**: se desactiva el servidor MCP por defecto del adaptador
  (`/wp-json/mcp/mcp-adapter-default-server`), que exponía abilities `discover`/`execute`
  sobre cualquier ability registrada; solo queda el endpoint controlado de Renova.
- **Seguridad**: `delete-user` impide eliminar tu propio usuario y al último administrador.
- **Robustez**: se acotan los límites de resultados (`number`) en listados de contenido,
  términos, usuarios, medios, comentarios, plantillas y registros de Rank Math.
- **Correcciones**: `upload-media` genera un nombre de archivo válido cuando la URL no
  aporta uno; `create-post`/`update-post` validan el `post_status`; `delete-plugin`
  comprueba `WP_Filesystem()`; `elementor-list-content` evita consultas N+1 al filtrar.
- **Mantenimiento**: cabecera actualizada (`Tested up to: 7.1`, URI del repo corregida)
  y se añade `uninstall.php` para limpiar las copias de seguridad de Elementor.

## 1.1.0

- **Rank Math SEO** (13 herramientas): meta SEO por entrada (título, descripción,
  keyword, robots, canonical, OpenGraph, Twitter), Schema, ajustes globales
  (general/titles/sitemap), redirecciones y monitor 404.
- **Usuarios** (5): listar, obtener, crear, actualizar (roles, contraseña) y eliminar.
- **Medios** (5): listar, obtener, subir desde URL, eliminar y fijar imagen destacada.
- **Menús** (6): listar/obtener/crear menús, añadir/eliminar elementos y asignar ubicación.
- **Comentarios** (3): listar, moderar (approve/hold/spam/trash) y eliminar.
- **Utilidades de sitio** (10): estructura de permalinks, flush de reglas de reescritura,
  theme mods, transients, comprobación y ejecución de actualizaciones, y flush de caché.
- Todas las herramientas de terceros (ACF, Elementor, Rank Math) degradan a `WP_Error`
  cuando el plugin correspondiente no está activo.

## 1.0.0

- Control base de WordPress: información del sitio, plugins, temas, contenido (cualquier
  CPT), post-meta, opciones, taxonomías y términos.
- **ACF** (26): 16 herramientas de valores, filas y grupos de campos, y 10 de registro,
  consulta y exportación de CPT/taxonomías vía ACF 6.1+.
- **Elementor / Elementor Pro** (23): árbol de elementos (`_elementor_data`), ajustes de
  página, copias de seguridad, caché, plantillas de biblioteca y kit global.
- Construido sobre la Abilities API del núcleo de WordPress + WordPress MCP Adapter.
