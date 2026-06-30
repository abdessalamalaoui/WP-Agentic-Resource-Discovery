<?php
/**
 * Plugin Name: Abdessalam AI Agentic Search API
 * Plugin URI: https://github.com/abdessalamalaoui/WP-Agentic-Resource-Discovery
 * Description: Registers an isolated semantic-friendly REST API search endpoint optimized for AI Agents and Agentic Resource Discovery.
 * Version: 1.5.2
 * Author: Amazing Media
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-agentic-search-api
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
function wpas_load_textdomain() {
    load_plugin_textdomain(
        'wp-agentic-search-api',
        false,
        dirname(plugin_basename(__FILE__)) . '/languages'
    );
}
add_action('plugins_loaded', 'wpas_load_textdomain');

/**
 * Initialize Admin Menu Link
 */
add_action('admin_menu', 'wpas_add_admin_menu');
function wpas_add_admin_menu() {
    add_options_page(
        __('Search API (ARD)', 'wp-agentic-search-api'),
        __('Search API (ARD)', 'wp-agentic-search-api'),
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

    $available_post_types = get_post_types(['public' => true], 'names');
    $sanitized_post_types = array_map('sanitize_key', $input);

    return array_values(array_intersect($sanitized_post_types, $available_post_types));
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
                'title'     => wp_strip_all_tags(get_the_title()),
                'permalink' => esc_url_raw(get_permalink()),
                'snippet'   => $snippet,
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
    
    $settings_updated = isset($_GET['settings-updated']) ? sanitize_key(wp_unslash($_GET['settings-updated'])) : '';
    if ($settings_updated) {
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Configuration successfully updated.', 'wp-agentic-search-api') . '</p></div>';
    }
    ?>
    <div class="wrap wpas-admin-wrapper">
        <h1 class="wpas-main-title"><?php esc_html_e('Abdessalam AI Agentic Search API', 'wp-agentic-search-api'); ?></h1>
        <p class="wpas-subtitle"><?php esc_html_e('Bridge the gap between natural language requests and your native WordPress database layer.', 'wp-agentic-search-api'); ?></p>

        <div class="wpas-grid-container">
            
            <!-- Left Column: Settings Form -->
            <div class="wpas-card">
                <h2 class="wpas-card-title"><?php esc_html_e('Endpoint Indexing Targets', 'wp-agentic-search-api'); ?></h2>
                <form method="post" action="options.php">
                    <?php settings_fields('wpas_settings_group'); ?>
                    <p class="wpas-description"><?php esc_html_e('Select the post types accessible to external AI Agents through the API gateway:', 'wp-agentic-search-api'); ?></p>
                    
                    <div class="wpas-checkbox-group">
                        <?php foreach ($post_types as $slug => $object) : ?>
                            <label class="wpas-checkbox-label">
                                <input type="checkbox" name="wpas_post_types[]" value="<?php echo esc_attr($slug); ?>" <?php checked(in_array($slug, $selected_types, true)); ?> />
                                <?php echo esc_html($object->labels->name); ?>
                                <span class="wpas-slug-badge">(<?php echo esc_html($slug); ?>)</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php submit_button(__('Save Indexing Scheme', 'wp-agentic-search-api'), 'primary', 'submit', true, ['style' => 'background:#2271b1; border-color:#2271b1; padding:4px 16px; font-weight:600;']); ?>
                </form>
                
                <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #e5e7eb;">
                    <a href="<?php echo esc_url($test_url); ?>" target="_blank" class="wpas-test-link">
                        <?php esc_html_e('Test Endpoint Sandbox Execution', 'wp-agentic-search-api'); ?> &rarr;
                    </a>
                </div>
            </div>

            <!-- Right Column: Ready-to-Paste Configuration Box -->
            <div class="wpas-config-container">
                <div class="wpas-config-header">
                    <div>
                        <h3><?php esc_html_e('Your Live Ready-to-Paste Configuration', 'wp-agentic-search-api'); ?></h3>
                        <p><?php esc_html_e('Copy these generated string values into your main Agentic Catalog instance to register the utility.', 'wp-agentic-search-api'); ?></p>
                    </div>
                </div>

                <div class="wpas-field-row">
                    <div class="wpas-label"><?php esc_html_e('Tool/Service Name', 'wp-agentic-search-api'); ?></div>
                    <div class="wpas-input-group">
                        <input type="text" readonly id="wpas_tool_name" value="<?php esc_attr_e('Site Content Search API', 'wp-agentic-search-api'); ?>" />
                        <button type="button" onclick="wpasCopyValue('wpas_tool_name', this)"><?php esc_html_e('Copy', 'wp-agentic-search-api'); ?></button>
                    </div>
                </div>

                <div class="wpas-field-row">
                    <div class="wpas-label"><?php esc_html_e('Unique Resource URN', 'wp-agentic-search-api'); ?></div>
                    <div class="wpas-input-group">
                        <input type="text" readonly id="wpas_urn" value="urn:ai:<?php echo esc_attr(str_replace('.', '-', $domain)); ?>:tools:search" />
                        <button type="button" onclick="wpasCopyValue('wpas_urn', this)"><?php esc_html_e('Copy', 'wp-agentic-search-api'); ?></button>
                    </div>
                </div>

                <div class="wpas-field-row">
                    <div class="wpas-label"><?php esc_html_e('Capability Description', 'wp-agentic-search-api'); ?></div>
                    <div class="wpas-input-group">
                        <!-- Corrected exact string injected here -->
                        <textarea readonly id="wpas_desc" rows="4"><?php echo esc_textarea(sprintf(
                            /* translators: %s: Search endpoint URL. */
                            __('Executes a keyword search across the website content database. The AI routing layer must replace the {search_term} placeholder with properly URL-encoded keywords. Endpoint: %s?query={search_term} (Example routing output for poultry queries: query=low-carb+dinner+chicken)', 'wp-agentic-search-api'),
                            $base_endpoint_url
                        )); ?></textarea>
                        <button type="button" onclick="wpasCopyValue('wpas_desc', this)"><?php esc_html_e('Copy', 'wp-agentic-search-api'); ?></button>
                    </div>
                </div>

                <div class="wpas-field-row">
                    <div class="wpas-label"><?php esc_html_e('Representative Queries', 'wp-agentic-search-api'); ?></div>
                    <div class="wpas-input-group">
                        <textarea readonly id="wpas_queries" rows="4"><?php echo esc_textarea(implode(
                            "\n",
                            [
                                __('Search the site for specific topics.', 'wp-agentic-search-api'),
                                __('Find articles about a specific keyword.', 'wp-agentic-search-api'),
                                __('Do you have any content regarding this topic?', 'wp-agentic-search-api'),
                                __('Find a low-carb dinner recipe with chicken from the site.', 'wp-agentic-search-api'),
                            ]
                        )); ?></textarea>
                        <button type="button" onclick="wpasCopyValue('wpas_queries', this)"><?php esc_html_e('Copy', 'wp-agentic-search-api'); ?></button>
                    </div>
                </div>
            </div>

            <!-- Runtime Walkthrough Module -->
            <div class="wpas-card wpas-full-width">
                <h2 class="wpas-card-title"><?php esc_html_e('AI Runtime Execution Flow & Helper Tutorial', 'wp-agentic-search-api'); ?></h2>
                <p class="wpas-description"><?php esc_html_e('Understand how an external AI Agent interacts with your configuration data to discover, translate, and invoke this tool automatically.', 'wp-agentic-search-api'); ?></p>
                
                <div class="wpas-timeline">
                    
                    <div class="wpas-step">
                        <div class="wpas-step-number">1</div>
                        <div class="wpas-step-content">
                            <h4><?php esc_html_e('The Human Conversation (Natural Input)', 'wp-agentic-search-api'); ?></h4>
                            <p><?php esc_html_e('A client visits an AI interface or an agent network and submits a dynamic question without knowing your API setup:', 'wp-agentic-search-api'); ?></p>
                            <div class="wpas-code-preview mock-user-input">
                                <?php
                                printf(
                                    /* translators: %s: Site domain. */
                                    esc_html__('"Hey, can you check if there are any good low-carb dinner recipes with chicken on %s?"', 'wp-agentic-search-api'),
                                    esc_html($domain)
                                );
                                ?>
                            </div>
                        </div>
                    </div>

                    <div class="wpas-step">
                        <div class="wpas-step-number">2</div>
                        <div class="wpas-step-content">
                            <h4><?php esc_html_e('Intent Alignment & Discovery Matrix', 'wp-agentic-search-api'); ?></h4>
                            <p><?php printf(
                                /* translators: %s: Generated resource URN. */
                                wp_kses_post(__('The AI reviews its loaded ai-catalog.json manifest matrix. It matches the semantic intent of the request against the Representative Queries and Capability Description fields you saved above. It identifies a clear lookup path: %s.', 'wp-agentic-search-api')),
                                '<code>urn:ai:' . esc_html(str_replace('.', '-', $domain)) . ':tools:search</code>'
                            ); ?></p>
                        </div>
                    </div>

                    <div class="wpas-step">
                        <div class="wpas-step-number">3</div>
                        <div class="wpas-step-content">
                            <h4><?php esc_html_e('Parameter Extraction & Dynamic Slot Injection', 'wp-agentic-search-api'); ?></h4>
                            <p><?php esc_html_e('The AI parses the prompt, extracts the core search terms, encodes them into clean URL characters, and inserts them into the {search_term} token placeholder:', 'wp-agentic-search-api'); ?></p>
                            <div class="wpas-code-preview mock-api-call">
                                GET <?php echo esc_url($base_endpoint_url); ?>?query=low-carb+dinner+chicken
                            </div>
                        </div>
                    </div>

                    <div class="wpas-step">
                        <div class="wpas-step-number">4</div>
                        <div class="wpas-step-content">
                            <h4><?php esc_html_e('Core Server Engine DB Processing', 'wp-agentic-search-api'); ?></h4>
                            <p><?php esc_html_e('The plugin catches this sanitized request through the registered endpoint and returns compact contextual records:', 'wp-agentic-search-api'); ?></p>
                            <div class="wpas-code-preview mock-json-output">
[
  {
    "title": "<?php esc_html_e('Healthy 20-Minute Low-Carb Chicken Dinner', 'wp-agentic-search-api'); ?>",
    "permalink": "<?php echo esc_url(home_url('/low-carb-chicken-dinner/')); ?>",
    "snippet": "<?php esc_html_e('An easy-to-make, high-protein keto dish perfect for busy weeknights. Uses minimal ingredients...', 'wp-agentic-search-api'); ?>"
  }
]</div>
                        </div>
                    </div>

                    <div class="wpas-step">
                        <div class="wpas-step-number">5</div>
                        <div class="wpas-step-content">
                            <h4><?php esc_html_e('Native Contextual Synthesis', 'wp-agentic-search-api'); ?></h4>
                            <p><?php esc_html_e('The AI reads the compact JSON array, turns the records into human prose, and returns helpful links to the user:', 'wp-agentic-search-api'); ?></p>
                            <div class="wpas-code-preview mock-ai-response">
                                <?php esc_html_e('"Yes, I found an excellent option. Take a look at Healthy 20-Minute Low-Carb Chicken Dinner."', 'wp-agentic-search-api'); ?>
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
                buttonElement.innerText = '<?php echo esc_js(__('Copied', 'wp-agentic-search-api')); ?>';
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
