<?php
namespace SocialPublisher;

defined('ABSPATH') || exit;

require_once SP_PLUGIN_DIR . 'includes/channels/interface-channel.php';
require_once SP_PLUGIN_DIR . 'includes/channels/class-facebook.php';
require_once SP_PLUGIN_DIR . 'includes/class-admin.php';
require_once SP_PLUGIN_DIR . 'includes/class-publisher.php';
require_once SP_PLUGIN_DIR . 'includes/class-scheduler.php';

class Plugin {
    private array $channels = [];
    
    public function __construct() {
        $this->load_channels();
        Admin::init();
        Publisher::init($this->channels);
        Scheduler::init();
        
        add_action('plugins_loaded', [$this, 'load_textdomain']);
    }
    
    public function load_textdomain(): void {
        load_plugin_textdomain('social-publisher', false, dirname(plugin_basename(SP_PLUGIN_FILE ?? __FILE__)) . '/languages');
    }
    
    private function load_channels(): void {
        $channel_files = glob(SP_PLUGIN_DIR . 'includes/channels/class-*.php');
        foreach ($channel_files as $file) {
            $class_name = basename($file, '.php');
            $class_name = str_replace('class-', 'SocialPublisher\\Channels\\', $class_name);
            $class_name = str_replace('-', '_', $class_name);
            if (class_exists($class_name)) {
                $channel = new $class_name();
                if ($channel->is_available()) {
                    $this->channels[$channel->get_id()] = $channel;
                }
            }
        }
    }
    
    public function get_channels(): array {
        return $this->channels;
    }
}
