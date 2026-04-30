<?php
/**
 * Feature Manager - Özellik Yönetim Sistemi [TEMİZ SÜRÜM]
 * Version: 3.0.0
 */

defined('ABSPATH') or die('Yönetim güçleri burada!');

class FeatureManager {
    
    private $base_path;
    private $features;
    
    public function __construct() {
        $this->base_path = '/masal-panel/modules/universal-editor';
        $this->features = $this->define_features();
        $this->init_hooks();
    }
    
    private function init_hooks() {
        add_action('wp_ajax_toggle_feature', array($this, 'ajax_toggle_feature'));
        add_action('init', array($this, 'load_features'), 5);
    }
    
    /**
     * SADECE VAR OLAN DOSYALAR
     */
    private function define_features() {
        return array(
            'ai_writer' => array(
                'name' => 'AI Writer',
                'description' => 'AI destekli içerik üretimi',
                'category' => 'ai',
                'status' => 'active',
                'path' => '/features/AI-writer/AI-writer.php',
                'class' => 'UniversalEditor_AIWriter',
                'icon' => '🤖',
            ),
            'seo_analyzer' => array(
                'name' => 'SEO Analyzer',
                'description' => 'Real-time SEO analiz, öneri sistemi',
                'category' => 'seo',
                'status' => 'active',
                'path' => '/features/SEO-analyzer/SEO-analyzer.php',
                'class' => 'UniversalEditor_SEOAnalyzer',
                'icon' => '📈',
            ),
            'frame_styler' => array(
                'name' => 'Frame Styler',
                'description' => 'Görsel çerçeve stilleri, CSS3 efektleri',
                'category' => 'media',
                'status' => 'active',
                'path' => '/features/frame-styler/frame-styler.php',
                'class' => 'UniversalEditor_FrameStyler',
                'icon' => '🖼️',
            ),
            'media_core' => array(
                'name' => 'Media Manager',
                'description' => 'Akıllı medya yönetimi',
                'category' => 'media',
                'status' => 'active',
                'path' => '/core/media-manager.php',
                'class' => 'UniversalEditor_MediaManager',
                'icon' => '📸',
            ),
            'feature_core' => array(
                'name' => 'Feature Core',
                'description' => 'Temel özellik yönetimi',
                'category' => 'core',
                'status' => 'active',
                'path' => '/core/feature-manager.php',
                'class' => 'FeatureManager',
                'icon' => '⚙️',
            ),
            'ytc_core' => array(
                'name' => 'YTC Adapter',
                'description' => 'YTC entegrasyonu',
                'category' => 'core',
                'status' => 'active',
                'path' => '/core/ytc-adapter.php',
                'class' => 'UniversalEditor_YTCAdapter',
                'icon' => '🔌',
            ),
            'ai_seo_core' => array(
                'name' => 'AI SEO Adapter',
                'description' => 'AI SEO entegrasyonu',
                'category' => 'core',
                'status' => 'active',
                'path' => '/core/ai-seo-adapter.php',
                'class' => 'UE_AI_SEO_Adapter',
                'icon' => '🧠',
            )
        );
    }
    
    public function load_features() {
        if (!is_admin()) return;
        
        foreach ($this->features as $feature_id => $feature) {
            if ($feature['status'] !== 'active') continue;
            
            $full_path = ABSPATH . $this->base_path . $feature['path'];
            
            if (file_exists($full_path)) {
                require_once $full_path;
            }
        }
    }
    
    public function ajax_toggle_feature() {
        check_ajax_referer('cosmic_editor_nonce', 'nonce');
        
        $feature_id = sanitize_text_field($_POST['feature_id']);
        $status = sanitize_text_field($_POST['status']);
        
        if (!isset($this->features[$feature_id])) {
            wp_send_json_error('Geçersiz özellik ID.');
        }
        
        $this->features[$feature_id]['status'] = $status;
        wp_send_json_success('Özellik durumu güncellendi');
    }
}

// SADECE BİR KERE BAŞLAT
if (!function_exists('init_feature_manager')) {
    function init_feature_manager() {
        new FeatureManager();
    }
    add_action('plugins_loaded', 'init_feature_manager');
}