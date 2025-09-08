# Debug Log Tools MCP Tool

## Overview

The `McpDebugLogTools` provides powerful debugging capabilities for WordPress developers and administrators. It offers two main tools for accessing and analyzing WordPress debug logs, making it easier to troubleshoot issues and monitor system health.

## Purpose

- **Debug Log Access**: Retrieve and analyze WordPress debug log entries
- **System Monitoring**: Monitor error patterns and system health
- **Troubleshooting**: Quickly identify and resolve WordPress issues
- **Performance Analysis**: Analyze log patterns for optimization
- **Development Support**: Access logs during development and testing

## Available Tools

### 1. `get_debug_log`

Retrieves the last debug log entries from the WordPress debug.log file with filtering and pagination capabilities.

#### Parameters

| Parameter | Type | Description | Default | Required |
|-----------|------|-------------|---------|----------|
| `lines` | integer | Number of last lines to retrieve (1-500) | 50 | No |
| `level` | string | Filter logs by level: `debug`, `info`, `warning`, `error`, `fatal`, `all` | `all` | No |

#### Response Structure

```json
{
  "path": "/path/to/debug.log",
  "wp_debug_log": true,
  "file_size": "2.5 MB",
  "file_size_bytes": 2621440,
  "total_lines": 1500,
  "requested_lines": 50,
  "filtered_level": "all",
  "entries": [
    {
      "timestamp": "2024-01-15 10:30:45",
      "component": "WordPress MCP",
      "sub_component": "JWT Auth",
      "level": "info",
      "message": "Authentication successful",
      "raw_line": "[2024-01-15 10:30:45] [WordPress MCP] [JWT Auth] [info] Authentication successful"
    }
  ],
  "last_modified": "2024-01-15 10:30:45"
}
```

#### Log Entry Structure

Each log entry contains:
- **`timestamp`**: When the log entry was created
- **`component`**: Main component (e.g., "WordPress MCP")
- **`sub_component`**: Sub-component (e.g., "JWT Auth")
- **`level`**: Log level (debug, info, warning, error, fatal)
- **`message`**: The actual log message
- **`raw_line`**: Original log line from file

### 2. `get_debug_log_summary`

Provides a comprehensive summary of the debug log file including statistics and error counts.

#### Parameters

No parameters required.

#### Response Structure

```json
{
  "path": "/path/to/debug.log",
  "wp_debug_log": true,
  "summary": {
    "file_size": "2.5 MB",
    "file_size_bytes": 2621440,
    "total_entries": 1500,
    "last_modified": "2024-01-15 10:30:45",
    "levels": {
      "debug": 800,
      "info": 400,
      "warning": 200,
      "error": 80,
      "fatal": 20
    },
    "most_recent_entry": {
      "timestamp": "2024-01-15 10:30:45",
      "level": "info",
      "message": "System check completed"
    }
  }
}
```

## Features

### Smart Log Parsing
- **Multi-format Support**: Handles various WordPress log formats
- **Component Detection**: Automatically identifies WordPress MCP components
- **Level Detection**: Intelligent log level detection from message content
- **Timestamp Parsing**: Consistent timestamp formatting

### Performance Optimization
- **Efficient File Reading**: Reads only necessary portions of large log files
- **Line Limiting**: Configurable line limits to prevent memory issues
- **Level Filtering**: Filter by log level to focus on specific issues

### Error Handling
- **Graceful Degradation**: Handles missing or corrupted log files
- **Configuration Validation**: Checks WordPress debug settings
- **File Permission Handling**: Manages file access permissions

## Usage Examples

### Get Last 100 Error Logs
```json
{
  "lines": 100,
  "level": "error"
}
```

### Get Recent Debug Information
```json
{
  "lines": 25,
  "level": "debug"
}
```

### Get All Recent Logs
```json
{
  "lines": 200
}
```

## Prerequisites

### WordPress Configuration
- **`WP_DEBUG_LOG`** must be enabled in `wp-config.php`
- Debug log file must be writable by WordPress
- Sufficient disk space for log rotation

### User Permissions
- User must have `manage_options` capability
- Access to WordPress admin area

## Error Handling

### Common Error Scenarios

1. **Debug Logging Disabled**
   ```json
   {
     "error": "WordPress debug logging is not enabled",
     "wp_debug_log": false
   }
   ```

2. **File Not Found**
   ```json
   {
     "error": "Debug log file not found",
     "path": "/path/to/debug.log"
   }
   ```

3. **File Read Error**
   ```json
   {
     "error": "Unable to read debug log file",
     "path": "/path/to/debug.log"
   }
   ```

4. **Empty Log File**
   ```json
   {
     "info": "Debug log file is empty",
     "path": "/path/to/debug.log"
   }
   ```

## Best Practices

### For Developers
- Use specific log levels for different types of information
- Include relevant context in log messages
- Implement proper error handling and logging
- Use component names for better organization

### For Administrators
- Monitor log file sizes and implement rotation
- Set up alerts for critical error levels
- Regularly review log patterns for system health
- Configure appropriate log retention policies

### For Debugging
- Start with summary to understand overall system state
- Use level filtering to focus on specific issues
- Combine with other debugging tools for comprehensive analysis
- Monitor logs during testing and deployment

## Integration

### With Other MCP Tools
- **Hook Debugger**: Combine with hook analysis for comprehensive debugging
- **Dokan Settings**: Debug multi-vendor marketplace issues
- **WooCommerce Tools**: Troubleshoot e-commerce functionality

### With External Systems
- **Log Aggregation**: Forward logs to centralized logging systems
- **Monitoring**: Integrate with system monitoring tools
- **Alerting**: Set up automated alerts for critical errors

## Security Considerations

- **Access Control**: Only administrators can access debug logs
- **Sensitive Information**: Logs may contain sensitive data
- **File Permissions**: Ensure proper file permissions on log files
- **Log Rotation**: Implement log rotation to prevent disk space issues

## Troubleshooting

### Common Issues

1. **No Logs Returned**
   - Check if `WP_DEBUG_LOG` is enabled
   - Verify log file exists and is readable
   - Check user permissions

2. **Incomplete Log Data**
   - Increase the `lines` parameter
   - Check log file size and rotation
   - Verify file permissions

3. **Performance Issues**
   - Reduce the `lines` parameter
   - Use level filtering to reduce data
   - Check server resources

## Future Enhancements

- **Real-time Log Streaming**: Live log monitoring capabilities
- **Advanced Filtering**: Regex-based log filtering
- **Log Analytics**: Pattern recognition and analysis
- **Export Functionality**: Export logs in various formats
- **Integration APIs**: Connect with external logging services
