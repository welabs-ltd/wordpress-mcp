# search_wp_options MCP Tool

## Overview

The `search_wp_options` tool is a powerful MCP (Model Context Protocol) tool that allows AI assistants to search through the WordPress `wp_options` table. This tool is essential for debugging configuration issues, finding orphaned plugin options, and understanding WordPress site configuration.

## Purpose

- **Debugging Configuration Issues**: Quickly find specific plugin options and settings
- **Finding Orphaned Options**: Locate options left behind by deactivated plugins
- **Site Analysis**: Understand the current WordPress configuration
- **Troubleshooting**: Identify problematic or conflicting settings

## Features

### Search Capabilities
- **Key-based Search**: Search through option names only
- **Value-based Search**: Search through option values only  
- **Combined Search**: Search both names and values simultaneously
- **Autoload Filtering**: Option to exclude autoloaded options

### Advanced Features
- **Pagination Support**: Handle large result sets with limit/offset
- **Serialized Data Handling**: Automatically unserialize and display complex data
- **Value Truncation**: Smart truncation of very long values for readability
- **Type Detection**: Identify data types and lengths

## Usage Examples

### Basic Search
```json
{
  "search_term": "woocommerce",
  "search_type": "both",
  "limit": 50
}
```

### Search Option Names Only
```json
{
  "search_term": "theme",
  "search_type": "key",
  "limit": 20
}
```

### Search Values Only
```json
{
  "search_term": "active",
  "search_type": "value",
  "limit": 30
}
```

### Paginated Search
```json
{
  "search_term": "plugin",
  "search_type": "both",
  "limit": 25,
  "offset": 50
}
```

### Exclude Autoloaded Options
```json
{
  "search_term": "custom",
  "search_type": "both",
  "limit": 100,
  "include_autoload": false
}
```

## Parameters

| Parameter | Type | Required | Default | Description |
|-----------|------|----------|---------|-------------|
| `search_term` | string | Yes | - | The term to search for in option names or values |
| `search_type` | string | No | "both" | Search type: "key", "value", or "both" |
| `limit` | integer | No | 100 | Maximum number of results (1-1000) |
| `offset` | integer | No | 0 | Number of results to skip for pagination |
| `include_autoload` | boolean | No | true | Whether to include autoloaded options |

## Response Format

```json
{
  "search_term": "woocommerce",
  "search_type": "both",
  "results": [
    {
      "option_id": 123,
      "option_name": "woocommerce_version",
      "option_value": "8.0.0",
      "display_value": "8.0.0",
      "autoload": "yes",
      "is_serialized": false,
      "value_type": "string",
      "value_length": 5
    }
  ],
  "total": 45,
  "limit": 100,
  "offset": 0,
  "has_more": false
}
```

## Result Fields

| Field | Description |
|-------|-------------|
| `option_id` | WordPress option ID |
| `option_name` | The option name/key |
| `option_value` | The actual option value (unserialized if possible) |
| `display_value` | Truncated value for display (if value is very long) |
| `autoload` | Whether the option is autoloaded ("yes"/"no") |
| `is_serialized` | Whether the original value was serialized |
| `value_type` | PHP data type of the value |
| `value_length` | String length (for string values) |

## Security & Permissions

- **Permission Required**: `manage_options` capability
- **Data Sanitization**: All input is properly sanitized
- **SQL Injection Protection**: Uses WordPress `$wpdb->prepare()` for safe queries
- **Access Control**: Only administrators can use this tool

## Performance Considerations

- **Indexed Queries**: Searches use LIKE queries on indexed columns
- **Result Limiting**: Default limit of 100 results prevents performance issues
- **Pagination**: Large result sets should use pagination
- **Autoload Filtering**: Can significantly improve performance when excluding autoloaded options

## Common Use Cases

### 1. Plugin Troubleshooting
```json
{
  "search_term": "plugin_name",
  "search_type": "key",
  "limit": 50
}
```

### 2. Theme Configuration
```json
{
  "search_term": "theme_mods",
  "search_type": "key",
  "limit": 20
}
```

### 3. WooCommerce Settings
```json
{
  "search_term": "woocommerce",
  "search_type": "both",
  "limit": 100
}
```

### 4. Custom Fields
```json
{
  "search_term": "custom_field",
  "search_type": "both",
  "limit": 50
}
```

## Error Handling

The tool returns structured error responses:

```json
{
  "error": "Search term is required",
  "results": [],
  "total": 0
}
```

## Best Practices

1. **Use Specific Search Terms**: More specific terms yield better results
2. **Leverage Search Types**: Use "key" for option names, "value" for values
3. **Implement Pagination**: For large result sets, use limit/offset
4. **Filter Autoloaded Options**: When debugging, exclude autoloaded options for better performance
5. **Handle Large Values**: Check `is_serialized` and `value_type` for complex data

## Integration with Other Tools

This tool works well with other MCP tools:
- **Debug Log Tools**: Cross-reference errors with configuration issues
- **Site Info Tools**: Understand the broader site context
- **Plugin Tools**: Correlate plugin settings with their options

## Troubleshooting

### Common Issues
1. **No Results**: Check if search term is too specific
2. **Permission Denied**: Ensure user has `manage_options` capability
3. **Large Result Sets**: Use pagination and appropriate limits
4. **Serialized Data**: Check `is_serialized` flag for complex values

### Debug Tips
- Start with broad search terms and narrow down
- Use "both" search type initially to see all matches
- Check autoload status for performance-sensitive options
- Use pagination for comprehensive analysis
