# Cómo colaborar

[Inicio](README.md) · [Desarrollo y pruebas](docs/development.md) · [Seguridad](SECURITY.md)

Renova MCP Control es software libre bajo la licencia [GPL-2.0-or-later](LICENSE). Puedes usarlo, estudiarlo, modificarlo y redistribuirlo, también en forks propios, sin pedir permiso. Esta guía explica cómo hacerlo y cómo proponer cambios a este repositorio.

## Hacer un fork

1. Pulsa **Fork** en GitHub y clona tu copia.
2. Trabaja en una rama: `git switch -c mi-cambio`.
3. Ejecuta las pruebas, que no necesitan Docker ni MySQL:

   ```bash
   bash tests/run.sh
   ```

   Requisitos y alcance en la [guía de desarrollo](docs/development.md).
4. Para instalar tu versión en un WordPress, genera el ZIP con `bash scripts/build-zip.sh` y súbelo en **Plugins → Añadir nuevo → Subir plugin**. El sitio necesita el plugin [MCP Adapter](https://wordpress.org/plugins/mcp-adapter/).

Si distribuyes un fork a terceros, considera cambiar el nombre del plugin, su `Text Domain` y el espacio REST (`RENOVA_MCP_ROUTE_NAMESPACE`). Así evitas confusiones y conflictos si alguien tiene instaladas las dos versiones. La licencia no lo exige.

Las plantillas de `.github/` enlazan a este repositorio. En tu fork, cambia esos enlaces o borra las plantillas.

## Proponer cambios aquí

- **Errores y mejoras:** abre un issue con la plantilla correspondiente.
- **Código o documentación:** abre una pull request desde tu fork contra `main`. GitHub Actions ejecuta las pruebas en PHP 7.4, 8.3 y 8.5 y el escaneo de credenciales.
- **Vulnerabilidades:** nunca en un issue público. Sigue [SECURITY.md](SECURITY.md).

En una pull request:

1. Mantén el estilo del código existente (WordPress Coding Standards, textos en español).
2. Si añades o cambias una herramienta, sigue la lista de [mantener código y documentación alineados](docs/development.md#mantener-código-y-documentación-alineados). Incluye regenerar `docs/tools.md` y `docs/tools.json`: Actions comprueba que coinciden con el código.
3. Añade tu cambio a la sección «Sin publicar» de [CHANGELOG.md](CHANGELOG.md).
4. Explica qué cambia y cómo lo has probado.

Al enviar una contribución aceptas que se publique bajo la misma licencia del proyecto, GPL-2.0-or-later.

## Nada de credenciales ni datos personales

Este repositorio es público, y lo que entra en el historial de Git no se puede retirar del todo. Antes de cada commit:

- **No incluyas** tokens (`rmcp_…`, `rmcr_…`), contraseñas de aplicación, cabeceras `Authorization`, cookies, claves de API, `wp-config.php`, volcados de base de datos, logs de un sitio real ni archivos `.env`. `.gitignore` excluye los más habituales, pero revisa `git diff --staged`.
- **Usa marcadores** en ejemplos, pruebas y issues: `TU-DOMINIO`, `TU_TOKEN`, `admin@example.test`. Las pruebas crean credenciales desechables en un sitio local; no uses credenciales de producción.
- **Protege tu correo:** activa [Keep my email addresses private](https://github.com/settings/emails) en GitHub y configura en el repositorio la dirección `noreply` que te asigna:

  ```bash
  git config user.email "ID+USUARIO@users.noreply.github.com"
  ```

- Si se te escapa una credencial, **revócala o cámbiala de inmediato**: en un repositorio público, borrarla en un commit posterior no basta. Después avisa como indica [SECURITY.md](SECURITY.md).

El workflow [Secretos](.github/workflows/secrets.yml) analiza todo el historial con [gitleaks](https://github.com/gitleaks/gitleaks) en cada push y pull request. GitHub también bloquea los pushes que contienen credenciales reconocidas.
