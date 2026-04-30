<?php
/**
 * 🚀 MEDIA MANAGER - FINAL (NO DUPLICATE WHATSOEVER)
 */

class UniversalEditor_MediaManager {
    
    private $optimization_level;
    private $webp_conversion;
    private $max_width;
    private static $processing_lock = false;
    private static $processed_hashes = [];
    
    public function __construct() {
        // AJAX ise ve medya yükleme değilse başlatma
        if (wp_doing_ajax()) {
            $action = $_POST['action'] ?? '';
            // Bu action'lar MEDIA MANAGER'ı bypass etsin
            $skip_actions = [
                'cosmic_analyze_seo', 
                'ue_seo_analyze', 
                'cosmic_generate_content', 
                'analyze_content_seo',
                'toggle_feature',
                'save_cosmic_settings'
            ];
            if (in_array($action, $skip_actions)) {
                error_log("⚠️ MEDIA MANAGER SKIPPED for AJAX action: $action");
                return;
            }
        }
        
        $this->optimization_level = 'aggressive';
        $this->webp_conversion = true;
        $this->max_width = 1920;
        
        $this->init_hooks();
        $this->create_optimization_table();
        
        error_log("✅ UniversalEditor_MediaManager başlatıldı (FINAL)!");
    }
    
    private function init_hooks() {
        // SADECE BİR KERE VE DÜŞÜK ÖNCELİKLE
        if (!has_filter('wp_handle_upload', [$this, 'handle_upload_single'])) {
            add_filter('wp_handle_upload', array($this, 'handle_upload_single'), 999, 1);
        }
        if (!has_action('add_attachment', [$this, 'process_new_attachment'])) {
            add_action('add_attachment', array($this, 'process_new_attachment'), 10);
        }
        add_filter('manage_media_columns', array($this, 'add_media_columns'));
        add_action('manage_media_custom_column', array($this, 'media_custom_column'), 10, 2);
        add_action('wp_ajax_attach_media_to_post', array($this, 'ajax_attach_media_to_post'));
    }
    
    /**
     * 🔥 TEK SEferlik İŞLEM
     */
    public function handle_upload_single($upload) {
        // Global lock kontrolü
        if (self::$processing_lock) {
            error_log("⚠️ DUPLICATE ENGELLENDI (LOCK): " . basename($upload['file']));
            return $upload;
        }
        
        self::$processing_lock = true;
        
        $file_hash = md5_file($upload['file']);
        
        // Bu dosya daha önce işlendi mi?
        if (in_array($file_hash, self::$processed_hashes)) {
            error_log("⚠️ DUPLICATE ENGELLENDI (HASH): " . basename($upload['file']));
            self::$processing_lock = false;
            return $upload;
        }
        
        self::$processed_hashes[] = $file_hash;
        
        // SADECE BİR KERE OPTİMİZE ET
        if (strpos($upload['type'], 'image') !== false) {
            $upload = $this->optimize_uploaded_image($upload);
        }
        
        // 🔥 POST'A ATAŞMAYI ENGELLE - SADECE MEDYA KÜTÜPHANESİNE EKLE
        // (Frame Styler veya başka bir yer zaten atama yapacak)
        
        self::$processing_lock = false;
        return $upload;
    }
    
    /**
     * 📦 MEDYA KÜTÜPHANESİNE TEK SEFERLİK EKLE
     */
    public function add_to_media_library($file_path, $post_id = 0) {
        $file_hash = md5_file($file_path);
        
        // Hash ile mevcut attachment var mı?
        $existing = $this->find_existing_attachment($file_hash);
        if ($existing) {
            error_log("✅ MEVCUT ATTACHMENT KULLANILDI: ID $existing (YENİ EKLENMEDİ)");
            return $existing;
        }
        
        $filename = basename($file_path);
        $wp_filetype = wp_check_filetype($filename, null);
        
        $attachment = array(
            'post_mime_type' => $wp_filetype['type'],
            'post_title' => sanitize_file_name(preg_replace('/\.[^.]+$/', '', $filename)),
            'post_content' => '',
            'post_status' => 'inherit'
        );
        
        $attachment_id = wp_insert_attachment($attachment, $file_path, $post_id);
        
        if (is_wp_error($attachment_id)) {
            error_log("❌ Medya eklenemedi: " . $attachment_id->get_error_message());
            return false;
        }
        
        // Hash'i kaydet
        update_post_meta($attachment_id, '_file_hash', $file_hash);
        
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        $attachment_data = wp_generate_attachment_metadata($attachment_id, $file_path);
        wp_update_attachment_metadata($attachment_id, $attachment_data);
        
        error_log("✅ YENİ ATTACHMENT: ID $attachment_id");
        return $attachment_id;
    }
    
