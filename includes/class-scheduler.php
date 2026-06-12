<?php
namespace SocialPublisher;

defined('ABSPATH') || exit;

class Scheduler {
    
    public static function init(): void {
        add_filter('cron_schedules', [self::class, 'add_cron_interval']);
        add_action('sp_retry_failed_posts', [self::class, 'retry_failed']);
        
        if (!wp_next_scheduled('sp_retry_failed_posts')) {
            wp_schedule_event(time(), 'hourly', 'sp_retry_failed_posts');
        }
    }
    
    public static function add_cron_interval(array $schedules): array {
        $schedules['every_15min'] = [
            'interval' => 900,
            'display'  => __('Cada 15 minutos', 'social-publisher'),
        ];
        return $schedules;
    }
    
    /**
     * Reintenta publicar posts que fallaron en su publicación inicial.
     */
    public static function retry_failed(): void {
        $failed_logs = get_option('sp_publish_log', []);
        $failed_posts = [];
        
        foreach ($failed_logs as $log) {
            if (!$log['success'] && !empty($log['post_id'])) {
                $failed_posts[$log['post_id']] = ($failed_posts[$log['post_id']] ?? 0) + 1;
            }
        }
        
        // Reintentar posts que fallaron, máximo 1 vez cada uno
        foreach ($failed_posts as $post_id => $count) {
            if ($count > 1) continue; // Ya se reintentó
            $post = get_post($post_id);
            if ($post && $post->post_status === 'publish') {
                Publisher::instance()->publish_post($post_id, true);
            }
        }
    }
    
    /**
     * Programa el publish de un post para una fecha específica.
     */
    public static function schedule_for(int $post_id, string $datetime): bool {
        $timestamp = strtotime($datetime);
        if ($timestamp === false || $timestamp <= time()) {
            return false;
        }
        
        wp_schedule_single_event($timestamp, 'sp_scheduled_publish', [$post_id]);
        update_post_meta($post_id, '_sp_scheduled_publish', $datetime);
        
        return true;
    }
    
    public static function cancel_schedule(int $post_id): void {
        wp_clear_scheduled_hook('sp_scheduled_publish', [$post_id]);
        delete_post_meta($post_id, '_sp_scheduled_publish');
    }
}
