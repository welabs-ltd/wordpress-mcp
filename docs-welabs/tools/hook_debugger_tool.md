# Hook Debugger MCP Tool

## Overview

The `McpHookDebugger` MCP tool provides comprehensive debugging and analysis capabilities for WordPress hooks (actions and filters). It allows developers and administrators to inspect registered hooks, analyze callback functions, and understand the execution flow of WordPress applications.

## Purpose

- **Hook Analysis**: Inspect registered actions and filters in detail
- **Debugging Support**: Troubleshoot hook execution issues
- **Development Tools**: Understand plugin and theme hook interactions
- **Performance Analysis**: Analyze hook complexity and execution order
- **Documentation**: Generate hook documentation for custom development

## Available Tools

### 1. `list_registered_hooks`

Lists all registered actions and filters with detailed information about callbacks, priorities, and execution order.

#### Parameters

| Parameter | Type | Description | Default | Required |
|-----------|------|-------------|---------|----------|
| `hook_name` | string | Specific hook name to analyze (e.g., "init", "wp_head") | `""` | No |
| `hook_type` | string | Filter by hook type: `all`, `actions`, or `filters` | `all` | No |
| `max_hooks` | integer | Maximum number of hooks to return (0 for unlimited) | `100` | No |

#### Response Structure

##### For All Hooks
```json
{
  "success": true,
  "total_hooks": 150,
  "hook_type": "all",
  "hooks": [
    {
      "hook_name": "init",
      "hook_type": "action",
      "total_callbacks": 25,
      "priorities": [10, 20, 30, 40, 50],
      "callbacks": [
        {
          "priority": 10,
          "callback_id": "wp_widgets_init",
          "accepted_args": 0,
          "callback_type": "function"
        },
        {
          "priority": 20,
          "callback_id": "wp_cron",
          "accepted_args": 0,
          "callback_type": "function"
        }
      ]
    }
  ]
}
```

##### For Specific Hook
```json
{
  "success": true,
  "hook_name": "wp_head",
  "total_callbacks": 8,
  "callbacks": [
    {
      "priority": 1,
      "callback_id": "wp_enqueue_scripts",
      "accepted_args": 0,
      "callback_type": "function"
    },
    {
      "priority": 10,
      "callback_id": "wp_print_styles",
      "accepted_args": 0,
      "callback_type": "function"
    }
  ]
}
```

## Hook Types

### Actions
- **Purpose**: Execute code at specific points in WordPress execution
- **Return Value**: No return value expected
- **Common Examples**: `init`, `wp_head`, `wp_footer`, `admin_init`

### Filters
- **Purpose**: Modify data as it passes through WordPress
- **Return Value**: Modified data expected
- **Common Examples**: `the_content`, `the_title`, `wp_title`, `excerpt_length`

## Callback Types

### Function Callbacks
- **Type**: `function`
- **Description**: Standalone PHP functions
- **Example**: `wp_enqueue_scripts`, `wp_head`

### Method Callbacks
- **Type**: `method`
- **Description**: Instance methods of objects
- **Example**: `$this->init()` in class methods

### Static Method Callbacks
- **Type**: `static_method`
- **Description**: Static methods of classes
- **Example**: `MyClass::static_method()`

### Invokable Callbacks
- **Type**: `invokable`
- **Description**: Objects with `__invoke()` method
- **Example**: Closure objects or callable classes

## Features

### Comprehensive Hook Analysis
- **Hook Discovery**: Find all registered hooks in the system
- **Callback Inspection**: Detailed information about each callback
- **Priority Analysis**: Understand execution order and priorities
- **Type Classification**: Distinguish between actions and filters

### Intelligent Filtering
- **Hook Type Filtering**: Focus on actions or filters specifically
- **Name-based Search**: Analyze specific hooks in detail
- **Result Limiting**: Control output size for performance
- **Priority Sorting**: Organized callback execution order

### Developer-Friendly Output
- **Structured Data**: JSON format for easy parsing
- **Callback Identification**: Clear callback function/method names
- **Argument Information**: Number of accepted arguments
- **Type Classification**: Callback type identification

## Usage Examples

### List All Hooks (Limited)
```json
{
  "tool": "list_registered_hooks",
  "args": {
    "max_hooks": 50
  }
}
```

### Analyze Specific Hook
```json
{
  "tool": "list_registered_hooks",
  "args": {
    "hook_name": "wp_head"
  }
}
```

