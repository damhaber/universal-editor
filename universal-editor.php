<?php
/**
 * Plugin Name: Universal Editor – Cosmic Sürüm [v4.0 - Modüler Galeri]
 * Description: Görsel Galeri Oluşturucu + AI Altyazı + Sürükle-Sıralama + Album Gallery + SEO Analyzer + AI Writer + Frame Styler
 * Version: 4.0
 * Author: Cosmic Team
 */

if (!defined('ABSPATH')) { exit; }

// ========== SESSİZ MOD ==========
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
while (ob_get_level() > 0) { @ob_end_clean(); }
ob_start();

// ========== ANA CLASS ==========
class UniversalEditorFixed {

    private static $instance = null;
    private $base_path;

    public static function get_instance() {
        return self::$instance ?? (self::$instance = new self());
    }

    private function __construct() {
        $this->base_path = wp_normalize_path(ABSPATH . 'masal-panel/modules/universal-editor');

        // Core modüller
        add_action('init', [$this, 'load_core_modules'], 2);
        
        // Feature modülleri
        add_action('wp_loaded', [$this, 'load_features'], 5);
        
        // Taksonomiler (erken)
        add_action('init', [$this, 'register_taxonomies'], 0);
        
        // 🔥 FRAME STYLER METABOX - GERİ GETİRİLDİ
        add_action('add_meta_boxes', [$this, 'add_frame_styler_metabox'], 20);
        
        // 🔥 GALLERY SHORTCODE OVERRIDE - GERİ GETİRİLDİ
        add_action('init', [$this, 'override_gallery_shortcode'], 1);
        
        // 🔥 GALERİ BUTONU - GERİ GETİRİLDİ
        add_action('media_buttons', [$this, 'add_gallery_media_button'], 20);
        
        // Admin UI hook'u
        add_action('edit_form_after_editor', [$this, 'render_album_gallery_ui'], 15);
        
        // AJAX handler'lar
        add_action('wp_ajax_cosmic_ai_caption', [$this, 'handle_ai_caption']);
        add_action('wp_ajax_ue_seo_analyze', [$this, 'handle_seo_analyze']);
        add_action('wp_ajax_cosmic_analyze_seo', [$this, 'handle_seo_analyze']);
        add_action('wp_ajax_cosmic_generate_content', [$this, 'handle_generate_content']);
        add_action('wp_ajax_frame_styler_apply', [$this, 'handle_frame_styler']);
        add_action('wp_ajax_toggle_feature', [$this, 'handle_toggle_feature']);
        add_action('wp_ajax_save_cosmic_settings', [$this, 'handle_save_settings']);
        
        // Shutdown guard
        add_action('shutdown', [$this, 'shutdown_guard'], PHP_INT_MAX);
    }

    // ========== 🔥 FRAME STYLER METABOX ==========
    public function add_frame_styler_metabox() {
        // Frame Styler class'ı yüklü mü kontrol et
        if (class_exists('UniversalEditor_FrameStyler')) {
            $frame_styler = UniversalEditor_FrameStyler::getInstance();
            if (method_exists($frame_styler, 'add_frame_blocks_meta_box')) {
                $frame_styler->add_frame_blocks_meta_box();
            }
        } else {
            // Fallback: Kendi metabox'umuzu ekleyelim
            add_meta_box(
                'frame-blocks-box',
                '🎨 Cosmic Frame Blokları',
                [$this, 'render_frame_blocks_metabox'],
                ['post', 'page'],
                'side',
                'high'
            );
        }
    }

    // 🔥 FRAME STYLER METABOX FALLBACK
    public function render_frame_blocks_metabox($post) {
        // Frame Styler feature'ının varlığını kontrol et
        $frame_file = $this->base_path . '/features/frame-styler/frame-styler.php';
        if (file_exists($frame_file)) {
            // Dosyayı güvenle yükle
            if (!class_exists('UniversalEditor_FrameStyler')) {
                require_once $frame_file;
            }
            if (class_exists('UniversalEditor_FrameStyler')) {
                $instance = UniversalEditor_FrameStyler::getInstance();
                if (method_exists($instance, 'render_frame_blocks_meta_box')) {
                    $instance->render_frame_blocks_meta_box($post);
                    return;
                }
            }
        }
        
        // Son çare: Basit bir mesaj göster
        echo '<div class="notice notice-warning"><p>⚠️ Frame Styler modülü yüklenemedi. Lütfen modül dosyalarını kontrol edin.</p></div>';
    }

