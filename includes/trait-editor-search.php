<?php
/**
 * Editor pickers and their existing AJAX and REST interfaces.
 */

if (!defined('ABSPATH')) {
    exit;
}

trait Kafash_Editorial_Enhancer_Lite_Editor_Search {
    public static function ajax_product_search(): void {
        self::ajax_search('product');
    }

    public static function ajax_post_search(): void {
        self::ajax_search('post');
    }

    private static function ajax_search(string $type): void {
        $nonce = isset($_GET['nonce']) && is_string($_GET['nonce'])
            ? sanitize_text_field(wp_unslash($_GET['nonce']))
            : '';
        if (!current_user_can('edit_posts') || !wp_verify_nonce($nonce, 'kafee_' . $type . '_search')) {
            wp_send_json_error(['message' => 'forbidden'], 403);
        }

        $term = isset($_GET['term']) && is_string($_GET['term'])
            ? sanitize_text_field(wp_unslash($_GET['term']))
            : '';
        $results = self::search_editor_items($type, $term);
        self::debug_log('[KafashEE] Search type=' . $type . ' results=' . count($results));
        wp_send_json_success($results);
    }

    public static function register_rest_routes(): void {
        foreach (['product', 'post'] as $type) {
            register_rest_route('kafash-ee/v1', '/' . $type . '-search', [
                'methods'             => WP_REST_Server::READABLE,
                'permission_callback' => static function () {
                    return current_user_can('edit_posts');
                },
                'args' => [
                    'term' => [
                        'required'          => true,
                        'type'              => 'string',
                        'maxLength'         => 160,
                        'validate_callback' => 'rest_validate_request_arg',
                        'sanitize_callback' => 'rest_sanitize_request_arg',
                    ],
                ],
                'callback' => [__CLASS__, 'rest_' . $type . '_search'],
            ]);
        }
    }

    public static function rest_product_search(WP_REST_Request $request) {
        return rest_ensure_response(self::search_editor_items('product', sanitize_text_field($request['term'])));
    }

    public static function rest_post_search(WP_REST_Request $request) {
        return rest_ensure_response(self::search_editor_items('post', sanitize_text_field($request['term'])));
    }

    private static function search_editor_items(string $type, string $term): array {
        $limit = 12;
        if ($term === '' || strlen($term) > 480) {
            return [];
        }
        if ($type === 'post') {
            return self::find_articles($term, $limit);
        }
        if (!self::woocommerce_ready()) {
            return [];
        }

        $results = [];
        foreach (self::find_product_ids($term, $limit) as $id) {
            $product = self::get_product_cached($id);
            if (!self::public_product($product)) {
                continue;
            }

            $name = $product->get_name();
            $sku = $product->get_sku();
            $label = $name . ' (#' . $id . ')';
            if ($sku !== '') {
                $label .= ' — SKU: ' . $sku;
            }
            $results[] = [
                'id'    => $id,
                'label' => $label,
                'value' => $label,
                'sku'   => $sku,
                'name'  => $name,
                'image' => esc_url_raw(wp_get_attachment_image_url($product->get_image_id(), 'thumbnail') ?: ''),
                'kind'  => $product->get_type(),
                'price' => $product->get_price() === '' ? '' : html_entity_decode(wp_strip_all_tags(wc_price(wc_get_price_to_display($product))), ENT_QUOTES, get_bloginfo('charset')),
                'stock' => $product->is_in_stock() ? __('In stock', 'kafash-editorial-enhancer-lite') : __('Out of stock', 'kafash-editorial-enhancer-lite'),
            ];
            if (count($results) >= $limit) {
                break;
            }
        }
        return $results;
    }

    private static function find_articles(string $term, int $limit): array {
        $query = new WP_Query([
            'post_type'           => ['post', 'page'],
            'post_status'         => 'publish',
            'has_password'        => false,
            'posts_per_page'      => $limit,
            's'                   => $term,
            'no_found_rows'       => true,
            'ignore_sticky_posts' => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ]);

        $posts = $query->posts;
        if (ctype_digit($term)) {
            array_unshift($posts, get_post((int)$term));
        }

        $results = [];
        foreach ($posts as $post) {
            if (!self::public_article($post) || isset($results[$post->ID])) {
                continue;
            }
            $title = get_the_title($post);
            if ($title === '') {
                /* translators: %d is the post ID. */
                $title = sprintf(__('Post #%d', 'kafash-editorial-enhancer-lite'), $post->ID);
            }
            $label = $title . ' (#' . $post->ID . ')';
            if ($post->post_type !== 'post') {
                $label .= ' — ' . $post->post_type;
            }
            $results[$post->ID] = [
                'id'    => $post->ID,
                'label' => $label,
                'value' => $label,
                'title' => $title,
                'type'  => $post->post_type,
            ];
            if (count($results) >= $limit) {
                break;
            }
        }
        return array_values($results);
    }

    private static function find_product_ids(string $term, int $limit = 12): array {
        $term = trim($term);
        if ($term === '') return [];

        $ids = [];

        // Search by title (WP native search, limited)
        $q1 = new \WP_Query([
            'post_type'           => 'product',
            'post_status'         => 'publish',
            'posts_per_page'      => $limit,
            's'                   => $term,
            'fields'              => 'ids',
            'no_found_rows'       => true,
            'ignore_sticky_posts' => true,
        ]);
        if (!empty($q1->posts)) {
            $ids = $q1->posts;
        }

        // 2) Search by SKU using WooCommerce helpers (avoids postmeta meta_query in our code).
        if (self::woocommerce_ready()) {
            // Exact match helper.
            if (function_exists('wc_get_product_id_by_sku')) {
                $exact = (int) wc_get_product_id_by_sku($term);
                if ($exact > 0) array_unshift($ids, $exact);
            }

            // Partial match helper (implementation depends on WC version; may use lookup tables).
            if (class_exists('WC_Data_Store')) {
                try {
                    $ds = \WC_Data_Store::load('product');
                    if (is_object($ds) && method_exists($ds, 'search_products')) {
                        $found = (array) $ds->search_products($term, '', true, false, $limit);
                        if (!empty($found)) {
                            $ids = array_merge($ids, array_map('intval', $found));
                        }
                    }
                } catch (\Throwable $e) {
                    // Keep the title, ID, and exact SKU results if the data store cannot search.
                }
            }
        }

        // 3) If numeric, allow direct ID hit.
        if (ctype_digit($term)) {
            array_unshift($ids, (int) $term);
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        return $ids;
    }
}
