<?php
if (!defined('ABSPATH')) exit;

final class Kafash_EE_Workspace {
    const OPTION = 'kafee_workspace';
    const CAP = 'manage_options';
    const BRAND = 'Kafash Editorial Enhancer';
    const MENU_LABEL = 'Kafash Enhancer';
    const ADMIN_STYLE_REVISION = '20261211.5';
    const ICON_READY = 'kafee_icon_intro_ready';
    const ICON_SEEN = 'kafee_icon_intro_seen';

    public static function init(): void {
        add_action('admin_menu', [__CLASS__, 'menu']);
        add_action('admin_init', [__CLASS__, 'settings']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'assets']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'menu_icon_assets']);
        add_action('admin_post_kafee_dismiss_intro', [__CLASS__, 'dismiss']);
        add_filter('plugin_action_links_' . plugin_basename(dirname(__DIR__) . '/kafash-editorial-enhancer-lite.php'), [__CLASS__, 'links']);
    }

    public static function modules(): array {
        return [
            'toc' => [__('Table of Contents', 'kafash-editorial-enhancer-lite'), __('Let readers jump to important sections.', 'kafash-editorial-enhancer-lite'), 'list-view'],
            'faq' => [__('FAQ', 'kafash-editorial-enhancer-lite'), __('Collect common questions and publish clear answers.', 'kafash-editorial-enhancer-lite'), 'editor-help'],
            'related' => [__('Recommended articles', 'kafash-editorial-enhancer-lite'), __('Curate relevant next reads.', 'kafash-editorial-enhancer-lite'), 'admin-links'],
            'tables' => [__('Tables', 'kafash-editorial-enhancer-lite'), __('Keep data readable on narrow screens.', 'kafash-editorial-enhancer-lite'), 'editor-table'],
            'product' => [__('Product box', 'kafash-editorial-enhancer-lite'), __('Feature a WooCommerce product in an article.', 'kafash-editorial-enhancer-lite'), 'cart'],
            'quote' => [__('Quote & pullquote', 'kafash-editorial-enhancer-lite'), __('Give notable passages a consistent style.', 'kafash-editorial-enhancer-lite'), 'format-quote'],
            'heading' => [__('Heading styling', 'kafash-editorial-enhancer-lite'), __('Set a consistent accent for article headings.', 'kafash-editorial-enhancer-lite'), 'editor-textcolor'],
        ];
    }

    public static function configuration(): array {
        $value = get_option(self::OPTION, []);
        return is_array($value) ? $value : [];
    }

    public static function enabled(string $module): bool {
        return (self::configuration()['modules'][$module] ?? '1') === '1';
    }

    public static function fields(): array {
        // Field names match the existing article meta contract. Options are deliberately allowlisted.
        return [
            'toc' => ['toc_title'=>'text','toc_levels'=>['h2','h2,h3','h2,h3,h4'],'toc_min'=>[2,20],'toc_pos'=>['top','after_first_p','before_first_h2','manual'],'toc_style'=>['card','minimal'],'toc_collapse'=>'bool'],
            'faq' => ['faq_title'=>'text','faq_style'=>['minimal','card','filled'],'faq_bg'=>'color','faq_accent'=>'color','faq_border'=>'color','faq_auto'=>'bool','faq_schema'=>'bool'],
            'related' => ['related_title'=>'text','related_style'=>['cards','minimal'],'related_cols'=>[2,4],'related_pos'=>['after_first_p','before_first_h2','end','manual'],'related_show_excerpt'=>'bool','related_auto'=>'bool'],
            'tables' => ['tables_style'=>['minimal','zebra'],'tables_mobile'=>['auto','scroll','stack']],
            'product' => ['p_style'=>['card','split','minimal'],'p_bg'=>'color','p_border'=>'color','p_accent'=>'color','p_btn_bg'=>'color','p_btn_text'=>'color','p_radius'=>[8,28],'p_shadow'=>[0,3],'p_show_price'=>'bool','p_show_rating'=>'bool','p_btn_style'=>['solid','outline']],
            'quote' => ['quote_preset'=>['minimal','accent','soft'],'quote_mode'=>['solid','gradient'],'quote_bg1'=>'color','quote_bg2'=>'color','quote_grad_dir'=>['to-r','to-l','to-b','to-t'],'quote_accent'=>'color','quote_text'=>'color'],
            'heading' => ['h2_color'=>'color'],
        ];
    }

    public static function field_label(string $key): string {
        return [
            'toc_title'=>__('TOC title', 'kafash-editorial-enhancer-lite'),
            'toc_levels'=>__('Include headings', 'kafash-editorial-enhancer-lite'),
            'toc_min'=>__('Minimum headings', 'kafash-editorial-enhancer-lite'),
            'toc_pos'=>__('Position', 'kafash-editorial-enhancer-lite'),
            'toc_style'=>__('TOC style', 'kafash-editorial-enhancer-lite'),
            'toc_collapse'=>__('Collapsible', 'kafash-editorial-enhancer-lite'),
            'faq_title'=>__('FAQ title', 'kafash-editorial-enhancer-lite'),
            'faq_style'=>__('FAQ style', 'kafash-editorial-enhancer-lite'),
            'faq_bg'=>__('FAQ background', 'kafash-editorial-enhancer-lite'),
            'faq_accent'=>__('FAQ accent', 'kafash-editorial-enhancer-lite'),
            'faq_border'=>__('FAQ border', 'kafash-editorial-enhancer-lite'),
            'faq_auto'=>__('Insert automatically', 'kafash-editorial-enhancer-lite'),
            'faq_schema'=>__('Output FAQ schema (JSON-LD)', 'kafash-editorial-enhancer-lite'),
            'related_title'=>__('Title', 'kafash-editorial-enhancer-lite'),
            'related_style'=>__('Style', 'kafash-editorial-enhancer-lite'),
            'related_cols'=>__('Columns (cards)', 'kafash-editorial-enhancer-lite'),
            'related_pos'=>__('Position', 'kafash-editorial-enhancer-lite'),
            'related_show_excerpt'=>__('Show excerpt (cards)', 'kafash-editorial-enhancer-lite'),
            'related_auto'=>__('Insert automatically', 'kafash-editorial-enhancer-lite'),
            'tables_style'=>__('Table style', 'kafash-editorial-enhancer-lite'),
            'tables_mobile'=>__('Mobile behavior', 'kafash-editorial-enhancer-lite'),
            'p_style'=>__('Default style', 'kafash-editorial-enhancer-lite'),
            'p_bg'=>__('Background', 'kafash-editorial-enhancer-lite'),
            'p_border'=>__('Border', 'kafash-editorial-enhancer-lite'),
            'p_accent'=>__('Accent', 'kafash-editorial-enhancer-lite'),
            'p_btn_bg'=>__('Button background', 'kafash-editorial-enhancer-lite'),
            'p_btn_text'=>__('Button text', 'kafash-editorial-enhancer-lite'),
            'p_radius'=>__('Radius (px)', 'kafash-editorial-enhancer-lite'),
            'p_shadow'=>__('Shadow', 'kafash-editorial-enhancer-lite'),
            'p_show_price'=>__('Show price', 'kafash-editorial-enhancer-lite'),
            'p_show_rating'=>__('Show rating', 'kafash-editorial-enhancer-lite'),
            'p_btn_style'=>__('Button style', 'kafash-editorial-enhancer-lite'),
            'quote_preset'=>__('Preset', 'kafash-editorial-enhancer-lite'),
            'quote_mode'=>__('Background type', 'kafash-editorial-enhancer-lite'),
            'quote_bg1'=>__('Background color', 'kafash-editorial-enhancer-lite'),
            'quote_bg2'=>__('Gradient second color', 'kafash-editorial-enhancer-lite'),
            'quote_grad_dir'=>__('Gradient direction', 'kafash-editorial-enhancer-lite'),
            'quote_accent'=>__('Accent color', 'kafash-editorial-enhancer-lite'),
            'quote_text'=>__('Text color (optional)', 'kafash-editorial-enhancer-lite'),
            'h2_color'=>__('H2 color', 'kafash-editorial-enhancer-lite'),
        ][$key] ?? $key;
    }

    public static function choice_label(string $key): string {
        return [
            'after_first_p'=>__('After first paragraph', 'kafash-editorial-enhancer-lite'),
            'before_first_h2'=>__('Before first H2', 'kafash-editorial-enhancer-lite'),
            'top'=>__('Top of content', 'kafash-editorial-enhancer-lite'),
            'end'=>__('End of content', 'kafash-editorial-enhancer-lite'),
            'manual'=>__('Manual', 'kafash-editorial-enhancer-lite'),
            'minimal'=>__('Minimal', 'kafash-editorial-enhancer-lite'),
            'zebra'=>__('Zebra (stronger grid)', 'kafash-editorial-enhancer-lite'),
            'stack'=>__('Stack rows', 'kafash-editorial-enhancer-lite'),
            'scroll'=>__('Horizontal scroll', 'kafash-editorial-enhancer-lite'),
            'auto'=>__('Auto', 'kafash-editorial-enhancer-lite'),
            'solid'=>__('Solid', 'kafash-editorial-enhancer-lite'),
            'outline'=>__('Outline', 'kafash-editorial-enhancer-lite'),
            'card'=>__('Card', 'kafash-editorial-enhancer-lite'),
            'cards'=>__('Cards', 'kafash-editorial-enhancer-lite'),
            'split'=>__('Split', 'kafash-editorial-enhancer-lite'),
            'filled'=>__('Filled', 'kafash-editorial-enhancer-lite'),
            'accent'=>__('Accent', 'kafash-editorial-enhancer-lite'),
            'soft'=>__('Soft', 'kafash-editorial-enhancer-lite'),
            'gradient'=>__('Gradient', 'kafash-editorial-enhancer-lite'),
            'to-r'=>__('Left → Right', 'kafash-editorial-enhancer-lite'),
            'to-l'=>__('Right → Left', 'kafash-editorial-enhancer-lite'),
            'to-b'=>__('Top → Bottom', 'kafash-editorial-enhancer-lite'),
            'to-t'=>__('Bottom → Top', 'kafash-editorial-enhancer-lite'),
            'h2'=>__('H2 only', 'kafash-editorial-enhancer-lite'),
            'h2,h3'=>__('H2 + H3', 'kafash-editorial-enhancer-lite'),
            'h2,h3,h4'=>__('H2 + H3 + H4', 'kafash-editorial-enhancer-lite'),
        ][$key] ?? $key;
    }

    public static function settings(): void {
        register_setting('kafee_workspace', self::OPTION, ['type'=>'array','sanitize_callback'=>[__CLASS__,'sanitize']]);
    }

    public static function sanitize($submitted): array {
        $saved = self::configuration();
        if (!is_array($submitted)) return $saved;
        $saved['version'] = 1;
        if (isset($submitted['modules']) && is_array($submitted['modules'])) {
            foreach (array_keys(self::fields()) as $key) {
                $saved['modules'][$key] = ($submitted['modules'][$key] ?? null) === '1' ? '1' : '0';
            }
        }
        if (isset($submitted['typography']) && is_array($submitted['typography'])) {
            $saved['typography'] = Kafash_EE_Typography::sanitize($submitted['typography']);
        }
        if (isset($submitted['defaults']) && is_array($submitted['defaults'])) {
            $saved['defaults'] = [];
            foreach (self::fields() as $fields) {
                foreach ($fields as $key=>$rule) {
                    $value = $submitted['defaults'][$key] ?? '';
                    if ($key === 'quote_text' && $value === '' && ($submitted['empty_quote_text'] ?? '') === '1') {
                        $saved['defaults'][$key] = '';
                    }
                    if (!is_string($value) || $value === '') continue;
                    if ($rule === 'text') $value = sanitize_text_field($value);
                    elseif ($rule === 'color') $value = sanitize_hex_color($value);
                    elseif ($rule === 'bool') $value = in_array($value, ['0','1'], true) ? $value : null;
                    elseif (is_int($rule[0])) $value = ctype_digit($value) && (int)$value >= $rule[0] && (int)$value <= $rule[1] ? $value : null;
                    elseif (!in_array($value, $rule, true)) $value = null;
                    if (is_string($value) && $value !== '') $saved['defaults'][$key] = $value;
                }
            }
        }
        return $saved;
    }

    public static function url(string $view = 'dashboard'): string {
        return add_query_arg(['page'=>'kafee-workspace','view'=>$view], admin_url('admin.php'));
    }

    public static function links(array $links): array {
        if (current_user_can(self::CAP)) {
            array_unshift($links, '<a href="' . esc_url(self::url()) . '">' . esc_html__('Settings', 'kafash-editorial-enhancer-lite') . '</a>');
        }
        $links[] = '<a href="' . esc_url('https://wordpress.org/plugins/kafash-editorial-enhancer-lite/#description') . '">' . esc_html__('Documentation', 'kafash-editorial-enhancer-lite') . '</a>';
        return $links;
    }

    public static function icon(): string {
        return '<svg viewBox="0 0 32 32" width="32" height="32" aria-hidden="true" focusable="false"><rect width="32" height="32" rx="8" fill="#5659bc"/><path d="M9 6h10l4 4v16H9z M18 6v5h5 M13 14v8m5-8-4 4 4 4" fill="none" stroke="#fff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    }

    public static function menu(): void {
        $title = self::MENU_LABEL;
        $icon = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20"><path fill="#fff" fill-rule="evenodd" d="M4 1.5h8l4 4v13H4zm2 2v13h8V7h-3V3.5zm6.4.3v1.7h1.7zM7 7.5h1.5v3.2l2.7-3.2h1.8l-3 3.6 3.1 3.8h-1.9l-2.7-3.4v3.4H7z"/></svg>';
        add_menu_page($title, $title, self::CAP, 'kafee-workspace', [__CLASS__,'page'], 'data:image/svg+xml;base64,' . base64_encode($icon));
    }

    public static function activate(): void {
        if (get_option(self::OPTION, null) === null) {
            add_option(self::ICON_READY, '1', '', false);
        }
    }

    public static function menu_icon_assets(string $hook): void {
        if (!current_user_can(self::CAP)) return;
        $version = Kafash_Editorial_Enhancer_Lite::VERSION;
        $file = dirname(__DIR__) . '/kafash-editorial-enhancer-lite.php';
        $asset = 'assets/admin-menu.css';
        wp_enqueue_style('kafee-admin-menu', plugins_url($asset, $file), [], $version . '.' . filemtime(dirname($file) . '/' . $asset));
        if (get_option(self::ICON_READY, '0') !== '1' || get_user_option(self::ICON_SEEN)) return;

        if (update_user_option(get_current_user_id(), self::ICON_SEEN, '1') && $hook !== 'toplevel_page_kafee-workspace') {
            wp_add_inline_style('kafee-admin-menu', '@media (prefers-reduced-motion:no-preference){#toplevel_page_kafee-workspace > a .wp-menu-image{animation:kafee-menu-intro .66s ease-in-out 2}}');
        }
    }

    public static function assets(string $hook): void {
        if ($hook !== 'toplevel_page_kafee-workspace') return;
        $file = dirname(__DIR__) . '/kafash-editorial-enhancer-lite.php';
        $version = Kafash_Editorial_Enhancer_Lite::VERSION;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only asset selection.
        $view = isset($_GET['view']) && is_string($_GET['view']) ? sanitize_key(wp_unslash($_GET['view'])) : '';
        $color = $view === 'defaults';
        Kafash_EE_Typography::admin();
        if ($color) {
            wp_enqueue_script('kafee-color-controls', plugins_url('assets/color-controls.js', $file), [], $version . '.' . self::ADMIN_STYLE_REVISION, true);
        }
        wp_enqueue_style('kafee-workspace', plugins_url('assets/admin.css', $file), [], $version . '.' . self::ADMIN_STYLE_REVISION);
        wp_enqueue_script('kafee-workspace', plugins_url('assets/workspace.js', $file), $color ? ['kafee-color-controls'] : [], $version . '.' . self::ADMIN_STYLE_REVISION, true);
    }

    public static function dismiss(): void {
        if (!current_user_can(self::CAP)) wp_die(esc_html__('Access denied.', 'kafash-editorial-enhancer-lite'), '', ['response'=>403]);
        check_admin_referer('kafee_dismiss_intro');
        update_user_meta(get_current_user_id(), 'kafee_intro_dismissed', '1');
        wp_safe_redirect(self::url());
        exit;
    }

    public static function page(): void {
        if (!current_user_can(self::CAP)) return;
        $kafee_views = [
            'dashboard'=>__('Dashboard','kafash-editorial-enhancer-lite'),
            'modules'=>__('Modules','kafash-editorial-enhancer-lite'),
            'defaults'=>__('Default settings','kafash-editorial-enhancer-lite'),
            'shortcodes'=>__('Shortcode library','kafash-editorial-enhancer-lite'),
            'diagnostics'=>__('Tools & diagnostics','kafash-editorial-enhancer-lite'),
            'help'=>__('Help & documentation','kafash-editorial-enhancer-lite'),
        ];
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selection.
        $kafee_view = isset($_GET['view']) && is_string($_GET['view']) ? sanitize_key(wp_unslash($_GET['view'])) : 'dashboard';
        if (!isset($kafee_views[$kafee_view])) $kafee_view = 'dashboard';
        $kafee_modules = self::modules();
        $kafee_settings = self::configuration();
        require dirname(__DIR__) . '/admin/workspace.php';
    }

    public static function system_status(): array {
        global $wp_version;
        return [
            __('WordPress', 'kafash-editorial-enhancer-lite')=>$wp_version,
            __('PHP', 'kafash-editorial-enhancer-lite')=>PHP_VERSION,
            __('WooCommerce', 'kafash-editorial-enhancer-lite')=>defined('WC_VERSION') ? WC_VERSION : __('Not active', 'kafash-editorial-enhancer-lite'),
            __('DOM', 'kafash-editorial-enhancer-lite')=>class_exists('DOMDocument') ? __('Available', 'kafash-editorial-enhancer-lite') : __('Unavailable', 'kafash-editorial-enhancer-lite'),
        ];
    }

    public static function diagnostic(): array {
        $theme = wp_get_theme();
        return [
            __('Plugin', 'kafash-editorial-enhancer-lite')=>Kafash_Editorial_Enhancer_Lite::VERSION,
        ] + self::system_status() + [
            __('Editor', 'kafash-editorial-enhancer-lite')=>use_block_editor_for_post_type('post') ? __('Block editor', 'kafash-editorial-enhancer-lite') : __('Classic editor', 'kafash-editorial-enhancer-lite'),
            __('Site locale', 'kafash-editorial-enhancer-lite')=>get_locale(), __('User locale', 'kafash-editorial-enhancer-lite')=>get_user_locale(), __('Theme', 'kafash-editorial-enhancer-lite')=>$theme->get('Name'),
            __('REST URL configured', 'kafash-editorial-enhancer-lite')=>rest_url() ? '✓' : '—',
            __('SEO', 'kafash-editorial-enhancer-lite')=>implode(', ', array_filter([defined('WPSEO_VERSION') ? 'Yoast' : '', defined('RANK_MATH_VERSION') ? 'Rank Math' : '', defined('AIOSEO_VERSION') ? 'AIOSEO' : '', defined('SEOPRESS_VERSION') ? 'SEOPress' : ''])) ?: '—',
            __('Persian catalog', 'kafash-editorial-enhancer-lite')=>is_readable(dirname(__DIR__) . '/languages/kafash-editorial-enhancer-lite-fa_IR.mo') ? '✓' : '—',
            __('Editor assets', 'kafash-editorial-enhancer-lite')=>is_readable(dirname(__DIR__) . '/assets/admin.js') && is_readable(dirname(__DIR__) . '/assets/admin.css') ? '✓' : '—',
        ];
    }
}
