<?php
/**
 * Plugin Name: WP Agentic Resource Discovery (ARD)
 * Description: Dynamically generates your ai-catalog.json routing infrastructure with built-in telemetry logs to monitor incoming AI Agent traffic and searches.
 * Version: 2.2.0
 * Author: Amazing Media
 * License: GPL2
 */

if (!defined('ABSPATH')) {
    exit;
}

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
            'name'        => 'Site Content Search API',
            'urn'         => 'urn:ai:' . $clean_domain . ':tools:search',
            'description' => 'Executes a keyword search across the website content database. The AI routing layer must replace the {search_term} placeholder with properly URL-encoded keywords. Endpoint: ' . $base_endpoint_url . '?query={search_term} (Example routing output for poultry queries: query=low-carb+dinner+chicken)',
            'queries'     => "Search the site for specific topics.\nFind articles about a specific keyword.\nDo you have any content regarding this topic?\nFind a low-carb dinner recipe with chicken from the site."
        ]
    ];
}

/**
 * High-Performance Telemetry Recorder
 */
function wprd_log_agent_event($type, $meta_data = '') {
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : 'Unknown User-Agent';
    
    // Parse and normalize specialized AI Crawler Footprints
    $agent_name = 'Unknown AI / Custom Script';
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
        'ip'    => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '')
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
            wprd_log_agent_event('API Search Execution', 'Query: ' . $query);
        } else {
            wprd_log_agent_event('API Search Execution', 'Ping/No Query');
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
        'Agentic Catalog',
        'Agentic Catalog',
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
    $request_uri = $_SERVER['REQUEST_URI'];
    $path = untrailingslashit(parse_url($request_uri, PHP_URL_PATH));
    
    if ($path === '/.well-known/ai-catalog.json' || $path === '/ai-catalog.json') {
        
        // Log the discovery event
        wprd_log_agent_event('Manifest Discovery', $_SERVER['REQUEST_URI']);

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

        echo json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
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
        update_option('wprd_organization_name', sanitize_text_field($_POST['wprd_organization_name']));
        
        $posted_caps = isset($_POST['wprd_caps']) ? $_POST['wprd_caps'] : [];
        $sanitized_caps = [];

        foreach ($posted_caps as $cap) {
            if (!empty($cap['name'])) {
                $sanitized_caps[] = [
                    'name'        => sanitize_text_field($cap['name']),
                    'urn'         => sanitize_text_field($cap['urn']),
                    'description' => sanitize_textarea_field($cap['description']),
                    'queries'     => sanitize_textarea_field($cap['queries']),
                ];
            }
        }
        
        update_option('wprd_capabilities', $sanitized_caps);
        echo '<div class="notice notice-success is-dismissible"><p>Agentic Resource Manifest written and compiled successfully.</p></div>';
    }

    // Process Log Wiping Engine
    if (isset($_POST['wprd_clear_logs']) && check_admin_referer('wprd_catalog_action_nonce', 'wprd_nonce')) {
        update_option('wprd_telemetry_logs', []);
        echo '<div class="notice notice-success is-dismissible"><p>Agentic telemetry database cleared successfully.</p></div>';
    }

    $current_org = get_option('wprd_organization_name', get_bloginfo('name'));
    $current_caps = wprd_get_capabilities_with_defaults();
    $telemetry_logs = get_option('wprd_telemetry_logs', []);
    
    $manifest_link = home_url('/.well-known/ai-catalog.json');
    $robots_link = home_url('/robots.txt');
    ?>

    <div class="wrap wprd-dashboard-wrapper">
        <div class="wprd-header-container">
            <h1 class="wprd-title">Agentic Resource Discovery (ARD)</h1>
            <span class="wprd-status-badge">● Telemetry Online</span>
        </div>

        <div class="wprd-explainer-card">
            <div class="wprd-explainer-col">
                <h3>The Shift to AI Search</h3>
                <p>Search engines are scaling architectures exclusively tailored for AI Agents. Instead of traditional human browsers navigating layouts manually, AI systems scan programmatic directories to securely execute tasks on behalf of users.</p>
                <h4>What is ARD?</h4>
                <p>Agentic Resource Discovery is the structured standard protocol used to open-source, discover, and index your APIs, standalone micro-tools, or site endpoints directly to automated web crawlers.</p>
            </div>
            <div class="wprd-explainer-col wprd-border-left">
                <h3>What This Plugin Does Under the Hood</h3>
                <ul class="wprd-feature-list">
                    <li><strong>Generates the Manifest:</strong> Creates a structured <code>ai-catalog.json</code> endpoint schema live from your active production root folder.</li>
                    <li><strong>Signals Crawlers:</strong> Automatically updates your site's <code>robots.txt</code> routing using clear <code>Agentic-Path</code> declarations.</li>
                    <li><strong>Telemetry Traffic Tracker:</strong> Identifies which AI instances are requesting data from your site endpoints.</li>
                </ul>
            </div>
        </div>

        <!-- Realtime Traffic Telemetry Log Panel -->
        <div class="wprd-section-card">
            <div class="wprd-telemetry-header">
                <div>
                    <h3>Agent Traffic & Telemetry Log</h3>
                    <p class="wprd-field-desc" style="margin-bottom:0;">Monitors requests hitting your manifest and search API from modern automated software vectors:</p>
                </div>
                <form method="post" action="" style="margin:0;">
                    <?php wp_nonce_field('wprd_catalog_action_nonce', 'wprd_nonce'); ?>
                    <input type="submit" name="wprd_clear_logs" class="button wprd-clear-btn" value="Clear Log Records" onclick="return confirm('Reset all tracking entries?');" />
                </form>
            </div>

            <div class="wprd-table-responsive">
                <table class="wprd-telemetry-table">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Event Classification</th>
                            <th>Identified Agent</th>
                            <th>Route Meta Tracker / Queries</th>
                            <th>IP Origin</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($telemetry_logs)) : ?>
                            <?php foreach ($telemetry_logs as $log) : ?>
                                <tr>
                                    <td class="wprd-txt-muted wprd-nowrap"><?php echo esc_html($log['time']); ?></td>
                                    <td>
                                        <span class="wprd-badge <?php echo ($log['type'] === 'API Search Execution') ? 'wprd-badge-search' : 'wprd-badge-discovery'; ?>">
                                            <?php echo esc_html($log['type']); ?>
                                        </span>
                                    </td>
                                    <td class="wprd-txt-bold"><?php echo esc_html($log['agent']); ?></td>
                                    <td class="wprd-meta-cell"><code><?php echo esc_html($log['meta']); ?></code></td>
                                    <td class="wprd-txt-muted monospace"><?php echo esc_html($log['ip']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="5" class="wprd-empty-state">No agent transactions logged yet. Listening live for incoming connection hits...</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <form method="post" action="">
            <?php wp_nonce_field('wprd_catalog_action_nonce', 'wprd_nonce'); ?>

            <div class="wprd-section-card">
                <h3>Test Active Endpoints</h3>
                <p class="wprd-field-desc">Ensure your caching or proxy definitions do not block programmatic access to these critical files:</p>
                <div class="wprd-link-group">
                    <p><strong>Catalog Manifest Destination:</strong> <a href="<?php echo esc_url($manifest_link); ?>" target="_blank"><?php echo esc_html($manifest_link); ?></a></p>
                    <p><strong>System Robots Indexing:</strong> <a href="<?php echo esc_url($robots_link); ?>" target="_blank"><?php echo esc_html($robots_link); ?></a></p>
                </div>
            </div>

            <div class="wprd-section-card">
                <h3>Organization / Authority Name</h3>
                <input type="text" name="wprd_organization_name" class="wprd-full-input" value="<?php echo esc_attr($current_org); ?>" placeholder="Example: Amazing Media Corporate Network" required />
            </div>

            <div class="wprd-section-card">
                <h3>Exposed Capabilities & AI Tools</h3>
                <p class="wprd-field-desc">The system has pre-populated your default site search API tool below. You can modify these values or append custom micro-service parameters as needed:</p>
                
                <div id="wprd_repeater_container">
                    <?php foreach ($current_caps as $index => $cap) : ?>
                        <div class="wprd-repeater-row" data-index="<?php echo $index; ?>">
                            <div class="wprd-row-header">
                                <h4>Capability Specification Node</h4>
                                <button type="button" class="wprd-remove-btn" onclick="wprdRemoveRow(this)">Remove</button>
                            </div>
                            <div class="wprd-row-body">
                                <div class="wprd-input-block">
                                    <label>Tool/Service Name</label>
                                    <input type="text" name="wprd_caps[<?php echo $index; ?>][name]" value="<?php echo esc_attr($cap['name']); ?>" required />
                                </div>
                                <div class="wprd-input-block">
                                    <label>Unique Resource URN</label>
                                    <input type="text" name="wprd_caps[<?php echo $index; ?>][urn]" value="<?php echo esc_attr($cap['urn']); ?>" required />
                                </div>
                                <div class="wprd-input-block">
                                    <label>Capability Description</label>
                                    <textarea name="wprd_caps[<?php echo $index; ?>][description]" rows="3" required><?php echo esc_textarea($cap['description']); ?></textarea>
                                </div>
                                <div class="wprd-input-block">
                                    <label>Representative Queries (One phrase per line)</label>
                                    <textarea name="wprd_caps[<?php echo $index; ?>][queries]" rows="4" required><?php echo esc_textarea($cap['queries']); ?></textarea>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <button type="button" class="wprd-add-btn" onclick="wprdAddRow()">+ Add Additional Tool / Capability</button>
            </div>

            <div class="wprd-submit-container">
                <input type="submit" name="wprd_save_catalog" class="button button-primary button-large wprd-save-button" value="Save Agentic Catalog" />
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
                        <h4>Capability Specification Node</h4>
                        <button type="button" class="wprd-remove-btn" onclick="wprdRemoveRow(this)">Remove</button>
                    </div>
                    <div class="wprd-row-body">
                        <div class="wprd-input-block">
                            <label>Tool/Service Name</label>
                            <input type="text" name="wprd_caps[${newIndex}][name]" value="" required />
                        </div>
                        <div class="wprd-input-block">
                            <label>Unique Resource URN</label>
                            <input type="text" name="wprd_caps[${newIndex}][urn]" value="" required />
                        </div>
                        <div class="wprd-input-block">
                            <label>Capability Description</label>
                            <textarea name="wprd_caps[${newIndex}][description]" rows="3" required></textarea>
                        </div>
                        <div class="wprd-input-block">
                            <label>Representative Queries (One phrase per line)</label>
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