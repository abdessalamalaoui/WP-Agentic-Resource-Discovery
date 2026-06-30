# Abdessalam AI Agentic Resource Discovery Help Guide

This guide explains how to install, configure, test, and use the two plugins in this repository.

## What The Plugins Do

### Abdessalam AI Agentic Resource Discovery (ARD)

Folder: `abdessalam-ai-agentic-discovery`

This plugin publishes an AI discovery catalog for your WordPress site. It:

- Serves a live catalog at `/.well-known/ai-catalog.json`.
- Also serves the same catalog at `/ai-catalog.json`.
- Adds an `Agentic-Path` line to `robots.txt`.
- Adds a discovery link tag in the HTML page header.
- Provides an admin screen at Settings > Agentic Catalog.
- Logs catalog discovery requests and search API requests in a telemetry table.

### Abdessalam AI Agentic Search API

Folder: `wp-agentic-search-api`

This plugin exposes published WordPress content through a simple JSON search endpoint. It:

- Registers a public REST endpoint at `/wp-json/agentic/v1/search`.
- Accepts a required `query` parameter.
- Searches selected public post types.
- Returns up to 10 published results with `title`, `permalink`, and `snippet`.
- Provides an admin screen at Settings > Search API (ARD).
- Shows ready-to-copy values for the ARD capability fields.

## Recommended Setup

Install and activate both plugins for the complete workflow:

1. `Abdessalam AI Agentic Search API` creates the searchable endpoint.
2. `Abdessalam AI Agentic Resource Discovery (ARD)` advertises that endpoint to AI agents through `ai-catalog.json`, `robots.txt`, and page metadata.

The ARD plugin can run by itself if you only want to publish custom capabilities, but the default catalog entry points to the Search API endpoint.

## Installation

1. Download or clone this repository.
2. Copy these folders into your WordPress site's `wp-content/plugins/` directory:
   - `abdessalam-ai-agentic-discovery`
   - `wp-agentic-search-api`
3. In WordPress admin, go to Plugins.
4. Activate `Abdessalam AI Agentic Search API`.
5. Activate `Abdessalam AI Agentic Resource Discovery (ARD)`.

## Configure The Search API

1. In WordPress admin, go to Settings > Search API (ARD).
2. Under Endpoint Indexing Targets, choose which public post types agents can search.
3. Common choices are Posts and Pages.
4. Click Save Indexing Scheme.
5. Use the Test Endpoint Sandbox Execution link to confirm the endpoint returns JSON.

The endpoint format is:

```text
https://example.com/wp-json/agentic/v1/search?query=your+search+terms
```

Example:

```text
https://example.com/wp-json/agentic/v1/search?query=low-carb+dinner+chicken
```

Example response:

```json
[
  {
    "title": "Healthy 20-Minute Low-Carb Chicken Dinner",
    "permalink": "https://example.com/low-carb-chicken-dinner/",
    "snippet": "An easy-to-make, high-protein dish perfect for busy weeknights..."
  }
]
```

## Configure The Agentic Catalog

1. In WordPress admin, go to Settings > Agentic Catalog.
2. Review the Test Active Endpoints section.
3. Open the Catalog Manifest Destination link and confirm it returns JSON.
4. Open the System Robots Indexing link and confirm `Agentic-Path` appears in `robots.txt`.
5. Set the Organization / Authority Name.
6. Review the default capability under Exposed Capabilities & AI Tools.
7. Click Save Agentic Catalog.

The main catalog URL is:

```text
https://example.com/.well-known/ai-catalog.json
```

Backup catalog URL:

```text
https://example.com/ai-catalog.json
```

The catalog JSON includes:

- `schema_version`
- `organization`
- `capabilities`
- `tool_name`
- `urn`
- `description`
- `representative_queries`

## Connect The Search API To The Catalog

If both plugins are active, the ARD plugin creates a default capability for the Search API. The Search API settings screen also shows the same values in a ready-to-copy box:

- Tool/Service Name
- Unique Resource URN
- Capability Description
- Representative Queries

Use those values in Settings > Agentic Catalog if you need to restore or manually update the default search capability.

The important placeholder is:

```text
{search_term}
```

Agents should replace `{search_term}` with URL-encoded keywords.

Example capability endpoint pattern:

```text
https://example.com/wp-json/agentic/v1/search?query={search_term}
```

Example agent call:

```text
GET https://example.com/wp-json/agentic/v1/search?query=low-carb+dinner+chicken
```

## Add A Custom Capability

Use custom capabilities when you want the catalog to advertise another API, tool, or service.

1. Go to Settings > Agentic Catalog.
2. In Exposed Capabilities & AI Tools, click Add Additional Tool / Capability.
3. Fill in Tool/Service Name.
4. Fill in Unique Resource URN.
5. Describe how the capability should be called in Capability Description.
6. Add one representative query per line.
7. Click Save Agentic Catalog.

Example URN style:

```text
urn:ai:example-com:tools:search
```

## Telemetry

The ARD plugin logs two types of activity:

- Manifest Discovery: a request hit `/.well-known/ai-catalog.json` or `/ai-catalog.json`.
- API Search Execution: a request hit `/wp-json/agentic/v1/search`.

The telemetry table shows:

- Timestamp
- Event Classification
- Identified Agent
- Route Meta Tracker / Queries
- IP Origin

The log is stored in WordPress options and is capped at 200 records. Use Clear Log Records in Settings > Agentic Catalog to reset it.

## Testing Checklist

After setup, test these URLs:

```text
https://example.com/.well-known/ai-catalog.json
https://example.com/ai-catalog.json
https://example.com/robots.txt
https://example.com/wp-json/agentic/v1/search?query=test
```

Expected results:

- The catalog URLs return JSON.
- `robots.txt` includes an `Agentic-Path` pointing to the catalog.
- The search endpoint returns a JSON array.
- Search requests appear in the Agent Traffic & Telemetry Log.

## Troubleshooting

### The catalog URL does not load

- Make sure `Abdessalam AI Agentic Resource Discovery (ARD)` is active.
- Clear any page cache, CDN cache, or security plugin cache.
- Check whether a server rule blocks `/.well-known/`.

### The search endpoint returns an empty array

- Make sure `Abdessalam AI Agentic Search API` is active.
- Go to Settings > Search API (ARD) and select at least one post type.
- Confirm the selected post type has published content.
- Try a broader query, such as `test`, `about`, or a word from an existing post title.

### Search requests do not appear in telemetry

- Make sure both plugins are active.
- Trigger a request to `/wp-json/agentic/v1/search?query=test`.
- Refresh Settings > Agentic Catalog.
- Clear caches if requests are being served before WordPress runs.

### The catalog advertises the wrong organization name

- Go to Settings > Agentic Catalog.
- Update Organization / Authority Name.
- Click Save Agentic Catalog.

## Privacy And Access Notes

The Search API endpoint is public by design. It only searches published content from the selected post types, but site owners should still choose those post types carefully.

The telemetry log stores request metadata, including the detected agent label, route/query metadata, timestamp, and IP origin. Clear the log from Settings > Agentic Catalog when needed.
