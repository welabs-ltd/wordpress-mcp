<?php
declare( strict_types=1 );

namespace Automattic\WordpressMcp\Tools;

use Automattic\WordpressMcp\Core\RegisterMcpTool;
use Exception;

/**
 * Class McpHookDebugger
 *
 * Provides WordPress hook debugging and management tools for developers.
 */
class McpHookDebugger {

    public function __construct() {
        add_action( 'wordpress_mcp_init', array( $this, 'register_tools' ) );
    }

    public function register_tools(): void {
        new RegisterMcpTool(
            array(
                'name'                => 'list_registered_hooks',
                'description'         => 'List all registered actions and filters for a specific hook with priorities and callbacks.',
                'type'                => 'read',
                'inputSchema'         => array(
                    'type'       => 'object',
                    'properties' => array(
                        'hook_name' => array(
                            'type'        => 'string',
                            'description' => 'The hook name to list (e.g., "init", "wp_head"). Leave empty to list all hooks.',
                            'default'     => '',
                        ),
                        'hook_type' => array(
                            'type'        => 'string',
                            'description' => 'Type of hook: "all", "actions", or "filters".',
                            'enum'        => array( 'all', 'actions', 'filters' ),
                            'default'     => 'all',
                        ),
                        'max_hooks' => array(
                            'type'        => 'integer',
                            'description' => 'Maximum number of hooks to return.',
                            'minimum'     => 0,
                            'default'     => 100,
                        ),
                    ),
                ),
                'callback'            => array( $this, 'list_registered_hooks' ),
                'permission_callback' => array( $this, 'permission_callback' ),
                'annotations'         => array(
                    'title'         => 'List Registered WordPress Hooks',
                    'readOnlyHint'  => true,
                    'openWorldHint' => false,
                ),
            )
        );
    }

    public function list_registered_hooks( array $args ): array {
        try {
            $hook_name = isset( $args['hook_name'] ) ? sanitize_text_field( $args['hook_name'] ) : '';
            $hook_type = isset( $args['hook_type'] ) ? sanitize_text_field( $args['hook_type'] ) : 'all';
            $max_hooks = isset( $args['max_hooks'] ) ? (int) $args['max_hooks'] : 100;

            global $wp_filter, $wp_actions;

            if ( ! empty( $hook_name ) ) {
                return $this->get_specific_hook_data( $hook_name );
            }

            $hooks_data = array();
            $count = 0;

            foreach ( $wp_filter as $hook_name => $hook_data ) {
                if ( $hook_type !== 'all' ) {
                    $is_action = isset( $wp_actions[ $hook_name ] );
                    if ( ( $hook_type === 'actions' && ! $is_action ) || ( $hook_type === 'filters' && $is_action ) ) {
                        continue;
                    }
                }

                $callbacks_data = array();
                foreach ( $hook_data->callbacks as $priority => $callbacks ) {
                    foreach ( $callbacks as $callback_id => $callback_data ) {
                        $callbacks_data[] = array(
                            'priority'      => $priority,
                            'callback_id'   => $callback_id,
                            'accepted_args' => $callback_data['accepted_args'],
                            'callback_type' => $this->get_callback_type( $callback_data['function'] ),
                        );
                    }
                }

                $hooks_data[] = array(
                    'hook_name'      => $hook_name,
                    'hook_type'      => isset( $wp_actions[ $hook_name ] ) ? 'action' : 'filter',
                    'total_callbacks' => count( $callbacks_data ),
                    'priorities'     => array_keys( $hook_data->callbacks ),
                    'callbacks'      => $callbacks_data,
                );

                $count++;
                if ( $max_hooks > 0 && $count >= $max_hooks ) {
                    break;
                }
            }

            return array(
                'success'      => true,
                'total_hooks'  => count( $hooks_data ),
                'hook_type'    => $hook_type,
                'hooks'        => $hooks_data,
            );

        } catch ( Exception $e ) {
            return array(
                'success' => false,
                'error'   => 'Exception: ' . $e->getMessage(),
            );
        }
    }

    private function get_specific_hook_data( string $hook_name ): array {
        global $wp_filter;

        if ( ! isset( $wp_filter[ $hook_name ] ) ) {
            return array(
                'success' => false,
                'error'   => "Hook '{$hook_name}' not found.",
            );
        }

        $hook_data = $wp_filter[ $hook_name ];
        $callbacks_data = array();

        foreach ( $hook_data->callbacks as $priority => $callbacks ) {
            foreach ( $callbacks as $callback_id => $callback_data ) {
                $callbacks_data[] = array(
                    'priority'      => $priority,
                    'callback_id'   => $callback_id,
                    'accepted_args' => $callback_data['accepted_args'],
                    'callback_type' => $this->get_callback_type( $callback_data['function'] ),
                );
            }
        }

        usort( $callbacks_data, function( $a, $b ) {
            return $a['priority'] - $b['priority'];
        } );

        return array(
            'success'        => true,
            'hook_name'      => $hook_name,
            'total_callbacks' => count( $callbacks_data ),
            'callbacks'      => $callbacks_data,
        );
    }

    private function get_callback_type( $callback ): string {
        if ( is_string( $callback ) ) {
            return 'function';
        } elseif ( is_array( $callback ) ) {
            if ( is_object( $callback[0] ) ) {
                return 'method';
            } else {
                return 'static_method';
            }
        } elseif ( is_object( $callback ) ) {
            return 'invokable';
        }
        return 'unknown';
    }

    public function permission_callback(): bool {
        return current_user_can( 'manage_options' );
    }
}
