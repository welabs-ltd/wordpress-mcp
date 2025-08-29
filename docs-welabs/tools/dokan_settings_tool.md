# Dokan Settings MCP Tool

## Overview

The `McpDokanSettings` MCP tool provides comprehensive management capabilities for Dokan multi-vendor marketplace settings. It allows administrators to view, retrieve, and update Dokan configuration settings programmatically through a unified interface.

## Purpose

- **Settings Management**: Centralized access to all Dokan configuration options
- **Multi-vendor Control**: Manage marketplace settings and vendor configurations
- **Configuration Debugging**: Troubleshoot marketplace issues through settings analysis
- **Automated Management**: Programmatically update settings for deployment and maintenance
- **Settings Discovery**: Explore available configuration options and their current values

## Prerequisites

### Required Plugins
- **WooCommerce**: Must be active for Dokan to function
- **Dokan Lite/Pro**: Multi-vendor marketplace plugin

### User Permissions
- User must have `manage_options` capability
- Access to WordPress admin area

## Available Tools

### 1. `get_dokan_general_settings`

Retrieves all Dokan general settings from the `dokan_general` option.

#### Parameters
No parameters required.

#### Response Structure
```json
{
  "section": "general",
  "option_name": "dokan_general",
  "settings": {
    "custom_store_url": "store",
    "setup_wizard_logo": "",
    "disable_welcome_wizard": "off",
    "custom_store_url": "store"
  },
  "settings_count": 4,
  "is_array": true
}
```

### 2. `get_all_dokan_admin_settings`

Retrieves all Dokan admin settings organized by sections with comprehensive field information.

#### Parameters
No parameters required.

#### Response Structure
```json
{
  "total_sections": 8,
  "available_sections": [
    "general",
    "selling",
    "withdraw",
    "reverse_withdrawal",
    "store",
    "appearance",
    "social_api",
    "rma"
  ],
  "sections": {
    "dokan_general": {
      "section": "general",
      "option_name": "dokan_general",
      "settings": {
        "custom_store_url": "store",
        "setup_wizard_logo": "",
        "disable_welcome_wizard": "off"
      },
      "settings_count": 3,
      "is_array": true
    }
  }
}
```

### 3. `get_dokan_section_settings`

Retrieves settings for a specific Dokan section.

#### Parameters

| Parameter | Type | Description | Required |
|-----------|------|-------------|----------|
| `section` | string | Section name (e.g., "general", "store", "payment") | Yes |

#### Response Structure
```json
{
  "section": "general",
  "option_name": "dokan_general",
  "settings": {
    "custom_store_url": "store",
    "setup_wizard_logo": "",
    "disable_welcome_wizard": "off"
  },
  "settings_count": 3,
  "is_array": true
}
```

### 4. `get_dokan_setting_value`

Retrieves a specific setting value by key, optionally within a specific section.

#### Parameters

| Parameter | Type | Description | Required |
|-----------|------|-------------|----------|
| `key` | string | Setting key to retrieve | Yes |
| `section` | string | Section name (optional, searches all sections if not provided) | No |

#### Response Structure
```json
{
  "key": "custom_store_url",
  "section": "general",
  "value": "store",
  "option_name": "dokan_general",
  "found_in_section": true
}
```

### 5. `update_dokan_setting`

Updates a specific Dokan setting value.

#### Parameters

| Parameter | Type | Description | Required |
|-----------|------|-------------|----------|
| `key` | string | Setting key to update | Yes |
| `value` | mixed | New value for the setting | Yes |
| `section` | string | Section name (defaults to "general" if not provided) | No |

#### Response Structure
```json
{
  "success": true,
  "message": "Setting updated successfully",
  "key": "custom_store_url",
  "section": "general",
  "previous_value": "store",
  "new_value": "shop",
  "option_name": "dokan_general",
  "value_type": "string"
}
```

## Available Sections

### Core Sections
- **`general`**: Basic marketplace configuration
- **`selling`**: Vendor selling settings and restrictions
- **`withdraw`**: Payment withdrawal configuration
- **`reverse_withdrawal`**: Reverse withdrawal settings
- **`store`**: Store appearance and functionality
- **`appearance`**: Visual customization options
- **`social_api`**: Social media integration settings
- **`rma`**: Return merchandise authorization settings

### Section-Specific Settings

#### General Settings (`dokan_general`)
- **`custom_store_url`**: Custom store URL slug
- **`setup_wizard_logo`**: Setup wizard logo URL
- **`disable_welcome_wizard`**: Disable welcome wizard (on/off)

