<?php
/**
 * Plugin Name: Кастомный хедер и футер
 * Description: Редактирование общей шапки и подвала сайта, использование меню WordPress и автоматическая интеграция в шаблон темы.
 * Version: 1.0.7
 * Author: khilinski.com
 * Text Domain: orchestra-global-header-footer
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Orchestra_Global_Header_Footer {
    const VERSION = '1.0.7';
    const OPTION = 'orch_global_header_footer';
    const PAGE = 'orch-global-header-footer';

    private static $settings = null;
    private static $prepared_header = '';
    private static $prepared_footer = '';

    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'admin_menu'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'admin_assets'));
        add_action('admin_post_orch_hf_save', array(__CLASS__, 'save_settings'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'frontend_assets'));
        add_action('template_redirect', array(__CLASS__, 'start_output_buffer'), 0);
    }

    public static function defaults() {
        $asset = plugin_dir_url(__FILE__) . 'assets/img/';
        return array(
            'global' => array(
                'enabled' => 0,
                'header_selector' => '',
                'footer_selector' => '',
            ),
            'header' => array(
                'show_gov' => 1,
                'gov_flag' => $asset . 'flag.jpg',
                'gov_gerb' => $asset . 'gerb.png',
                'gov_year' => $asset . 'god-zhenscheny.png',
                'logo' => $asset . 'logo.svg',
                'brand_lines' => "Заслуженный коллектив\n«Национальный академический\nконцертный оркестр Беларуси\nимени М.Я.Финберга»",
                'menu_id' => 0,
                'contact_text' => 'Связаться',
                'contact_url' => 'https://orchestra.by/kontakty/',
                'show_a11y' => 1,
                'show_language' => 1,
                'show_social' => 1,
                'language_mode' => 'auto',
                'language_shortcode' => '',
            ),
            'socials' => array(
                'instagram' => array('url' => 'https://www.instagram.com/orchestra.by/'),
                'facebook'  => array('url' => 'https://www.facebook.com/orchestra.by/'),
                'youtube'   => array('url' => 'https://youtube.com/channel/UCNOkDOYyFF0W8J9kOMLjd3w'),
                'tiktok'    => array('url' => 'https://www.tiktok.com/@orchestra.by'),
                'rutube'    => array('url' => 'https://rutube.ru/channel/58368752/'),
            ),
            'footer' => array(
                'logo' => $asset . 'logo.svg',
                'name' => "Государственное учреждение\n«Заслуженный коллектив Республики Беларусь Национальный академический оркестр симфонической и эстрадной музыки Республики Беларусь имени М.Я.Финберга»",
                'registration' => 'Свидетельство о Государственной регистрации №100618612 от 2 сентября 2022 г. выдано Минским городским исполнительным комитетом',
                'menu_id' => 0,
                'address' => '220005, г. Минск, пр. Независимости, 37, помещение 4Н',
                'email' => 'mail@orchestra.by',
                'phone' => '+375 (17) 354 74 40',
                'phone_note' => 'в рабочие дни с 8:40 до 16:00',
                'show_social' => 1,
                'show_a11y' => 1,
                'show_language' => 1,
                'copyright' => '© 2022',
                'developer_text' => 'Разработка сайтов ВТОП3',
                'developer_url' => 'https://vtop3.by/',
                'partners' => array(
                    0 => array('title' => 'Официальный интернет-портал Президента Республики Беларусь', 'url' => 'https://president.gov.by/ru', 'image' => $asset . 'gerb.png'),
                    1 => array('title' => 'Министерство культуры Республики Беларусь', 'url' => 'https://www.kultura.by/ru/', 'image' => $asset . 'min-kult-rb.png'),
                    2 => array('title' => 'Портал рейтинговой оценки', 'url' => 'https://www.качество-услуг.бел/', 'image' => $asset . 'kachestvo-uslug.png'),
                ),
            ),
        );
    }

    public static function get_settings() {
        if (self::$settings !== null) {
            return self::$settings;
        }
        $saved = get_option(self::OPTION, array());
        if (!is_array($saved)) {
            $saved = array();
        }
        self::$settings = array_replace_recursive(self::defaults(), $saved);
        return self::$settings;
    }

    public static function admin_menu() {
        add_menu_page(
            'Кастомный хедер и футер',
            'Кастомный хедер и футер',
            'manage_options',
            self::PAGE,
            array(__CLASS__, 'render_admin_page'),
            'dashicons-editor-insertmore',
            61
        );
    }

    public static function admin_assets($hook) {
        if ($hook !== 'toplevel_page_' . self::PAGE) {
            return;
        }
        wp_enqueue_media();
        wp_enqueue_style('orch-hf-admin', plugin_dir_url(__FILE__) . 'assets/admin.css', array(), self::VERSION);
        wp_enqueue_script('orch-hf-admin', plugin_dir_url(__FILE__) . 'assets/admin.js', array('jquery'), self::VERSION, true);
    }

    private static function field_name($group, $key) {
        return 'orch_hf[' . $group . '][' . $key . ']';
    }

    private static function text_field($settings, $group, $key, $label, $type = 'text', $description = '') {
        $value = isset($settings[$group][$key]) ? $settings[$group][$key] : '';
        echo '<div class="orch-field">';
        echo '<label for="orch-' . esc_attr($group . '-' . $key) . '">' . esc_html($label) . '</label>';
        printf(
            '<input class="regular-text" type="%1$s" id="orch-%2$s" name="%3$s" value="%4$s">',
            esc_attr($type),
            esc_attr($group . '-' . $key),
            esc_attr(self::field_name($group, $key)),
            esc_attr($value)
        );
        if ($description) {
            echo '<p class="description">' . esc_html($description) . '</p>';
        }
        echo '</div>';
    }

    private static function textarea_field($settings, $group, $key, $label, $description = '', $rows = 4) {
        $value = isset($settings[$group][$key]) ? $settings[$group][$key] : '';
        echo '<div class="orch-field">';
        echo '<label for="orch-' . esc_attr($group . '-' . $key) . '">' . esc_html($label) . '</label>';
        printf(
            '<textarea class="large-text" rows="%1$d" id="orch-%2$s" name="%3$s">%4$s</textarea>',
            absint($rows),
            esc_attr($group . '-' . $key),
            esc_attr(self::field_name($group, $key)),
            esc_textarea($value)
        );
        if ($description) {
            echo '<p class="description">' . esc_html($description) . '</p>';
        }
        echo '</div>';
    }

    private static function checkbox_field($settings, $group, $key, $label, $description = '') {
        $checked = !empty($settings[$group][$key]);
        echo '<div class="orch-field orch-field-checkbox">';
        printf(
            '<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label>',
            esc_attr(self::field_name($group, $key)),
            checked($checked, true, false),
            esc_html($label)
        );
        if ($description) {
            echo '<p class="description">' . esc_html($description) . '</p>';
        }
        echo '</div>';
    }

    private static function image_field($settings, $group, $key, $label) {
        $value = isset($settings[$group][$key]) ? $settings[$group][$key] : '';
        $id = 'orch-' . $group . '-' . $key;
        echo '<div class="orch-field orch-image-field">';
        echo '<label for="' . esc_attr($id) . '">' . esc_html($label) . '</label>';
        echo '<div class="orch-image-control">';
        printf('<input class="regular-text orch-image-url" type="url" id="%1$s" name="%2$s" value="%3$s">', esc_attr($id), esc_attr(self::field_name($group, $key)), esc_attr($value));
        echo '<button type="button" class="button orch-select-image">Выбрать изображение</button>';
        echo '<button type="button" class="button orch-remove-image">Убрать</button>';
        echo '</div>';
        if ($value) {
            echo '<img class="orch-image-preview" src="' . esc_url($value) . '" alt="">';
        } else {
            echo '<img class="orch-image-preview" src="" alt="" hidden>';
        }
        echo '</div>';
    }

    private static function menu_select($settings, $group, $key, $label, $description = '') {
        $menus = wp_get_nav_menus();
        $selected = isset($settings[$group][$key]) ? absint($settings[$group][$key]) : 0;
        echo '<div class="orch-field">';
        echo '<label for="orch-' . esc_attr($group . '-' . $key) . '">' . esc_html($label) . '</label>';
        echo '<select id="orch-' . esc_attr($group . '-' . $key) . '" name="' . esc_attr(self::field_name($group, $key)) . '">';
        echo '<option value="0">Автоматически — меню, назначенное в теме</option>';
        foreach ($menus as $menu) {
            printf('<option value="%1$d" %2$s>%3$s</option>', absint($menu->term_id), selected($selected, absint($menu->term_id), false), esc_html($menu->name));
        }
        echo '</select>';
        if ($description) {
            echo '<p class="description">' . esc_html($description) . '</p>';
        }
        if (empty($menus)) {
            echo '<p class="description">Меню пока не созданы. Сначала создайте их в разделе «Внешний вид → Меню».</p>';
        }
        echo '</div>';
    }

    public static function render_admin_page() {
        if (!current_user_can('manage_options')) {
            wp_die('Недостаточно прав для доступа к этой странице.');
        }
        $s = self::get_settings();
        $notice = isset($_GET['orch_notice']) ? sanitize_key(wp_unslash($_GET['orch_notice'])) : '';
        ?>
        <div class="wrap orch-admin-wrap">
            <h1>Кастомный хедер и футер</h1>
            <p class="orch-intro">Настройте шапку и подвал один раз — плагин заменит ими соответствующие области сайта. Сторонние конструкторы и плагины не нужны.</p>
            <?php if ($notice === 'saved') : ?>
                <div class="notice notice-success is-dismissible"><p>Настройки сохранены.</p></div>
            <?php elseif ($notice === 'applied') : ?>
                <div class="notice notice-success is-dismissible"><p><strong>Режим включён.</strong> Плагин будет заменять найденные контейнеры шапки и подвала на страницах сайта. Проверьте главную и внутреннюю страницу; при необходимости задайте селекторы темы выше.</p></div>
            <?php endif; ?>

            <div class="orch-status <?php echo !empty($s['global']['enabled']) ? 'is-on' : 'is-off'; ?>">
                <span class="orch-status-dot"></span>
                <?php echo !empty($s['global']['enabled']) ? 'Кастомные шапка и подвал включены' : 'Кастомные шапка и подвал пока не применены'; ?>
            </div>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="orch-admin-form">
                <input type="hidden" name="action" value="orch_hf_save">
                <?php wp_nonce_field('orch_hf_save_action', 'orch_hf_nonce'); ?>

                <section class="orch-admin-card">
                    <h2>1. Общие настройки и подключение</h2>
                    <p>Плагин ищет стандартные HTML-элементы шапки и подвала темы. Обычно достаточно оставить поля ниже пустыми.</p>
                    <div class="orch-grid-2">
                        <?php self::text_field($s, 'global', 'header_selector', 'Селектор шапки темы', 'text', 'Необязательно. Если у темы вместо тега <header> используется блок, укажите, например: #masthead или .site-header.'); ?>
                        <?php self::text_field($s, 'global', 'footer_selector', 'Селектор подвала темы', 'text', 'Необязательно. Например: #colophon или .site-footer. Поддерживается один тег, один #ID или один .класс.'); ?>
                    </div>
                    <div class="orch-info-box"><strong>Как работает применение:</strong> плагин сохраняет содержимое ваших страниц и заменяет только найденные контейнеры шапки и подвала. Если тема использует нестандартные контейнеры, укажите их селекторы в этих полях. После включения проверьте главную и внутреннюю страницу; при использовании кеширования очистите кеш сайта.</div>
                </section>

                <section class="orch-admin-card">
                    <h2>2. Шапка сайта</h2>
                    <?php self::checkbox_field($s, 'header', 'show_gov', 'Показывать изображения в верхней панели'); ?>
                    <div class="orch-grid-3">
                        <?php self::image_field($s, 'header', 'gov_flag', 'Флаг'); ?>
                        <?php self::image_field($s, 'header', 'gov_gerb', 'Герб'); ?>
                        <?php self::image_field($s, 'header', 'gov_year', 'Тематическое изображение'); ?>
                    </div>
                    <?php self::image_field($s, 'header', 'logo', 'Логотип'); ?>
                    <?php self::textarea_field($s, 'header', 'brand_lines', 'Название рядом с логотипом', 'Каждая строка будет показана с новой строки.', 4); ?>
                    <?php self::menu_select($s, 'header', 'menu_id', 'Меню шапки', 'Выберите меню из «Внешний вид → Меню». Если оставить автоматический режим, будет использовано меню, назначенное в основной области навигации темы.'); ?>
                    <div class="orch-grid-2">
                        <?php self::text_field($s, 'header', 'contact_text', 'Текст кнопки связи'); ?>
                        <?php self::text_field($s, 'header', 'contact_url', 'Ссылка кнопки связи', 'url'); ?>
                    </div>
                    <div class="orch-checks">
                        <?php self::checkbox_field($s, 'header', 'show_a11y', 'Показывать кнопку «Версия для слабовидящих»', 'Встроенный переключатель увеличивает текст и усиливает контраст; отдельный плагин не требуется.'); ?>
                        <?php self::checkbox_field($s, 'header', 'show_language', 'Показывать переключатель языков'); ?>
                        <?php self::checkbox_field($s, 'header', 'show_social', 'Показывать ссылки на социальные сети'); ?>
                    </div>
                    <h3>Языковые версии</h3>
                    <p class="description">Переключатель работает автоматически: сначала берёт ссылки RU/BY из выбранного меню WordPress (в том числе динамические ссылки переводчика для текущей страницы), затем использует API Polylang, WPML или TranslatePress. Ручные адреса и таблицы соответствий не нужны. Сейчас: <strong><?php echo esc_html(self::translation_provider_label()); ?></strong>.</p>
                </section>

                <section class="orch-admin-card">
                    <h2>3. Социальные сети</h2>
                    <p>Оставьте ссылку пустой, чтобы скрыть соответствующую иконку.</p>
                    <div class="orch-grid-2">
                        <?php
                        $social_labels = array('instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'rutube' => 'RUTUBE');
                        foreach ($social_labels as $key => $label) :
                            $value = isset($s['socials'][$key]['url']) ? $s['socials'][$key]['url'] : '';
                            ?>
                            <div class="orch-field">
                                <label for="orch-social-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label>
                                <input class="regular-text" type="url" id="orch-social-<?php echo esc_attr($key); ?>" name="orch_hf[socials][<?php echo esc_attr($key); ?>][url]" value="<?php echo esc_attr($value); ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="orch-admin-card">
                    <h2>4. Подвал сайта</h2>
                    <?php self::image_field($s, 'footer', 'logo', 'Логотип в подвале'); ?>
                    <?php self::textarea_field($s, 'footer', 'name', 'Название учреждения / описание', '', 4); ?>
                    <?php self::textarea_field($s, 'footer', 'registration', 'Регистрационные сведения', '', 3); ?>
                    <?php self::menu_select($s, 'footer', 'menu_id', 'Меню подвала', 'Можно выбрать отдельное меню. При автоматическом режиме используется назначенное меню подвала, а если его нет — первое назначенное меню темы.'); ?>
                    <div class="orch-grid-2">
                        <?php self::textarea_field($s, 'footer', 'address', 'Адрес', '', 3); ?>
                        <div>
                            <?php self::text_field($s, 'footer', 'email', 'E-mail'); ?>
                            <?php self::text_field($s, 'footer', 'phone', 'Телефон'); ?>
                            <?php self::text_field($s, 'footer', 'phone_note', 'Примечание к телефону'); ?>
                        </div>
                    </div>
                    <div class="orch-checks">
                        <?php self::checkbox_field($s, 'footer', 'show_social', 'Показывать социальные сети'); ?>
                        <?php self::checkbox_field($s, 'footer', 'show_a11y', 'Показывать кнопку версии для слабовидящих'); ?>
                        <?php self::checkbox_field($s, 'footer', 'show_language', 'Показывать переключатель языков'); ?>
                    </div>
                    <h3>Ссылки на организации и порталы</h3>
                    <?php for ($i = 0; $i < 3; $i++) : $partner = isset($s['footer']['partners'][$i]) ? $s['footer']['partners'][$i] : array('title' => '', 'url' => '', 'image' => ''); ?>
                        <div class="orch-partner-row">
                            <h4>Ссылка <?php echo (int) ($i + 1); ?></h4>
                            <div class="orch-grid-2">
                                <div class="orch-field"><label>Название</label><input class="regular-text" type="text" name="orch_hf[footer][partners][<?php echo (int) $i; ?>][title]" value="<?php echo esc_attr($partner['title']); ?>"></div>
                                <div class="orch-field"><label>Адрес ссылки</label><input class="regular-text" type="url" name="orch_hf[footer][partners][<?php echo (int) $i; ?>][url]" value="<?php echo esc_attr($partner['url']); ?>"></div>
                            </div>
                            <div class="orch-field orch-image-field"><label>Изображение / логотип</label><div class="orch-image-control"><input class="regular-text orch-image-url" type="url" name="orch_hf[footer][partners][<?php echo (int) $i; ?>][image]" value="<?php echo esc_attr($partner['image']); ?>"><button type="button" class="button orch-select-image">Выбрать изображение</button><button type="button" class="button orch-remove-image">Убрать</button></div><img class="orch-image-preview" src="<?php echo esc_url($partner['image']); ?>" alt="" <?php echo empty($partner['image']) ? 'hidden' : ''; ?>></div>
                        </div>
                    <?php endfor; ?>
                    <div class="orch-grid-2">
                        <?php self::text_field($s, 'footer', 'copyright', 'Текст копирайта'); ?>
                        <?php self::text_field($s, 'footer', 'developer_text', 'Подпись ссылки разработчика'); ?>
                        <?php self::text_field($s, 'footer', 'developer_url', 'Ссылка разработчика', 'url'); ?>
                    </div>
                </section>

                <div class="orch-form-actions">
                    <button type="submit" name="orch_hf_submit" value="save" class="button button-secondary button-hero">Сохранить настройки</button>
                    <button type="submit" name="orch_hf_submit" value="apply" class="button button-primary button-hero">Применить ко всему сайту</button>
                    <?php if (!empty($s['global']['enabled'])) : ?>
                        <button type="submit" name="orch_hf_submit" value="disable" class="button button-link-delete" onclick="return confirm('Отключить кастомные шапку и подвал?');">Отключить применение</button>
                    <?php endif; ?>
                </div>
            </form>
            <p class="orch-admin-footnote">Пункты меню редактируются в стандартном WordPress: «Внешний вид → Меню». Плагин не копирует пункты меню в свои настройки, а выводит выбранное меню напрямую из WordPress.</p>
        </div>
        <?php
    }

    public static function save_settings() {
        if (!current_user_can('manage_options')) {
            wp_die('Недостаточно прав.');
        }
        if (!isset($_POST['orch_hf_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['orch_hf_nonce'])), 'orch_hf_save_action')) {
            wp_die('Проверка безопасности не пройдена. Обновите страницу и попробуйте снова.');
        }

        $input = isset($_POST['orch_hf']) && is_array($_POST['orch_hf']) ? wp_unslash($_POST['orch_hf']) : array();
        $current = self::get_settings();
        $clean = self::sanitize_settings($input);
        $clean['global']['enabled'] = !empty($current['global']['enabled']) ? 1 : 0;
        $submit = isset($_POST['orch_hf_submit']) ? sanitize_key(wp_unslash($_POST['orch_hf_submit'])) : 'save';
        if ($submit === 'apply') {
            $clean['global']['enabled'] = 1;
        } elseif ($submit === 'disable') {
            $clean['global']['enabled'] = 0;
        }
        update_option(self::OPTION, $clean, false);
        self::$settings = null;

        $notice = ($submit === 'apply') ? 'applied' : 'saved';
        wp_safe_redirect(add_query_arg(array('page' => self::PAGE, 'orch_notice' => $notice), admin_url('admin.php')));
        exit;
    }

    private static function clean_text_value($value) {
        return is_scalar($value) ? sanitize_text_field((string) $value) : '';
    }

    private static function clean_textarea_value($value) {
        return is_scalar($value) ? sanitize_textarea_field((string) $value) : '';
    }

    private static function clean_url_value($value) {
        return is_scalar($value) ? esc_url_raw((string) $value) : '';
    }

    private static function sanitize_settings($input) {
        $defaults = self::defaults();
        $out = $defaults;
        $checkboxes = array(
            'header' => array('show_gov', 'show_a11y', 'show_language', 'show_social'),
            'footer' => array('show_social', 'show_a11y', 'show_language'),
        );
        foreach (array('header', 'footer', 'global') as $group) {
            if (!isset($input[$group]) || !is_array($input[$group])) {
                continue;
            }
            foreach ($out[$group] as $key => $default_value) {
                if (isset($checkboxes[$group]) && in_array($key, $checkboxes[$group], true)) {
                    $out[$group][$key] = !empty($input[$group][$key]) ? 1 : 0;
                } elseif ($key === 'menu_id') {
                    $menu_id = isset($input[$group][$key]) ? absint($input[$group][$key]) : 0;
                    $out[$group][$key] = ($menu_id && wp_get_nav_menu_object($menu_id)) ? $menu_id : 0;
                } elseif (in_array($key, array('logo', 'gov_flag', 'gov_gerb', 'gov_year', 'contact_url', 'developer_url'), true)) {
                    $out[$group][$key] = isset($input[$group][$key]) ? self::clean_url_value($input[$group][$key]) : '';
                } elseif ($key === 'header_selector' || $key === 'footer_selector') {
                    $selector = isset($input[$group][$key]) ? trim(self::clean_text_value($input[$group][$key])) : '';
                    $out[$group][$key] = preg_match('/^(#[A-Za-z][A-Za-z0-9_:\\-]*|\\.[A-Za-z][A-Za-z0-9_:\\-]*|[A-Za-z][A-Za-z0-9:-]*)$/', $selector) ? $selector : '';
                } elseif ($key === 'language_mode') {
                    $mode = isset($input[$group][$key]) ? sanitize_key($input[$group][$key]) : 'auto';
                    $out[$group][$key] = in_array($mode, array('auto', 'shortcode', 'links'), true) ? $mode : 'auto';
                } elseif (is_string($default_value)) {
                    $out[$group][$key] = isset($input[$group][$key]) ? self::clean_textarea_value($input[$group][$key]) : '';
                }
            }
        }
        if (isset($input['socials']) && is_array($input['socials'])) {
            foreach ($out['socials'] as $key => $social) {
                $posted_social = isset($input['socials'][$key]) && is_array($input['socials'][$key]) ? $input['socials'][$key] : array();
                $out['socials'][$key]['url'] = isset($posted_social['url']) ? self::clean_url_value($posted_social['url']) : '';
            }
        }
        if (isset($input['footer']['partners']) && is_array($input['footer']['partners'])) {
            foreach ($out['footer']['partners'] as $index => $partner) {
                $posted = isset($input['footer']['partners'][$index]) && is_array($input['footer']['partners'][$index]) ? $input['footer']['partners'][$index] : array();
                $out['footer']['partners'][$index] = array(
                    'title' => isset($posted['title']) ? self::clean_text_value($posted['title']) : '',
                    'url' => isset($posted['url']) ? self::clean_url_value($posted['url']) : '',
                    'image' => isset($posted['image']) ? self::clean_url_value($posted['image']) : '',
                );
            }
        }
        return $out;
    }

    public static function frontend_assets() {
        $s = self::get_settings();
        if (empty($s['global']['enabled']) || is_admin()) {
            return;
        }
        wp_enqueue_style('orch-hf-roboto', 'https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap', array(), null);
        wp_enqueue_style('orch-hf-frontend', plugin_dir_url(__FILE__) . 'assets/frontend.css', array('orch-hf-roboto'), self::VERSION);
        wp_enqueue_script('orch-hf-frontend', plugin_dir_url(__FILE__) . 'assets/frontend.js', array(), self::VERSION, true);
    }

    public static function start_output_buffer() {
        if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax()) || (defined('REST_REQUEST') && REST_REQUEST) || is_feed() || is_robots() || is_trackback()) {
            return;
        }

        $s = self::get_settings();
        if (empty($s['global']['enabled'])) {
            return;
        }

        // IMPORTANT: Render the replacement fragments BEFORE starting the page
        // output buffer. Calling render_header()/render_footer() from the output
        // callback would start nested output buffers, which PHP forbids inside
        // an output-buffer handler and which can cause a fatal error / white page.
        try {
            self::$prepared_header = self::render_header($s);
            self::$prepared_footer = self::render_footer($s);
        } catch (Throwable $e) {
            self::$prepared_header = '';
            self::$prepared_footer = '';
            error_log('Orchestra Header/Footer: failed to prepare markup: ' . $e->getMessage());
            return; // Fail safely: keep the theme output untouched.
        }

        if (!self::$prepared_header || !self::$prepared_footer) {
            return; // Fail safely rather than replace theme markup with empty output.
        }

        ob_start(array(__CLASS__, 'filter_page_html'));
    }

    public static function filter_page_html($html) {
        if (!is_string($html) || stripos($html, '<body') === false || stripos($html, '</body>') === false) {
            return $html;
        }
        foreach (headers_list() as $header_line) {
            if (stripos($header_line, 'content-type:') === 0 && stripos($header_line, 'text/html') === false) {
                return $html;
            }
        }

        $s = self::get_settings();
        // Fragments are prepared before the output buffer starts. Do not render
        // them inside this callback: nested PHP output buffers can cause a fatal error.
        $header = self::$prepared_header;
        $footer = self::$prepared_footer;
        if (!$header || !$footer) {
            return $html;
        }

        $header_selector = trim($s['global']['header_selector']);
        $footer_selector = trim($s['global']['footer_selector']);

        // First try to replace the actual theme / Elementor Theme Builder header.
        $new_html = self::replace_site_element($html, $header, 'header', $header_selector, 'header');
        if ($new_html !== $html) {
            $html = $new_html;
        } elseif (!preg_match('/\bid\s*=\s*(["\'])orch-site-header\1/i', $html)) {
            // Hello Elementor's Canvas layout deliberately omits the theme header.
            // In that case there is no element to replace, so insert ours after <body>.
            $html = self::insert_after_body_open($html, $header);
        }

        // Then replace the actual theme / Elementor Theme Builder footer.
        $new_html = self::replace_site_element($html, $footer, 'footer', $footer_selector, 'footer');
        if ($new_html !== $html) {
            $html = $new_html;
        } elseif (!preg_match('/\bid\s*=\s*(["\'])orch-site-footer\1/i', $html)) {
            // Canvas and other stripped-down templates may omit the theme footer.
            // Insert our footer immediately before </body> as a safe fallback.
            $html = self::insert_before_body_close($html, $footer);
        }

        return $html;
    }

    /** Insert markup immediately after the opening body tag. */
    private static function insert_after_body_open($html, $markup) {
        if (stripos($html, 'id="orch-site-header"') !== false || stripos($html, "id='orch-site-header'") !== false) {
            return $html;
        }
        if (!preg_match('/<body\b[^>]*>/i', $html, $match, PREG_OFFSET_CAPTURE)) {
            return $html;
        }
        $body_tag = $match[0][0];
        $position = $match[0][1] + strlen($body_tag);
        return substr($html, 0, $position) . "\n" . $markup . "\n" . substr($html, $position);
    }

    /** Insert markup immediately before the closing body tag. */
    private static function insert_before_body_close($html, $markup) {
        if (stripos($html, 'id="orch-site-footer"') !== false || stripos($html, "id='orch-site-footer'") !== false) {
            return $html;
        }
        $position = strripos($html, '</body>');
        if ($position === false) {
            return $html;
        }
        return substr($html, 0, $position) . "\n" . $markup . "\n" . substr($html, $position);
    }

    /**
     * Replace one outer theme container without parsing/re-serializing the whole document.
     * Supported selectors: tag name, #id, or .class.
     */
    private static function replace_site_element($html, $replacement, $default_tag, $selector, $area) {
        $main_open = stripos($html, '<main');
        $main_close = strripos($html, '</main>');
        $chosen = null;

        if ($selector) {
            $elements = self::find_html_elements($html, $selector);
            if (!empty($elements)) {
                $chosen = $elements[0];
            }
        } else {
            $fallbacks = ($area === 'header')
                ? array('#masthead', '#site-header', '#header', '.site-header', '.site-header-wrap', '.masthead')
                : array('#colophon', '#site-footer', '#footer', '.site-footer', '.site-footer-wrap', '.footer');

            // Prefer a semantic site-level header/footer in the expected area.
            $elements = self::find_html_elements($html, $default_tag);
            if ($area === 'header') {
                foreach ($elements as $element) {
                    if ($main_open !== false && $element['start'] < $main_open) {
                        $chosen = $element;
                        break;
                    }
                }
            } else {
                foreach ($elements as $element) {
                    if ($main_close !== false && $element['start'] > $main_close && !self::is_content_footer($element)) {
                        $chosen = $element;
                        break;
                    }
                }
            }

            // If there is no semantic global element, try common theme container IDs/classes.
            if (!$chosen) {
                foreach ($fallbacks as $fallback) {
                    $candidates = self::find_html_elements($html, $fallback);
                    foreach ($candidates as $element) {
                        if ($area === 'header' && ($main_open === false || $element['start'] < $main_open)) {
                            $chosen = $element;
                            break 2;
                        }
                        if ($area === 'footer' && ($main_close === false || $element['start'] > $main_close) && !self::is_content_footer($element)) {
                            $chosen = $element;
                            break 2;
                        }
                    }
                }
            }

            // Themes without <main> may put article-level header/footer tags in the document too.
            // Prefer common site wrapper IDs/classes above; only use semantic tags as a last resort.
            if (!$chosen && $area === 'header' && $main_open === false && !empty($elements)) {
                $chosen = $elements[0];
            }
            if (!$chosen && $area === 'footer' && $main_close === false && !empty($elements)) {
                for ($i = count($elements) - 1; $i >= 0; $i--) {
                    if (!self::is_content_footer($elements[$i])) {
                        $chosen = $elements[$i];
                        break;
                    }
                }
            }
        }

        if (!$chosen || !isset($chosen['start'], $chosen['end']) || $chosen['end'] <= $chosen['start']) {
            return $html;
        }
        return substr($html, 0, $chosen['start']) . $replacement . substr($html, $chosen['end']);
    }

    private static function find_html_elements($html, $selector) {
        $pattern = '/<!--.*?-->|<script\\b[^>]*>.*?<\\/script\\s*>|<style\\b[^>]*>.*?<\\/style\\s*>|<\\/?[a-z][^>]*>/is';
        if (!preg_match_all($pattern, $html, $matches, PREG_OFFSET_CAPTURE)) {
            return array();
        }
        $tokens = array();
        foreach ($matches[0] as $match) {
            $raw = $match[0];
            if (strncmp($raw, '<!--', 4) === 0 || preg_match('/^<(script|style)\\b/i', $raw)) {
                continue;
            }
            if (!preg_match('/^<\\s*(\\/)?\\s*([a-z][a-z0-9:-]*)\\b([^>]*)>$/is', $raw, $tag_match)) {
                continue;
            }
            $tokens[] = array(
                'raw' => $raw,
                'start' => $match[1],
                'end' => $match[1] + strlen($raw),
                'closing' => ($tag_match[1] === '/'),
                'tag' => strtolower($tag_match[2]),
                'attrs' => $tag_match[3],
                'self' => (!$tag_match[1] && preg_match('/\\/\\s*>$/', $raw)) || in_array(strtolower($tag_match[2]), array('area','base','br','col','embed','hr','img','input','link','meta','param','source','track','wbr'), true),
            );
        }
        $found = array();
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];
            if ($token['closing'] || $token['self'] || !self::selector_matches($token, $selector)) {
                continue;
            }
            $depth = 1;
            $end = $token['end'];
            for ($j = $i + 1; $j < $count; $j++) {
                if ($tokens[$j]['tag'] !== $token['tag']) {
                    continue;
                }
                if ($tokens[$j]['closing']) {
                    $depth--;
                    if ($depth === 0) {
                        $end = $tokens[$j]['end'];
                        break;
                    }
                } elseif (!$tokens[$j]['self']) {
                    $depth++;
                }
            }
            if ($depth === 0) {
                $found[] = array('start' => $token['start'], 'end' => $end, 'tag' => $token['tag'], 'attrs' => $token['attrs']);
            }
        }
        return $found;
    }

    private static function is_content_footer($element) {
        $attrs = isset($element['attrs']) ? $element['attrs'] : '';
        if (preg_match('/\bclass\s*=\s*(["\\\'])(.*?)\1/i', $attrs, $match)) {
            $classes = preg_split('/\s+/', strtolower(trim($match[2])));
            foreach ($classes as $class) {
                if (preg_match('/^(entry|post|article|comment)-footer$/', $class)) {
                    return true;
                }
            }
        }
        return false;
    }

    private static function selector_matches($token, $selector) {
        $selector = trim($selector);
        if (preg_match('/^#[A-Za-z][A-Za-z0-9_:\\-]*$/', $selector)) {
            if (preg_match('/\\bid\\s*=\\s*(["\\\'])(.*?)\\1/i', $token['attrs'], $m)) {
                return $m[2] === substr($selector, 1);
            }
            return false;
        }
        if (preg_match('/^\\.[A-Za-z][A-Za-z0-9_:\\-]*$/', $selector)) {
            if (preg_match('/\\bclass\\s*=\\s*(["\\\'])(.*?)\\1/i', $token['attrs'], $m)) {
                return in_array(substr($selector, 1), preg_split('/\\s+/', trim($m[2])), true);
            }
            return false;
        }
        return strtolower($token['tag']) === strtolower($selector);
    }

    private static function render_header($s) {
        $h = $s['header'];
        // Keep a raw copy of the menu for page-aware language URL discovery,
        // but remove language/shortcode entries from the visible main navigation.
        $language_source_menu = self::render_menu($h['menu_id'], 'menu', 'orch-language-source-menu', true);
        $menu = self::render_menu($h['menu_id'], 'menu', 'orch-main-menu', false);
        $show_mobile_nav = !empty($menu) || !empty($h['show_a11y']) || !empty($h['show_language']) || !empty($h['show_social']) || (!empty($h['contact_text']) && !empty($h['contact_url']));
        $socials = self::render_socials($s['socials']);
        $languages = self::render_languages($h, $language_source_menu, false);
        ob_start();
        ?>
        <div class="orch-ui orch-header-ui">
            <header class="hdr" id="orch-site-header">
                <div class="topbar">
                    <div class="wrap topbar__in">
                        <?php if (!empty($h['show_gov'])) : ?>
                            <div class="gov">
                                <?php foreach (array('gov_flag' => 'Флаг Республики Беларусь', 'gov_gerb' => 'Герб Республики Беларусь', 'gov_year' => 'Тематическое изображение') as $key => $alt) : if (!empty($h[$key])) : ?>
                                    <img src="<?php echo esc_url($h[$key]); ?>" alt="<?php echo esc_attr($alt); ?>">
                                <?php endif; endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <div class="tools">
                            <?php echo self::render_a11y(!empty($h['show_a11y'])); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            <?php echo !empty($h['show_language']) ? $languages : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            <?php echo !empty($h['show_social']) ? $socials : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            <?php if (!empty($h['contact_text']) && !empty($h['contact_url'])) : ?>
                                <a class="btn" href="<?php echo esc_url($h['contact_url']); ?>"><?php echo esc_html($h['contact_text']); ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="mainbar">
                    <div class="wrap mainbar__in">
                        <a class="brand" href="<?php echo esc_url(home_url('/')); ?>">
                            <?php if (!empty($h['logo'])) : ?><img src="<?php echo esc_url($h['logo']); ?>" alt="Логотип сайта"><?php endif; ?>
                            <?php if (!empty($h['brand_lines'])) : ?><div class="brand__txt"><?php foreach (preg_split('/\\r\\n|\\r|\\n/', $h['brand_lines']) as $line) : if (trim($line) !== '') : ?><span><?php echo esc_html($line); ?></span><?php endif; endforeach; ?></div><?php endif; ?>
                        </a>
                        <?php if ($show_mobile_nav) : ?>
                            <button type="button" class="burger" aria-label="Открыть меню" aria-expanded="false" aria-controls="orch-main-nav"><span class="burger__label">Меню</span><span class="burger__box"><span class="burger__lines"></span></span></button>
                            <nav class="nav" id="orch-main-nav" aria-label="Основное меню"><?php echo $menu; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                <div class="nav__tools">
                                    <div class="nav__row"><?php echo self::render_a11y(!empty($h['show_a11y'])); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo !empty($h['show_language']) ? $languages : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
                                    <?php echo !empty($h['show_social']) ? $socials : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                    <?php if (!empty($h['contact_text']) && !empty($h['contact_url'])) : ?><a class="btn" href="<?php echo esc_url($h['contact_url']); ?>"><?php echo esc_html($h['contact_text']); ?></a><?php endif; ?>
                                </div>
                            </nav>
                        <?php endif; ?>
                    </div>
                </div>
            </header>
        </div>
        <?php
        return ob_get_clean();
    }

    private static function render_footer($s) {
        $f = $s['footer'];
        $menu = self::render_menu($f['menu_id'], 'fmenu', 'orch-footer-menu', false);
        $socials = self::render_socials($s['socials']);
        $language_menu = self::render_menu($s['header']['menu_id'], 'menu', 'orch-language-source-menu', true);
        $languages = self::render_languages($s['header'], $language_menu, true);
        ob_start();
        ?>
        <div class="orch-ui orch-footer-ui">
            <footer class="ftr" id="orch-site-footer">
                <div class="wrap ftr__grid">
                    <div class="ftr__logo">
                        <?php if (!empty($f['logo'])) : ?><img src="<?php echo esc_url($f['logo']); ?>" alt="Логотип сайта"><?php endif; ?>
                        <?php if (!empty($f['name'])) : ?><p class="ftr__name"><?php echo nl2br(esc_html($f['name'])); ?></p><?php endif; ?>
                        <?php if (!empty($f['registration'])) : ?><p class="ftr__reg"><?php echo esc_html($f['registration']); ?></p><?php endif; ?>
                    </div>
                    <div class="ftr__menu-col">
                        <?php if ($menu) : ?><h3>Меню</h3><?php echo $menu; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php endif; ?>
                    </div>
                    <div class="ftr__contacts">
                        <?php if (!empty($f['address'])) : ?><div class="fcard"><h3>Наш адрес</h3><p><?php echo nl2br(esc_html($f['address'])); ?></p></div><?php endif; ?>
                        <?php if (!empty($f['email'])) : ?><div class="fcard"><h3>E-mail</h3><p><a href="mailto:<?php echo esc_attr(sanitize_email($f['email'])); ?>"><?php echo esc_html($f['email']); ?></a></p></div><?php endif; ?>
                        <?php if (!empty($f['phone'])) : ?><div class="fcard"><h3>Телефон/факс</h3><p><a href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', $f['phone'])); ?>"><?php echo esc_html($f['phone']); ?></a><?php if (!empty($f['phone_note'])) : ?><br><?php echo esc_html($f['phone_note']); ?><?php endif; ?></p></div><?php endif; ?>
                        <?php if (!empty($f['show_social'])) : ?><div class="fcard"><h3>Мы в социальных сетях</h3><?php echo $socials; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div><?php endif; ?>
                    </div>
                    <div class="ftr__extra">
                        <?php $has_partners = false; foreach ($f['partners'] as $partner) { if (!empty($partner['title']) && !empty($partner['url'])) { $has_partners = true; break; } } ?>
                        <?php if ($has_partners) : ?><div class="partners">
                            <?php foreach ($f['partners'] as $partner) : if (empty($partner['title']) || empty($partner['url'])) { continue; } ?>
                                <a class="partner" href="<?php echo esc_url($partner['url']); ?>" target="_blank" rel="noopener noreferrer">
                                    <?php if (!empty($partner['image'])) : ?><img class="img-footer" src="<?php echo esc_url($partner['image']); ?>" alt=""><?php endif; ?>
                                    <span><?php echo esc_html($partner['title']); ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div><?php endif; ?>
                        <div class="ftr__tools">
                            <?php echo self::render_a11y(!empty($f['show_a11y'])); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            <?php echo !empty($f['show_language']) ? str_replace('class="lang"', 'class="lang lang--up"', $languages) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </div>
                    </div>
                </div>
                <div class="ftr__bottom"><div class="wrap">
                    <?php if (!empty($f['copyright'])) : ?><span><?php echo esc_html($f['copyright']); ?></span><?php endif; ?>
                    <?php if (!empty($f['developer_text']) && !empty($f['developer_url'])) : ?><a href="<?php echo esc_url($f['developer_url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($f['developer_text']); ?></a><?php endif; ?>
                </div></div>
            </footer>
        </div>
        <?php
        return ob_get_clean();
    }

    private static function resolve_menu_id($menu_id, $area) {
        $menu_id = absint($menu_id);
        if ($menu_id && wp_get_nav_menu_object($menu_id)) {
            return $menu_id;
        }

        $locations = function_exists('get_nav_menu_locations') ? get_nav_menu_locations() : array();
        if (is_array($locations) && !empty($locations)) {
            $patterns = ($area === 'footer')
                ? array('/footer|bottom|secondary|additional/i', '/primary|main|header|top|nav/i')
                : array('/primary|main|header|top|nav/i', '/footer|bottom|secondary|additional/i');

            foreach ($patterns as $pattern) {
                foreach ($locations as $location => $assigned_menu_id) {
                    if (!preg_match($pattern, (string) $location)) {
                        continue;
                    }
                    $assigned_menu_id = absint($assigned_menu_id);
                    if ($assigned_menu_id && wp_get_nav_menu_object($assigned_menu_id)) {
                        return $assigned_menu_id;
                    }
                }
            }
            foreach ($locations as $assigned_menu_id) {
                $assigned_menu_id = absint($assigned_menu_id);
                if ($assigned_menu_id && wp_get_nav_menu_object($assigned_menu_id)) {
                    return $assigned_menu_id;
                }
            }
        }

        $menus = wp_get_nav_menus();
        if (!empty($menus) && !is_wp_error($menus)) {
            return absint($menus[0]->term_id);
        }
        return 0;
    }

    /**
     * Detect language switcher items and shortcode placeholders that do not
     * belong in the ordinary navigation. They are still available in the raw
     * menu copy used by render_languages().
     */
    private static function is_language_or_shortcode_menu_item($item) {
        $title = isset($item->title) ? (string) $item->title : '';
        $description = isset($item->description) ? (string) $item->description : '';
        $url = isset($item->url) ? (string) $item->url : '';
        $classes = isset($item->classes) ? (array) $item->classes : array();
        $class_string = implode(' ', array_map('strval', $classes));
        $haystack = $title . ' ' . $description . ' ' . $url;

        // A translation shortcode placed in a menu label is not evaluated by
        // WordPress navigation by default; do not print the shortcode literally.
        if (preg_match('/\[[^\]]*(?:lang|translat|gtranslate|weglot|polylang|wpml|bogo|qtrans)[^\]]*\]/i', $haystack)) {
            return true;
        }

        if (preg_match('/lang-item|wpml-ls-item|menu-item-language|bogo-language|weglot|gtranslate|qtrans/i', $class_string)) {
            return true;
        }

        $plain_title = trim(wp_strip_all_tags($title));
        $plain_title = preg_replace('/\s+/u', ' ', $plain_title);
        $plain_title_lower = function_exists('mb_strtolower') ? mb_strtolower($plain_title, 'UTF-8') : strtolower($plain_title);
        $language_titles = array(
            'ru', 'by', 'blr', 'be', 'русский', 'беларуская', 'беларуская мова',
            'белорусский', 'белорусский язык', 'russian', 'belarusian',
            'выбор языка', 'язык', 'language', 'languages'
        );
        if (in_array($plain_title_lower, $language_titles, true)) {
            return true;
        }

        return false;
    }

    private static function render_menu($menu_id, $class, $menu_id_html, $keep_language_items = false) {
        $menu_id = self::resolve_menu_id($menu_id, $class === 'fmenu' ? 'footer' : 'header');
        if (!$menu_id || !wp_get_nav_menu_object($menu_id)) {
            return '';
        }

        $filter_callback = null;
        if (!$keep_language_items) {
            $filter_callback = function ($items, $args) {
                if (!is_array($items) || !$items) return $items;
                $excluded = array();
                foreach ($items as $item) {
                    if (self::is_language_or_shortcode_menu_item($item) && isset($item->ID)) {
                        $excluded[(int) $item->ID] = true;
                    }
                }
                // Also remove descendants of a language-switcher parent item.
                do {
                    $changed = false;
                    foreach ($items as $item) {
                        $id = isset($item->ID) ? (int) $item->ID : 0;
                        $parent = isset($item->menu_item_parent) ? (int) $item->menu_item_parent : 0;
                        if ($id && $parent && isset($excluded[$parent]) && !isset($excluded[$id])) {
                            $excluded[$id] = true;
                            $changed = true;
                        }
                    }
                } while ($changed);

                return array_values(array_filter($items, function ($item) use ($excluded) {
                    $id = isset($item->ID) ? (int) $item->ID : 0;
                    return !$id || !isset($excluded[$id]);
                }));
            };
            add_filter('wp_nav_menu_objects', $filter_callback, 999, 2);
        }

        $html = wp_nav_menu(array(
            'menu' => $menu_id,
            'container' => false,
            'menu_class' => $class,
            'menu_id' => $menu_id_html,
            'fallback_cb' => false,
            'depth' => 0,
            'echo' => false,
            'items_wrap' => '<ul id="%1$s" class="%2$s">%3$s</ul>',
            'link_before' => '',
            'link_after' => '',
        ));

        if ($filter_callback !== null) {
            remove_filter('wp_nav_menu_objects', $filter_callback, 999);
        }
        return is_string($html) ? str_replace('sub-menu', 'sub', $html) : '';
    }

    private static function render_socials($socials) {
        // SVG paths and link order are copied from the supplied design archive.
        $icons = array(
            'instagram' => array('Instagram', '<path d="M12 7.300A4.700 4.700 0 1 0 12 16.700 4.700 4.700 0 0 0 12 7.300zm0 7.700a3 3 0 1 1 0-6 3 3 0 0 1 0 6zM17.200 6a1.100 1.100 0 1 0 0 2.200 1.100 1.100 0 0 0 0-2.200zM16 3H8a5 5 0 0 0-5 5v8a5 5 0 0 0 5 5h8a5 5 0 0 0 5-5V8a5 5 0 0 0-5-5zm3.300 13a3.300 3.300 0 0 1-3.300 3.300H8A3.300 3.300 0 0 1 4.700 16V8A3.300 3.300 0 0 1 8 4.700h8A3.300 3.300 0 0 1 19.300 8z"/>'),
            'facebook' => array('Facebook', '<path d="M13.5 21v-7.6h2.6l.4-3h-3V8.5c0-.9.3-1.5 1.5-1.5h1.6V4.3c-.3 0-1.2-.1-2.3-.1-2.3 0-3.8 1.4-3.8 3.9v2.3H7.9v3h2.6V21z"/>'),
            'youtube' => array('YouTube', '<path d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2C2 8.8 2 12 2 12s0 3.2.4 4.8a2.5 2.5 0 0 0 1.8 1.8C5.8 19 12 19 12 19s6.200 0 7.800-.4a2.5 2.5 0 0 0 1.800-1.800C22 15.200 22 12 22 12s0-3.200-.4-4.800zM10 15V9l5.200 3z"/>'),
            'tiktok' => array('TikTok', '<path d="M16.500 3h-3v12.200a2.600 2.600 0 1 1-2.600-2.600c.3 0 .5 0 .8.100V9.600a5.700 5.700 0 1 0 4.800 5.600V9a6.400 6.400 0 0 0 3.500 1V7a3.700 3.700 0 0 1-3.500-4z"/>'),
            'rutube' => array('RUTUBE', '<path d="M6 5h8.200c2.500 0 4 1.200 4 3.400 0 1.700-.9 2.800-2.400 3.200L18.600 19h-3l-2.400-6H8.800v6H6zm2.800 2.300v3.400h4.900c1 0 1.700-.5 1.700-1.700s-.7-1.700-1.700-1.700z"/>'),
        );
        $html = '<div class="soc">';
        foreach ($icons as $key => $icon) {
            $url = isset($socials[$key]['url']) ? $socials[$key]['url'] : '';
            if (!$url) {
                continue;
            }
            $html .= '<a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr($icon[0]) . '" title="' . esc_attr($icon[0]) . '"><svg viewBox="0 0 24 24" aria-hidden="true">' . $icon[1] . '</svg></a>';
        }
        return $html . '</div>';
    }

    private static function translation_provider_label() {
        if (function_exists('pll_get_post') || function_exists('pll_the_languages')) return 'Polylang';
        if (defined('ICL_SITEPRESS_VERSION') || function_exists('icl_get_languages')) return 'WPML';
        if (function_exists('trp_custom_language_switcher')) return 'TranslatePress';
        if (function_exists('bogo_get_post_translations')) return 'Bogo';
        if (function_exists('shortcode_exists') && shortcode_exists('weglot_switcher')) return 'Weglot';
        if (function_exists('shortcode_exists') && shortcode_exists('gtranslate')) return 'GTranslate';
        return 'автоопределение по меню WordPress';
    }

    /** Normalize language codes used by common language plugins. */
    private static function language_code_label($code) {
        $code = strtoupper((string) $code);
        $code = preg_replace('/[^A-Z0-9_-]/', '', $code);
        if (strpos($code, '_') !== false) $code = substr($code, 0, strpos($code, '_'));
        if (in_array($code, array('BY', 'BE', 'BLR'), true)) return 'BY';
        if (in_array($code, array('RU', 'RUS'), true)) return 'RU';
        return substr($code, 0, 3);
    }

    private static function current_url_for_language_match() {
        $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/';
        if (!is_string($request_uri) || $request_uri === '') $request_uri = '/';
        return home_url($request_uri);
    }

    private static function current_language_code() {
        if (function_exists('pll_current_language')) {
            $code = pll_current_language('slug');
            if ($code) return self::language_code_label($code);
        }
        if (function_exists('apply_filters') && (defined('ICL_SITEPRESS_VERSION') || function_exists('icl_get_languages'))) {
            $code = apply_filters('wpml_current_language', null);
            if ($code) return self::language_code_label($code);
        }
        if (function_exists('trp_get_current_language')) {
            $code = trp_get_current_language();
            if ($code) return self::language_code_label($code);
        }
        $path = self::normalize_language_path(isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/');
        if (preg_match('#^/blr(?:/|$)#i', $path)) return 'BY';
        return 'RU';
    }

    /**
     * Extract RU/BY entries from the already-rendered WordPress navigation menu.
     * This is important for sites whose language plugin dynamically changes menu
     * item URLs to the translation of the page currently being viewed.
     */
    private static function get_menu_language_items($menu_html) {
        if (!is_string($menu_html) || trim($menu_html) === '') return array();

        $anchors = array();
        $current_url = self::current_url_for_language_match();
        $current_path = self::normalize_language_path($current_url);

        if (class_exists('DOMDocument')) {
            $previous = libxml_use_internal_errors(true);
            $dom = new DOMDocument('1.0', 'UTF-8');
            $loaded = $dom->loadHTML('<?xml encoding="utf-8" ?><div id="orch-menu-language-source">' . $menu_html . '</div>');
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            if ($loaded) {
                foreach ($dom->getElementsByTagName('a') as $a) {
                    $label = trim(preg_replace('/\s+/u', ' ', (string) $a->textContent));
                    $code = self::language_code_label($label);
                    if (!in_array($code, array('RU', 'BY'), true)) continue;
                    $href = trim((string) $a->getAttribute('href'));
                    if ($href === '' || $href === '#') continue;
                    $li = $a->parentNode;
                    while ($li && strtolower($li->nodeName) !== 'li') $li = $li->parentNode;
                    $classes = ($li && $li->attributes && $li->attributes->getNamedItem('class'))
                        ? (string) $li->attributes->getNamedItem('class')->nodeValue : '';
                    $anchors[] = array('code' => $code, 'url' => $href, 'classes' => $classes, 'label' => $label);
                }
            }
        }

        // Regex fallback for hosts without the PHP DOM extension.
        if (!$anchors && preg_match_all('/<a\b([^>]*)>(.*?)<\/a>/is', $menu_html, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $label = trim(html_entity_decode(wp_strip_all_tags($match[2]), ENT_QUOTES, get_bloginfo('charset') ?: 'UTF-8'));
                $code = self::language_code_label($label);
                if (!in_array($code, array('RU', 'BY'), true)) continue;
                if (!preg_match('/\bhref\s*=\s*(["\'])(.*?)\1/i', $match[1], $href_match)) continue;
                $href = html_entity_decode($href_match[2], ENT_QUOTES, get_bloginfo('charset') ?: 'UTF-8');
                if ($href === '' || $href === '#') continue;
                $anchors[] = array('code' => $code, 'url' => $href, 'classes' => '', 'label' => $label);
            }
        }

        $best = array();
        foreach ($anchors as $anchor) {
            $url = $anchor['url'];
            if (strpos($url, '//') === 0) $url = (is_ssl() ? 'https:' : 'http:') . $url;
            elseif (strpos($url, '/') === 0) $url = home_url($url);
            elseif (!preg_match('#^https?://#i', $url)) $url = home_url('/' . ltrim($url, '/'));
            $host = parse_url($url, PHP_URL_HOST);
            $home_host = parse_url(home_url('/'), PHP_URL_HOST);
            if ($host && $home_host && strtolower($host) !== strtolower($home_host)) continue;

            $anchor['url'] = esc_url_raw($url);
            $anchor_path = self::normalize_language_path($url);
            $priority = 1;
            if (preg_match('/lang-item|wpml-ls-item|menu-item-language|bogo-language/i', $anchor['classes'])) $priority += 4;
            if ($anchor_path === $current_path) $priority += 2;
            // Prefer a concrete page route over a language home URL.
            if (in_array($anchor_path, array('/', '/blr/'), true)) $priority -= 1;
            $anchor['priority'] = $priority;

            if (!isset($best[$anchor['code']]) || $priority > $best[$anchor['code']]['priority']) {
                $best[$anchor['code']] = $anchor;
            }
        }

        if (!isset($best['RU'], $best['BY'])) return array();

        $current_code = self::current_language_code();
        $items = array();
        foreach (array('RU', 'BY') as $code) {
            $items[] = array(
                'code' => $code,
                'name' => ($code === 'RU' ? 'Русский' : 'Беларуская'),
                'url' => $best[$code]['url'],
                'current' => ($code === $current_code || self::normalize_language_path($best[$code]['url']) === $current_path),
            );
        }
        return $items;
    }

    /** Get exact translated post/page URLs from Polylang/WPML object relationships. */
    private static function get_native_languages() {
        $items = array();
        $post_id = function_exists('get_queried_object_id') ? absint(get_queried_object_id()) : 0;
        $post_type = $post_id && function_exists('get_post_type') ? get_post_type($post_id) : '';

        // Polylang: resolve translation IDs for this exact post, instead of accepting homepage fallbacks.
        if ($post_id && $post_type && function_exists('pll_get_post') && function_exists('pll_languages_list')) {
            $languages = pll_languages_list(array('fields' => 'slug'));
            if (is_array($languages)) {
                foreach ($languages as $language_slug) {
                    $translated_id = absint(pll_get_post($post_id, $language_slug));
                    if (!$translated_id) continue;
                    $url = get_permalink($translated_id);
                    if (!$url) continue;
                    $items[] = array(
                        'code' => self::language_code_label($language_slug),
                        'name' => $language_slug,
                        'url' => $url,
                        'current' => self::language_code_label($language_slug) === self::current_language_code(),
                    );
                }
            }
            if (count($items) >= 2) return $items;
            $items = array();
        }

        // Polylang fallback for archives/taxonomies and versions with no post translation ID.
        if (function_exists('pll_the_languages')) {
            $languages = pll_the_languages(array('raw' => 1, 'hide_if_empty' => 1, 'hide_current' => 0));
            if (is_array($languages)) {
                foreach ($languages as $language) {
                    if (!is_array($language) || empty($language['url'])) continue;
                    $code = !empty($language['slug']) ? $language['slug'] : (!empty($language['locale']) ? $language['locale'] : '');
                    $items[] = array(
                        'code' => self::language_code_label($code),
                        'name' => !empty($language['name']) ? $language['name'] : $code,
                        'url' => $language['url'],
                        'current' => !empty($language['current_lang']),
                    );
                }
            }
            if (count($items) >= 2) return $items;
            $items = array();
        }

        // WPML: ask for the translated object ID for each active language. Missing translations are skipped.
        if ($post_id && $post_type && (defined('ICL_SITEPRESS_VERSION') || function_exists('icl_get_languages')) && function_exists('apply_filters')) {
            $languages = apply_filters('wpml_active_languages', null, array('skip_missing' => 1, 'orderby' => 'code'));
            if (is_array($languages)) {
                foreach ($languages as $language) {
                    if (!is_array($language)) continue;
                    $language_code = !empty($language['language_code']) ? $language['language_code'] : (!empty($language['code']) ? $language['code'] : '');
                    if ($language_code === '') continue;
                    $translated_id = apply_filters('wpml_object_id', $post_id, $post_type, false, $language_code);
                    if (!$translated_id) continue;
                    $url = get_permalink(absint($translated_id));
                    if (!$url) continue;
                    $items[] = array(
                        'code' => self::language_code_label($language_code),
                        'name' => !empty($language['native_name']) ? $language['native_name'] : $language_code,
                        'url' => $url,
                        'current' => !empty($language['active']),
                    );
                }
            }
            if (count($items) >= 2) return $items;
            $items = array();
        }

        // TranslatePress provides a current-page URL for each language.
        if (function_exists('trp_custom_language_switcher')) {
            $languages = trp_custom_language_switcher();
            if (is_array($languages)) {
                $current_url = self::current_url_for_language_match();
                foreach ($languages as $key => $language) {
                    if (!is_array($language) || empty($language['current_page_url'])) continue;
                    $code = !empty($language['short_language_name']) ? $language['short_language_name'] : $key;
                    $url = $language['current_page_url'];
                    $items[] = array(
                        'code' => self::language_code_label($code),
                        'name' => !empty($language['language_name']) ? $language['language_name'] : $code,
                        'url' => $url,
                        'current' => (rtrim($url, '/') === rtrim($current_url, '/')),
                    );
                }
            }
            if (count($items) >= 2) return $items;
        }

        // Bogo stores translation relationships per post.
        if ($post_id && function_exists('bogo_get_post_translations')) {
            $translations = bogo_get_post_translations($post_id);
            if (is_array($translations)) {
                foreach ($translations as $language_code => $translated_id) {
                    $translated_id = absint($translated_id);
                    if (!$translated_id) continue;
                    $url = get_permalink($translated_id);
                    if (!$url) continue;
                    $items[] = array(
                        'code' => self::language_code_label($language_code),
                        'name' => $language_code,
                        'url' => $url,
                        'current' => self::language_code_label($language_code) === self::current_language_code(),
                    );
                }
            }
            if (count($items) >= 2) return $items;
        }

        return array();
    }

    /** Normalize an internal URL/path to a comparable path with a trailing slash. */
    private static function normalize_language_path($value) {
        $value = trim((string) $value);
        if ($value === '') return '/';
        $path = parse_url($value, PHP_URL_PATH);
        if (!is_string($path) || $path === '') $path = $value;
        $path = '/' . trim($path, '/');
        if ($path !== '/') $path .= '/';
        return $path;
    }

    private static function render_language_items($items, $with_caption = false) {
        if (!$items) return '';
        $current_code = self::current_language_code();
        $current = null;
        foreach ($items as $item) {
            if (!empty($item['current']) || self::language_code_label($item['code']) === $current_code) {
                $current = $item;
                break;
            }
        }
        if ($current === null) $current = reset($items);

        $caption = $with_caption ? '<span class="orch-lang-caption" style="font-weight:400">Выбор языковой версии</span>' : '';
        $html = '<div class="lang" data-orch-lang><button type="button" class="lang__btn" aria-expanded="false" aria-haspopup="true">' . esc_html($current['code']) . '<svg class="chev" viewBox="0 0 10 10" aria-hidden="true"><path d="M1 3l4 4 4-4"/></svg>' . $caption . '</button><ul class="lang__list">';
        foreach ($items as $item) {
            $html .= '<li><a href="' . esc_url($item['url']) . '"' . (!empty($item['current']) || self::language_code_label($item['code']) === $current_code ? ' aria-current="true"' : '') . '>' . esc_html($item['code']) . '</a></li>';
        }
        return $html . '</ul></div>';
    }

    private static function menu_language_items_score($items) {
        $score = 0;
        if (!is_array($items)) return $score;
        $current_path = self::normalize_language_path(self::current_url_for_language_match());
        foreach ($items as $item) {
            $path = self::normalize_language_path(isset($item['url']) ? $item['url'] : '/');
            // A real translated content URL is more useful than a language-home fallback.
            if (!in_array($path, array('/', '/blr/'), true)) $score += min(strlen($path), 120);
            if ($path === $current_path) $score += 100;
        }
        return $score;
    }

    private static function get_menu_languages_automatically($preferred_menu_html = '') {
        $best_items = self::get_menu_language_items($preferred_menu_html);
        $best_score = self::menu_language_items_score($best_items);

        // If the selected menu has only language-home links, inspect other registered
        // WordPress menus too. Some sites keep the page-aware language switcher in a
        // separate navigation menu, while the visible primary menu is selected here.
        $menu_ids = array();
        if (function_exists('get_nav_menu_locations')) {
            $locations = get_nav_menu_locations();
            if (is_array($locations)) {
                foreach ($locations as $menu_id) {
                    $menu_id = absint($menu_id);
                    if ($menu_id) $menu_ids[$menu_id] = $menu_id;
                }
            }
        }
        if (function_exists('wp_get_nav_menus')) {
            $menus = wp_get_nav_menus();
            if (is_array($menus) && !is_wp_error($menus)) {
                foreach ($menus as $menu_obj) {
                    if (isset($menu_obj->term_id)) {
                        $menu_id = absint($menu_obj->term_id);
                        if ($menu_id) $menu_ids[$menu_id] = $menu_id;
                    }
                }
            }
        }

        foreach ($menu_ids as $menu_id) {
            $html = wp_nav_menu(array(
                'menu' => $menu_id,
                'container' => false,
                'fallback_cb' => false,
                'echo' => false,
                'depth' => 0,
            ));
            $items = self::get_menu_language_items(is_string($html) ? $html : '');
            $score = self::menu_language_items_score($items);
            if ($items && $score > $best_score) {
                $best_items = $items;
                $best_score = $score;
            }
        }
        // Do not redirect every inner page to / or /blr/ when only homepage
        // language links exist in the menu; better hide the switcher than mislead.
        return ($best_score > 0) ? $best_items : array();
    }

    private static function render_languages($h, $menu_html = '', $with_caption = false) {
        // First choice: ask the active multilingual plugin for the exact translated
        // object/page. This avoids falling back to language homepages from a menu.
        $native = self::get_native_languages();
        if ($native) return self::render_language_items($native, $with_caption);

        // Second choice: use page-specific RU/BY links already present in a WordPress menu.
        $items = self::get_menu_languages_automatically($menu_html);
        if ($items) return self::render_language_items($items, $with_caption);

        // Weglot/GTranslate manage their own translated routes; use their own switcher if present.
        if (function_exists('shortcode_exists') && shortcode_exists('weglot_switcher')) {
            $html = do_shortcode('[weglot_switcher]');
            if (trim((string) $html) !== '') return '<div class="orch-plugin-switcher orch-weglot-switcher">' . $html . ($with_caption ? '<span class="orch-lang-caption" style="font-weight:400">Выбор языковой версии</span>' : '') . '</div>';
        }
        if (function_exists('shortcode_exists') && shortcode_exists('gtranslate')) {
            $html = do_shortcode('[gtranslate]');
            if (trim((string) $html) !== '') return '<div class="orch-plugin-switcher orch-gtranslate-switcher">' . $html . ($with_caption ? '<span class="orch-lang-caption" style="font-weight:400">Выбор языковой версии</span>' : '') . '</div>';
        }

        // If no translated page relation is available, do not invent URLs or send visitors to the wrong language homepage.
        return '';
    }

    private static function render_a11y($enabled) {
        if (!$enabled) return '';
        // BVI WP plugin opens its real panel from any element carrying .bvi-open.
        return '<button type="button" class="a11y bvi-open" aria-label="Версия для слабовидящих"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1.5 12S5.5 5 12 5s10.5 7 10.5 7-4 7-10.5 7S1.5 12 1.5 12z"/><circle cx="12" cy="12" r="3.2" fill="currentColor"/></svg><span>Версия для слабовидящих</span></button>';
    }

}

Orchestra_Global_Header_Footer::init();
