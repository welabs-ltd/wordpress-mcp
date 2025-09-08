<?php //phpcs:ignore
declare( strict_types=1 );

namespace Automattic\WordpressMcp\Tools;

use Automattic\WordpressMcp\Core\RegisterMcpTool;

/**
 * MCP Tool for managing Dokan settings
 */
class McpDokanSettings {

    /**
     * Constructor
     */
    public function __construct() {
        add_action( 'wordpress_mcp_init', array( $this, 'register_tools' ) );
    }

    /**
     * Register the MCP tools
     */
    public function register_tools(): void {
        // Only register tools if WooCommerce is active.
		if ( ! $this->is_dokan_active() ) {
			return;
		}

        // Get All Dokan Settings.
		// new RegisterMcpTool(
		// 	array(
		// 		'name'        => 'get_all_dokan_settings',
		// 		'description' => 'Get all Dokan settings organized by sections',
		// 		'type'        => 'read',
		// 		'rest_alias'  => array(
		// 			'route'  => '/dokan/v1/settings',
		// 			'method' => 'GET',
		// 		),
		// 		'annotations' => array(
		// 			'title'         => 'Get All Dokan Settings',
		// 			'readOnlyHint'  => true,
		// 			'openWorldHint' => false,
		// 		),
		// 	)
		// );

		// Get Dokan admin general settings (option_name: dokan_general).
		new RegisterMcpTool(
			array(
				'name'                => 'get_dokan_general_settings',
				'description'         => 'Get Dokan admin general settings (option_name: dokan_general)',
				'type'                => 'read',
                'inputSchema'         => array(
					'type' => 'object',
				),
				'callback'            => array( $this, 'get_dokan_general_settings' ),
				'permission_callback' => array( $this, 'permission_callback' ),
				'annotations'         => array(
					'title'         => 'Get Dokan General Settings',
					'readOnlyHint'  => true,
					'openWorldHint' => false,
				),
			)
		);

		// Get ALL Dokan admin settings section-wise with values.
		new RegisterMcpTool(
			array(
				'name'                => 'get_all_dokan_admin_settings',
				'description'         => 'Get all Dokan admin settings organized by section (e.g., dokan_general, dokan_selling, etc.)',
				'type'                => 'read',
				'inputSchema'         => array(
					'type' => 'object',
				),
				'callback'            => array( $this, 'get_all_dokan_admin_settings' ),
				'permission_callback' => array( $this, 'permission_callback' ),
				'annotations'         => array(
					'title'         => 'Get All Dokan Admin Settings',
					'readOnlyHint'  => true,
					'openWorldHint' => false,
				),
			)
		);

        // Register get_dokan_section_settings tool
        new RegisterMcpTool(
            array(
                'name'                => 'get_dokan_section_settings',
                'description'         => 'Get all settings for a specific Dokan section',
                'type'                => 'read',
                'inputSchema'         => array(
                    'type' => 'object',
                    'properties' => array(
                        'section' => array(
                            'type' => 'string',
                            'description' => 'Section name to retrieve (e.g., general, store, payment, etc.)'
                        )
                    ),
                    'required' => array('section')
                ),
                'callback'            => array( $this, 'get_dokan_section_settings' ),
                'permission_callback' => array( $this, 'permission_callback' ),
                'annotations'         => array(
                    'title'         => 'Get Dokan Section Settings',
                    'readOnlyHint'  => true,
                    'openWorldHint' => false,
                ),
            )
        );

        // Register get_dokan_setting_value tool
        new RegisterMcpTool(
            array(
                'name'                => 'get_dokan_setting_value',
                'description'         => 'Get a specific Dokan setting value by key',
                'type'                => 'read',
                'inputSchema'         => array(
                    'type' => 'object',
                    'properties' => array(
                        'key' => array(
                            'type' => 'string',
                            'description' => 'Setting key to retrieve'
                        ),
                        'section' => array(
                            'type' => 'string',
                            'description' => 'Section name (optional, will search all sections if not provided)'
                        )
                    ),
                    'required' => array('key')
                ),
                'callback'            => array( $this, 'get_dokan_setting_value' ),
                'permission_callback' => array( $this, 'permission_callback' ),
                'annotations'         => array(
                    'title'         => 'Get Dokan Setting Value',
                    'readOnlyHint'  => true,
                    'openWorldHint' => false,
                ),
            )
        );

        // Register update_dokan_setting tool
        new RegisterMcpTool(
            array(
                'name'                => 'update_dokan_setting',
                'description'         => 'Update a specific Dokan setting value',
                'type'                => 'update',
                'inputSchema'         => array(
                    'type' => 'object',
                    'properties' => array(
                        'key' => array(
                            'type' => 'string',
                            'description' => 'Setting key to update'
                        ),
                        'value' => array(
                            'type' => 'string',
                            'description' => 'New value for the setting (can be string, boolean, or number)'
                        ),
                        'section' => array(
                            'type' => 'string',
                            'description' => 'Section name (defaults to general if not provided)'
                        )
                    ),
                    'required' => array('key', 'value')
                ),
                'callback'            => array( $this, 'update_dokan_setting' ),
                'permission_callback' => array( $this, 'permission_callback' ),
                'annotations'         => array(
                    'title'         => 'Update Dokan Setting',
                    'readOnlyHint'  => false,
                    'openWorldHint' => false,
                ),
            )
        );
    }



