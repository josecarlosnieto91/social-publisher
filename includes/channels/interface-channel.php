<?php
namespace SocialPublisher\Channels;

defined('ABSPATH') || exit;

interface ChannelInterface {
    public function get_id(): string;
    public function get_name(): string;
    public function is_available(): bool;
    public function publish(int $post_id, string $message, string $url, string $image_url = ''): array;
    public function get_settings_fields(): array;
    public function validate_settings(array $settings): array;
}