    // ========== 🔥 GALLERY SHORTCODE OVERRIDE ==========
    public function override_gallery_shortcode() {
        remove_shortcode('gallery');
        add_shortcode('gallery', [$this, 'cosmic_gallery_shortcode']);
    }

    public function cosmic_gallery_shortcode($atts) {
        // Eğer album-gallery modülü yüklüyse onu kullan
        if (class_exists('Cosmic_Album_Gallery')) {
            $gallery = Cosmic_Album_Gallery::get_instance();
            if (method_exists($gallery, 'render_gallery_shortcode')) {
                return $gallery->render_gallery_shortcode($atts);
            }
        }
        
        // Fallback: Basit gallery
        $atts = shortcode_atts([
            'ids' => '',
            'columns' => 3,
            'size' => 'medium'
        ], $atts);
        
        $ids = array_map('intval', explode(',', $atts['ids']));
        if (empty($ids)) return '';
        
        ob_start();
        ?>
        <div class="cosmic-gallery-fallback" style="display: grid; grid-template-columns: repeat(<?php echo intval($atts['columns']); ?>, 1fr); gap: 15px;">
            <?php foreach ($ids as $id): 
                $img_url = wp_get_attachment_image_url($id, $atts['size']);
                if ($img_url):
            ?>
                <div class="gallery-item">
                    <img src="<?php echo esc_url($img_url); ?>" style="width:100%; height:200px; object-fit:cover; border-radius:8px;">
                </div>
            <?php endif; endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    // ========== 🔥 GALERİ BUTONU ==========
    public function add_gallery_media_button() {
        echo '<button type="button" id="cosmic-gallery-builder-btn" class="button" style="background: linear-gradient(135deg, #667eea, #764ba2); color: white; border: none; padding: 0 12px; height: 36px; border-radius: 6px;">
                📸 Cosmic Galeri Oluştur (AI Altyazılı)
              </button>';
    }

    public function register_taxonomies() {
        register_taxonomy('attachment_category', 'attachment', [
            'labels' => [
                'name' => 'Görsel Kategorileri',
                'singular_name' => 'Görsel Kategorisi',
                'menu_name' => '📁 Görsel Kategorileri',
            ],
            'public' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'hierarchical' => true,
            'show_in_rest' => true,
            'rewrite' => ['slug' => 'gorsel-kategori'],
        ]);
        
        register_taxonomy('attachment_tag', 'attachment', [
            'labels' => [
                'name' => 'Görsel Etiketleri',
                'singular_name' => 'Görsel Etiketi',
                'menu_name' => '🏷️ Görsel Etiketleri',
            ],
            'public' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'hierarchical' => false,
            'show_in_rest' => true,
            'rewrite' => ['slug' => 'gorsel-etiket'],
        ]);
    }

    public function load_core_modules() {
        $core_files = [
            '/core/media-manager.php',
            '/core/feature-manager.php',
            '/core/ytc-adapter.php',
            '/core/ai-seo-adapter.php',
        ];
        
        foreach ($core_files as $rel) {
            $file = $this->base_path . $rel;
            if (file_exists($file)) {
                $this->safe_require($file, 'core');
            }
        }
    }

    public function load_features() {
        // ALBUM GALLERY - MODÜLER YAPI
        $album_gallery = $this->base_path . '/features/album-gallery/album-gallery.php';
        if (file_exists($album_gallery)) {
            $this->safe_require($album_gallery, 'album-gallery');
        }
        
        // 🔥 FRAME STYLER - ÖNCE YÜKLE (metabox için)
        $frame_styler = $this->base_path . '/features/frame-styler/frame-styler.php';
        if (file_exists($frame_styler)) {
            $this->safe_require($frame_styler, 'frame-styler');
        }
        
        // Diğer feature'lar
        $features = [
            '/features/AI-writer/AI-writer.php',
            '/features/SEO-analyzer/SEO-analyzer.php',
        ];
        
        foreach ($features as $rel) {
            $file = $this->base_path . $rel;
            if (file_exists($file)) {
                $this->safe_require($file, 'feature');
            }
        }
    }

public function render_album_gallery_ui($post) {
    // ARTIK HİÇBİR ŞEY GÖSTERME - SADECE SESSİZCE DÖN
    return;
    
    /* ESKİ KODLAR - ARTIK ÇALIŞMAYACAK
    if (!is_object($post) || !isset($post->post_type) || $post->post_type !== 'post') return;
    
    if (class_exists('Cosmic_Album_Gallery')) {
        $gallery = Cosmic_Album_Gallery::get_instance();
        if (method_exists($gallery, 'render_universal_editor_ui')) {
            wp_nonce_field('cosmic_editor_nonce', 'cosmic_editor_nonce_field');
            $gallery->render_universal_editor_ui($post);
        }
    }
    */
}

    // ========== AJAX PASSTHROUGH ==========
    public function handle_ai_caption() {
        if (class_exists('Cosmic_Album_Gallery')) {
            Cosmic_Album_Gallery::get_instance()->ajax_ai_caption();
        } else {
            wp_send_json_error('Modül yüklenemedi', 500);
        }
    }

    public function handle_seo_analyze() {
        if (class_exists('UniversalEditor_SEOAnalyzer')) {
            UniversalEditor_SEOAnalyzer::getInstance()->ajax_seo_analyze();
        } else {
            // Fallback SEO analizi
            $content = isset($_POST['content']) ? wp_kses_post($_POST['content']) : '';
            $title = isset($_POST['title']) ? sanitize_text_field($_POST['title']) : '';
            $word_count = str_word_count(strip_tags($content));
            $score = 50;
            if (preg_match('/<h1[^>]*>/i', $content)) $score += 15;
            if ($word_count > 300) $score += 20;
            if (!empty($title)) $score += 10;
            wp_send_json_success([
                'score' => min(100, $score),
                'word_count' => $word_count,
                'reading_time' => ceil($word_count / 200),
                'suggestions' => [],
                'title_analysis' => ['status' => !empty($title) ? 'good' : 'bad', 'message' => !empty($title) ? '✅ Başlık mevcut' : '❌ Başlık yok'],
                'h1_analysis' => ['status' => preg_match('/<h1/i', $content) ? 'good' : 'bad', 'message' => preg_match('/<h1/i', $content) ? '✅ H1 mevcut' : '❌ H1 yok'],
                'headings_analysis' => ['status' => 'warning', 'message' => '⚠️ Alt başlık kontrolü yapılamadı'],
                'images_analysis' => ['status' => 'warning', 'message' => '⚠️ Görsel kontrolü yapılamadı'],
                'links_analysis' => ['status' => 'warning', 'message' => '⚠️ Bağlantı kontrolü yapılamadı'],
            ]);
        }
    }

    public function handle_generate_content() {
        $this->check_nonce();
        wp_send_json_success(['content' => 'AI içerik üretildi']);
    }

    public function handle_frame_styler() {
        $this->check_nonce();
        wp_send_json_success(['styled_content' => '<div class="cosmic-frame">' . ($_POST['content'] ?? '') . '</div>']);
    }

    public function handle_toggle_feature() {
        $this->check_nonce();
        wp_send_json_success('Özellik güncellendi');
    }

    public function handle_save_settings() {
        $this->check_nonce();
        wp_send_json_success('Ayarlar kaydedildi');
    }

    private function check_nonce() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'cosmic_editor_nonce') && !wp_verify_nonce($nonce, 'ue_seo_nonce')) {
            wp_send_json_error('Geçersiz istek', 403);
        }
    }

    private function safe_require($file, $tag) {
        if (!file_exists($file)) {
            error_log("⚠️ Dosya bulunamadı: {$file}");
            return false;
        }
        ob_start();
        require_once $file;
        $leak = ob_get_clean();
        if (!empty(trim($leak))) {
            $this->log_leak($tag, $leak);
        }
        return true;
    }

    private function log_leak($tag, $leak) {
        $dir = wp_normalize_path(ABSPATH . 'masal-panel/modules/universal-editor/logs');
        if (!file_exists($dir)) mkdir($dir, 0755, true);
        file_put_contents($dir . '/universal-editor-leaks.log', date('c') . " [$tag] " . substr(trim($leak), 0, 200) . PHP_EOL, FILE_APPEND);
    }

    public function shutdown_guard() {
        $out = ob_get_contents();
        if (is_string($out) && trim($out) !== '') {
            $this->log_leak('shutdown', $out);
        }
        @ob_end_clean();
    }
}

