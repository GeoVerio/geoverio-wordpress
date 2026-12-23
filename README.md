# GeoVerio IP Lookup · 0.1.0

Check an IP address manually from Tools without collecting visitor traffic.

## Install

Use WordPress 6.5 or later with PHP 8.1 or later. Upload the plugin ZIP from the [GitHub release](https://github.com/GeoVerio/geoverio-wordpress/releases/tag/v0.1.0) under Plugins → Add New → Upload Plugin. Alternatively, copy `geoverio-wordpress.php` into `wp-content/plugins/geoverio-wordpress/`.

Set the server environment variable `GEOVERIO_API_KEY` using your host's secret manager. Add this line to `wp-config.php` above the WordPress bootstrap, once even when both integrations are installed.

```php
define('GEOVERIO_API_KEY', getenv('GEOVERIO_API_KEY') ?: '');
```

Activate the plugin. Visit Tools → GeoVerio IP Lookup using a staff account with `manage_options`. Try 8.8.8.8 and review the network owner and risk signals.

## Privacy and limits

Each search sends the entered IP to GeoVerio using your API allowance. Enter a public example such as 8.8.8.8. A network signal cannot establish a visitor’s identity. The tool sends an HTTPS GET to `https://ip.geoverio.com/v1/ip/` after a staff submission. Requests include the server credential in the Authorization header. Keep logs private. Avoid personal or sensitive test data.

The plugin stores a five-second staff cooldown transient. It creates no public lookup endpoint and stores no result history. No scheduled checks run. Deactivation stops the tool. Remove the credential if no other integration uses it.

[API documentation](https://www.geoverio.com/docs/ip-lookup) · [Privacy](https://www.geoverio.com/page/privacy) · [Terms](https://www.geoverio.com/page/terms)

## Offline checks

Run `php tests/plugin.php` with PHP CLI. The test uses WordPress stubs and performs no network requests. Verify activation and menu access in a staging WordPress site before deployment.

No open-source license has been assigned to this release.
