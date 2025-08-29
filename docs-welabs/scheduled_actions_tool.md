# Scheduled Actions MCP Tool

## Overview

The `McpScheduledActions` MCP tool provides comprehensive access to WordPress Action Scheduler data, presenting scheduled actions in a human-readable table format. This tool queries the Action Scheduler database tables to retrieve detailed information about background tasks, cron jobs, and scheduled operations.

## Purpose

- **Scheduled Task Monitoring**: Monitor all scheduled actions and their status
- **Background Job Analysis**: Analyze WordPress background processing tasks
- **Cron Job Management**: Understand and manage WordPress cron operations
- **Performance Debugging**: Identify stuck or failed scheduled actions
- **System Health Monitoring**: Monitor the health of the Action Scheduler system

## Prerequisites

### Required Components
- **Action Scheduler**: Must be active (usually comes with WooCommerce or other plugins)
- **WordPress**: Standard WordPress installation with admin access
- **Database Access**: Access to Action Scheduler database tables

### Required Database Tables
- `{prefix}actionscheduler_actions` - Main actions table
- `{prefix}actionscheduler_claims` - Action claims table
- `{prefix}actionscheduler_groups` - Action groups table
- `{prefix}actionscheduler_logs` - Action execution logs

### User Permissions
- User must have `manage_options` capability
- Access to WordPress admin area

## Available Tools

### 1. `get_scheduled_actions`

Retrieves scheduled actions from Action Scheduler database tables with comprehensive filtering and formatting options.

#### Parameters

| Parameter | Type | Description | Default | Required |
|-----------|------|-------------|---------|----------|
| `status` | string | Filter by action status: `pending`, `running`, `completed`, `failed`, `canceled`, `all` | `all` | No |
| `group` | string | Filter by action group name or slug | `""` | No |
| `hook` | string | Filter by specific hook name | `""` | No |
| `limit` | integer | Maximum number of actions to return (1-500) | `100` | No |
| `offset` | integer | Number of actions to skip for pagination | `0` | No |
| `include_logs` | boolean | Include action logs in the response | `true` | No |

#### Response Structure

```json
{
  "success": true,
  "pagination": {
    "total_actions": 150,
    "returned_actions": 100,
    "limit": 100,
    "offset": 0,
    "has_more": true
  },
  "filters": {
    "status": "all",
    "group": "",
    "hook": "",
    "include_logs": true
  },
  "summary": {
    "total_actions": 150,
    "by_status": {
      "pending": 45,
      "running": 5,
      "completed": 95,
      "failed": 3,
      "canceled": 2
    }
  },
  "table_columns": [
    "Hook Name",
    "Status",
    "Arguments",
    "Group",
    "Recurrence",
    "Scheduled Date",
    "Logs"
  ],
  "actions": [
    {
      "id": 123,
      "hook_name": "woocommerce_scheduled_sales",
      "status": {
        "value": "pending",
        "display": "Pending",
        "color": "#ffc107"
      },
      "arguments": {
        "raw": "a:1:{s:3:\"key\";s:5:\"value\";}",
        "parsed": {"key": "value"},
        "display": "{\"key\": \"value\"}",
        "is_serialized": true
      },
      "group": {
        "slug": "woocommerce",
        "name": "WooCommerce",
        "display_name": "WooCommerce"
      },
      "recurrence": {
        "type": "daily",
        "schedule": "daily",
        "display": "Daily"
      },
      "scheduled_date": {
        "gmt": "2024-01-15 10:00:00",
        "local": "2024-01-15 10:00:00",
        "formatted": "2 hours ago",
        "timestamp": 1705312800
      },
      "created_date": {
        "gmt": "2024-01-15 08:00:00",
        "formatted": "4 hours ago"
      },
      "last_attempt": {
        "gmt": null,
        "local": null,
        "formatted": "Never"
      },
      "failure_count": 0,
      "claim": {
        "id": null,
        "status": "unclaimed",
        "created_date": null,
        "display": "Unclaimed"
      },
      "logs": [],
      "human_readable": {
        "Hook Name": "woocommerce_scheduled_sales",
        "Status": "Pending",
        "Arguments": "{\"key\": \"value\"}",
        "Group": "WooCommerce",
        "Recurrence": "Daily",
        "Scheduled Date": "2 hours ago",
        "Logs": "0 log entries"
      }
    }
  ]
}
```

## Table Columns

