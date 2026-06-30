=== Abdessalam AI Agentic Resource Discovery (ARD) ===
Contributors: abdessalamalaoui
Tags: ai, discovery, search, rest-api, telemetry
Requires at least: 6.0
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 2.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Publishes an agent-facing ai-catalog.json manifest, robots.txt discovery signal, header metadata, and basic telemetry for WordPress.

== Description ==

Abdessalam AI Agentic Resource Discovery (ARD) helps a WordPress site expose structured discovery information for AI agents and automated crawlers.

The plugin serves a live JSON manifest at:

* `/.well-known/ai-catalog.json`
* `/ai-catalog.json`

It also adds an `Agentic-Path` declaration to `robots.txt`, adds a discovery link tag to the page header, and records basic telemetry when agents request the manifest or the companion search endpoint.

The default catalog capability points to `/wp-json/agentic/v1/search?query={search_term}`. For a complete search workflow, install and activate the companion Abdessalam AI Agentic Search API plugin.

== Features ==

* Live `ai-catalog.json` manifest generation.
* Admin screen under Settings > Agentic Catalog.
* Editable organization name and capability list.
* Custom capability repeater for additional tools or endpoints.
* `robots.txt` discovery signal.
* HTML header discovery metadata.
* Basic telemetry for manifest discovery and Search API execution requests.

== Installation ==

1. Upload the `abdessalam-ai-agentic-discovery` folder to `/wp-content/plugins/`.
2. Activate Abdessalam AI Agentic Resource Discovery (ARD) through the Plugins screen in WordPress.
3. Go to Settings > Agentic Catalog.
4. Set your Organization / Authority Name.
5. Review or edit the default capability.
6. Click Save Agentic Catalog.

== Frequently Asked Questions ==

= Where is the catalog served? =

The catalog is served at `/.well-known/ai-catalog.json` and `/ai-catalog.json`.

= Does this plugin expose private content? =

No. This plugin publishes capability metadata. The default capability can point to a public search API if the companion Search API plugin is installed.

= What does the telemetry log store? =

It stores the event type, detected agent label, route/query metadata, timestamp, and IP origin. The log is capped at 200 records and can be cleared from the admin screen.

= Can I add my own tools? =

Yes. Use Settings > Agentic Catalog and click Add Additional Tool / Capability.

== Screenshots ==

1. Agentic Catalog admin screen with telemetry and capability settings.

== Changelog ==

= 2.2.0 =
* Added WordPress.org-ready metadata, internationalization support, safer request handling, and plugin directory readme.

== Upgrade Notice ==

= 2.2.0 =
Adds WordPress.org-ready metadata and translation support without changing the public catalog URLs.
