<?php
/**
 * Plugin Name: Kafash Editorial Enhancer
 * Plugin URI: https://marketingplus.ir/product/kafash-editorial-enhancer-lite/
 * Description: Per-post editorial enhancements for Gutenberg: TOC, FAQ schema, responsive tables, quote styles, product box, and related posts.
 * Version: 1.4.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: kafash-editorial-enhancer-lite
 * Domain Path: /languages
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Author: Mohsen Kafash
 * Author URI: https://marketingplus.ir/
 */

if (!defined('ABSPATH')) { exit; }

require_once __DIR__ . '/includes/trait-editor-search.php';
require_once __DIR__ . '/includes/class-workspace.php';
require_once __DIR__ . '/includes/class-typography.php';
register_activation_hook(__FILE__, ['Kafash_EE_Workspace', 'activate']);

final class Kafash_Editorial_Enhancer_Lite {

    use Kafash_Editorial_Enhancer_Lite_Editor_Search;

    const VERSION = '1.4.0';

    private static function public_article($post): bool {
        return $post instanceof \WP_Post
            && in_array($post->post_type, ['post', 'page'], true)
            && $post->post_status === 'publish'
            && $post->post_password === '';
    }

    private static function public_product($product): bool {
        if (!$product || (!$product->is_in_stock() && get_option('woocommerce_hide_out_of_stock_items') === 'yes')) {
            return false;
        }

        $post = get_post($product->get_id());
        if (!$post || $post->post_status !== 'publish' || $post->post_password !== '') {
            return false;
        }
        if ($product->is_type('variation')) {
            return self::public_product(self::get_product_cached((int) $product->get_parent_id()));
        }
        return $post->post_type === 'product' && $product->get_catalog_visibility() !== 'hidden';
    }

    /**
     * Prefix used for *all* plugin declarations and stored data.
     *
     * WordPress.org best practices recommend prefixes be at least 4 characters long to reduce collisions.
     * Legacy versions used the short prefix "kafee_"; we keep backwards compatibility by reading legacy
     * meta when present and writing current keys during explicit editor saves.
     */
    const PREFIX        = 'kafee_';
    const LEGACY_PREFIX = 'ae_';

    const META_ENABLED  = 'kafee_enabled';
    const META_H2_COLOR = 'kafee_h2_color';

    // Quotes
    const META_QUOTE_MODE   = 'kafee_quote_mode';      // solid|gradient
    const META_QUOTE_BG1    = 'kafee_quote_bg1';       // hex
    const META_QUOTE_BG2    = 'kafee_quote_bg2';       // hex
    const META_QUOTE_DIR    = 'kafee_quote_grad_dir';  // to-r|to-l|to-b|to-t
    const META_QUOTE_PRESET = 'kafee_quote_preset';    // minimal|accent|soft
    const META_QUOTE_ACCENT = 'kafee_quote_accent';    // hex
    const META_QUOTE_TEXT   = 'kafee_quote_text';      // hex (optional)

    // Tables
    const META_TABLES_ENABLED = 'kafee_tables_enabled';  // 1|0
    const META_TABLES_STYLE   = 'kafee_tables_style';    // minimal|zebra
    const META_TABLES_MOBILE  = 'kafee_tables_mobile';   // auto|scroll|stack

    // FAQ
    const META_FAQ_ENABLED = 'kafee_faq_enabled';  // 1|0
    const META_FAQ_AUTO    = 'kafee_faq_auto';     // 1|0
    const META_FAQ_TITLE   = 'kafee_faq_title';    // string
    const META_FAQ_SCHEMA  = 'kafee_faq_schema';   // 1|0
    const META_FAQ_ITEMS   = 'kafee_faq_items';    // array of [q,a]
    const META_FAQ_STYLE   = 'kafee_faq_style';    // minimal|card|filled
    const META_FAQ_BG      = 'kafee_faq_bg';       // hex
    const META_FAQ_BORDER  = 'kafee_faq_border';   // hex
    const META_FAQ_ACCENT  = 'kafee_faq_accent';   // hex

    // TOC
    const META_TOC_ENABLED  = 'kafee_toc_enabled';   // 1|0
    const META_TOC_AUTO     = 'kafee_toc_auto';      // 1|0
    const META_TOC_TITLE    = 'kafee_toc_title';     // string
    const META_TOC_LEVELS   = 'kafee_toc_levels';    // h2 | h2,h3 | h2,h3,h4
    const META_TOC_MIN      = 'kafee_toc_min';       // int
    const META_TOC_POS      = 'kafee_toc_pos';       // top|after_first_p|before_first_h2|manual
    const META_TOC_COLLAPSE = 'kafee_toc_collapse';  // 1|0
    const META_TOC_STYLE    = 'kafee_toc_style';     // card|minimal

    // Product defaults (per article)
    const META_P_STYLE       = 'kafee_p_style';        // card|split|minimal
    const META_P_BG          = 'kafee_p_bg';           // hex
    const META_P_BORDER      = 'kafee_p_border';       // hex
    const META_P_ACCENT      = 'kafee_p_accent';       // hex
    const META_P_BTN_BG      = 'kafee_p_btn_bg';       // hex
    const META_P_BTN_TEXT    = 'kafee_p_btn_text';     // hex
    const META_P_RADIUS      = 'kafee_p_radius';       // int px
    const META_P_SHADOW      = 'kafee_p_shadow';       // 0..3
    const META_P_SHOW_PRICE  = 'kafee_p_show_price';   // 1|0
    const META_P_SHOW_RATING = 'kafee_p_show_rating';  // 1|0
    const META_P_BTN_STYLE   = 'kafee_p_btn_style';    // solid|outline


    // Related articles
    const META_RELATED_ENABLED      = 'kafee_related_enabled';      // 1|0
    const META_RELATED_AUTO         = 'kafee_related_auto';         // 1|0
    const META_RELATED_TITLE        = 'kafee_related_title';        // string
    const META_RELATED_POS          = 'kafee_related_pos';          // after_first_p|before_first_h2|end|manual
    const META_RELATED_STYLE        = 'kafee_related_style';        // cards|minimal
    const META_RELATED_COLS         = 'kafee_related_cols';         // 2..4
    const META_RELATED_SHOW_EXCERPT = 'kafee_related_show_excerpt'; // 1|0
    const META_RELATED_IDS          = 'kafee_related_ids';          // array of post IDs

    const NONCE_FIELD  = 'kafee_nonce';
    const NONCE_ACTION = 'kafee_save_meta';

    private static $sku_to_id     = [];
    private static $id_to_product = [];
    private static $content_cache = [];
    private static $rendered_faq = [];
    private static $schema_output = [];
    private static $external_faq_schema = [];

    public static function init(): void {
        if (is_admin()) Kafash_EE_Workspace::init();
        // Register minimal meta keys in REST so the editor toggle can reliably update them
        // in both Classic and Block editors.
        add_action('init', [__CLASS__, 'register_meta_keys'], 0);
        add_action('init', [__CLASS__, 'register_component_assets']);
        add_action('init', [__CLASS__, 'register_legacy_shortcodes'], 99);

        // Back-compat: convert legacy shortcodes like [ae_toc] to the new prefixed shortcodes.
        // We do this via a content filter (instead of registering legacy shortcode tags)
        // so we don't re-introduce short, collision-prone global names.
        add_filter('the_content', [__CLASS__, 'compat_convert_legacy_shortcodes'], 0);

        add_action('add_meta_boxes', [__CLASS__, 'add_meta_box']);
        add_action('save_post', [__CLASS__, 'save_meta'], 10, 2);

        add_action('admin_enqueue_scripts', [__CLASS__, 'admin_assets']);
        // Enqueue as late as possible so our inline CSS lands AFTER theme CSS (better chance to win cascades).
        add_action('wp_enqueue_scripts', [__CLASS__, 'frontend_assets'], 999);

        // Gutenberg block styles (lets users mark paragraphs as "AE Quote" without theme CSS)
        add_action('init', [__CLASS__, 'register_block_styles']);
        add_filter('body_class', [__CLASS__, 'body_class']);

        // TOC
        add_shortcode('kafee_toc', [__CLASS__, 'shortcode_toc']);
        add_filter('the_content', [__CLASS__, 'filter_toc_and_anchors'], 11);

        // Tables
        add_filter('render_block', [__CLASS__, 'filter_render_block'], 10, 2);
        add_filter('the_content', [__CLASS__, 'filter_tables_in_content'], 12);

        // FAQ
        add_shortcode('kafee_faq', [__CLASS__, 'shortcode_faq']);
        add_filter('the_content', [__CLASS__, 'append_faq_to_content'], 25);
        add_action('wp_footer', [__CLASS__, 'output_faq_schema'], 5);
        foreach (['wpseo_schema_graph', 'rank_math/json_ld', 'aioseo_schema_output', 'seopress_schemas_graph'] as $schema_filter) {
            add_filter($schema_filter, [__CLASS__, 'observe_faq_schema'], PHP_INT_MAX);
        }

        // Related posts
        add_shortcode('kafee_related', [__CLASS__, 'shortcode_related']);
        add_filter('the_content', [__CLASS__, 'filter_related_in_content'], 26);

        // Product
        add_shortcode('kafee_product', [__CLASS__, 'shortcode_product']);

        // Admin AJAX: product picker
        add_action('wp_ajax_kafee_product_search', [__CLASS__, 'ajax_product_search']);

        // REST (more reliable than admin-ajax in some hardened setups)
        add_action('rest_api_init', [__CLASS__, 'register_rest_routes']);
        add_action('wp_ajax_kafee_post_search', [__CLASS__, 'ajax_post_search']);
    }


    /**
     * Which post types should show the meta box and admin pickers.
     * Default: post + page. Filter: kafash_ee_allowed_post_types
     */
    private static function allowed_post_types(): array {
    $types = ['post', 'page'];
    $types = apply_filters('kafash_ee_allowed_post_types', $types);
    $types = is_array($types) ? $types : ['post', 'page'];
    $types = array_values(array_unique(array_filter(array_map('sanitize_key', $types))));
    return $types ?: ['post', 'page'];
}


    public static function add_meta_box(): void {
        foreach (self::allowed_post_types() as $pt) {
            add_meta_box('kafash_ee_box',Kafash_EE_Workspace::BRAND,[__CLASS__, 'render_meta_box'],$pt,'normal','high');
        }
    }

    /**
     * Register minimal meta keys so the toggle can update them via REST.
     *
     * We only register META_ENABLED here because the toggle must work even when
     * the meta box is hidden in Gutenberg.
     */
    public static function register_component_assets(): void {
        wp_register_style('kafash-ee-related', plugins_url('assets/related.css', __FILE__), [], self::VERSION);
        wp_register_style('kafash-ee-product', plugins_url('assets/product.css', __FILE__), [], self::VERSION);
        self::load_translations();
        // WordPress 6.0 does not remember custom translation paths across locale switches.
        if (!class_exists('WP_Textdomain_Registry')) {
            add_action('change_locale', [__CLASS__, 'load_translations'], 10, 0);
        }
    }