    /**
     * Get all settings for a specific Dokan section
     */
    public function get_dokan_section_settings( $args ): array {
        try {
            $section = isset( $args['section'] ) ? sanitize_text_field( $args['section'] ) : '';
            
            if (empty($section)) {
                return array(
                    'error' => 'Section name is required',
                    'available_sections' => $this->get_available_dokan_sections()
                );
            }
            
            $option_name = 'dokan_' . $section;
            $settings = get_option($option_name, array());
            
            return array(
                'section' => $section,
                'option_name' => $option_name,
                'settings' => $settings,
                'settings_count' => is_array($settings) ? count($settings) : 1,
                'is_array' => is_array($settings)
            );
        } catch (\Exception $e) {
            return array(
                'error' => 'Exception occurred: ' . $e->getMessage(),
                'section' => $section ?? '',
                'option_name' => isset($section) ? 'dokan_' . $section : '',
                'settings' => array(),
                'settings_count' => 0,
                'is_array' => false
            );
        }
    }

    /**
     * Get a specific Dokan setting value by key
     */
    public function get_dokan_setting_value( $args ): array {
        try {
            $key = isset( $args['key'] ) ? sanitize_text_field( $args['key'] ) : '';
            $section = isset( $args['section'] ) ? sanitize_text_field( $args['section'] ) : '';
            
            if (empty($key)) {
                return array(
                    'error' => 'Setting key is required'
                );
            }
            
            if (!empty($section)) {
                // Search in specific section
                $option_name = 'dokan_' . $section;
                $settings = get_option($option_name, array());
                
                if (isset($settings[$key])) {
                    return array(
                        'key' => $key,
                        'section' => $section,
                        'value' => $settings[$key],
                        'option_name' => $option_name,
                        'found_in_section' => true
                    );
                }
            } else {
                // Search in all Dokan sections
                global $wpdb;
                
                if (!$wpdb) {
                    return array(
                        'error' => 'Database connection not available',
                        'key' => $key,
                        'section' => $section ?: 'all',
                        'value' => null,
                        'found_in_section' => false
                    );
                }
                
                $dokan_options = $wpdb->get_results(
                    "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE 'dokan_%'",
                    ARRAY_A
                );
                
                if ($wpdb->last_error) {
                    return array(
                        'error' => 'Database query failed: ' . $wpdb->last_error,
                        'key' => $key,
                        'section' => $section ?: 'all',
                        'value' => null,
                        'found_in_section' => false
                    );
                }
                
                foreach ($dokan_options as $option) {
                    $option_value = maybe_unserialize($option['option_value']);
                    
                    if (is_array($option_value) && isset($option_value[$key])) {
                        $section_name = str_replace('dokan_', '', $option['option_name']);
                        
                        return array(
                            'key' => $key,
                            'section' => $section_name,
                            'value' => $option_value[$key],
                            'option_name' => $option['option_name'],
                            'found_in_section' => true
                        );
                    }
                }
            }
            
            return array(
                'key' => $key,
                'section' => $section ?: 'all',
                'value' => null,
                'found_in_section' => false,
                'message' => 'Setting not found'
            );
        } catch (\Exception $e) {
            return array(
                'error' => 'Exception occurred: ' . $e->getMessage(),
                'key' => $key ?? '',
                'section' => $section ?: 'all',
                'value' => null,
                'found_in_section' => false
            );
        }
    }

