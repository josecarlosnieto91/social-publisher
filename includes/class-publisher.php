<?php
namespace SocialPublisher;

defined('ABSPATH') || exit;

class Publisher {
    private static ?Publisher $instance = null;
    private array $channels = [];
    
    public static function init(array $channels): void {
        if (null === self::$instance) {
            self::$instance = new self($channels);
        }
        add_action('publish_post', [self::$instance, 'on_publish_post'], 10, 2);
        add_action('future_to_publish', [self::$instance, 'on_scheduled_publish'], 10, 1);
        add_action('wp_ajax_sp_test_publish', [self::$instance, 'ajax_test_publish']);
        add_action('wp_ajax_sp_clear_log', [self::$instance, 'ajax_clear_log']);
    }
    
    public static function instance(): ?Publisher {
        return self::$instance;
    }
    
    public function __construct(array $channels) {
        $this->channels = $channels;
    }
    
    public function on_publish_post(int $post_id, \WP_Post $post): void {
        // Evitar duplicados en autoguardados o revisiones
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (wp_is_post_revision($post_id)) return;
        if (wp_is_post_autosave($post_id)) return;
        
        // Solo publicaciones programadas o inmediatas
        if ($post->post_status !== 'publish') return;
        
        // Verificar si ya se publicó
        if (get_post_meta($post_id, '_sp_published', true)) return;
        
        // Verificar auto-publish
        if (!get_option('sp_auto_publish', true)) return;
        
        $this->publish_post($post_id);
    }
    
    public function on_scheduled_publish(\WP_Post $post): void {
        if (!get_option('sp_enable_scheduler', true)) return;
        $this->publish_post($post->ID);
    }
    
    public function publish_post(int $post_id, bool $force = false): array {
        $post = get_post($post_id);
        if (!$post || $post->post_type !== 'post') {
            return [];
        }
        
        // Si ya se publicó y no es forzado, salir
        if (!$force && get_post_meta($post_id, '_sp_published', true)) {
            return [];
        }
        
        $message = $this->build_message($post);
        $url = get_permalink($post);
        $image_url = $this->get_featured_image($post);
        $results = [];
        
        foreach ($this->channels as $channel_id => $channel) {
            if (!$channel->is_available()) continue;
            
            $result = $channel->publish($post_id, $message, $url, $image_url);
            $results[$channel_id] = $result;
            
            $this->log_publish([
                'post_id'  => $post_id,
                'title'    => $post->post_title,
                'channel'  => $channel->get_name(),
                'success'  => $result['success'],
                'time'     => current_time('mysql'),
                'response' => $result['post_id'] ?? $result['error'] ?? '',
            ]);
        }
        
        if (!empty($results)) {
            update_post_meta($post_id, '_sp_published', true);
            update_post_meta($post_id, '_sp_publish_results', $results);
        }
        
        return $results;
    }
    
    private function build_message(\WP_Post $post): string {
        $template = get_option('sp_message_template', '{title} — {url}');
        $replacements = [
            '{title}'   => $post->post_title,
            '{excerpt}' => wp_trim_words(get_the_excerpt($post) ?: $post->post_title, 20),
            '{url}'     => get_permalink($post),
            '{date}'    => get_the_date('', $post),
            '{author}'  => get_the_author_meta('display_name', $post->post_author),
        ];
        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }
    
    private function get_featured_image(\WP_Post $post): string {
        $thumb_id = get_post_thumbnail_id($post);
        if (!$thumb_id) return '';
        $image = wp_get_attachment_image_src($thumb_id, 'large');
        return $image ? $image[0] : '';
    }
    
    private function log_publish(array $entry): void {
        $logs = get_option('sp_publish_log', []);
        $logs[] = $entry;
        // Mantener solo los últimos 200 registros
        if (count($logs) > 200) {
            $logs = array_slice($logs, -200);
        }
        update_option('sp_publish_log', $logs, false);
    }
    
    public function ajax_test_publish(): void {
        check_ajax_referer('sp_test_publish', '_wpnonce');
        if (!current_user_can('manage_options')) wp_die(-1);
        
        $post_id = intval($_POST['post_id'] ?? 0);
        $results = $this->publish_post($post_id, true);
        wp_send_json($results);
    }
    
    public function ajax_clear_log(): void {
        check_ajax_referer('sp_clear_log', '_wpnonce');
        if (!current_user_can('manage_options')) wp_die(-1);
        delete_option('sp_publish_log');
        wp_send_json(['success' => true]);
    }
}
