<?php //phpcs:ignore
declare( strict_types=1 );

namespace Automattic\WordpressMcp\Tools;

use Automattic\WordpressMcp\Core\RegisterMcpTool;
use wpdb;

/**
 * Class McpWpOptionsSearch
 *
 * @package Automattic\WordpressMcp\Tools
 */
class McpWpOptionsSearch {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wordpress_mcp_init', array( $this, 'register_tools' ) );
	}

	/**
	 * Register the tools.
	 */
	public function register_tools(): void {
		new RegisterMcpTool(
			array(
				'name'                => 'search_wp_options',
				'description'         => 'Search through wp_options table for specific keys or values. Find specific plugin options and settings.',
				'type'                => 'read',
				'inputSchema'         => array(
					'type' => 'object',
					'properties' => array(
						'search_term' => array(
							'type' => 'string',
							'description' => 'Search term to look for in option names or values',
							'default' => ''
						),
						'search_type' => array(
							'type' => 'string',
							'description' => 'Type of search: "key" (option names), "value" (option values), or "both" (both names and values)',
							'enum' => array('key', 'value', 'both'),
							'default' => 'both'
						),
						'limit' => array(
							'type' => 'integer',
							'description' => 'Maximum number of results to return',
							'minimum' => 1,
							'maximum' => 1000,
							'default' => 100
						),
						'offset' => array(
							'type' => 'integer',
							'description' => 'Number of results to skip for pagination',
							'minimum' => 0,
							'default' => 0
						),
						'include_autoload' => array(
							'type' => 'boolean',
							'description' => 'Whether to include autoloaded options in search',
							'default' => true
						)
					),
					'required' => array('search_term')
				),
				'callback'            => array( $this, 'search_wp_options' ),
				'permission_callback' => array( $this, 'permission_callback' ),
				'annotations'         => array(
					'title'         => 'Search WordPress Options',
					'readOnlyHint'  => true,
					'openWorldHint' => false,
				),
			)
		);
	}

	/**
	 * Search through wp_options table.
	 *
	 * @param array $args The search arguments.
	 * @return array
	 */
	public function search_wp_options( array $args ): array {
		global $wpdb;

		$search_term = sanitize_text_field( $args['search_term'] ?? '' );
		$search_type = $args['search_type'] ?? 'both';
		$limit = min( (int) ( $args['limit'] ?? 100 ), 1000 );
		$offset = max( (int) ( $args['offset'] ?? 0 ), 0 );
		$include_autoload = (bool) ( $args['include_autoload'] ?? true );

		if ( empty( $search_term ) ) {
			return array(
				'error' => 'Search term is required',
				'results' => array(),
				'total' => 0
			);
		}

		// Build the WHERE clause based on search type
		$where_conditions = array();
		$where_values = array();

		switch ( $search_type ) {
			case 'key':
				$where_conditions[] = 'option_name LIKE %s';
				$where_values[] = '%' . $wpdb->esc_like( $search_term ) . '%';
				break;
			case 'value':
				$where_conditions[] = 'option_value LIKE %s';
				$where_values[] = '%' . $wpdb->esc_like( $search_term ) . '%';
				break;
			case 'both':
			default:
				$where_conditions[] = '(option_name LIKE %s OR option_value LIKE %s)';
				$where_values[] = '%' . $wpdb->esc_like( $search_term ) . '%';
				$where_values[] = '%' . $wpdb->esc_like( $search_term ) . '%';
				break;
		}

		// Add autoload condition if specified
		if ( ! $include_autoload ) {
			$where_conditions[] = 'autoload = %s';
			$where_values[] = 'no';
		}

		$where_clause = 'WHERE ' . implode( ' AND ', $where_conditions );

		// Build the query
		$query = $wpdb->prepare(
			"SELECT option_id, option_name, option_value, autoload 
			FROM {$wpdb->options} 
			{$where_clause} 
			ORDER BY option_name ASC 
			LIMIT %d OFFSET %d",
			array_merge( $where_values, array( $limit, $offset ) )
		);

		// Get total count for pagination
		$count_query = $wpdb->prepare(
			"SELECT COUNT(*) 
			FROM {$wpdb->options} 
			{$where_clause}",
			$where_values
		);

		$total_count = $wpdb->get_var( $count_query );
		$results = $wpdb->get_results( $query, ARRAY_A );

		// Process results to handle serialized data and large values
		$processed_results = array();
		foreach ( $results as $result ) {
			$raw_option_value = $result['option_value'];
			$option_value = $raw_option_value;
			$is_serialized = is_serialized( $option_value );
			
			// Try to unserialize if it's serialized data
			if ( $is_serialized ) {
				$unserialized = @unserialize( $option_value );
				if ( $unserialized !== false ) {
					$option_value = $unserialized;
				}
			}

			// Truncate very long values for display
			$display_value = $option_value;
			if ( is_string( $display_value ) && strlen( $display_value ) > 500 ) {
				$display_value = substr( $display_value, 0, 500 ) . '... [truncated]';
			}

			$processed_results[] = array(
				'option_id' => (int) $result['option_id'],
				'option_name' => $result['option_name'],
				'raw_option_value' => $raw_option_value,
				'option_value' => $option_value,
				'display_value' => $display_value,
				'autoload' => $result['autoload'],
				'is_serialized' => $is_serialized,
				'value_type' => gettype( $option_value ),
				'value_length' => is_string( $option_value ) ? strlen( $option_value ) : null
			);
		}

		return array(
			'search_term' => $search_term,
			'search_type' => $search_type,
			'results' => $processed_results,
			'total' => (int) $total_count,
			'limit' => $limit,
			'offset' => $offset,
			'has_more' => ( $offset + $limit ) < $total_count
		);
	}

	/**
	 * Permissions callback.
	 *
	 * @return bool
	 */
	public function permission_callback(): bool {
		return current_user_can( 'manage_options' );
	}
}
