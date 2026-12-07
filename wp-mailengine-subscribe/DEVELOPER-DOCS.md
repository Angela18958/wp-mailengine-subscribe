# MailEngine Subscribe - Developer Documentation

## Overview

This document covers everything a developer needs to install, configure, and deploy the **MailEngine Subscribe** WordPress plugin. The plugin connects a WordPress site to a self-hosted MailEngine email marketing platform, allowing visitors to subscribe to newsletters via a shortcode form.

---

## Architecture

```
WordPress Site (any)
   |
   |  POST /api/v1/subscribe
   |  (API key auth - no JWT)
   v
MailEngine API (https://bookmyad.co.za:8500)
   |
   +-- Validates API key against .env (SUBSCRIBE_API_KEY)
   +-- Validates workspace_id and list_id
   +-- Creates or updates contact (status: subscribed)
   +-- Adds contact to specified list
   |
   v
MariaDB (2t0hw_469email_marketing)
   +-- contacts table (UUID, email, first_name, last_name, status, custom_attributes)
   +-- contact_lists table (many-to-many: contact <-> list)
   +-- lists table (UUID, name, workspace_id)
```

---

## Components

### 1. Backend: Subscribe API Endpoint

**File:** `/var/www/email-marketing/backend/server.js` (on MailEngine server)

A public POST endpoint was added to the Express API. It does **not** require JWT authentication - instead it validates a shared API key stored in the server's `.env` file.

#### Endpoint

```
POST /api/v1/subscribe
```

#### Request Body (JSON)

| Field | Type | Required | Description |
|---|---|---|---|
| api_key | string | Yes | The SUBSCRIBE_API_KEY from MailEngine .env |
| workspace_id | string (UUID) | Yes | Target workspace UUID |
| email | string | Yes | Subscriber email address |
| first_name | string | No | Subscriber first name |
| last_name | string | No | Subscriber last name |
| list_id | string (UUID) | No | Target list UUID within the workspace |

#### Response - Success (201)

```json
{
  "success": true,
  "contact_id": "uuid-here",
  "email": "user@example.com",
  "status": "subscribed"
}
```

#### Response - Error

| HTTP Code | Example Error |
|---|---|
| 400 | Invalid email format |
| 400 | workspace_id is required |
| 401 | Invalid API key |
| 503 | Subscribe endpoint not configured |
| 500 | Subscription failed. Please try again. |

#### Health Check

```
GET /api/v1/subscribe/health
```

Returns:
```json
{ "subscribe_enabled": true }
```

#### Behavior

- **New email:** Creates a contact with status subscribed, adds to list if provided.
- **Existing email (subscribed):** Updates first/last name if provided. No duplicate error.
- **Existing email (unsubscribed/cleaned):** Re-subscribes - sets status back to subscribed, updates name.
- **List validation:** Verifies the list belongs to the specified workspace before adding the contact.

#### Environment Variable

The MailEngine server's `.env` file must contain:

```
SUBSCRIBE_API_KEY=me_sub_483c468221d246e9b20dc12ce83abf5e
```

Located at: `/var/www/email-marketing/backend/.env`

After changing the .env file, restart the API:
```bash
systemctl restart email-api
```

---

### 2. WordPress Plugin

**Folder:** `wp-mailengine-subscribe/`

#### File Structure

```
wp-mailengine-subscribe/
+-- mailengine-subscribe.php      Main plugin file (shortcode, AJAX handler, enqueues)
+-- includes/
|   +-- settings-page.php         Admin settings page + connection test
+-- assets/
|   +-- style.css                 Minimal CSS (inherits theme typography)
|   +-- script.js                 jQuery AJAX form submission
+-- readme.md
+-- DEVELOPER-DOCS.md             This document
```

#### Installation

1. Zip the plugin folder as `wp-mailengine-subscribe.zip`
2. WordPress Admin -> Plugins -> Add New -> Upload Plugin
3. Upload the zip -> Activate

#### Settings Page

Location: **Settings -> MailEngine Subscribe**

| Setting | Description | Example |
|---|---|---|
| API URL | Base URL of MailEngine instance | https://bookmyad.co.za |
| API Key | The SUBSCRIBE_API_KEY from MailEngine .env | me_sub_483c468221d246e9b20dc12ce83abf5e |
| Workspace ID | UUID of the target workspace | 1de51a9f-d334-4a7c-bc35-5ae5b47e2d68 |
| Default List ID | UUID of default list (optional) | 715306b9-5cf3-4415-9c7e-0c91f3b7e721 |
| Button Text | Submit button label | Subscribe |
| Success Message | Shown after successful subscription | Thank you for subscribing! |
| Error Message | Shown on API failure | Something went wrong. Please try again. |
| Already Subscribed Message | Shown when email already exists | You are already subscribed to our newsletter. |

