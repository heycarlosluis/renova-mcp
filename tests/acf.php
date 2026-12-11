<?php
/**
 * Prueba de las herramientas de ACF de lectura con ACF real: crea un CPT, una
 * taxonomía y un grupo de campos de ejemplo y ejecuta las abilities tal como
 * lo hace el servidor MCP (con sus permisos y la validación de entrada).
 *
 * Uso: wp --path=/ruta/wordpress --user=admin eval-file tests/acf.php
 *
 * @package Renova\MCP
 */

// phpcs:disable -- Script de pruebas para WP-CLI.

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( "Ejecuta este archivo mediante wp eval-file.\n" );
}
if ( ! function_exists( 'acf_get_field_group' ) || ! function_exists( 'acf_update_post_type' ) ) {
	\WP_CLI::error( 'Activa ACF 6.1 o posterior antes de ejecutar esta prueba.' );
}

$failed = 0;
function acf_check( $label, $ok, $detail = '' ) {
	global $failed;
	\WP_CLI::line( ( $ok ? '  ok    ' : '  FALLA ' ) . $label . ( $ok || '' === $detail ? '' : "\n          " . $detail ) );
	$failed += $ok ? 0 : 1;
}
function acf_run( $tool, array $input ) {
	$ability = wp_get_ability( 'renova-mcp/' . $tool );
	if ( ! $ability ) {
		return new \WP_Error( 'missing', 'Ability sin registrar: ' . $tool );
	}
	return $ability->execute( $input );
}
function acf_brief( $value ) {
	return substr( is_wp_error( $value ) ? $value->get_error_message() : wp_json_encode( $value ), 0, 200 );
}

\WP_CLI::line( 'ACF ' . ( defined( 'ACF_VERSION' ) ? ACF_VERSION : '?' ) );

// Datos de ejemplo: el CPT y la taxonomía se crean con las propias herramientas.
$saved_pt  = acf_run( 'acf-save-post-type', array( 'post_type' => array( 'post_type' => 'artista', 'title' => 'Artistas', 'labels' => array( 'name' => 'Artistas', 'singular_name' => 'Artista' ) ) ) );
$saved_tax = acf_run( 'acf-save-taxonomy', array( 'taxonomy' => array( 'taxonomy' => 'estilo', 'title' => 'Estilos', 'object_type' => array( 'artista' ), 'labels' => array( 'name' => 'Estilos', 'singular_name' => 'Estilo' ) ) ) );
$post_type = is_wp_error( $saved_pt ) ? array() : $saved_pt['post_type'];
$taxonomy  = is_wp_error( $saved_tax ) ? array() : $saved_tax['taxonomy'];
acf_check( 'acf-save-post-type genera la key al crear', 0 === strpos( (string) ( $post_type['key'] ?? '' ), 'post_type_' ), acf_brief( $saved_pt ) );
acf_check( 'acf-save-taxonomy genera la key al crear', 0 === strpos( (string) ( $taxonomy['key'] ?? '' ), 'taxonomy_' ), acf_brief( $saved_tax ) );

$duplicate = acf_run( 'acf-save-post-type', array( 'post_type' => array( 'post_type' => 'artista', 'title' => 'Otra vez' ) ) );
acf_check( 'no crea un segundo CPT con el mismo slug', is_wp_error( $duplicate ) && 'renova_mcp_acf_slug_exists' === $duplicate->get_error_code() && 1 === count( acf_get_acf_post_types() ), acf_brief( $duplicate ) );

$renamed = acf_run( 'acf-save-post-type', array( 'post_type' => array_merge( $post_type, array( 'title' => 'Artistas invitados' ) ) ) );
acf_check( 'actualiza el CPT existente cuando se indica su key', ! is_wp_error( $renamed ) && 'Artistas invitados' === ( $renamed['post_type']['title'] ?? '' ) && 1 === count( acf_get_acf_post_types() ), acf_brief( $renamed ) );
$group     = acf_import_field_group(
	array(
		'key'      => 'group_renova_prueba',
		'title'    => 'Ficha de artista',
		'fields'   => array(
			array( 'key' => 'field_renova_pais', 'label' => 'País', 'name' => 'pais', 'type' => 'text' ),
			array( 'key' => 'field_renova_web', 'label' => 'Web', 'name' => 'web', 'type' => 'url' ),
		),
		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'artista' ) ) ),
	)
);
if ( empty( $post_type['key'] ) || empty( $taxonomy['key'] ) || empty( $group['ID'] ) ) {
	\WP_CLI::error( 'No se pudieron crear los datos de ejemplo de ACF.' );
}

