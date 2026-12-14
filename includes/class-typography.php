<?php
if (!defined('ABSPATH')) exit;

final class Kafash_EE_Typography {
    private const FONT_STACK = '"Kafee Vazirmatn", system-ui, sans-serif';
    private const ADMIN_SCOPE = '.kafee-ui';
    private const FRONT_SCOPE = ':is(.ae-toc,.ae-faq,.ae-related,.ae-product-box)';
    private const FONT_VERSION = '33.003';

    private static function file(): string {
        return dirname(__DIR__) . '/kafash-editorial-enhancer-lite.php';
    }

    public static function font_css_url(): string {
        return add_query_arg('ver', self::FONT_VERSION, plugins_url('assets/typography.css', self::file()));
    }

    private static function family($value): string {
        if (!is_string($value) || strlen($value) > 160) return '';
        $value = trim($value);
        return preg_match('/\A[\p{L}\p{N}][\p{L}\p{N} _-]{0,63}\z/u', $value) === 1 ? $value : '';
    }

    public static function sanitize(array $submitted): array {
        $clean = [];
        foreach (['admin' => 'auto', 'frontend' => 'inherit'] as $context => $default) {
            $input = isset($submitted[$context]) && is_array($submitted[$context]) ? $submitted[$context] : [];
            $mode = $input['mode'] ?? $default;
            $allowed = ['inherit', 'vazirmatn', 'custom'];
            if ($context === 'admin') $allowed[] = 'auto';
            $mode = in_array($mode, $allowed, true) ? $mode : $default;
            $family = self::family($input['family'] ?? '');
            $clean[$context] = ['mode' => $mode === 'custom' && $family === '' ? $default : $mode, 'family' => $family];
        }
        return $clean;
    }

    public static function settings(): array {
        $stored = Kafash_EE_Workspace::configuration()['typography'] ?? [];
        return self::sanitize(is_array($stored) ? $stored : []);
    }

    public static function is_persian_or_arabic_admin(): bool {
        return preg_match('/\A(?:fa|ar)(?:[_-]|\z)/i', get_user_locale()) === 1;
    }

    private static function stack(array $selection): string {
        if ($selection['mode'] === 'vazirmatn') return self::FONT_STACK;
        if ($selection['mode'] === 'custom' && $selection['family'] !== '') {
            return '"' . $selection['family'] . '", system-ui, sans-serif';
        }
        return '';
    }

    private static function enqueue(string $handle, array $selection, string $rules): void {
        if (wp_style_is($handle, 'enqueued') || wp_style_is($handle, 'done')) return;
        $stack = self::stack($selection);
        if ($stack === '') return;
        $dependencies = [];
        if ($selection['mode'] === 'vazirmatn') {
            wp_register_style('kafee-vazirmatn', plugins_url('assets/typography.css', self::file()), [], self::FONT_VERSION);
            $dependencies[] = 'kafee-vazirmatn';
        }
        wp_register_style($handle, false, $dependencies, Kafash_EE_Workspace::ADMIN_STYLE_REVISION);
        wp_enqueue_style($handle);
        wp_add_inline_style($handle, str_replace('%stack%', $stack, $rules));
    }

    public static function admin(): void {
        $selection = self::settings()['admin'];
        if ($selection['mode'] === 'auto') {
            $selection['mode'] = self::is_persian_or_arabic_admin() ? 'vazirmatn' : 'inherit';
        }
        $scope = self::ADMIN_SCOPE;
        self::enqueue('kafee-admin-typography', $selection,
            $scope . '{--kafee-typography:%stack%;font-family:var(--kafee-typography)}' .
            $scope . ' :where(h1,h2,h3,h4,label,summary,.button:not(.wp-color-result),select,textarea,input:not([type=hidden],.wp-color-picker)):not(.dashicons){font-family:inherit}' .
            $scope . ' [data-kafee-type-preview] :where(h3,button,input){font-family:inherit}'
        );
    }

    public static function frontend(): void {
        if (is_admin()) return;
        $scope = self::FRONT_SCOPE;
        self::enqueue('kafee-frontend-typography', self::settings()['frontend'],
            $scope . '{--kafee-typography:%stack%;font-family:var(--kafee-typography)}' .
            $scope . ' :is(.ae-toc-title,.ae-toc-list a,.ae-faq-title,.ae-faq-q,.ae-faq-a,.ae-related-title,.ae-related-link,.ae-related-li a,.ae-related-item-title,.ae-related-excerpt,.ae-product-title,.ae-product-title a,.ae-product-link,.ae-product-badge,.ae-product-meta,.ae-product-btn){font-family:var(--kafee-typography)}'
        );
    }

    public static function render_settings(): void {
        $settings = self::settings();
        require dirname(__DIR__) . '/admin/typography.php';
    }
}