    /**
     * Update a specific Dokan setting value
     */
    public function update_dokan_setting( $args ): array {
        try {
            $key = isset( $args['key'] ) ? sanitize_text_field( $args['key'] ) : '';
            $value = isset( $args['value'] ) ? $args['value'] : '';
            $section = isset( $args['section'] ) ? sanitize_text_field( $args['section'] ) : 'general';
            
            if (empty($key)) {
                return array(
                    'error' => 'Setting key is required'
                );
            }
            
            // Validate and sanitize the value based on its type
            if (is_bool($value)) {
                $sanitized_value = (bool) $value;
            } elseif (is_numeric($value)) {
                $sanitized_value = is_float($value) ? (float) $value : (int) $value;
            } else {
                // Handle string representations of boolean and numeric values
                $lower_value = strtolower(trim($value));
                if (in_array($lower_value, ['true', 'false', '1', '0', 'yes', 'no', 'on', 'off'])) {
                    $sanitized_value = in_array($lower_value, ['true', '1', 'yes', 'on']);
                } elseif (is_numeric($value)) {
                    $sanitized_value = is_float($value) ? (float) $value : (int) $value;
                } else {
                    $sanitized_value = sanitize_text_field($value);
                }
            }
            
            $option_name = 'dokan_' . $section;
            $current_settings = get_option($option_name, array());
            
            // Store previous value
            $previous_value = isset($current_settings[$key]) ? $current_settings[$key] : null;
            
            // Update the setting
            $current_settings[$key] = $sanitized_value;
            
            // Save the updated settings
            $updated = update_option($option_name, $current_settings);
            
            if ($updated) {
                return array(
                    'success' => true,
                    'message' => 'Setting updated successfully',
                    'key' => $key,
                    'section' => $section,
                    'previous_value' => $previous_value,
                    'new_value' => $sanitized_value,
                    'option_name' => $option_name,
                    'value_type' => gettype($sanitized_value)
                );
            } else {
                return array(
                    'success' => false,
                    'error' => 'Failed to update setting',
                    'key' => $key,
                    'section' => $section,
                    'attempted_value' => $sanitized_value
                );
            }
        } catch (\Exception $e) {
            return array(
                'success' => false,
                'error' => 'Exception occurred: ' . $e->getMessage(),
                'key' => $key ?? '',
                'section' => $section ?? 'general',
                'attempted_value' => $value ?? ''
            );
        }
    }

    /**
     * Get Dokan admin general settings (section: general, option_name: dokan_general)
     */
    public function get_dokan_general_settings( $args ): array {
        try {
            $option_name = 'dokan_general';
            $settings    = get_option( $option_name, array() );

            return array(
                'section'        => 'general',
                'option_name'    => $option_name,
                'settings'       => is_array( $settings ) ? $settings : array(),
                'settings_count' => is_array( $settings ) ? count( $settings ) : 0,
                'is_array'       => is_array( $settings ),
            );
        } catch ( \Exception $e ) {
            return array(
                'error'          => 'Exception occurred: ' . $e->getMessage(),
                'section'        => 'general',
                'option_name'    => 'dokan_general',
                'settings'       => array(),
                'settings_count' => 0,
                'is_array'       => false,
            );
        }
    }

