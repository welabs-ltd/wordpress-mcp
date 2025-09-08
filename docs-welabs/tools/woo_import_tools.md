# WooCommerce Import Tools MCP Tool

## Overview

The `McpWooImportTools` MCP tool provides powerful import capabilities for WooCommerce products using the bundled sample data. It allows administrators to import sample products from CSV files, set up demo stores, and populate e-commerce sites with realistic product data for testing and development.

## Purpose

- **Sample Data Import**: Import WooCommerce sample products for demo purposes
- **Development Support**: Populate development environments with realistic data
- **Testing Setup**: Create test stores with comprehensive product catalogs
- **Demo Store Creation**: Set up showcase stores with sample products
- **Data Population**: Fill empty WooCommerce stores with starter content

## Prerequisites

### Required Plugins
- **WooCommerce**: Must be active and properly configured
- **WordPress**: Standard WordPress installation with admin access

### User Permissions
- User must have `manage_woocommerce` capability
- Access to WordPress admin area
- File system access for sample data

### System Requirements
- Sufficient disk space for product images
- Memory limits adequate for bulk imports
- PHP execution time limits for large imports

## Available Tools

### 1. `wc_import_sample_products`

Imports WooCommerce sample products from the bundled CSV file with comprehensive import options.

#### Parameters

| Parameter | Type | Description | Default | Required |
|-----------|------|-------------|---------|----------|
| `dryRun` | boolean | Parse CSV and return counts without creating products | `false` | No |
| `publish` | boolean | Set imported products status to publish | `true` | No |
| `importImages` | boolean | Attach images referenced in CSV | `true` | No |

#### Response Structure

##### Dry Run Response
```json
{
  "success": true,
  "dryRun": true,
  "row_count": 150
}
```

##### Import Response
```json
{
  "success": true,
  "file": "/path/to/woocommerce/sample-data/sample_products.csv",
  "imported": 145,
  "updated": 0,
  "skipped": 5,
  "failed": 0,
  "errors": [],
  "post_processed": {
    "published": 145,
    "images_set": 140,
    "rows_scanned": 150,
    "errors": []
  }
}
```

## Sample Data Structure

### CSV File Location
- **Path**: `wp-content/plugins/woocommerce/sample-data/sample_products.csv`
- **Format**: Standard CSV with comma delimiter
- **Encoding**: UTF-8

### Sample Product Fields
- **`name`**: Product name/title
- **`sku`**: Stock keeping unit (unique identifier)
- **`images`**: Comma-separated image URLs or filenames
- **`description`**: Product description
- **`short_description`**: Brief product summary
- **`categories`**: Product categories
- **`tags`**: Product tags
- **`price`**: Product price
- **`sale_price`**: Sale price (if applicable)
- **`stock_quantity`**: Available stock quantity
- **`weight`**: Product weight
- **`dimensions`**: Length, width, height

## Features

### Comprehensive Import Process
- **CSV Parsing**: Intelligent CSV parsing with field mapping
- **Product Creation**: Full WooCommerce product creation
- **Image Handling**: Automatic image attachment and management
- **Status Management**: Configurable product publication status
- **Error Handling**: Comprehensive error reporting and handling

### Image Management
- **URL Import**: Import images from external URLs
- **Local File Support**: Use bundled sample images
- **Automatic Attachment**: Attach images to products automatically
- **Gallery Support**: Set featured images and gallery images
- **File Validation**: Ensure image files exist and are valid

### Post-Processing Options
- **Status Updates**: Automatically publish imported products
- **Image Attachment**: Ensure all products have proper images
- **Data Validation**: Verify imported data integrity
- **Performance Optimization**: Efficient bulk operations

## Usage Examples

### Basic Import (All Options Enabled)
```json
{
  "tool": "wc_import_sample_products",
  "args": {
    "dryRun": false,
    "publish": true,
    "importImages": true
  }
}
```

### Dry Run (Count Only)
```json
{
  "tool": "wc_import_sample_products",
  "args": {
    "dryRun": true
  }
}
```

### Import Without Images
```json
{
  "tool": "wc_import_sample_products",
  "args": {
    "dryRun": false,
    "publish": true,
    "importImages": false
  }
}
```

### Draft Import (Not Published)
```json
{
  "tool": "wc_import_sample_products",
  "args": {
    "dryRun": false,
    "publish": false,
    "importImages": true
  }
}
```

## Import Process

### 1. Pre-Import Validation
- **File Existence**: Check if sample CSV exists
- **WooCommerce Status**: Verify WooCommerce is active
- **System Requirements**: Check memory and time limits
- **Permission Validation**: Ensure user has required capabilities

