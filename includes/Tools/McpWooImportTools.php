<?php //phpcs:ignore
declare( strict_types=1 );

namespace Automattic\WordpressMcp\Tools;

use Automattic\WordpressMcp\Core\RegisterMcpTool;

/**
 * MCP Tool: WooCommerce Sample Products Importer
 */
class McpWooImportTools {

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'wordpress_mcp_init', array( $this, 'register_tools' ) );
	}

	/**
	 * Register tools
	 */
	public function register_tools(): void {
		if ( ! $this->is_woocommerce_active() ) {
			return;
		}

		new RegisterMcpTool(
			array(
				'name'                => 'wc_import_sample_products',
				'description'         => 'Import WooCommerce sample products from woocommerce/sample-data/sample_products.csv',
				'type'                => 'create',
				'inputSchema'         => array(
					'type'       => 'object',
					'properties' => array(
						'dryRun' => array(
							'type'        => 'boolean',
							'description' => 'If true, parses the CSV and returns counts without creating products.'
						),
						'publish' => array(
							'type'        => 'boolean',
							'description' => 'If true, set imported products status to publish.'
						),
						'importImages' => array(
							'type'        => 'boolean',
							'description' => 'If true, attach images referenced in CSV; uploads local sample images if needed.'
						),
					),
				),
				'callback'            => array( $this, 'import_woocommerce_sample_products' ),
				'permission_callback' => function() { return current_user_can( 'manage_woocommerce' ); },
				'annotations'         => array(
					'title'           => 'Import Sample Products (CSV)',
					'readOnlyHint'    => false,
					'destructiveHint' => false,
					'idempotentHint'  => false,
					'openWorldHint'   => false,
				),
			)
		);
	}

	/**
	 * Import WooCommerce sample products from the bundled CSV file.
	 *
	 * @param array $args { dryRun?: bool }
	 * @return array
	 */
	public function import_woocommerce_sample_products( array $args ): array {
		try {
			if ( ! $this->is_woocommerce_active() ) {
				return array( 'error' => 'WooCommerce is not active' );
			}

			$wc_plugin_dir = WP_PLUGIN_DIR . '/woocommerce';
			$csv_path      = $wc_plugin_dir . '/sample-data/sample_products.csv';

			if ( ! file_exists( $csv_path ) || ! is_readable( $csv_path ) ) {
				return array(
					'error' => 'Sample CSV not found or not readable',
					'path'  => $csv_path,
				);
			}

			$dry_run      = isset( $args['dryRun'] ) ? (bool) $args['dryRun'] : false;
			$do_publish   = isset( $args['publish'] ) ? (bool) $args['publish'] : true;
			$with_images  = isset( $args['importImages'] ) ? (bool) $args['importImages'] : true;

			if ( ! class_exists( 'WC_Product_CSV_Importer' ) ) {
				$importer_file = $wc_plugin_dir . '/includes/import/class-wc-product-csv-importer.php';
				if ( file_exists( $importer_file ) ) {
					require_once $importer_file;
				} else {
					return array( 'error' => 'WooCommerce CSV importer class not found', 'path' => $importer_file );
				}
			}

			$import_args = array(
				'delimiter'        => ',',
				'mapping'          => array(),
				'parse'            => true,
				'start_pos'        => 0,
				'end_pos'          => -1,
				'lines'            => 0,
				'update_existing'  => false,
				'prevent_timeouts' => true,
			);

			if ( function_exists( 'wc_set_time_limit' ) ) {
				wc_set_time_limit( 0 );
			}
			@set_time_limit( 0 );

			$importer = new \WC_Product_CSV_Importer( $csv_path, $import_args );

			if ( $dry_run ) {
				$rows = $importer->get_raw_data();
				return array(
					'success'   => true,
					'dryRun'    => true,
					'row_count' => is_array( $rows ) ? count( $rows ) : 0,
				);
			}

			$result = $importer->import();

			// Optional post-processing: set status to publish and ensure images exist/attached.
			$processed = $this->post_process_import( $csv_path, $do_publish, $with_images );

			return array(
				'success'        => true,
				'file'           => $csv_path,
				'imported'       => isset( $result['imported'] ) ? (int) $result['imported'] : 0,
				'updated'        => isset( $result['updated'] ) ? (int) $result['updated'] : 0,
				'skipped'        => isset( $result['skipped'] ) ? (int) $result['skipped'] : 0,
				'failed'         => isset( $result['failed'] ) ? (int) $result['failed'] : 0,
				'errors'         => isset( $result['errors'] ) ? $result['errors'] : array(),
				'post_processed' => $processed,
			);
		} catch ( \Exception $e ) {
			return array(
				'success' => false,
				'error'   => 'Exception: ' . $e->getMessage(),
			);
		}
	}

	/**
	 * Post-process imported products: publish and attach images.
	 */
	private function post_process_import( string $csv_path, bool $do_publish, bool $with_images ): array {
		$summary = array(
			'published'     => 0,
			'images_set'    => 0,
			'rows_scanned'  => 0,
			'errors'        => array(),
		);

		// Parse CSV quickly to map SKU/name to images data.
		if ( ( $handle = fopen( $csv_path, 'r' ) ) === false ) {
			return $summary;
		}

		$headers = fgetcsv( $handle );
		if ( ! is_array( $headers ) ) {
			fclose( $handle );
			return $summary;
		}

		$header_map = array();
		foreach ( $headers as $index => $name ) {
			$header_map[ strtolower( trim( (string) $name ) ) ] = $index;
		}

		$wc_plugin_dir = WP_PLUGIN_DIR . '/woocommerce';
		$sample_dir    = $wc_plugin_dir . '/sample-data/';

		while ( ( $row = fgetcsv( $handle ) ) !== false ) {
			$summary['rows_scanned']++;
			$sku   = $this->csv_get( $row, $header_map, 'sku' );
			$name  = $this->csv_get( $row, $header_map, 'name' );
			$img   = $this->csv_get( $row, $header_map, 'images' );

			$product = null;
			if ( $sku ) {
				$product_id = wc_get_product_id_by_sku( $sku );
				if ( $product_id ) {
					$product = wc_get_product( $product_id );
				}
			}
			if ( ! $product && $name ) {
				$product_id = $this->find_product_by_name( $name );
				if ( $product_id ) {
					$product = wc_get_product( $product_id );
				}
			}
			if ( ! $product ) {
				continue;
			}

			$changed = false;
			if ( $do_publish && 'publish' !== $product->get_status() ) {
				$product->set_status( 'publish' );
				$changed = true;
				$summary['published']++;
			}

			if ( $with_images && $img ) {
				$ids = $this->ensure_images_attached( $img, $sample_dir );
				if ( ! empty( $ids ) ) {
					// Set first as featured, rest as gallery.
					$product->set_image_id( (int) $ids[0] );
					if ( count( $ids ) > 1 ) {
						$product->set_gallery_image_ids( array_map( 'intval', array_slice( $ids, 1 ) ) );
					}
					$changed = true;
					$summary['images_set']++;
				}
			}

			if ( $changed ) {
				$product->save();
			}
		}

		fclose( $handle );
		return $summary;
	}

	private function csv_get( array $row, array $map, string $key ): string {
		$key = strtolower( $key );
		if ( isset( $map[ $key ] ) ) {
			return isset( $row[ $map[ $key ] ] ) ? (string) $row[ $map[ $key ] ] : '';
		}
		return '';
	}

	private function find_product_by_name( string $name ): int {
		$found = get_page_by_title( $name, OBJECT, 'product' );
		return $found ? (int) $found->ID : 0;
	}

	/**
	 * Ensure images from CSV are attached. Accepts URLs or file names; uploads local sample files when needed.
	 */
	private function ensure_images_attached( string $images_field, string $sample_dir ): array {
		$ids = array();
		$parts = array_map( 'trim', explode( ',', $images_field ) );
		foreach ( $parts as $part ) {
			if ( empty( $part ) ) {
				continue;
			}
			if ( filter_var( $part, FILTER_VALIDATE_URL ) ) {
				$ids[] = $this->sideload_image_from_url( $part );
				continue;
			}
			// Treat as local file name under sample-data or its subfolders.
			$local_path = $sample_dir . ltrim( $part, '/\\' );
			if ( ! file_exists( $local_path ) ) {
				// Try common subdirectory.
				$alt = $sample_dir . 'images/' . ltrim( $part, '/\\' );
				$local_path = file_exists( $alt ) ? $alt : $local_path;
			}
			if ( file_exists( $local_path ) && is_readable( $local_path ) ) {
				$ids[] = $this->attach_local_file_as_media( $local_path );
			}
		}
		return array_values( array_filter( array_map( 'intval', $ids ) ) );
	}

	private function sideload_image_from_url( string $url ): int {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$attachment_id = media_sideload_image( $url, 0, null, 'id' );
		return is_wp_error( $attachment_id ) ? 0 : (int) $attachment_id;
	}

	private function attach_local_file_as_media( string $path ): int {
		$filename = wp_basename( $path );
		$upload   = wp_upload_bits( $filename, null, file_get_contents( $path ) );
		if ( $upload['error'] ) {
			return 0;
		}
		$attachment = array(
			'post_mime_type' => wp_check_filetype( $upload['file'] )['type'] ?? 'image/jpeg',
			'post_title'     => sanitize_file_name( pathinfo( $filename, PATHINFO_FILENAME ) ),
			'post_content'   => '',
			'post_status'    => 'inherit',
		);
		$attach_id = wp_insert_attachment( $attachment, $upload['file'] );
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$attach_data = wp_generate_attachment_metadata( $attach_id, $upload['file'] );
		wp_update_attachment_metadata( $attach_id, $attach_data );
		return (int) $attach_id;
	}

	/**
	 * Check Woo status
	 */
	private function is_woocommerce_active(): bool {
		return class_exists( 'WooCommerce' );
	}
}