    /**
     * Get ALL Dokan admin settings organized by section with values.
     * Mirrors Dokan admin Settings::get_settings_value() behavior.
     */
    public function get_all_dokan_admin_settings( $args ): array {
        try {
            // Discover sections via Dokan Admin Settings class if available; fallback to DB scan.
            $sections = array();
            $fields_by_section = array();
            $sanitizer = null;
            if ( class_exists( '\\WeDevs\\Dokan\\Admin\\Settings' ) ) {
                $settings_admin = new \WeDevs\Dokan\Admin\Settings();
                if ( method_exists( $settings_admin, 'get_settings_sections' ) ) {
                    foreach ( $settings_admin->get_settings_sections() as $section ) {
                        if ( ! empty( $section['id'] ) ) {
                            $sections[] = $section['id'];
                        }
                    }
                }
                // Load full field registry to include defaults for every key
                if ( method_exists( $settings_admin, 'get_settings_fields' ) ) {
                    $fields_by_section = $settings_admin->get_settings_fields();
                }
                // Reuse Dokan's sanitize helper when available
                if ( method_exists( $settings_admin, 'sanitize_options' ) ) {
                    $sanitizer = array( $settings_admin, 'sanitize_options' );
                }
            }

            if ( empty( $sections ) ) {
                // Fallback: scan wp_options for dokan_* option names.
                global $wpdb;
                $rows = $wpdb->get_results( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'dokan_%'", ARRAY_A );
                foreach ( $rows as $row ) {
                    $sections[] = $row['option_name'];
                }
            }

            $sections = array_values( array_unique( $sections ) );

            $result_sections = array();
            foreach ( $sections as $section_id ) {
                $option_name = $section_id; // Dokan sections already have dokan_ prefix
                $stored      = get_option( $option_name, array() );
                $stored      = is_array( $stored ) ? $stored : array();

                // Gather all declared fields for this section (to expose every available key with a value)
                $declared_fields = isset( $fields_by_section[ $option_name ] ) && is_array( $fields_by_section[ $option_name ] )
                    ? $fields_by_section[ $option_name ]
                    : array();

                $merged = array();
                foreach ( $declared_fields as $field_key => $field_def ) {
                    // Skip visual-only containers like sub_section
                    $type    = isset( $field_def['type'] ) ? (string) $field_def['type'] : '';
                    $default = isset( $field_def['default'] ) ? $field_def['default'] : '';

                    // For multi-check defaults defined as arrays, keep array default; otherwise scalar/string defaults
                    if ( array_key_exists( $field_key, $stored ) ) {
                        $merged[ $field_key ] = $stored[ $field_key ];
                    } else {
                        $merged[ $field_key ] = $default;
                    }
                }

                // Include any extra keys that exist in DB but are not in declared fields
                foreach ( $stored as $k => $v ) {
                    if ( ! array_key_exists( $k, $merged ) ) {
                        $merged[ $k ] = $v;
                    }
                }

                // Apply Dokan's sanitize/read transformations if available
                if ( is_callable( $sanitizer ) ) {
                    $merged = call_user_func( $sanitizer, $merged, 'read' );
                }
                // Let Dokan filters augment values to mirror admin output
                $final = apply_filters( 'dokan_get_settings_values', $merged, $option_name );

                $result_sections[ $option_name ] = array(
                    'section'        => str_replace( 'dokan_', '', $option_name ),
                    'option_name'    => $option_name,
                    'settings'       => $final,
                    'settings_count' => is_array( $final ) ? count( $final ) : 0,
                    'is_array'       => is_array( $final ),
                );
            }

            ksort( $result_sections );

            return array(
                'total_sections'     => count( $result_sections ),
                'available_sections' => array_map( function( $k ) { return str_replace( 'dokan_', '', $k ); }, array_keys( $result_sections ) ),
                'sections'           => $result_sections,
            );
        } catch ( \Exception $e ) {
            return array(
                'error' => 'Exception occurred: ' . $e->getMessage(),
                'total_sections' => 0,
                'available_sections' => array(),
                'sections' => array(),
            );
        }
    }

    /**
     * Get available Dokan sections
     */
    private function get_available_dokan_sections(): array {
        global $wpdb;
        
        $dokan_options = $wpdb->get_results(
            "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'dokan_%'",
            ARRAY_A
        );
        
        $sections = array();
        foreach ($dokan_options as $option) {
            $sections[] = str_replace('dokan_', '', $option['option_name']);
        }
        
        return $sections;
    }

    /**
     * Permission callback for all tools
     */
    public function permission_callback(): bool {
        return current_user_can( 'manage_options' );
    }

    /**
	 * Checks if WooCommerce is active.
	 *
	 * @return bool True if WooCommerce is active, false otherwise.
	 */
	private function is_dokan_active(): bool {
		return class_exists( 'WooCommerce' );
	}
}
