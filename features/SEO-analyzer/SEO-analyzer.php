<?php
/**
 * Universal Editor - SEO Analyzer Module
 * AI-writer.php yapısıyla birebir aynı formatta
 * 
 * @package UniversalEditor
 * @subpackage SEOAnalyzer
 */

if (!defined('ABSPATH')) {
    exit;
}

class UniversalEditor_SEOAnalyzer {
    
    /**
     * Singleton instance
     */
    private static $instance = null;
    
    /**
     * Module paths
     */
    private $module_base_path;
    private $feature_base_path;
    private $module_base_url;
    private $feature_base_url;
    
    /**
     * SEO skoru (0-100)
     */
    private $seo_score = 0;
    
    /**
     * Analiz sonuçları
     */
    private $analysis_results = [];
    
    /**
     * Öneriler listesi
     */
    private $suggestions = [];
    
    /**
     * Get singleton instance
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->module_base_path = wp_normalize_path(ABSPATH . 'masal-panel/modules/universal-editor');
        $this->feature_base_path = $this->module_base_path . '/features/SEO-analyzer';
        $this->module_base_url = site_url('/masal-panel/modules/universal-editor');
        $this->feature_base_url = $this->module_base_url . '/features/SEO-analyzer';
        
        $this->maybe_load_adapter();
        $this->init_hooks();
        
        if (function_exists('error_log')) {
            error_log('✅ UniversalEditor_SEOAnalyzer başlatıldı');
        }
    }
    
    /**
     * AI SEO Engine adapter'ını yükle
     */
    private function maybe_load_adapter() {
        if (class_exists('UE_AI_SEO_Adapter')) {
            return;
        }
        
        $adapter = $this->module_base_path . '/core/ai-seo-adapter.php';
        if (file_exists($adapter)) {
            require_once $adapter;
        }
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('edit_form_after_editor', [$this, 'render_seo_surface'], 10);
        
        // AJAX handlers
        add_action('wp_ajax_ue_seo_analyze', [$this, 'ajax_seo_analyze']);
        add_action('wp_ajax_ue_seo_suggestions', [$this, 'ajax_seo_get_suggestions']);
        add_action('wp_ajax_ue_seo_keywords', [$this, 'ajax_seo_keyword_suggestion']);
    }
    
    /**
     * Enqueue CSS and JS
     */
    public function enqueue_assets($hook) {
        if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
            return;
        }
        
        $css_path = $this->feature_base_path . '/assets/css/seo.css';
        $js_path = $this->feature_base_path . '/assets/js/seo.js';
        
        // CSS
        if (file_exists($css_path)) {
            wp_enqueue_style(
                'ue-seo-analyzer-css',
                $this->feature_base_url . '/assets/css/seo.css',
                [],
                filemtime($css_path)
            );
        } else {
            $this->add_inline_css();
        }
        
        // JS
        if (file_exists($js_path)) {
            wp_enqueue_script(
                'ue-seo-analyzer-js',
                $this->feature_base_url . '/assets/js/seo.js',
                ['jquery', 'wp-tinymce'],
                filemtime($js_path),
                true
            );
        } else {
            $this->add_inline_js();
            wp_register_script('ue-seo-analyzer-js', false, ['jquery', 'wp-tinymce'], '1.0.0', true);
            wp_enqueue_script('ue-seo-analyzer-js');
        }
        
