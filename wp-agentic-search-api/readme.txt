=== Abdessalam AI Agentic Search API ===
Contributors: abdessalamalaoui
Tags: ai, search, rest-api, json, discovery
Requires at least: 6.0
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.5.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds a public REST search endpoint for published WordPress content, optimized for AI agents and discovery catalogs.

== Description ==

Abdessalam AI Agentic Search API registers a public JSON search endpoint for selected public post types.

Endpoint:

`/wp-json/agentic/v1/search?query=search+terms`

The endpoint returns up to 10 published results with:

* `title`
* `permalink`
* `snippet`

The plugin also includes an admin screen under Settings > Search API (ARD), where site owners choose searchable post types and copy ready-to-paste capability values for an Agentic Resource Discovery catalog.

== Features ==

* Public REST endpoint for agent-friendly content search.
* Admin setting for selecting searchable public post types.
* JSON responses containing title, permalink, and snippet fields.
* Ready-to-copy catalog configuration values.
* Companion workflow for Abdessalam AI Agentic Resource Discovery (ARD).

== Installation ==

1. Upload the `wp-agentic-search-api` folder to `/wp-content/plugins/`.
2. Activate Abdessalam AI Agentic Search API through the Plugins screen in WordPress.
3. Go to Settings > Search API (ARD).
4. Select the public post types that agents may search.
5. Click Save Indexing Scheme.
6. Test the endpoint with `/wp-json/agentic/v1/search?query=test`.

== Frequently Asked Questions ==

= Is the endpoint public? =

Yes. The endpoint is public by design so AI agents and discovery systems can query published content. Choose the searchable post types carefully.

= Does it search private posts? =

No. The endpoint queries published content only.

= How many results are returned? =

The endpoint returns up to 10 results per request.

= How do I connect this to the ARD catalog? =

Use the ready-to-copy values shown in Settings > Search API (ARD), or install the companion Abdessalam AI Agentic Resource Discovery plugin, which includes a default search capability.

== Screenshots ==

1. Search API settings screen with post type selection and catalog configuration values.

== Changelog ==

= 1.5.2 =
* Added WordPress.org-ready metadata, internationalization support, stricter post type sanitization, and plugin directory readme.

== Upgrade Notice ==

= 1.5.2 =
Adds WordPress.org-ready metadata and translation support without changing the REST endpoint URL.
