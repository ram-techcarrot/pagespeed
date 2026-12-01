<?php
/**
 * SendGrid Configuration
 * 
 * To use SendGrid with PHPMailer, you need to:
 * 1. Sign up for a SendGrid account at https://sendgrid.com/
 * 2. Create an API key in your SendGrid dashboard
 * 3. Replace the placeholder values below with your actual SendGrid credentials
 */

// SendGrid SMTP Configuration
define('SENDGRID_HOST', 'smtp.sendgrid.net');
define('SENDGRID_PORT', 587);
define('SENDGRID_USERNAME', 'apikey'); // This is always 'apikey' for SendGrid
define('SENDGRID_PASSWORD', ''); // Replace with your actual API key
define('SENDGRID_FROM_EMAIL', ''); // Replace with your verified sender email
define('SENDGRID_FROM_NAME', '');

// Toggle to use SendGrid Web API instead of SMTP (true => API, false => SMTP)
define('SENDGRID_USE_API', false);
// Optional reply-to when using API or SMTP
define('SENDGRID_REPLY_TO_EMAIL', '');

// Email settings
define('EMAIL_ENABLED', true); // Set to false to disable email sending
define('EMAIL_DEBUG', false); // Set to true to enable SMTP debugging

/**
 * Instructions for getting your SendGrid API key:
 * 
 * 1. Log in to your SendGrid account
 * 2. Go to Settings > API Keys
 * 3. Click "Create API Key"
 * 4. Give it a name (e.g., "PageSpeed Monitor")
 * 5. Choose "Restricted Access" and give it "Mail Send" permissions
 * 6. Copy the generated API key and paste it above
 * 
 * Important: Keep your API key secure and never commit it to version control!
 */
