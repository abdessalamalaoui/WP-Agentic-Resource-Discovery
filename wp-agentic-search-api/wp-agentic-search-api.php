<?php
/**
 * Plugin Name: WP Agentic Search API
 * Description: Registers an isolated semantic-friendly REST API search endpoint optimized for AI Agents and Agentic Resource Discovery.
 * Version: 1.5.2
 * Author: Amazing Media
 * License: GPL2
 * Text Domain: wp-agentic-search-api
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Initialize Admin Menu Link
 */
add_action('admin_menu', 'wpas_add_admin_menu');
function wpas_add_admin_menu() {
    add_options_page(
        'Search API (ARD)',
        'Search API (ARD)',
        'manage_options',
        'wp-agentic-search-api',
        'wpas_render_admin_page'
    );
}

/**
 * Register Plugin Settings
 */
add_action('admin_init', 'wpas_register_settings');
function wpas_register_settings() {
    register_setting('wpas_settings_group', 'wpas_post_types', [
        'type' => 'array',
        'sanitize_callback' => 'wpas_sanitize_post_types',
        'default' => ['post', 'page']
    ]);
}

function wpas_sanitize_post_types($input) {
    if (!is_array($input)) {
        return [];
    }
    return array_map('sanitize_text_field', $input);
}

/**
 * Register the Endpoint for AI Agents
 */
add_action('rest_api_init', 'wpas_register_rest_endpoint');
function wpas_register_rest_endpoint() {
    register_rest_route('agentic/v1', '/search', [
        'methods'             => WP_REST_Server::READABLE,
        'callback'            => 'wpas_execute_agentic_search',
        'permission_callback' => '__return_true',
        'args'                => [
            'query' => [
                'required'          => true,
                'sanitize_callback' => 'sanitize_text_field',
            ],
        ],
    ]);
}

/**
 * Execution Handler for Semantic Lookups
 */
function wpas_execute_agentic_search($request) {
    $search_term = $request->get_param('query');
    $selected_types = get_option('wpas_post_types', ['post', 'page']);

    if (empty($selected_types)) {
        return new WP_REST_Response([], 200);
    }

    $query_args = [
        's'              => $search_term,
        'post_type'      => $selected_types,
        'post_status'    => 'publish',
        'posts_per_page' => 10,
    ];

    $search_query = new WP_Query($query_args);
    $results = [];

    if ($search_query->have_posts()) {
        while ($search_query->have_posts()) {
            $search_query->the_post();
            
            $raw_content = get_the_content();
            $clean_content = wp_strip_all_tags(strip_shortcodes($raw_content));
            $snippet = wp_html_excerpt($clean_content, 260, '...');

            $results[] = [
                'title'     => get_the_title(),
                'permalink' => get_permalink(),
                'snippet'   => esc_html($snippet),
            ];
        }
        wp_reset_postdata();
    }

    return new WP_REST_Response($results, 200);
}

/**
 * Render the Isolated Administration Interface
 */