// Grupos de campos.
$by_key = acf_run( 'acf-get-field-group', array( 'id' => 'group_renova_prueba' ) );
acf_check( 'acf-get-field-group incluye los campos del grupo', ! is_wp_error( $by_key ) && 2 === count( (array) ( $by_key['field_group']['fields'] ?? array() ) ), acf_brief( $by_key ) );
$by_id = acf_run( 'acf-get-field-group', array( 'id' => (string) $group['ID'] ) );
acf_check( 'acf-get-field-group acepta el ID', ! is_wp_error( $by_id ) && 'group_renova_prueba' === ( $by_id['field_group']['key'] ?? '' ), acf_brief( $by_id ) );

$fields = acf_run( 'acf-get-fields-in-group', array( 'group' => 'group_renova_prueba' ) );
acf_check( 'acf-get-fields-in-group devuelve los campos', ! is_wp_error( $fields ) && 2 === count( (array) ( $fields['fields'] ?? array() ) ), acf_brief( $fields ) );

$export = acf_run( 'acf-export-field-group', array( 'id' => 'group_renova_prueba' ) );
$names  = is_wp_error( $export ) ? array() : array_column( (array) ( $export['field_group']['fields'] ?? array() ), 'name' );
acf_check( 'acf-export-field-group exporta el grupo con sus campos', array( 'pais', 'web' ) === $names, acf_brief( $export ) );
acf_check( 'y sin IDs propios del sitio', ! is_wp_error( $export ) && ! isset( $export['field_group']['ID'] ) && ! isset( $export['field_group']['fields'][0]['ID'] ), acf_brief( $export ) );

$copy = acf_import_field_group( array_merge( $export['field_group'] ?? array(), array( 'key' => 'group_renova_copia', 'title' => 'Copia' ) ) );
acf_check( 'la exportación se puede volver a importar', ! empty( $copy['ID'] ) && 2 === count( (array) acf_get_fields( 'group_renova_copia' ) ) );

$missing = acf_run( 'acf-export-field-group', array( 'id' => 'group_no_existe' ) );
acf_check( 'un grupo inexistente devuelve un error claro', is_wp_error( $missing ) && 'renova_mcp_acf_group_not_found' === $missing->get_error_code(), acf_brief( $missing ) );

// CPT y taxonomías: por key, ID y slug.
foreach (
	array(
		array( 'acf-get-post-type', 'post_type', $post_type, 'artista' ),
		array( 'acf-export-post-type', 'post_type', $post_type, 'artista' ),
		array( 'acf-get-taxonomy', 'taxonomy', $taxonomy, 'estilo' ),
		array( 'acf-export-taxonomy', 'taxonomy', $taxonomy, 'estilo' ),
	) as list( $tool, $field, $item, $slug )
) {
	foreach ( array( 'key' => $item['key'], 'ID' => (string) $item['ID'], 'slug' => $slug ) as $how => $id ) {
		$result = acf_run( $tool, array( 'id' => $id ) );
		acf_check( "{$tool} por {$how}", ! is_wp_error( $result ) && $slug === ( $result[ $field ][ $field ] ?? '' ), acf_brief( $result ) );
	}
	$none = acf_run( $tool, array( 'id' => 'no_existe' ) );
	acf_check( "{$tool} con un slug inexistente devuelve error", is_wp_error( $none ), acf_brief( $none ) );
}

\WP_CLI::line( '' );
\WP_CLI::line( ( 0 === $failed ? 'Todo correcto' : "{$failed} comprobaciones fallidas" ) . ' en ACF.' );
exit( $failed > 0 ? 1 : 0 );
