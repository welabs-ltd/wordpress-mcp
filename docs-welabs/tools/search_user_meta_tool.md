# search_user_meta MCP Tool

## Overview

The `search_user_meta` tool is a powerful MCP (Model Context Protocol) tool that allows AI assistants to search through the WordPress `usermeta` table. This tool is essential for finding user metadata, capabilities, custom fields, and user-specific settings.

## Purpose

- **User Metadata Analysis**: Find specific user metadata and custom fields
- **User Capability Debugging**: Investigate user roles and permissions
- **Custom Field Discovery**: Locate user-specific custom data
- **User Troubleshooting**: Identify problematic user configurations
- **Data Migration**: Export user metadata for backup/restore operations

## Features

### Search Capabilities
- **Key-based Search**: Search through meta keys only
- **Value-based Search**: Search through meta values only  
- **User ID Search**: Find all metadata for a specific user
- **Combined Search**: Search both keys and values simultaneously
- **User Information**: Include basic user details (username, email, display name)

### Advanced Features
- **Pagination Support**: Handle large result sets with limit/offset
- **Serialized Data Handling**: Automatically unserialize and display complex data
- **Value Truncation**: Smart truncation of very long values for readability
- **Type Detection**: Identify data types and lengths
- **User Context**: Link metadata to actual user accounts

## Usage Examples

### Search by Meta Key
```json
{
  "search_term": "wp_capabilities",
  "search_type": "key",
  "limit": 50
}
```

### Search by Meta Value
```json
{
  "search_term": "administrator",
  "search_type": "value",
  "limit": 30
}
```

### Search for Specific User
```json
{
  "user_id": 1,
  "limit": 100
}
```

### Search by User ID in Search Term
```json
{
  "search_term": "1",
  "search_type": "user_id",
  "limit": 50
}
```

### Combined Search
```json
{
  "search_term": "woocommerce",
  "search_type": "both",
  "limit": 100
}
```

### Paginated Search
```json
{
  "search_term": "meta",
  "search_type": "both",
  "limit": 25,
  "offset": 50
}
```

### Exclude User Info (Performance)
```json
{
  "search_term": "capability",
  "search_type": "key",
  "limit": 100,
  "include_user_info": false
}
```

## Parameters

| Parameter | Type | Required | Default | Description |
|-----------|------|----------|---------|-------------|
| `search_term` | string | Yes* | - | The term to search for in meta keys, values, or user IDs |
| `search_type` | string | No | "both" | Search type: "key", "value", "user_id", or "both" |
| `user_id` | integer | No | null | Specific user ID to search for (overrides search_term) |
| `limit` | integer | No | 100 | Maximum number of results (1-1000) |
| `offset` | integer | No | 0 | Number of results to skip for pagination |
| `include_user_info` | boolean | No | true | Whether to include user information |

*Note: Either `search_term` or `user_id` is required.

## Response Format