function wpas_render_admin_page() {
    $domain = wp_parse_url(home_url(), PHP_URL_HOST);
    
    // We separate the base URL from the {search_term} query to prevent WP esc_url from stripping the curly braces
    $base_endpoint_url = esc_url(home_url('/wp-json/agentic/v1/search'));
    $test_url = esc_url(home_url('/wp-json/agentic/v1/search?query=test'));
    
    $post_types = get_post_types(['public' => true], 'objects');
    $selected_types = get_option('wpas_post_types', ['post', 'page']);
    
    if (isset($_GET['settings-updated']) && $_GET['settings-updated']) {
        echo '<div class="notice notice-success is-dismissible"><p>Configuration successfully updated.</p></div>';
    }
    ?>
    <div class="wrap wpas-admin-wrapper">
        <h1 class="wpas-main-title">WP Agentic Search API</h1>
        <p class="wpas-subtitle">Bridge the gap between natural language requests and your native WordPress database layer.</p>

        <div class="wpas-grid-container">
            
            <!-- Left Column: Settings Form -->
            <div class="wpas-card">
                <h2 class="wpas-card-title">Endpoint Indexing Targets</h2>
                <form method="post" action="options.php">
                    <?php settings_fields('wpas_settings_group'); ?>
                    <p class="wpas-description">Select the post types accessible to external AI Agents through the API gateway:</p>
                    
                    <div class="wpas-checkbox-group">
                        <?php foreach ($post_types as $slug => $object) : ?>
                            <label class="wpas-checkbox-label">
                                <input type="checkbox" name="wpas_post_types[]" value="<?php echo esc_attr($slug); ?>" <?php checked(in_array($slug, $selected_types)); ?> />
                                <?php echo esc_html($object->labels->name); ?>
                                <span class="wpas-slug-badge">(<?php echo esc_html($slug); ?>)</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php submit_button('Save Indexing Scheme', 'primary', 'submit', true, ['style' => 'background:#2271b1; border-color:#2271b1; padding:4px 16px; font-weight:600;']); ?>
                </form>
                
                <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #e5e7eb;">
                    <a href="<?php echo $test_url; ?>" target="_blank" class="wpas-test-link">
                        🌐 Test Endpoint Sandbox Execution &rarr;
                    </a>
                </div>
            </div>

            <!-- Right Column: Ready-to-Paste Configuration Box -->
            <div class="wpas-config-container">
                <div class="wpas-config-header">
                    <span class="wpas-icon">📋</span>
                    <div>
                        <h3>Your Live Ready-to-Paste Configuration</h3>
                        <p>Copy these generated string values into your main Agentic Catalog instance to register the utility.</p>
                    </div>
                </div>

                <div class="wpas-field-row">
                    <div class="wpas-label">Tool/Service Name</div>
                    <div class="wpas-input-group">
                        <input type="text" readonly id="wpas_tool_name" value="Site Content Search API" />
                        <button type="button" onclick="wpasCopyValue('wpas_tool_name', this)">Copy</button>
                    </div>
                </div>

                <div class="wpas-field-row">
                    <div class="wpas-label">Unique Resource URN</div>
                    <div class="wpas-input-group">
                        <input type="text" readonly id="wpas_urn" value="urn:ai:<?php echo esc_attr(str_replace('.', '-', $domain)); ?>:tools:search" />
                        <button type="button" onclick="wpasCopyValue('wpas_urn', this)">Copy</button>
                    </div>
                </div>

                <div class="wpas-field-row">
                    <div class="wpas-label">Capability Description</div>
                    <div class="wpas-input-group">
                        <!-- Corrected exact string injected here -->
                        <textarea readonly id="wpas_desc" rows="4">Executes a keyword search across the website content database. The AI routing layer must replace the {search_term} placeholder with properly URL-encoded keywords. Endpoint: <?php echo $base_endpoint_url; ?>?query={search_term} (Example routing output for poultry queries: query=low-carb+dinner+chicken)</textarea>
                        <button type="button" onclick="wpasCopyValue('wpas_desc', this)">Copy</button>
                    </div>
                </div>

                <div class="wpas-field-row">
                    <div class="wpas-label">Representative Queries</div>
                    <div class="wpas-input-group">
                        <textarea readonly id="wpas_queries" rows="4">Search the site for specific topics.
Find articles about a specific keyword.
Do you have any content regarding this topic?
Find a low-carb dinner recipe with chicken from the site.</textarea>
                        <button type="button" onclick="wpasCopyValue('wpas_queries', this)">Copy</button>
                    </div>
                </div>
            </div>

            <!-- Runtime Walkthrough Module -->
            <div class="wpas-card wpas-full-width">
                <h2 class="wpas-card-title">🧩 AI Runtime Execution Flow & Helper Tutorial</h2>
                <p class="wpas-description">Understand exactly how an external AI Agent interacts with your configuration data to discover, translate, and invoke this tool automatically.</p>
                
                <div class="wpas-timeline">
                    
                    <div class="wpas-step">
                        <div class="wpas-step-number">1</div>
                        <div class="wpas-step-content">
                            <h4>The Human Conversation (Natural Input)</h4>
                            <p>A client visits an AI interface or an agent network and submits a dynamic question without knowing your API setup:</p>
                            <div class="wpas-code-preview mock-user-input">
                                "Hey, can you check if there are any good low-carb dinner recipes with chicken on <?php echo esc_html($domain); ?>?"
                            </div>
                        </div>
                    </div>

                    <div class="wpas-step">
                        <div class="wpas-step-number">2</div>
                        <div class="wpas-step-content">
                            <h4>Intent Alignment & Discovery Matrix</h4>
                            <p>The AI reviews its loaded `ai-catalog.json` manifest matrix. It matches the semantic intent of the request against the Representative Queries and Capability Description fields you saved above. It identifies a clear lookup path: `urn:ai:<?php echo esc_html(str_replace('.', '-', $domain)); ?>:tools:search`.</p>
                        </div>
                    </div>

                    <div class="wpas-step">
                        <div class="wpas-step-number">3</div>
                        <div class="wpas-step-content">
                            <h4>Parameter Extraction & Dynamic Slot Injection</h4>
                            <p>The AI shifts from conversational tracking to computational translation. It parses the prompt text, extracts the essential core search terms (`low-carb dinner chicken`), encodes them into clean URL characters, and forces them into the `{search_term}` token placeholder:</p>
                            <div class="wpas-code-preview mock-api-call">
                                GET <?php echo $base_endpoint_url; ?>?query=low-carb+dinner+chicken
                            </div>
                        </div>
                    </div>

                    <div class="wpas-step">
                        <div class="wpas-step-number">4</div>
                        <div class="wpas-step-content">
                            <h4>Core Server Engine DB Processing</h4>
                            <p>Your plugin catches this sanitized request via the registered endpoint. It builds a fast query bypassing your active theme layouts, headers, sidebars, and intensive layout stylesheets, dropping clean contextual data records straight back into the connection pipeline:</p>
                            <div class="wpas-code-preview mock-json-output">
[
  {
    "title": "Healthy 20-Minute Low-Carb Chicken Dinner",
    "permalink": "<?php echo esc_url(home_url('/low-carb-chicken-dinner/')); ?>",
    "snippet": "An easy-to-make, high-protein keto dish perfect for busy weeknights. Uses minimal ingredients..."
  }
]</div>
                        </div>
                    </div>

                    <div class="wpas-step">
                        <div class="wpas-step-number">5</div>
                        <div class="wpas-step-content">
                            <h4>Native Contextual Synthesis</h4>
                            <p>The AI ingests the compact JSON text data array, reads the information parameters, transforms them into human prose, and streams back the exact target answers with functional links directly inside the chat wrapper:</p>
                            <div class="wpas-code-preview mock-ai-response">
                                "Yes, I found an excellent option on the platform! Take a look at the &lt;strong&gt;Healthy 20-Minute Low-Carb Chicken Dinner&lt;/strong&gt;. It is an easy-to-make, high-protein keto dish that works perfectly for busy weeknights. You can access the entire preparation process here: &lt;a href='#' onclick='return false;'&gt;Healthy 20-Minute Low-Carb Chicken Dinner&lt;/a&gt;."
                            </div>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>

    <!-- Strictly Isolated Vanilla Dashboard Styles -->
    <style>
        .wpas-admin-wrapper { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif; padding-right: 20px; color: #1d2327; }
        .wpas-main-title { font-size: 28px; font-weight: 700; margin: 0 0 4px 0; color: #111827; }
        .wpas-subtitle { font-size: 14px; color: #4b5563; margin: 0 0 25px 0; }
        .wpas-grid-container { display: grid; grid-template-columns: 1fr; gap: 20px; max-width: 1200px; }
        @media (min-width: 900px) { .wpas-grid-container { grid-template-columns: 1fr 1fr; } .wpas-full-width { grid-column: span 2; } }
        .wpas-card { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .wpas-card-title { font-size: 18px; font-weight: 600; margin: 0 0 12px 0; color: #111827; padding-bottom: 8px; border-bottom: 1px solid #f3f4f6; }
        .wpas-description { font-size: 13px; color: #6b7280; line-height: 1.5; margin-bottom: 16px; }
        .wpas-checkbox-group { display: flex; flex-direction: column; gap: 10px; margin: 20px 0; background: #f9fafb; padding: 16px; border-radius: 6px; border: 1px solid #f3f4f6; max-height: 200px; overflow-y: auto; }
        .wpas-checkbox-label { font-size: 13px; font-weight: 500; display: flex; align-items: center; gap: 8px; cursor: pointer; }
        .wpas-slug-badge { color: #9ca3af; font-family: monospace; font-size: 11px; }
        .wpas-test-link { display: inline-block; font-size: 13px; font-weight: 600; color: #2271b1; text-decoration: none; transition: color 0.15s ease; }
        .wpas-test-link:hover { color: #135e96; text-decoration: underline; }
        
        .wpas-config-container { background: #f6fbf8; border: 1px solid #d1ebd9; border-radius: 8px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.02); }
        .wpas-config-header { display: flex; gap: 12px; align-items: flex-start; margin-bottom: 20px; }
        .wpas-config-header .wpas-icon { font-size: 24px; line-height: 1; }
        .wpas-config-header h3 { font-size: 16px; font-weight: 600; color: #14532d; margin: 0 0 4px 0; }
        .wpas-config-header p { font-size: 12px; color: #166534; margin: 0; }
        .wpas-field-row { margin-bottom: 16px; }
        .wpas-field-row:last-child { margin-bottom: 0; }
        .wpas-label { font-size: 12px; font-weight: 700; color: #374151; margin-bottom: 6px; display: block; }
        .wpas-input-group { display: flex; gap: 8px; align-items: stretch; }
        .wpas-input-group input[type="text"], .wpas-input-group textarea { flex: 1; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 4px; padding: 8px 12px; font-size: 13px; font-family: monospace; color: #334155; box-shadow: none; }
        .wpas-input-group textarea { line-height: 1.5; resize: none; font-family: monospace; }
        .wpas-input-group button { background: #ffffff; border: 1px solid #b3b3b3; color: #2c3338; font-weight: 600; padding: 0 16px; border-radius: 4px; cursor: pointer; font-size: 12px; transition: all 0.15s ease; }
        .wpas-input-group button:hover { background: #f6f7f7; border-color: #0a4b78; color: #0a4b78; }
        .wpas-input-group button.copied { background: #10b981; border-color: #10b981; color: #ffffff; }

        .wpas-timeline { position: relative; margin-top: 20px; padding-left: 30px; }
        .wpas-timeline::before { content: ''; position: absolute; left: 11px; top: 10px; bottom: 10px; width: 2px; background: #e5e7eb; }
        .wpas-step { position: relative; margin-bottom: 24px; }
        .wpas-step:last-child { margin-bottom: 0; }
        .wpas-step-number { position: absolute; left: -30px; top: 0; width: 24px; height: 24px; background: #e2e8f0; border: 2px solid #ffffff; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; color: #475569; }
        .wpas-step-content h4 { font-size: 14px; font-weight: 600; margin: 0 0 6px 0; color: #1e293b; }
        .wpas-step-content p { font-size: 13px; color: #475569; margin: 0 0 10px 0; line-height: 1.5; }
        .wpas-code-preview { font-family: monospace; font-size: 12px; padding: 12px; border-radius: 6px; border-left: 4px solid #cbd5e1; white-space: pre-wrap; line-height: 1.5; }
        .mock-user-input { background: #f0fdf4; border-color: #4ade80; color: #166534; font-style: italic; }
        .mock-api-call { background: #f0f9ff; border-color: #38bdf8; color: #0369a1; font-weight: 600; }
        .mock-json-output { background: #f8fafc; border-color: #94a3b8; color: #334155; }
        .mock-ai-response { background: #faf5ff; border-color: #c084fc; color: #6b21a8; }
        .mock-ai-response a { color: #9333ea; font-weight: 600; text-decoration: underline; }
    </style>

    <!-- Isolated Clean Clipboard Engine -->
    <script>
        function wpasCopyValue(fieldId, buttonElement) {
            var copyText = document.getElementById(fieldId);
            copyText.select();
            copyText.setSelectionRange(0, 99999);
            
            navigator.clipboard.writeText(copyText.value).then(function() {
                var originalText = buttonElement.innerText;
                buttonElement.innerText = 'Copied';
                buttonElement.classList.add('copied');
                
                setTimeout(function() {
                    buttonElement.innerText = originalText;
                    buttonElement.classList.remove('copied');
                }, 1800);
            }).catch(function(err) {
                console.error('Could not copy string value: ', err);
            });
        }
    </script>
    <?php
}