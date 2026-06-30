<?php
/**
 * Plugin Name: Abdessalam AI Agentic Resource Discovery (ARD)
 * Plugin URI: https://github.com/abdessalamalaoui/WP-Agentic-Resource-Discovery
 * Description: Dynamically generates your ai-catalog.json routing infrastructure with built-in telemetry logs to monitor incoming AI Agent traffic and searches.
 * Version: 2.2.0
 * Author: Amazing Media
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: abdessalam-ai-agentic-discovery
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Load plugin translations.
 */
function wprd_load_textdomain() {
    load_plugin_textdomain(
        'abdessalam-ai-agentic-discovery',
        false,
        dirname(plugin_basename(__FILE__)) . '/languages'
    );
}
add_action('plugins_loaded', 'wprd_load_textdomain');

/**
 * Centralized Engine to retrieve Capabilities with hardcoded Search API defaults
 */
function wprd_get_capabilities_with_defaults() {
    $saved_caps = get_option('wprd_capabilities');
    
    if (is_array($saved_caps)) {
        return $saved_caps;
    }

    $domain = wp_parse_url(home_url(), PHP_URL_HOST);
    $clean_domain = str_replace('.', '-', $domain);
    $base_endpoint_url = home_url('/wp-json/agentic/v1/search');

    return [
        [
            'name'        => __('Site Content Search API', 'abdessalam-ai-agentic-discovery'),
            'urn'         => 'urn:ai:' . $clean_domain . ':tools:search',
            'description' => sprintf(
                /* translators: %s: Search endpoint URL. */
                __('Executes a keyword search across the website content database. The AI routing layer must replace the {search_term} placeholder with properly URL-encoded keywords. Endpoint: %s?query={search_term} (Example routing output for poultry queries: query=low-carb+dinner+chicken)', 'abdessalam-ai-agentic-discovery'),
                $base_endpoint_url
            ),
            'queries'     => implode(
                "\n",
                [
                    __('Search the site for specific topics.', 'abdessalam-ai-agentic-discovery'),
                    __('Find articles about a specific keyword.', 'abdessalam-ai-agentic-discovery'),
                    __('Do you have any content regarding this topic?', 'abdessalam-ai-agentic-discovery'),
                    __('Find a low-carb dinner recipe with chicken from the site.', 'abdessalam-ai-agentic-discovery'),
                ]
            )
        ]
    ];
}

/**
 * High-Performance Telemetry Recorder
 */
function wprd_log_agent_event($type, $meta_data = '') {
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : __('Unknown User-Agent', 'abdessalam-ai-agentic-discovery');
    
    // Parse and normalize specialized AI Crawler Footprints
    $agent_name = __('Unknown AI / Custom Script', 'abdessalam-ai-agentic-discovery');
    if (stripos($ua, 'GPTBot') !== false) {
        $agent_name = 'OpenAI (GPTBot)';
    } elseif (stripos($ua, 'ChatGPT-User') !== false) {
        $agent_name = 'ChatGPT User Layer';
    } elseif (stripos($ua, 'Google-Extended') !== false) {
        $agent_name = 'Google (Google-Extended)';
    } elseif (stripos($ua, 'Googlebot') !== false) {
        $agent_name = 'Google Search Engine';
    } elseif (stripos($ua, 'ClaudeBot') !== false) {
        $agent_name = 'Anthropic (ClaudeBot)';
    } elseif (stripos($ua, 'PerplexityBot') !== false) {
        $agent_name = 'Perplexity AI';
    } elseif (stripos($ua, 'Applebot-AI') !== false || stripos($ua, 'Applebot') !== false) {
        $agent_name = 'Apple Intelligence';
    } elseif (stripos($ua, 'cohere-ai') !== false) {
        $agent_name = 'Cohere Engine';
    } elseif (stripos($ua, 'MetaBot') !== false || stripos($ua, 'facebookexternalhit') !== false) {
        $agent_name = 'Meta Llama Bot';
    } elseif (stripos($ua, 'Bingbot') !== false) {
        $agent_name = 'Microsoft Bing Bot';
    }

    $log_entry = [
        'time'  => current_time('mysql'),
        'type'  => $type,
        'agent' => $agent_name,
        'meta'  => sanitize_text_field($meta_data),
        'ip'    => isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : ''
    ];

    $logs = get_option('wprd_telemetry_logs', []);
    if (!is_array($logs)) {
        $logs = [];
    }

    array_unshift($logs, $log_entry);

    // Keep data array capped at 200 items to guarantee clean system memory speeds
    if (count($logs) > 200) {
        $logs = array_slice($logs, 0, 200);
    }

    update_option('wprd_telemetry_logs', $logs);
}