### 1. **Hook Name**
- **Description**: The WordPress hook/action name to be executed
- **Examples**: `woocommerce_scheduled_sales`, `wp_scheduled_delete`, `wp_version_check`
- **Data Source**: `actionscheduler_actions.hook`

### 2. **Status**
- **Description**: Current status of the scheduled action
- **Values**: Pending, Running, Completed, Failed, Canceled
- **Color Coding**: Each status has a distinct color for visual identification
- **Data Source**: `actionscheduler_actions.status`

### 3. **Arguments**
- **Description**: Parameters passed to the hook when executed
- **Format**: JSON-formatted for readability
- **Handling**: Automatically unserializes PHP serialized data
- **Data Source**: `actionscheduler_actions.args`

### 4. **Group**
- **Description**: Logical grouping of related actions
- **Examples**: WooCommerce, WordPress Core, Custom Plugins
- **Data Source**: `actionscheduler_groups.name` and `actionscheduler_groups.slug`

### 5. **Recurrence**
- **Description**: How often the action repeats
- **Types**: Single execution, Daily, Weekly, Monthly, Custom intervals
- **Data Source**: `actionscheduler_actions.recurrence` and `actionscheduler_actions.schedule`

### 6. **Scheduled Date**
- **Description**: When the action is scheduled to run
- **Format**: Human-readable relative time (e.g., "2 hours ago", "Tomorrow")
- **Data Source**: `actionscheduler_actions.scheduled_date_gmt`

### 7. **Logs**
- **Description**: Execution logs and debugging information
- **Content**: Success messages, error details, execution timestamps
- **Data Source**: `actionscheduler_logs` table

## Action Statuses

### **Pending** (Yellow)
- **Description**: Action is scheduled and waiting to be executed
- **Common For**: Future scheduled tasks, recurring actions
- **Action Required**: Usually none, will execute automatically

### **Running** (Blue)
- **Description**: Action is currently being executed
- **Common For**: Long-running background processes
- **Action Required**: Monitor for completion or timeout

### **Completed** (Green)
- **Description**: Action has been successfully executed
- **Common For**: Finished tasks, successful operations
- **Action Required**: None, can be cleaned up if needed

### **Failed** (Red)
- **Description**: Action execution failed
- **Common For**: Errors, missing dependencies, timeouts
- **Action Required**: Investigate failure reason, retry if appropriate

### **Canceled** (Gray)
- **Description**: Action was manually or automatically canceled
- **Common For**: Deprecated tasks, user cancellations
- **Action Required**: None, action will not execute

## Usage Examples

### Get All Scheduled Actions (Limited)
```json
{
  "tool": "get_scheduled_actions",
  "args": {
    "limit": 50
  }
}
```

### Get Only Pending Actions
```json
{
  "tool": "get_scheduled_actions",
  "args": {
    "status": "pending",
    "limit": 100
  }
}
```

### Get Actions for Specific Group
```json
{
  "tool": "get_scheduled_actions",
  "args": {
    "group": "woocommerce",
    "limit": 200
  }
}
```

### Get Actions for Specific Hook
```json
{
  "tool": "get_scheduled_actions",
  "args": {
    "hook": "wp_scheduled_delete",
    "limit": 50
  }
}
```

### Get Failed Actions with Logs
```json
{
  "tool": "get_scheduled_actions",
  "args": {
    "status": "failed",
    "include_logs": true,
    "limit": 100
  }
}
```

### Pagination Example
```json
{
  "tool": "get_scheduled_actions",
  "args": {
    "limit": 25,
    "offset": 50
  }
}
```

## Common Action Hooks

### WordPress Core
- **`wp_scheduled_delete`**: Clean up old data
- **`wp_version_check`**: Check for WordPress updates
- **`wp_update_plugins`**: Check for plugin updates
- **`wp_update_themes`**: Check for theme updates

### WooCommerce
- **`woocommerce_scheduled_sales`**: Process scheduled sales
- **`woocommerce_cleanup_sessions`**: Clean up expired sessions
- **`woocommerce_tracker_send_event`**: Send usage statistics
- **`woocommerce_cleanup_logs`**: Clean up old logs

### Custom Plugins
- **`my_plugin_daily_task`**: Custom daily operations
- **`backup_scheduled_backup`**: Automated backups
- **`sync_external_data`**: Data synchronization tasks

## Features

### Comprehensive Data Access
- **Multi-table Joins**: Combines data from all Action Scheduler tables
- **Real-time Data**: Live database queries for current information
- **Complete Coverage**: All scheduled actions regardless of status

