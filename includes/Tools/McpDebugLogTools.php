<?php //phpcs:ignore
declare( strict_types=1 );

namespace Automattic\WordpressMcp\Tools;

use Automattic\WordpressMcp\Core\RegisterMcpTool;

/**
 * Class McpDebugLogTools
 *
 * @package Automattic\WordpressMcp\Tools
 */
class McpDebugLogTools {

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
				'name'                => 'get_debug_log',
				'description'         => 'Get the last debug log entries from WordPress debug.log file. Returns the most recent log entries with timestamps and log levels.',
				'type'                => 'read',
				'inputSchema'         => array(
					'type' => 'object',
					'properties' => array(
						'lines' => array(
							'type' => 'integer',
							'description' => 'Number of last lines to retrieve (default: 50, max: 500)',
							'default' => 50,
							'minimum' => 1,
							'maximum' => 500
						),
						'level' => array(
							'type' => 'string',
							'description' => 'Filter logs by level (debug, info, warning, error, fatal)',
							'enum' => array('debug', 'info', 'warning', 'error', 'fatal', 'all'),
							'default' => 'all'
						)
					)
				),
				'callback'            => array( $this, 'get_debug_log' ),
				'permission_callback' => array( $this, 'permission_callback' ),
				'annotations'         => array(
					'title'         => 'Get Debug Log',
					'readOnlyHint'  => true,
					'openWorldHint' => false,
				),
			)
		);

		new RegisterMcpTool(
			array(
				'name'                => 'get_debug_log_summary',
				'description'         => 'Get a summary of debug log including total entries, file size, last modified, and error counts by level.',
				'type'                => 'read',
				'inputSchema'         => array(
					'type' => 'object',
				),
				'callback'            => array( $this, 'get_debug_log_summary' ),
				'permission_callback' => array( $this, 'permission_callback' ),
				'annotations'         => array(
					'title'         => 'Get Debug Log Summary',
					'readOnlyHint'  => true,
					'openWorldHint' => false,
				),
			)
		);
	}

	/**
	 * Get debug log entries.
	 *
	 * @param array $args The arguments.
	 * @return array
	 */
	public function get_debug_log( array $args ): array {
		$lines = isset( $args['lines'] ) ? (int) $args['lines'] : 50;
		$level = isset( $args['level'] ) ? $args['level'] : 'all';
		
		// Ensure lines is within bounds
		$lines = max( 1, min( 500, $lines ) );
		
		// Check if WP_DEBUG_LOG is enabled
		if ( ! defined( 'WP_DEBUG_LOG' ) || ! WP_DEBUG_LOG ) {
			return array(
				'error' => 'WordPress debug logging is not enabled',
				'wp_debug_log' => defined( 'WP_DEBUG_LOG' ) ? WP_DEBUG_LOG : 'not defined',
				'entries' => array(),
				'total_lines' => 0
			);
		}
		
		// Get the debug log file path
		$debug_log_path = $this->get_debug_log_path();
		
		if ( ! file_exists( $debug_log_path ) ) {
			return array(
				'error' => 'Debug log file not found',
				'path' => $debug_log_path,
				'wp_debug_log' => WP_DEBUG_LOG,
				'entries' => array(),
				'total_lines' => 0
			);
		}

		$file_size = filesize( $debug_log_path );
		if ( $file_size === 0 ) {
			return array(
				'info' => 'Debug log file is empty',
				'path' => $debug_log_path,
				'entries' => array(),
				'total_lines' => 0
			);
		}

		// Read the file
		$content = file_get_contents( $debug_log_path );
		if ( $content === false ) {
			return array(
				'error' => 'Unable to read debug log file',
				'path' => $debug_log_path,
				'entries' => array(),
				'total_lines' => 0
			);
		}

		// Split into lines and get the last N lines
		$all_lines = explode( "\n", $content );
		$all_lines = array_filter( $all_lines, 'trim' ); // Remove empty lines
		$total_lines = count( $all_lines );
		
		// Get the last N lines
		$last_lines = array_slice( $all_lines, -$lines );
		
		$entries = array();
		foreach ( $last_lines as $line ) {
			$entry = $this->parse_log_line( $line );
			
			// Filter by level if specified
			if ( $level !== 'all' && $entry['level'] !== $level ) {
				continue;
			}
			
			$entries[] = $entry;
		}

		return array(
			'path' => $debug_log_path,
			'wp_debug_log' => WP_DEBUG_LOG,
			'file_size' => $this->format_bytes( $file_size ),
			'file_size_bytes' => $file_size,
			'total_lines' => $total_lines,
			'requested_lines' => $lines,
			'filtered_level' => $level,
			'entries' => $entries,
			'last_modified' => date( 'Y-m-d H:i:s', filemtime( $debug_log_path ) )
		);
	}

	/**
	 * Get debug log summary.
	 *
	 * @return array
	 */
	public function get_debug_log_summary(): array {
		// Check if WP_DEBUG_LOG is enabled
		if ( ! defined( 'WP_DEBUG_LOG' ) || ! WP_DEBUG_LOG ) {
			return array(
				'error' => 'WordPress debug logging is not enabled',
				'wp_debug_log' => defined( 'WP_DEBUG_LOG' ) ? WP_DEBUG_LOG : 'not defined',
				'summary' => array()
			);
		}
		
		// Get the debug log file path
		$debug_log_path = $this->get_debug_log_path();
		
		if ( ! file_exists( $debug_log_path ) ) {
			return array(
				'error' => 'Debug log file not found',
				'path' => $debug_log_path,
				'wp_debug_log' => WP_DEBUG_LOG,
				'summary' => array()
			);
		}

		$file_size = filesize( $debug_log_path );
		$last_modified = filemtime( $debug_log_path );
		
		if ( $file_size === 0 ) {
			return array(
				'info' => 'Debug log file is empty',
				'path' => $debug_log_path,
				'summary' => array(
					'file_size' => '0 B',
					'file_size_bytes' => 0,
					'total_entries' => 0,
					'last_modified' => date( 'Y-m-d H:i:s', $last_modified ),
					'levels' => array(
						'debug' => 0,
						'info' => 0,
						'warning' => 0,
						'error' => 0,
						'fatal' => 0
					)
				)
			);
		}

		// Read the file for analysis
		$content = file_get_contents( $debug_log_path );
		if ( $content === false ) {
			return array(
				'error' => 'Unable to read debug log file',
				'path' => $debug_log_path,
				'summary' => array()
			);
		}

		$lines = explode( "\n", $content );
		$lines = array_filter( $lines, 'trim' );
		$total_entries = count( $lines );
		
		// Count by level
		$levels = array(
			'debug' => 0,
			'info' => 0,
			'warning' => 0,
			'error' => 0,
			'fatal' => 0
		);
		
		foreach ( $lines as $line ) {
			$entry = $this->parse_log_line( $line );
			if ( isset( $levels[ $entry['level'] ] ) ) {
				$levels[ $entry['level'] ]++;
			}
		}

		return array(
			'path' => $debug_log_path,
			'wp_debug_log' => WP_DEBUG_LOG,
			'summary' => array(
				'file_size' => $this->format_bytes( $file_size ),
				'file_size_bytes' => $file_size,
				'total_entries' => $total_entries,
				'last_modified' => date( 'Y-m-d H:i:s', $last_modified ),
				'levels' => $levels,
				'most_recent_entry' => $total_entries > 0 ? $this->parse_log_line( end( $lines ) ) : null
			)
		);
	}

	/**
	 * Get the debug log file path based on WordPress configuration.
	 *
	 * @return string
	 */
	private function get_debug_log_path(): string {
		// If WP_DEBUG_LOG is set to a custom path, use that
		if ( defined( 'WP_DEBUG_LOG' ) && is_string( WP_DEBUG_LOG ) && WP_DEBUG_LOG !== true ) {
			return WP_DEBUG_LOG;
		}
		
		// If WP_DEBUG_LOG is true or not set, use default path
		return WP_CONTENT_DIR . '/debug.log';
	}

	/**
	 * Parse a single log line.
	 *
	 * @param string $line The log line.
	 * @return array
	 */
	private function parse_log_line( string $line ): array {
		// WordPress debug log format: [Date Time] Message
		// Also handles: [Date Time] [WordPress MCP] [Date Time] [WPMCP JWT Auth] Message
		$pattern = '/^\[([^\]]+)\]\s*(?:\[([^\]]+)\]\s*\[([^\]]+)\]\s*\[([^\]]+)\]\s*(.*)|\[([^\]]+)\]\s*(.*)|(.*))$/';
		
		if ( preg_match( $pattern, $line, $matches ) ) {
			$timestamp = $matches[1];
			
			// Check if it's a WordPress MCP log with multiple brackets
			if ( !empty( $matches[2] ) && !empty( $matches[3] ) && !empty( $matches[4] ) ) {
				$component = $matches[2];
				$sub_component = $matches[3];
				$level = $matches[4];
				$message = $matches[5];
				
				return array(
					'timestamp' => $timestamp,
					'component' => $component,
					'sub_component' => $sub_component,
					'level' => strtolower( $level ),
					'message' => $message,
					'raw_line' => $line
				);
			}
			// Check if it's a simple bracketed message
			elseif ( !empty( $matches[6] ) ) {
				$level = $matches[6];
				$message = $matches[7];
				
				return array(
					'timestamp' => $timestamp,
					'component' => null,
					'sub_component' => null,
					'level' => strtolower( $level ),
					'message' => $message,
					'raw_line' => $line
				);
			}
			// Check if it's a plain message
			elseif ( !empty( $matches[8] ) ) {
				$message = $matches[8];
				
				// Try to detect level from message content
				$level = $this->detect_log_level( $message );
				
				return array(
					'timestamp' => $timestamp,
					'component' => null,
					'sub_component' => null,
					'level' => $level,
					'message' => $message,
					'raw_line' => $line
				);
			}
		}
		
		// If it doesn't match the expected format, treat as unknown
		return array(
			'timestamp' => null,
			'component' => null,
			'sub_component' => null,
			'level' => 'unknown',
			'message' => $line,
			'raw_line' => $line
		);
	}

	/**
	 * Detect log level from message content.
	 *
	 * @param string $message The message to analyze.
	 * @return string
	 */
	private function detect_log_level( string $message ): string {
		$message_lower = strtolower( $message );
		
		if ( strpos( $message_lower, 'fatal' ) !== false || strpos( $message_lower, 'critical' ) !== false ) {
			return 'fatal';
		}
		
		if ( strpos( $message_lower, 'error' ) !== false ) {
			return 'error';
		}
		
		if ( strpos( $message_lower, 'warning' ) !== false ) {
			return 'warning';
		}
		
		if ( strpos( $message_lower, 'deprecated' ) !== false ) {
			return 'warning';
		}
		
		if ( strpos( $message_lower, 'notice' ) !== false ) {
			return 'info';
		}
		
		if ( strpos( $message_lower, 'starting' ) !== false || strpos( $message_lower, 'complete' ) !== false ) {
			return 'info';
		}
		
		return 'debug';
	}

	/**
	 * Format bytes to human readable format.
	 *
	 * @param int $bytes The bytes to format.
	 * @return string
	 */
	private function format_bytes( int $bytes ): string {
		$units = array( 'B', 'KB', 'MB', 'GB' );
		$bytes = max( $bytes, 0 );
		$pow = floor( ( $bytes ? log( $bytes ) : 0 ) / log( 1024 ) );
		$pow = min( $pow, count( $units ) - 1 );
		
		$bytes /= pow( 1024, $pow );
		
		return round( $bytes, 2 ) . ' ' . $units[ $pow ];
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