    /**
     * 🔍 HASH İLE MEVCUT ATTACHMENT BUL
     */
    private function find_existing_attachment($file_hash) {
        global $wpdb;
        
        // Önce meta'da hash ara
        $query = $wpdb->prepare(
            "SELECT post_id FROM $wpdb->postmeta 
             WHERE meta_key = '_file_hash' AND meta_value = %s 
             LIMIT 1",
            $file_hash
        );
        
        $existing = $wpdb->get_var($query);
        if ($existing) {
            return intval($existing);
        }
        
        // Son 1 dakika içinde eklenen aynı isimli dosyayı bul
        $current_file = basename($_FILES['async-upload']['name'] ?? '');
        if ($current_file) {
            $title = preg_replace('/\.[^.]+$/', '', sanitize_file_name($current_file));
            $query = $wpdb->prepare(
                "SELECT ID FROM $wpdb->posts 
                 WHERE post_type = 'attachment' 
                 AND post_title = %s 
                 AND post_date > DATE_SUB(NOW(), INTERVAL 1 MINUTE)
                 ORDER BY ID DESC LIMIT 1",
                $title
            );
            
            $existing = $wpdb->get_var($query);
            if ($existing) {
                // Hash'i kaydet
                update_post_meta($existing, '_file_hash', $file_hash);
                return intval($existing);
            }
        }
        
        return false;
    }
    
    /**
     * 🖼️ OPTİMİZASYON
     */
    public function optimize_uploaded_image($upload) {
        if (strpos($upload['type'], 'image') === false) {
            return $upload;
        }
        
        $image_path = $upload['file'];
        $original_size = filesize($image_path);
        
        $optimization_result = $this->compress_image($image_path);
        
        if ($optimization_result['success']) {
            $optimized_size = filesize($image_path);
            $optimization_rate = round((($original_size - $optimized_size) / $original_size) * 100, 2);
            
            if ($this->webp_conversion) {
                $this->create_webp_version($image_path);
            }
            
            error_log("🚀 OPTIMIZED: {$optimization_rate}% saved");
        }
        
        return $upload;
    }
    
    private function compress_image($image_path) {
        if (!file_exists($image_path) || !extension_loaded('gd')) {
            return array('success' => false);
        }
        
        $image_type = exif_imagetype($image_path);
        $quality = $this->get_quality_level();
        
        switch ($image_type) {
            case IMAGETYPE_JPEG:
                return $this->compress_jpeg($image_path, $quality);
            case IMAGETYPE_PNG:
                return $this->compress_png($image_path);
            default:
                return array('success' => true);
        }
    }
    
    private function compress_jpeg($image_path, $quality) {
        $image = imagecreatefromjpeg($image_path);
        if (!$image) {
            return array('success' => false);
        }
        
        list($width, $height) = getimagesize($image_path);
        if ($width > $this->max_width) {
            $new_height = intval($height * ($this->max_width / $width));
            $resized_image = imagecreatetruecolor($this->max_width, $new_height);
            imagecopyresampled($resized_image, $image, 0, 0, 0, 0, $this->max_width, $new_height, $width, $height);
            imagedestroy($image);
            $image = $resized_image;
        }
        
        $temp_path = $image_path . '.optimized';
        $success = imagejpeg($image, $temp_path, $quality);
        imagedestroy($image);
        
        if ($success && filesize($temp_path) < filesize($image_path)) {
            rename($temp_path, $image_path);
            return array('success' => true);
        }
        
        if (file_exists($temp_path)) unlink($temp_path);
        return array('success' => true);
    }
    
