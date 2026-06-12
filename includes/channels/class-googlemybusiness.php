<?php
namespace SocialPublisher\Channels;

defined('ABSPATH') || exit;

class Googlemybusiness implements ChannelInterface {
    
    public function get_id(): string { return 'googlemybusiness'; }
    
    public function get_name(): string {
        return __('Google My Business', 'social-publisher');
    }
    
    public function is_available(): bool {
        return !empty(get_option('sp_gmb_token', '')) && !empty(get_option('sp_gmb_location', ''));
    }
    
    public function publish(int $post_id, string $message, string $url, string $image_url = ''): array {
        $token = get_option('sp_gmb_token', '');
        $location = get_option('sp_gmb_location', ''); // accounts/{accountId}/locations/{locationId}
        
        if (empty($token) || empty($location)) {
            return ['success' => false, 'error' => __('Token o ubicación de GMB no configurados.', 'social-publisher')];
        }
        
        $summary = html_entity_decode(wp_trim_words($message, 50));
        
        $body = [
            'summary'      => mb_substr($summary, 0, 1500),
            'callToAction' => [
                'actionType' => 'LEARN_MORE',
                'url'        => $url,
            ],
            'topicType'    => 'STANDARD',
            'alertType'    => 'UNSPECIFIED_ALERT_TYPE',
        ];
        
        if (!empty($image_url)) {
            $body['media'][] = [
                'mediaFormat' => 'PHOTO',
                'sourceUrl'   => $image_url,
            ];
        }
        
        $api_url = "https://mybusiness.googleapis.com/v4/{$location}/localPosts";
        
        $response = wp_remote_post($api_url, [
            'headers' => [
                'Authorization' => "Bearer {$token}",
                'Content-Type'  => 'application/json',
            ],
            'body'    => wp_json_encode($body),
            'timeout' => 30,
        ]);
        
        if (is_wp_error($response)) {
            return ['success' => false, 'error' => $response->get_error_message()];
        }
        
        $http_code = wp_remote_retrieve_response_code($response);
        $resp_body = json_decode(wp_remote_retrieve_body($response), true);
        
        if ($http_code >= 200 && $http_code < 300 && isset($resp_body['name'])) {
            return ['success' => true, 'post_id' => $resp_body['name']];
        }
        
        $error = $resp_body['error']['message'] ?? __('Error desconocido de GMB API.', 'social-publisher');
        return ['success' => false, 'error' => $error];
    }
    
    public function get_settings_fields(): array {
        return [
            'sp_gmb_token' => [
                'title'       => __('Access Token (OAuth 2.0)', 'social-publisher'),
                'type'        => 'password',
                'description' => __('Token de Google con permisos https://www.googleapis.com/auth/business.manage.', 'social-publisher'),
            ],
            'sp_gmb_location' => [
                'title'       => __('Location ID', 'social-publisher'),
                'type'        => 'text',
                'description' => __('Formato: accounts/{accountId}/locations/{locationId}', 'social-publisher'),
            ],
        ];
    }
    
    public function validate_settings(array $settings): array {
        $errors = [];
        if (empty($settings['sp_gmb_token'])) {
            $errors[] = __('El token de Google es obligatorio.', 'social-publisher');
        }
        if (empty($settings['sp_gmb_location'])) {
            $errors[] = __('El Location ID de GMB es obligatorio.', 'social-publisher');
        }
        return $errors;
    }
}