```json
{
  "search_term": "wp_capabilities",
  "search_type": "key",
  "user_id": null,
  "results": [
    {
      "umeta_id": 123,
      "user_id": 1,
      "meta_key": "wp_capabilities",
      "raw_meta_value": "a:1:{s:13:\"administrator\";b:1;}",
      "meta_value": {"administrator": true},
      "display_value": {"administrator": true},
      "is_serialized": true,
      "value_type": "array",
      "value_length": null,
      "user_info": {
        "user_login": "admin",
        "user_email": "admin@example.com",
        "display_name": "Administrator"
      }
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
| `umeta_id` | WordPress usermeta ID |
| `user_id` | The user ID this metadata belongs to |
| `meta_key` | The metadata key/name |
| `raw_meta_value` | The original metadata value (serialized if applicable) |
| `meta_value` | The actual metadata value (unserialized if possible) |
| `display_value` | Truncated value for display (if value is very long) |
| `is_serialized` | Whether the original value was serialized |
| `value_type` | PHP data type of the value |
| `value_length` | String length (for string values) |
| `user_info` | Basic user information (if include_user_info is true) |

## User Info Fields

When `include_user_info` is true, each result includes:

| Field | Description |
|-------|-------------|
| `user_login` | WordPress username |
| `user_email` | User's email address |
| `display_name` | User's display name |

## Security & Permissions

- **Permission Required**: `manage_options` capability
- **Data Sanitization**: All input is properly sanitized
- **SQL Injection Protection**: Uses WordPress `$wpdb->prepare()` for safe queries
- **Access Control**: Only administrators can use this tool
- **User Privacy**: Respects WordPress user privacy settings

## Performance Considerations

- **Indexed Queries**: Searches use LIKE queries on indexed columns
- **Result Limiting**: Default limit of 100 results prevents performance issues
- **Pagination**: Large result sets should use pagination
- **User Info Joins**: Can be disabled for better performance on large datasets
- **Efficient Ordering**: Results ordered by user_id and meta_key for optimal performance

## Common Use Cases

### 1. User Capability Analysis
```json
{
  "search_term": "wp_capabilities",
  "search_type": "key",
  "limit": 100
}
```

### 2. Find Users with Specific Capability
```json
{
  "search_term": "administrator",
  "search_type": "value",
  "limit": 50
}
```

### 3. Get All Metadata for Specific User
```json
{
  "user_id": 1,
  "limit": 200
}
```

### 4. Search Custom User Fields
```json
{
  "search_term": "custom_field",
  "search_type": "key",
  "limit": 100
}
```

### 5. WooCommerce User Meta
```json
{
  "search_term": "woocommerce",
  "search_type": "both",
  "limit": 100
}
```

### 6. Plugin-Specific User Data
```json
{
  "search_term": "plugin_name",
  "search_type": "key",
  "limit": 50
}
```

## Error Handling

The tool returns structured error responses:

```json
{
  "error": "Search term or user_id is required",
  "results": [],
  "total": 0
}
```

## Best Practices

1. **Use Specific Search Terms**: More specific terms yield better results
2. **Leverage Search Types**: Use appropriate search type for your needs
3. **Implement Pagination**: For large result sets, use limit/offset
4. **Consider Performance**: Disable user_info for large datasets if not needed
5. **Handle Serialized Data**: Check `is_serialized` flag for complex values
6. **User ID Priority**: Use `user_id` parameter for direct user searches

## Integration with Other Tools

This tool works well with other MCP tools:
- **Options Search Tools**: Cross-reference user settings with site options
- **User Tools**: Get comprehensive user information
- **Debug Tools**: Troubleshoot user permission issues
- **Site Info Tools**: Understand the broader user context

## Troubleshooting

### Common Issues
1. **No Results**: Check if search term is too specific
2. **Permission Denied**: Ensure user has `manage_options` capability
3. **Large Result Sets**: Use pagination and appropriate limits
4. **Serialized Data**: Check `is_serialized` flag for complex values
5. **Performance Issues**: Consider disabling user_info for large searches

### Debug Tips
- Start with broad search terms and narrow down
- Use "both" search type initially to see all matches
- Use user_id parameter for direct user searches
- Check serialization status for complex data
- Use pagination for comprehensive analysis

## Data Types Handled

- **Strings**: Plain text metadata
- **Arrays**: Serialized array data (automatically unserialized)
- **Objects**: Serialized object data (automatically unserialized)
- **Numbers**: Numeric metadata values
- **Booleans**: Boolean metadata values
- **Null Values**: Empty or null metadata

## Advanced Search Patterns

### Find Users with Multiple Capabilities
```json
{
  "search_term": "administrator",
  "search_type": "value",
  "limit": 100
}
```

### Search for Custom User Fields
```json
{
  "search_term": "user_field",
  "search_type": "key",
  "limit": 50
}
```

### Find Plugin-Specific User Data
```json
{
  "search_term": "plugin_name",
  "search_type": "both",
  "limit": 100
}
```

### Get User Session Data
```json
{
  "search_term": "session",
  "search_type": "key",
  "limit": 100
}
```

This tool provides comprehensive access to WordPress user metadata with the same powerful features and output format as the options search tool.