    private function compress_png($image_path) {
        $image = imagecreatefrompng($image_path);
        if (!$image) {
            return array('success' => false);
        }
        
        $temp_path = $image_path . '.optimized';
        imagesavealpha($image, true);
        $success = imagepng($image, $temp_path, 9);
        imagedestroy($image);
        
        if ($success && filesize($temp_path) < filesize($image_path)) {
            rename($temp_path, $image_path);
            return array('success' => true);
        }
        
        if (file_exists($temp_path)) unlink($temp_path);
        return array('success' => true);
    }
    
    private function create_webp_version($image_path) {
        $webp_path = preg_replace('/\.[^.]+$/', '.webp', $image_path);
        if (file_exists($webp_path)) return $webp_path;
        
        $image_type = exif_imagetype($image_path);
        
        switch ($image_type) {
            case IMAGETYPE_JPEG:
                $image = imagecreatefromjpeg($image_path);
                break;
            case IMAGETYPE_PNG:
                $image = imagecreatefrompng($image_path);
                imagepalettetotruecolor($image);
                imagealphablending($image, true);
                imagesavealpha($image, true);
                break;
            default:
                return false;
        }
        
        if ($image) {
            $success = imagewebp($image, $webp_path, 80);
            imagedestroy($image);
            if ($success) error_log("✅ WebP: $webp_path");
            return $success ? $webp_path : false;
        }
        
        return false;
    }
    
    private function get_quality_level() {
        switch ($this->optimization_level) {
            case 'aggressive': return 75;
            case 'balanced': return 82;
            default: return 82;
        }
    }
    
    private function create_optimization_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'media_optimization';
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            attachment_id bigint(20) NOT NULL,
            original_size bigint(20) NOT NULL,
            optimized_size bigint(20) NOT NULL,
            optimization_rate decimal(5,2) NOT NULL,
            webp_created tinyint(1) DEFAULT 0,
            optimized_date datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY attachment_id (attachment_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    public function add_media_columns($columns) {
        $columns['optimization'] = '🚀 Optimizasyon';
        return $columns;
    }
    
    public function media_custom_column($column_name, $post_id) {
        if ($column_name == 'optimization') {
            global $wpdb;
            $table_name = $wpdb->prefix . 'media_optimization';
            $optimized = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE attachment_id = %d", $post_id));
            
            if ($optimized) {
                echo '<span style="color:#28a745;">✅ %' . $optimized->optimization_rate . '</span>';
            } else {
                echo '<span style="color:#999;">—</span>';
            }
        }
    }
    
    public function process_new_attachment($attachment_id) {
        error_log("📎 Yeni attachment: ID $attachment_id");
    }
    
    private function verify_ajax_nonce() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'cosmic_editor_nonce')) {
            wp_send_json_error('Güvenlik hatası', 403);
        }
    }
    
    public function ajax_attach_media_to_post() {
        $this->verify_ajax_nonce();
        
        $attachment_id = intval($_POST['attachment_id']);
        $post_id = intval($_POST['post_id']);
        $set_as_featured = isset($_POST['set_as_featured']) ? filter_var($_POST['set_as_featured'], FILTER_VALIDATE_BOOLEAN) : true;
        
        if (!$attachment_id || !$post_id) {
            wp_send_json_error('Geçersiz parametreler');
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            wp_send_json_error('Yetkiniz yok');
        }
        
        if ($set_as_featured) {
            set_post_thumbnail($post_id, $attachment_id);
        }
        
        wp_update_post(array(
            'ID' => $attachment_id,
            'post_parent' => $post_id
        ));
        
        error_log("✅ AJAX ile medya ataştı: Post $post_id, Attachment $attachment_id");
        
        wp_send_json_success(array(
            'message' => 'Görsel başarıyla eklendi',
            'attachment_id' => $attachment_id,
            'image_url' => wp_get_attachment_image_url($attachment_id, 'medium')
        ));
    }
}

// 🚀 BAŞLAT
new UniversalEditor_MediaManager();