# TalkBack – Voice Comments for WordPress

A powerful WordPress plugin that adds voice commenting capabilities to your WooCommerce products with sentiment analysis and rating system.

## Features

- **Voice Comments**: Allow customers to record voice comments/reviews
- **Sentiment Analysis**: Three sentiment options (Loved it, Enjoyed it, Not for me)
- **Rating System**: Users can rate comments as helpful
- **Comment Reporting**: Built-in moderation system
- **External Links**: Support for linking to full reviews
- **Purchase Verification**: Ensure only customers who purchased can review
- **Responsive Design**: Works on all devices
- **Admin Settings**: Comprehensive configuration options

## Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- WooCommerce 3.0 or higher

## Installation

1. Upload the plugin files to `/wp-content/plugins/talkback-voice-comments/`
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Go to WooCommerce > Voice Comments to configure settings

## Configuration

### General Settings
- Reviews per page
- Notification email

### Limits & Restrictions
- Maximum voice duration (10-300 seconds)
- Maximum words per comment (50-1000)
- Require purchase for reviews

### Feature Settings
- Enable/disable voice comments
- Enable/disable comment rating
- Enable/disable comment reporting
- Enable/disable external links

### Moderation Settings
- Auto-approve comments
- Report threshold

## Usage

### For Customers
1. Navigate to a WooCommerce product page
2. Scroll to the reviews section
3. Click "Record Voice Comment" to add voice
4. Select sentiment and write text comment
5. Submit review

### For Administrators
1. Go to WooCommerce > Voice Comments
2. Configure settings as needed
3. Monitor reported comments
4. Manage voice comment files

## File Structure

```
talkback-voice-comments/
├── talkback-voice-comments.php          # Main plugin file
├── includes/
│   ├── class-tvcw-autoloader.php       # Class autoloader
│   ├── class-tvcw-plugin.php           # Main plugin class
│   ├── class-tvcw-installer.php        # Installation handler
│   └── components/
│       ├── class-tvcw-comment-system.php
│       ├── class-tvcw-voice-recorder.php
│       ├── class-tvcw-rating-system.php
│       ├── class-tvcw-statistics.php
│       └── class-tvcw-admin.php
├── assets/
│   ├── css/
│   │   ├── style.css                   # Frontend styles
│   │   └── admin.css                   # Admin styles
│   └── js/
│       ├── comments.js                 # Frontend JavaScript
│       └── lame.min.js                 # MP3 encoder
├── languages/                          # Translation files
└── templates/                          # Template files
```

## Database Tables

The plugin creates the following database tables:
- `wp_tvcw_voice_comments` - Stores voice comment data
- `wp_tvcw_comment_ratings` - Stores comment ratings
- `wp_tvcw_comment_reports` - Stores comment reports

## Security Features

- Nonce verification for all AJAX requests
- File type validation for audio uploads
- File size limits
- Purchase verification
- IP tracking for reports
- Protected upload directory

## Browser Support

- Chrome 66+
- Firefox 60+
- Safari 11+
- Edge 79+

## Troubleshooting

### Voice Recording Not Working
- Ensure HTTPS is enabled (required for getUserMedia)
- Check browser permissions for microphone access
- Verify browser supports MediaRecorder API

### Comments Not Appearing
- Check WooCommerce is active
- Verify product page template
- Check comment moderation settings

### File Upload Issues
- Check upload directory permissions
- Verify file size limits
- Check server audio file support

## Support

For support, please visit our documentation or contact support.

## Changelog

### 1.0.0
- Initial release
- Voice comment functionality
- Sentiment analysis
- Rating system
- Admin interface
- Responsive design

## License

GPL v2 or later

## Credits

Developed by Abu Hena