### Intelligent Filtering
- **Status-based Filtering**: Focus on specific action states
- **Group Filtering**: Filter by logical groupings
- **Hook Filtering**: Find specific types of actions
- **Combined Filters**: Use multiple filters simultaneously

### Human-Readable Formatting
- **Date Formatting**: Relative time display (e.g., "2 hours ago")
- **Status Colors**: Visual status identification
- **Argument Parsing**: JSON formatting for complex data
- **Log Summaries**: Concise log information

### Performance Optimization
- **Pagination Support**: Handle large numbers of actions
- **Efficient Queries**: Optimized database queries
- **Configurable Limits**: Control response size
- **Lazy Log Loading**: Optional log inclusion

## Error Handling

### Common Error Scenarios

1. **Action Scheduler Tables Not Found**
   ```json
   {
     "error": "Action Scheduler tables not found. Action Scheduler plugin may not be active.",
     "tables_checked": [
       "actionscheduler_actions",
       "actionscheduler_claims",
       "actionscheduler_groups",
       "actionscheduler_logs"
     ]
   }
   ```

2. **Database Query Failure**
   ```json
   {
     "error": "Database query failed: [specific error message]",
     "query": "[SQL query]",
     "params": ["query parameters"]
   }
   ```

3. **Invalid Parameters**
   - Invalid status values
   - Negative limit/offset values
   - Malformed filter strings

## Best Practices

### For Administrators
- **Regular Monitoring**: Check scheduled actions regularly for failed tasks
- **Status Analysis**: Focus on failed and running actions
- **Group Management**: Use groups to organize related actions
- **Log Review**: Review logs for failed actions to identify issues

### For Developers
- **Hook Naming**: Use descriptive hook names for better identification
- **Group Organization**: Group related actions logically
- **Error Handling**: Implement proper error handling in action callbacks
- **Logging**: Add meaningful log entries for debugging

### For System Monitoring
- **Performance Tracking**: Monitor action execution times
- **Failure Analysis**: Track and analyze failed actions
- **Resource Usage**: Monitor system resources during action execution
- **Alerting**: Set up alerts for critical action failures

## Integration

### With Other MCP Tools
- **Debug Log Tools**: Correlate action execution with system logs
- **Hook Debugger**: Analyze hook registration and execution
- **WooCommerce Tools**: Monitor e-commerce background processes

### With External Systems
- **Monitoring Tools**: Integrate with system monitoring platforms
- **Alerting Systems**: Set up automated alerts for action failures
- **Reporting Tools**: Generate scheduled action reports
- **Dashboard Systems**: Display action status in admin dashboards

## Security Considerations

- **Access Control**: Only administrators can access scheduled action data
- **Data Exposure**: Action arguments may contain sensitive information
- **Database Access**: Direct access to Action Scheduler tables
- **Permission Validation**: Respects WordPress capability system

## Troubleshooting

### Common Issues

1. **No Actions Returned**
   - Check if Action Scheduler is active
   - Verify database table existence
   - Check user permissions
   - Review filter parameters

2. **Incomplete Action Data**
   - Increase limit parameter
   - Check database connectivity
   - Verify table structure integrity

3. **Performance Issues**
   - Reduce limit parameter
   - Use specific filters
   - Check database performance
   - Monitor server resources

## Advanced Usage

### Action Analysis Workflows
```json
{
  "tool": "get_scheduled_actions",
  "args": {
    "status": "failed",
    "include_logs": true,
    "limit": 0
  }
}
```

### Group-based Monitoring
```json
{
  "tool": "get_scheduled_actions",
  "args": {
    "group": "woocommerce",
    "status": "all",
    "limit": 200
  }
}
```

### Hook-specific Investigation
```json
{
  "tool": "get_scheduled_actions",
  "args": {
    "hook": "custom_hook_name",
    "include_logs": true,
    "limit": 100
  }
}
```

## Future Enhancements

- **Action Management**: Create, update, and delete scheduled actions
- **Bulk Operations**: Perform operations on multiple actions
- **Action History**: Track action execution history over time
- **Performance Metrics**: Action execution time and resource usage
- **Real-time Updates**: Live monitoring of action status changes
- **Action Dependencies**: Map action dependencies and relationships
- **Custom Scheduling**: Advanced scheduling options and patterns
- **Export Functionality**: Export action data in various formats
