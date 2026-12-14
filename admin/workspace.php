<?php
if (!defined('ABSPATH')) exit;
?>
<div class="wrap kafee-ui kafee-workspace" data-kafee-ui data-kafee-clear="<?php esc_attr_e('Clear', 'kafash-editorial-enhancer-lite'); ?>" data-kafee-default="<?php esc_attr_e('Plugin default', 'kafash-editorial-enhancer-lite'); ?>">
    <h1 class="screen-reader-text"><?php echo esc_html(self::BRAND); ?></h1>
    <header class="kafee-hero">
        <?php echo wp_kses(self::icon(), ['svg'=>['viewbox'=>true,'width'=>true,'height'=>true,'aria-hidden'=>true,'focusable'=>true],'rect'=>['width'=>true,'height'=>true,'rx'=>true,'fill'=>true],'path'=>['d'=>true,'fill'=>true,'stroke'=>true,'stroke-width'=>true,'stroke-linecap'=>true,'stroke-linejoin'=>true]]); ?>
        <div><h2 class="kafee-brand-title"><?php echo esc_html(self::BRAND); ?> <small><?php echo esc_html(Kafash_Editorial_Enhancer_Lite::VERSION); ?></small></h2>
        <p><?php esc_html_e('Manage the tools your editors use to structure articles.', 'kafash-editorial-enhancer-lite'); ?></p></div>
        <a class="button button-primary" href="<?php echo esc_url(self::url('help')); ?>"><?php esc_html_e('Quick start', 'kafash-editorial-enhancer-lite'); ?></a>
    </header>
    <nav class="kafee-nav" aria-label="<?php esc_attr_e('Workspace sections', 'kafash-editorial-enhancer-lite'); ?>">
        <?php foreach ($kafee_views as $kafee_item=>$kafee_label) : ?>
            <a href="<?php echo esc_url(self::url($kafee_item)); ?>" aria-current="<?php echo $kafee_item === $kafee_view ? 'page' : 'false'; ?>"><?php echo esc_html($kafee_label); ?></a>
        <?php endforeach; ?>
    </nav>
    <?php settings_errors(); ?>
    <?php if ($kafee_view === 'dashboard') : ?>
        <dl class="kafee-system-strip" aria-label="<?php esc_attr_e('System overview', 'kafash-editorial-enhancer-lite'); ?>">
            <?php foreach (self::system_status() as $kafee_label=>$kafee_value) : ?>
                <div><dt><?php echo esc_html($kafee_label); ?></dt><dd><bdi><?php echo esc_html($kafee_value); ?></bdi></dd></div>
            <?php endforeach; ?>
        </dl>
        <?php if (!get_user_meta(get_current_user_id(), 'kafee_intro_dismissed', true)) : ?>
        <aside class="kafee-card kafee-intro">
            <div><h2><?php esc_html_e('Start with an article', 'kafash-editorial-enhancer-lite'); ?></h2>
            <p><?php esc_html_e('Open a post, find Kafash Editorial Enhancer below the editor and enable the tools you need.', 'kafash-editorial-enhancer-lite'); ?></p>
            <a class="button" href="<?php echo esc_url(admin_url('post-new.php')); ?>"><?php esc_html_e('Create a post', 'kafash-editorial-enhancer-lite'); ?></a></div>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('kafee_dismiss_intro'); ?><input type="hidden" name="action" value="kafee_dismiss_intro">
                <button class="button" type="submit"><?php esc_html_e('Dismiss', 'kafash-editorial-enhancer-lite'); ?></button>
            </form>
        </aside>
        <?php endif; ?>
        <div class="kafee-grid kafee-dashboard-grid">
        <?php foreach ($kafee_modules as $kafee_key=>[$kafee_title,$kafee_description,$kafee_icon]) : ?>
            <article class="kafee-card">
                <span class="kafee-icon dashicons dashicons-<?php echo esc_attr($kafee_icon); ?>" aria-hidden="true"></span>
                <h2><?php echo esc_html($kafee_title); ?></h2><p><?php echo esc_html($kafee_description); ?></p>
                <p class="kafee-status" data-state="<?php echo !self::enabled($kafee_key) ? 'disabled' : ($kafee_key === 'product' && !defined('WC_VERSION') ? 'dependency' : 'available'); ?>"><?php echo !self::enabled($kafee_key) ? esc_html__('Disabled sitewide', 'kafash-editorial-enhancer-lite') : ($kafee_key === 'product' && !defined('WC_VERSION') ? esc_html__('Requires an active WooCommerce installation.', 'kafash-editorial-enhancer-lite') : esc_html__('Available', 'kafash-editorial-enhancer-lite')); ?></p>
                <a class="button" href="<?php echo esc_url(self::url('defaults') . '#' . $kafee_key); ?>"><?php esc_html_e('Settings', 'kafash-editorial-enhancer-lite'); ?></a>
            </article>
        <?php endforeach; ?>
            <article class="kafee-card kafee-library-card">
                <span class="kafee-icon dashicons dashicons-shortcode" aria-hidden="true"></span>
                <h2><?php esc_html_e('Shortcode library', 'kafash-editorial-enhancer-lite'); ?></h2>
                <p><?php esc_html_e('Copy a shortcode for your next article.', 'kafash-editorial-enhancer-lite'); ?></p>
                <a class="button" href="<?php echo esc_url(self::url('shortcodes')); ?>"><?php esc_html_e('Open shortcode library', 'kafash-editorial-enhancer-lite'); ?></a>
            </article>
        </div>
    <?php elseif ($kafee_view === 'modules') : ?>
        <p><?php esc_html_e('Disabling a module pauses its automatic output and its shortcodes across the site. Saved article settings are retained.', 'kafash-editorial-enhancer-lite'); ?></p>
        <form action="options.php" method="post">
            <?php settings_fields('kafee_workspace'); ?>
            <div class="kafee-grid">
            <?php foreach ($kafee_modules as $kafee_key=>[$kafee_title,$kafee_description,$kafee_icon]) : ?>
                <section class="kafee-card"><h2><?php echo esc_html($kafee_title); ?></h2><p><?php echo esc_html($kafee_description); ?></p>
                <?php if ($kafee_key === 'product') : ?>
                    <p><?php echo defined('WC_VERSION') ? esc_html__('WooCommerce is active.', 'kafash-editorial-enhancer-lite') : esc_html__('Requires an active WooCommerce installation.', 'kafash-editorial-enhancer-lite'); ?></p>
                <?php endif; ?>
                <input type="hidden" name="kafee_workspace[modules][<?php echo esc_attr($kafee_key); ?>]" value="0">
                <label class="kafee-switch"><input type="checkbox" role="switch" name="kafee_workspace[modules][<?php echo esc_attr($kafee_key); ?>]" value="1" <?php checked(self::enabled($kafee_key)); ?>> <?php esc_html_e('Available to editors', 'kafash-editorial-enhancer-lite'); ?></label></section>
            <?php endforeach; ?>
            </div><?php submit_button(); ?>
        </form>
    <?php elseif ($kafee_view === 'defaults') : ?>
        <p><a class="button" href="#typography"><?php esc_html_e('Typography Settings', 'kafash-editorial-enhancer-lite'); ?></a></p>
        <p><?php esc_html_e('Defaults prefill new articles. Existing articles use their saved values. In an article, Apply site defaults copies the configured values into its form for review before saving.', 'kafash-editorial-enhancer-lite'); ?></p>
        <form action="options.php" method="post">
        <?php settings_fields('kafee_workspace'); ?>
        <?php foreach (self::fields() as $kafee_group=>$kafee_fields) : ?>
            <details id="<?php echo esc_attr($kafee_group); ?>" class="kafee-card kafee-defaults" <?php if ($kafee_group === 'toc') echo 'open'; ?>><summary><?php echo esc_html($kafee_modules[$kafee_group][0]); ?></summary>
            <div class="kafee-fields kafee-default-fields">
            <?php foreach ($kafee_fields as $kafee_key=>$kafee_rule) :
                $kafee_name = 'kafee_workspace[defaults][' . $kafee_key . ']';
                $kafee_value = $kafee_settings['defaults'][$kafee_key] ?? '';
                $kafee_field_label = self::field_label($kafee_key);
            ?>
                <div class="kafee-default-field"><label for="kafee-default-<?php echo esc_attr($kafee_key); ?>"><?php echo esc_html($kafee_field_label); ?></label>
                <?php if (is_array($kafee_rule) && is_string($kafee_rule[0]) || $kafee_rule === 'bool') : ?>
                    <select id="kafee-default-<?php echo esc_attr($kafee_key); ?>" name="<?php echo esc_attr($kafee_name); ?>">
                        <option value=""><?php esc_html_e('Plugin default', 'kafash-editorial-enhancer-lite'); ?></option>
                        <?php foreach ($kafee_rule === 'bool' ? ['0','1'] : $kafee_rule as $kafee_choice) : ?>
                            <option value="<?php echo esc_attr($kafee_choice); ?>" <?php selected($kafee_value,$kafee_choice); ?>><?php echo esc_html($kafee_rule === 'bool' ? ($kafee_choice === '1' ? __('Yes','kafash-editorial-enhancer-lite') : __('No','kafash-editorial-enhancer-lite')) : self::choice_label($kafee_choice)); ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php else : ?>
                    <input id="kafee-default-<?php echo esc_attr($kafee_key); ?>" class="<?php echo $kafee_rule === 'color' ? 'kafee-default-color' : ''; ?>" type="<?php echo is_array($kafee_rule) ? 'number' : 'text'; ?>" name="<?php echo esc_attr($kafee_name); ?>" value="<?php echo esc_attr($kafee_value); ?>" placeholder="<?php esc_attr_e('Plugin default','kafash-editorial-enhancer-lite'); ?>" <?php if (is_array($kafee_rule)) : ?> min="<?php echo esc_attr((string)$kafee_rule[0]); ?>" max="<?php echo esc_attr((string)$kafee_rule[1]); ?>"<?php endif; ?>>
                <?php endif; ?>
                </div>
                <?php if ($kafee_key === 'quote_text') : ?>
                    <label class="kafee-switch"><input type="checkbox" name="kafee_workspace[empty_quote_text]" value="1" <?php checked(array_key_exists('quote_text', $kafee_settings['defaults'] ?? []) && $kafee_value === ''); ?>> <?php esc_html_e('Use an empty quote text color', 'kafash-editorial-enhancer-lite'); ?></label>
                <?php endif; ?>
            <?php endforeach; ?>
            </div></details>
        <?php endforeach; ?>
        <?php submit_button(); ?></form>
        <?php Kafash_EE_Typography::render_settings(); ?>
    <?php elseif ($kafee_view === 'shortcodes') : ?>
        <div class="kafee-grid">
        <?php foreach (['toc'=>'[kafee_toc]','faq'=>'[kafee_faq]','related'=>'[kafee_related]','product'=>'[kafee_product id="123"]'] as $kafee_key=>$kafee_shortcode) : ?>
            <section class="kafee-card" data-kafee-copy-area><h2><?php echo esc_html($kafee_modules[$kafee_key][0]); ?></h2><p><?php echo esc_html($kafee_modules[$kafee_key][1]); ?></p>
            <p><?php echo $kafee_key === 'product' ? esc_html__('Replace 123 with the product ID or use the sku parameter.', 'kafash-editorial-enhancer-lite') : esc_html__('Place this in a Shortcode block. Enable the matching module on the article first.', 'kafash-editorial-enhancer-lite'); ?></p>
            <div class="kafee-copy-row"><input dir="ltr" aria-label="<?php esc_attr_e('Shortcode', 'kafash-editorial-enhancer-lite'); ?>" readonly value="<?php echo esc_attr($kafee_shortcode); ?>" data-kafee-copy-value>
            <button type="button" class="button" data-kafee-copy><?php esc_html_e('Copy', 'kafash-editorial-enhancer-lite'); ?></button></div></section>
        <?php endforeach; ?>
        </div>
    <?php elseif ($kafee_view === 'diagnostics') : ?>
        <?php $kafee_diagnostics = self::diagnostic(); ?>
        <section class="kafee-card" data-kafee-copy-area><h2><?php esc_html_e('System overview', 'kafash-editorial-enhancer-lite'); ?></h2>
        <dl class="kafee-diagnostics"><?php foreach ($kafee_diagnostics as $kafee_label=>$kafee_value) : ?><dt><?php echo esc_html($kafee_label); ?></dt><dd><bdi><?php echo esc_html((string)$kafee_value); ?></bdi></dd><?php endforeach; ?></dl>
        <textarea readonly dir="ltr" aria-label="<?php esc_attr_e('System information', 'kafash-editorial-enhancer-lite'); ?>" data-kafee-copy-value><?php echo esc_textarea(implode("
", array_map(static function ($kafee_key,$kafee_value) { return "$kafee_key: $kafee_value"; }, array_keys($kafee_diagnostics), $kafee_diagnostics))); ?></textarea>
        <button type="button" class="button" data-kafee-copy><?php esc_html_e('Copy system information', 'kafash-editorial-enhancer-lite'); ?></button></section>
    <?php else : ?>
        <section class="kafee-card"><h2><?php esc_html_e('Quick start', 'kafash-editorial-enhancer-lite'); ?></h2>
        <ol><li><?php esc_html_e('Choose which modules are available to editors.', 'kafash-editorial-enhancer-lite'); ?></li>
        <li><?php esc_html_e('Set optional defaults for new articles.', 'kafash-editorial-enhancer-lite'); ?></li>
        <li><?php esc_html_e('Open a post, find Kafash Editorial Enhancer below the editor and enable the tools you need.', 'kafash-editorial-enhancer-lite'); ?></li></ol>
        <a class="button" href="<?php echo esc_url('https://wordpress.org/support/plugin/kafash-editorial-enhancer-lite/'); ?>"><?php esc_html_e('Support', 'kafash-editorial-enhancer-lite'); ?></a>
        <a class="button" href="<?php echo esc_url('https://wordpress.org/plugins/kafash-editorial-enhancer-lite/#developers'); ?>"><?php esc_html_e('Changelog', 'kafash-editorial-enhancer-lite'); ?></a></section>
    <?php endif; ?>
    <p role="status" data-kafee-copy-status data-copied="<?php esc_attr_e('Copied to clipboard.', 'kafash-editorial-enhancer-lite'); ?>" data-manual="<?php esc_attr_e('Text selected. Copy it using your keyboard.', 'kafash-editorial-enhancer-lite'); ?>"></p>
</div>
