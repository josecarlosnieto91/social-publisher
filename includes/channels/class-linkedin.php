<?php
namespace SocialPublisher\Channels;

defined('ABSPATH') || exit;

class Linkedin implements ChannelInterface {
    
    public function get_id(): string { return 'linkedin'; }
    
    public function get_name(): string {
        return __('LinkedIn', 'social-publisher');
    }
    
    public function is_available(): bool {
        return !empty(get_option('sp_linkedin_token', '')) && !empty(get_option('sp_linkedin_urn', ''));
    }
    
    public function publish(int $post_id, string $message, string $url, string $image_url = ''): array {
        $token = get_option('sp_linkedin_token', '');
        $urn = get_option('sp_linkedin_urn', ''); // Person o Company URN (ej: urn:li:person:xxx)
        
        if (empty($token) || empty($urn)) {
            return ['success' => false, 'error' => __('Token o URN de LinkedIn no configurados.', 'social-publisher')];
        }
        
        $author = str_starts_with($urn, 'urn:li:organization') ? 'urn:li:organization' : 'urn:li:person';
        
        $body = [
            'author' => $urn,
            'lifecycleState' => 'PUBLISHED',
            'specificContent' => [
                'com.linkedin.ugc.ShareContent' => [
                    'shareCommentary' => [
                        'text' => substr($message, 0, 3000),
                    ],
                    'shareMediaCategory' => 'ARTICLE',
                ],
            ],
            'visibility' => [
                'com.linkedin.ugc.MemberNetworkVisibility' => 'PUBLIC',
            ],
        ];
        
        // Añadir URL como artículo
        $body['specificContent']['com.linkedin.ugc.ShareContent']['media'][] = [
            'status' => 'READY',
            'description' => [
                'text' => substr(wp_trim_words($message, 30), 0, 256),
            ],
            'originalUrl' => $url,
        ];
        
        $response = wp_remote_post('https://api.linkedin.com/v2/ugcPosts', [
            'headers' => [
                'Authorization' => "Bearer {$token}",
                'Content-Type'  => 'application/json',
                'X-Restli-Protocol-Version' => '2.0.0',
            ],
            'body'    => wp_json_encode($body),
            'timeout' => 30,
        ]);
        
        if (is_wp_error($response)) {
            return ['success' => false, 'error' => $response->get_error_message()];
        }
        
        $http_code = wp_remote_retrieve_response_code($response);
        $body_resp = json_decode(wp_remote_retrieve_body($response), true);
        
        if ($http_code >= 200 && $http_code < 300) {
            $activity = $body_resp['id'] ?? '';
            return ['success' => true, 'post_id' => $activity];
        }
        
        $error = $body_resp['message'] ?? __('Error desconocido de LinkedIn API.', 'social-publisher');
        return ['success' => false, 'error' => $error];
    }
    
    public function get_settings_fields(): array {
        return [
            'sp_linkedin_token' => [
                'title'       => __('Access Token (OAuth 2.0)', 'social-publisher'),
                'type'        => 'password',
                'description' => __('Token de LinkedIn con permisos w_organization_social o w_member_social.', 'social-publisher'),
            ],
            'sp_linkedin_urn' => [
                'title'       => __('URN de perfil/página', 'social-publisher'),
                'type'        => 'text',
                'description' => __('Ej: urn:li:person:abc123 o urn:li:organization:xyz456', 'social-publisher'),
            ],
        ];
    }
    
    public function validate_settings(array $settings): array {
        $errors = [];
        if (empty($settings['sp_linkedin_token'])) {
            $errors[] = __('El token de LinkedIn es obligatorio.', 'social-publisher');
        }
        if (empty($settings['sp_linkedin_urn'])) {
            $errors[] = __('La URN de LinkedIn es obligatoria.', 'social-publisher');
        }
        return $errors;
    }
}
