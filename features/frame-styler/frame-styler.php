<?php
/**
 * Universal Editor - Frame Styler Module
 * TÜM SOSYAL MEDYA + HABER FRAME SİSTEMİ
 */

if (!defined('ABSPATH')) {
    exit;
}

define('COSMIC_FRAME_DEBUG', true);

// ========== CLASS TANIMI ==========
if (!class_exists('UniversalEditor_FrameStyler')) {
    
    class UniversalEditor_FrameStyler {
        
        private static $instance = null;
        private $frame_blocks = array();
        
        public static function getInstance() {
            if (self::$instance === null) {
                self::$instance = new self();
                error_log("✅ UniversalEditor_FrameStyler instance oluşturuldu!");
            }
            return self::$instance;
        }
        
        public function __construct() {
            error_log("🎯 UniversalEditor_FrameStyler constructor çalıştı!");
            $this->register_frame_blocks();
            $this->init_hooks();
        }
        
    
        
        private function register_frame_blocks() {
            $this->frame_blocks = array(
                'twitter_embed' => array(
                    'name' => '🐦 X (Twitter) Embed',
                    'description' => 'Gerçek X/Twitter embed ile orijinal paylaşım',
                    'category' => 'social_frames',
                    'icon' => '🐦',
                    'content' => '[social_frame platform="twitter" url="https://twitter.com/example/status/1234567890"]',
                    'preview' => '<div class="cosmic-block-preview" style="border:2px solid #1DA1F2; border-radius:12px; padding:20px; background:linear-gradient(135deg,#f0f9ff,#e0f2fe); margin:10px 0;">🐦 X/Twitter Embed - Orijinal paylaşım görüntülenecek</div>'
                ),
                'instagram_frame' => array(
                    'name' => '📷 Instagram Frame', 
                    'description' => 'Instagram gönderileri için özel frame',
                    'category' => 'social_frames',
                    'icon' => '📷',
                    'content' => '[social_frame platform="instagram" url="https://instagram.com/p/example"]',
                    'preview' => '<div class="cosmic-block-preview" style="border:2px solid #E4405F; border-radius:12px; padding:20px; background:linear-gradient(135deg,#fdf2f8,#fce7f3); margin:10px 0;">📷 Instagram Frame - Gradient tasarım</div>'
                ),
                'youtube_frame' => array(
                    'name' => '📺 YouTube Frame',
                    'description' => 'YouTube videoları için özel frame',
                    'category' => 'social_frames',
                    'icon' => '📺',
                    'content' => '[social_frame platform="youtube" url="https://youtube.com/watch?v=example"]',
                    'preview' => '<div class="cosmic-block-preview" style="border:2px solid #FF0000; border-radius:12px; padding:20px; background:linear-gradient(135deg,#fef2f2,#fee2e2); margin:10px 0;">📺 YouTube Frame - Video önizleme</div>'
                ),
                'tiktok_frame' => array(
                    'name' => '🎵 TikTok Frame',
                    'description' => 'TikTok paylaşımları için modern frame',
                    'category' => 'social_frames',
                    'icon' => '🎵',
                    'content' => '[social_frame platform="tiktok" url="https://tiktok.com/@example/video/123"]',
                    'preview' => '<div class="cosmic-block-preview" style="border:2px solid #000000; border-radius:12px; padding:20px; background:linear-gradient(135deg,#f1f5f9,#e2e8f0); margin:10px 0;">🎵 TikTok Frame - Siyah tema</div>'
                ),
                'linkedin_frame' => array(
                    'name' => '💼 LinkedIn Frame',
                    'description' => 'Profesyonel LinkedIn paylaşımları',
                    'category' => 'social_frames',
                    'icon' => '💼',
                    'content' => '[social_frame platform="linkedin" url="https://linkedin.com/posts/example"]',
                    'preview' => '<div class="cosmic-block-preview" style="border:2px solid #0077B5; border-radius:12px; padding:20px; background:linear-gradient(135deg,#f0f9ff,#e0f2fe); margin:10px 0;">💼 LinkedIn Frame - Profesyonel tasarım</div>'
                ),
                'facebook_frame' => array(
                    'name' => '👥 Facebook Frame',
                    'description' => 'Facebook paylaşımları için frame',
                    'category' => 'social_frames',
                    'icon' => '👥',
                    'content' => '[social_frame platform="facebook" url="https://facebook.com/example/posts/123"]',
                    'preview' => '<div class="cosmic-block-preview" style="border:2px solid #1877F2; border-radius:12px; padding:20px; background:linear-gradient(135deg,#f0f9ff,#e0f2fe); margin:10px 0;">👥 Facebook Frame - Mavi tema</div>'
                ),
                'auto_news' => array(
                    'name' => '📰 Auto Haber Frame',
                    'description' => 'Haber linki ver, otomatik çerçeve oluştursun',
                    'category' => 'news_frames',
                    'icon' => '📰',
                    'content' => '[auto_frame url="https://www.bbc.com/news/world-europe-123456" type="news"]',
                    'preview' => '<div class="cosmic-block-preview" style="border:2px solid #059669; border-radius:10px; padding:15px; background:#f0fdf4; margin:10px 0;"><div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;"><span style="font-size:18px;">📰</span><strong>Auto Haber Frame</strong></div><p style="margin:0; color:#666; font-size:12px;">Haber linki verildiğinde otomatik çerçeve oluşacak</p></div>'
                ),
                'breaking_news' => array(
                    'name' => '🚨 Breaking News',
                    'description' => 'Acil haberler için kırmızı frame',
                    'category' => 'news_frames',
                    'icon' => '🚨',
                    'content' => '[news_frame type="breaking" title="SON DAKİKA"]Önemli haber içeriği buraya...[/news_frame]',
                    'preview' => '<div class="cosmic-block-preview" style="border:2px solid #dc2626; border-radius:8px; padding:15px; background:#fef2f2; margin:10px 0;"><div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;"><span style="font-size:16px;">🚨</span><strong style="color:#dc2626;">SON DAKİKA</strong></div><p style="margin:0; color:#666; font-size:12px;">Acil haber içeriği</p></div>'
                ),
                'news_alert' => array(
                    'name' => '📢 Haber Duyurusu',
                    'description' => 'Mavi tema ile haber duyurusu',
                    'category' => 'news_frames',
                    'icon' => '📢',
                    'content' => '[news_frame type="alert" title="ÖNEMLİ DUYURU"]Haber duyurusu içeriği...[/news_frame]',
                    'preview' => '<div class="cosmic-block-preview" style="border:2px solid #2563eb; border-radius:8px; padding:15px; background:#dbeafe; margin:10px 0;"><div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;"><span style="font-size:16px;">📢</span><strong style="color:#2563eb;">ÖNEMLİ DUYURU</strong></div><p style="margin:0; color:#666; font-size:12px;">Haber duyurusu içeriği</p></div>'
                ),
                'news_info' => array(
                    'name' => 'ℹ️ Haber Bilgi',
                    'description' => 'Yeşil tema ile haber bilgisi',
                    'category' => 'news_frames',
                    'icon' => 'ℹ️',
                    'content' => '[news_frame type="info" title="HABER BİLGİSİ"]Haber detayları buraya...[/news_frame]',
                    'preview' => '<div class="cosmic-block-preview" style="border:2px solid #059669; border-radius:8px; padding:15px; background:#f0fdf4; margin:10px 0;"><div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;"><span style="font-size:16px;">ℹ️</span><strong style="color:#059669;">HABER BİLGİSİ</strong></div><p style="margin:0; color:#666; font-size:12px;">Haber detayları</p></div>'
                ),
                'gradient_frame' => array(
                    'name' => '🌈 Gradient Frame',
                    'description' => 'Renk geçişli modern çerçeve',
                    'category' => 'cosmic_frames',
                    'icon' => '🌈',
                    'content' => '[cosmic_frame style="gradient" gradient="purple_blue"]İçeriğiniz buraya...[/cosmic_frame]',
                    'preview' => '<div class="cosmic-block-preview" style="border:none; border-radius:15px; padding:25px; background:linear-gradient(135deg,#667eea,#764ba2); color:white; text-align:center; margin:10px 0;">🌈 Gradient Frame - Mor/Mavi geçiş</div>'
                ),
                'neon_frame' => array(
                    'name' => '💫 Neon Frame',
                    'description' => 'Neon efekti ile modern frame',
                    'category' => 'cosmic_frames',
                    'icon' => '💫',
                    'content' => '[cosmic_frame style="neon" color="blue"]Parlak içerikler için...[/cosmic_frame]',
                    'preview' => '<div class="cosmic-block-preview" style="border:2px solid #00f7ff; border-radius:12px; padding:20px; background:rgba(0,247,255,0.1); box-shadow:0 0 20px rgba(0,247,255,0.3); margin:10px 0;">💫 Neon Frame - Mavi parıltı</div>'
                ),
                'glass_frame' => array(
                    'name' => '🪟 Glass Frame',
                    'description' => 'Cam efekti ile şık frame',
                    'category' => 'cosmic_frames',
                    'icon' => '🪟',
                    'content' => '[cosmic_frame style="glass"]Şeffaf cam efekti...[/cosmic_frame]',
                    'preview' => '<div class="cosmic-block-preview" style="border:1px solid rgba(255,255,255,0.2); border-radius:12px; padding:20px; background:rgba(255,255,255,0.1); backdrop-filter:blur(10px); margin:10px 0;">🪟 Glass Frame - Cam efekti</div>'
                ),
                'modern_frame' => array(
                    'name' => '🔄 Modern Frame',
                    'description' => 'Yuvarlak köşeli modern çerçeve',
                    'category' => 'cosmic_frames',
                    'icon' => '🔄',
                    'content' => '[cosmic_frame style="modern"]Buraya içeriğinizi yazın...[/cosmic_frame]',
                    'preview' => '<div class="cosmic-block-preview" style="border:2px solid #667eea; border-radius:12px; padding:20px; background:linear-gradient(135deg,#f8f9fa,#e9ecef); margin:10px 0;">🔄 Modern Frame - İçerik burada görünecek</div>'
                ),
                'elegant_frame' => array(
                    'name' => '💎 Zarif Frame', 
                    'description' => 'Sol borderlı zarif çerçeve',
                    'category' => 'cosmic_frames',
                    'icon' => '💎',
                    'content' => '[cosmic_frame style="elegant"]Profesyonel görünüm için zarif çerçeve...[/cosmic_frame]',
                    'preview' => '<div class="cosmic-block-preview" style="border:1px solid #e2e8f0; border-left:4px solid #667eea; border-radius:8px; padding:20px; background:white; margin:10px 0;">💎 Zarif Frame - Sol border vurgulu</div>'
                ),
                'auto_social' => array(
                    'name' => '🤖 Auto Sosyal Frame',
                    'description' => 'URL ver, otomatik sosyal frame oluştursun',
                    'category' => 'auto_frames',
                    'icon' => '🤖',
                    'content' => '[auto_frame url="https://twitter.com/example/status/1234567890" type="social"]',
                    'preview' => '<div class="cosmic-block-preview" style="border:2px solid #10b981; border-radius:10px; padding:15px; background:#f0fdf4; margin:10px 0;"><div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;"><span style="font-size:18px;">🤖</span><strong>Auto Sosyal Frame</strong></div><p style="margin:0; color:#666; font-size:12px;">URL verildiğinde otomatik frame oluşacak</p></div>'
                ),
                'auto_news_smart' => array(
                    'name' => '🤖 Auto Haber (Akıllı)',
                    'description' => 'URL ver, akıllı haber frame oluştursun',
                    'category' => 'auto_frames',
                    'icon' => '🤖',
                    'content' => '[auto_frame url="https://www.bbc.com/turkce/haberler-dunya-123456" type="news"]',
                    'preview' => '<div class="cosmic-block-preview" style="border:2px solid #7c3aed; border-radius:10px; padding:15px; background:#faf5ff; margin:10px 0;"><div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;"><span style="font-size:18px;">🤖</span><strong>Auto Haber Frame</strong></div><p style="margin:0; color:#666; font-size:12px;">Akıllı haber çerçevesi oluşacak</p></div>'
                ),
                'auto_detect' => array(
                    'name' => '🔍 Auto Tespit',
                    'description' => 'URL ver, otomatik platform tespit etsin',
                    'category' => 'auto_frames',
                    'icon' => '🔍',
                    'content' => '[auto_frame url="https://example.com/link" type="auto"]',
                    'preview' => '<div class="cosmic-block-preview" style="border:2px solid #f59e0b; border-radius:10px; padding:15px; background:#fffbeb; margin:10px 0;"><div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;"><span style="font-size:18px;">🔍</span><strong>Auto Tespit Frame</strong></div><p style="margin:0; color:#666; font-size:12px;">URL tipi otomatik tespit edilecek</p></div>'
                )
            );
        }
        
        private function init_hooks() {
            add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
            add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));
            add_action('add_meta_boxes', array($this, 'add_frame_blocks_meta_box'));
            
            add_shortcode('cosmic_frame', array($this, 'render_frame_shortcode'));
            add_shortcode('social_frame', array($this, 'render_social_frame_shortcode'));
            add_shortcode('news_frame', array($this, 'render_news_frame_shortcode'));
            add_shortcode('auto_frame', array($this, 'render_auto_frame_shortcode'));
            
            add_action('wp_footer', array($this, 'add_twitter_widget_script'));
            
            error_log("✅ Hook'lar başarıyla kuruldu!");
        }
        
        public function enqueue_assets($hook) {
            if (!in_array($hook, array('post.php', 'post-new.php'))) {
                return;
            }
            $this->add_inline_css();
            error_log("✅ Assets yüklendi!");
        }
        
        public function enqueue_frontend_assets() {
            $this->add_frontend_inline_css();
        }
        
        public function add_twitter_widget_script() {
            echo '<script async src="https://platform.twitter.com/widgets.js" charset="utf-8"></script>';
        }
        
        private function add_inline_css() {
            echo '
            <style>
            .cosmic-frame { margin: 20px 0; transition: all 0.3s ease; }
            .frame-gradient { border: none !important; border-radius: 15px !important; padding: 30px !important; color: white !important; text-align: center !important; background: linear-gradient(135deg, #667eea, #764ba2) !important; box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3) !important; }
            .frame-neon { border: 2px solid #00f7ff !important; border-radius: 12px !important; padding: 25px !important; background: rgba(0, 247, 255, 0.05) !important; box-shadow: 0 0 20px rgba(0, 247, 255, 0.3), inset 0 0 20px rgba(0, 247, 255, 0.1) !important; backdrop-filter: blur(10px) !important; }
            .frame-glass { border: 1px solid rgba(255, 255, 255, 0.2) !important; border-radius: 12px !important; padding: 25px !important; background: rgba(255, 255, 255, 0.1) !important; backdrop-filter: blur(10px) !important; box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1) !important; }
            .frame-modern { border: 2px solid #667eea !important; border-radius: 12px !important; padding: 25px !important; background: linear-gradient(135deg, #f8f9fa, #e9ecef) !important; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.1) !important; }
            .frame-elegant { border: 1px solid #e2e8f0 !important; border-left: 4px solid #667eea !important; border-radius: 8px !important; padding: 20px !important; background: white !important; box-shadow: 0 2px 10px rgba(0,0,0,0.05) !important; }
            
            .social-frame-container { border-radius: 16px !important; overflow: hidden !important; margin: 25px 0 !important; background: white !important; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1) !important; transition: all 0.3s ease !important; }
            .social-frame-container:hover { transform: translateY(-5px) !important; box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15) !important; }
            .social-frame-header { padding: 20px !important; display: flex !important; align-items: center !important; gap: 15px !important; font-weight: 700 !important; font-size: 18px !important; }
            .social-frame-content { padding: 0 !important; }
            .social-frame-footer { padding: 15px 20px !important; background: #f8fafc !important; border-top: 1px solid #e2e8f0 !important; display: flex !important; justify-content: space-between !important; align-items: center !important; }
            
            .social-twitter { border-left: 6px solid #1DA1F2 !important; }
            .social-instagram { border-left: 6px solid #E4405F !important; }
            .social-youtube { border-left: 6px solid #FF0000 !important; }
            .social-tiktok { border-left: 6px solid #000000 !important; }
            .social-linkedin { border-left: 6px solid #0077B5 !important; }
            .social-facebook { border-left: 6px solid #1877F2 !important; }
            
            .social-twitter .social-frame-header { background: linear-gradient(135deg, #1DA1F2, #0c84c7) !important; color: white !important; }
            .social-instagram .social-frame-header { background: linear-gradient(135deg, #E4405F, #c13584) !important; color: white !important; }
            .social-youtube .social-frame-header { background: linear-gradient(135deg, #FF0000, #cc0000) !important; color: white !important; }
            .social-tiktok .social-frame-header { background: linear-gradient(135deg, #000000, #333333) !important; color: white !important; }
            .social-linkedin .social-frame-header { background: linear-gradient(135deg, #0077B5, #005885) !important; color: white !important; }
            .social-facebook .social-frame-header { background: linear-gradient(135deg, #1877F2, #0e5fd6) !important; color: white !important; }
            
            .news-frame { border-radius: 12px !important; padding: 20px !important; margin: 20px 0 !important; box-shadow: 0 4px 12px rgba(0,0,0,0.1) !important; }
            .frame-breaking { border: 2px solid #dc2626 !important; background: #fef2f2 !important; }
            .frame-alert { border: 2px solid #2563eb !important; background: #dbeafe !important; }
            .frame-info { border: 2px solid #059669 !important; background: #f0fdf4 !important; }
            .frame-update { border: 2px solid #7c3aed !important; background: #faf5ff !important; }
            
            .auto-frame-container { border: 2px solid #e2e8f0 !important; border-radius: 16px !important; overflow: hidden !important; margin: 25px 0 !important; background: white !important; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1) !important; }
            .auto-frame-header { background: linear-gradient(135deg, #667eea, #764ba2) !important; color: white !important; padding: 20px !important; display: flex !important; align-items: center !important; gap: 15px !important; font-weight: 700 !important; }
            .auto-frame-content { padding: 0 !important; }
            .auto-frame-footer { background: #f8fafc !important; padding: 16px 25px !important; border-top: 1px solid #e2e8f0 !important; display: flex !important; justify-content: space-between !important; align-items: center !important; }
            .twitter-embed-wrapper { padding: 20px !important; background: #f8f9fa !important; border-radius: 0 0 16px 16px !important; }
            
            .cosmic-frame-blocks-sidebar { background: white !important; padding: 15px !important; }
            .frame-block-item { border: 1px solid #e0e0e0 !important; border-radius: 8px !important; padding: 12px !important; margin-bottom: 10px !important; background: white !important; transition: all 0.3s ease !important; }
            .frame-block-item:hover { border-color: #667eea !important; box-shadow: 0 4px 12px rgba(102, 126, 234, 0.15) !important; }
            </style>
            ';
        }
        
        private function add_frontend_inline_css() {
            echo '
            <style>
            .cosmic-frame { margin: 20px 0; transition: all 0.3s ease; }
            .frame-gradient { border: none; border-radius: 15px; padding: 30px; color: white; text-align: center; background: linear-gradient(135deg, #667eea, #764ba2); box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3); }
            .frame-neon { border: 2px solid #00f7ff; border-radius: 12px; padding: 25px; background: rgba(0, 247, 255, 0.05); box-shadow: 0 0 20px rgba(0, 247, 255, 0.3), inset 0 0 20px rgba(0, 247, 255, 0.1); }
            .frame-glass { border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 12px; padding: 25px; background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(10px); }
            .frame-modern { border: 2px solid #667eea; border-radius: 12px; padding: 25px; background: linear-gradient(135deg, #f8f9fa, #e9ecef); box-shadow: 0 4px 15px rgba(102, 126, 234, 0.1); }
            .frame-elegant { border: 1px solid #e2e8f0; border-left: 4px solid #667eea; border-radius: 8px; padding: 20px; background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
            
            .social-frame-container { border-radius: 16px; overflow: hidden; margin: 25px 0; background: white; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1); }
            .social-frame-header { padding: 20px; display: flex; align-items: center; gap: 15px; font-weight: 700; font-size: 18px; color: white; }
            .social-twitter { border-left: 6px solid #1DA1F2; }
            .social-instagram { border-left: 6px solid #E4405F; }
            .social-youtube { border-left: 6px solid #FF0000; }
            .social-tiktok { border-left: 6px solid #000000; }
            .social-linkedin { border-left: 6px solid #0077B5; }
            .social-facebook { border-left: 6px solid #1877F2; }
            .social-twitter .social-frame-header { background: linear-gradient(135deg, #1DA1F2, #0c84c7); }
            .social-instagram .social-frame-header { background: linear-gradient(135deg, #E4405F, #c13584); }
            .social-youtube .social-frame-header { background: linear-gradient(135deg, #FF0000, #cc0000); }
            .social-tiktok .social-frame-header { background: linear-gradient(135deg, #000000, #333333); }
            .social-linkedin .social-frame-header { background: linear-gradient(135deg, #0077B5, #005885); }
            .social-facebook .social-frame-header { background: linear-gradient(135deg, #1877F2, #0e5fd6); }
            
            .news-frame { border-radius: 12px; padding: 20px; margin: 20px 0; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
            .frame-breaking { border: 2px solid #dc2626; background: #fef2f2; }
            .frame-alert { border: 2px solid #2563eb; background: #dbeafe; }
            .frame-info { border: 2px solid #059669; background: #f0fdf4; }
            
            .auto-frame-container { border: 2px solid #e2e8f0; border-radius: 16px; overflow: hidden; margin: 25px 0; background: white; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1); }
            .auto-frame-header { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 20px; display: flex; align-items: center; gap: 15px; font-weight: 700; }
            .twitter-embed-wrapper { padding: 20px; background: #f8f9fa; }
            </style>
            ';
        }
        
        public function add_frame_blocks_meta_box() {
            add_meta_box(
                'frame-blocks-box',
                '🎨 Cosmic Frame Blokları',
                array($this, 'render_frame_blocks_meta_box'),
                array('post', 'page'),
                'side',
                'high'
            );
        }
        
        public function render_frame_blocks_meta_box($post) {
            ?>
            <div class="cosmic-frame-blocks-sidebar">
                <div class="blocks-categories" style="margin-bottom: 15px;">
                    <h4 style="margin: 0 0 10px 0; font-size: 14px;">📂 Frame Kategorileri</h4>
                    <div class="category-tabs" style="display: flex; flex-direction: column; gap: 5px;">
                        <button class="category-tab active" data-category="all" style="background: #667eea; color: white; border: 1px solid #667eea; padding: 10px 12px; text-align: left; cursor: pointer; border-radius: 8px; font-size: 12px; font-weight: 600;">📦 Tüm Frameler</button>
                        <button class="category-tab" data-category="social_frames" style="background: #f0f9ff; border: 1px solid #bae6fd; padding: 10px 12px; text-align: left; cursor: pointer; border-radius: 8px; font-size: 12px; font-weight: 600;">🐦 Sosyal Medya</button>
                        <button class="category-tab" data-category="news_frames" style="background: #fff7ed; border: 1px solid #fed7aa; padding: 10px 12px; text-align: left; cursor: pointer; border-radius: 8px; font-size: 12px; font-weight: 600;">📰 Haber Frameleri</button>
                        <button class="category-tab" data-category="cosmic_frames" style="background: #faf5ff; border: 1px solid #e9d5ff; padding: 10px 12px; text-align: left; cursor: pointer; border-radius: 8px; font-size: 12px; font-weight: 600;">🎨 Modern Frameler</button>
                        <button class="category-tab" data-category="auto_frames" style="background: #f0fdf4; border: 1px solid #bbf7d0; padding: 10px 12px; text-align: left; cursor: pointer; border-radius: 8px; font-size: 12px; font-weight: 600;">🤖 Auto Frameler</button>
                    </div>
                </div>
                
                <div class="blocks-list" id="frame-blocks-list" style="max-height: 500px; overflow-y: auto; border: 1px solid #e0e0e0; border-radius: 8px; padding: 15px; background: #fafafa;">
                    <?php foreach ($this->frame_blocks as $block_slug => $block): ?>
                        <div class="frame-block-item" data-category="<?php echo esc_attr($block['category']); ?>" style="background: white; border: 1px solid #e0e0e0; border-radius: 8px; padding: 15px; margin-bottom: 12px; transition: all 0.3s ease;">
                            <div class="block-header" style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                                <span class="block-icon" style="font-size: 20px;"><?php echo $block['icon']; ?></span>
                                <strong class="block-title" style="font-size: 14px; flex: 1; color: #1a365d;"><?php echo esc_html($block['name']); ?></strong>
                            </div>
                            <p class="block-description" style="font-size: 12px; color: #666; margin: 0 0 12px 0; line-height: 1.4;"><?php echo esc_html($block['description']); ?></p>
                            <div class="block-preview"><?php echo $block['preview']; ?></div>
                            <button class="insert-frame-block" data-content="<?php echo esc_attr($block['content']); ?>" style="width: 100%; background: linear-gradient(135deg, #667eea, #764ba2); color: white; border: none; padding: 10px 15px; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 600; margin-top: 10px; transition: all 0.3s ease;">🚀 Bu Bloğu Ekle</button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="margin-top: 20px; padding: 20px; background: linear-gradient(135deg, #f8f9fa, #e9ecef); border-radius: 10px; border: 2px dashed #ddd;">
                    <h4 style="margin: 0 0 12px 0; font-size: 14px; color: #1a365d;">🔗 URL ile Frame Oluştur</h4>
                    <input type="text" id="manual-frame-url" placeholder="https://example.com/haber-veya-sosyal-medya-linki" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; margin-bottom: 10px; font-size: 12px;">
                    <select id="manual-frame-type" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; margin-bottom: 12px; font-size: 12px;">
                        <option value="auto">🤖 Otomatik Tanıma</option>
                        <option value="social">🐦 Sosyal Medya</option>
                        <option value="news">📰 Haber</option>
                    </select>
                    <button id="insert-manual-frame" style="width: 100%; background: linear-gradient(135deg, #10b981, #059669); color: white; border: none; padding: 12px 15px; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 600; display: flex; align-items: center; justify-content: center; gap: 8px;">🎯 Frame Oluştur</button>
                    <div style="margin-top:10px;padding:8px 12px;background:#dbeafe;border-radius:4px;font-size:11px;color:#1e40af;">💡 <strong>Örnekler:</strong><br>• Haber: https://www.bbc.com/news/world-europe-123456<br>• Twitter: https://twitter.com/kullanici/status/1234567890</div>
                </div>

            <script>
            jQuery(document).ready(function($) {
                $('.category-tab').on('click', function() {
                    $('.category-tab').removeClass('active');
                    $(this).addClass('active');
                    const category = $(this).data('category');
                    filterBlocks(category);
                });
                $('.insert-frame-block').on('click', function() {
                    const content = $(this).data('content');
                    insertFrameBlock(content);
                });
                $('#insert-manual-frame').on('click', function() {
                    const url = $('#manual-frame-url').val().trim();
                    const type = $('#manual-frame-type').val();
                    if (!url) { alert('❌ Lütfen bir URL girin!'); return; }
                    const frameContent = '[auto_frame url="' + url + '" type="' + type + '"]';
                    insertFrameBlock(frameContent);
                    $('#manual-frame-url').val('');
                });
                function filterBlocks(category) {
                    $('.frame-block-item').each(function() {
                        const blockCategory = $(this).data('category');
                        if (category === 'all' || blockCategory === category) { $(this).show(); } else { $(this).hide(); }
                    });
                }
                function insertFrameBlock(content) {
                    if (typeof tinymce !== 'undefined') {
                        const editor = tinymce.activeEditor;
                        if (editor && !editor.isHidden()) {
                            editor.execCommand('mceInsertContent', false, content);
                            alert('✅ Frame bloğu içeriğe eklendi!');
                            return;
                        }
                    }
                    const textarea = document.getElementById('content');
                    if (textarea) {
                        const start = textarea.selectionStart;
                        const end = textarea.selectionEnd;
                        textarea.value = textarea.value.substring(0, start) + content + textarea.value.substring(end);
                        textarea.setSelectionRange(start + content.length, start + content.length);
                        textarea.focus();
                        alert('✅ Frame bloğu içeriğe eklendi!');
                    }
                }
            });
            </script>
            <?php
        }
        
        // ========== SHORTCODE FONKSİYONLARI ==========
        
        public function render_frame_shortcode($atts, $content = null) {
            $atts = shortcode_atts(array('style' => 'modern', 'gradient' => 'purple_blue', 'color' => 'blue', 'class' => ''), $atts);
            $style_class = 'frame-' . esc_attr($atts['style']);
            return '<div class="cosmic-frame ' . $style_class . ' ' . esc_attr($atts['class']) . '">' . do_shortcode($content) . '</div>';
        }
        
        public function render_social_frame_shortcode($atts, $content = null) {
            $atts = shortcode_atts(array('platform' => 'twitter', 'url' => '', 'username' => ''), $atts);
            $url = $atts['url'];
            if (empty($url)) return $this->render_social_frame_error('URL belirtilmedi!');
            
            $platform = $atts['platform'];
            $metadata = $this->fetch_platform_metadata($url);
            
            return $this->render_platform_frame($platform, $url, $metadata);
        }
        
        public function render_news_frame_shortcode($atts, $content = null) {
            $atts = shortcode_atts(array('type' => 'alert', 'title' => 'Haber', 'source' => ''), $atts);
            $icons = array('breaking' => '🚨', 'alert' => '📢', 'info' => 'ℹ️', 'update' => '🔄');
            $colors = array('breaking' => array('bg' => '#fef2f2', 'border' => '#dc2626', 'text' => '#dc2626'), 'alert' => array('bg' => '#dbeafe', 'border' => '#2563eb', 'text' => '#2563eb'), 'info' => array('bg' => '#f0fdf4', 'border' => '#059669', 'text' => '#059669'), 'update' => array('bg' => '#faf5ff', 'border' => '#7c3aed', 'text' => '#7c3aed'));
            $icon = isset($icons[$atts['type']]) ? $icons[$atts['type']] : '📰';
            $color = isset($colors[$atts['type']]) ? $colors[$atts['type']] : $colors['info'];
            return '<div class="news-frame frame-' . esc_attr($atts['type']) . '" style="border:2px solid ' . $color['border'] . '; border-radius:12px; padding:20px; background:' . $color['bg'] . '; margin:20px 0; box-shadow:0 4px 12px rgba(0,0,0,0.1);"><div style="display:flex; align-items:center; gap:12px; margin-bottom:15px;"><span style="font-size:24px;">' . $icon . '</span><div><h4 style="margin:0; color:' . $color['text'] . '; font-size:18px; font-weight:700;">' . esc_html($atts['title']) . '</h4>' . ($atts['source'] ? '<p style="margin:5px 0 0 0; color:#666; font-size:12px;">Kaynak: ' . esc_html($atts['source']) . '</p>' : '') . '</div></div><div style="color:#374151; line-height:1.6; font-size:15px;">' . do_shortcode($content) . '</div></div>';
        }
        
        public function render_auto_frame_shortcode($atts, $content = null) {
            $atts = shortcode_atts(array('url' => '', 'type' => 'auto'), $atts);
            $url = $atts['url'];
            if (empty($url)) return $this->render_auto_frame_error('URL belirtilmedi!');
            $domain = $this->extract_domain_from_text($url);
            if ($atts['type'] === 'auto') $atts['type'] = $this->detect_url_type($domain);
            error_log("🔍 Auto Frame - URL: $url, Domain: $domain, Type: " . $atts['type']);
            if ($atts['type'] === 'social') return $this->render_social_auto_frame($url, $domain);
            else return $this->render_news_auto_frame($url, $domain);
        }
        
        // ========== HABER AUTO FRAME - DEĞİŞMEDİ ==========
        
        private function render_news_auto_frame($url, $domain) {
            $source_names = [
                'trthaber.com' => 'TRT Haber',
                'bbc.com' => 'BBC Türkçe',
                'cnnturk.com' => 'CNN Türk',
                'hurriyet.com.tr' => 'Hürriyet',
                'milliyet.com.tr' => 'Milliyet',
                'sozcu.com.tr' => 'Sözcü',
                'haberturk.com' => 'Habertürk',
                'ntv.com.tr' => 'NTV'
            ];
            $source_name = isset($source_names[$domain]) ? $source_names[$domain] : ucfirst(str_replace('.com', '', $domain));
            
            $metadata = $this->fetch_page_metadata($url);
            $image = !empty($metadata['image']) ? $metadata['image'] : $this->generate_news_image($domain);
            $title = !empty($metadata['title']) ? $metadata['title'] : $this->generate_news_title($domain);
            if (strlen($title) > 80) $title = substr($title, 0, 80) . '...';
            $description = !empty($metadata['description']) ? $metadata['description'] : $this->generate_news_description($domain);
            if (strlen($description) > 120) $description = substr($description, 0, 120) . '...';
            
            return '<a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer" style="text-decoration:none; display:block; max-width:100%;">
                <div style="max-width:600px; width:100%; margin:20px 0; background:#fff; border-radius:16px; overflow:hidden; border:1px solid #eef2f6; box-shadow:0 2px 8px rgba(0,0,0,0.06); transition:all 0.2s;">
                    <div style="position:relative; width:100%; height:180px; overflow:hidden; background:#f1f5f9;">
                        <img src="' . esc_url($image) . '" alt="' . esc_attr($title) . '" 
                             style="width:100%; height:100%; object-fit:cover;"
                             onerror="this.src=\'data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 400 180\'%3E%3Crect width=\'400\' height=\'180\' fill=\'%23667eea\'/%3E%3Ctext x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' fill=\'white\' font-size=\'20\'%3E📰%3C/text%3E%3C/svg%3E\'">
                        <div style="position:absolute; top:10px; left:10px; background:rgba(0,0,0,0.65); color:white; padding:4px 12px; border-radius:20px; font-size:11px; font-weight:500;">📰 ' . esc_html($source_name) . '</div>
                    </div>
                    <div style="padding:16px;">
                        <h3 style="margin:0 0 8px 0; font-size:16px; font-weight:600; color:#1a1a2e; line-height:1.4;">' . esc_html($title) . '</h3>
                        <p style="margin:0; color:#555; line-height:1.5; font-size:13px;">' . esc_html($description) . '</p>
                    </div>
                </div>
            </a>';
        }
        
        // ========== SOSYAL MEDYA AUTO FRAME - DÜZELTİLDİ ==========
        
        private function render_social_auto_frame($url, $domain) {
            $platform = $this->detect_platform_from_domain($domain);
            $metadata = $this->fetch_platform_metadata($url);
            
            return $this->render_platform_frame($platform, $url, $metadata);
        }
        
        /**
         * 🎯 PLATFORM BAZLI FRAME GÖSTERİMİ (DÜZELTİLDİ - X/TWITTER ÇALIŞIYOR)
         */
        private function render_platform_frame($platform, $url, $metadata = array()) {
            $platform_config = $this->get_platform_data($platform, $url);
            $icon = $platform_config['icon'];
            $name = $platform_config['name'];
            $color = $platform_config['color'];
            
            // X / Twitter için embed - x.com URL'lerini twitter.com'a çevir
            if ($platform === 'twitter') {
                // x.com URL'lerini twitter.com'a çevir (embed script'i için)
                $embed_url = $url;
                if (strpos($url, 'x.com') !== false) {
                    $embed_url = str_replace('x.com', 'twitter.com', $url);
                }
                if (strpos($url, 't.co') !== false) {
                    $embed_url = str_replace('t.co', 'twitter.com', $url);
                }
                
                return '<div style="max-width:550px; width:100%; margin:20px 0; border:1px solid #eef2f6; border-radius:12px; overflow:hidden; background:#fff;">
                    <div style="padding:12px 16px; background:#fff; border-bottom:1px solid #eef2f6;">
                        <div style="display:flex; align-items:center; gap:8px;">
                            <span style="font-size:18px;">' . $icon . '</span>
                            <span style="font-weight:600; color:' . $color . '; font-size:14px;">' . $name . '</span>
                        </div>
                    </div>
                    <div style="padding:16px;">
                        <blockquote class="twitter-tweet" data-lang="tr" data-dnt="true">
                            <a href="' . esc_url($embed_url) . '"></a>
                        </blockquote>
                    </div>
                </div>';
            }
            
            // YouTube için thumbnail + başlık
            if ($platform === 'youtube') {
                $video_id = $this->extract_youtube_id($url);
                $thumbnail = $video_id ? "https://img.youtube.com/vi/{$video_id}/hqdefault.jpg" : "";
                $title = !empty($metadata['title']) ? $metadata['title'] : 'YouTube Video';
                
                return '<a href="' . esc_url($url) . '" target="_blank" rel="noopener" style="text-decoration:none; display:block; max-width:550px; width:100%; margin:20px 0;">
                    <div style="border:1px solid #eef2f6; border-radius:12px; overflow:hidden; background:#fff; transition:all 0.2s;">
                        ' . ($thumbnail ? '<img src="' . esc_url($thumbnail) . '" alt="' . esc_attr($title) . '" style="width:100%; height:auto; display:block;">' : '') . '
                        <div style="padding:12px 16px;">
                            <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
                                <span style="font-size:18px;">' . $icon . '</span>
                                <span style="font-weight:600; color:' . $color . '; font-size:14px;">' . $name . '</span>
                            </div>
                            <h4 style="margin:0 0 8px 0; font-size:14px; color:#1a1a2e;">' . esc_html($title) . '</h4>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <span style="background:' . $color . '; color:white; padding:6px 12px; border-radius:20px; font-size:11px; font-weight:500;">▶ İZLE</span>
                                <span style="font-size:11px; color:#888;">YouTube</span>
                            </div>
                        </div>
                    </div>
                </a>';
            }
            
            // Instagram için card gösterimi
            if ($platform === 'instagram') {
                $title = !empty($metadata['title']) ? $metadata['title'] : 'Instagram Gönderisi';
                $image = !empty($metadata['image']) ? $metadata['image'] : '';
                
                return '<a href="' . esc_url($url) . '" target="_blank" rel="noopener" style="text-decoration:none; display:block; max-width:550px; width:100%; margin:20px 0;">
                    <div style="border:1px solid #eef2f6; border-radius:12px; overflow:hidden; background:#fff;">
                        ' . ($image ? '<img src="' . esc_url($image) . '" alt="' . esc_attr($title) . '" style="width:100%; height:auto; display:block; max-height:300px; object-fit:cover;">' : '<div style="height:150px; background:linear-gradient(135deg,#fdf2f8,#fce7f3); display:flex; align-items:center; justify-content:center;"><span style="font-size:48px;">📷</span></div>') . '
                        <div style="padding:12px 16px;">
                            <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
                                <span style="font-size:18px;">' . $icon . '</span>
                                <span style="font-weight:600; color:' . $color . '; font-size:14px;">' . $name . '</span>
                            </div>
                            <p style="margin:0; font-size:13px; color:#555;">Instagram\'da görüntüle</p>
                        </div>
                    </div>
                </a>';
            }
            
            // TikTok için özel frame
            if ($platform === 'tiktok') {
                return '<div style="max-width:450px; width:100%; margin:20px 0; border:1px solid #eef2f6; border-radius:16px; overflow:hidden; background:#fff;">
                    <div style="background:#000; padding:16px; text-align:center;">
                        <span style="font-size:36px;">🎵</span>
                    </div>
                    <div style="padding:16px; text-align:center;">
                        <div style="display:flex; align-items:center; justify-content:center; gap:8px; margin-bottom:12px;">
                            <span style="font-size:20px;">' . $icon . '</span>
                            <span style="font-weight:700; font-size:16px;">TikTok</span>
                        </div>
                        <a href="' . esc_url($url) . '" target="_blank" rel="noopener" style="display:inline-block; background:#000; color:white; padding:10px 24px; border-radius:30px; text-decoration:none; font-size:13px; font-weight:500;">🎬 Videoyu İzle</a>
                    </div>
                </div>';
            }
            
            // LinkedIn için profesyonel frame
            if ($platform === 'linkedin') {
                $title = !empty($metadata['title']) ? $metadata['title'] : 'LinkedIn Paylaşımı';
                
                return '<a href="' . esc_url($url) . '" target="_blank" rel="noopener" style="text-decoration:none; display:block; max-width:550px; width:100%; margin:20px 0;">
                    <div style="border:1px solid #eef2f6; border-radius:12px; overflow:hidden; background:#fff;">
                        <div style="padding:16px;">
                            <div style="display:flex; align-items:center; gap:10px; margin-bottom:12px;">
                                <div style="width:40px; height:40px; background:' . $color . '; border-radius:8px; display:flex; align-items:center; justify-content:center;">
                                    <span style="font-size:22px;">' . $icon . '</span>
                                </div>
                                <div>
                                    <span style="font-weight:700; color:' . $color . '; font-size:14px;">' . $name . '</span>
                                    <p style="margin:0; font-size:11px; color:#888;">Profesyonel paylaşım</p>
                                </div>
                            </div>
                            <p style="margin:0 0 12px 0; font-size:14px; color:#1a1a2e;">' . esc_html($title) . '</p>
                            <div style="display:flex; gap:10px;">
                                <span style="background:#f0f2f5; padding:6px 12px; border-radius:20px; font-size:11px;">💼 LinkedIn\'de Gör</span>
                            </div>
                        </div>
                    </div>
                </a>';
            }
            
            // Facebook için standart frame
            if ($platform === 'facebook') {
                $title = !empty($metadata['title']) ? $metadata['title'] : 'Facebook Paylaşımı';
                $image = !empty($metadata['image']) ? $metadata['image'] : '';
                
                return '<a href="' . esc_url($url) . '" target="_blank" rel="noopener" style="text-decoration:none; display:block; max-width:550px; width:100%; margin:20px 0;">
                    <div style="border:1px solid #eef2f6; border-radius:12px; overflow:hidden; background:#fff;">
                        ' . ($image ? '<img src="' . esc_url($image) . '" style="width:100%; max-height:200px; object-fit:cover;">' : '') . '
                        <div style="padding:12px 16px;">
                            <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
                                <span style="font-size:18px;">' . $icon . '</span>
                                <span style="font-weight:600; color:' . $color . '; font-size:14px;">' . $name . '</span>
                            </div>
                            <p style="margin:0; font-size:13px; color:#555;">' . esc_html($title) . '</p>
                        </div>
                    </div>
                </a>';
            }
            
            // Fallback - diğer platformlar için basit kart
            return $this->render_social_fallback_frame($url, $platform);
        }
        
        private function render_social_fallback_frame($url, $platform) {
            $platform_data = $this->get_platform_data($platform, $url);
            $icon = $platform_data['icon'];
            $name = $platform_data['name'];
            $color = $platform_data['color'];
            
            return '<div style="max-width:550px; width:100%; margin:20px 0; border:1px solid #eef2f6; border-radius:12px; overflow:hidden; background:#fff;">
                <div style="padding:12px 16px; background:#fff; border-bottom:1px solid #eef2f6;">
                    <div style="display:flex; align-items:center; gap:8px;">
                        <span style="font-size:18px;">' . $icon . '</span>
                        <span style="font-weight:600; color:' . $color . '; font-size:14px;">' . $name . '</span>
                    </div>
                </div>
                <div style="padding:24px; text-align:center;">
                    <a href="' . esc_url($url) . '" target="_blank" rel="noopener" 
                       style="display:inline-block; background:' . $color . '; color:white; padding:10px 20px; border-radius:30px; text-decoration:none; font-size:13px;">
                        🔗 Paylaşıma Git
                    </a>
                </div>
            </div>';
        }
        
        private function render_social_frame_html($platform_data, $url, $username = '') {
            return $this->render_platform_frame($platform_data['slug'], $url);
        }
        
        /**
         * 📡 Platform metadata'sını çek (başlık, görsel, açıklama)
         */
        private function fetch_platform_metadata($url) {
            $result = array('title' => '', 'description' => '', 'image' => '');
            
            $response = wp_remote_get($url, array(
                'timeout' => 8,
                'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
            ));
            
            if (is_wp_error($response)) return $result;
            
            $html = wp_remote_retrieve_body($response);
            if (!$html) return $result;
            
            // Başlık
            if (preg_match('/<title[^>]*>([^<]+)<\/title>/i', $html, $matches)) {
                $result['title'] = trim($matches[1]);
            }
            
            // Açıklama
            if (preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $matches)) {
                $result['description'] = trim($matches[1]);
            } elseif (preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+name=["\']description["\']/i', $html, $matches)) {
                $result['description'] = trim($matches[1]);
            }
            
            // OG Image
            if (preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $matches)) {
                $result['image'] = $matches[1];
            } elseif (preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image["\']/i', $html, $matches)) {
                $result['image'] = $matches[1];
            }
            
            // Twitter Image
            if (empty($result['image']) && preg_match('/<meta[^>]+name=["\']twitter:image["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $matches)) {
                $result['image'] = $matches[1];
            }
            
            return $result;
        }
        
        private function fetch_page_metadata($url) {
            return $this->fetch_platform_metadata($url);
        }
        
        /**
         * 🎬 YouTube video ID'sini URL'den çıkar
         */
        private function extract_youtube_id($url) {
            $patterns = [
                '/(?:youtube\.com\/watch\?v=)([^&\?]+)/',
                '/(?:youtube\.com\/embed\/)([^&\?]+)/',
                '/(?:youtu\.be\/)([^&\?]+)/',
                '/(?:youtube\.com\/shorts\/)([^&\?]+)/'
            ];
            
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $url, $matches)) {
                    return $matches[1];
                }
            }
            return false;
        }
        
        // ========== YARDIMCI FONKSİYONLAR ==========
        
        private function get_platform_data($platform, $url) {
            $platforms = array(
                'twitter' => array('slug' => 'twitter', 'name' => 'X (Twitter)', 'icon' => '🐦', 'color' => '#1DA1F2', 'domain' => 'twitter.com'),
                'instagram' => array('slug' => 'instagram', 'name' => 'Instagram', 'icon' => '📷', 'color' => '#E4405F', 'domain' => 'instagram.com'),
                'youtube' => array('slug' => 'youtube', 'name' => 'YouTube', 'icon' => '📺', 'color' => '#FF0000', 'domain' => 'youtube.com'),
                'tiktok' => array('slug' => 'tiktok', 'name' => 'TikTok', 'icon' => '🎵', 'color' => '#000000', 'domain' => 'tiktok.com'),
                'linkedin' => array('slug' => 'linkedin', 'name' => 'LinkedIn', 'icon' => '💼', 'color' => '#0077B5', 'domain' => 'linkedin.com'),
                'facebook' => array('slug' => 'facebook', 'name' => 'Facebook', 'icon' => '👥', 'color' => '#1877F2', 'domain' => 'facebook.com')
            );
            return isset($platforms[$platform]) ? $platforms[$platform] : $platforms['twitter'];
        }
        
        private function detect_platform_from_domain($domain) {
            $domain_map = array(
                'twitter.com' => 'twitter', 
                'x.com' => 'twitter',      // X.com'u twitter olarak algıla
                't.co' => 'twitter',
                'instagram.com' => 'instagram', 
                'instagr.am' => 'instagram',
                'youtube.com' => 'youtube', 
                'youtu.be' => 'youtube',
                'tiktok.com' => 'tiktok',
                'linkedin.com' => 'linkedin',
                'facebook.com' => 'facebook', 
                'fb.com' => 'facebook'
            );
            return isset($domain_map[$domain]) ? $domain_map[$domain] : 'twitter';
        }
        
        private function detect_url_type($domain) {
            $social_domains = array('twitter.com', 'x.com', 'instagram.com', 'youtube.com', 'tiktok.com', 'facebook.com', 'linkedin.com', 'youtu.be', 'instagr.am', 'fb.com');
            $news_domains = array('bbc.com', 'cnn.com', 'haberturk.com', 'ntv.com.tr', 'hurriyet.com.tr', 'sozcu.com.tr', 'cumhuriyet.com.tr', 'trthaber.com', 'milliyet.com.tr');
            if (in_array($domain, $social_domains)) return 'social';
            elseif (in_array($domain, $news_domains)) return 'news';
            return 'news';
        }
        
        private function get_news_source_data($domain) {
            $sources = array(
                'bbc.com' => array('name' => 'BBC News', 'icon' => '📰', 'color' => '#BB1919', 'color2' => '#8B0000'),
                'cnn.com' => array('name' => 'CNN International', 'icon' => '🌍', 'color' => '#CC0000', 'color2' => '#990000'),
                'haberturk.com' => array('name' => 'Habertürk', 'icon' => '🇹🇷', 'color' => '#FF6B00', 'color2' => '#CC5500'),
                'ntv.com.tr' => array('name' => 'NTV', 'icon' => '📺', 'color' => '#FF0000', 'color2' => '#CC0000'),
                'hurriyet.com.tr' => array('name' => 'Hürriyet', 'icon' => '🗞️', 'color' => '#004B87', 'color2' => '#003366')
            );
            return isset($sources[$domain]) ? $sources[$domain] : array('name' => 'Haber Kaynağı', 'icon' => '📰', 'color' => '#667eea', 'color2' => '#764ba2');
        }
        
        private function generate_news_title($domain) {
            $titles = array('bbc.com' => 'BBC News - Güncel Gelişmeler ve Analizler', 'cnn.com' => 'CNN - Breaking News ve Global Haberler', 'haberturk.com' => 'Habertürk - Son Dakika Haberleri', 'ntv.com.tr' => 'NTV - Güncel Haberler ve Canlı Yayın', 'hurriyet.com.tr' => 'Hürriyet - Türkiye ve Dünyadan Haberler');
            return isset($titles[$domain]) ? $titles[$domain] : 'Önemli Gelişme - ' . $domain;
        }
        
        private function generate_news_description($domain) {
            $descriptions = array(
                'bbc.com' => 'BBC News tarafından sunulan güvenilir haber kaynağı. Dünyadan ve Türkiye\'den son dakika gelişmeleri.',
                'cnn.com' => 'CNN International - Global haberler, analizler ve canlı gelişmeler.',
                'haberturk.com' => 'Habertürk - Türkiye ve dünyadan son dakika haberleri, güncel gelişmeler.',
                'ntv.com.tr' => 'NTV - 24 saat kesintisiz yayın ile güncel haberler.',
                'hurriyet.com.tr' => 'Hürriyet - Türkiye\'nin güvenilir haber kaynağı.'
            );
            return isset($descriptions[$domain]) ? $descriptions[$domain] : 'Bu haber kaynağından güncel içerikler. Orijinal haberi okumak için tıklayın.';
        }
        
        private function generate_news_image($domain) {
            $images = array('bbc.com' => 'https://picsum.photos/400/200?random=1&grayscale', 'cnn.com' => 'https://picsum.photos/400/200?random=2', 'haberturk.com' => 'https://picsum.photos/400/200?random=3', 'ntv.com.tr' => 'https://picsum.photos/400/200?random=4', 'hurriyet.com.tr' => 'https://picsum.photos/400/200?random=5');
            return isset($images[$domain]) ? $images[$domain] : 'https://picsum.photos/400/200?random=' . rand(10, 100);
        }
        
        private function render_social_frame_error($message) {
            return '<div style="border:2px dashed #ff6b6b; padding:25px; text-align:center; background:#fff5f5; color:#e53e3e; border-radius:12px; margin:20px 0;"><div style="font-size:48px; margin-bottom:15px;">❌</div><h4 style="margin:0 0 10px 0;">Sosyal Frame Hatası</h4><p style="margin:0;">' . esc_html($message) . '</p></div>';
        }
        
        private function render_auto_frame_error($message) {
            return '<div style="border:2px dashed #ff6b6b; padding:25px; text-align:center; background:#fff5f5; color:#e53e3e; border-radius:12px; margin:20px 0;"><div style="font-size:48px; margin-bottom:15px;">❌</div><h4 style="margin:0 0 10px 0;">Auto Frame Hatası</h4><p style="margin:0;">' . esc_html($message) . '</p></div>';
        }
        
        private function extract_domain_from_text($text) {
            $patterns = array('/https?:\/\/([a-zA-Z0-9.-]+)\//', '/https?:\/\/([a-zA-Z0-9.-]+)/', '/([a-zA-Z0-9.-]+\.(com|org|net|gov|edu|co|io|tv|me))/');
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $text, $matches)) return $matches[1];
            }
            return 'bilinmeyen';
        }
        
        private function extract_username_from_url($url, $domain) {
            $patterns = array('twitter.com' => '/twitter\.com\/([^\/\?]+)/', 'x.com' => '/x\.com\/([^\/\?]+)/', 'instagram.com' => '/instagram\.com\/([^\/\?]+)/', 'youtube.com' => '/youtube\.com\/(@[^\/\?]+)/', 'tiktok.com' => '/tiktok\.com\/(@[^\/\?]+)/', 'linkedin.com' => '/linkedin\.com\/in\/([^\/\?]+)/');
            if (isset($patterns[$domain]) && preg_match($patterns[$domain], $url, $matches)) return $matches[1];
            return '';
        }
        
        private function extract_tweet_id($url) {
            $patterns = array('/twitter\.com\/[^\/]+\/status\/(\d+)/', '/x\.com\/[^\/]+\/status\/(\d+)/');
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $url, $matches)) return $matches[1];
            }
            return false;
        }
        
        private function shorten_url_for_display($url, $length = 50) {
            if (strlen($url) <= $length) return $url;
            return substr($url, 0, $length) . '...';
        }
    }

    // ========== CLASS'I BAŞLAT ==========
    add_action('init', function() {
        UniversalEditor_FrameStyler::getInstance();
        error_log("🔥 FrameStyler init ile başlatıldı!");
    });
    
}

// ========== GÜVENLİ FRONTEND FIX ==========
if (!function_exists('ue_safe_shortcode_fix')) {
    function ue_safe_shortcode_fix() {
        if (class_exists('UniversalEditor_FrameStyler')) {
            $instance = UniversalEditor_FrameStyler::getInstance();
            if (!is_admin() && $instance) {
                error_log("✅ Güvenli fix: FrameStyler instance frontend'de hazır");
            }
        }
    }
    add_action('wp', 'ue_safe_shortcode_fix', 0);
    add_action('wp_loaded', 'ue_safe_shortcode_fix', 0);
}

add_filter('the_content', function($content) {
    if (!is_admin() && (strpos($content, '[') !== false)) {
        $content = do_shortcode($content);
    }
    return $content;
}, 20);

error_log("🚀 FRAME-STYLER DOSYASI YÜKLENDİ!");