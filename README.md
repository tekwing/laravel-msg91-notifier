# Laravel MSG91 Notifier

Dynamic **SMS**, **WhatsApp**, and **Email** notifications via [MSG91](https://msg91.com/) for Laravel applications—complete with database-backed channel toggles, dynamic template variable mapping, live test sending, and a non-intrusive admin UI that scaffolds cleanly into isolated project folders.

---

## Key Features

- **Channel-Specific & Multi-Channel Triggers:** Fire individual channels with `triggerSms()`, `triggerWhatsApp()`, and `triggerEmail()`, or broadcast across all active channels at once with `trigger()`.
- **Database-Driven Templates & Toggles:** Enable or disable entire channels or individual event templates at runtime without redeploying code.
- **Dynamic & Dot-Notation Variable Mapping:** Map MSG91 template placeholders (e.g., `var1`, `customer_name`, `otp`) to flat or nested keys (e.g., `order.id`) in your payload array.
- **Collision-Free Test Preview:** Configure channels and send live test messages immediately after installation at `/msg91-notifier/test` without conflicting with existing `/admin/*` routes.
- **Isolated UI Scaffolding:** Run `php artisan msg91:install-ui` whenever you are ready to copy the controller, Blade view, and route file into dedicated `Msg` / `msg` folders under your own middleware control.

---

## Requirements

- **PHP:** `^8.2`
- **Laravel:** `^10.0 | ^11.0 | ^12.0`
- **GuzzleHTTP:** `^7.8`
- Active **MSG91** account and Auth Key

---

## Step 1: Install the Package

Install the package via Composer:

```bash
composer require tekwing/laravel-msg91-notifier
```

Laravel's package auto-discovery automatically registers `Msg91NotifierServiceProvider` and the `Msg91Notifier` facade.

---

## Step 2: Publish the Configuration File

Publish `config/msg91-notifier.php` to customize your default event keys and UI route prefixes:

```bash
php artisan vendor:publish --tag="msg91-config"
```

---

## Step 3: Configure Environment Variables

Add your MSG91 credentials and optional UI settings to your project's `.env` file:

```env
MSG91_AUTH_KEY=your_msg91_auth_key

# Optional UI Settings
MSG91_UI_ENABLED=true
MSG91_TEST_PREFIX=msg91-notifier/test
MSG91_UI_PREFIX=admin/msg91
```

| Variable | Default | Description |
| :--- | :--- | :--- |
| `MSG91_AUTH_KEY` | `null` | Your MSG91 API Auth Key. |
| `MSG91_UI_ENABLED` | `true` | Enables or disables the built-in `/msg91-notifier/test` route. |
| `MSG91_TEST_PREFIX` | `msg91-notifier/test` | Temporary URL path active before `msg91:install-ui` is run. |
| `MSG91_UI_PREFIX` | `admin/msg91` | URL prefix used by `routes/msg.web.php` after scaffolding the UI. |

---

## Step 4: Run Database Migrations

Run the package migrations to create the `msg91_channels` and `notification_templates` tables:

```bash
php artisan migrate
```

- **`msg91_channels`:** Stores channel-level enable/disable flags and credentials (such as SMS Sender ID, WhatsApp Integrated Number, and Email From Address/Domain).
- **`notification_templates`:** Stores event keys, MSG91 Template IDs, variable mappings, and per-template active toggles.

---

## Step 5: Configure Channels & Templates (Built-In Test UI)

Right after migrating, open the built-in dashboard in your browser:

```text
[http://127.0.0.1:8000/msg91-notifier/test](http://127.0.0.1:8000/msg91-notifier/test)
```

1. **Configure Channels:** Enable **SMS**, **WhatsApp**, or **Email** and save each channel's sender settings.
2. **Create a Template:** Select a channel, pick a predefined event key from `config/msg91-notifier.php` (or enter a custom event key), paste your **MSG91 Template ID**, and map your template variables to payload keys.
3. **Send a Test:** Click **Test** on any saved template, enter a phone number or email address with sample variable values, and inspect the live MSG91 API response.

---

## Step 6: Adopt & Customize the UI in Your Host Project

When you are ready to integrate the settings UI into your application's own admin panel and protect it with your authentication middleware, run:

```bash
php artisan msg91:install-ui
```

*(Pass `--force` to overwrite existing scaffolded files.)*

### What This Command Creates

To avoid disturbing your existing controllers, views, or routes, the command places all files into dedicated folders:

- `app/Http/Controllers/Msg/Msg91SettingsController.php`
- `resources/views/msg/index.blade.php`
- `routes/msg.web.php`

### Registering `routes/msg.web.php`

Once `routes/msg.web.php` is generated, the package automatically disables `/msg91-notifier/test` so no unprotected test URL remains active.

Open your host project's `routes/web.php` and include `routes/msg.web.php` inside whichever middleware or route group you prefer:

```php
// Option A: Standard web access
require __DIR__ . '/msg.web.php';

// Option B: Protected behind your application's auth / admin middleware
Route::middleware(['web', 'auth'])->group(function () {
    require __DIR__ . '/msg.web.php';
});
```

Your dashboard is now live at `/admin/msg91` (or whatever `MSG91_UI_PREFIX` you configured), and you can freely edit `app/Http/Controllers/Msg/Msg91SettingsController.php`, `resources/views/msg/index.blade.php`, and `routes/msg.web.php` to match your project's layout and authorization rules.

---

## Step 7: Trigger Notifications in Your Code

Use the `Msg91Notifier` facade anywhere in your controllers, jobs, or event listeners.

### 1. Channel-Specific Triggers (`triggerSms`, `triggerWhatsApp`, `triggerEmail`)

Use dedicated channel methods when an action should only go through one specific channel:

#### Send SMS Only
```php
use Tekwing\Msg91Notifier\Facades\Msg91Notifier;

// Accepts a single mobile number string or an array of mobile numbers
Msg91Notifier::triggerSms(
    eventKey: 'otp_verification',
    mobiles: '919876543210',
    data: [
        'otp' => '482910',
    ]
);
```

#### Send WhatsApp Only
```php
use Tekwing\Msg91Notifier\Facades\Msg91Notifier;

// Accepts a single recipient string or an array of recipients
Msg91Notifier::triggerWhatsApp(
    eventKey: 'order_shipped',
    recipients: '919876543210',
    data: [
        'customer_name' => 'Arun Kumar',
        'tracking_id'   => 'AWB-99812',
    ]
);
```

#### Send Email Only
```php
use Tekwing\Msg91Notifier\Facades\Msg91Notifier;

Msg91Notifier::triggerEmail(
    eventKey: 'order_placed',
    toEmail: 'customer@example.com',
    toName: 'Arun Kumar',
    data: [
        'customer_name' => 'Arun Kumar',
        'order' => [
            'id'     => 'ORD-1042',
            'amount' => '1,499.00',
        ],
    ]
);
```

### 2. Multi-Channel Event Trigger (`trigger`)

Use `trigger()` to automatically fire **all active channels** (SMS, WhatsApp, and/or Email) enabled for that `eventKey` in the admin UI:

```php
use Tekwing\Msg91Notifier\Facades\Msg91Notifier;

$results = Msg91Notifier::trigger(
    eventKey: 'order_placed',
    recipient: [
        'phone' => '919876543210',
        'email' => 'customer@example.com',
        'name'  => 'Arun Kumar',
    ],
    data: [
        'customer_name' => 'Arun Kumar',
        'order_id'      => 'ORD-1042',
        'amount'        => '1,499.00',
    ]
);
```

### How Variable Mapping & Responses Work

- **Variable Mapping:** If your MSG91 template expects `{{var1}}` and `{{var2}}`, and the UI maps `var1` $\rightarrow$ `customer_name` and `var2` $\rightarrow$ `order.id`, `Msg91Notifier` automatically resolves flat and dot-notation keys from `$data` before calling the MSG91 API.
- **WhatsApp Components:** Plain string values are automatically formatted as WhatsApp text components (`['type' => 'text', 'value' => '...']`), while structured component arrays (such as media headers or buttons containing `'type'`) are passed through untouched.
- **Safe Skipping:** If a channel is disabled, missing credentials, or has no active template for the given `eventKey`, the method returns `['status' => 'skipped', 'reason' => '...']` without throwing an exception.

---

## Disabling the Built-In UI Completely

If you manage database records directly and never want the temporary test route registered (without running `msg91:install-ui`), set in `.env`:

```env
MSG91_UI_ENABLED=false
```

---

## License

This package is open-sourced software licensed under the [MIT License](LICENSE).