# Seguridad

## Informar de una vulnerabilidad

**No abras un issue público.** Usa el aviso privado de GitHub: pestaña **Security → Report a vulnerability** de este repositorio, o [este enlace](https://github.com/heycarlosluis/renova-mcp/security/advisories/new). Solo lo ven los mantenedores.

Incluye la versión de Renova MCP Control, MCP Adapter, WordPress y PHP; la herramienta, endpoint o pantalla afectada; y los pasos para reproducirlo. No envíes credenciales reales ni datos de un sitio en producción: reprodúcelo con un sitio de pruebas y valores de ejemplo.

Es un proyecto mantenido de forma voluntaria y sin plazos garantizados. Se acusará recibo, se coordinará la corrección y se publicará el aviso cuando haya una versión que lo resuelva.

## Versiones con soporte

Solo la versión más reciente publicada en `main` recibe correcciones de seguridad. Mantén actualizado también el plugin [MCP Adapter](https://wordpress.org/plugins/mcp-adapter/), del que depende el servidor MCP.

## Alcance

Entran en el alcance los fallos en el código de este repositorio, por ejemplo:

- autenticación por token u OAuth;
- alcances de token o modo solo lectura;
- límite de peticiones;
- registro de actividad;
- permisos de las herramientas;
- exposición de datos.

Los fallos de WordPress, MCP Adapter, ACF, Elementor o Rank Math se comunican a sus responsables.

Todas las herramientas exigen la capacidad `manage_options`: un administrador de WordPress ya puede hacer lo mismo que las herramientas. Que un administrador autenticado modifique el sitio no es una vulnerabilidad. Sí lo es que alguien sin esa capacidad, o un token, lo consiga fuera de su alcance. La [guía de seguridad](docs/security.md) describe el modelo de permisos.

## Si una credencial se ha publicado

Si un token, contraseña de aplicación o clave llega a un commit, issue o log público, revócalo primero y avisa después:

- **Tokens de Renova:** en **Renova MCP → Tokens**.
- **Contraseñas de aplicación:** en el perfil del usuario de WordPress.

Borrarlo del repositorio no basta: puede seguir en forks, clones y cachés.
