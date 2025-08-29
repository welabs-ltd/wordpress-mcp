<?php //phpcs:ignore
declare( strict_types=1 );

namespace Automattic\WordpressMcp\Tools;

use Automattic\WordpressMcp\Core\RegisterMcpTool;
use wpdb;

/**
 * Class McpScheduledActions
 *
 * @package Automattic\WordpressMcp\Tools
 */
class McpScheduledActions {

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
				'name'                => 'get_scheduled_actions',
				'description'         => 'Get scheduled actions from Action Scheduler database tables in human-readable table format with columns: Hook name, Status, Arguments, Group, Recurrence, Scheduled Date & Logs.',
				'type'                => 'read',
				'inputSchema'         => array(
					'type' => 'object',
					'properties' => array(
						'status' => array(
							'type' => 'string',
							'description' => 'Filter by action status (pending, running, completed, failed, canceled)',
							'enum' => array('pending', 'running', 'completed', 'failed', 'canceled', 'all'),
							'default' => 'all'
						),
						'group' => array(
							'type' => 'string',
							'description' => 'Filter by action group name',
							'default' => ''
						),
						'hook' => array(
							'type' => 'string',
							'description' => 'Filter by specific hook name',
							'default' => ''
						),
						'limit' => array(
							'type' => 'integer',
							'description' => 'Maximum number of actions to return (default: 100, max: 500)',
							'default' => 100,
							'minimum' => 1,
							'maximum' => 500
						),
						'offset' => array(
							'type' => 'integer',
							'description' => 'Number of actions to skip for pagination',
							'default' => 0,
							'minimum' => 0
						),
						'include_logs' => array(
							'type' => 'boolean',
							'description' => 'Include action logs in the response',
							'default' => true
						)
					)
				),
				'callback'            => array( $this, 'get_scheduled_actions' ),
				'permission_callback' => array( $this, 'permission_callback' ),
				'annotations'         => array(
					'title'         => 'Get Scheduled Actions',
					'readOnlyHint'  => true,
					'openWorldHint' => false,
				),
			)
		);
	}

	/**
	 * Get scheduled actions from Action Scheduler tables.
	 *
	 * @param array $args The arguments.
	 * @return array
	 */
	public function get_scheduled_actions( array $args ): array {
		global $wpdb;

		try {
			// Check if Action Scheduler tables exist
			if ( ! $this->action_scheduler_tables_exist() ) {
				return array(
					'error' => 'Action Scheduler tables not found. Action Scheduler plugin may not be active.',
					'tables_checked' => array(
						'actionscheduler_actions',
						'actionscheduler_claims',
						'actionscheduler_groups',
						'actionscheduler_logs'
					)
				);
			}

			// Parse and validate arguments
			$status = isset( $args['status'] ) ? sanitize_text_field( $args['status'] ) : 'all';
			$group = isset( $args['group'] ) ? sanitize_text_field( $args['group'] ) : '';
			$hook = isset( $args['hook'] ) ? sanitize_text_field( $args['hook'] ) : '';
			$limit = isset( $args['limit'] ) ? (int) $args['limit'] : 100;
			$offset = isset( $args['offset'] ) ? (int) $args['offset'] : 0;
			$include_logs = isset( $args['include_logs'] ) ? (bool) $args['include_logs'] : true;

			// Validate limits
			$limit = max( 1, min( 500, $limit ) );
			$offset = max( 0, $offset );

			// Build the main query
			$query = "
				SELECT 
					a.action_id,
					a.hook,
					a.status,
					a.args,
					a.scheduled_date_gmt,
					a.scheduled_date_local,
					a.claim_id,
					a.last_attempt_gmt,
					a.last_attempt_local,
					a.attempts,
					a.schedule,
					g.slug as group_slug
				FROM {$wpdb->prefix}actionscheduler_actions a
				LEFT JOIN {$wpdb->prefix}actionscheduler_groups g ON a.group_id = g.group_id
				WHERE 1=1
			";

			$query_params = array();

			// Add status filter
			if ( $status !== 'all' ) {
				$query .= " AND a.status = %s";
				$query_params[] = $status;
			}

			// Add group filter
			if ( ! empty( $group ) ) {
				$query .= " AND g.slug LIKE %s";
				$query_params[] = '%' . $wpdb->esc_like( $group ) . '%';
			}

			// Add hook filter
			if ( ! empty( $hook ) ) {
				$query .= " AND a.hook LIKE %s";
				$query_params[] = '%' . $wpdb->esc_like( $hook ) . '%';
			}

			// Add ordering and pagination
			$query .= " ORDER BY a.scheduled_date_gmt ASC, a.action_id ASC LIMIT %d OFFSET %d";
			$query_params[] = $limit;
			$query_params[] = $offset;

			// Execute the query
			$results = $wpdb->get_results( $wpdb->prepare( $query, $query_params ), ARRAY_A );

			if ( $wpdb->last_error ) {
				return array(
					'error' => 'Database query failed: ' . $wpdb->last_error,
					'query' => $query,
					'params' => $query_params
				);
			}

			// Get total count for pagination
			$count_query = "
				SELECT COUNT(*) as total
				FROM {$wpdb->prefix}actionscheduler_actions a
				LEFT JOIN {$wpdb->prefix}actionscheduler_groups g ON a.group_id = g.group_id
				WHERE 1=1
			";

			$count_params = array();

			if ( $status !== 'all' ) {
				$count_query .= " AND a.status = %s";
				$count_params[] = $status;
			}

			if ( ! empty( $group ) ) {
				$count_query .= " AND g.slug LIKE %s";
				$count_params[] = '%' . $wpdb->esc_like( $group ) . '%';
			}

			if ( ! empty( $hook ) ) {
				$count_query .= " AND a.hook LIKE %s";
				$count_params[] = '%' . $wpdb->esc_like( $hook ) . '%';
			}

			$total_count = $wpdb->get_var( $wpdb->prepare( $count_query, $count_params ) );

			// Process results
			$processed_actions = array();
			foreach ( $results as $action ) {
				$processed_action = $this->process_action_data( $action, $include_logs );
				$processed_actions[] = $processed_action;
			}

			// Build tabular rows for consistent UI rendering
			$table_rows = array();
			foreach ( $processed_actions as $pa ) {
				// Scheduled date: absolute GMT only, no relative text
				$scheduled_abs = isset( $pa['scheduled_date']['gmt'] ) ? $pa['scheduled_date']['gmt'] : '';
				$scheduled_display = trim( $scheduled_abs ) !== ''
					? sprintf( '%s +0000', $scheduled_abs )
					: '';

				// Compact logs as requested: timestamp + message pairs
				$logs_compact = array();
				if ( ! empty( $pa['logs'] ) && is_array( $pa['logs'] ) ) {
					foreach ( $pa['logs'] as $log ) {
						$ts = isset( $log['created_date_gmt'] ) ? $log['created_date_gmt'] . ' +0000' : '';
						$msg = isset( $log['entry'] ) ? (string) $log['entry'] : '';
						if ( $ts !== '' || $msg !== '' ) {
							$logs_compact[] = $ts;
							$logs_compact[] = $msg;
						}
					}
				}
				$table_rows[] = array(
					$pa['hook_name'],
					isset( $pa['status']['display'] ) ? $pa['status']['display'] : ( $pa['status']['value'] ?? '' ),
					isset( $pa['arguments']['display'] ) ? $pa['arguments']['display'] : '',
					isset( $pa['group']['display_name'] ) ? $pa['group']['display_name'] : '',
					isset( $pa['recurrence']['display'] ) ? $pa['recurrence']['display'] : '',
					$scheduled_display,
					implode(" \\n ", $logs_compact)
				);
			}

			// Get summary statistics
			$summary = $this->get_actions_summary( $status, $group, $hook );

			return array(
				'success' => true,
				'pagination' => array(
					'total_actions' => (int) $total_count,
					'returned_actions' => count( $processed_actions ),
					'limit' => $limit,
					'offset' => $offset,
					'has_more' => ( $offset + $limit ) < $total_count
				),
				'filters' => array(
					'status' => $status,
					'group' => $group,
					'hook' => $hook,
					'include_logs' => $include_logs
				),
				'summary' => $summary,
				'actions' => $processed_actions,
				'table_rows' => $table_rows,
				'table_columns' => array(
					'Hook Name',
					'Status',
					'Arguments',
					'Group',
					'Recurrence',
					'Scheduled Date',
					'Logs'
				)
			);

		} catch ( \Exception $e ) {
			return array(
				'error' => 'Exception occurred: ' . $e->getMessage(),
				'trace' => $e->getTraceAsString()
			);
		}
	}

	/**
	 * Process individual action data.
	 *
	 * @param array $action The action data from database.
	 * @param bool  $include_logs Whether to include logs.
	 * @return array
	 */
	private function process_action_data( array $action, bool $include_logs ): array {
		global $wpdb;

		// Parse arguments
		$args = maybe_unserialize( $action['args'] );
		$args_display = is_array( $args ) ? json_encode( $args, JSON_PRETTY_PRINT ) : $action['args'];

		// Format dates
		$scheduled_date = $this->format_date( $action['scheduled_date_gmt'] );
		$last_attempt = $action['last_attempt_gmt'] ? $this->format_date( $action['last_attempt_gmt'] ) : 'Never';

		// Get recurrence information (derived from schedule only)
		$recurrence = $this->get_recurrence_info( $action['schedule'] );

		// Get group information (slug only)
		$group_info = $this->get_group_info( $action['group_slug'] );

		// Get logs if requested
		$logs = array();
		if ( $include_logs ) {
			$logs = $this->get_action_logs( (int) $action['action_id'] );
		}

		// Get claim information
		$claim_info = $this->get_claim_info( $action['claim_id'] );

		return array(
			'id' => (int) $action['action_id'],
			'hook_name' => $action['hook'],
			'status' => array(
				'value' => $action['status'],
				'display' => $this->get_status_display( $action['status'] ),
				'color' => $this->get_status_color( $action['status'] )
			),
			'arguments' => array(
				'raw' => $action['args'],
				'parsed' => $args,
				'display' => $args_display,
				'is_serialized' => is_serialized( $action['args'] )
			),
			'group' => $group_info,
			'recurrence' => $recurrence,
			'scheduled_date' => array(
				'gmt' => $action['scheduled_date_gmt'],
				'local' => $action['scheduled_date_local'],
				'formatted' => $scheduled_date,
				'timestamp' => strtotime( $action['scheduled_date_gmt'] )
			),
			'last_attempt' => array(
				'gmt' => $action['last_attempt_gmt'],
				'local' => $action['last_attempt_local'],
				'formatted' => $last_attempt
			),
			'failure_count' => isset( $action['attempts'] ) ? (int) $action['attempts'] : 0,
			'claim' => $claim_info,
			'logs' => $logs,
			'human_readable' => array(
				'Hook Name' => $action['hook'],
				'Status' => $this->get_status_display( $action['status'] ),
				'Arguments' => $this->truncate_text( $args_display, 100 ),
				'Group' => $group_info['display_name'],
				'Recurrence' => $recurrence['display'],
				'Scheduled Date' => $scheduled_date,
				'Logs' => count( $logs ) . ' log entries'
			)
		);
	}

	/**
	 * Get action logs.
	 *
	 * @param int $action_id The action ID.
	 * @return array
	 */
	private function get_action_logs( int $action_id ): array {
		global $wpdb;

		$logs_query = "
			SELECT 
				log_id,
				message,
				log_date_gmt,
				log_date_local
			FROM {$wpdb->prefix}actionscheduler_logs
			WHERE action_id = %d
			ORDER BY log_date_gmt ASC
		";

		$logs = $wpdb->get_results( $wpdb->prepare( $logs_query, $action_id ), ARRAY_A );

		$processed_logs = array();
		foreach ( $logs as $log ) {
			$processed_logs[] = array(
				'log_id' => (int) $log['log_id'],
				'entry' => $log['message'],
				'level' => null,
				'created_date' => $this->format_date( $log['log_date_gmt'] ),
				'created_date_gmt' => $log['log_date_gmt'],
				'created_date_local' => $log['log_date_local']
			);
		}

		return $processed_logs;
	}

	/**
	 * Get claim information.
	 *
	 * @param int|null $claim_id The claim ID.
	 * @return array
	 */
	private function get_claim_info( $claim_id ): array {
		global $wpdb;

		if ( ! $claim_id ) {
			return array(
				'id' => null,
				'status' => 'unclaimed',
				'created_date' => null,
				'display' => 'Unclaimed'
			);
		}

		$claim_query = "
			SELECT 
				claim_id,
				date_created_gmt
			FROM {$wpdb->prefix}actionscheduler_claims
			WHERE claim_id = %d
		";

		$claim = $wpdb->get_row( $wpdb->prepare( $claim_query, $claim_id ), ARRAY_A );

		if ( ! $claim ) {
			return array(
				'id' => $claim_id,
				'status' => 'unknown',
				'created_date' => null,
				'display' => 'Unknown Claim'
			);
		}

		return array(
			'id' => (int) $claim['claim_id'],
			'status' => 'claimed',
			'created_date' => $this->format_date( $claim['date_created_gmt'] ),
			'created_date_gmt' => $claim['date_created_gmt'],
			'display' => 'Claim #' . $claim['claim_id']
		);
	}

	/**
	 * Get group information.
	 *
	 * @param string|null $slug The group slug.
	 * @return array
	 */
	private function get_group_info( $slug ): array {
		if ( ! $slug ) {
			return array(
				'slug' => null,
				'name' => null,
				'display_name' => 'No Group'
			);
		}

		return array(
			'slug' => $slug,
			'name' => null,
			'display_name' => $slug
		);
	}

	/**
	 * Get recurrence information.
	 *
	 * @param string|null $schedule The schedule value.
	 * @return array
	 */
	private function get_recurrence_info( $schedule ): array {
		$raw = $schedule;
		$type = 'single';
		$interval = 0;
		$display = 'Single execution';

		$maybe = maybe_unserialize( $schedule );
		if ( is_array( $maybe ) ) {
			if ( isset( $maybe['schedule'] ) ) {
				$type = (string) $maybe['schedule'];
			}
			if ( isset( $maybe['interval'] ) && is_numeric( $maybe['interval'] ) ) {
				$interval = (int) $maybe['interval'];
			}
			$display = $this->get_schedule_display( $type, $interval );
		}

		return array(
			'type' => $type,
			'schedule' => $schedule,
			'raw' => $raw,
			'display' => $display
		);
	}

	/**
	 * Get schedule display text.
	 *
	 * @param string $schedule The schedule type.
	 * @param int    $interval The interval.
	 * @return string
	 */
	private function get_schedule_display( string $schedule, int $interval = 0 ): string {
		$schedules = array(
			'every_minute' => 'Every minute',
			'every_5_minutes' => 'Every 5 minutes',
			'every_15_minutes' => 'Every 15 minutes',
			'every_30_minutes' => 'Every 30 minutes',
			'every_hour' => 'Every hour',
			'every_2_hours' => 'Every 2 hours',
			'every_4_hours' => 'Every 4 hours',
			'every_6_hours' => 'Every 6 hours',
			'every_12_hours' => 'Every 12 hours',
			'daily' => 'Daily',
			'weekly' => 'Weekly',
			'monthly' => 'Monthly',
			'yearly' => 'Yearly'
		);

		if ( isset( $schedules[ $schedule ] ) ) {
			return $schedules[ $schedule ];
		}

		if ( $interval > 0 ) {
			return "Every {$interval} seconds";
		}

		return ucfirst( str_replace( '_', ' ', $schedule ) );
	}

	/**
	 * Get status display text.
	 *
	 * @param string $status The status value.
	 * @return string
	 */
	private function get_status_display( string $status ): string {
		$status_map = array(
			'pending' => 'Pending',
			'running' => 'Running',
			'completed' => 'Completed',
			'failed' => 'Failed',
			'canceled' => 'Canceled'
		);

		return isset( $status_map[ $status ] ) ? $status_map[ $status ] : ucfirst( $status );
	}

	/**
	 * Get status color for display.
	 *
	 * @param string $status The status value.
	 * @return string
	 */
	private function get_status_color( string $status ): string {
		$color_map = array(
			'pending' => '#ffc107',   // Yellow
			'running' => '#17a2b8',   // Blue
			'completed' => '#28a745', // Green
			'failed' => '#dc3545',    // Red
			'canceled' => '#6c757d'   // Gray
		);

		return isset( $color_map[ $status ] ) ? $color_map[ $status ] : '#6c757d';
	}

	/**
	 * Format date for display.
	 *
	 * @param string $date_gmt The GMT date string.
	 * @return string
	 */
	private function format_date( string $date_gmt ): string {
		if ( ! $date_gmt ) {
			return 'N/A';
		}

		$timestamp = strtotime( $date_gmt );
		if ( $timestamp === false ) {
			return 'Invalid Date';
		}

		$now = time();
		$diff = $now - $timestamp;

		if ( $diff < 60 ) {
			return 'Just now';
		} elseif ( $diff < 3600 ) {
			$minutes = floor( $diff / 60 );
			return $minutes . ' minute' . ( $minutes > 1 ? 's' : '' ) . ' ago';
		} elseif ( $diff < 86400 ) {
			$hours = floor( $diff / 3600 );
			return $hours . ' hour' . ( $hours > 1 ? 's' : '' ) . ' ago';
		} elseif ( $diff < 604800 ) {
			$days = floor( $diff / 86400 );
			return $days . ' day' . ( $days > 1 ? 's' : '' ) . ' ago';
		} else {
			return date( 'M j, Y g:i A', $timestamp );
		}
	}

	/**
	 * Truncate text for display.
	 *
	 * @param string $text The text to truncate.
	 * @param int    $length The maximum length.
	 * @return string
	 */
	private function truncate_text( string $text, int $length ): string {
		if ( strlen( $text ) <= $length ) {
			return $text;
		}

		return substr( $text, 0, $length ) . '...';
	}

	/**
	 * Get actions summary statistics.
	 *
	 * @param string $status The status filter.
	 * @param string $group The group filter.
	 * @param string $hook The hook filter.
	 * @return array
	 */
	private function get_actions_summary( string $status, string $group, string $hook ): array {
		global $wpdb;

		$summary_query = "
			SELECT 
				status,
				COUNT(*) as count
			FROM {$wpdb->prefix}actionscheduler_actions a
			LEFT JOIN {$wpdb->prefix}actionscheduler_groups g ON a.group_id = g.group_id
			WHERE 1=1
		";

		$summary_params = array();

		if ( $status !== 'all' ) {
			$summary_query .= " AND a.status = %s";
			$summary_params[] = $status;
		}

		if ( ! empty( $group ) ) {
			$summary_query .= " AND g.slug LIKE %s";
			$summary_params[] = '%' . $wpdb->esc_like( $group ) . '%';
		}

		if ( ! empty( $hook ) ) {
			$summary_query .= " AND a.hook LIKE %s";
			$summary_params[] = '%' . $wpdb->esc_like( $hook ) . '%';
		}

		$summary_query .= " GROUP BY status ORDER BY status";

		$summary_results = $wpdb->get_results( $wpdb->prepare( $summary_query, $summary_params ), ARRAY_A );

		$summary = array(
			'total_actions' => 0,
			'by_status' => array()
		);

		foreach ( $summary_results as $result ) {
			$summary['by_status'][ $result['status'] ] = (int) $result['count'];
			$summary['total_actions'] += (int) $result['count'];
		}

		return $summary;
	}

	/**
	 * Check if Action Scheduler tables exist.
	 *
	 * @return bool
	 */
	private function action_scheduler_tables_exist(): bool {
		global $wpdb;

		$tables = array(
			$wpdb->prefix . 'actionscheduler_actions',
			$wpdb->prefix . 'actionscheduler_claims',
			$wpdb->prefix . 'actionscheduler_groups',
			$wpdb->prefix . 'actionscheduler_logs'
		);

		foreach ( $tables as $table ) {
			if ( $wpdb->get_var( "SHOW TABLES LIKE '{$table}'" ) !== $table ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Get the actual table structure to debug column names.
	 *
	 * @return array
	 */
	private function get_table_structure(): array {
		global $wpdb;

		$structure = array();

		// Check actions table structure
		$actions_columns = $wpdb->get_results( "DESCRIBE {$wpdb->prefix}actionscheduler_actions", ARRAY_A );
		$structure['actions'] = $actions_columns;

		// Check groups table structure
		$groups_columns = $wpdb->get_results( "DESCRIBE {$wpdb->prefix}actionscheduler_groups", ARRAY_A );
		$structure['groups'] = $groups_columns;

		// Check logs table structure
		$logs_columns = $wpdb->get_results( "DESCRIBE {$wpdb->prefix}actionscheduler_logs", ARRAY_A );
		$structure['logs'] = $logs_columns;

		// Check claims table structure
		$claims_columns = $wpdb->get_results( "DESCRIBE {$wpdb->prefix}actionscheduler_claims", ARRAY_A );
		$structure['claims'] = $claims_columns;

		return $structure;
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
