# Desarrollo y pruebas

[Inicio](../README.md) · [Referencia](tools.md) · [Seguridad](security.md) · [Changelog](../CHANGELOG.md)

## Estructura

| Archivo o directorio | Responsabilidad |
| --- | --- |
| `renova-mcp.php` | Cabecera y constantes 1.5.1, `Requires Plugins: mcp-adapter`, comprobación del adaptador, hooks de abilities y creación del servidor MCP. |
| `includes/class-abilities.php` | Información, plugins, temas, contenido, metadatos y opciones: 18 herramientas. |
| `includes/class-taxonomy-abilities.php` | Tipos, taxonomías y términos nativos: 9. |
| `includes/class-users-media-abilities.php` | Usuarios y medios: 10. |
| `includes/class-site-abilities.php` | Menús, comentarios, permalinks, personalizador, transients, actualizaciones y caché: 18. |
| `includes/class-acf-abilities.php` | Valores, filas y grupos ACF: 16. |
| `includes/class-acf-types-abilities.php` | Definiciones de CPT y taxonomías ACF: 10. |
| `includes/class-elementor-abilities.php` | Árbol, ajustes, copias, caché, plantillas y kit: 23. |
| `includes/class-rankmath-abilities.php` | SEO, Schema, ajustes, redirecciones y 404: 13. |
| `includes/class-catalog.php` | Inventario, grupos, disponibilidad, nombres MCP y selección del catálogo expuesto. |
| `includes/class-access.php` | Restricciones globales y por token en permisos y listado de herramientas. |
| `includes/class-request.php` | Detección de ruta REST, Bearer, HTTPS e IP. |
| `includes/class-tokens.php` | Emisión, hash, autenticación, alcance, uso y revocación de tokens. |
| `includes/class-oauth.php` | Descubrimiento, registro público, consentimiento, códigos PKCE y renovación. |
| `includes/class-settings.php` | Valores predeterminados y normalización de ajustes. |
| `includes/class-store.php` | Tablas propias, versión de esquema y limpieza diaria. |
| `includes/class-rate-limit.php` | Contadores por minuto y rechazo REST con `429`. |
| `includes/class-audit-log.php` y `class-audit-observability-handler.php` | Resumen de argumentos y persistencia de eventos observados por el adaptador. |
| `includes/class-admin-page.php` y `class-admin-screens.php` | Guía de conexión, tokens, ajustes, actividad y procesamiento de formularios. |
| `assets/` | CSS y JavaScript administrativos e iconos Lucide locales. |
| `scripts/generate-tool-reference.php` | Generación del catálogo Markdown y JSON desde WordPress. |
| `scripts/build-zip.sh` y `.gitattributes` | Generación del ZIP de instalación y lista de archivos de desarrollo excluidos. |
| `CONTRIBUTING.md`, `SECURITY.md` y `.github/` | Guía para colaborar, aviso privado de vulnerabilidades, plantillas de issues y pull requests, workflows y Dependabot. |
| `tests/` | Instalación desechable, validación del catálogo (`catalog.php`), pruebas HTTP del protocolo (`smoke.php`) y de ACF (`acf.php`). |
| `uninstall.php` | Limpieza explícita al desinstalar mediante WordPress. |

Los totales por archivo y por grupo son clasificaciones diferentes: por ejemplo, las herramientas de `class-site-abilities.php` se reparten entre `content`, `site` y `system`.

## Dependencias