#### Selling Settings (`dokan_selling`)
- **`new_seller_enable_selling`**: Enable selling for new vendors
- **`order_status_change`**: Order status change permissions
- **`product_status`**: Default product status for vendors

#### Store Settings (`dokan_store`)
- **`store_open_close`**: Store open/close functionality
- **`store_map`**: Store map integration
- **`store_banner_width`**: Store banner dimensions

## Features

### Intelligent Settings Discovery
- **Automatic Section Detection**: Discovers available Dokan sections
- **Field Registry Integration**: Integrates with Dokan's field registry
- **Default Value Handling**: Provides default values for undeclared settings
- **Sanitization Support**: Uses Dokan's built-in sanitization methods

### Comprehensive Data Access
- **Section-wise Organization**: Organized by functional areas
- **Complete Field Coverage**: Includes all declared and custom fields
- **Value Transformation**: Applies Dokan filters and transformations
- **Type Safety**: Handles various data types (string, boolean, array)

### Update Capabilities
- **Value Validation**: Validates and sanitizes input values
- **Type Conversion**: Automatically converts string representations
- **Change Tracking**: Records previous values for audit trails
- **Error Handling**: Comprehensive error reporting and handling

## Usage Examples

### Get All Available Settings
```json
{
  "tool": "get_all_dokan_admin_settings"
}
```

### Get Specific Section Settings
```json
{
  "tool": "get_dokan_section_settings",
  "args": {
    "section": "store"
  }
}
```

### Retrieve Specific Setting
```json
{
  "tool": "get_dokan_setting_value",
  "args": {
    "key": "custom_store_url",
    "section": "general"
  }
}
```

### Update Setting Value
```json
{
  "tool": "update_dokan_setting",
  "args": {
    "key": "custom_store_url",
    "value": "shop",
    "section": "general"
  }
}
```

## Error Handling

### Common Error Scenarios

1. **Dokan Not Active**
   ```json
   {
     "error": "WooCommerce is not active"
   }
   ```

2. **Section Not Found**
   ```json
   {
     "error": "Section name is required",
     "available_sections": ["general", "store", "selling"]
   }
   ```

3. **Setting Not Found**
   ```json
   {
     "key": "nonexistent_key",
     "section": "general",
     "value": null,
     "found_in_section": false,
     "message": "Setting not found"
   }
   ```

4. **Update Failure**
   ```json
   {
     "success": false,
     "error": "Failed to update setting",
     "key": "custom_store_url",
     "section": "general"
   }
   ```

## Best Practices

### For Administrators
- **Backup Settings**: Export current settings before major changes
- **Test Changes**: Test settings in staging environment first
- **Document Changes**: Keep track of setting modifications
- **Monitor Impact**: Monitor marketplace functionality after changes

### For Developers
- **Use Section Organization**: Group related settings logically
- **Implement Validation**: Add custom validation for critical settings
- **Handle Errors Gracefully**: Provide meaningful error messages
- **Maintain Compatibility**: Ensure backward compatibility

### For Marketplace Management
- **Vendor Communication**: Inform vendors of setting changes
- **Gradual Rollout**: Implement changes incrementally
- **Performance Monitoring**: Monitor impact on marketplace performance
- **User Experience**: Consider vendor and customer experience

## Integration

### With Other MCP Tools
- **Debug Log Tools**: Troubleshoot marketplace issues
- **Hook Debugger**: Analyze Dokan hook interactions
- **WooCommerce Tools**: Coordinate with e-commerce settings

### With External Systems
- **Configuration Management**: Integrate with deployment systems
- **Monitoring Tools**: Set up marketplace health monitoring
- **Backup Systems**: Automated settings backup and restore

## Security Considerations

- **Access Control**: Only administrators can modify settings
- **Input Validation**: All inputs are sanitized and validated
- **Audit Trail**: Changes are logged for security purposes
- **Permission Checks**: Respects WordPress capability system

## Troubleshooting

### Common Issues

1. **Settings Not Updating**
   - Check user permissions
   - Verify WooCommerce is active
   - Check for plugin conflicts

2. **Missing Sections**
   - Ensure Dokan is properly installed
   - Check plugin version compatibility
   - Verify database integrity

3. **Value Type Issues**
   - Use appropriate value types
   - Check setting documentation
   - Verify input format

## Future Enhancements

- **Bulk Operations**: Update multiple settings simultaneously
- **Settings Templates**: Predefined configuration templates
- **Import/Export**: Settings backup and restore functionality
- **Validation Rules**: Custom validation for specific settings
- **Change Notifications**: Automated notifications for critical changes
- **Rollback Functionality**: Revert to previous settings versions