/**
 * Intercept incoming queries hitting the WordPress Search API Endpoint
 */
add_filter('rest_pre_dispatch', 'wprd_trace_rest_search_agent', 10, 3);
function wprd_trace_rest_search_agent($result, $server, $request) {
    $route = $request->get_route();
    if (strpos($route, '/agentic/v1/search') !== false) {
        $query = $request->get_param('query');
        if (!empty($query)) {
            wprd_log_agent_event(
                'API Search Execution',
                sprintf(
                    /* translators: %s: Search query. */
                    __('Query: %s', 'abdessalam-ai-agentic-discovery'),
                    $query
                )
            );
        } else {
            wprd_log_agent_event('API Search Execution', __('Ping/No Query', 'abdessalam-ai-agentic-discovery'));
        }
    }
    return $result;
}

/**
 * Hook into Admin Settings Layout Matrix
 */
add_action('admin_menu', 'wprd_register_catalog_menu');
function wprd_register_catalog_menu() {
    add_options_page(
        __('Agentic Catalog', 'abdessalam-ai-agentic-discovery'),
        __('Agentic Catalog', 'abdessalam-ai-agentic-discovery'),
        'manage_options',
        'agentic-catalog',
        'wprd_render_catalog_dashboard'
    );
}

/**
 * Real-time Interception Layer for serving the Manifest
 */