Renova no tiene dependencias de Composer ni carpeta `vendor/`. Depende del plugin oficial **[MCP Adapter](https://wordpress.org/plugins/mcp-adapter/)**, declarado con `Requires Plugins: mcp-adapter`. Desde la versión 0.7.0, MCP Adapter se distribuye como plugin canónico de WordPress.org, y su uso como librería incluida en otro plugin está obsoleto: genera avisos de obsolescencia y se retirará en una versión futura.

La constante `RENOVA_MCP_ADAPTER_MIN_VERSION` fija la versión mínima admitida (**0.7.3**). En `plugins_loaded`, el plugin comprueba la clase `WP\MCP\Core\McpAdapter` y la constante `WP_MCP_VERSION`, que define el plugin del adaptador. Si falta o es anterior, no registra el servidor y muestra un aviso administrativo con el enlace a la ficha del plugin. Las abilities siguen registradas en la Abilities API del núcleo.

Del adaptador se usan:

- el hook `mcp_adapter_init` y `create_server()`;
- `HttpTransport`, `ErrorLogMcpErrorHandler` y la interfaz `McpObservabilityHandlerInterface`;
- los filtros `mcp_adapter_create_default_server`, `mcp_adapter_tools_list` y `mcp_adapter_pre_tool_call`.

Al subir la versión mínima, revisa el changelog del adaptador para esos puntos, ejecuta la suite con `RENOVA_MCP_ADAPTER_VERSION` y actualiza la constante, `tests/run.sh` y esta guía.

## Pruebas de extremo a extremo

```bash
bash tests/run.sh
```

Requisitos locales: PHP con `sqlite3`, `pdo_sqlite`, `curl` y `mbstring`, WP-CLI, `curl`, `unzip` y acceso a las descargas de WordPress, SQLite Database Integration, MCP Adapter y ACF. No utiliza Docker ni necesita MySQL. El servidor PHP se abre en loopback y se cierra al terminar.

La suite:

1. Comprueba la sintaxis de todo el PHP del plugin.
2. Descarga o reutiliza un ZIP de WordPress, del plugin de integración SQLite, de MCP Adapter (0.7.3 por defecto) y de ACF.
3. Crea una instalación desechable con entorno `local` y comprueba que Renova **no** se activa sin MCP Adapter. Después activa el adaptador y Renova y configura permalinks.
4. Valida que las **117 herramientas**, incluidas las de ACF, Elementor y Rank Math, son herramientas MCP válidas con su nombre esperado en `2025-11-25` y `2026-07-28`, sin ejecutarlas.
5. Crea tokens y una contraseña de aplicación para las pruebas; habilita OAuth en ese sitio de pruebas.
6. Prueba autenticación, negociación y sesiones de MCP 2025, notificaciones, `ping`, listado de las 55 herramientas nativas y ejecución de lectura, creación y eliminación de contenido.
7. Comprueba alcances por token, ocultación de integraciones ausentes, modo solo lectura global y desactivación de grupos.
8. Repite descubrimiento, listado, ejecución y alcances con **MCP 2026-07-28** sin sesión, y comprueba que el catálogo y las anotaciones coinciden con los de 2025.
9. Recorre registro, consentimiento, PKCE, canje, restricciones y rotación OAuth.
10. Verifica `429` y `Retry-After`, registros de llamadas, conexiones de ambas versiones y rechazos, y que no se vuelque el contenido de los argumentos del ejemplo.
11. Desactiva MCP Adapter y comprueba que el endpoint desaparece sin errores fatales y que el escritorio muestra el aviso.
12. Instala la versión estable de **ACF** y ejecuta `tests/acf.php`. La prueba crea un CPT y una taxonomía con las herramientas de Renova y comprueba la key generada, el rechazo de slugs duplicados y la actualización por key. Después consulta y exporta grupos de campos, CPT y taxonomías por key, ID y slug, y reimporta una exportación.
13. Falla si encuentra avisos de PHP en el registro de WordPress, incluidos los de obsolescencia del adaptador, excluyendo los del propio PHAR de WP-CLI.

El recorrido actual reúne **114 comprobaciones**: la de activación sin dependencia, la del catálogo completo, 70 principales, 5 de restricciones globales, 3 de límite, 5 de actividad, 2 sin el adaptador y 27 de ACF. No ejecuta las 117 herramientas ni instala Elementor o Rank Math; de ACF solo prueba las definiciones, no los valores de campos. Estas integraciones necesitan validación adicional con sus versiones y módulos reales. Tampoco sustituye una prueba de interfaz administrativa, multisite o despliegue en el hosting final.

### Directorio, puerto y caché

```bash
RENOVA_TEST_DIR=/tmp/renova-mcp-doc-check RENOVA_TEST_PORT=8898 bash tests/run.sh
```

| Variable | Valor inicial | Efecto |
| --- | --- | --- |
| `RENOVA_TEST_DIR` | `${TMPDIR:-/tmp}/renova-mcp-test` | Carpeta de trabajo, caché, sitio y logs. |
| `RENOVA_TEST_PORT` | `8899` | Puerto de loopback para el servidor PHP. |
| `RENOVA_MCP_ADAPTER_VERSION` | `0.7.3` | Versión de MCP Adapter descargada de WordPress.org. |

Utiliza un directorio dedicado: cada ejecución **borra su subcarpeta `wp/` y `wp-cli.log`**, recrea la instalación y conserva los ZIP en `cache/`. No apuntes al directorio de un WordPress que quieras conservar. Para probar otra descarga de WordPress, elimina el ZIP correspondiente de la caché de pruebas antes de repetir.

Los registros `wp-cli.log`, `server.log` y `wp/wp-content/debug.log` quedan en la carpeta de trabajo. No publiques esa carpeta: la instalación contiene credenciales desechables y una base de datos de pruebas. El runner establece las variables de autenticación que consume `tests/smoke.php`; no necesitas copiar credenciales de producción.

### Integración continua y validación registrada

[GitHub Actions](../.github/workflows/tests.yml) ejecuta el recorrido en **PHP 7.4, 8.3 y 8.5**, en pull requests y pushes a `main`. El workflow [Secretos](../.github/workflows/secrets.yml) analiza todo el historial con gitleaks, una versión fijada y verificada por SHA-256 que no necesita licencia ni secretos y por tanto funciona también en forks. [Dependabot](../.github/dependabot.yml) propone cada mes las actualizaciones de las acciones de GitHub. El ZIP de WordPress se obtiene de `latest.zip` si no existe en la caché; no hay una matriz fijada de versiones de WordPress ni una prueba específica de WordPress 6.9.

La versión 1.5.1 pasó las **114 comprobaciones** en **WordPress 7.2, PHP 8.6.0, MCP Adapter 0.7.3 y ACF 6.8.13**. La migración a MCP Adapter 0.7.3 (1.5.0) pasó las 87 comprobaciones de entonces en WordPress 7.2 y PHP 8.6.0. Además, sus respuestas MCP 2025 se compararon con las de 1.4.0 sobre MCP Adapter 0.6.1 en la misma versión de WordPress: el listado de herramientas, sus esquemas y anotaciones y los resultados y errores de las llamadas probadas coinciden; solo cambian la versión del servidor y los datos propios de cada instalación. Esto documenta la ejecución local observada; no significa que se hayan ejecutado aquí las versiones PHP de la matriz de Actions. La cabecera del plugin declara `Requires at least: 6.9`, `Requires PHP: 7.4` y `Tested up to: 7.2`.

## Regenerar la referencia

Con Renova activo en un WordPress de desarrollo:

```bash
wp --path=/ruta/wordpress eval-file scripts/generate-tool-reference.php
```

Desde la raíz del repositorio, después de ejecutar las pruebas con su directorio predeterminado:

```bash
wp --path="${TMPDIR:-/tmp}/renova-mcp-test/wp" eval-file scripts/generate-tool-reference.php
```

El script lee **todas las abilities del catálogo**, incluidas las integraciones ausentes, sin ejecutar sus callbacks ni cambiar ajustes. Escribe `docs/tools.md` y `docs/tools.json` en este repositorio. No necesitas instalar plugins de terceros para generar sus definiciones. Los textos siguen las traducciones disponibles en la instalación; utiliza el mismo idioma al comparar la referencia.

El JSON contiene versión, ID de ability, nombre MCP, grupo, etiqueta, descripción, anotaciones del registro, esquemas de entrada/salida y archivo de origen. Las anotaciones internas se llaman `readonly`, `destructive` e `idempotent`; el Markdown las presenta con sus nombres MCP `readOnlyHint`, `destructiveHint` e `idempotentHint`.

La generación conserva el orden del catálogo y no incluye fechas, credenciales ni datos de contenido. Actions regenera la referencia después del recorrido y comprueba que coincide con los archivos versionados. Si el esquema no existe o falla la escritura, el script devuelve un error.

## Generar el ZIP de instalación

```bash
bash scripts/build-zip.sh                    # desde HEAD, en dist/
bash scripts/build-zip.sh main ~/Desktop     # desde otra rama o etiqueta, en otra carpeta
```

El script empaqueta con `git archive` **solo lo confirmado** en la referencia indicada, dentro de la carpeta `renova-mcp/`. Excluye lo marcado con `export-ignore` en `.gitattributes`: `.github/`, `docs/`, `scripts/`, `tests/`, `CONTRIBUTING.md`, `SECURITY.md` y los archivos de Git. El paquete contiene `renova-mcp.php`, `uninstall.php`, `includes/`, `assets/`, `README.md`, `CHANGELOG.md` y `LICENSE`.

Antes de terminar, comprueba que la cabecera `Version` coincide con `RENOVA_MCP_VERSION`. También verifica que el ZIP contiene el archivo principal y no incluye archivos de desarrollo ni `vendor/`, y pasa `php -l` a todo el PHP empaquetado. Imprime la ruta, el número de archivos, el tamaño y el SHA-256. Si hay cambios sin confirmar en HEAD, avisa de que no se incluyen.

El ZIP no incluye MCP Adapter: el sitio debe tenerlo instalado y activo, desde **Plugins → Añadir nuevo** o con su ZIP oficial de `https://downloads.wordpress.org/plugin/mcp-adapter.<versión>.zip`. `dist/` está en `.gitignore`.

## Mantener código y documentación alineados

Al añadir o cambiar una herramienta:

1. Actualiza su registro, esquema, callback, anotaciones y lista `tool_ids()`.
2. Revisa su grupo en `Catalog`; los prefijos de integración se asignan automáticamente y una herramienta nativa no clasificada cae en `system`.
3. Ejecuta las pruebas pertinentes y vuelve a generar la referencia.
4. Actualiza los totales del README y las notas de comportamiento, permisos o dependencias que hayan cambiado.
5. Añade la entrada de changelog correspondiente y verifica los enlaces relativos.
6. Si es una versión nueva, actualiza la cabecera `Version` y `RENOVA_MCP_VERSION` a la vez; `scripts/build-zip.sh` se niega a empaquetar si no coinciden.

Los ejemplos de conexión describen el protocolo que sirve este código. Si cambia un cliente externo, revisa sus plantillas por separado y comprueba la compatibilidad de su formato antes de anunciarlas como verificadas.