### 2. CSV Processing
- **File Reading**: Read and parse CSV file
- **Field Mapping**: Map CSV columns to WooCommerce fields
- **Data Validation**: Validate CSV data integrity
- **Row Counting**: Count total available rows

### 3. Product Import
- **Bulk Creation**: Create products in batches
- **SKU Handling**: Manage unique SKU requirements
- **Category Creation**: Create product categories as needed
- **Tag Assignment**: Assign product tags
- **Meta Data**: Set product meta information

### 4. Image Processing
- **Image Discovery**: Locate referenced images
- **File Upload**: Upload images to media library
- **Attachment**: Attach images to products
- **Gallery Setup**: Configure product image galleries

### 5. Post-Processing
- **Status Updates**: Update product publication status
- **Image Verification**: Ensure image attachments are complete
- **Data Cleanup**: Clean up temporary data
- **Result Compilation**: Compile import statistics

## Error Handling

### Common Error Scenarios

1. **WooCommerce Not Active**
   ```json
   {
     "error": "WooCommerce is not active"
   }
   ```

2. **Sample CSV Not Found**
   ```json
   {
     "error": "Sample CSV not found or not readable",
     "path": "/path/to/sample_products.csv"
   }
   ```

3. **Import Class Missing**
   ```json
   {
     "error": "WooCommerce CSV importer class not found",
     "path": "/path/to/importer.php"
   }
   ```

4. **Import Failures**
   ```json
   {
     "success": true,
     "imported": 140,
     "failed": 10,
     "errors": [
       "Invalid SKU format for product XYZ",
       "Image file not found: sample-image.jpg"
     ]
   }
   ```

## Performance Considerations

### Memory Management
- **Batch Processing**: Process products in manageable batches
- **Image Optimization**: Optimize image handling for large imports
- **Memory Limits**: Respect PHP memory limits
- **Timeout Handling**: Manage execution time limits

### Optimization Strategies
- **Efficient Queries**: Use optimized database queries
- **Image Caching**: Cache image processing results
- **Bulk Operations**: Minimize individual database calls
- **Progress Tracking**: Monitor import progress

## Best Practices

### For Administrators
- **Backup First**: Always backup existing data before import
- **Test Environment**: Test imports in staging environment first
- **Monitor Resources**: Monitor server resources during import
- **Verify Results**: Check imported products after completion

### For Developers
- **Error Handling**: Implement comprehensive error handling
- **Progress Reporting**: Provide detailed progress information
- **Data Validation**: Validate all imported data
- **Performance Monitoring**: Monitor import performance

### For Store Setup
- **Sample Data**: Use for demo and development stores
- **Training**: Train staff with realistic product data
- **Testing**: Test store functionality with sample products
- **Presentation**: Showcase store capabilities to stakeholders

## Integration

### With Other MCP Tools
- **Debug Log Tools**: Monitor import process and errors
- **Dokan Settings**: Coordinate with multi-vendor marketplace
- **Hook Debugger**: Analyze import-related hook interactions

### With External Systems
- **E-commerce Platforms**: Import from other platforms
- **Inventory Systems**: Sync with external inventory
- **Product Catalogs**: Import from supplier catalogs
- **Data Providers**: Use third-party product data

## Security Considerations

- **File Validation**: Validate all imported files and data
- **Permission Checks**: Ensure proper user permissions
- **Data Sanitization**: Sanitize all imported data
- **Access Control**: Restrict import capabilities to authorized users

## Troubleshooting

### Common Issues

1. **Import Timeout**
   - Increase PHP execution time limits
   - Reduce batch sizes
   - Check server resources

2. **Memory Exhaustion**
   - Increase PHP memory limits
   - Process smaller batches
   - Optimize image handling

3. **Image Import Failures**
   - Check image file permissions
   - Verify image file formats
   - Ensure sufficient disk space

4. **Product Creation Errors**
   - Check WooCommerce configuration
   - Verify database connectivity
   - Review error logs for details

## Advanced Usage

### Custom Import Workflows
```json
{
  "tool": "wc_import_sample_products",
  "args": {
    "dryRun": true,
    "publish": false,
    "importImages": false
  }
}
```

### Batch Processing
- Import in stages for large datasets
- Monitor progress and resource usage
- Handle errors gracefully and continue

### Data Customization
- Modify CSV data before import
- Add custom product fields
- Implement custom validation rules

## Future Enhancements

- **Custom CSV Support**: Import from custom CSV files
- **Scheduled Imports**: Automated import scheduling
- **Incremental Updates**: Update existing products
- **Data Transformation**: Advanced data transformation options
- **Import Templates**: Predefined import configurations
- **Progress API**: Real-time import progress monitoring
- **Rollback Functionality**: Undo import operations
- **Import History**: Track and manage import operations
