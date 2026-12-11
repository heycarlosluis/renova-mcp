<?php
/**
 * Comprueba que las 117 herramientas del catálogo, incluidas las de ACF,
 * Elementor y Rank Math, son herramientas MCP válidas en todas las versiones
 * del protocolo que admite MCP Adapter. No ejecuta ninguna herramienta.
 *
 * Uso: wp --path=/ruta/wordpress eval-file tests/catalog.php
 *
 * @package Renova\MCP
 */

// phpcs:disable -- Script de pruebas para WP-CLI.

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( "Ejecuta este archivo mediante wp eval-file.\n" );
}

if ( ! class_exists( '\Renova\MCP\Catalog' ) || ! class_exists( '\WP\MCP\Domain\Tools\McpTool' ) ) {
	\WP_CLI::error( 'Activa MCP Adapter y Renova MCP antes de comprobar el catálogo.' );
}

$schemas  = \WP\McpSchema\Schemas::create();
$versions = \WP\McpSchema\Schemas::supportedVersions();
$ids      = \Renova\MCP\Catalog::all_tool_ids();
$failures = array();

foreach ( $ids as $id ) {
	$ability = wp_get_ability( $id );
	if ( ! $ability ) {
		$failures[] = "{$id}: no está registrada";
		continue;
	}

	$tool = \WP\MCP\Domain\Tools\McpTool::fromAbility( $ability );
	if ( is_wp_error( $tool ) ) {
		$failures[] = "{$id}: " . $tool->get_error_message();
		continue;
	}

	foreach ( $versions as $version ) {
		$schema = $schemas->forVersion( $version );
		if ( ! $tool->is_available_for( $schema ) ) {
			$error      = $tool->get_projection_error( $version );
			$failures[] = "{$id} ({$version}): " . ( $error ? $error->getMessage() : 'no se puede representar' );
			continue;
		}

		$name = $tool->get_protocol_record( $schema )->get( 'name' );
		if ( \Renova\MCP\Catalog::tool_name( $id ) !== $name ) {
			$failures[] = "{$id} ({$version}): nombre MCP inesperado {$name}";
		}
	}
}

$checks = count( $ids ) * count( $versions );
if ( ! empty( $failures ) ) {
	foreach ( array_slice( $failures, 0, 30 ) as $failure ) {
		\WP_CLI::line( '  FALLA ' . $failure );
	}
	\WP_CLI::error( count( $failures ) . ' de ' . $checks . ' comprobaciones fallidas.' );
}

\WP_CLI::line( '  ok    ' . count( $ids ) . ' herramientas válidas en MCP ' . implode( ' y ', $versions ) );
