<?php
namespace SocialPublisher\Channels;

defined('ABSPATH') || exit;

class Facebook implements ChannelInterface {
    
    public function get_id(): string {
        return 'facebook';
    }
    
    public function get_name(): string {
        return __('Facebook / Instagram', 'social-publisher');
    }
    
    public function is_available(): bool {
        $token = $this->get_token();
        $page_id = $this->get_page_id();
        return !empty($token) && !empty($page_id);
    }
    
    public function publish(int $post_id, string $message, string $url, string $image_url = ''): array {
        $token = $this->get_token();
        $page_id = $this->get_page_id();
        
        if (empty($token) || empty($page_id)) {
            return ['success' => false, 'error' => __('Token o Page ID no configurados.', 'social-publisher')];
        }
        
        $api_url = "https://graph.facebook.com/v22.0/{$page_id}/feed";
        
        $data = [
            'message'       => $message,
            'link'          => $url,
            'access_token'  => $token,
        ];
        
        if (!empty($image_url)) {
            $data['picture'] = $image_url;
        }
        
        $response = wp_remote_post($api_url, [
            'body'    => $data,
            'timeout' => 30,
        ]);
        
        if (is_wp_error($response)) {
            return ['success' => false, 'error' => $response->get_error_message()];
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        $http_code = wp_remote_retrieve_response_code($response);
        
        if ($http_code >= 200 && $http_code < 300 && isset($body['id'])) {
            return [
                'success'  => true,
                'post_id'  => $body['id'],
                'networks' => 'facebook' . ($this->instagram_linked() ? '+instagram' : ''),
            ];
        }
        
        $error_msg = $body['error']['message'] ?? __('Error desconocido de Meta API.', 'social-publisher');
        return ['success' => false, 'error' => $error_msg];
    }
    
    public function get_settings_fields(): array {
        return [
            'sp_facebook_token' => [
                'title'       => __('Token de Acceso (Page Access Token)', 'social-publisher'),
                'type'        => 'password',
                'description' => __('Token de página de Facebook con permisos pages_manage_posts y pages_read_engagement.', 'social-publisher'),
            ],
            'sp_facebook_page_id' => [
                'title'       => __('ID de la Página de Facebook', 'social-publisher'),
                'type'        => 'text',
                'description' => __('ID numérico de tu página de Facebook.', 'social-publisher'),
            ],
            'sp_instagram_business_id' => [
                'title'       => __('ID de Instagram Business (opcional)', 'social-publisher'),
                'type'        => 'text',
                'description' => __('Si tu Instagram está vinculado a la página de Facebook, se publicará también allí. Déjalo vacío si no lo sabes.', 'social-publisher'),
            ],
        ];
    }
    
    public function validate_settings(array $settings): array {
        $errors = [];
        if (empty($settings['sp_facebook_token'])) {
            $errors[] = __('El token de Facebook es obligatorio.', 'social-publisher');
        }
        if (empty($settings['sp_facebook_page_id'])) {
            $errors[] = __('El ID de página de Facebook es obligatorio.', 'social-publisher');
        }
        return $errors;
    }
    
    private function get_token(): string {
        return get_option('sp_facebook_token', '');
    }
    
    private function get_page_id(): string {
        return get_option('sp_facebook_page_id', '');
    }
    
    private function instagram_linked(): bool {
        return !empty(get_option('sp_instagram_business_id', ''));
    }
}