add_action('init', 'wprd_intercept_manifest_request');
function wprd_intercept_manifest_request() {
    $request_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';
    $path = untrailingslashit(wp_parse_url($request_uri, PHP_URL_PATH));
    
    if ($path === '/.well-known/ai-catalog.json' || $path === '/ai-catalog.json') {
        
        // Log the discovery event
        wprd_log_agent_event('Manifest Discovery', $request_uri);

        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET');
        header('X-Robots-Tag: index, follow');

        $org_name = get_option('wprd_organization_name', get_bloginfo('name'));
        $raw_capabilities = wprd_get_capabilities_with_defaults();
        
        $manifest = [
            'schema_version' => '2026.1',
            'organization'   => sanitize_text_field($org_name),
            'capabilities'   => []
        ];

        foreach ($raw_capabilities as $capability) {
            $queries_lines = isset($capability['queries']) ? explode("\n", $capability['queries']) : [];
            $clean_queries = array_values(array_filter(array_map('trim', $queries_lines)));

            $manifest['capabilities'][] = [
                'tool_name'              => sanitize_text_field($capability['name']),
                'urn'                    => sanitize_text_field($capability['urn']),
                'description'            => sanitize_textarea_field($capability['description']),
                'representative_queries' => $clean_queries
            ];
        }

        echo wp_json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

/**
 * Signal Discovery Vectors directly inside core Search Crawlers Engine
 */
add_filter('robots_txt', 'wprd_inject_crawler_routing', 10, 2);
function wprd_inject_crawler_routing($output, $public) {
    $catalog_url = home_url('/.well-known/ai-catalog.json');
    $output .= "\n# Agentic Resource Discovery Protocol Specification\n";
    $output .= "Agentic-Path: " . esc_url($catalog_url) . "\n";
    return $output;
}

/**
 * Inject Structured Discovery Meta Layer inside site HTML markup header
 */
add_action('wp_head', 'wprd_inject_header_metadata');
function wprd_inject_header_metadata() {
    $catalog_url = home_url('/.well-known/ai-catalog.json');
    echo '<link class="agentic-catalog" type="application/json" href="' . esc_url($catalog_url) . '">' . "\n";
}

/**
 * Execution Matrix for rendering Administration Options and Telemetry Dashboard
 */
function wprd_render_catalog_dashboard() {
    if (!current_user_can('manage_options')) {
        return;
    }

    // Process Safe Internal Storage Updates
    if (isset($_POST['wprd_save_catalog']) && check_admin_referer('wprd_catalog_action_nonce', 'wprd_nonce')) {
        $organization_name = isset($_POST['wprd_organization_name']) ? sanitize_text_field(wp_unslash($_POST['wprd_organization_name'])) : '';
        update_option('wprd_organization_name', $organization_name);
        
        $posted_caps = isset($_POST['wprd_caps']) ? wp_unslash($_POST['wprd_caps']) : [];
        $sanitized_caps = [];

        if (!is_array($posted_caps)) {
            $posted_caps = [];
        }

        foreach ($posted_caps as $cap) {
            if (is_array($cap) && !empty($cap['name'])) {
                $sanitized_caps[] = [
                    'name'        => sanitize_text_field($cap['name'] ?? ''),
                    'urn'         => sanitize_text_field($cap['urn'] ?? ''),
                    'description' => sanitize_textarea_field($cap['description'] ?? ''),
                    'queries'     => sanitize_textarea_field($cap['queries'] ?? ''),
                ];
            }
        }
        
        update_option('wprd_capabilities', $sanitized_caps);
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Agentic Resource Manifest written and compiled successfully.', 'abdessalam-ai-agentic-discovery') . '</p></div>';
    }

    // Process Log Wiping Engine
    if (isset($_POST['wprd_clear_logs']) && check_admin_referer('wprd_catalog_action_nonce', 'wprd_nonce')) {
        update_option('wprd_telemetry_logs', []);
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Agentic telemetry database cleared successfully.', 'abdessalam-ai-agentic-discovery') . '</p></div>';
    }

    $current_org = get_option('wprd_organization_name', get_bloginfo('name'));
    $current_caps = wprd_get_capabilities_with_defaults();
    $telemetry_logs = get_option('wprd_telemetry_logs', []);
    
    $manifest_link = home_url('/.well-known/ai-catalog.json');
    $robots_link = home_url('/robots.txt');
    ?>

    <div class="wrap wprd-dashboard-wrapper">
        <div class="wprd-header-container">
            <h1 class="wprd-title"><?php esc_html_e('Abdessalam AI Agentic Resource Discovery (ARD)', 'abdessalam-ai-agentic-discovery'); ?></h1>
            <span class="wprd-status-badge"><?php esc_html_e('Telemetry Online', 'abdessalam-ai-agentic-discovery'); ?></span>
        </div>

        <div class="wprd-explainer-card">
            <div class="wprd-explainer-col">
                <h3><?php esc_html_e('The Shift to AI Search', 'abdessalam-ai-agentic-discovery'); ?></h3>
                <p><?php esc_html_e('Search engines are scaling architectures exclusively tailored for AI Agents. Instead of traditional human browsers navigating layouts manually, AI systems scan programmatic directories to securely execute tasks on behalf of users.', 'abdessalam-ai-agentic-discovery'); ?></p>
                <h4><?php esc_html_e('What is ARD?', 'abdessalam-ai-agentic-discovery'); ?></h4>
                <p><?php esc_html_e('Agentic Resource Discovery is the structured standard protocol used to open-source, discover, and index your APIs, standalone micro-tools, or site endpoints directly to automated web crawlers.', 'abdessalam-ai-agentic-discovery'); ?></p>
            </div>
            <div class="wprd-explainer-col wprd-border-left">
                <h3><?php esc_html_e('What This Plugin Does Under the Hood', 'abdessalam-ai-agentic-discovery'); ?></h3>
                <ul class="wprd-feature-list">
                    <li><strong><?php esc_html_e('Generates the Manifest:', 'abdessalam-ai-agentic-discovery'); ?></strong> <?php esc_html_e('Creates a structured ai-catalog.json endpoint schema live from your active production root folder.', 'abdessalam-ai-agentic-discovery'); ?></li>
                    <li><strong><?php esc_html_e('Signals Crawlers:', 'abdessalam-ai-agentic-discovery'); ?></strong> <?php esc_html_e('Automatically updates your site robots.txt routing using clear Agentic-Path declarations.', 'abdessalam-ai-agentic-discovery'); ?></li>
                    <li><strong><?php esc_html_e('Telemetry Traffic Tracker:', 'abdessalam-ai-agentic-discovery'); ?></strong> <?php esc_html_e('Identifies which AI instances are requesting data from your site endpoints.', 'abdessalam-ai-agentic-discovery'); ?></li>
                </ul>
            </div>
        </div>

        <!-- Realtime Traffic Telemetry Log Panel -->
        <div class="wprd-section-card">
            <div class="wprd-telemetry-header">
                <div>
                    <h3><?php esc_html_e('Agent Traffic & Telemetry Log', 'abdessalam-ai-agentic-discovery'); ?></h3>
                    <p class="wprd-field-desc" style="margin-bottom:0;"><?php esc_html_e('Monitors requests hitting your manifest and search API from modern automated software vectors:', 'abdessalam-ai-agentic-discovery'); ?></p>
                </div>
                <form method="post" action="" style="margin:0;">
                    <?php wp_nonce_field('wprd_catalog_action_nonce', 'wprd_nonce'); ?>
                    <input type="submit" name="wprd_clear_logs" class="button wprd-clear-btn" value="<?php esc_attr_e('Clear Log Records', 'abdessalam-ai-agentic-discovery'); ?>" onclick="return confirm('<?php echo esc_js(__('Reset all tracking entries?', 'abdessalam-ai-agentic-discovery')); ?>');" />
                </form>
            </div>

            <div class="wprd-table-responsive">
                <table class="wprd-telemetry-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Timestamp', 'abdessalam-ai-agentic-discovery'); ?></th>
                            <th><?php esc_html_e('Event Classification', 'abdessalam-ai-agentic-discovery'); ?></th>
                            <th><?php esc_html_e('Identified Agent', 'abdessalam-ai-agentic-discovery'); ?></th>
                            <th><?php esc_html_e('Route Meta Tracker / Queries', 'abdessalam-ai-agentic-discovery'); ?></th>
                            <th><?php esc_html_e('IP Origin', 'abdessalam-ai-agentic-discovery'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($telemetry_logs)) : ?>
                            <?php foreach ($telemetry_logs as $log) : ?>
                                <tr>
                                    <td class="wprd-txt-muted wprd-nowrap"><?php echo esc_html($log['time']); ?></td>
                                    <td>
                                        <span class="wprd-badge <?php echo ($log['type'] === 'API Search Execution') ? 'wprd-badge-search' : 'wprd-badge-discovery'; ?>">
                                            <?php echo esc_html($log['type'] === 'API Search Execution' ? __('API Search Execution', 'abdessalam-ai-agentic-discovery') : __('Manifest Discovery', 'abdessalam-ai-agentic-discovery')); ?>
                                        </span>
                                    </td>
                                    <td class="wprd-txt-bold"><?php echo esc_html($log['agent']); ?></td>
                                    <td class="wprd-meta-cell"><code><?php echo esc_html($log['meta']); ?></code></td>
                                    <td class="wprd-txt-muted monospace"><?php echo esc_html($log['ip']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="5" class="wprd-empty-state"><?php esc_html_e('No agent transactions logged yet. Listening live for incoming connection hits...', 'abdessalam-ai-agentic-discovery'); ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <form method="post" action="">
            <?php wp_nonce_field('wprd_catalog_action_nonce', 'wprd_nonce'); ?>

            <div class="wprd-section-card">
                <h3><?php esc_html_e('Test Active Endpoints', 'abdessalam-ai-agentic-discovery'); ?></h3>
                <p class="wprd-field-desc"><?php esc_html_e('Ensure your caching or proxy definitions do not block programmatic access to these critical files:', 'abdessalam-ai-agentic-discovery'); ?></p>
                <div class="wprd-link-group">
                    <p><strong><?php esc_html_e('Catalog Manifest Destination:', 'abdessalam-ai-agentic-discovery'); ?></strong> <a href="<?php echo esc_url($manifest_link); ?>" target="_blank"><?php echo esc_html($manifest_link); ?></a></p>
                    <p><strong><?php esc_html_e('System Robots Indexing:', 'abdessalam-ai-agentic-discovery'); ?></strong> <a href="<?php echo esc_url($robots_link); ?>" target="_blank"><?php echo esc_html($robots_link); ?></a></p>
                </div>
            </div>

            <div class="wprd-section-card">
                <h3><?php esc_html_e('Organization / Authority Name', 'abdessalam-ai-agentic-discovery'); ?></h3>
                <input type="text" name="wprd_organization_name" class="wprd-full-input" value="<?php echo esc_attr($current_org); ?>" placeholder="<?php esc_attr_e('Example: Amazing Media Corporate Network', 'abdessalam-ai-agentic-discovery'); ?>" required />
            </div>

            <div class="wprd-section-card">
                <h3><?php esc_html_e('Exposed Capabilities & AI Tools', 'abdessalam-ai-agentic-discovery'); ?></h3>
                <p class="wprd-field-desc"><?php esc_html_e('The system has pre-populated your default site search API tool below. You can modify these values or append custom micro-service parameters as needed:', 'abdessalam-ai-agentic-discovery'); ?></p>
                
                <div id="wprd_repeater_container">
                    <?php foreach ($current_caps as $index => $cap) : ?>
                        <div class="wprd-repeater-row" data-index="<?php echo esc_attr(absint($index)); ?>">
                            <div class="wprd-row-header">
                                <h4><?php esc_html_e('Capability Specification Node', 'abdessalam-ai-agentic-discovery'); ?></h4>
                                <button type="button" class="wprd-remove-btn" onclick="wprdRemoveRow(this)"><?php esc_html_e('Remove', 'abdessalam-ai-agentic-discovery'); ?></button>
                            </div>
                            <div class="wprd-row-body">
                                <div class="wprd-input-block">
                                    <label><?php esc_html_e('Tool/Service Name', 'abdessalam-ai-agentic-discovery'); ?></label>
                                    <input type="text" name="wprd_caps[<?php echo esc_attr(absint($index)); ?>][name]" value="<?php echo esc_attr($cap['name']); ?>" required />
                                </div>
                                <div class="wprd-input-block">
                                    <label><?php esc_html_e('Unique Resource URN', 'abdessalam-ai-agentic-discovery'); ?></label>
                                    <input type="text" name="wprd_caps[<?php echo esc_attr(absint($index)); ?>][urn]" value="<?php echo esc_attr($cap['urn']); ?>" required />
                                </div>
                                <div class="wprd-input-block">
                                    <label><?php esc_html_e('Capability Description', 'abdessalam-ai-agentic-discovery'); ?></label>
                                    <textarea name="wprd_caps[<?php echo esc_attr(absint($index)); ?>][description]" rows="3" required><?php echo esc_textarea($cap['description']); ?></textarea>
                                </div>
                                <div class="wprd-input-block">
                                    <label><?php esc_html_e('Representative Queries (One phrase per line)', 'abdessalam-ai-agentic-discovery'); ?></label>
                                    <textarea name="wprd_caps[<?php echo esc_attr(absint($index)); ?>][queries]" rows="4" required><?php echo esc_textarea($cap['queries']); ?></textarea>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <button type="button" class="wprd-add-btn" onclick="wprdAddRow()"><?php esc_html_e('+ Add Additional Tool / Capability', 'abdessalam-ai-agentic-discovery'); ?></button>
            </div>

            <div class="wprd-submit-container">
                <input type="submit" name="wprd_save_catalog" class="button button-primary button-large wprd-save-button" value="<?php esc_attr_e('Save Agentic Catalog', 'abdessalam-ai-agentic-discovery'); ?>" />
            </div>
        </form>
    </div>

    <style>
        .wprd-dashboard-wrapper { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; padding-right: 20px; max-width: 1100px; color: #1e293b; }
        .wprd-header-container { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; padding-top: 10px; }
        .wprd-title { font-size: 26px; font-weight: 700; color: #0f172a; margin: 0; }
        .wprd-status-badge { background: #eff6ff; border: 1px solid #bfdbfe; color: #1d4ed8; padding: 6px 14px; border-radius: 9999px; font-size: 12px; font-weight: 600; }
        
        .wprd-explainer-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 24px; display: flex; gap: 30px; box-shadow: 0 1px 3px rgba(0,0,0,0.02); margin-bottom: 24px; }
        .wprd-explainer-col { flex: 1; }
        .wprd-border-left { border-left: 1px solid #e2e8f0; padding-left: 30px; }
        .wprd-explainer-card h3 { font-size: 16px; font-weight: 600; color: #1e293b; margin: 0 0 12px 0; }
        .wprd-explainer-card h4 { font-size: 13px; font-weight: 600; color: #475569; margin: 16px 0 6px 0; }
        .wprd-explainer-card p { font-size: 13px; color: #475569; line-height: 1.6; margin: 0; }
        .wprd-feature-list { margin: 12px 0 0 0; padding-left: 20px; list-style-type: disc; }
        .wprd-feature-list li { font-size: 13px; color: #475569; margin-bottom: 10px; line-height: 1.5; }
        
        .wprd-section-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.02); margin-bottom: 20px; }
        .wprd-section-card h3 { font-size: 16px; font-weight: 600; margin: 0 0 6px 0; color: #0f172a; }
        .wprd-field-desc { font-size: 13px; color: #64748b; margin: 0 0 16px 0; }
        
        .wprd-telemetry-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f1f5f9; padding-bottom: 14px; margin-bottom: 16px; }
        .wprd-clear-btn { background: #fff !important; border-color: #cbd5e1 !important; color: #64748b !important; font-size: 12px !important; }
        .wprd-clear-btn:hover { color: #b91c1c !important; border-color: #fca5a5 !important; background: #fef2f2 !important; }
        
        .wprd-table-responsive { width: 100%; overflow-x: auto; max-height: 380px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 6px; }
        .wprd-telemetry-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 13px; }
        .wprd-telemetry-table th { background: #f8fafc; padding: 12px 16px; font-weight: 600; color: #475569; border-bottom: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 10; }
        .wprd-telemetry-table td { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; color: #334155; }
        .wprd-telemetry-table tr:last-child td { border-bottom: none; }
        .wprd-telemetry-table tr:nth-child(even) td { background: #fafafa; }
        
        .wprd-badge { display: inline-block; padding: 4px 10px; border-radius: 4px; font-size: 11px; font-weight: 600; }
        .wprd-badge-discovery { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
        .wprd-badge-search { background: #f5f3ff; border: 1px solid #ddd6fe; color: #5b21b6; }
        
        .wprd-meta-cell code { background: #f1f5f9; padding: 4px 8px; border-radius: 4px; color: #0f172a; font-family: monospace; font-size: 12px; word-break: break-all; }
        .wprd-txt-muted { color: #64748b; }
        .wprd-txt-bold { font-weight: 600; color: #0f172a; }
        .wprd-nowrap { white-space: nowrap; }
        .wprd-empty-state { text-align: center !important; padding: 32px !important; color: #94a3b8; font-style: italic; }
        
        .wprd-link-group p { font-size: 13px; margin: 6px 0; color: #334155; }
        .wprd-link-group a { color: #2271b1; text-decoration: none; font-family: monospace; }
        .wprd-link-group a:hover { text-decoration: underline; }
        
        .wprd-full-input { width: 100%; max-width: 600px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 14px; font-size: 14px; color: #334155; box-shadow: none !important; margin-bottom: 6px; }
        
        .wprd-repeater-row { border: 1px solid #e2e8f0; border-radius: 6px; margin-bottom: 16px; background: #f8fafc; overflow: hidden; }
        .wprd-row-header { background: #f1f5f9; padding: 10px 16px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #e2e8f0; }
        .wprd-row-header h4 { margin: 0; font-size: 13px; font-weight: 600; color: #475569; }
        .wprd-remove-btn { background: #fef2f2; border: 1px solid #fee2e2; color: #991b1b; padding: 4px 12px; font-size: 11px; font-weight: 600; border-radius: 4px; cursor: pointer; transition: all 0.1s ease; }
        .wprd-remove-btn:hover { background: #fee2e2; color: #7f1d1d; border-color: #fca5a5; }
        
        .wprd-row-body { padding: 16px; display: flex; flex-direction: column; gap: 14px; }
        .wprd-input-block { display: flex; flex-direction: column; gap: 6px; }
        .wprd-input-block label { font-size: 12px; font-weight: 700; color: #475569; }
        .wprd-input-block input[type="text"], .wprd-input-block textarea { width: 100%; border: 1px solid #cbd5e1; border-radius: 4px; padding: 8px 12px; font-size: 13px; color: #334155; background: #ffffff; }
        .wprd-input-block textarea { resize: vertical; line-height: 1.5; }
        
        .wprd-add-btn { background: #ffffff; border: 1px solid #cbd5e1; color: #334155; padding: 10px 20px; font-size: 13px; font-weight: 600; border-radius: 6px; cursor: pointer; transition: all 0.1s ease; }
        .wprd-add-btn:hover { background: #f8fafc; border-color: #94a3b8; color: #0f172a; }
        
        .wprd-submit-container { margin-top: 24px; }
        .wprd-save-button { background: #2271b1 !important; border-color: #2271b1 !important; font-weight: 600 !important; padding: 0 24px !important; height: 46px !important; line-height: 44px !important; border-radius: 6px !important; box-shadow: none !important; }
    </style>

    <script>
        function wprdAddRow() {
            const container = document.getElementById('wprd_repeater_container');
            const newIndex = container.children.length;
            
            const rowHTML = `
                <div class="wprd-repeater-row" data-index="${newIndex}">
                    <div class="wprd-row-header">
                        <h4><?php echo esc_html__('Capability Specification Node', 'abdessalam-ai-agentic-discovery'); ?></h4>
                        <button type="button" class="wprd-remove-btn" onclick="wprdRemoveRow(this)"><?php echo esc_html__('Remove', 'abdessalam-ai-agentic-discovery'); ?></button>
                    </div>
                    <div class="wprd-row-body">
                        <div class="wprd-input-block">
                            <label><?php echo esc_html__('Tool/Service Name', 'abdessalam-ai-agentic-discovery'); ?></label>
                            <input type="text" name="wprd_caps[${newIndex}][name]" value="" required />
                        </div>
                        <div class="wprd-input-block">
                            <label><?php echo esc_html__('Unique Resource URN', 'abdessalam-ai-agentic-discovery'); ?></label>
                            <input type="text" name="wprd_caps[${newIndex}][urn]" value="" required />
                        </div>
                        <div class="wprd-input-block">
                            <label><?php echo esc_html__('Capability Description', 'abdessalam-ai-agentic-discovery'); ?></label>
                            <textarea name="wprd_caps[${newIndex}][description]" rows="3" required></textarea>
                        </div>
                        <div class="wprd-input-block">
                            <label><?php echo esc_html__('Representative Queries (One phrase per line)', 'abdessalam-ai-agentic-discovery'); ?></label>
                            <textarea name="wprd_caps[${newIndex}][queries]" rows="4" required></textarea>
                        </div>
                    </div>
                </div>
            `;
            
            container.insertAdjacentHTML('beforeend', rowHTML);
        }

        function wprdRemoveRow(buttonElement) {
            const row = buttonElement.closest('.wprd-repeater-row');
            if (row) {
                row.remove();
                wprdReindexRows();
            }
        }

        function wprdReindexRows() {
            const rows = document.querySelectorAll('#wprd_repeater_container .wprd-repeater-row');
            rows.forEach((row, index) => {
                row.setAttribute('data-index', index);
                row.querySelector('input[name*="[name]"]').setAttribute('name', `wprd_caps[${index}][name]`);
                row.querySelector('input[name*="[urn]"]').setAttribute('name', `wprd_caps[${index}][urn]`);
                row.querySelector('textarea[name*="[description]"]').setAttribute('name', `wprd_caps[${index}][description]`);
                row.querySelector('textarea[name*="[queries]"]').setAttribute('name', `wprd_caps[${index}][queries]`);
            });
        }
    </script>
    <?php
}