### Get Only Actions
```json
{
  "tool": "list_registered_hooks",
  "args": {
    "hook_type": "actions",
    "max_hooks": 25
  }
}
```

### Get Only Filters
```json
{
  "tool": "list_registered_hooks",
  "args": {
    "hook_type": "filters",
    "max_hooks": 25
  }
}
```

## Common WordPress Hooks

### Core WordPress Hooks
- **`init`**: WordPress initialization complete
- **`wp_loaded`**: WordPress fully loaded
- **`wp_head`**: Frontend head section
- **`wp_footer`**: Frontend footer section
- **`admin_init`**: Admin area initialization
- **`admin_head`**: Admin head section

### Content Hooks
- **`the_content`**: Post/page content
- **`the_title`**: Post/page title
- **`the_excerpt`**: Post excerpt
- **`wp_title`**: Page title
- **`body_class`**: Body CSS classes

### Plugin/Theme Hooks
- **`plugins_loaded`**: All plugins loaded
- **`after_setup_theme`**: Theme setup complete
- **`wp_enqueue_scripts`**: Script/style enqueuing
- **`admin_enqueue_scripts`**: Admin script/style enqueuing

## Error Handling

### Common Error Scenarios

1. **Hook Not Found**
   ```json
   {
     "success": false,
     "error": "Hook 'nonexistent_hook' not found."
   }
   ```

2. **Invalid Parameters**
   - Invalid hook type values
   - Negative max_hooks values
   - Malformed hook names

3. **System Errors**
   - Database connection issues
   - Memory limitations
   - Permission restrictions

## Best Practices

### For Developers
- **Hook Naming**: Use descriptive, namespaced hook names
- **Priority Management**: Use appropriate priorities (10, 20, 30, etc.)
- **Callback Efficiency**: Keep callbacks lightweight and fast
- **Documentation**: Document hook purpose and expected behavior

### For Debugging
- **Start with Overview**: Begin with limited results to understand scope
- **Focus on Specifics**: Use hook name filtering for targeted analysis
- **Analyze Priorities**: Understand execution order and dependencies
- **Check Callback Types**: Identify function vs. method callbacks

### For Performance
- **Limit Results**: Use max_hooks to prevent memory issues
- **Filter by Type**: Focus on relevant hook types
- **Cache Results**: Store results for repeated analysis
- **Monitor Changes**: Track hook modifications over time

## Integration

### With Other MCP Tools
- **Debug Log Tools**: Correlate hook execution with log entries
- **Dokan Settings**: Analyze marketplace hook interactions
- **WooCommerce Tools**: Debug e-commerce hook behavior

### With Development Workflows
- **Code Review**: Analyze hook usage during development
- **Testing**: Verify hook registration and execution
- **Documentation**: Generate hook documentation automatically
- **Debugging**: Troubleshoot hook-related issues

## Security Considerations

- **Access Control**: Only administrators can access hook information
- **Information Disclosure**: Hook names and callbacks may reveal system details
- **Performance Impact**: Large hook lists may impact system performance
- **Sensitive Data**: Some callback names may contain sensitive information

## Troubleshooting

### Common Issues

1. **No Hooks Returned**
   - Check user permissions
   - Verify WordPress is properly loaded
   - Check for plugin conflicts

2. **Incomplete Hook Data**
   - Increase max_hooks parameter
   - Check system memory limits
   - Verify database connectivity

3. **Performance Problems**
   - Reduce max_hooks value
   - Use specific hook filtering
   - Implement result caching

## Advanced Usage

### Hook Execution Analysis
```json
{
  "tool": "list_registered_hooks",
  "args": {
    "hook_name": "wp_head",
    "max_hooks": 0
  }
}
```

### Plugin Hook Investigation
```json
{
  "tool": "list_registered_hooks",
  "args": {
    "hook_type": "all",
    "max_hooks": 200
  }
}
```

### Priority Analysis
```json
{
  "tool": "list_registered_hooks",
  "args": {
    "hook_name": "the_content"
  }
}
```

## Future Enhancements

- **Hook Execution Tracking**: Monitor actual hook execution
- **Performance Metrics**: Hook execution time analysis
- **Dependency Mapping**: Hook dependency visualization
- **Hook Profiling**: Detailed performance profiling
- **Real-time Monitoring**: Live hook execution monitoring
- **Hook Documentation**: Automatic documentation generation