    public static function load_translations(): void {
        // Register the bundled translation for installations made directly from the ZIP.
        load_plugin_textdomain('kafash-editorial-enhancer-lite', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }

    public static function register_legacy_shortcodes(): void {
        foreach (['toc', 'faq', 'related', 'product'] as $name) {
            $alias = self::LEGACY_PREFIX . $name;
            if (!shortcode_exists($alias)) {
                add_shortcode($alias, [__CLASS__, 'shortcode_' . $name]);
            }
        }
    }

    public static function register_meta_keys(): void {
        foreach (self::allowed_post_types() as $pt) {
            if (!post_type_exists($pt)) {
                continue;
            }

            register_post_meta(
                $pt,
                self::META_ENABLED,
                [
                    'type'              => 'string',
                    'single'            => true,
                    'show_in_rest'      => true,
                    'sanitize_callback' => [__CLASS__, 'sanitize_enabled_meta'],
                    'auth_callback'     => function ($allowed, $key, $post_id, $user_id) {
                        return user_can($user_id, 'edit_post', $post_id);
                    },
                    'default'           => '0',
                ]
            );
        }
    }

    public static function sanitize_enabled_meta($value): string {
        // Accept common truthy values.
        if ($value === true || $value === 1 || $value === '1' || $value === 'yes' || $value === 'on') {
            return '1';
        }
        return '0';
    }

    /**
     * Try to resolve the current post on post.php / post-new.php.
     */
    private static function current_admin_post(): ?\WP_Post {
        global $pagenow, $post;

        if ($pagenow !== 'post.php' && $pagenow !== 'post-new.php') {
            return null;
        }

        if ($post instanceof \WP_Post) {
            return $post;
        }

	        // Avoid direct superglobal access; use filter_input() to satisfy WP.org security sniffers.
	        $post_id = (int) filter_input(
	            INPUT_GET,
	            'post',
	            FILTER_VALIDATE_INT,
	            array(
	                'options' => array(
	                    'default'   => 0,
	                    'min_range' => 1,
	                ),
	            )
	        );
        if ($post_id > 0) {
            $p = get_post($post_id);
            return ($p instanceof \WP_Post) ? $p : null;
        }
        return null;
    }

    
    /**
     * Resolve the legacy metadata format until the editor saves current values.
     * An explicit empty current value takes precedence over legacy metadata.
     */
    private static $editor_defaults = [];

    private static function get_meta(int $post_id, string $key, bool $single = true) {
        if (strpos($key, self::PREFIX) === 0 && !metadata_exists('post', $post_id, $key)) {
            $legacy_key = self::LEGACY_PREFIX . substr($key, strlen(self::PREFIX));
            if (metadata_exists('post', $post_id, $legacy_key)) {
                return get_post_meta($post_id, $legacy_key, $single);
            }
        }
        if ($single && isset(self::$editor_defaults[$post_id][$key]) && !metadata_exists('post', $post_id, $key)) {
            return self::$editor_defaults[$post_id][$key];
        }
        return get_post_meta($post_id, $key, $single);
    }

    // ---------------- Helpers ----------------

    private static function sanitize_choice(string $value, array $allowed, string $default): string {
        $value = trim($value);
        return in_array($value, $allowed, true) ? $value : $default;
    }

    private static function sanitize_hex_color(string $color): ?string {
        $color = trim($color);
        if ($color === '') { return null; }
        if ($color[0] !== '#') { $color = '#' . $color; }
        if (preg_match('/^#([0-9a-fA-F]{6}|[0-9a-fA-F]{3})$/', $color)) {
            return strtolower($color);
        }
        return null;
    }

    private static function clamp_int($v, int $min, int $max, int $fallback): int {
        $v = is_numeric($v) ? (int)$v : $fallback;
        if ($v < $min) $v = $min;
        if ($v > $max) $v = $max;
        return $v;
    }

    private static function sanitize_css_size(string $v, string $fallback = ''): string {
        $v = trim($v);
        if ($v === '') return $fallback;
        // allow: 560px, 90%, 32rem, 28em, 80vw
        if (preg_match('/^\d+(\.\d+)?(px|%|rem|em|vw)$/', $v)) return $v;
        return $fallback;
    }

    private static function is_ae_active_on_post(int $post_id): bool {
        return (self::get_meta($post_id, self::META_ENABLED, true) === '1');
    }

    private static function post_content(int $post_id): string {
        $p = get_post($post_id);
        return ($p && isset($p->post_content)) ? (string)$p->post_content : '';
    }

    private static function content_has_product_box(int $post_id): bool {
        return (bool) preg_match('/\[(?:kafee|ae)_product\b/', self::post_content($post_id));
    }

    private static function tables_enabled_on_post(int $post_id): bool {
        if (!Kafash_EE_Workspace::enabled('tables')) return false;
        $t_enabled = self::get_meta($post_id, self::META_TABLES_ENABLED, true);
        if ($t_enabled === '') { $t_enabled = '1'; }
        return ($t_enabled === '1');
    }

    private static function tables_mobile_on_post(int $post_id): string {
        $mode = (string)self::get_meta($post_id, self::META_TABLES_MOBILE, true);
        return self::sanitize_choice($mode, ['auto', 'scroll', 'stack'], 'auto');
    }

    private static function faq_enabled_on_post(int $post_id): bool {
        if (!Kafash_EE_Workspace::enabled('faq')) return false;
        return (self::get_meta($post_id, self::META_FAQ_ENABLED, true) === '1');
    }

    private static function toc_enabled_on_post(int $post_id): bool {
        if (!Kafash_EE_Workspace::enabled('toc')) return false;
        return (self::get_meta($post_id, self::META_TOC_ENABLED, true) === '1');
    }


private static function related_enabled_on_post(int $post_id): bool {
        if (!Kafash_EE_Workspace::enabled('related')) return false;
    return (self::get_meta($post_id, self::META_RELATED_ENABLED, true) === '1');
}

private static function content_has_related_box(int $post_id): bool {
    return (bool) preg_match('/\[(?:kafee|ae)_related\b/', self::post_content($post_id));
}

private static function get_related_ids(int $post_id): array {
    $raw = self::get_meta($post_id, self::META_RELATED_IDS, true);
    $ids = [];

    if (is_array($raw)) {
        $ids = $raw;
    } elseif (is_string($raw) && trim($raw) !== '') {
        $ids = array_map('trim', explode(',', $raw));
    }

    $out = [];
    foreach ($ids as $id) {
        $id = is_numeric($id) ? (int)$id : 0;
        if ($id > 0 && $id !== $post_id && !in_array($id, $out, true)) $out[] = $id;
        if (count($out) >= 20) break;
    }

    $out = array_values(array_unique($out));
    return $out;
}

private static function related_config(int $post_id): array {
    $title = trim((string)self::get_meta($post_id, self::META_RELATED_TITLE, true));
    if ($title === '') { $title = __('Recommended articles', 'kafash-editorial-enhancer-lite'); }

    $pos = self::sanitize_choice((string)self::get_meta($post_id, self::META_RELATED_POS, true), ['after_first_p','before_first_h2','end','manual'], 'after_first_p');
    $auto = (self::get_meta($post_id, self::META_RELATED_AUTO, true) !== '0'); // default ON

    $style = self::sanitize_choice((string)self::get_meta($post_id, self::META_RELATED_STYLE, true), ['cards','minimal'], 'cards');

    $cols = (int)self::get_meta($post_id, self::META_RELATED_COLS, true);
    if ($cols < 2) $cols = 2;
    if ($cols > 4) $cols = 4;

    $show_excerpt = (self::get_meta($post_id, self::META_RELATED_SHOW_EXCERPT, true) !== '0'); // default ON

    return compact('title','pos','auto','style','cols','show_excerpt');
}


    private static function get_faq_items(int $post_id): array {
        $items = self::get_meta($post_id, self::META_FAQ_ITEMS, true);
        if (!is_array($items)) { return []; }

        $out = [];
        foreach ($items as $it) {
            if (!is_array($it)) { continue; }
            $q = isset($it['q']) ? trim((string)$it['q']) : '';
            $a = isset($it['a']) ? trim((string)$it['a']) : '';
            if ($q === '' || $a === '') { continue; }
            $out[] = ['q' => $q, 'a' => $a];
            if (count($out) >= 30) { break; }
        }
        return $out;
    }

    private static function quote_dir_css(string $dir): string {
        switch ($dir) {
            case 'to-l': return 'to left';
            case 'to-b': return 'to bottom';
            case 'to-t': return 'to top';
            case 'to-r':
            default:     return 'to right';
        }
    }

    // ---------------- Admin AJAX: Product picker ----------------

    
    /**
     * Optional debug hook. This plugin does not write to error_log directly to satisfy WP.org guidelines.
     * Developers can hook 'kafash_ee_debug_log' to record messages when the 'kafash_ee_debug' filter is enabled.
     */
    private static function debug_log(string $message): void {
        if (!apply_filters('kafash_ee_debug', false)) {
            return;
        }
        /**
         * Fires when the plugin wants to log a debug message.
         *
         * @param string $message Debug message.
         */
        do_action('kafash_ee_debug_log', $message);
    }

    // ---------------- Admin UI ----------------

    public static function render_meta_box(\WP_Post $post): void {
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_FIELD);
        $modules = Kafash_EE_Workspace::modules();
        $new_post = $post->post_status === 'auto-draft';
        if ($new_post) {
            foreach (Kafash_EE_Workspace::configuration()['defaults'] ?? [] as $name=>$value) {
                self::$editor_defaults[$post->ID][self::PREFIX . $name] = $value;
            }
        }
        ?>
        <div class="kafee-ui kafee-editor" data-kafee-ui data-kafee-clear="<?php esc_attr_e('Clear', 'kafash-editorial-enhancer-lite'); ?>">
            <header class="kafee-editor-header">
                <?php echo wp_kses(Kafash_EE_Workspace::icon(), ['svg'=>['viewbox'=>true,'width'=>true,'height'=>true,'aria-hidden'=>true,'focusable'=>true],'rect'=>['width'=>true,'height'=>true,'rx'=>true,'fill'=>true],'path'=>['d'=>true,'fill'=>true,'stroke'=>true,'stroke-width'=>true,'stroke-linecap'=>true,'stroke-linejoin'=>true]]); ?>
                <div><strong><?php echo esc_html(Kafash_EE_Workspace::BRAND); ?></strong>
                <p><?php echo $new_post ? esc_html__('New article · site defaults prefilled', 'kafash-editorial-enhancer-lite') : esc_html__('Article settings · saved individually', 'kafash-editorial-enhancer-lite'); ?></p></div>
                <a href="<?php echo esc_url('https://wordpress.org/plugins/kafash-editorial-enhancer-lite/#description'); ?>"><?php esc_html_e('Documentation', 'kafash-editorial-enhancer-lite'); ?></a>
                <?php if (current_user_can(Kafash_EE_Workspace::CAP)) : ?>
                    <a href="<?php echo esc_url(Kafash_EE_Workspace::url('defaults')); ?>"><?php esc_html_e('Default settings', 'kafash-editorial-enhancer-lite'); ?></a>
                <?php endif; ?>
            </header>
            <div class="kafee-editor-nav" data-kafee-tabs hidden>
                <?php foreach (['overview'=>__('Overview','kafash-editorial-enhancer-lite'),'toc'=>$modules['toc'][0],'faq'=>$modules['faq'][0],'related'=>$modules['related'][0],'tables'=>$modules['tables'][0],'product'=>$modules['product'][0],'editorial'=>__('Editorial styling','kafash-editorial-enhancer-lite')] as $panel=>$label) : ?>
                    <button id="kafee-tab-<?php echo esc_attr($panel); ?>" type="button" data-kafee-tab="<?php echo esc_attr($panel); ?>"><?php echo esc_html($label); ?></button>
                <?php endforeach; ?>
            </div>
            <section id="kafee-panel-overview" data-kafee-panel="overview">
        <?php
        $enabled = (bool) self::get_meta($post->ID, self::META_ENABLED, true);

        echo '<p>';
        echo '<label>';
        echo '<input type="checkbox" name="kafee_enabled" value="1" ' . checked($enabled, true, false) . ' /> ';
        echo esc_html__('Enable enhancements for this article', 'kafash-editorial-enhancer-lite');
        echo '</label>';
        echo '</p>';

        echo '<ul class="kafee-module-list">';
        foreach ($modules as $key=>[$title,$description]) {
            $available = Kafash_EE_Workspace::enabled($key);
            $status = $available ? __('Available', 'kafash-editorial-enhancer-lite') : __('Disabled sitewide', 'kafash-editorial-enhancer-lite');
            $status_id = $available && in_array($key, ['toc','faq','related','tables'], true) ? $key : '';

            echo '<li><span>' . esc_html($title) . '</span><strong data-kafee-module-status="' . esc_attr($status_id) . '">' . esc_html($status) . '</strong></li>';
        }
        echo '</ul>';
        echo '<p data-kafee-overview-count></p>';
        echo '<button type="button" class="button" data-kafee-defaults hidden>' . esc_html__('Apply site defaults', 'kafash-editorial-enhancer-lite') . '</button><p role="status" data-kafee-editor-status></p>';
        echo '</section>';

        $h2 = (string)self::get_meta($post->ID, self::META_H2_COLOR, true);
        if ($h2 === '') { $h2 = '#111111'; }

        // Quote
        $quote_mode = (string)self::get_meta($post->ID, self::META_QUOTE_MODE, true);
        if ($quote_mode === '') { $quote_mode = 'solid'; }
        $quote_bg1 = (string)self::get_meta($post->ID, self::META_QUOTE_BG1, true);
        if ($quote_bg1 === '') { $quote_bg1 = '#f7f7f7'; }
        $quote_bg2 = (string)self::get_meta($post->ID, self::META_QUOTE_BG2, true);
        if ($quote_bg2 === '') { $quote_bg2 = '#eeeeee'; }
        $quote_dir = (string)self::get_meta($post->ID, self::META_QUOTE_DIR, true);
        if ($quote_dir === '') { $quote_dir = 'to-r'; }
        $quote_preset = (string)self::get_meta($post->ID, self::META_QUOTE_PRESET, true);
        if ($quote_preset === '') { $quote_preset = 'accent'; }
        $quote_accent = (string)self::get_meta($post->ID, self::META_QUOTE_ACCENT, true);
        if ($quote_accent === '') { $quote_accent = $h2; }
        $quote_text = (string)self::get_meta($post->ID, self::META_QUOTE_TEXT, true);

        // Tables
        $tables_enabled = (string)self::get_meta($post->ID, self::META_TABLES_ENABLED, true);
        if ($tables_enabled === '') { $tables_enabled = '1'; }
        $tables_style = (string)self::get_meta($post->ID, self::META_TABLES_STYLE, true);
        if ($tables_style === '') { $tables_style = 'minimal'; }
        $tables_mobile = (string)self::get_meta($post->ID, self::META_TABLES_MOBILE, true);
        if ($tables_mobile === '') { $tables_mobile = 'auto'; }

        // FAQ
        $faq_enabled = (string)self::get_meta($post->ID, self::META_FAQ_ENABLED, true);
        if ($faq_enabled === '') { $faq_enabled = '0'; }
        $faq_auto = (string)self::get_meta($post->ID, self::META_FAQ_AUTO, true);
        if ($faq_auto === '') { $faq_auto = '1'; }
        $faq_title = (string)self::get_meta($post->ID, self::META_FAQ_TITLE, true);
        if (trim($faq_title) === '') { $faq_title = __('Frequently Asked Questions', 'kafash-editorial-enhancer-lite'); }
        $faq_schema = (string)self::get_meta($post->ID, self::META_FAQ_SCHEMA, true);
        if ($faq_schema === '') { $faq_schema = '0'; }
        $faq_items = self::get_faq_items($post->ID);

        $faq_style = (string)self::get_meta($post->ID, self::META_FAQ_STYLE, true);
        if ($faq_style === '') { $faq_style = 'card'; }
        $faq_bg = (string)self::get_meta($post->ID, self::META_FAQ_BG, true);
        if ($faq_bg === '') { $faq_bg = '#ffffff'; }
        $faq_border = (string)self::get_meta($post->ID, self::META_FAQ_BORDER, true);
        if ($faq_border === '') { $faq_border = '#eaeaea'; }
        $faq_accent = (string)self::get_meta($post->ID, self::META_FAQ_ACCENT, true);
        if ($faq_accent === '') { $faq_accent = $h2; }

        // TOC
        $toc_enabled = (string)self::get_meta($post->ID, self::META_TOC_ENABLED, true);
        if ($toc_enabled === '') { $toc_enabled = '0'; }
        $toc_auto = (string)self::get_meta($post->ID, self::META_TOC_AUTO, true);
        if ($toc_auto === '') { $toc_auto = '1'; }
        $toc_title = (string)self::get_meta($post->ID, self::META_TOC_TITLE, true);
        if (trim($toc_title) === '') { $toc_title = __('Table of Contents', 'kafash-editorial-enhancer-lite'); }
        $toc_levels = (string)self::get_meta($post->ID, self::META_TOC_LEVELS, true);
        if (trim($toc_levels) === '') { $toc_levels = 'h2,h3'; }
        $toc_min = (string)self::get_meta($post->ID, self::META_TOC_MIN, true);
        if ($toc_min === '') { $toc_min = '3'; }
        $toc_pos = (string)self::get_meta($post->ID, self::META_TOC_POS, true);
        if ($toc_pos === '') { $toc_pos = 'after_first_p'; }
        $toc_collapse = (string)self::get_meta($post->ID, self::META_TOC_COLLAPSE, true);
        if ($toc_collapse === '') { $toc_collapse = '1'; }
        $toc_style = (string)self::get_meta($post->ID, self::META_TOC_STYLE, true);
        if ($toc_style === '') { $toc_style = 'card'; }

// Related articles
$related_enabled = (string) self::get_meta($post->ID, self::META_RELATED_ENABLED, true);
if ($related_enabled === '') { $related_enabled = '0'; }
$related_auto = (string) self::get_meta($post->ID, self::META_RELATED_AUTO, true);
if ($related_auto === '') { $related_auto = '1'; }
$related_title = (string) self::get_meta($post->ID, self::META_RELATED_TITLE, true);
if (trim($related_title) === '') { $related_title = __('Recommended articles', 'kafash-editorial-enhancer-lite'); }
$related_pos = (string) self::get_meta($post->ID, self::META_RELATED_POS, true);
if ($related_pos === '') { $related_pos = 'after_first_p'; }
$related_style = (string) self::get_meta($post->ID, self::META_RELATED_STYLE, true);
if ($related_style === '') { $related_style = 'cards'; }
$related_cols = (string) self::get_meta($post->ID, self::META_RELATED_COLS, true);
if ($related_cols === '') { $related_cols = '2'; }
$related_show_excerpt = (string) self::get_meta($post->ID, self::META_RELATED_SHOW_EXCERPT, true);
if ($related_show_excerpt === '') { $related_show_excerpt = '1'; }
$related_ids = self::get_related_ids($post->ID);



// Related articles
self::editor_panel('related', $modules['related']);


echo '<p><label>';
echo '<input type="checkbox" name="kafee_related_enabled" value="1" ' . checked($related_enabled, '1', false) . ' /> ' . esc_html__('Enable recommended articles', 'kafash-editorial-enhancer-lite') . '</label></p>';

echo '<p><label>';
echo '<input type="checkbox" name="kafee_related_auto" value="1" ' . checked($related_auto, '1', false) . ' /> ' . esc_html__('Auto-insert (unless [kafee_related])', 'kafash-editorial-enhancer-lite') . '</label></p>';

echo '<p><label for="kafee_related_title">' . esc_html__('Title', 'kafash-editorial-enhancer-lite') . '</label>';
echo '<input id="kafee_related_title" type="text" name="kafee_related_title" value="' . esc_attr($related_title) . '" /></p>';

echo '<p><label for="kafee_related_pos">' . esc_html__('Position', 'kafash-editorial-enhancer-lite') . '</label>';
echo '<select id="kafee_related_pos" name="kafee_related_pos">';
echo '<option value="after_first_p"' . selected($related_pos, 'after_first_p', false) . '>' . esc_html__('After first paragraph', 'kafash-editorial-enhancer-lite') . '</option>';
echo '<option value="before_first_h2"' . selected($related_pos, 'before_first_h2', false) . '>' . esc_html__('Before first H2', 'kafash-editorial-enhancer-lite') . '</option>';
echo '<option value="end"' . selected($related_pos, 'end', false) . '>' . esc_html__('End of content', 'kafash-editorial-enhancer-lite') . '</option>';
echo '<option value="manual"' . selected($related_pos, 'manual', false) . '>' . esc_html__('Manual ([kafee_related])', 'kafash-editorial-enhancer-lite') . '</option>';
echo '</select></p>';

echo '<p><label for="kafee_related_style">' . esc_html__('Style', 'kafash-editorial-enhancer-lite') . '</label>';
echo '<select id="kafee_related_style" name="kafee_related_style">';
echo '<option value="cards"' . selected($related_style, 'cards', false) . '>' . esc_html__('Cards', 'kafash-editorial-enhancer-lite') . '</option>';
echo '<option value="minimal"' . selected($related_style, 'minimal', false) . '>' . esc_html__('Minimal list', 'kafash-editorial-enhancer-lite') . '</option>';
echo '</select></p>';

echo '<p><label for="kafee_related_cols">' . esc_html__('Columns (cards)', 'kafash-editorial-enhancer-lite') . '</label>';
echo '<select id="kafee_related_cols" name="kafee_related_cols">';
echo '<option value="2"' . selected($related_cols, '2', false) . '>2</option>';
echo '<option value="3"' . selected($related_cols, '3', false) . '>3</option>';
echo '<option value="4"' . selected($related_cols, '4', false) . '>4</option>';
echo '</select></p>';

echo '<p><label>';
echo '<input type="checkbox" name="kafee_related_show_excerpt" value="1" ' . checked($related_show_excerpt, '1', false) . ' /> ' . esc_html__('Show excerpt (cards)', 'kafash-editorial-enhancer-lite') . '</label></p>';

echo '<p>';
echo esc_html__('Select related articles and drag to reorder them.', 'kafash-editorial-enhancer-lite');
echo '</p>';

// Picker UI
echo '<input type="text" id="ae-related-search" aria-label="' . esc_attr__('Search posts or pages by title or ID…', 'kafash-editorial-enhancer-lite') . '" placeholder="' . esc_attr__('Search posts or pages by title or ID…', 'kafash-editorial-enhancer-lite') . '" />';
        echo '<p id="ae-related-status" role="status"></p>';

echo '<div class="kafee-inline-fields">';
echo '<input type="text" id="ae-related-add-id" aria-label="' . esc_attr__('Enter an ID or a link such as ?p=123…', 'kafash-editorial-enhancer-lite') . '" placeholder="' . esc_attr__('Enter an ID or a link such as ?p=123…', 'kafash-editorial-enhancer-lite') . '" />';
echo '<button type="button" class="button" id="ae-related-add-btn">' . esc_html__('Add', 'kafash-editorial-enhancer-lite') . '</button>';
echo '</div>';
echo '<p>' . esc_html__('You can enter an ID manually and reorder the list.', 'kafash-editorial-enhancer-lite') . '</p>';

echo '<p>' . esc_html__('Select a result to add it.', 'kafash-editorial-enhancer-lite') . '</p>';

echo '<ul id="ae-related-list">';
if (!empty($related_ids)) {
    foreach ($related_ids as $rid) {
        $t = get_the_title($rid);
        if ($t === '') $t = __('(no title)', 'kafash-editorial-enhancer-lite');
        echo '<li class="ae-related-item" class="kafee-inline-fields">';
        echo '<span class="ae-related-handle">≡</span>';
        echo '<span class="ae-related-label">' . esc_html($t) . ' (#' . (int)$rid . ')</span>';
        echo '<button type="button" class="button-link ae-related-remove">' . esc_html__('Remove', 'kafash-editorial-enhancer-lite') . '</button>';
        echo '<input type="hidden" name="kafee_related_ids[]" value="' . (int)$rid . '" />';
        echo '</li>';
    }
} else {
    echo '<li class="ae-related-empty">' . esc_html__('No related posts selected yet.', 'kafash-editorial-enhancer-lite') . '</li>';
}
echo '</ul><div data-kafee-related-preview class="kafee-related-preview" hidden></div>';

echo '<p>' . esc_html__('Shortcode:', 'kafash-editorial-enhancer-lite') . ' <span dir="ltr">[kafee_related]</span></p>';
echo '<p dir="ltr">' . esc_html__('Examples:', 'kafash-editorial-enhancer-lite') . '<br>'
   . '<span>[kafee_related limit="1" offset="0" show_title="0"]</span><br>'
   . '<span>[kafee_related limit="1" offset="1" show_title="0"]</span>'
   . '</p>';

        echo '</section>';

        // Product defaults
        $p_style = (string)self::get_meta($post->ID, self::META_P_STYLE, true);
        if ($p_style === '') { $p_style = 'card'; }
        $p_bg = (string)self::get_meta($post->ID, self::META_P_BG, true);
        if ($p_bg === '') { $p_bg = '#ffffff'; }
        $p_border = (string)self::get_meta($post->ID, self::META_P_BORDER, true);
        if ($p_border === '') { $p_border = '#eaeaea'; }
        $p_accent = (string)self::get_meta($post->ID, self::META_P_ACCENT, true);
        if ($p_accent === '') { $p_accent = $h2; }
        $p_btn_bg = (string)self::get_meta($post->ID, self::META_P_BTN_BG, true);
        if ($p_btn_bg === '') { $p_btn_bg = $p_accent; }
        $p_btn_text = (string)self::get_meta($post->ID, self::META_P_BTN_TEXT, true);
        if ($p_btn_text === '') { $p_btn_text = '#ffffff'; }
        $p_radius = (string)self::get_meta($post->ID, self::META_P_RADIUS, true);
        if ($p_radius === '') { $p_radius = '16'; }
        $p_shadow = (string)self::get_meta($post->ID, self::META_P_SHADOW, true);
        if ($p_shadow === '') { $p_shadow = '1'; }
        $p_show_price = (string)self::get_meta($post->ID, self::META_P_SHOW_PRICE, true);
        if ($p_show_price === '') { $p_show_price = '1'; }
        $p_show_rating = (string)self::get_meta($post->ID, self::META_P_SHOW_RATING, true);
        if ($p_show_rating === '') { $p_show_rating = '0'; }
        $p_btn_style = (string)self::get_meta($post->ID, self::META_P_BTN_STYLE, true);
        if ($p_btn_style === '') { $p_btn_style = 'solid'; }

        self::editor_panel('editorial', [__('Editorial styling', 'kafash-editorial-enhancer-lite'), $modules['quote'][1]]);
        echo '<p><label for="kafee_h2_color">' . esc_html__('H2 color', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<input id="kafee_h2_color" type="text" class="ae-color" name="kafee_h2_color" value="' . esc_attr($h2) . '" data-default-color="#111111" /></p>';

        // Quote

        echo '<p><strong>' . esc_html__('Quote style', 'kafash-editorial-enhancer-lite') . '</strong></p>';
        echo '<p><label for="kafee_quote_preset">' . esc_html__('Preset', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<select id="kafee_quote_preset" name="kafee_quote_preset">';
        echo '<option value="minimal"' . selected($quote_preset, 'minimal', false) . '>' . esc_html__('Minimal', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="accent"' . selected($quote_preset, 'accent', false) . '>' . esc_html__('Accent', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="soft"' . selected($quote_preset, 'soft', false) . '>' . esc_html__('Soft', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '</select></p>';
        echo '<p><label for="kafee_quote_accent">' . esc_html__('Accent color', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<input id="kafee_quote_accent" type="text" class="ae-color" name="kafee_quote_accent" value="' . esc_attr($quote_accent) . '" data-default-color="' . esc_attr($h2) . '" /></p>';
        echo '<p><label for="kafee_quote_text">' . esc_html__('Text color (optional)', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<input id="kafee_quote_text" type="text" class="ae-color" name="kafee_quote_text" value="' . esc_attr($quote_text) . '" data-default-color="" /></p>';
        echo '<p><label for="kafee_quote_mode">' . esc_html__('Background type', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<select id="kafee_quote_mode" name="kafee_quote_mode">';
        echo '<option value="solid"' . selected($quote_mode, 'solid', false) . '>' . esc_html__('Solid', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="gradient"' . selected($quote_mode, 'gradient', false) . '>' . esc_html__('Gradient', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '</select></p>';
        echo '<p><label for="kafee_quote_bg1">' . esc_html__('Background color', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<input id="kafee_quote_bg1" type="text" class="ae-color" name="kafee_quote_bg1" value="' . esc_attr($quote_bg1) . '" data-default-color="#f7f7f7" /></p>';
        echo '<p><label for="kafee_quote_bg2">' . esc_html__('Gradient second color', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<input id="kafee_quote_bg2" type="text" class="ae-color" name="kafee_quote_bg2" value="' . esc_attr($quote_bg2) . '" data-default-color="#eeeeee" /></p>';
        echo '<p><label for="kafee_quote_grad_dir">' . esc_html__('Gradient direction', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<select id="kafee_quote_grad_dir" name="kafee_quote_grad_dir">';
        echo '<option value="to-r"' . selected($quote_dir, 'to-r', false) . '>' . esc_html__('Left → Right', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="to-l"' . selected($quote_dir, 'to-l', false) . '>' . esc_html__('Right → Left', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="to-b"' . selected($quote_dir, 'to-b', false) . '>' . esc_html__('Top → Bottom', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="to-t"' . selected($quote_dir, 'to-t', false) . '>' . esc_html__('Bottom → Top', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '</select></p>';

        echo '</section>';
        self::editor_panel('toc', $modules['toc']);
        // TOC


        echo '<p><label>';
        echo '<input type="checkbox" name="kafee_toc_enabled" value="1" ' . checked($toc_enabled, '1', false) . ' /> ' . esc_html__('Enable TOC', 'kafash-editorial-enhancer-lite') . '</label></p>';
        echo '<p><label>';
        echo '<input type="checkbox" name="kafee_toc_auto" value="1" ' . checked($toc_auto, '1', false) . ' /> ' . esc_html__('Auto-insert (unless [kafee_toc])', 'kafash-editorial-enhancer-lite') . '</label></p>';
        echo '<p><label for="kafee_toc_title">' . esc_html__('TOC title', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<input id="kafee_toc_title" type="text" name="kafee_toc_title" value="' . esc_attr($toc_title) . '" /></p>';
        echo '<p><label for="kafee_toc_levels">' . esc_html__('Include headings', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<select id="kafee_toc_levels" name="kafee_toc_levels">';
        echo '<option value="h2"' . selected($toc_levels, 'h2', false) . '>' . esc_html__('H2 only', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="h2,h3"' . selected($toc_levels, 'h2,h3', false) . '>' . esc_html__('H2 + H3', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="h2,h3,h4"' . selected($toc_levels, 'h2,h3,h4', false) . '>' . esc_html__('H2 + H3 + H4', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '</select></p>';
        echo '<p><label for="kafee_toc_min">' . esc_html__('Minimum headings', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<input id="kafee_toc_min" type="number" min="2" max="20" name="kafee_toc_min" value="' . esc_attr($toc_min) . '" /></p>';
        echo '<p><label for="kafee_toc_pos">' . esc_html__('Position', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<select id="kafee_toc_pos" name="kafee_toc_pos">';
        echo '<option value="after_first_p"' . selected($toc_pos, 'after_first_p', false) . '>' . esc_html__('After first paragraph', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="top"' . selected($toc_pos, 'top', false) . '>' . esc_html__('Top of content', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="before_first_h2"' . selected($toc_pos, 'before_first_h2', false) . '>' . esc_html__('Before first H2', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="manual"' . selected($toc_pos, 'manual', false) . '>' . esc_html__('Manual ([kafee_toc])', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '</select></p>';
        echo '<p><label>';
        echo '<input type="checkbox" name="kafee_toc_collapse" value="1" ' . checked($toc_collapse, '1', false) . ' /> ' . esc_html__('Collapsible', 'kafash-editorial-enhancer-lite') . '</label></p>';
        echo '<p><label for="kafee_toc_style">' . esc_html__('TOC style', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<select id="kafee_toc_style" name="kafee_toc_style">';
        echo '<option value="card"' . selected($toc_style, 'card', false) . '>' . esc_html__('Card (boxed)', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="minimal"' . selected($toc_style, 'minimal', false) . '>' . esc_html__('Minimal (no box)', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '</select></p>';
        echo '<p>' . esc_html__('Shortcode:', 'kafash-editorial-enhancer-lite') . ' <span dir="ltr">[kafee_toc]</span></p>';

        echo '</section>';
        self::editor_panel('tables', $modules['tables']);
        // Tables


        echo '<p><label>';
        echo '<input type="checkbox" name="kafee_tables_enabled" value="1" ' . checked($tables_enabled, '1', false) . ' /> ' . esc_html__('Responsive + styled tables', 'kafash-editorial-enhancer-lite') . '</label></p>';
        echo '<p><label for="kafee_tables_style">' . esc_html__('Table style', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<select id="kafee_tables_style" name="kafee_tables_style">';
        echo '<option value="minimal"' . selected($tables_style, 'minimal', false) . '>' . esc_html__('Minimal (row separators)', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="zebra"' . selected($tables_style, 'zebra', false) . '>' . esc_html__('Zebra (stronger grid)', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '</select></p>';
        echo '<p><label for="kafee_tables_mobile">' . esc_html__('Mobile behavior', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<select id="kafee_tables_mobile" name="kafee_tables_mobile">';
        echo '<option value="auto"' . selected($tables_mobile, 'auto', false) . '>' . esc_html__('Auto', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="scroll"' . selected($tables_mobile, 'scroll', false) . '>' . esc_html__('Horizontal scroll', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="stack"' . selected($tables_mobile, 'stack', false) . '>' . esc_html__('Stack rows', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '</select></p>';

        echo '</section>';
        self::editor_panel('faq', $modules['faq']);
        // FAQ


        echo '<p><label>';
        echo '<input type="checkbox" name="kafee_faq_enabled" value="1" ' . checked($faq_enabled, '1', false) . ' /> ' . esc_html__('Enable FAQ', 'kafash-editorial-enhancer-lite') . '</label></p>';
        echo '<p><label>';
        echo '<input type="checkbox" name="kafee_faq_auto" value="1" ' . checked($faq_auto, '1', false) . ' /> ' . esc_html__('Auto-insert at end (unless [kafee_faq])', 'kafash-editorial-enhancer-lite') . '</label></p>';
        echo '<p><label for="kafee_faq_title">' . esc_html__('FAQ title', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<input id="kafee_faq_title" type="text" name="kafee_faq_title" value="' . esc_attr($faq_title) . '" /></p>';
        echo '<p><label>';
        echo '<input type="checkbox" name="kafee_faq_schema" value="1" ' . checked($faq_schema, '1', false) . ' /> ' . esc_html__('Output FAQ schema (JSON-LD)', 'kafash-editorial-enhancer-lite') . '</label></p>';

        echo '<p><label for="kafee_faq_style">' . esc_html__('FAQ style', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<select id="kafee_faq_style" name="kafee_faq_style">';
        echo '<option value="minimal"' . selected($faq_style, 'minimal', false) . '>' . esc_html__('Minimal', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="card"' . selected($faq_style, 'card', false) . '>' . esc_html__('Card', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="filled"' . selected($faq_style, 'filled', false) . '>' . esc_html__('Filled', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '</select></p>';

        echo '<p><label for="kafee_faq_bg">' . esc_html__('FAQ background', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<input id="kafee_faq_bg" type="text" class="ae-color" name="kafee_faq_bg" value="' . esc_attr($faq_bg) . '" /></p>';

        echo '<p><label for="kafee_faq_border">' . esc_html__('FAQ border', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<input id="kafee_faq_border" type="text" class="ae-color" name="kafee_faq_border" value="' . esc_attr($faq_border) . '" /></p>';

        echo '<p><label for="kafee_faq_accent">' . esc_html__('FAQ accent', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<input id="kafee_faq_accent" type="text" class="ae-color" name="kafee_faq_accent" value="' . esc_attr($faq_accent) . '" /></p>';

        echo '<p data-kafee-faq-count role="status"></p><div id="ae-faq-items">';

        foreach ($faq_items as $it) {
            $qv = isset($it['q']) ? (string)$it['q'] : '';
            $av = isset($it['a']) ? (string)$it['a'] : '';
            echo '<div class="ae-faq-row">';
            echo '<p><label><strong>' . esc_html__('Question', 'kafash-editorial-enhancer-lite') . '</strong></label></p>';
            echo '<input type="text" name="kafee_faq_q[]" aria-label="' . esc_attr__('Question', 'kafash-editorial-enhancer-lite') . '" value="' . esc_attr($qv) . '" placeholder="' . esc_attr__('Question…', 'kafash-editorial-enhancer-lite') . '" />';
            echo '<p><label><strong>' . esc_html__('Answer', 'kafash-editorial-enhancer-lite') . '</strong></label></p>';
            echo '<textarea name="kafee_faq_a[]" aria-label="' . esc_attr__('Answer', 'kafash-editorial-enhancer-lite') . '" rows="3" placeholder="' . esc_attr__('Answer…', 'kafash-editorial-enhancer-lite') . '">' . esc_textarea($av) . '</textarea>';
            echo '<p><button type="button" class="button ae-faq-remove">' . esc_html__('Remove', 'kafash-editorial-enhancer-lite') . '</button></p>';
            echo '</div>';
        }
        echo '</div>';
        echo '<p><button type="button" class="button" id="ae-faq-add">' . esc_html__('Add FAQ item', 'kafash-editorial-enhancer-lite') . '</button></p>';

        echo '</section>';
        self::editor_panel('product', $modules['product']);
        // Product defaults


        echo '<p><label for="kafee_p_style">' . esc_html__('Default style', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<select id="kafee_p_style" name="kafee_p_style">';
        echo '<option value="card"' . selected($p_style, 'card', false) . '>' . esc_html__('Card', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="split"' . selected($p_style, 'split', false) . '>' . esc_html__('Split', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="minimal"' . selected($p_style, 'minimal', false) . '>' . esc_html__('Minimal', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '</select></p>';

        echo '<p><label for="kafee_p_bg">' . esc_html__('Background', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<input id="kafee_p_bg" type="text" class="ae-color" name="kafee_p_bg" value="' . esc_attr($p_bg) . '" /></p>';

        echo '<p><label for="kafee_p_border">' . esc_html__('Border', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<input id="kafee_p_border" type="text" class="ae-color" name="kafee_p_border" value="' . esc_attr($p_border) . '" /></p>';

        echo '<p><label for="kafee_p_accent">' . esc_html__('Accent', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<input id="kafee_p_accent" type="text" class="ae-color" name="kafee_p_accent" value="' . esc_attr($p_accent) . '" /></p>';

        echo '<p><label for="kafee_p_btn_style">' . esc_html__('Button style', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<select id="kafee_p_btn_style" name="kafee_p_btn_style">';
        echo '<option value="solid"' . selected($p_btn_style, 'solid', false) . '>' . esc_html__('Solid', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="outline"' . selected($p_btn_style, 'outline', false) . '>' . esc_html__('Outline', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '</select></p>';

        echo '<p><label for="kafee_p_btn_bg">' . esc_html__('Button background', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<input id="kafee_p_btn_bg" type="text" class="ae-color" name="kafee_p_btn_bg" value="' . esc_attr($p_btn_bg) . '" /></p>';

        echo '<p><label for="kafee_p_btn_text">' . esc_html__('Button text', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<input id="kafee_p_btn_text" type="text" class="ae-color" name="kafee_p_btn_text" value="' . esc_attr($p_btn_text) . '" /></p>';

        echo '<p><label for="kafee_p_radius">' . esc_html__('Radius (px)', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<input id="kafee_p_radius" type="number" min="8" max="28" name="kafee_p_radius" value="' . esc_attr($p_radius) . '" /></p>';

        echo '<p><label for="kafee_p_shadow">' . esc_html__('Shadow', 'kafash-editorial-enhancer-lite') . '</label>';
        echo '<select id="kafee_p_shadow" name="kafee_p_shadow">';
        echo '<option value="0"' . selected($p_shadow, '0', false) . '>' . esc_html__('None', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="1"' . selected($p_shadow, '1', false) . '>' . esc_html__('Soft', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="2"' . selected($p_shadow, '2', false) . '>' . esc_html__('Medium', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '<option value="3"' . selected($p_shadow, '3', false) . '>' . esc_html__('Strong', 'kafash-editorial-enhancer-lite') . '</option>';
        echo '</select></p>';

        echo '<p><label>';
        echo '<input type="checkbox" name="kafee_p_show_price" value="1" ' . checked($p_show_price, '1', false) . ' /> ' . esc_html__('Show price', 'kafash-editorial-enhancer-lite') . '</label></p>';

        echo '<p><label>';
        echo '<input type="checkbox" name="kafee_p_show_rating" value="1" ' . checked($p_show_rating, '1', false) . ' /> ' . esc_html__('Show rating', 'kafash-editorial-enhancer-lite') . '</label></p>';

        echo '<p>' . esc_html__('Shortcode examples:', 'kafash-editorial-enhancer-lite') . '</p>';
        echo '<p dir="ltr">';
        echo esc_html('[kafee_product id="123" button="View product" btn_icon="arrow"]') . '<br/>' .
             esc_html('[kafee_product sku="SKU123" badge="Offer" desc="Free shipping" align="center" max_width="560px" img_px="104" btn_style="outline" newtab="1"]');
        echo '</p>';

        // Product picker (no SKU copy)

        echo '<p><strong>' . esc_html__('Product picker', 'kafash-editorial-enhancer-lite') . '</strong></p>';
        echo '<input type="text" id="ae-product-search" aria-label="' . esc_attr__('Search products by name, SKU, or ID…', 'kafash-editorial-enhancer-lite') . '" placeholder="' . esc_attr__('Search products by name, SKU, or ID…', 'kafash-editorial-enhancer-lite') . '" />';
        echo '<p id="ae-product-status" role="status"></p>';
        echo '<div class="kafee-product-preview" id="kafee-product-preview" hidden></div>';
        echo '<input type="hidden" id="ae-product-picked-id" value="" />';
        echo '<p>' . esc_html__('Generated shortcode:', 'kafash-editorial-enhancer-lite') . '</p>';
        echo '<input type="text" id="ae-product-shortcode" aria-label="' . esc_attr__('Generated shortcode:', 'kafash-editorial-enhancer-lite') . '" readonly value="" dir="ltr" />';
        echo '<p>';
        echo '<button type="button" class="button" id="ae-product-copy">' . esc_html__('Copy', 'kafash-editorial-enhancer-lite') . '</button> ';
        echo '<button type="button" class="button" id="ae-product-clear">' . esc_html__('Clear', 'kafash-editorial-enhancer-lite') . '</button>';
        echo '</p>';

        
        // Manual fallback (works even if live search is blocked)
        echo '<div class="kafee-inline-fields">';
        echo '<input type="text" id="ae-product-id-manual" aria-label="' . esc_attr__('Enter a product ID or SKU…', 'kafash-editorial-enhancer-lite') . '" placeholder="' . esc_attr__('Enter a product ID or SKU…', 'kafash-editorial-enhancer-lite') . '" />';
        echo '<button type="button" class="button" id="ae-product-use-id">' . esc_html__('Use', 'kafash-editorial-enhancer-lite') . '</button>';
        echo '</div>';
        echo '<p>' . esc_html__('Enter an ID or SKU manually if live search is unavailable.', 'kafash-editorial-enhancer-lite') . '</p>';
echo '</section>';
echo '<template id="ae-faq-template">';
        echo '<div class="ae-faq-row">';
        echo '<p><label><strong>' . esc_html__('Question', 'kafash-editorial-enhancer-lite') . '</strong></label></p>';
        echo '<input type="text" name="kafee_faq_q[]" aria-label="' . esc_attr__('Question', 'kafash-editorial-enhancer-lite') . '" value="" placeholder="' . esc_attr__('Question…', 'kafash-editorial-enhancer-lite') . '" />';
        echo '<p><label><strong>' . esc_html__('Answer', 'kafash-editorial-enhancer-lite') . '</strong></label></p>';
        echo '<textarea name="kafee_faq_a[]" aria-label="' . esc_attr__('Answer', 'kafash-editorial-enhancer-lite') . '" rows="3" placeholder="' . esc_attr__('Answer…', 'kafash-editorial-enhancer-lite') . '"></textarea>';
        echo '<p><button type="button" class="button ae-faq-remove">' . esc_html__('Remove', 'kafash-editorial-enhancer-lite') . '</button></p>';
        echo '</div>';
        echo '</template></div>';
        unset(self::$editor_defaults[$post->ID]);
    }


    private static function editor_panel(string $id, array $module): void {
        printf(
            '<section id="kafee-panel-%1$s" data-kafee-panel="%1$s"><header class="kafee-panel-header"><h3>%2$s</h3><p>%3$s</p></header>',
            esc_attr($id),
            esc_html($module[0]),
            esc_html($module[1])
        );
        if ($id === 'toc') {
            echo '<div class="kafee-preview"><strong>' . esc_html__('Layout preview', 'kafash-editorial-enhancer-lite') . '</strong><ol class="kafee-preview-toc"><li>H2<ol><li data-kafee-level="h3">H3<ol><li data-kafee-level="h4">H4</li></ol></li></ol></li></ol></div>';
        } elseif ($id === 'tables') {
            echo '<div class="kafee-preview"><strong>' . esc_html__('Layout preview', 'kafash-editorial-enhancer-lite') . '</strong><table class="kafee-preview-table"><tbody><tr><th scope="row">A</th><td>12</td></tr><tr><th scope="row">B</th><td>24</td></tr><tr><th scope="row">C</th><td>36</td></tr></tbody></table></div>';
        } elseif ($id === 'editorial') {
            echo '<div class="kafee-preview"><strong>' . esc_html__('Layout preview', 'kafash-editorial-enhancer-lite') . '</strong><h4 class="kafee-preview-heading">' . esc_html__('Sample heading', 'kafash-editorial-enhancer-lite') . '</h4><blockquote class="kafee-preview-quote">' . esc_html__('A short quotation from an article.', 'kafash-editorial-enhancer-lite') . '</blockquote></div>';
        }
    }

    public static function save_meta(int $post_id, \WP_Post $post): void {
        if (!in_array($post->post_type, self::allowed_post_types(), true)) { return; }
        $nonce = isset($_POST[self::NONCE_FIELD]) && is_string($_POST[self::NONCE_FIELD]) ? sanitize_text_field(wp_unslash((string)$_POST[self::NONCE_FIELD])) : '';
        if ($nonce === '' || !wp_verify_nonce($nonce, self::NONCE_ACTION)) { return; }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) { return; }
        if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) { return; }
        if (!current_user_can('edit_post', $post_id)) { return; }

        $p = wp_unslash($_POST);
        foreach ($p as $key => $value) {
            if (is_string($key) && strpos($key, self::PREFIX) === 0 && !is_string($value) && !in_array($key, ['kafee_faq_q', 'kafee_faq_a', 'kafee_related_ids'], true)) {
                return;
            }
        }

        update_post_meta($post_id, self::META_ENABLED, isset($p['kafee_enabled']) ? '1' : '0');

        $h2 = self::sanitize_hex_color(isset($p['kafee_h2_color']) ? (string)$p['kafee_h2_color'] : '') ?? '#111111';
        update_post_meta($post_id, self::META_H2_COLOR, $h2);

        // TOC
        update_post_meta($post_id, self::META_TOC_ENABLED, isset($p['kafee_toc_enabled']) ? '1' : '0');
        update_post_meta($post_id, self::META_TOC_AUTO, isset($p['kafee_toc_auto']) ? '1' : '0');

        $toc_title = trim(wp_strip_all_tags((string)($p['kafee_toc_title'] ?? __('Table of Contents', 'kafash-editorial-enhancer-lite'))));
        if ($toc_title === '') { $toc_title = __('Table of Contents', 'kafash-editorial-enhancer-lite'); }
        update_post_meta($post_id, self::META_TOC_TITLE, wp_slash($toc_title));

        $toc_levels = self::sanitize_choice((string)($p['kafee_toc_levels'] ?? 'h2,h3'), ['h2', 'h2,h3', 'h2,h3,h4'], 'h2,h3');
        update_post_meta($post_id, self::META_TOC_LEVELS, $toc_levels);

        $toc_min = self::clamp_int($p['kafee_toc_min'] ?? 3, 2, 20, 3);
        update_post_meta($post_id, self::META_TOC_MIN, (string)$toc_min);

        $toc_pos = self::sanitize_choice((string)($p['kafee_toc_pos'] ?? 'after_first_p'), ['top', 'after_first_p', 'before_first_h2', 'manual'], 'after_first_p');
        update_post_meta($post_id, self::META_TOC_POS, $toc_pos);

        update_post_meta($post_id, self::META_TOC_COLLAPSE, isset($p['kafee_toc_collapse']) ? '1' : '0');

        $toc_style = self::sanitize_choice((string)($p['kafee_toc_style'] ?? 'card'), ['card', 'minimal'], 'card');
        update_post_meta($post_id, self::META_TOC_STYLE, $toc_style);

        // Quote
        $preset = self::sanitize_choice((string)($p['kafee_quote_preset'] ?? 'accent'), ['minimal', 'accent', 'soft'], 'accent');
        update_post_meta($post_id, self::META_QUOTE_PRESET, $preset);

        $accent = self::sanitize_hex_color((string)($p['kafee_quote_accent'] ?? '')) ?? $h2;
        update_post_meta($post_id, self::META_QUOTE_ACCENT, $accent);

        $qtext = self::sanitize_hex_color((string)($p['kafee_quote_text'] ?? ''));
        if ($qtext) update_post_meta($post_id, self::META_QUOTE_TEXT, $qtext);
        else update_post_meta($post_id, self::META_QUOTE_TEXT, '');

        $mode = self::sanitize_choice((string)($p['kafee_quote_mode'] ?? 'solid'), ['solid', 'gradient'], 'solid');
        update_post_meta($post_id, self::META_QUOTE_MODE, $mode);

        $bg1 = self::sanitize_hex_color((string)($p['kafee_quote_bg1'] ?? '')) ?? '#f7f7f7';
        update_post_meta($post_id, self::META_QUOTE_BG1, $bg1);

        $bg2 = self::sanitize_hex_color((string)($p['kafee_quote_bg2'] ?? '')) ?? '#eeeeee';
        update_post_meta($post_id, self::META_QUOTE_BG2, $bg2);

        $dir = self::sanitize_choice((string)($p['kafee_quote_grad_dir'] ?? 'to-r'), ['to-r', 'to-l', 'to-b', 'to-t'], 'to-r');
        update_post_meta($post_id, self::META_QUOTE_DIR, $dir);

        // Tables
        update_post_meta($post_id, self::META_TABLES_ENABLED, isset($p['kafee_tables_enabled']) ? '1' : '0');
        $t_style = self::sanitize_choice((string)($p['kafee_tables_style'] ?? 'minimal'), ['minimal', 'zebra'], 'minimal');
        update_post_meta($post_id, self::META_TABLES_STYLE, $t_style);
        $t_mobile = self::sanitize_choice((string)($p['kafee_tables_mobile'] ?? 'auto'), ['auto', 'scroll', 'stack'], 'auto');
        update_post_meta($post_id, self::META_TABLES_MOBILE, $t_mobile);

        // FAQ
        update_post_meta($post_id, self::META_FAQ_ENABLED, isset($p['kafee_faq_enabled']) ? '1' : '0');
        update_post_meta($post_id, self::META_FAQ_AUTO, isset($p['kafee_faq_auto']) ? '1' : '0');

        $f_title = trim(wp_strip_all_tags((string)($p['kafee_faq_title'] ?? __('Frequently Asked Questions', 'kafash-editorial-enhancer-lite'))));
        if ($f_title === '') $f_title = __('Frequently Asked Questions', 'kafash-editorial-enhancer-lite');
        update_post_meta($post_id, self::META_FAQ_TITLE, wp_slash($f_title));

        update_post_meta($post_id, self::META_FAQ_SCHEMA, isset($p['kafee_faq_schema']) ? '1' : '0');

        $faq_style = self::sanitize_choice((string)($p['kafee_faq_style'] ?? 'card'), ['minimal', 'card', 'filled'], 'card');
        update_post_meta($post_id, self::META_FAQ_STYLE, $faq_style);

        $faq_bg = self::sanitize_hex_color((string)($p['kafee_faq_bg'] ?? '')) ?? '#ffffff';
        update_post_meta($post_id, self::META_FAQ_BG, $faq_bg);

        $faq_border = self::sanitize_hex_color((string)($p['kafee_faq_border'] ?? '')) ?? '#eaeaea';
        update_post_meta($post_id, self::META_FAQ_BORDER, $faq_border);

        $faq_accent = self::sanitize_hex_color((string)($p['kafee_faq_accent'] ?? '')) ?? $h2;
        update_post_meta($post_id, self::META_FAQ_ACCENT, $faq_accent);

        $qs = (isset($p['kafee_faq_q']) && is_array($p['kafee_faq_q'])) ? array_values($p['kafee_faq_q']) : [];
        $as = (isset($p['kafee_faq_a']) && is_array($p['kafee_faq_a'])) ? array_values($p['kafee_faq_a']) : [];

        $items = [];
        $max = min(count($qs), count($as), 30);
        for ($i = 0; $i < $max; $i++) {
            if (!is_string($qs[$i]) || !is_string($as[$i])) continue;
            $q = trim(sanitize_text_field($qs[$i]));
            $a = trim((string)$as[$i]);
            if ($q === '' || $a === '') continue;
            $items[] = ['q' => $q, 'a' => wp_kses_post($a)];
        }
        update_post_meta($post_id, self::META_FAQ_ITEMS, wp_slash($items));


// Related articles
update_post_meta($post_id, self::META_RELATED_ENABLED, isset($p['kafee_related_enabled']) ? '1' : '0');
update_post_meta($post_id, self::META_RELATED_AUTO, isset($p['kafee_related_auto']) ? '1' : '0');

$r_title = trim(wp_strip_all_tags((string)($p['kafee_related_title'] ?? __('Recommended articles', 'kafash-editorial-enhancer-lite'))));
if ($r_title === '') $r_title = __('Recommended articles', 'kafash-editorial-enhancer-lite');
update_post_meta($post_id, self::META_RELATED_TITLE, wp_slash($r_title));

$r_pos = self::sanitize_choice((string)($p['kafee_related_pos'] ?? 'after_first_p'), ['after_first_p','before_first_h2','end','manual'], 'after_first_p');
update_post_meta($post_id, self::META_RELATED_POS, $r_pos);

$r_style = self::sanitize_choice((string)($p['kafee_related_style'] ?? 'cards'), ['cards','minimal'], 'cards');
update_post_meta($post_id, self::META_RELATED_STYLE, $r_style);

$r_cols = self::clamp_int($p['kafee_related_cols'] ?? 2, 2, 4, 2);
update_post_meta($post_id, self::META_RELATED_COLS, (string)$r_cols);

update_post_meta($post_id, self::META_RELATED_SHOW_EXCERPT, isset($p['kafee_related_show_excerpt']) ? '1' : '0');

$r_ids = (isset($p['kafee_related_ids']) && is_array($p['kafee_related_ids'])) ? $p['kafee_related_ids'] : [];
$ids = [];
foreach ($r_ids as $rid) {
    $rid = is_numeric($rid) ? (int)$rid : 0;
    if ($rid > 0 && $rid !== $post_id && !in_array($rid, $ids, true)) $ids[] = $rid;
    if (count($ids) >= 20) break;
}
$ids = array_values(array_unique($ids));
update_post_meta($post_id, self::META_RELATED_IDS, $ids);

        // Product defaults
        $p_style = self::sanitize_choice((string)($p['kafee_p_style'] ?? 'card'), ['card', 'split', 'minimal'], 'card');
        update_post_meta($post_id, self::META_P_STYLE, $p_style);

        $p_bg = self::sanitize_hex_color((string)($p['kafee_p_bg'] ?? '')) ?? '#ffffff';
        update_post_meta($post_id, self::META_P_BG, $p_bg);

        $p_border = self::sanitize_hex_color((string)($p['kafee_p_border'] ?? '')) ?? '#eaeaea';
        update_post_meta($post_id, self::META_P_BORDER, $p_border);

        $p_accent = self::sanitize_hex_color((string)($p['kafee_p_accent'] ?? '')) ?? $h2;
        update_post_meta($post_id, self::META_P_ACCENT, $p_accent);

        $p_btn_style = self::sanitize_choice((string)($p['kafee_p_btn_style'] ?? 'solid'), ['solid', 'outline'], 'solid');
        update_post_meta($post_id, self::META_P_BTN_STYLE, $p_btn_style);

        $p_btn_bg = self::sanitize_hex_color((string)($p['kafee_p_btn_bg'] ?? '')) ?? $p_accent;
        update_post_meta($post_id, self::META_P_BTN_BG, $p_btn_bg);

        $p_btn_text = self::sanitize_hex_color((string)($p['kafee_p_btn_text'] ?? '')) ?? '#ffffff';
        update_post_meta($post_id, self::META_P_BTN_TEXT, $p_btn_text);

        $p_radius = self::clamp_int($p['kafee_p_radius'] ?? 16, 8, 28, 16);
        update_post_meta($post_id, self::META_P_RADIUS, (string)$p_radius);

        $p_shadow = self::clamp_int($p['kafee_p_shadow'] ?? 1, 0, 3, 1);
        update_post_meta($post_id, self::META_P_SHADOW, (string)$p_shadow);

        update_post_meta($post_id, self::META_P_SHOW_PRICE, isset($p['kafee_p_show_price']) ? '1' : '0');
        update_post_meta($post_id, self::META_P_SHOW_RATING, isset($p['kafee_p_show_rating']) ? '1' : '0');
    }

    public static function admin_assets(string $hook): void {
        if ($hook !== 'post.php' && $hook !== 'post-new.php') {
            return;
        }
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen || !in_array($screen->post_type, self::allowed_post_types(), true)) {
            return;
        }

        Kafash_EE_Typography::admin();
        wp_enqueue_script('kafee-color-controls', plugins_url('assets/color-controls.js', __FILE__), [], self::VERSION . '.' . Kafash_EE_Workspace::ADMIN_STYLE_REVISION, true);

        wp_enqueue_script('jquery-ui-autocomplete');
        wp_enqueue_script('jquery-ui-menu');
        wp_enqueue_script('jquery-ui-sortable');

        $deps = [
            'jquery',
            'jquery-ui-autocomplete',
            'jquery-ui-menu',
            'jquery-ui-sortable',
            'kafee-color-controls',
        ];

        if (method_exists($screen, 'is_block_editor') && $screen->is_block_editor()) {
            $deps[] = 'wp-plugins';
            $deps[] = 'wp-element';
            $deps[] = 'wp-edit-post';
        }

        wp_enqueue_script(
            'kafash-ee-admin',
            plugins_url('assets/admin.js', __FILE__),
            $deps,
            self::VERSION . '.' . filemtime(__DIR__ . '/assets/admin.js'),
            true
        );

        wp_enqueue_style(
            'kafash-ee-admin',
            plugins_url('assets/admin.css', __FILE__),
            [],
            self::VERSION . '.' . Kafash_EE_Workspace::ADMIN_STYLE_REVISION
        );

        $cfg = [
            'defaults'      => Kafash_EE_Workspace::configuration()['defaults'] ?? [],
            'ajaxUrl'       => admin_url('admin-ajax.php'),
            'restProduct'   => esc_url_raw(rest_url('kafash-ee/v1/product-search')),
            'restPost'      => esc_url_raw(rest_url('kafash-ee/v1/post-search')),
            'postId'        => (int) (self::current_admin_post()->ID ?? 0),
            'restNonce'     => wp_create_nonce('wp_rest'),
            'nonceProduct'  => wp_create_nonce('kafee_product_search'),
            'noncePost'     => wp_create_nonce('kafee_post_search'),
            'strings'       => [
                'applyDefaults' => __('Apply configured site defaults to this article form?', 'kafash-editorial-enhancer-lite'),
                'defaultsApplied' => __('Defaults applied. Save the article to keep these changes.', 'kafash-editorial-enhancer-lite'),
                'enabled' => __('Enabled for this article', 'kafash-editorial-enhancer-lite'),
                'disabled' => __('Disabled for this article', 'kafash-editorial-enhancer-lite'),
                'appearance' => __('Appearance', 'kafash-editorial-enhancer-lite'),
                'displaySettings' => __('Display settings', 'kafash-editorial-enhancer-lite'),
                'selectArticles' => __('Select articles', 'kafash-editorial-enhancer-lite'),
                'editModule' => __('Configure this module', 'kafash-editorial-enhancer-lite'),
                'viewProduct' => __('View product', 'kafash-editorial-enhancer-lite'),
                'openPanel' => __('Open Kafash Editorial Enhancer', 'kafash-editorial-enhancer-lite'),
                'relatedEmpty' => __('No related posts selected yet.', 'kafash-editorial-enhancer-lite'),
                'relatedCount' => __('Selected articles', 'kafash-editorial-enhancer-lite'),
                'faqCount' => __('FAQ items', 'kafash-editorial-enhancer-lite'),
                'faqItem' => __('FAQ item', 'kafash-editorial-enhancer-lite'),
                'up' => __('Move up', 'kafash-editorial-enhancer-lite'),
                'down' => __('Move down', 'kafash-editorial-enhancer-lite'),
                'invalid' => __('Enter a valid ID or SKU for this field.', 'kafash-editorial-enhancer-lite'),
                'duplicate' => __('This article is already selected or the list is full.', 'kafash-editorial-enhancer-lite'),
                'remove' => __('Remove', 'kafash-editorial-enhancer-lite'),
                'added' => __('Article added.', 'kafash-editorial-enhancer-lite'),
                'generated' => __('Shortcode generated.', 'kafash-editorial-enhancer-lite'),
                'loading' => __('Searching…', 'kafash-editorial-enhancer-lite'),
                'empty' => __('No results found.', 'kafash-editorial-enhancer-lite'),
                'error' => __('Search failed. Try again or enter a value manually.', 'kafash-editorial-enhancer-lite'),
                'copied' => __('Shortcode copied.', 'kafash-editorial-enhancer-lite'),
                'manualCopy' => __('Shortcode selected. Use your keyboard to copy it.', 'kafash-editorial-enhancer-lite'),
            ],
        ];

        wp_add_inline_script(
            'kafash-ee-admin',
            'window.KafashEE = ' . wp_json_encode($cfg, JSON_HEX_TAG) . ';',
            'before'
        );
    }

    /**
     * Backwards-compatibility for legacy shortcodes.
     *
     * Older builds used short shortcode tags like [ae_toc], [ae_faq], [ae_related], [ae_product].
     * The Plugin Directory recommends longer, unique prefixes to avoid collisions.
     *
     * This filter rewrites legacy tags to the new prefixed tags before other content filters run.
     */
    public static function compat_convert_legacy_shortcodes(string $content): string {
        if (strpos($content, '[ae_') === false && strpos($content, '[/ae_') === false) {
            return $content;
        }

        $pattern = '/\[(\/?)ae_(toc|faq|related|product)(\b[^\]]*)\]/i';
        return (string) preg_replace_callback($pattern, function($m){
            $closing = $m[1] ?? '';
            $tag     = strtolower($m[2] ?? '');
            $rest    = $m[3] ?? '';
            return '[' . $closing . self::PREFIX . $tag . $rest . ']';
        }, $content);
    }

    public static function body_class(array $classes): array {
        if (!is_singular()) { return $classes; }
        $post_id = get_queried_object_id();
        if (!$post_id) { return $classes; }

        // Product CSS should work even if AE enhancements are OFF
        if (self::content_has_product_box($post_id)) {
            $classes[] = 'ae-product-enabled';
        }

        // Other features remain conditional
        if (!self::is_ae_active_on_post($post_id)) { return $classes; }

        $classes[] = 'ae-enabled';

        $preset = (string)self::get_meta($post_id, self::META_QUOTE_PRESET, true);
        $preset = in_array($preset, ['minimal', 'accent', 'soft'], true) ? $preset : 'accent';
        $classes[] = 'ae-quote-preset-' . $preset;

        $faq_style = (string)self::get_meta($post_id, self::META_FAQ_STYLE, true);
        $faq_style = in_array($faq_style, ['minimal', 'card', 'filled'], true) ? $faq_style : 'card';
        
$related_style = (string) self::get_meta($post_id, self::META_RELATED_STYLE, true);
$related_style = in_array($related_style, ['cards','minimal'], true) ? $related_style : 'cards';
$classes[] = 'ae-related-style-' . $related_style;

$classes[] = 'ae-faq-style-' . $faq_style;

        return $classes;
    }

    // ---------------- TOC ----------------

    private static function toc_config(int $post_id): array {
        $title = trim((string)self::get_meta($post_id, self::META_TOC_TITLE, true));
        if ($title === '') { $title = __('Table of Contents', 'kafash-editorial-enhancer-lite'); }

        $levels = (string)self::get_meta($post_id, self::META_TOC_LEVELS, true);
        $levels = self::sanitize_choice($levels, ['h2', 'h2,h3', 'h2,h3,h4'], 'h2,h3');
        $levels_arr = array_filter(array_map('trim', explode(',', $levels)));

        $min = (int)self::get_meta($post_id, self::META_TOC_MIN, true);
        if ($min < 2) { $min = 2; }
        if ($min > 20) { $min = 20; }

        $pos = (string)self::get_meta($post_id, self::META_TOC_POS, true);
        $pos = self::sanitize_choice($pos, ['top', 'after_first_p', 'before_first_h2', 'manual'], 'after_first_p');

        $auto     = (self::get_meta($post_id, self::META_TOC_AUTO, true) === '1');
        $collapse = (self::get_meta($post_id, self::META_TOC_COLLAPSE, true) === '1');

        $style = (string)self::get_meta($post_id, self::META_TOC_STYLE, true);
        $style = self::sanitize_choice($style, ['card', 'minimal'], 'card');

        return compact('title', 'levels_arr', 'min', 'pos', 'auto', 'collapse', 'style');
    }

    private static function should_process_toc(string $content): bool {
        return (stripos($content, '<h2') !== false || stripos($content, '<h3') !== false || stripos($content, '<h4') !== false);
    }

    private static function unique_id(string $base, array &$used): string {
        $id = $base;
        $i  = 2;
        while (isset($used[$id])) {
            $id = $base . '-' . $i;
            $i++;
        }
        $used[$id] = true;
        return $id;
    }

    private static function dom_process_headings_and_toc(string $html, array $cfg): array {
        if (!class_exists('DOMDocument')) { return [$html, []]; }

        $dom  = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);

        $encoding = function_exists('get_bloginfo') ? get_bloginfo('charset') : 'UTF-8';
        $wrap1 = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=' . esc_attr($encoding) . '"></head><body><div id="ae-root">';
        $wrap2 = '</div></body></html>';

        $ok = $dom->loadHTML($wrap1 . $html . $wrap2, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$ok) { return [$html, []]; }

        $xpath = new \DOMXPath($dom);

        $levels  = isset($cfg['levels_arr']) ? (array)$cfg['levels_arr'] : ['h2', 'h3'];
        $queries = [];
        foreach ($levels as $lv) {
            $lv = strtolower(trim((string)$lv));
            if (!in_array($lv, ['h2', 'h3', 'h4'], true)) continue;
            $queries[] = $lv;
        }
        if (!$queries) $queries = ['h2', 'h3'];

        $q = [];
        foreach ($queries as $lv) $q[] = '//*[@id="ae-root"]//' . $lv;
        $heading_nodes = $xpath->query(implode(' | ', $q));
        if (!$heading_nodes || $heading_nodes->length === 0) return [$html, []];

        $used  = [];
        $items = [];

        $owners = [];
        $with_id = $xpath->query('//*[@id="ae-root"]//*[@id]');
        if ($with_id) foreach ($with_id as $n) {
            if ($n instanceof \DOMElement) {
                $id = (string)$n->getAttribute('id');
                if ($id !== '') {
                    $used[$id] = true;
                    if (!isset($owners[$id])) $owners[$id] = $n;
                }
            }
        }

        foreach ($heading_nodes as $h) {
            if (!$h instanceof \DOMElement) continue;
            $tag   = strtolower($h->tagName);
            $level = (int)substr($tag, 1);
            $text  = trim(preg_replace('/\s+/', ' ', (string)$h->textContent));
            if ($text === '') continue;

            $id = (string)$h->getAttribute('id');
            if ($id === '') {
                $base = sanitize_title($text);
                if ($base === '') $base = 'section';
                $id = self::unique_id('ae-' . $base, $used);
                $h->setAttribute('id', $id);
            } elseif (!$h->isSameNode($owners[$id])) {
                $id = self::unique_id($id, $used);
                $h->setAttribute('id', $id);
            }

            $items[] = ['level' => $level, 'text' => $text, 'id' => $id];
            if (count($items) >= 60) break;
        }

        $root = $dom->getElementById('ae-root');
        if (!$root) return [$html, $items];

        $out = '';
        foreach ($root->childNodes as $child) $out .= $dom->saveHTML($child);

        return [$out !== '' ? $out : $html, $items];
    }

    private static function build_toc_html(array $items, array $cfg): string {
        if (!$items) return '';

        $title    = (string)($cfg['title'] ?? __('Table of Contents', 'kafash-editorial-enhancer-lite'));
        $style    = self::sanitize_choice((string)($cfg['style'] ?? 'card'), ['card', 'minimal'], 'card');
        $collapse = !empty($cfg['collapse']);

        $nav_class = 'ae-toc ae-toc-style-' . esc_attr($style);

        if ($collapse) {
            $nav  = '<div class="' . $nav_class . '" role="navigation" aria-label="' . esc_attr($title) . '">';
            $nav .= '<details class="ae-toc-details" open>';
            $nav .= '<summary class="ae-toc-summary"><span class="ae-toc-title">' . esc_html($title) . '</span></summary>';
            $nav .= '<div class="ae-toc-body"><ol class="ae-toc-list">';
            foreach ($items as $it) {
                $lvl = (int)($it['level'] ?? 2);
                $txt = (string)($it['text'] ?? '');
                $id  = (string)($it['id'] ?? '');
                if ($id === '' || $txt === '') continue;
                $cls = 'ae-toc-l' . max(2, min(4, $lvl));
                $nav .= '<li class="' . esc_attr($cls) . '"><a href="#' . esc_attr($id) . '">' . esc_html($txt) . '</a></li>';
            }
            $nav .= '</ol></div></details></div>';
            return $nav;
        }

        $nav  = '<div class="' . $nav_class . '" role="navigation" aria-label="' . esc_attr($title) . '">';
        $nav .= '<div class="ae-toc-head"><span class="ae-toc-title">' . esc_html($title) . '</span></div>';
        $nav .= '<ol class="ae-toc-list">';
        foreach ($items as $it) {
            $lvl = (int)($it['level'] ?? 2);
            $txt = (string)($it['text'] ?? '');
            $id  = (string)($it['id'] ?? '');
            if ($id === '' || $txt === '') continue;
            $cls = 'ae-toc-l' . max(2, min(4, $lvl));
            $nav .= '<li class="' . esc_attr($cls) . '"><a href="#' . esc_attr($id) . '">' . esc_html($txt) . '</a></li>';
        }
        $nav .= '</ol></div>';
        return $nav;
    }

    private static function insert_toc_into_content(string $content, string $toc_html, string $pos): string {
        if ($toc_html === '') return $content;

        if ($pos === 'top') return $toc_html . "\n\n" . $content;

        if ($pos === 'before_first_h2') {
            $p = stripos($content, '<h2');
            if ($p !== false) return substr($content, 0, $p) . $toc_html . "\n\n" . substr($content, $p);
            return $toc_html . "\n\n" . $content;
        }

        // after_first_p default
        $p_end = stripos($content, '</p>');
        if ($p_end !== false) {
            $p_end += 4;
            return substr($content, 0, $p_end) . "\n\n" . $toc_html . "\n\n" . substr($content, $p_end);
        }
        return $toc_html . "\n\n" . $content;
    }

    public static function shortcode_toc($atts = [], $content = null, $tag = ''): string {
        $post_id = (int)get_the_ID();
        if (!$post_id || !is_singular() || post_password_required($post_id)) return '';
        if (!self::is_ae_active_on_post($post_id) || !self::toc_enabled_on_post($post_id)) return '';
        return '<!--AE_TOC-->';
    }

    public static function filter_toc_and_anchors(string $content): string {
        if (is_admin()) return $content;
        if (!is_singular()) return $content;
        if (!in_the_loop() || !is_main_query()) return $content;

        $post_id = get_queried_object_id();
        if (!$post_id) return $content;
        if (!self::is_ae_active_on_post($post_id) || !self::toc_enabled_on_post($post_id)) return $content;
        if (strpos($content, 'class="ae-toc ') !== false || !self::should_process_toc($content)) {
            return str_replace('<!--AE_TOC-->', '', $content);
        }

        $cfg = self::toc_config($post_id);
        $cache_key = 'toc_' . $post_id . '_' . md5($content . '|' . wp_json_encode($cfg));
        if (isset(self::$content_cache[$cache_key])) return self::$content_cache[$cache_key];

        [$processed, $items] = self::dom_process_headings_and_toc($content, $cfg);
        $min = (int)($cfg['min'] ?? 3);
        if (count($items) < $min) {
            $processed = str_replace('<!--AE_TOC-->', '', $processed);
            self::$content_cache[$cache_key] = $processed;
            return $processed;
        }

        $toc_html = self::build_toc_html($items, $cfg);

        if (strpos($processed, '<!--AE_TOC-->') !== false) {
            // Replace placeholder, including common Gutenberg wrapping <p>.
            $processed = preg_replace_callback('~<p>\s*<!--AE_TOC-->\s*</p>|<!--AE_TOC-->~i', static function () use ($toc_html) {
                return $toc_html;
            }, $processed, 1);
            $processed = preg_replace('~<p>\s*<!--AE_TOC-->\s*</p>|<!--AE_TOC-->~i', '', $processed);
        } else {
            if (!empty($cfg['auto']) && (($cfg['pos'] ?? '') !== 'manual')) {
                $processed = self::insert_toc_into_content($processed, $toc_html, (string)($cfg['pos'] ?? 'after_first_p'));
            }
        }

        if ($toc_html !== '' && strpos($processed, $toc_html) !== false) Kafash_EE_Typography::frontend();
        self::$content_cache[$cache_key] = $processed;
        return $processed;
    }

    // ---------------- Tables ----------------

    public static function filter_render_block(string $block_content, array $block): string {
        if (!$block_content) return $block_content;
        if (!is_singular()) return $block_content;

        $post_id = get_queried_object_id();
        if (!$post_id || post_password_required($post_id)) return $block_content;

        if (!self::is_ae_active_on_post($post_id) || !self::tables_enabled_on_post($post_id)) return $block_content;

        $name = (string)($block['blockName'] ?? '');
        if ($name !== 'core/table') return $block_content;

        $style  = self::sanitize_choice((string)self::get_meta($post_id, self::META_TABLES_STYLE, true), ['minimal', 'zebra'], 'minimal');
        $mobile = self::tables_mobile_on_post($post_id);

        return '<div class="ae-table-wrap ae-table-style-' . esc_attr($style) . ' ae-table-mobile-' . esc_attr($mobile) . '">' . $block_content . '</div>';
    }

    public static function filter_tables_in_content(string $content): string {
        if (is_admin()) return $content;
        if (!is_singular()) return $content;
        if (!in_the_loop() || !is_main_query()) return $content;

        $post_id = get_queried_object_id();
        if (!$post_id || post_password_required($post_id)) return $content;

        if (!self::is_ae_active_on_post($post_id) || !self::tables_enabled_on_post($post_id)) return $content;
        if (stripos($content, '<table') === false) return $content;

        $cache_key = 'tables_' . $post_id . '_' . md5($content);
        if (isset(self::$content_cache[$cache_key])) return self::$content_cache[$cache_key];

        $processed = self::dom_process_tables($content, $post_id);
        self::$content_cache[$cache_key] = $processed;
        return $processed;
    }

    private static function dom_process_tables(string $html, int $post_id): string {
        if (!class_exists('DOMDocument')) return $html;

        $style  = self::sanitize_choice((string)self::get_meta($post_id, self::META_TABLES_STYLE, true), ['minimal', 'zebra'], 'minimal');
        $mobile = self::tables_mobile_on_post($post_id);

        $dom  = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);

        $encoding = function_exists('get_bloginfo') ? get_bloginfo('charset') : 'UTF-8';
        $wrap1 = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=' . esc_attr($encoding) . '"></head><body><div id="ae-root">';
        $wrap2 = '</div></body></html>';

        $ok = $dom->loadHTML($wrap1 . $html . $wrap2, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$ok) return $html;

        $xpath  = new \DOMXPath($dom);
        $tables = $xpath->query('//*[@id="ae-root"]//table');
        if (!$tables || $tables->length === 0) return $html;

        foreach ($tables as $table) {
            if (!$table instanceof \DOMElement) continue;

            // Preserve the original table grid on narrow screens when labels cannot map one-to-one.
            $complex = (bool) $xpath->query('.//*[@rowspan or @colspan] | .//table | .//tbody/tr/th', $table)->length;
            $headers   = $complex ? [] : self::extract_table_headers($xpath, $table);
            $col_count = count($headers);

            if ($col_count > 0) {
                $tds = $xpath->query('.//tbody//tr//td', $table);
                if ($tds) foreach ($tds as $td) {
                    if (!$td instanceof \DOMElement) continue;
                    $idx = 0;
                    $sib = $td->previousSibling;
                    while ($sib) {
                        if ($sib instanceof \DOMElement && strtolower($sib->nodeName) === 'td') $idx++;
                        $sib = $sib->previousSibling;
                    }
                    if (!empty($headers[$idx])) $td->setAttribute('data-label', $headers[$idx]);
                }
            }

            $wrap = self::find_ancestor_with_class($table, 'ae-table-wrap');

            $should_stack = false;
            if ($mobile === 'stack' && !$complex) $should_stack = true;
            elseif ($mobile === 'auto') $should_stack = ($col_count >= 3);

            if ($wrap) {
                self::ensure_class($wrap, 'ae-table-style-' . $style);
                self::ensure_class($wrap, 'ae-table-mobile-' . $mobile);
                if ($should_stack) self::ensure_class($wrap, 'ae-table-stack');
            } else {
                $new_wrap = $dom->createElement('div');
                $new_wrap->setAttribute('class', 'ae-table-wrap ae-table-style-' . $style . ' ae-table-mobile-' . $mobile . ($should_stack ? ' ae-table-stack' : ''));
                $parent = $table->parentNode;
                if ($parent) {
                    $parent->insertBefore($new_wrap, $table);
                    $new_wrap->appendChild($table);
                }
            }
        }

        $root = $dom->getElementById('ae-root');
        if (!$root) return $html;

        $out = '';
        foreach ($root->childNodes as $child) $out .= $dom->saveHTML($child);
        return $out !== '' ? $out : $html;
    }

    private static function extract_table_headers(\DOMXPath $xpath, \DOMElement $table): array {
        $headers = [];

        $ths = $xpath->query('.//thead//th', $table);
        if ($ths && $ths->length > 0) {
            foreach ($ths as $th) {
                if (!$th instanceof \DOMElement) continue;
                $headers[] = trim(preg_replace('/\s+/', ' ', (string)$th->textContent));
            }
            return $headers;
        }

        $first_row_ths = $xpath->query('.//tr[.//th][1]//th', $table);
        if ($first_row_ths && $first_row_ths->length > 0) {
            foreach ($first_row_ths as $th) {
                if (!$th instanceof \DOMElement) continue;
                $headers[] = trim(preg_replace('/\s+/', ' ', (string)$th->textContent));
            }
        }
        return $headers;
    }

    private static function find_ancestor_with_class(\DOMElement $el, string $class): ?\DOMElement {
        $node = $el->parentNode;
        while ($node) {
            if ($node instanceof \DOMElement) {
                $cls = (string)$node->getAttribute('class');
                if ($cls && preg_match('/(^|\s)' . preg_quote($class, '/') . '(\s|$)/', $cls)) return $node;
            }
            $node = $node->parentNode;
        }
        return null;
    }

    private static function ensure_class(\DOMElement $el, string $class): void {
        $cls = (string)$el->getAttribute('class');
        if (!$cls) { $el->setAttribute('class', $class); return; }
        if (preg_match('/(^|\s)' . preg_quote($class, '/') . '(\s|$)/', $cls)) return;
        $el->setAttribute('class', trim($cls . ' ' . $class));
    }

    // ---------------- FAQ ----------------

    private static function render_faq_html(int $post_id): string {
        if (!self::is_ae_active_on_post($post_id) || !self::faq_enabled_on_post($post_id)) return '';
        $items = self::get_faq_items($post_id);
        if (!$items || post_password_required($post_id)) return '';
        Kafash_EE_Typography::frontend();
        self::$rendered_faq[$post_id] = $items;

        $title = trim((string)self::get_meta($post_id, self::META_FAQ_TITLE, true));
        if ($title === '') $title = __('Frequently Asked Questions', 'kafash-editorial-enhancer-lite');

        ob_start(); ?>
        <section class="ae-faq" aria-label="<?php echo esc_attr($title); ?>">
          <h2 class="ae-faq-title"><?php echo esc_html($title); ?></h2>
          <div class="ae-faq-items">
            <?php foreach ($items as $it): ?>
              <details class="ae-faq-item">
                <summary class="ae-faq-q"><?php echo esc_html($it['q']); ?></summary>
                <div class="ae-faq-a"><?php echo wp_kses_post( wpautop( $it['a'] ) ); ?></div>
              </details>
            <?php endforeach; ?>
          </div>
        </section>
        <?php return (string)ob_get_clean();
    }

    public static function shortcode_faq($atts = [], $content = null, $tag = ''): string {
        $post_id = (int)get_the_ID();
        if (!$post_id) return '';
        return self::render_faq_html($post_id);
    }

    public static function append_faq_to_content(string $content): string {
        if (is_admin()) return $content;
        if (!is_singular()) return $content;
        if (!in_the_loop() || !is_main_query()) return $content;

        $post_id = get_queried_object_id();
        if (!$post_id || post_password_required($post_id)) return $content;

        if (!self::is_ae_active_on_post($post_id) || !self::faq_enabled_on_post($post_id)) return $content;
        if (self::get_meta($post_id, self::META_FAQ_AUTO, true) !== '1') return $content;
        if (strpos($content, 'class="ae-faq"') !== false || has_shortcode($content, 'kafee_faq')) return $content;

        $faq = self::render_faq_html($post_id);
        if ($faq === '') return $content;

        return $content . "\n\n" . $faq;
    }

    /**
     * Observe the public graph without modifying any SEO provider's output.
     */
    public static function observe_faq_schema($graph) {
        if (doing_action('wp_head') && is_singular() && self::graph_has_faq($graph)) {
            self::$external_faq_schema[get_queried_object_id()] = true;
        }
        return $graph;
    }

    private static function graph_has_faq($node, int $depth = 0): bool {
        if (!is_array($node) || $depth > 8) return false;

        $types = (array) ($node['@type'] ?? []);
        if (in_array('FAQPage', $types, true) || in_array('https://schema.org/FAQPage', $types, true) || in_array('http://schema.org/FAQPage', $types, true)) {
            return true;
        }

        foreach ($node as $child) {
            if (self::graph_has_faq($child, $depth + 1)) return true;
        }
        return false;
    }

    public static function output_faq_schema(): void {
        if (is_admin() || !is_singular()) return;

        $post_id = get_queried_object_id();
        if (!$post_id) return;

        if (!self::is_ae_active_on_post($post_id) || !self::faq_enabled_on_post($post_id)) return;
        if (self::get_meta($post_id, self::META_FAQ_SCHEMA, true) !== '1') return;

        if (post_password_required($post_id)) return;
        $items = self::$rendered_faq[$post_id] ?? [];
        if (!$items || isset(self::$schema_output[$post_id]) || isset(self::$external_faq_schema[$post_id]) || !apply_filters('kafash_ee_output_faq_schema', true, $post_id)) return;
        self::$schema_output[$post_id] = true;

        $main = [];
        foreach ($items as $it) {
            $q = trim(wp_strip_all_tags($it['q']));
            $a = trim(wp_strip_all_tags($it['a']));
            if ($q === '' || $a === '') continue;
            $main[] = ['@type' => 'Question', 'name' => $q, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a]];
            if (count($main) >= 30) break;
        }
        if (!$main) return;

        $schema = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $main];
        echo "\n" . '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '</script>' . "\n";
    }

    // ---------------- Related articles ----------------
private static function insert_box_into_content(string $content, string $html, string $pos): string {
    if ($html === '') return $content;

    if ($pos === 'end') return $content . "\n\n" . $html;

    if ($pos === 'before_first_h2') {
        $p = stripos($content, '<h2');
        if ($p !== false) return substr($content, 0, $p) . $html . "\n\n" . substr($content, $p);
        return $content . "\n\n" . $html;
    }

    // after_first_p default
    $p_end = stripos($content, '</p>');
    if ($p_end !== false) {
        $p_end += 4;
        return substr($content, 0, $p_end) . "\n\n" . $html . "\n\n" . substr($content, $p_end);
    }
    return $content . "\n\n" . $html;
}

private static function render_related_html(int $post_id, ?array $ids_override = null, ?array $cfg_override = null): string {
    $cfg = $cfg_override ?: self::related_config($post_id);

    $ids = is_array($ids_override) ? $ids_override : self::get_related_ids($post_id);
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), function($v){ return $v > 0; })));
    if (!$ids) return '';

    $title = (string)($cfg['title'] ?? __('Recommended articles', 'kafash-editorial-enhancer-lite'));
    $style = self::sanitize_choice((string)($cfg['style'] ?? 'cards'), ['cards','minimal','inline'], 'cards');

    $cols = (int)($cfg['cols'] ?? 2);
    if ($cols < 2) $cols = 2;
    if ($cols > 4) $cols = 4;
$show_excerpt = !empty($cfg['show_excerpt']);

// Optional: hide title (useful when inserting in the middle of content)
$show_title = true;
if (array_key_exists('show_title', $cfg)) {
    $v = $cfg['show_title'];
    if ($v === false || $v === 0 || $v === '0') $show_title = false;
}
if (trim($title) === '') $show_title = false;


    $items = [];
    _prime_post_caches($ids, false, false);
    foreach ($ids as $id) {
        if ($id === $post_id) continue;
        $p = get_post($id);
        if (!self::public_article($p)) continue;
        $url = get_permalink($id);
        if (!$url) continue;

        $t = get_the_title($id);
        if ($t === '') $t = __('(no title)', 'kafash-editorial-enhancer-lite');

        $items[] = [
            'id'    => $id,
            'url'   => $url,
            'title' => $t,
        ];
        if (count($items) >= 20) break;
    }
    if (!$items) return '';
    Kafash_EE_Typography::frontend();
    wp_enqueue_style('kafash-ee-related');

    ob_start(); ?>
    <section class="ae-related ae-related-style-<?php echo esc_attr($style); ?>" style="--ae-related-cols:<?php echo (int)$cols; ?>;" aria-label="<?php echo esc_attr($title); ?>">
      <?php if ($show_title): ?>
        <div class="ae-related-head">
          <h2 class="ae-related-title"><?php echo esc_html($title); ?></h2>
        </div>
      <?php endif; ?>

      <?php if ($style === 'minimal'): ?>
        <ul class="ae-related-list">
          <?php foreach ($items as $it): ?>
            <li class="ae-related-li"><a href="<?php echo esc_url($it['url']); ?>"><?php echo esc_html($it['title']); ?></a></li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <div class="ae-related-grid">
          <?php foreach ($items as $it): ?>
            <article class="ae-related-card">
              <a class="ae-related-link" href="<?php echo esc_url($it['url']); ?>">
                <div class="ae-related-thumb">
                  <?php
                    $thumb = get_the_post_thumbnail($it['id'], 'medium', ['loading'=>'lazy','decoding'=>'async','class'=>'ae-related-img','alt'=>$it['title']]);
                    if ($thumb) {
                        echo wp_kses_post( $thumb );
                    } else {
                        echo '<span class="ae-related-img--placeholder" aria-hidden="true"></span>';
                    }
                  ?>
                </div>
                <div class="ae-related-body">
                  <div class="ae-related-item-title"><?php echo esc_html($it['title']); ?></div>
	                  <?php if ($show_excerpt): ?>
	                    <?php
	                      // IMPORTANT: do NOT call get_the_excerpt() here.
	                      // get_the_excerpt() internally calls wp_trim_excerpt() which applies 'the_content',
	                      // and that can recursively re-enter filter_related_in_content() and crash the page.
	                      $ex = '';
	                      $pobj = get_post((int)$it['id']);
	                      if ($pobj instanceof WP_Post) {
	                          $raw = (string)$pobj->post_excerpt;
	                          if (trim($raw) === '') {
	                              $raw = (string)$pobj->post_content;
	                          }
	                          $raw = strip_shortcodes($raw);
	                          $raw = wp_strip_all_tags($raw);
	                          $raw = trim(preg_replace('/\s+/', ' ', $raw));
	                          if ($raw !== '') {
	                              $ex = wp_trim_words($raw, 22, '…');
	                          }
	                      }
	                    ?>
	                    <?php if ($ex !== ''): ?><div class="ae-related-excerpt"><?php echo esc_html($ex); ?></div><?php endif; ?>
	                  <?php endif; ?>
                </div>
              </a>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
    <?php return (string)ob_get_clean();
}

public static function shortcode_related($atts = [], $content = null, $tag = ''): string {
        if (!Kafash_EE_Workspace::enabled('related')) return '';
    $atts = shortcode_atts([
        'ids'        => '',
        'title'      => '',
        'style'      => '',
        'cols'       => '',
        'excerpt'    => '',
        'limit'      => '',
        'offset'     => '',
        'show_title' => '',
        'class'      => '',
    ], $atts, 'kafee_related');

    $limit  = (trim((string)$atts['limit']) !== '' && is_numeric($atts['limit'])) ? max(0, (int)$atts['limit']) : 0;
    $offset = (trim((string)$atts['offset']) !== '' && is_numeric($atts['offset'])) ? max(0, (int)$atts['offset']) : 0;

    $cfg_from_atts = function(array $base) use ($atts): array {
        if (trim((string)$atts['title']) !== '') {
            $base['title'] = trim((string)$atts['title']);
        }
        if (trim((string)$atts['style']) !== '') {
            $base['style'] = self::sanitize_choice((string)$atts['style'], ['cards','minimal','inline'], (string)($base['style'] ?? 'cards'));
        }
        if (trim((string)$atts['cols']) !== '' && is_numeric($atts['cols'])) {
            $c = (int)$atts['cols'];
            if ($c < 1) $c = 1;
            if ($c > 4) $c = 4;
            $base['cols'] = $c;
        }
        if ((string)$atts['excerpt'] === '0' || (string)$atts['excerpt'] === '1') {
            $base['show_excerpt'] = ((string)$atts['excerpt'] === '1');
        }
        if ((string)$atts['show_title'] === '0' || (string)$atts['show_title'] === '1') {
            $base['show_title'] = ((string)$atts['show_title'] === '1');
        }
        return $base;
    };

    // If ids are provided, render immediately (works even without per-post settings)
    $ids_attr = trim((string)$atts['ids']);
    if ($ids_attr !== '') {
        $ids = array_values(array_unique(array_filter(array_map('intval', array_map('trim', explode(',', $ids_attr))), function($v){ return $v > 0; })));
        if (!$ids) return '';

        if ($offset > 0) $ids = array_slice($ids, $offset);
        if ($limit > 0) $ids = array_slice($ids, 0, $limit);
        if (!$ids) return '';

        $post_id = (int)get_queried_object_id();
        if (!$post_id) $post_id = (int)get_the_ID();

        $cfg = [
            'title' => __('Recommended articles', 'kafash-editorial-enhancer-lite'),
            'style' => 'cards',
            'cols'  => 2,
            'show_excerpt' => false,
            'show_title'   => true,
        ];
        $cfg = $cfg_from_atts($cfg);

        $html = self::render_related_html($post_id ?: 0, $ids, $cfg);
        return self::inject_extra_class($html, (string)$atts['class']);
    }

    // Meta-based mode (selected posts in the sidebar)
    $post_id = (int)get_queried_object_id();
    if (!$post_id) $post_id = (int)get_the_ID();
    if (!$post_id || !is_singular() || post_password_required($post_id)) return '';
    if (!self::is_ae_active_on_post($post_id) || !self::related_enabled_on_post($post_id)) return '';

    $ids = self::get_related_ids($post_id);
    if (!$ids) return '';

    if ($offset > 0) $ids = array_slice($ids, $offset);
    if ($limit > 0) $ids = array_slice($ids, 0, $limit);
    if (!$ids) return '';

    $cfg = self::related_config($post_id);
    $cfg = $cfg_from_atts($cfg);

    $html = self::render_related_html($post_id, $ids, $cfg);
    return self::inject_extra_class($html, (string)$atts['class']);
}

private static function inject_extra_class(string $html, string $classes): string {
    $classes = trim($classes);
    if ($html === '' || $classes === '') return $html;

    $parts = preg_split('/\s+/', $classes);
    $safe = [];
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p === '') continue;
        $safe[] = sanitize_html_class($p);
    }
    $safe = array_values(array_unique(array_filter($safe)));
    if (!$safe) return $html;

    $extra = implode(' ', $safe);
    return (string)preg_replace('/<section\s+class="([^"]*)"/', '<section class="$1 ' . $extra . '"', $html, 1);
}

public static function filter_related_in_content(string $content): string {
	    // Re-entrancy guard: prevents infinite recursion when other WP APIs apply 'the_content'
	    // internally (e.g. get_the_excerpt() -> wp_trim_excerpt() -> apply_filters('the_content', ...)).
	    static $running = false;
	    if ($running) return $content;
	    if (doing_filter('get_the_excerpt') || doing_filter('wp_trim_excerpt')) return $content;

    if (is_admin()) return $content;
	    if (is_feed()) return $content;
    if (!is_singular()) return $content;
    if (!in_the_loop() || !is_main_query()) return $content;

    $post_id = get_queried_object_id();
    if (!$post_id || post_password_required($post_id) || strpos($content, 'class="ae-related ') !== false) return $content;

    if (!self::is_ae_active_on_post($post_id) || !self::related_enabled_on_post($post_id)) {
        return $content;
    }

    $cfg = self::related_config($post_id);
    $ids = self::get_related_ids($post_id);
    if (!$ids) return $content;

    $cache_key = 'related_' . $post_id . '_' . md5($content . '|' . wp_json_encode($cfg) . '|' . wp_json_encode($ids));
    if (isset(self::$content_cache[$cache_key])) return self::$content_cache[$cache_key];

	    $running = true;
	    try {
	        $box = self::render_related_html($post_id, $ids, $cfg);
	    } finally {
	        $running = false;
	    }
    if ($box === '') {
        self::$content_cache[$cache_key] = $content;
        return $content;
    }

    $processed = $content;

    if (strpos($processed, '<!--AE_RELATED-->') !== false) {
        // Backward-compatible marker (older versions)
        $processed = str_replace('<!--AE_RELATED-->', $box, $processed);
    } else {
        if (!empty($cfg['auto']) && (($cfg['pos'] ?? '') !== 'manual')) {
            // If the editor has placed [kafee_related] manually in the content,
            // do not auto-insert another instance.
            if (!self::content_has_related_box((int)$post_id)) {
                $processed = self::insert_box_into_content($processed, $box, (string)($cfg['pos'] ?? 'after_first_p'));
            }
        }
    }
self::$content_cache[$cache_key] = $processed;
    return $processed;
}

// ---------------- Product box ----------------

    private static function woocommerce_ready(): bool {
        return (function_exists('wc_get_product_id_by_sku') && function_exists('wc_get_product'));
    }

    private static function get_product_id_by_sku_cached(string $sku): int {
        $sku = trim($sku);
        if ($sku === '') return 0;
        if (isset(self::$sku_to_id[$sku])) return (int)self::$sku_to_id[$sku];

        $pid = 0;
        if (self::woocommerce_ready()) $pid = (int)wc_get_product_id_by_sku($sku);
        if ($pid <= 0 && ctype_digit($sku)) $pid = (int)$sku;

        self::$sku_to_id[$sku] = $pid;
        return $pid;
    }

    private static function get_product_cached(int $product_id) {
        if ($product_id <= 0) return null;
        if (isset(self::$id_to_product[$product_id])) return self::$id_to_product[$product_id];
        if (!self::woocommerce_ready()) return null;
        $p = wc_get_product($product_id);
        self::$id_to_product[$product_id] = $p ?: null;
        return self::$id_to_product[$product_id];
    }

    private static function post_product_defaults(int $post_id): array {
        $h2 = self::sanitize_hex_color((string)self::get_meta($post_id, self::META_H2_COLOR, true)) ?? '#111111';

        $style       = self::sanitize_choice((string)self::get_meta($post_id, self::META_P_STYLE, true), ['card', 'split', 'minimal'], 'card');
        $bg          = self::sanitize_hex_color((string)self::get_meta($post_id, self::META_P_BG, true)) ?? '#ffffff';
        $border      = self::sanitize_hex_color((string)self::get_meta($post_id, self::META_P_BORDER, true)) ?? '#eaeaea';
        $accent      = self::sanitize_hex_color((string)self::get_meta($post_id, self::META_P_ACCENT, true)) ?? $h2;
        $btn_bg      = self::sanitize_hex_color((string)self::get_meta($post_id, self::META_P_BTN_BG, true)) ?? $accent;
        $btn_text    = self::sanitize_hex_color((string)self::get_meta($post_id, self::META_P_BTN_TEXT, true)) ?? '#ffffff';
        $radius      = self::clamp_int(self::get_meta($post_id, self::META_P_RADIUS, true), 8, 28, 16);
        $shadow      = self::clamp_int(self::get_meta($post_id, self::META_P_SHADOW, true), 0, 3, 1);
        $show_price  = (self::get_meta($post_id, self::META_P_SHOW_PRICE, true) !== '0');
        $show_rating = (self::get_meta($post_id, self::META_P_SHOW_RATING, true) === '1');
        $btn_style   = self::sanitize_choice((string)self::get_meta($post_id, self::META_P_BTN_STYLE, true), ['solid', 'outline'], 'solid');

        return compact('style', 'bg', 'border', 'accent', 'btn_bg', 'btn_text', 'radius', 'shadow', 'show_price', 'show_rating', 'btn_style');
    }

    private static function product_btn_icon_svg(string $icon): string {
        $icon = self::sanitize_choice($icon, ['none', 'arrow', 'cart', 'external'], 'none');
        if ($icon === 'none') return '';

        if ($icon === 'arrow') {
            return '<svg class="ae-btn-ico" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M10 17l5-5-5-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        }
        if ($icon === 'external') {
            return '<svg class="ae-btn-ico" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M14 3h7v7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M21 3l-9 9" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M10 7H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
        }
        return '<svg class="ae-btn-ico" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6h15l-1.5 8.5a2 2 0 0 1-2 1.5H9a2 2 0 0 1-2-1.5L5 3H2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/></svg>';
    }
    /**
     * KSES allow-list for the plugin's inline SVG icons.
     *
     * @return array<string, array<string, bool>>
     */
    private static function allowed_svg_tags(): array {
        return [
            'svg'  => [
                'xmlns'       => true,
                'viewBox'     => true,
                'width'       => true,
                'height'      => true,
                'fill'        => true,
                'class'       => true,
                'role'        => true,
                'aria-hidden' => true,
                'focusable'   => true,
            ],
            'path' => [
                'd'               => true,
                'fill'            => true,
                'stroke'          => true,
                'stroke-width'    => true,
                'stroke-linecap'  => true,
                'stroke-linejoin' => true,
            ],
            'circle' => [
                'cx' => true, 'cy' => true, 'r' => true,
                'fill' => true, 'stroke' => true, 'stroke-width' => true,
            ],
            'line' => [
                'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true,
                'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true,
            ],
            'g' => [
                'fill' => true,
                'stroke' => true,
                'stroke-width' => true,
                'stroke-linecap' => true,
                'stroke-linejoin' => true,
            ],
        ];
    }



    public static function shortcode_product($atts = [], $content = null, $tag = ''): string {
        if (!Kafash_EE_Workspace::enabled('product')) return '';
        $post_id = (int)get_the_ID();
        if (!$post_id && is_singular()) {
            $post_id = (int)get_queried_object_id();
        }
        if (!$post_id) { $post_id = 0; } // allow defaults

        if (!self::woocommerce_ready()) return '';

        $atts = shortcode_atts([
            'id'          => '',
            'sku'         => '',
            'button'      => __('View product', 'kafash-editorial-enhancer-lite'),
            'layout'      => 'auto',  // auto|normal|reverse
            'style'       => '',      // card|split|minimal

            // Per-box overrides
            'badge'       => '',
            'desc'        => '',
            'show_desc'   => '',      // 1|0|'' (auto)
            'btn_icon'    => 'none',  // none|arrow|cart|external
            'newtab'      => '',      // 1|0

            'img_size'    => '',      // thumbnail|medium|large|full|woocommerce_thumbnail|...
            'img_px'      => '',      // 56..160
            'img_fit'     => 'contain',  // contain|cover
            'max_width'   => '',      // 560px | 90% | 32rem ...
            'align'       => '',      // left|center|right
            'density'     => '',      // normal|compact

            // Per-box colors/shape
            'bg'          => '',
            'border'      => '',
            'accent'      => '',
            'btn_bg'      => '',
            'btn_text'    => '',
            'radius'      => '',
            'shadow'      => '',
            'show_price'  => '',
            'show_rating' => '',
            'btn_style'   => '',      // solid|outline

            // Per-box text colors
            'title_color' => '',
            'text_color'  => '',
            'meta_color'  => '',
        ], $atts, 'kafee_product');

        $product_id = 0;

        $id_attr = trim((string)$atts['id']);
        if ($id_attr !== '' && ctype_digit($id_attr)) {
            $product_id = (int)$id_attr;
        } else {
            $sku = sanitize_text_field((string)$atts['sku']);
            if ($sku === '') return '';
            $product_id = self::get_product_id_by_sku_cached($sku);
        }

        $product = self::get_product_cached($product_id);
        if (!self::public_product($product)) return '';

        $url = $product->get_permalink();
        if (!$url) return '';

        Kafash_EE_Typography::frontend();
        wp_enqueue_style('kafash-ee-product');
        $name = (string)$product->get_name();

        $btn = sanitize_text_field((string)$atts['button']);
        if ($btn === '') $btn = __('View product', 'kafash-editorial-enhancer-lite');

        // layout: auto for RTL
        $layout_raw = trim((string)$atts['layout']);
        if ($layout_raw === '' || $layout_raw === 'auto') {
            $layout = is_rtl() ? 'reverse' : 'normal';
        } else {
            $layout = self::sanitize_choice($layout_raw, ['normal', 'reverse'], 'normal');
        }

        $d = self::post_product_defaults($post_id);

        $style     = (trim((string)$atts['style']) !== '') ? self::sanitize_choice((string)$atts['style'], ['card', 'split', 'minimal'], $d['style']) : $d['style'];
        $btn_style = (trim((string)$atts['btn_style']) !== '') ? self::sanitize_choice((string)$atts['btn_style'], ['solid', 'outline'], $d['btn_style']) : $d['btn_style'];

        $bg       = self::sanitize_hex_color((string)$atts['bg'])       ?? $d['bg'];
        $border   = self::sanitize_hex_color((string)$atts['border'])   ?? $d['border'];
        $accent   = self::sanitize_hex_color((string)$atts['accent'])   ?? $d['accent'];
        $btn_bg   = self::sanitize_hex_color((string)$atts['btn_bg'])   ?? $d['btn_bg'];
        $btn_text = self::sanitize_hex_color((string)$atts['btn_text']) ?? $d['btn_text'];

        $radius = (trim((string)$atts['radius']) !== '') ? self::clamp_int($atts['radius'], 8, 28, $d['radius']) : $d['radius'];
        $shadow = (trim((string)$atts['shadow']) !== '') ? self::clamp_int($atts['shadow'], 0, 3, $d['shadow']) : $d['shadow'];

        $show_price  = (trim((string)$atts['show_price']) !== '') ? ((string)$atts['show_price'] === '1') : (bool)$d['show_price'];
        $show_rating = (trim((string)$atts['show_rating']) !== '') ? ((string)$atts['show_rating'] === '1') : (bool)$d['show_rating'];

        $badge = sanitize_text_field((string)$atts['badge']);

        $desc_raw  = (string)$atts['desc'];
        $desc_safe = ($desc_raw !== '') ? wp_kses_post($desc_raw) : '';

        $show_desc = trim((string)$atts['show_desc']);
        $show_desc_bool = null; // tri-state
        if ($show_desc === '1') $show_desc_bool = true;
        elseif ($show_desc === '0') $show_desc_bool = false;

        $btn_icon = self::sanitize_choice((string)$atts['btn_icon'], ['none', 'arrow', 'cart', 'external'], 'none');
        $btn_svg = self::product_btn_icon_svg($btn_icon);
        $newtab = (trim((string)$atts['newtab']) === '1');
                $density = self::sanitize_choice((string)$atts['density'], ['', 'normal', 'compact'], '');
        if ($density === '') $density = 'normal';

        $align = self::sanitize_choice((string)$atts['align'], ['', 'left', 'center', 'right'], '');
        if ($align === '') $align = '';

        $img_size = sanitize_key((string)$atts['img_size']);
        if ($img_size === '') $img_size = 'woocommerce_thumbnail';

        $img_px = (trim((string)$atts['img_px']) !== '') ? self::clamp_int($atts['img_px'], 56, 160, 92) : 92;

        $img_fit = self::sanitize_choice((string)$atts['img_fit'], ['cover', 'contain'], 'contain');
        $max_width = self::sanitize_css_size((string)$atts['max_width'], '');

        $title_color = self::sanitize_hex_color((string)$atts['title_color']);
        $text_color  = self::sanitize_hex_color((string)$atts['text_color']);
        $meta_color  = self::sanitize_hex_color((string)$atts['meta_color']);

        $vars = [
            '--ae-p-bg:' . $bg,
            '--ae-p-border:' . $border,
            '--ae-p-accent:' . $accent,
            '--ae-p-btn-bg:' . $btn_bg,
            '--ae-p-btn-text:' . $btn_text,
            '--ae-p-radius:' . (int)$radius . 'px',
            '--ae-p-img:' . (int)$img_px . 'px',
            '--ae-p-fit:' . $img_fit,
        ];
        if ($max_width !== '') $vars[] = '--ae-p-max:' . $max_width;
        if ($title_color)      $vars[] = '--ae-p-title:' . $title_color;
        if ($text_color)       $vars[] = '--ae-p-text:' . $text_color;
        if ($meta_color)       $vars[] = '--ae-p-meta:' . $meta_color;

        $style_css = $vars ? implode(';', $vars) . ';' : '';

        $img = '';
        $img_id = $product->get_image_id();
        if ($img_id) {
            $img = wp_get_attachment_image($img_id, $img_size, false, [
                'class'    => 'ae-product-img',
                'loading'  => 'lazy',
                'decoding' => 'async',
                'alt'      => $name,
            ]);
        }
        if ($img === '') {
            $img = '<div class="ae-product-img ae-product-img--placeholder" aria-hidden="true"></div>';
        }

        $stock_html = !$product->is_in_stock() ? wc_get_stock_html($product) : '';
        $price_html  = $show_price ? (string)$product->get_price_html() : '';
        $rating_html = '';
        if ($show_rating && function_exists('wc_get_rating_html')) {
            $rating_html = wc_get_rating_html((float)$product->get_average_rating());
        }

        $classes = trim(
            'ae-product-box'
            . ' ae-product-layout-' . $layout
            . ' ae-product-style-' . $style
            . ' ae-shadow-' . (int)$shadow
            . ' ae-btn-' . $btn_style
            . ($align ? ' ae-align-' . $align : '')
            . ($density ? ' ae-density-' . $density : '')
        );

        $desc_should_show = false;
        if ($show_desc_bool === true) $desc_should_show = true;
        elseif ($show_desc_bool === false) $desc_should_show = false;
        else $desc_should_show = ($desc_safe !== '');

        ob_start(); ?>
        <div class="<?php echo esc_attr($classes); ?>"<?php if ($style_css !== '') { echo ' style="' . esc_attr($style_css) . '"'; } ?>>
          <div class="ae-product-media">
            <a class="ae-product-link" href="<?php echo esc_url($url); ?>"<?php if ($newtab) { echo ' target="_blank" rel="noopener noreferrer"'; } ?> aria-label="<?php echo esc_attr($name); ?>">
              <?php echo wp_kses_post( $img ); ?>
            </a>
          </div>

          <div class="ae-product-content">
            <?php if ($badge !== ''): ?>
              <div class="ae-product-badge"><?php echo esc_html($badge); ?></div>
            <?php endif; ?>

            <div class="ae-product-title">
              <a href="<?php echo esc_url($url); ?>"<?php if ($newtab) { echo ' target="_blank" rel="noopener noreferrer"'; } ?>><?php echo esc_html($name); ?></a>
            </div>

            <?php if ($price_html !== '' || $rating_html !== '' || $stock_html !== ''): ?>
              <div class="ae-product-meta">
                <?php if ($price_html !== ''): ?><div class="ae-product-price"><?php echo wp_kses_post($price_html); ?></div><?php endif; ?>
                <?php if ($stock_html !== ''): ?><div class="ae-product-stock"><?php echo wp_kses_post($stock_html); ?></div><?php endif; ?>
                <?php if ($rating_html !== ''): ?><div class="ae-product-rating"><?php echo wp_kses_post($rating_html); ?></div><?php endif; ?>
              </div>
            <?php endif; ?>

            <?php if ($desc_should_show && $desc_safe !== ''): ?>
              <div class="ae-product-desc"><?php echo wp_kses_post( wpautop( $desc_safe ) ); ?></div>
            <?php endif; ?>

            <div class="ae-product-cta">
              <a class="ae-product-btn" href="<?php echo esc_url($url); ?>"<?php if ($newtab) { echo ' target="_blank" rel="noopener noreferrer"'; } ?>>
                <span class="ae-product-btn-text"><?php echo esc_html($btn); ?></span>
                <?php if ($btn_svg !== ''): ?>
                  <span class="ae-product-btn-ico" aria-hidden="true"><?php echo wp_kses( $btn_svg, self::allowed_svg_tags() ); ?></span>
                <?php endif; ?>
              </a>
            </div>
          </div>
        </div>
        <?php return (string)ob_get_clean();
    }



/**
 * Register optional Gutenberg block styles so users can apply AE Quote styling to a paragraph
 * (useful when content is not a core/quote block).
 */
public static function register_block_styles(): void {
    if (!function_exists('register_block_style')) return;

    // WP outputs class: is-style-ae-quote
    $style = [
        'name'  => 'ae-quote',
        'label' => __('AE Quote', 'kafash-editorial-enhancer-lite'),
    ];

    register_block_style('core/quote', $style);
    register_block_style('core/pullquote', $style);
    register_block_style('core/paragraph', $style);
}

    // ---------------- Frontend assets ----------------

    public static function frontend_assets(): void {
        if (!is_singular()) return;

        $post_id = get_queried_object_id();
        if (!$post_id) return;

        $kafee_active       = self::is_ae_active_on_post($post_id);

        if (post_password_required($post_id)) return;

        wp_register_style('kafash-ee-frontend', false, [], self::VERSION);

        if (!$kafee_active) return;
        wp_enqueue_style('kafash-ee-frontend');

        $h2 = self::sanitize_hex_color((string)self::get_meta($post_id, self::META_H2_COLOR, true)) ?? '#111111';

        // Quote vars
        $accent = self::sanitize_hex_color((string)self::get_meta($post_id, self::META_QUOTE_ACCENT, true)) ?? $h2;
        $qtext  = self::sanitize_hex_color((string)self::get_meta($post_id, self::META_QUOTE_TEXT, true));
        $mode   = self::sanitize_choice((string)self::get_meta($post_id, self::META_QUOTE_MODE, true), ['solid', 'gradient'], 'solid');
        $bg1    = self::sanitize_hex_color((string)self::get_meta($post_id, self::META_QUOTE_BG1, true)) ?? '#f7f7f7';
        $bg2    = self::sanitize_hex_color((string)self::get_meta($post_id, self::META_QUOTE_BG2, true)) ?? '#eeeeee';
        $dir    = self::sanitize_choice((string)self::get_meta($post_id, self::META_QUOTE_DIR, true), ['to-r', 'to-l', 'to-b', 'to-t'], 'to-r');

        $quote_bg = ($mode === 'gradient')
            ? 'linear-gradient(' . self::quote_dir_css($dir) . ', ' . $bg1 . ', ' . $bg2 . ')'
            : $bg1;

        // FAQ vars
        $faq_bg     = self::sanitize_hex_color((string)self::get_meta($post_id, self::META_FAQ_BG, true)) ?? '#ffffff';
        $faq_border = self::sanitize_hex_color((string)self::get_meta($post_id, self::META_FAQ_BORDER, true)) ?? '#eaeaea';
        $faq_accent = self::sanitize_hex_color((string)self::get_meta($post_id, self::META_FAQ_ACCENT, true)) ?? $h2;

        // Product defaults vars

        $tables_enabled = $kafee_active ? self::tables_enabled_on_post($post_id) : false;
        $toc_enabled    = $kafee_active ? self::toc_enabled_on_post($post_id) : false;
        $faq_enabled    = $kafee_active ? self::faq_enabled_on_post($post_id) : false;


        $inline = '';

        // Other vars only when kafee_enabled is ON
        if ($kafee_active) {
            $inline .= "body.ae-enabled{ --ae-h2: {$h2}; --ae-accent: {$h2}; --ae-quote-bg: {$quote_bg}; --ae-quote-accent: {$accent}; --ae-faq-bg: {$faq_bg}; --ae-faq-border: {$faq_border}; --ae-faq-accent: {$faq_accent}; }\n";
            $inline .= "body.ae-enabled{ --ae-quote-text: " . ($qtext ?: '#222222') . "; }\n";
            if (Kafash_EE_Workspace::enabled('heading')) $inline .= "body.ae-enabled .entry-content h2{ color: var(--ae-h2, inherit); }\n";
        }

        // TOC (defensive CSS: neutralize theme flex/position rules that can cause overlap)
        if ($toc_enabled) {
            $inline .= "body.ae-enabled .entry-content .ae-toc{ margin:22px 0 !important; display:block !important; clear:both !important; float:none !important; width:100% !important; max-width:100% !important; position:relative !important; z-index:1 !important; isolation:isolate; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-toc, body.ae-enabled .entry-content .ae-toc-details, body.ae-enabled .entry-content .ae-toc-body{ flex:unset !important; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-toc-details{ display:block !important; position:static !important; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-toc-summary{ display:flex !important; align-items:center; justify-content:space-between; gap:10px; cursor:pointer; list-style:none; font-weight:900; position:static !important; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-toc-summary::-webkit-details-marker{ display:none; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-toc .ae-toc-title{ font-weight:900; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-toc .ae-toc-head, body.ae-enabled .entry-content .ae-toc .ae-toc-body{ display:block !important; width:100%; position:static !important; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-toc .ae-toc-list{ display:block !important; width:100%; margin:10px 0 0; padding:0; padding-inline-start:18px; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-toc .ae-toc-list li{ margin:6px 0; display:list-item !important; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-toc .ae-toc-list a{ text-decoration:none !important; border-bottom:1px dashed rgba(0,0,0,.22); }\n";
            $inline .= "body.ae-enabled .entry-content .ae-toc .ae-toc-list a:hover{ border-bottom-style:solid; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-toc-style-card{ padding:14px !important; border:1px solid rgba(0,0,0,.10) !important; border-radius:18px !important; background:rgba(0,0,0,.02) !important; border-inline-start:4px solid var(--ae-accent, currentColor) !important; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-toc-style-minimal{ padding:0 !important; border:0 !important; background:transparent !important; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-toc-l3{ margin-inline-start:12px; opacity:.92; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-toc-l4{ margin-inline-start:24px; opacity:.88; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-toc-style-card .ae-toc-summary:after{ content:'+'; font-weight:900; color:var(--ae-accent, currentColor); margin-inline-start:auto; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-toc-style-minimal .ae-toc-summary:after{ content:'▾'; font-weight:900; color:var(--ae-accent, currentColor); margin-inline-start:auto; }\n";
            $inline .= "body.ae-enabled .entry-content details[open] > .ae-toc-summary:after{ content:'–'; }\n";
            $inline .= "body.ae-enabled .ae-toc *{ box-sizing:border-box; }\n";
        }

        // Quote
        if (Kafash_EE_Workspace::enabled('quote')) {
        // IMPORTANT: Only style blockquotes *inside common content wrappers* (we later expand .entry-content
        // to a :where(...) list). Avoid global blockquote styling to prevent theme header/featured-image conflicts.
        $quote_sel = implode(',', [
            'body.ae-enabled .entry-content blockquote',
            'body.ae-enabled .entry-content blockquote.wp-block-quote',
            'body.ae-enabled .entry-content blockquote.wp-block-pullquote',
                    'body.ae-enabled .entry-content p.is-style-ae-quote',
]);

        $inline .= "{$quote_sel}{ display:block !important; float:none !important; clear:both !important; max-width:100% !important; box-sizing:border-box !important; position:relative !important; inset:auto !important; top:auto !important; right:auto !important; bottom:auto !important; left:auto !important; background:var(--ae-quote-bg) !important; padding:16px 18px !important; margin:22px 0 !important; border-radius:18px !important; border:1px solid rgba(0,0,0,.08) !important; border-inline-start:4px solid var(--ae-quote-accent, rgba(0,0,0,.25)) !important; color:var(--ae-quote-text, #222222) !important; opacity:1 !important; overflow:hidden; }\n";
        $inline .= "{$quote_sel} *{ color: inherit !important; opacity:1 !important; }\n";
        $inline .= "{$quote_sel} p,{$quote_sel} span,{$quote_sel} em,{$quote_sel} strong{ color: inherit !important; opacity:1 !important; }\n";
        $inline .= "{$quote_sel} a{ color: var(--ae-accent, currentColor) !important; text-decoration: underline; }\n";
        $inline .= "{$quote_sel}:before{ content:'❝'; position:absolute; inset-block-start:10px; inset-inline-end:14px; font-size:44px; line-height:1; opacity:.16; color:var(--ae-quote-accent, rgba(0,0,0,.25)); pointer-events:none; }\n";

        // Preset: minimal
        $quote_min_sel = implode(',', [
            'body.ae-enabled.ae-quote-preset-minimal .entry-content blockquote',
        ]);
        $inline .= "{$quote_min_sel}{ padding:0 !important; background:transparent !important; border:0 !important; border-inline-start:4px solid var(--ae-quote-accent, rgba(0,0,0,.25)) !important; border-radius:0 !important; }\n";
        $inline .= "{$quote_min_sel}:before{ display:none !important; }\n";

        // Preset: soft
        $quote_soft_sel = implode(',', [
            'body.ae-enabled.ae-quote-preset-soft .entry-content blockquote',
        ]);
        $inline .= "{$quote_soft_sel}{ background:rgba(0,0,0,.03) !important; border:1px solid rgba(0,0,0,.06) !important; }\n";
        $inline .= "{$quote_soft_sel}:before{ opacity:.10 !important; }\n";

        $inline .= "body.ae-enabled .entry-content blockquote p:last-child{ margin-bottom:0 !important; }\n";

        }

        // Tables
        if ($tables_enabled) {
            $inline .= "body.ae-enabled .entry-content .ae-table-wrap{ overflow-x:auto; -webkit-overflow-scrolling:touch; border-radius:16px; border:1px solid rgba(0,0,0,.10); margin:18px 0; background:#fff; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-table-wrap table{ width:100% !important; border-collapse:separate !important; border-spacing:0 !important; margin:0 !important; min-width:560px; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-table-wrap th, body.ae-enabled .entry-content .ae-table-wrap td{ padding:12px 14px !important; vertical-align:top; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-table-wrap thead th{ font-weight:800; background:rgba(0,0,0,.03) !important; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-table-wrap.ae-table-style-minimal th, body.ae-enabled .entry-content .ae-table-wrap.ae-table-style-minimal td{ border:0 !important; border-bottom:1px solid rgba(0,0,0,.08) !important; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-table-wrap.ae-table-style-minimal tbody tr:last-child td{ border-bottom:0 !important; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-table-wrap.ae-table-style-zebra th, body.ae-enabled .entry-content .ae-table-wrap.ae-table-style-zebra td{ border-bottom:1px solid rgba(0,0,0,.10) !important; border-left:1px solid rgba(0,0,0,.08) !important; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-table-wrap.ae-table-style-zebra th:first-child, body.ae-enabled .entry-content .ae-table-wrap.ae-table-style-zebra td:first-child{ border-right:1px solid rgba(0,0,0,.08) !important; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-table-wrap.ae-table-style-zebra tbody tr:nth-child(even){ background:rgba(0,0,0,.03) !important; }\n";

            $inline .= "@media (max-width:640px){"
                . " body.ae-enabled .entry-content .ae-table-wrap.ae-table-stack{ overflow-x:visible; }"
                . " body.ae-enabled .entry-content .ae-table-wrap.ae-table-stack table{ min-width:0; }"
                . " body.ae-enabled .entry-content .ae-table-wrap.ae-table-stack thead{ display:none; }"
                . " body.ae-enabled .entry-content .ae-table-wrap.ae-table-stack tbody tr{ display:block; border-bottom:1px solid rgba(0,0,0,.08); padding:8px 0; }"
                . " body.ae-enabled .entry-content .ae-table-wrap.ae-table-stack tbody tr:last-child{ border-bottom:0; }"
                . " body.ae-enabled .entry-content .ae-table-wrap.ae-table-stack tbody td{ display:flex; justify-content:space-between; gap:12px; border:0 !important; padding:8px 12px !important; }"
                . " body.ae-enabled .entry-content .ae-table-wrap.ae-table-stack tbody td:before{ content:attr(data-label); font-weight:800; opacity:.82; }"
                . "}\n";
        }

        // FAQ
        if ($faq_enabled) {
            $inline .= "body.ae-enabled .entry-content .ae-faq{ margin:22px 0; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-faq-title{ margin:0 0 12px; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-faq-item{ border-top:1px solid var(--ae-faq-border) !important; padding:10px 0; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-faq-item:first-child{ border-top:0 !important; padding-top:0; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-faq-q{ cursor:pointer; font-weight:800; list-style:none; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-faq-q::-webkit-details-marker{ display:none; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-faq-q:after{ content:'+'; float:left; font-weight:900; color:var(--ae-faq-accent); }\n";
            $inline .= "body.ae-enabled .entry-content details[open] > .ae-faq-q:after{ content:'–'; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-faq-a{ padding-top:10px; opacity:.92; }\n";
            $inline .= "body.ae-enabled .entry-content .ae-faq-a p:last-child{ margin-bottom:0; }\n";
            $inline .= "body.ae-enabled.ae-faq-style-minimal .entry-content .ae-faq{ padding:0 !important; border:0 !important; background:transparent !important; }\n";
            $inline .= "body.ae-enabled.ae-faq-style-card .entry-content .ae-faq{ padding:16px !important; border:1px solid var(--ae-faq-border) !important; border-radius:18px !important; background:var(--ae-faq-bg) !important; border-inline-start:4px solid var(--ae-faq-accent) !important; }\n";
            $inline .= "body.ae-enabled.ae-faq-style-filled .entry-content .ae-faq{ padding:16px !important; border-radius:18px !important; background:rgba(0,0,0,.03) !important; border:1px solid rgba(0,0,0,.06) !important; }\n";
            $inline .= "body.ae-enabled.ae-faq-style-filled .entry-content .ae-faq-item{ border-top:1px dashed rgba(0,0,0,.14) !important; }\n";
        }


        // Broaden scope beyond .entry-content for themes that use different content wrappers.
        // NOTE: Do NOT include plain `article` here (too broad in some themes and can bleed into headers/featured media).
        $inline = str_replace(
            ' .entry-content',
            ' :where(main,#main,#main-content,.entry-content,.post-content,.post_content,.post-details,.content,.main-content,.wd-page-content,.main-page-wrapper,.wd-content-layout,.wd-single-content,.wd-entry-content,.single-post-content,.blog-post-content,.wpb_wrapper,.elementor-widget-container,.woocommerce-product-details__short-description)',
            $inline
        );

        wp_add_inline_style('kafash-ee-frontend', $inline);
    }
}

Kafash_Editorial_Enhancer_Lite::init();