#### Shortcode

```
[mailengine_subscribe]
```

With a specific list override:
```
[mailengine_subscribe list_id="715306b9-5cf3-4415-9c7e-0c91f3b7e721"]
```

The list_id attribute overrides the Default List ID from settings. The Workspace ID always comes from settings.

#### Form Fields

- First name (optional, text input)
- Last name (optional, text input)
- Email address (required, email input)

#### AJAX Flow

1. User fills form -> clicks Subscribe
2. jQuery sends POST to admin-ajax.php with action me_subscribe + nonce
3. WordPress PHP sanitizes inputs, validates email
4. PHP sends wp_remote_post() to MailEngine /api/v1/subscribe
5. Response relayed back to browser as JSON
6. Success/error message shown inline - no page reload

#### Styling

The plugin CSS is minimal and inherits the active theme's typography (font-family: inherit, font-size: inherit). The submit button color can be overridden via CSS custom properties:

```css
.me-subscribe-form .me-submit-btn {
    --me-btn-bg: #your-brand-color;
    --me-btn-color: #your-text-color;
}
```

Default button: blue (#2563eb) background, white text.


---

## Configuration Reference: Workspaces and Lists

These are the current values in the MailEngine database. Use these when configuring the plugin on any WordPress site.

### Workspaces

| Workspace | ID | Contacts |
|---|---|---|
| Default Workspace | 84185add-bd85-11f1-b0f7-001e67cdc3bc | 271 (221 subscribed) |
| OA Media | 1de51a9f-d334-4a7c-bc35-5ae5b47e2d68 | 95 (95 subscribed) |
| SimpleBid | 5bb92b79-eb39-4443-be6b-27b77a28e0ed | 0 |

### Lists

| List Name | Workspace | List ID | Subscribers |
|---|---|---|---|
| October leads | Default Workspace | a76af956-960a-4072-8a17-b785363ab505 | 18 |
| Campaign Testing | Default Workspace | cbe816b9-2ddb-452b-8fe6-855de202264b | 8 |
| my list | Default Workspace | 1bd1ae56-359a-40e9-97c5-b72ee941a84e | 0 |
| Wiggle Digital | Default Workspace | db50ab5e-ff64-4b91-8cf0-317a7cc00983 | 52 |
| Advertising - OA Media | OA Media | bb44a4a8-e2bf-4053-bd9e-d27e9916cffa | 183 |
| Billboards | OA Media | 715306b9-5cf3-4415-9c7e-0c91f3b7e721 | 43 |
| Newspaper | OA Media | 246bbc01-8801-4f56-8964-ea4df23a7ce5 | 49 |
| Sedfa | SimpleBid | 98a345b8-949c-4559-a2da-e696c6a95e07 | 10 |

---

## Deployment Examples

### Example 1: OA Media Website -> Billboards List

Plugin settings:
- **API URL:** https://bookmyad.co.za
- **API Key:** me_sub_483c468221d246e9b20dc12ce83abf5e
- **Workspace ID:** 1de51a9f-d334-4a7c-bc35-5ae5b47e2d68
- **Default List ID:** 715306b9-5cf3-4415-9c7e-0c91f3b7e721

Shortcode: [mailengine_subscribe]

### Example 2: Wiggle Digital Website -> Wiggle Digital List

Plugin settings:
- **API URL:** https://bookmyad.co.za
- **API Key:** me_sub_483c468221d246e9b20dc12ce83abf5e
- **Workspace ID:** 84185add-bd85-11f1-b0f7-001e67cdc3bc
- **Default List ID:** db50ab5e-ff64-4b91-8cf0-317a7cc00983

Shortcode: [mailengine_subscribe]

### Example 3: Multi-list on One Site

Settings default to one list (e.g., Billboards), but individual pages override:

```
[mailengine_subscribe]                                               -> Billboards (default)
[mailengine_subscribe list_id="246bbc01-8801-4f56-8964-ea4df23a7ce5"] -> Newspaper
[mailengine_subscribe list_id="bb44a4a8-e2bf-4053-bd9e-d27e9916cffa"] -> Advertising - OA Media
```

---

## Testing

### Test the Backend Endpoint

From the MailEngine server or any machine with curl:

```bash
# Health check
curl https://bookmyad.co.za/api/v1/subscribe/health

# Subscribe a test contact
curl -X POST https://bookmyad.co.za/api/v1/subscribe \
  -H "Content-Type: application/json" \
  -d '{
    "api_key": "me_sub_483c468221d246e9b20dc12ce83abf5e",
    "workspace_id": "84185add-bd85-11f1-b0f7-001e67cdc3bc",
    "email": "test@example.com",
    "first_name": "Test",
    "last_name": "User"
  }'
```

### Test from WordPress Admin

Settings -> MailEngine Subscribe -> **Test Connection** button verifies the endpoint is reachable and configured.

---

## Troubleshooting

| Problem | Likely Cause | Fix |
|---|---|---|
| Subscribe endpoint not configured (503) | SUBSCRIBE_API_KEY missing from .env | Add key to .env, restart email-api |
| Invalid API key (401) | Wrong API key in plugin settings | Copy exact value from MailEngine .env |
| Form submits but no success message | API URL incorrect or unreachable | Check API URL in settings, run Test Connection |
| Subscribers not appearing in list | Wrong list_id or list does not belong to workspace | Verify list UUID belongs to the configured workspace |
| Cannot reach MailEngine | Network/DNS issue or MailEngine down | Check systemctl status email-api on MailEngine server |

### MailEngine Service Commands

```bash
ssh root@75.119.148.138

# Check service status
systemctl status email-api

# Restart the API
systemctl restart email-api

# Check logs
journalctl -u email-api -f --since "10 min ago"

# Verify .env has the key
grep SUBSCRIBE_API_KEY /var/www/email-marketing/backend/.env

# Verify endpoint is responding
curl -s http://localhost:8500/api/v1/subscribe/health
```

---

## Security Notes

- The subscribe API key (SUBSCRIBE_API_KEY) is a shared secret stored in MailEngine's .env file. It is **not** a JWT and has no admin access - it can only create/update subscriber contacts.
- The plugin stores the API key in WordPress wp_options table. This is standard for WordPress plugins, but ensure the WP admin is secured.
- All subscriber emails are sanitized (sanitize_email()) and validated (is_email()) on the WordPress side before being sent to MailEngine.
- MailEngine validates email format server-side as well.
- Nonce protection on the AJAX endpoint prevents CSRF attacks.
- The API key does not grant access to campaigns, user management, or any admin functionality.

---

## Adding New Workspaces or Lists

If you create a new workspace or list in MailEngine admin, the plugin does not need updating. Just use the new UUID values in the plugin settings or shortcode.

To find UUIDs for all workspaces and lists:

```bash
ssh root@75.119.148.138

# All workspaces
mysql -h dedi1222.jnb1.host-h.net -u vl3t8_k7taj -p<pwd> 2t0hw_469email_marketing \
  -e "SELECT id, name FROM workspaces ORDER BY name;"

# All lists with workspace info
mysql -h dedi1222.jnb1.host-h.net -u vl3t8_k7taj -p<pwd> 2t0hw_469email_marketing \
  -e "SELECT l.id, l.name, w.name AS workspace FROM lists l JOIN workspaces w ON l.workspace_id = w.id ORDER BY w.name, l.name;"
```

Or via the MailEngine admin API (requires JWT login):
```
GET /api/v1/workspaces
GET /api/v1/lists
```

---

## Server Infrastructure

### MailEngine Server

| Detail | Value |
|---|---|
| IP | 75.119.148.138 |
| Hostname | vmi1548356.hndhosting.net |
| OS | Ubuntu 22.04.5 LTS |
| App Directory | /var/www/email-marketing/ |
| API Port | 8500 |
| Domain | https://bookmyad.co.za |
| Admin URL | https://bookmyad.co.za/admin/ |
| Services | email-api, email-worker@1, email-worker@2, email-scheduler |

### Database

| Detail | Value |
|---|---|
| Host | dedi1222.jnb1.host-h.net |
| Database | 2t0hw_469email_marketing |
| Charset | utf8mb4 |

---

## Version History

| Version | Date | Changes |
|---|---|---|
| 1.0.0 | 2026-12-04 | Initial release: subscribe endpoint + WordPress plugin |

---

*Documentation last updated: 2026-12-04*
*Author: Earl Mhlanga*
*MailEngine: https://bookmyad.co.za*