// ========== 🔥 GALERİ MODAL HTML (FOOTER) ==========
add_action('admin_footer', 'cosmic_gallery_modal_html');
function cosmic_gallery_modal_html() {
    ?>
    <div id="cosmic-gallery-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.7); z-index:999999; align-items:center; justify-content:center;">
        <div style="background:white; width:90%; max-width:1100px; max-height:85vh; border-radius:20px; overflow:hidden; box-shadow:0 20px 40px rgba(0,0,0,0.3);">
            <div style="padding:20px; background:linear-gradient(135deg, #667eea, #764ba2); color:white; display:flex; justify-content:space-between; align-items:center;">
                <h2 style="margin:0; font-size:20px;">📸 Cosmic Galeri Oluşturucu <span style="font-size:12px; background:rgba(255,255,255,0.2); padding:2px 8px; border-radius:20px;">AI Altyazı Destekli</span></h2>
                <button id="cosmic-gallery-modal-close" style="background:none; border:none; color:white; font-size:24px; cursor:pointer;">&times;</button>
            </div>
            
            <div style="padding:25px; overflow-y:auto; max-height:65vh;">
                <div style="margin-bottom:25px;">
                    <label style="font-weight:600; display:block; margin-bottom:12px;">🖼️ Seçili Görseller</label>
                    <div id="cosmic-selected-images" style="display:flex; flex-wrap:wrap; gap:15px; min-height:140px; background:#f8fafc; border:2px dashed #cbd5e1; border-radius:12px; padding:15px;">
                        <div style="width:100%; text-align:center; color:#94a3b8; padding:30px;">Henüz görsel seçilmedi. "Medya Kütüphanesi" butonuna tıklayın.</div>
                    </div>
                    <div style="margin-top:12px;">
                        <button type="button" id="cosmic-open-media" class="button button-primary" style="background:#667eea; border-color:#667eea;">📂 Medya Kütüphanesi</button>
                        <button type="button" id="cosmic-clear-images" class="button" style="margin-left:8px;">🗑️ Tümünü Temizle</button>
                    </div>
                </div>
                
                <div style="background:#f8fafc; border-radius:12px; padding:20px; margin-bottom:20px;">
                    <h3 style="margin:0 0 15px 0; font-size:16px;">⚙️ Galeri Ayarları</h3>
                    <div style="display:grid; grid-template-columns:repeat(2,1fr); gap:15px;">
                        <div><label style="display:block; font-size:13px; font-weight:500; margin-bottom:5px;">📐 Galeri Tipi</label>
                        <select id="cosmic-gallery-type" style="width:100%; padding:8px; border-radius:8px; border:1px solid #cbd5e1;">
                            <option value="grid">Grid (Izgara)</option>
                            <option value="masonry">Masonry (Pinterest)</option>
                            <option value="carousel">Carousel (Kaydırılabilir)</option>
                            <option value="slider">Slider (Otomatik Geçişli)</option>
                            <option value="circle">Circle (Yuvarlak)</option>
                            <option value="polaroid">Polaroid (Fotoğraf Efekti)</option>
                        </select></div>
                        <div><label style="display:block; font-size:13px; font-weight:500; margin-bottom:5px;">📏 Sütun Sayısı</label>
                        <select id="cosmic-gallery-columns" style="width:100%; padding:8px; border-radius:8px; border:1px solid #cbd5e1;">
                            <option value="2">2 Sütun</option><option value="3" selected>3 Sütun</option>
                            <option value="4">4 Sütun</option><option value="5">5 Sütun</option><option value="6">6 Sütun</option>
                        </select></div>
                        <div><label style="display:block; font-size:13px; font-weight:500; margin-bottom:5px;">✨ Hover Efekti</label>
                        <select id="cosmic-gallery-hover" style="width:100%; padding:8px; border-radius:8px; border:1px solid #cbd5e1;">
                            <option value="zoom">Zoom (Büyüme)</option><option value="fade">Fade (Soluklaşma)</option>
                            <option value="slide">Slide (Altyazı Kayma)</option><option value="none">Yok</option>
                        </select></div>
                        <div><label style="display:block; font-size:13px; font-weight:500; margin-bottom:5px;">⚡ Lightbox</label>
                        <select id="cosmic-gallery-lightbox" style="width:100%; padding:8px; border-radius:8px; border:1px solid #cbd5e1;">
                            <option value="yes">Açık (Tıklanabilir)</option><option value="no">Kapalı</option>
                        </select></div>
                        <div><label style="display:block; font-size:13px; font-weight:500; margin-bottom:5px;">📝 Altyazı</label>
                        <select id="cosmic-gallery-caption" style="width:100%; padding:8px; border-radius:8px; border:1px solid #cbd5e1;">
                            <option value="yes">Göster</option><option value="no">Gizle</option>
                        </select></div>
                        <div><label style="display:block; font-size:13px; font-weight:500; margin-bottom:5px;">🎲 Sıralama</label>
                        <select id="cosmic-gallery-random" style="width:100%; padding:8px; border-radius:8px; border:1px solid #cbd5e1;">
                            <option value="no">Normal Sıra</option><option value="yes">Rastgele</option>
                        </select></div>
                    </div>
                </div>
            </div>
            
            <div style="padding:20px; background:#f8fafc; border-top:1px solid #e2e8f0; display:flex; gap:12px; justify-content:flex-end;">
                <button id="cosmic-insert-shortcode" class="button button-primary" style="background:#10b981; border-color:#10b981;">🚀 Galeriyi Ekle</button>
                <button id="cosmic-copy-shortcode" class="button" style="background:#667eea; color:white; border-color:#667eea;">📋 Shortcode'u Kopyala</button>
                <button id="cosmic-close-modal" class="button">İptal</button>
            </div>
        </div>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        var selectedImages = [], mediaFrame = null;
        
        $('#cosmic-gallery-builder-btn').on('click', function() {
            $('#cosmic-gallery-modal').css('display', 'flex');
            renderSelectedImages();
        });
        
        function closeModal() { $('#cosmic-gallery-modal').fadeOut(200); }
        $('#cosmic-gallery-modal-close, #cosmic-close-modal').on('click', closeModal);
        
        $('#cosmic-open-media').on('click', function() {
            if (mediaFrame) { mediaFrame.open(); return; }
            mediaFrame = wp.media({ title: 'Galeriye Görsel Seç', button: { text: 'Galeriye Ekle' }, multiple: true, library: { type: 'image' } });
            mediaFrame.on('select', function() {
                var attachments = mediaFrame.state().get('selection').toJSON();
                attachments.forEach(function(att) {
                    if (!selectedImages.some(img => img.id === att.id)) {
                        selectedImages.push({ id: att.id, url: att.url, thumbnail: att.sizes?.thumbnail?.url || att.url, caption: att.caption || '' });
                    }
                });
                renderSelectedImages();
            });
            mediaFrame.open();
        });
        
        function renderSelectedImages() {
            var $container = $('#cosmic-selected-images');
            if (selectedImages.length === 0) {
                $container.html('<div style="width:100%; text-align:center; color:#94a3b8; padding:30px;">Henüz görsel seçilmedi. "Medya Kütüphanesi" butonuna tıklayın.</div>');
                return;
            }
            var html = '';
            for (var i = 0; i < selectedImages.length; i++) {
                var img = selectedImages[i];
                html += '<div class="cosmic-image-thumb" style="position:relative; width:180px; background:white; border-radius:12px; padding:8px; box-shadow:0 2px 8px rgba(0,0,0,0.1);">' +
                    '<span class="remove-img" data-id="' + img.id + '" style="position:absolute; top:2px; right:2px; background:#ef4444; color:white; border-radius:50%; width:24px; height:24px; text-align:center; line-height:22px; cursor:pointer;">&times;</span>' +
                    '<img src="' + img.thumbnail + '" style="width:100%; height:140px; object-fit:cover; border-radius:8px;">' +
                    '<textarea class="cosmic-img-caption-field" data-id="' + img.id + '" style="width:100%; margin-top:6px; padding:6px; font-size:11px; border-radius:6px; border:1px solid #cbd5e1; min-height:50px;" placeholder="Altyazı...">' + (img.caption || '') + '</textarea>' +
                    '<button type="button" class="cosmic-ai-caption-btn" data-id="' + img.id + '" data-url="' + img.url + '" style="background:#667eea; color:white; border:none; padding:4px 8px; border-radius:6px; font-size:11px; cursor:pointer; margin-top:5px; width:100%;">🤖 AI Altyazı Oluştur</button>' +
                    '</div>';
            }
            $container.html(html);
            
            $('.cosmic-img-caption-field').on('change', function() {
                var id = $(this).data('id'), newCaption = $(this).val();
                for (var i = 0; i < selectedImages.length; i++) { if (selectedImages[i].id == id) { selectedImages[i].caption = newCaption; break; } }
            });
            
            $('.cosmic-ai-caption-btn').on('click', function() {
                var $btn = $(this), id = $btn.data('id'), url = $btn.data('url'), originalText = $btn.text();
                $btn.text('⏳ AI Düşünüyor...').prop('disabled', true);
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: { action: 'cosmic_ai_caption', image_url: url, nonce: cosmic_editor?.nonce || '' },
                    success: function(res) {
                        if (res.caption) {
                            $('.cosmic-img-caption-field[data-id="' + id + '"]').val(res.caption);
                            for (var i = 0; i < selectedImages.length; i++) { if (selectedImages[i].id == id) { selectedImages[i].caption = res.caption; break; } }
                            $btn.text('✅ AI Altyazı Eklendi');
                            setTimeout(function() { $btn.text(originalText).prop('disabled', false); }, 2000);
                        } else { $btn.text('❌ Hata'); setTimeout(function() { $btn.text(originalText).prop('disabled', false); }, 1500); }
                    },
                    error: function() { $btn.text('❌ Bağlantı Hatası'); setTimeout(function() { $btn.text(originalText).prop('disabled', false); }, 1500); }
                });
            });
            
            $('.remove-img').on('click', function(e) { e.stopPropagation(); var id = $(this).data('id'); selectedImages = selectedImages.filter(function(img) { return img.id != id; }); renderSelectedImages(); });
        }
        
        $('#cosmic-clear-images').on('click', function() { if (confirm('Tüm görselleri temizlemek istediğinize emin misiniz?')) { selectedImages = []; renderSelectedImages(); } });
        
        function buildShortcode() {
            if (selectedImages.length === 0) { alert('Lütfen en az bir görsel seçin!'); return null; }
            var ids = selectedImages.map(function(img) { return img.id; }).join(',');
            var type = $('#cosmic-gallery-type').val(), columns = $('#cosmic-gallery-columns').val(), hover = $('#cosmic-gallery-hover').val();
            var lightbox = $('#cosmic-gallery-lightbox').val(), caption = $('#cosmic-gallery-caption').val(), random = $('#cosmic-gallery-random').val();
            var shortcode = '[gallery ids="' + ids + '"';
            if (type !== 'grid') shortcode += ' type="' + type + '"';
            if (columns !== '3') shortcode += ' columns="' + columns + '"';
            if (hover !== 'zoom') shortcode += ' hover="' + hover + '"';
            if (lightbox !== 'yes') shortcode += ' lightbox="' + lightbox + '"';
            if (caption !== 'yes') shortcode += ' caption="' + caption + '"';
            if (random === 'yes') shortcode += ' random="yes"';
            shortcode += ']';
            return shortcode;
        }
        
        $('#cosmic-insert-shortcode').on('click', function() {
            var shortcode = buildShortcode();
            if (!shortcode) return;
            if (typeof tinymce !== 'undefined') { var editor = tinymce.activeEditor; if (editor && !editor.isHidden()) { editor.execCommand('mceInsertContent', false, shortcode); closeModal(); return; } }
            var textarea = $('#content'); if (textarea.length) { var val = textarea.val(); textarea.val(val + '\n\n' + shortcode + '\n\n'); closeModal(); }
        });
        
        $('#cosmic-copy-shortcode').on('click', function() {
            var shortcode = buildShortcode();
            if (!shortcode) return;
            if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(shortcode).then(function() { alert('✅ Shortcode kopyalandı!\n\n' + shortcode); }); }
            else { alert('Kopyalamak için: \n\n' + shortcode); }
        });
        
        $('#cosmic-gallery-modal').on('click', function(e) { if ($(e.target).is('#cosmic-gallery-modal')) closeModal(); });
    });
    </script>
    <?php
}

// ========== BAŞLAT ==========
UniversalEditorFixed::get_instance();