<?php
namespace SocialPublisher;

defined('ABSPATH') || exit;

class Admin {
    
    public static function init(): void {
        add_action('admin_menu', [self::class, 'add_menu_page']);
        add_action('admin_init', [self::class, 'register_settings']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueue_assets']);
    }
    
    public static function add_menu_page(): void {
        add_menu_page(
            __('Social Publisher', 'social-publisher'),
            __('Social Publisher', 'social-publisher'),
            'manage_options',
            'social-publisher',
            [self::class, 'render_page'],
            'dashicons-share',
            80
        );
        
        add_submenu_page(
            'social-publisher',
            __('Historial', 'social-publisher'),
            __('Historial', 'social-publisher'),
            'manage_options',
            'social-publisher-log',
            [self::class, 'render_log_page']
        );
    }
    
    public static function register_settings(): void {
        $channels = social_publisher()->get_channels();
        foreach ($channels as $channel) {
            foreach ($channel->get_settings_fields() as $key => $field) {
                register_setting('social_publisher_settings', $key, [
                    'type'              => 'string',
                    'sanitize_callback' => 'sanitize_text_field',
                    'show_in_rest'      => false,
                    'default'           => '',
                ]);
            }
        }
        
        // Settings generales
        register_setting('social_publisher_settings', 'sp_message_template', [
            'type' => 'string', 'default' => '{title} — {url}',
        ]);
        register_setting('social_publisher_settings', 'sp_auto_publish', [
            'type' => 'boolean', 'default' => true,
        ]);
        register_setting('social_publisher_settings', 'sp_enable_scheduler', [
            'type' => 'boolean', 'default' => true,
        ]);
    }
    
    public static function enqueue_assets(string $hook): void {
        if (str_contains($hook, 'social-publisher')) {
            wp_add_inline_style('dashicons', '
                .sp-settings-section { background: #fff; padding: 20px; margin: 20px 0; border: 1px solid #c3c4c7; border-radius: 4px; }
                .sp-settings-section h2 { margin-top: 0; border-bottom: 1px solid #eee; padding-bottom: 10px; }
                .sp-channel-card { background: #f0f6fc; padding: 15px; border-left: 4px solid #2271b1; margin: 10px 0; border-radius: 0 4px 4px 0; }
                .sp-channel-card.active { border-left-color: #46b450; }
                .sp-channel-card.inactive { border-left-color: #dc3232; }
                .sp-log-row { padding: 8px 0; border-bottom: 1px solid #f0f0f0; display: flex; gap: 15px; align-items: center; }
                .sp-log-row .sp-status { display: inline-block; padding: 2px 8px; border-radius: 3px; font-size: 11px; text-transform: uppercase; font-weight: 600; }
                .sp-log-row .sp-status.ok { background: #46b450; color: #fff; }
                .sp-log-row .sp-status.fail { background: #dc3232; color: #fff; }
                .sp-test-publish { margin-top: 10px; }
            ');
        }
    }
    
    public static function render_page(): void {
        if (!current_user_can('manage_options')) return;
        
        $active_tab = $_GET['tab'] ?? 'settings';
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Social Publisher', 'social-publisher'); ?></h1>
            
            <nav class="nav-tab-wrapper">
                <a href="?page=social-publisher&tab=settings" class="nav-tab <?php echo $active_tab === 'settings' ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e('Configuración', 'social-publisher'); ?>
                </a>
                <a href="?page=social-publisher&tab=channels" class="nav-tab <?php echo $active_tab === 'channels' ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e('Canales', 'social-publisher'); ?>
                </a>
                <a href="?page=social-publisher&tab=test" class="nav-tab <?php echo $active_tab === 'test' ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e('Probar', 'social-publisher'); ?>
                </a>
            </nav>
            
            <?php
            if ($active_tab === 'channels') {
                self::render_channels_tab();
            } elseif ($active_tab === 'test') {
                self::render_test_tab();
            } else {
                self::render_settings_tab();
            }
            ?>
        </div>
        <?php
    }
    
    private static function render_settings_tab(): void {
        if (isset($_POST['submit'])) {
            echo '<div class="notice notice-success"><p>' . esc_html__('Ajustes guardados.', 'social-publisher') . '</p></div>';
        }
        ?>
        <form method="post" action="options.php">
            <?php settings_fields('social_publisher_settings'); ?>
            
            <div class="sp-settings-section">
                <h2><?php esc_html_e('Configuración general', 'social-publisher'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php esc_html_e('Publicación automática', 'social-publisher'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="sp_auto_publish" value="1" <?php checked(get_option('sp_auto_publish', true)); ?> />
                                <?php esc_html_e('Publicar automáticamente al publicar una entrada', 'social-publisher'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Programación', 'social-publisher'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="sp_enable_scheduler" value="1" <?php checked(get_option('sp_enable_scheduler', true)); ?> />
                                <?php esc_html_e('Activar programación de entradas', 'social-publisher'); ?>
                            </label>
                            <p class="description"><?php esc_html_e('Publica automáticamente las entradas programadas cuando se publican.', 'social-publisher'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Plantilla del mensaje', 'social-publisher'); ?></th>
                        <td>
                            <input type="text" name="sp_message_template" value="<?php echo esc_attr(get_option('sp_message_template', '{title} — {url}')); ?>" class="regular-text" />
                            <p class="description">
                                <?php esc_html_e('Usa: {title}, {excerpt}, {url}, {date}, {author}', 'social-publisher'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
            </div>
            
            <?php
            $channels = social_publisher()->get_channels();
            foreach ($channels as $channel) {
                echo '<div class="sp-settings-section">';
                echo '<h2>' . esc_html($channel->get_name()) . '</h2>';
                echo '<table class="form-table">';
                foreach ($channel->get_settings_fields() as $key => $field) {
                    $value = get_option($key, '');
                    echo '<tr>';
                    echo '<th scope="row"><label for="' . esc_attr($key) . '">' . esc_html($field['title']) . '</label></th>';
                    echo '<td>';
                    if ($field['type'] === 'password') {
                        echo '<input type="password" id="' . esc_attr($key) . '" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '" class="regular-text" />';
                    } else {
                        echo '<input type="text" id="' . esc_attr($key) . '" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '" class="regular-text" />';
                    }
                    if (!empty($field['description'])) {
                        echo '<p class="description">' . esc_html($field['description']) . '</p>';
                    }
                    echo '</td>';
                    echo '</tr>';
                }
                echo '</table>';
                echo '</div>';
            }
            
            submit_button();
            ?>
        </form>
        <?php
    }
    
    private static function render_channels_tab(): void {
        $channels = social_publisher()->get_channels();
        if (empty($channels)) {
            echo '<div class="notice notice-warning"><p>' . esc_html__('No hay canales disponibles.', 'social-publisher') . '</p></div>';
        }
        foreach ($channels as $channel) {
            $available = $channel->is_available();
            $class = $available ? 'active' : 'inactive';
            echo '<div class="sp-channel-card ' . $class . '">';
            echo '<h3>' . esc_html($channel->get_name()) . '</h3>';
            echo '<p>' . ($available
                ? '<span style="color:#46b450;">✅ ' . esc_html__('Configurado y operativo', 'social-publisher') . '</span>'
                : '<span style="color:#dc3232;">❌ ' . esc_html__('No configurado — ve a Ajustes', 'social-publisher') . '</span>')
                . '</p>';
            echo '</div>';
        }
    }
    
    private static function render_test_tab(): void {
        $channels = social_publisher()->get_channels();
        ?>
        <div class="sp-settings-section">
            <h2><?php esc_html_e('Prueba de publicación', 'social-publisher'); ?></h2>
            <p><?php esc_html_e('Selecciona una entrada reciente y haz clic en "Publicar en redes" para probar la integración.', 'social-publisher'); ?></p>
            
            <form method="post">
                <?php wp_nonce_field('sp_test_publish', 'sp_test_nonce'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php esc_html_e('Entrada', 'social-publisher'); ?></th>
                        <td>
                            <?php
                            wp_dropdown_pages([
                                'post_type' => 'post',
                                'name' => 'sp_test_post_id',
                                'show_option_none' => __('Seleccionar entrada...', 'social-publisher'),
                                'option_none_value' => '',
                                'selected' => $_POST['sp_test_post_id'] ?? '',
                            ]);
                            ?>
                        </td>
                    </tr>
                </table>
                <p class="sp-test-publish">
                    <button type="submit" name="sp_do_test" class="button button-primary">
                        <?php esc_html_e('🚀 Publicar en redes', 'social-publisher'); ?>
                    </button>
                </p>
            </form>
            
            <?php
            if (isset($_POST['sp_do_test']) && check_admin_referer('sp_test_publish', 'sp_test_nonce')) {
                $post_id = intval($_POST['sp_test_post_id'] ?? 0);
                if ($post_id > 0) {
                    echo '<h3>' . esc_html__('Resultado:', 'social-publisher') . '</h3>';
                    $publisher = Publisher::instance();
                    $results = $publisher->publish_post($post_id, true);
                    foreach ($results as $channel_id => $result) {
                        $icon = $result['success'] ? '✅' : '❌';
                        echo '<p>' . $icon . ' <strong>' . esc_html($channel_id) . '</strong>: ';
                        echo $result['success']
                            ? esc_html__('Publicado! ID: ', 'social-publisher') . esc_html($result['post_id'])
            : esc_html($result['error']);
                        echo '</p>';
                    }
                }
            }
            ?>
        </div>
        <?php
    }
    
    public static function render_log_page(): void {
        $logs = get_option('sp_publish_log', []);
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Historial de publicaciones', 'social-publisher'); ?></h1>
            <?php if (empty($logs)): ?>
                <p><?php esc_html_e('No hay publicaciones registradas todavía.', 'social-publisher'); ?></p>
            <?php else: ?>
                <p><button id="sp-clear-log" class="button"><?php esc_html_e('Limpiar historial', 'social-publisher'); ?></button></p>
                <div style="max-height: 500px; overflow-y: auto; background: #fff; padding: 15px; border: 1px solid #c3c4c7;">
                    <?php foreach (array_reverse($logs) as $log): ?>
                        <div class="sp-log-row">
                            <span class="sp-status <?php echo $log['success'] ? 'ok' : 'fail'; ?>">
                                <?php echo $log['success'] ? 'OK' : 'FAIL'; ?>
                            </span>
                            <span style="min-width:120px; color:#666;"><?php echo esc_html($log['time']); ?></span>
                            <span style="min-width:80px; font-weight:600;"><?php echo esc_html($log['channel']); ?></span>
                            <span style="flex:1;"><?php echo esc_html($log['title']); ?></span>
                            <span style="min-width:80px; font-size:11px; color:#999;">Post #<?php echo intval($log['post_id']); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <script>
                document.getElementById('sp-clear-log')?.addEventListener('click', async function() {
                    if (confirm('<?php echo esc_js(__('¿Borrar todo el historial?', 'social-publisher')); ?>')) {
                        const r = await fetch(ajaxurl, {
                            method: 'POST',
                            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                            body: 'action=sp_clear_log&_wpnonce=<?php echo wp_create_nonce('sp_clear_log'); ?>'
                        });
                        location.reload();
                    }
                });
                </script>
            <?php endif; ?>
        </div>
        <?php
    }
}
