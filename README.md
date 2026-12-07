# MailEngine Subscribe

WordPress plugin that adds a newsletter subscription form connected to your MailEngine email marketing platform.

## Installation

1. Zip the plugin folder: `wp-mailengine-subscribe/`
2. Upload via WordPress admin: **Plugins → Add New → Upload Plugin**
3. Activate the plugin
4. Go to **Settings → MailEngine Subscribe** and configure:
   - **API URL**: Your MailEngine URL (e.g., `https://bookmyad.co.za`)
   - **API Key**: The SUBSCRIBE_API_KEY from MailEngine's .env file
   - **Workspace ID**: UUID from MailEngine
   - **Default List ID**: UUID of the list subscribers should join (optional, can be set per shortcode)

## Usage

Place the shortcode on any page or post:

```
[mailengine_subscribe]
```

To target a specific list:

```
[mailengine_subscribe list_id="your-list-uuid-here"]
```

## Backend Requirements

The MailEngine server must have:
- The `POST /api/v1/subscribe` endpoint (added to server.js)
- `SUBSCRIBE_API_KEY` set in `/var/www/email-marketing/backend/.env`

## Form Fields

- First name (optional)
- Last name (optional)
- Email address (required)

Subscribers are created with status `subscribed` immediately. Existing unsubscribed contacts are re-subscribed.

## Customization

Override the button color via CSS custom property:

```css
.me-subscribe-form .me-submit-btn {
    --me-btn-bg: #your-color;
    --me-btn-color: #your-text-color;
}
```

## Version

1.0.0 — 2026-12-04