        // Localize script
        wp_localize_script('ue-seo-analyzer-js', 'ue_seo_ajax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ue_seo_nonce'),
            'strings' => [
                'analyzing' => __('SEO Analizi Yapılıyor...', 'universal-editor'),
                'score' => __('SEO Skoru', 'universal-editor'),
                'word_count' => __('Kelime Sayısı', 'universal-editor'),
                'reading_time' => __('Okuma Süresi', 'universal-editor'),
                'title_analysis' => __('Başlık Analizi', 'universal-editor'),
                'h1_check' => __('H1 Kontrolü', 'universal-editor'),
                'suggestions' => __('Öneriler', 'universal-editor'),
                'error' => __('Bir hata oluştu', 'universal-editor')
            ]
        ]);
    }
    
    /**
     * Inline CSS fallback
     */
    private function add_inline_css() {
        $css = '
        .ue-seo-surface{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);border-radius:16px;margin:20px 0 30px;padding:24px;color:#fff}
        .ue-seo-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;padding-bottom:16px;border-bottom:1px solid rgba(255,255,255,0.2)}
        .ue-seo-title{display:flex;align-items:center;gap:12px}
        .ue-seo-title h3{margin:0;color:#fff;font-size:20px}
        .ue-seo-analyze-btn{background:#fff !important;color:#667eea !important;border:none !important;padding:8px 20px !important;border-radius:8px !important;font-weight:600 !important}
        .ue-seo-main-panel{display:flex;gap:30px;margin-bottom:30px;flex-wrap:wrap}
        .ue-seo-score-circle{width:130px;height:130px;position:relative}
        .ue-seo-score-circle svg{width:100%;height:100%;transform:rotate(-90deg)}
        .ue-seo-score-bg{fill:none;stroke:rgba(255,255,255,0.2);stroke-width:8}
        .ue-seo-score-value{fill:none;stroke:#ffd700;stroke-width:8;stroke-dasharray:283;stroke-dashoffset:283;transition:stroke-dashoffset 0.8s ease}
        .ue-seo-score-text{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center}
        .ue-seo-score-number{font-size:36px;font-weight:bold;display:block;color:#fff}
        .ue-seo-score-label{font-size:11px;opacity:0.8;color:#fff}
        .ue-seo-stats{flex:1;display:flex;gap:20px;flex-wrap:wrap}
        .ue-seo-stat{flex:1;background:rgba(255,255,255,0.12);padding:16px;border-radius:12px;display:flex;align-items:center;gap:14px}
        .ue-seo-stat-icon{font-size:32px}
        .ue-seo-stat-label{font-size:11px;opacity:0.7;color:#fff}
        .ue-seo-stat-value{font-size:22px;font-weight:bold;color:#fff}
        .ue-seo-details{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;margin-bottom:25px}
        .ue-seo-section{background:rgba(255,255,255,0.1);padding:16px;border-radius:12px}
        .ue-seo-section h4{margin:0 0 12px 0;font-size:13px;color:#fff}
        .ue-seo-check{font-size:13px;color:rgba(255,255,255,0.9)}
        .check-good{color:#4caf50}.check-warning{color:#ff9800}.check-bad{color:#f44336}
        .ue-seo-suggestions{background:rgba(255,255,255,0.1);padding:18px;border-radius:12px;margin-top:10px}
        .ue-seo-suggestions h4{margin:0 0 14px 0;font-size:14px;color:#fff}
        .ue-suggestions-list{list-style:none;margin:0;padding:0}
        .ue-suggestions-list li{padding:10px 0;border-bottom:1px solid rgba(255,255,255,0.1);font-size:13px;color:rgba(255,255,255,0.9);display:flex;align-items:flex-start;gap:10px}
        .ue-seo-loading{position:absolute;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.75);border-radius:16px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:16px}
        .ue-seo-spinner{width:48px;height:48px;border:4px solid rgba(255,255,255,0.2);border-top-color:#fff;border-radius:50%;animation:ue-seo-spin 0.6s linear infinite}
        @keyframes ue-seo-spin{to{transform:rotate(360deg)}}
        @media (max-width:768px){.ue-seo-header{flex-direction:column;align-items:flex-start}.ue-seo-main-panel{flex-direction:column;align-items:center}}
        ';
        
        add_action('admin_head', function() use ($css) {
            echo '<style>' . $css . '</style>';
        });
    }
    
    /**
     * Inline JS fallback
     */
    private function add_inline_js() {
        $js = '
        jQuery(document).ready(function($) {
            function getEditorText() {
                if (typeof tinymce !== "undefined") {
                    const editor = tinymce.get("content");
                    if (editor && !editor.isHidden()) {
                        return editor.getContent({format: "text"}) || "";
                    }
                }
                return $("#content").val() || "";
            }
            $(".ue-seo-analyze-btn").on("click", function() {
                $(".ue-seo-loading").show();
                $.post(ajaxurl, {
                    action: "ue_seo_analyze",
                    content: getEditorText(),
                    title: $("#title").val(),
                    nonce: ue_seo_ajax.nonce
                }, function(response) {
                    $(".ue-seo-loading").hide();
                    if(response.success && response.data) {
                        $(".ue-seo-score-number").text(response.data.score || 0);
                        $("#ue-word-count").text(response.data.word_count || 0);
                    }
                });
            });
        });';
        
        add_action('admin_footer', function() use ($js) {
            echo '<script>' . $js . '</script>';
        });
    }
    
    /**
     * Render SEO Surface (AI-writer'ın hemen altında)
     */
    public function render_seo_surface($post) {
        if (!is_object($post) || !isset($post->post_type) || $post->post_type !== 'post') {
            return;
        }
        
        $ai_seo_available = class_exists('UE_AI_SEO_Adapter') && UE_AI_SEO_Adapter::is_available();
        ?>
        <div id="ue-seo-surface" class="ue-seo-surface">
            <div class="ue-seo-header">
                <div class="ue-seo-title">
                    <span class="ue-seo-icon">🔍</span>
                    <h3><?php _e('SEO Analiz ve Optimizasyon', 'universal-editor'); ?></h3>
                </div>
                <div class="ue-seo-status">
                    <span class="ue-seo-status-badge <?php echo $ai_seo_available ? 'is-ready' : 'is-fallback'; ?>">
                        <?php echo $ai_seo_available ? '🤖 AI SEO Aktif' : '📊 Basit Analiz'; ?>
                    </span>
                    <button type="button" class="button button-primary ue-seo-analyze-btn">
                        <?php _e('SEO Analiz Yap', 'universal-editor'); ?>
                    </button>
                </div>
            </div>
            
            <div class="ue-seo-content">
                <!-- Ana SEO Panel -->
                <div class="ue-seo-main-panel">
                    <!-- Skor Göstergesi -->
                    <div class="ue-seo-score-container">
                        <div class="ue-seo-score-circle">
                            <svg viewBox="0 0 100 100">
                                <circle class="ue-seo-score-bg" cx="50" cy="50" r="45" />
                                <circle class="ue-seo-score-value" cx="50" cy="50" r="45" />
                            </svg>
                            <div class="ue-seo-score-text">
                                <span class="ue-seo-score-number">0</span>
                                <span class="ue-seo-score-label"><?php _e('SEO Skoru', 'universal-editor'); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- İstatistikler -->
                    <div class="ue-seo-stats">
                        <div class="ue-seo-stat">
                            <span class="ue-seo-stat-icon">📝</span>
                            <div class="ue-seo-stat-info">
                                <span class="ue-seo-stat-label"><?php _e('Kelime Sayısı', 'universal-editor'); ?></span>
                                <span class="ue-seo-stat-value" id="ue-word-count">0</span>
                            </div>
                        </div>
                        <div class="ue-seo-stat">
                            <span class="ue-seo-stat-icon">⏱️</span>
                            <div class="ue-seo-stat-info">
                                <span class="ue-seo-stat-label"><?php _e('Okuma Süresi', 'universal-editor'); ?></span>
                                <span class="ue-seo-stat-value" id="ue-reading-time">0 <?php _e('dk', 'universal-editor'); ?></span>
                            </div>
                        </div>
                        <div class="ue-seo-stat">
                            <span class="ue-seo-stat-icon">📊</span>
                            <div class="ue-seo-stat-info">
                                <span class="ue-seo-stat-label"><?php _e('Okunabilirlik', 'universal-editor'); ?></span>
                                <span class="ue-seo-stat-value" id="ue-readability">-</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Detaylı Analiz -->
                <div class="ue-seo-details">
                    <div class="ue-seo-section">
                        <h4><?php _e('📋 Başlık Analizi', 'universal-editor'); ?></h4>
                        <div id="ue-title-analysis" class="ue-seo-check"></div>
                    </div>
                    
                    <div class="ue-seo-section">
                        <h4><?php _e('🔖 H1 Etiketi', 'universal-editor'); ?></h4>
                        <div id="ue-h1-analysis" class="ue-seo-check"></div>
                    </div>
                    
                    <div class="ue-seo-section">
                        <h4><?php _e('📑 Alt Başlıklar (H2/H3)', 'universal-editor'); ?></h4>
                        <div id="ue-headings-analysis" class="ue-seo-check"></div>
                    </div>
                    
                    <div class="ue-seo-section">
                        <h4><?php _e('🖼️ Görsel Optimizasyonu', 'universal-editor'); ?></h4>
                        <div id="ue-images-analysis" class="ue-seo-check"></div>
                    </div>
                    
                    <div class="ue-seo-section">
                        <h4><?php _e('🔗 İç Bağlantılar', 'universal-editor'); ?></h4>
                        <div id="ue-links-analysis" class="ue-seo-check"></div>
                    </div>
                </div>
                
                <!-- Öneriler Listesi -->
                <div class="ue-seo-suggestions">
                    <h4><?php _e('💡 SEO Önerileri', 'universal-editor'); ?></h4>
                    <ul id="ue-suggestions-list" class="ue-suggestions-list"></ul>
                </div>
                
                <!-- Loading Overlay -->
                <div class="ue-seo-loading" style="display: none;">
                    <div class="ue-seo-spinner"></div>
                    <p><?php _e('SEO analizi yapılıyor...', 'universal-editor'); ?></p>
                </div>
            </div>
        </div>
        
        <style>
        .ue-seo-status {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .ue-seo-status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .ue-seo-status-badge.is-ready {
            background: #4caf50;
            color: white;
        }
        .ue-seo-status-badge.is-fallback {
            background: #ff9800;
            color: white;
        }
        </style>
        <?php
    }
    
    /**
     * AJAX: SEO Analizi Yap
     */
    public function ajax_seo_analyze() {
        $nonce = isset($_POST['nonce']) ? sanitize_text_field($_POST['nonce']) : '';
        if (!wp_verify_nonce($nonce, 'ue_seo_nonce')) {
            wp_send_json_error('Geçersiz güvenlik anahtarı', 403);
        }
        
        $content = isset($_POST['content']) ? wp_kses_post($_POST['content']) : '';
        $title = isset($_POST['title']) ? sanitize_text_field($_POST['title']) : '';
        
        if (!$content && !$title) {
            wp_send_json_error('İçerik veya başlık boş', 400);
        }
        
        // 🔥 AI SEO ENGINE'E BAĞLAN
        if (class_exists('UE_AI_SEO_Adapter') && UE_AI_SEO_Adapter::is_available()) {
            $result = UE_AI_SEO_Adapter::analyze([
                'content' => $content,
                'title' => $title,
            ]);
            
            if ($result['success']) {
                wp_send_json_success($result['data']);
                return;
            }
        }
        
        // FALLBACK: Basit SEO analizi (AI SEO Engine yoksa)
        $this->analyze_content($content, $title);
        
        wp_send_json_success([
            'score' => $this->seo_score,
            'word_count' => $this->analysis_results['word_count'] ?? 0,
            'reading_time' => $this->analysis_results['reading_time'] ?? 0,
            'title_analysis' => $this->analysis_results['title_analysis'] ?? [],
            'h1_analysis' => $this->analysis_results['h1_analysis'] ?? [],
            'headings_analysis' => $this->analysis_results['headings_analysis'] ?? [],
            'images_analysis' => $this->analysis_results['images_analysis'] ?? [],
            'links_analysis' => $this->analysis_results['links_analysis'] ?? [],
            'suggestions' => $this->suggestions
        ]);
    }
    
    /**
     * AJAX: SEO Önerileri Al
     */
    public function ajax_seo_get_suggestions() {
        $nonce = isset($_POST['nonce']) ? sanitize_text_field($_POST['nonce']) : '';
        if (!wp_verify_nonce($nonce, 'ue_seo_nonce')) {
            wp_send_json_error('Geçersiz güvenlik anahtarı', 403);
        }
        
        $content = isset($_POST['content']) ? wp_kses_post($_POST['content']) : '';
        $title = isset($_POST['title']) ? sanitize_text_field($_POST['title']) : '';
        
        if (class_exists('UE_AI_SEO_Adapter') && UE_AI_SEO_Adapter::is_available()) {
            $suggestions = UE_AI_SEO_Adapter::get_suggestions($content, $title);
            wp_send_json_success(['suggestions' => $suggestions]);
            return;
        }
        
        $this->generate_suggestions($content, $title);
        wp_send_json_success(['suggestions' => $this->suggestions]);
    }
    
    /**
     * AJAX: Anahtar Kelime Önerisi
     */
    public function ajax_seo_keyword_suggestion() {
        $nonce = isset($_POST['nonce']) ? sanitize_text_field($_POST['nonce']) : '';
        if (!wp_verify_nonce($nonce, 'ue_seo_nonce')) {
            wp_send_json_error('Geçersiz güvenlik anahtarı', 403);
        }
        
        $query = isset($_POST['query']) ? sanitize_text_field($_POST['query']) : '';
        
        // Basit keyword öneri sistemi
        $suggestions = [
            $query,
            $query . ' nedir',
            $query . ' nasıl yapılır',
            'en iyi ' . $query,
            $query . ' önerileri',
            $query . ' fiyatları',
            $query . ' avantajları'
        ];
        
        wp_send_json_success(['keywords' => array_slice($suggestions, 0, 5)]);
    }
    
    /**
     * İçerik Analizi (Fallback sistem)
     */
    private function analyze_content($content, $title) {
        $clean_content = wp_strip_all_tags($content);
        $word_count = str_word_count($clean_content);
        $this->analysis_results['word_count'] = $word_count;
        
        // Okuma süresi (ortalama 250 kelime/dakika)
        $reading_time = max(1, ceil($word_count / 250));
        $this->analysis_results['reading_time'] = $reading_time;
        
        // Başlık analizi
        $title_length = strlen($title);
        if ($title_length >= 30 && $title_length <= 60) {
            $title_status = 'good';
            $title_msg = '✅ Başlık uzunluğu ideal (30-60 karakter)';
        } elseif ($title_length < 30 && $title_length > 0) {
            $title_status = 'warning';
            $title_msg = '⚠️ Başlık çok kısa (30-60 karakter olmalı)';
        } elseif ($title_length > 60) {
            $title_status = 'bad';
            $title_msg = '❌ Başlık çok uzun (60 karakterden az olmalı)';
        } else {
            $title_status = 'bad';
            $title_msg = '❌ Başlık girmediniz';
        }
        $this->analysis_results['title_analysis'] = [
            'status' => $title_status,
            'message' => $title_msg,
            'length' => $title_length
        ];
        
        // H1 analizi
        $has_h1 = preg_match('/<h1[^>]*>.*?<\/h1>/i', $content);
        $this->analysis_results['h1_analysis'] = [
            'status' => $has_h1 ? 'good' : 'bad',
            'message' => $has_h1 ? '✅ H1 etiketi mevcut' : '❌ H1 etiketi bulunamadı'
        ];
        
        // Alt başlıklar analizi (H2, H3)
        $h2_count = preg_match_all('/<h2[^>]*>.*?<\/h2>/i', $content, $matches);
        $h3_count = preg_match_all('/<h3[^>]*>.*?<\/h3>/i', $content, $matches);
        $has_heading_structure = ($h2_count > 0 || $h3_count > 0);
        $this->analysis_results['headings_analysis'] = [
            'status' => $has_heading_structure ? 'good' : 'warning',
            'message' => $has_heading_structure ? "✅ {$h2_count} H2, {$h3_count} H3 etiketi bulundu" : '⚠️ Alt başlık (H2/H3) kullanmanız önerilir',
            'h2_count' => $h2_count,
            'h3_count' => $h3_count
        ];
        
        // Görsel analizi
        preg_match_all('/<img[^>]+>/i', $content, $images);
        $total_images = count($images[0]);
        $images_with_alt = 0;
        foreach ($images[0] as $img) {
            if (preg_match('/alt=["\'][^"\']*["\']/i', $img)) {
                $images_with_alt++;
            }
        }
        $this->analysis_results['images_analysis'] = [
            'status' => ($total_images === 0 || $images_with_alt === $total_images) ? ($total_images === 0 ? 'warning' : 'good') : 'warning',
            'message' => $total_images === 0 ? '⚠️ Hiç görsel bulunamadı' : "✅ {$images_with_alt}/{$total_images} görselde alt text var",
            'total' => $total_images,
            'with_alt' => $images_with_alt
        ];
        
        // Bağlantı analizi
        preg_match_all('/<a[^>]+href=["\'][^"\']+["\'][^>]*>/i', $content, $links);
        $total_links = count($links[0]);
        $this->analysis_results['links_analysis'] = [
            'status' => $total_links > 0 ? 'good' : 'warning',
            'message' => $total_links > 0 ? "✅ {$total_links} iç bağlantı bulundu" : '⚠️ Hiç iç bağlantı yok',
            'total' => $total_links
        ];
        
        // SEO Skoru Hesapla
        $score = 0;
        $score += ($title_status === 'good' ? 25 : ($title_status === 'warning' ? 15 : 5));
        $score += ($has_h1 ? 20 : 0);
        $score += ($has_heading_structure ? 20 : 10);
        $score += ($word_count >= 300 ? 20 : ($word_count >= 150 ? 15 : 5));
        $score += ($total_links > 0 ? 15 : 5);
        
        $this->seo_score = min(100, $score);
        
        // Önerileri oluştur
        $this->generate_suggestions($content, $title);
    }
    
    /**
     * SEO Önerileri Oluştur
     */
    private function generate_suggestions($content, $title = '') {
        $this->suggestions = [];
        $word_count = str_word_count(wp_strip_all_tags($content));
        
        // Kelime sayısı önerisi
        if ($word_count < 300) {
            $this->suggestions[] = '⚠️ İçerik uzunluğu 300 kelimeden az. Daha detaylı içerik hazırlayın.';
        } elseif ($word_count >= 300 && $word_count < 600) {
            $this->suggestions[] = '✅ İçerik uzunluğu ideal seviyede, daha da zenginleştirebilirsiniz.';
        } else {
            $this->suggestions[] = '🌟 Harika! İçerik uzunluğu yeterli.';
        }
        
        // Başlık önerisi
        if (empty($title)) {
            $this->suggestions[] = '📝 Başlık girmediniz. SEO için başlık çok önemlidir.';
        } elseif (strlen($title) < 30) {
            $this->suggestions[] = '📝 Başlığınız 30 karakterden kısa. Daha açıklayıcı bir başlık ekleyin.';
        } elseif (strlen($title) > 60) {
            $this->suggestions[] = '📝 Başlığınız 60 karakterden uzun. Kısaltarak daha etkili hale getirin.';
        } else {
            $this->suggestions[] = '✅ Başlık uzunluğu ideal.';
        }
        
        // H1 önerisi
        if (!preg_match('/<h1[^>]*>.*?<\/h1>/i', $content)) {
            $this->suggestions[] = '🏷️ H1 etiketi ekleyerek içeriğin ana başlığını belirtin.';
        }
        
        // Alt başlık önerisi
        $h2_count = preg_match_all('/<h2[^>]*>.*?<\/h2>/i', $content, $matches);
        if ($h2_count < 2 && $word_count > 300) {
            $this->suggestions[] = '📑 Alt başlıklar (H2) ekleyerek içeriği bölümlere ayırın.';
        }
        
        // Görsel önerisi
        preg_match_all('/<img[^>]+>/i', $content, $images);
        $total_images = count($images[0]);
        if ($total_images === 0 && $word_count > 200) {
            $this->suggestions[] = '🖼️ Görsel eklemek içeriğinizi daha çekici hale getirir.';
        } else {
            $images_with_alt = 0;
            foreach ($images[0] as $img) {
                if (preg_match('/alt=["\']([^"\']*)["\']/i', $img, $alt_match)) {
                    if (strlen($alt_match[1]) > 0) {
                        $images_with_alt++;
                    }
                }
            }
            if ($images_with_alt < $total_images) {
                $this->suggestions[] = '🖼️ Tüm görsellerinize alt text (alternatif metin) ekleyin.';
            }
        }
        
        // Okunabilirlik önerisi
        $sentences = preg_split('/[.!?]+/', wp_strip_all_tags($content));
        $avg_sentence_length = $word_count / max(1, count($sentences));
        if ($avg_sentence_length > 25) {
            $this->suggestions[] = '✍️ Cümleleriniz çok uzun. Daha kısa ve anlaşılır cümleler kurun.';
        }
        
        // İç bağlantı önerisi
        $total_links = preg_match_all('/<a[^>]+href=["\'][^"\']+["\'][^>]*>/i', $content, $matches);
        if ($total_links < 2) {
            $this->suggestions[] = '🔗 İç bağlantılar ekleyerek diğer içeriklerinize yönlendirme yapın.';
        }
        
        if (empty($this->suggestions)) {
            $this->suggestions[] = '✅ SEO açısından iyi görünüyor!';
        }
    }
}

// Initialize
UniversalEditor_SEOAnalyzer::getInstance();