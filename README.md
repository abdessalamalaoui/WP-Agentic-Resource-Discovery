# Abdessalam AI Agentic Resource Discovery

This repository contains two WordPress plugins from Amazing Media that work together to make WordPress content easier for AI agents and crawlers to discover:

- `abdessalam-ai-agentic-discovery`: publishes an agent-facing resource discovery catalog and basic telemetry.
- `wp-agentic-search-api`: adds a public REST search endpoint at `/wp-json/agentic/v1/search`.

For setup, daily use, endpoint examples, and troubleshooting, see [HELP.md](HELP.md).

## Plugins

### Abdessalam AI Agentic Resource Discovery (ARD)

- Version: 2.2.0
- Folder: `abdessalam-ai-agentic-discovery`
- Main file: `abdessalam-ai-agentic-discovery/abdessalam-ai-agentic-discovery.php`

### Abdessalam AI Agentic Search API

- Version: 1.5.2
- Folder: `wp-agentic-search-api`
- Main file: `wp-agentic-search-api/wp-agentic-search-api.php`

## Installation

1. Copy each plugin folder you want to use into `wp-content/plugins/`.
2. Open the WordPress admin dashboard.
3. Go to Plugins.
4. Activate the plugin or plugins.

For the full ARD workflow, activate both plugins. The discovery plugin advertises a search capability, and the search API plugin provides that live search endpoint.

## Packaging

The original ZIP files are local build artifacts. Source folders are intended to be tracked in GitHub; ZIP packages can be uploaded to GitHub Releases when needed.
