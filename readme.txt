=== Fixora Autoload Guard ===
Contributors: 0322lf
Tags: autoload, database, performance, site health, options
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Stop autoload bloat from slowing down every page load. See your heaviest autoloaded options, safely switch off autoload, and sweep expired transients.

== Description ==

Every time someone visits your site, WordPress loads **all autoloaded options into memory** — on every single page view. Over time, plugins and themes pile options into that autoload bucket, and your whole site gets slower: slower pages, slower admin, higher memory usage.

**Fixora Autoload Guard shows you exactly what's in that bucket and lets you fix it safely.**

= What it does =

* **Autoload dashboard** — total autoloaded size at a glance, with a clear Healthy / Getting heavy / Overloaded status. Site Health starts warning around 800 KB; you'll know long before that.
* **Heaviest options table** — the 100 largest options in your database, with size, type, autoload status, and a one-click switch to turn autoload off (or back on). No data is ever deleted.
* **Expired transient sweeper** — finds expired transients still sitting in your database and deletes them in one click, with a confirmation step.
* **Site Health integration** — adds an "Autoloaded options size" test to Tools → Site Health, so problems surface where you already look.
* **Safety first** — core WordPress options are protected and can't be touched. Every action needs admin capabilities and a security nonce. Switching autoload off never deletes data; the option simply loads on demand instead of on every request.

= Who is it for? =

Site owners, freelancers, and agencies who want a faster site without touching code or the database directly. If you have seen the "autoloaded options" warning in Site Health and wondered what to do about it, this plugin helps you find the cause.

= Privacy =

Autoload Guard processes everything locally on your server. No data leaves your site, no external services, no tracking.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/fixora-autoload-guard` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Go to Tools → Autoload Guard to run your first scan.

== Frequently Asked Questions ==

= Is it safe to switch off autoload? =

Yes. Switching autoload off does not delete anything — the option stays in the database and WordPress still loads it whenever it's actually requested. It just stops loading on *every* page view. Core options are protected and can't be changed at all.

= Will this break my site? =

The plugin only changes the autoload flag, never values. If anything ever behaves unexpectedly, you can switch autoload back on with one click from the same table.

= What is the 800 KB threshold? =

WordPress Site Health flags autoloaded options as a performance problem when they grow too large (around 800 KB). Autoload Guard warns you at 512 KB so you can act early.

= Does it work on multisite? =

Yes. Activate it per site and each site gets its own scan.

== Screenshots ==

1. The Autoload Guard dashboard: total autoloaded size, status, and expired transient sweeper.
2. The heaviest autoloaded options table with one-click autoload switching.
3. The "Autoloaded options size" test inside Tools → Site Health.

== Changelog ==

= 1.0.2 =
* Code review follow-up: unique fixoaugu prefix confirmed across the whole plugin, nonce check moved before reading request data, and the autoload size query now uses explicit placeholders.
* Fix: the expired transient sweeper now also removes orphaned transient timeouts (a timeout row whose value was already gone), which it used to count but could not delete.
* Tested up to WordPress 7.2.

= 1.0.1 =
* All functions, classes, constants, hooks, nonces, page slugs, and style handles now use the unique fixoaugu prefix.
* Removed the load_plugin_textdomain() call (translations are loaded by WordPress.org).
* Readme: reduced tags to five and removed roadmap mentions.

= 1.0.0 =
* Initial release: autoload dashboard, heaviest-options table with safe toggling, expired transient sweeper, and Site Health integration.

== Upgrade Notice ==

= 1.0.2 =
Review follow-up and WordPress 7.2 compatibility. No changes to how the plugin works.

= 1.0.1 =
Code prefix and readme clean-up for the WordPress.org review. No changes to how the plugin works.

= 1.0.0 =
First release — install, activate, and run your first scan from Tools → Autoload Guard.
