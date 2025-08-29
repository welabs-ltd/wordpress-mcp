<?php //phpcs:ignore
declare( strict_types=1 );

namespace Automattic\WordpressMcp\Tools;

use Automattic\WordpressMcp\Core\RegisterMcpTool;
use wpdb;

/**
 * Class McpUserMetaSearch
 *
 * @package Automattic\WordpressMcp\Tools
 */
class McpUserMetaSearch {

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
				'name'                => 'search_user_meta',
				'description'         => 'Search through usermeta table for specific keys, values, or user IDs. Find user metadata, capabilities, and custom fields.',
				'type'                => 'read',
				'inputSchema'         => array(
					'type' => 'object',
					'properties' => array(
						'search_term' => array(
							'type' => 'string',
							'description' => 'Search term to look for in meta keys, values, or user IDs',
							'default' => ''
						),
						'search_type' => array(
							'type' => 'string',
							'description' => 'Type of search: "key" (meta keys), "value" (meta values), "user_id" (specific user ID), or "both" (both keys and values)',
							'enum' => array('key', 'value', 'user_id', 'both'),
							'default' => 'both'
						),
						'user_id' => array(
							'type' => 'integer',
							'description' => 'Specific user ID to search for (optional, overrides search_term for user_id search)',
							'minimum' => 1,
							'default' => null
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
						'include_user_info' => array(
							'type' => 'boolean',
							'description' => 'Whether to include basic user information (username, email, display name)',
							'default' => true
						)
					),
					'required' => array('search_term')
				),
				'callback'            => array( $this, 'search_user_meta' ),
				'permission_callback' => array( $this, 'permission_callback' ),
				'annotations'         => array(
					'title'         => 'Search User Meta',
					'readOnlyHint'  => true,
					'openWorldHint' => false,
				),
			)
		);
	}

	/**
	 * Search through usermeta table.
	 *
	 * @param array $args The search arguments.
	 * @return array
	 */
	public function search_user_meta( array $args ): array {
		global $wpdb;

		$search_term = sanitize_text_field( $args['search_term'] ?? '' );
		$search_type = $args['search_type'] ?? 'both';
		$user_id = isset( $args['user_id'] ) ? (int) $args['user_id'] : null;
		$limit = min( (int) ( $args['limit'] ?? 100 ), 1000 );
		$offset = max( (int) ( $args['offset'] ?? 0 ), 0 );
		$include_user_info = (bool) ( $args['include_user_info'] ?? true );

		if ( empty( $search_term ) && empty( $user_id ) ) {
			return array(
				'error' => 'Search term or user_id is required',
				'results' => array(),
				'total' => 0
			);
		}

		// Build the WHERE clause based on search type
		$where_conditions = array();
		$where_values = array();

		// Handle user_id search (highest priority)
		if ( ! empty( $user_id ) ) {
			$where_conditions[] = 'um.user_id = %d';
			$where_values[] = $user_id;
		} else {
			switch ( $search_type ) {
				case 'key':
					$where_conditions[] = 'um.meta_key LIKE %s';
					$where_values[] = '%' . $wpdb->esc_like( $search_term ) . '%';
					break;
				case 'value':
					$where_conditions[] = 'um.meta_value LIKE %s';
					$where_values[] = '%' . $wpdb->esc_like( $search_term ) . '%';
					break;
				case 'user_id':
					$where_conditions[] = 'um.user_id = %d';
					$where_values[] = (int) $search_term;
					break;
				case 'both':
				default:
					$where_conditions[] = '(um.meta_key LIKE %s OR um.meta_value LIKE %s)';
					$where_values[] = '%' . $wpdb->esc_like( $search_term ) . '%';
					$where_values[] = '%' . $wpdb->esc_like( $search_term ) . '%';
					break;
			}
		}

		$where_clause = 'WHERE ' . implode( ' AND ', $where_conditions );

		// Build the query with optional user information
		$select_fields = 'um.umeta_id, um.user_id, um.meta_key, um.meta_value';
		$from_table = "{$wpdb->usermeta} um";
		$join_clause = '';
		$order_clause = 'ORDER BY um.user_id ASC, um.meta_key ASC';

		if ( $include_user_info ) {
			$select_fields .= ', u.user_login, u.user_email, u.display_name';
			$from_table .= " LEFT JOIN {$wpdb->users} u ON um.user_id = u.ID";
		}

		$query = $wpdb->prepare(
			"SELECT {$select_fields} 
			FROM {$from_table} 
			{$join_clause}
			{$where_clause} 
			{$order_clause}
			LIMIT %d OFFSET %d",
			array_merge( $where_values, array( $limit, $offset ) )
		);

		// Get total count for pagination
		$count_query = $wpdb->prepare(
			"SELECT COUNT(*) 
			FROM {$wpdb->usermeta} um 
			{$where_clause}",
			$where_values
		);

		$total_count = $wpdb->get_var( $count_query );
		$results = $wpdb->get_results( $query, ARRAY_A );

		// Process results to handle serialized data and large values
		$processed_results = array();
		foreach ( $results as $result ) {
			$raw_meta_value = $result['meta_value'];
			$meta_value = $raw_meta_value;
			$is_serialized = is_serialized( $meta_value );
			
			// Try to unserialize if it's serialized data
			if ( $is_serialized ) {
				$unserialized = @unserialize( $meta_value );
				if ( $unserialized !== false ) {
					$meta_value = $unserialized;
				}
			}

			// Truncate very long values for display
			$display_value = $meta_value;
			if ( is_string( $display_value ) && strlen( $display_value ) > 500 ) {
				$display_value = substr( $display_value, 0, 500 ) . '... [truncated]';
			}

			$processed_result = array(
				'umeta_id' => (int) $result['umeta_id'],
				'user_id' => (int) $result['user_id'],
				'meta_key' => $result['meta_key'],
				'raw_meta_value' => $raw_meta_value,
				'meta_value' => $meta_value,
				'display_value' => $display_value,
				'is_serialized' => $is_serialized,
				'value_type' => gettype( $meta_value ),
				'value_length' => is_string( $meta_value ) ? strlen( $meta_value ) : null
			);

			// Add user information if available
			if ( $include_user_info && isset( $result['user_login'] ) ) {
				$processed_result['user_info'] = array(
					'user_login' => $result['user_login'],
					'user_email' => $result['user_email'],
					'display_name' => $result['display_name']
				);
			}

			$processed_results[] = $processed_result;
		}

		return array(
			'search_term' => $search_term,
			'search_type' => $search_type,
			'user_id' => $user_id,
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
