<?php
if (!defined('ABSPATH')) exit;
?>
<section id="typography" class="kafee-card kafee-defaults" data-kafee-typography
    data-font-css="<?php echo esc_url(self::font_css_url()); ?>"
    data-auto-font="<?php echo self::is_persian_or_arabic_admin() ? 'vazirmatn' : 'inherit'; ?>">
    <h2><?php esc_html_e('Typography Settings', 'kafash-editorial-enhancer-lite'); ?></h2>
    <p><?php esc_html_e('Choose fonts independently for the plugin interface and its public components.', 'kafash-editorial-enhancer-lite'); ?></p>
    <form action="options.php" method="post">
        <?php settings_fields('kafee_workspace'); ?>
        <div class="kafee-fields">
            <?php foreach (['admin' => __('Admin Interface Typography', 'kafash-editorial-enhancer-lite'), 'frontend' => __('Frontend Typography', 'kafash-editorial-enhancer-lite')] as $kafee_context => $kafee_title) :
                $kafee_font = $settings[$kafee_context];
                $kafee_choices = $kafee_context === 'admin' ? ['auto' => __('Automatic — Recommended', 'kafash-editorial-enhancer-lite')] : [];
                $kafee_choices['inherit'] = $kafee_context === 'admin' ? __('Inherit WordPress Admin Font', 'kafash-editorial-enhancer-lite') : __('Inherit Theme Font — Default', 'kafash-editorial-enhancer-lite');
                $kafee_choices['vazirmatn'] = 'Vazirmatn';
                $kafee_choices['custom'] = __('Custom Existing Font', 'kafash-editorial-enhancer-lite');
                $kafee_name = 'kafee_workspace[typography][' . $kafee_context . ']';
                ?>
                <fieldset class="kafee-type-panel" data-kafee-type-context="<?php echo esc_attr($kafee_context); ?>">
                    <legend><?php echo esc_html($kafee_title); ?></legend>
                    <label>
                        <span><?php esc_html_e('Font mode', 'kafash-editorial-enhancer-lite'); ?></span>
                        <select name="<?php echo esc_attr($kafee_name . '[mode]'); ?>" data-kafee-type-mode>
                            <?php foreach ($kafee_choices as $kafee_mode => $kafee_label) : ?>
                                <option value="<?php echo esc_attr($kafee_mode); ?>" <?php selected($kafee_font['mode'], $kafee_mode); ?>><?php echo esc_html($kafee_label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <p><?php echo $kafee_context === 'admin' ? esc_html__('Automatic uses local Vazirmatn for Persian and Arabic admin users and the current admin font for other languages.', 'kafash-editorial-enhancer-lite') : esc_html__('Theme mode leaves typography to the surrounding page. Overrides affect only the plugin’s Table of Contents, FAQ, Related Posts and Product Box.', 'kafash-editorial-enhancer-lite'); ?></p>
                    <p><?php esc_html_e('Vazirmatn is bundled locally. Custom mode uses an existing font with a system fallback.', 'kafash-editorial-enhancer-lite'); ?></p>
                    <label data-kafee-type-custom>
                        <span><?php esc_html_e('Existing font family name', 'kafash-editorial-enhancer-lite'); ?></span>
                        <input type="text" name="<?php echo esc_attr($kafee_name . '[family]'); ?>" maxlength="64" dir="auto"
                            value="<?php echo esc_attr($kafee_font['family']); ?>" placeholder="Tahoma" data-kafee-type-family>
                    </label>
                    <div class="kafee-type-preview" data-kafee-type-preview aria-label="<?php esc_attr_e('Live typography preview', 'kafash-editorial-enhancer-lite'); ?>">
                        <h3><?php esc_html_e('Sample heading', 'kafash-editorial-enhancer-lite'); ?></h3>
                        <p lang="fa" dir="rtl">بهبود تجربه مطالعه محتوا و مدیریت حرفه‌ای مقالات</p>
                        <p lang="en" dir="ltr">Kafash Editorial Enhancer — Professional Content Experience</p>
                        <p><bdi lang="fa">۱۲۳۴۵۶۷۸۹۰</bdi> · <bdi lang="en">1234567890</bdi></p>
                        <span class="button"><?php esc_html_e('Sample button', 'kafash-editorial-enhancer-lite'); ?></span>
                        <input type="text" readonly value="<?php esc_attr_e('Sample input', 'kafash-editorial-enhancer-lite'); ?>" aria-label="<?php esc_attr_e('Sample input', 'kafash-editorial-enhancer-lite'); ?>">
                    </div>
                    <?php if ($kafee_context === 'frontend') : ?>
                        <p><?php esc_html_e('Inherit mode previews the admin context here. On the public page it follows the actual theme.', 'kafash-editorial-enhancer-lite'); ?></p>
                    <?php endif; ?>
                </fieldset>
            <?php endforeach; ?>
        </div>
        <?php submit_button(__('Save typography', 'kafash-editorial-enhancer-lite'), 'primary', 'kafee-save-typography'); ?>
    </form>
</section>
