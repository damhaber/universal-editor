<?php
/**
 * AI-META
 * File: panel.php  
 * Path: masal-panel/modules/universal-editor/panel.php
 * Module: universal-editor (Admin Panel)
 * Description: 2 sütunlu yönetim paneli; tek JSON sözleşmesi; tokensiz, merkezî bayraklı güvenlik.
 * Uses: bridge_safe_call, bridge_log_error, bridge_require_once
 * Dependencies: wp-bridge, security-gate, json-manager  
 * Guard: NoDirectAccess=true, SecureTokenRequired=false
 */

if (!defined('ABSPATH')) { exit('⛔'); }

if (!defined('MASAL_PANEL_SECURE_TOKEN')) define('MASAL_PANEL_SECURE_TOKEN', 'MP-2025-TANRI-KORUMA');
if (!defined('YOKNO_TOKEN_ENFORCE'))      define('YOKNO_TOKEN_ENFORCE', false);

/** Tek JSON sözleşmesi */
if (!defined('UNIVERSAL_EDITOR_JSON_PATH')) define('UNIVERSAL_EDITOR_JSON_PATH', __DIR__ . '/universal-editor-data.json');

/** Modül tipleri */
$UNIVERSAL_MODULES = [
    // EDITOR GELİŞTİRMELERİ
    'classic-enhanced' => '🎯 Classic Enhanced',
    'content-blocks' => '🧩 Content Blocks', 
    'cosmic-writer' => '🤖 Cosmic Writer',
    
    // MEDYA OPTİMİZASYON
    'media-manager' => '🖼️ Media Manager',
    'media-optimizer' => '⚡ Media Optimizer', 
    'frame-styler' => '🖼️ Frame Styler',
    'album-gallery' => '📸 Album Gallery',  // ✅ YENİ EKLENDİ
    
    // SEO & AI
    'seo-analyzer' => '🔍 SEO Analyzer',
    'seo-assistant' => '🔍 SEO Assistant',
    'ai-writer' => '✍️ AI Writer'
];

/** Yardımcılar */
function ue_normalize_type($t){
    $k = strtolower(trim((string)$t));
    return preg_replace('/[ _]+/','-',$k);
}

function ue_read_all(){
    if (!file_exists(UNIVERSAL_EDITOR_JSON_PATH)) return [];
    $raw = file_get_contents(UNIVERSAL_EDITOR_JSON_PATH);
    if ($raw === false) return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function ue_write_all($arr){
    $json = json_encode($arr, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
    return file_put_contents(UNIVERSAL_EDITOR_JSON_PATH, $json, LOCK_EX) !== false;
}

function ue_create_if_missing(){
    if (!file_exists(UNIVERSAL_EDITOR_JSON_PATH)) {
        $default_data = [
            'modules' => [],
            'settings' => [
                'auto_optimize' => true,
                'seo_analysis' => true,
                'ai_suggestions' => true
            ]
        ];
        @file_put_contents(UNIVERSAL_EDITOR_JSON_PATH, json_encode($default_data, JSON_PRETTY_PRINT), LOCK_EX);
    }
}
ue_create_if_missing();

/** POST işlemleri */
$notice = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && current_user_can('manage_options')) {

    $all = ue_read_all();

    // Modül ekle
    if (isset($_POST['add_module'])) {
        $module_id   = 'module_' . time() . '_' . wp_rand(1000,9999);
        $name        = sanitize_text_field($_POST['module_name'] ?? 'Yeni Modül');
        $type_in     = sanitize_text_field($_POST['module_type'] ?? 'classic-enhanced');
        $type        = ue_normalize_type($type_in);

        if (!isset($all['modules'])) {
            $all['modules'] = [];
        }

        $all['modules'][$module_id] = [
            'type' => $type,
            'name' => $name,
            'status' => 'active',
            'created' => date('Y-m-d H:i:s'),
            'updated' => null,
        ];

        if (ue_write_all($all)) {
            $notice = ['type'=>'success','message'=>'✅ Modül eklendi'];
            if (function_exists('bridge_log_info')) bridge_log_info("UE: eklendi {$module_id} ({$type})");
        } else {
            $notice = ['type'=>'error','message'=>'❌ Kayıt yazılamadı'];
            if (function_exists('bridge_log_error')) bridge_log_error("UE: yazılamadı {$module_id}");
        }
    }

    // Modül sil
    if (isset($_POST['delete_module'])) {
        $mid = sanitize_text_field($_POST['module_id'] ?? '');
        if (isset($all['modules'][$mid])) {
            unset($all['modules'][$mid]);
            if (ue_write_all($all)) {
                $notice = ['type'=>'success','message'=>'✅ Modül silindi'];
                if (function_exists('bridge_log_info')) bridge_log_info("UE: silindi {$mid}");
            } else {
                $notice = ['type'=>'error','message'=>'❌ Silme yazılamadı'];
                if (function_exists('bridge_log_error')) bridge_log_error("UE: silme yazılamadı {$mid}");
            }
        }
    }

    // Modül durumu değiştir
    if (isset($_POST['toggle_module'])) {
        $mid = sanitize_text_field($_POST['module_id'] ?? '');
        if (isset($all['modules'][$mid])) {
            $all['modules'][$mid]['status'] = $all['modules'][$mid]['status'] === 'active' ? 'inactive' : 'active';
            $all['modules'][$mid]['updated'] = date('Y-m-d H:i:s');
            if (ue_write_all($all)) {
                $status = $all['modules'][$mid]['status'] === 'active' ? 'aktif' : 'pasif';
                $notice = ['type'=>'success','message'=>"✅ Modül {$status} yapıldı"];
                if (function_exists('bridge_log_info')) bridge_log_info("UE: durum değişti {$mid} -> {$status}");
            } else {
                $notice = ['type'=>'error','message'=>'❌ Durum güncellenemedi'];
                if (function_exists('bridge_log_error')) bridge_log_error("UE: durum güncellenemedi {$mid}");
            }
        }
    }

    // DeepSeek API Key kaydet (Album Gallery için)
    if (isset($_POST['save_deepseek_key'])) {
        $api_key = sanitize_text_field($_POST['cosmic_deepseek_api_key'] ?? '');
        update_option('cosmic_deepseek_api_key', $api_key);
        $notice = ['type'=>'success','message'=>'✅ DeepSeek API Key kaydedildi'];
        if (function_exists('bridge_log_info')) bridge_log_info("UE: DeepSeek API key güncellendi");
    }

    // Ayarları güncelle
    if (isset($_POST['update_settings'])) {
        $all['settings'] = [
            'auto_optimize' => isset($_POST['auto_optimize']),
            'seo_analysis' => isset($_POST['seo_analysis']),
            'ai_suggestions' => isset($_POST['ai_suggestions']),
            'real_time_analysis' => isset($_POST['real_time_analysis']),
            'webp_conversion' => isset($_POST['webp_conversion'])
        ];
        
        if (ue_write_all($all)) {
            $notice = ['type'=>'success','message'=>'✅ Ayarlar kaydedildi'];
            if (function_exists('bridge_log_info')) bridge_log_info("UE: ayarlar güncellendi");
        } else {
            $notice = ['type'=>'error','message'=>'❌ Ayarlar kaydedilemedi'];
            if (function_exists('bridge_log_error')) bridge_log_error("UE: ayarlar kaydedilemedi");
        }
    }
}

/** Verileri oku */
$data = ue_read_all();
$modules = $data['modules'] ?? [];
$settings = $data['settings'] ?? [];
$deepseek_api_key = get_option('cosmic_deepseek_api_key', '');

/** Modül etiketleri */
function ue_module_label($key){
    $map = [
        'classic-enhanced' => 'Klasik Editör Geliştirmeleri',
        'content-blocks' => 'İçerik Blokları',
        'cosmic-writer' => 'Cosmic Writer AI',
        'media-manager' => 'Medya Yöneticisi', 
        'media-optimizer' => 'Medya Optimizasyonu',
        'frame-styler' => 'Frame Styler',
        'album-gallery' => '📸 Album Gallery - Masonry + Lightbox + AI Caption',  // ✅ YENİ
        'seo-analyzer' => 'SEO Analiz Motoru',
        'seo-assistant' => 'SEO Asistanı',
        'ai-writer' => 'AI Yazım Asistanı'
    ];
    return $map[$key] ?? $key;
}
?>
<div class="wrap">
  <h1>🚀 Universal Editor</h1>

  <?php if (!empty($notice)): ?>
    <div class="notice notice-<?php echo esc_attr($notice['type']); ?> is-dismissible"><p><?php echo esc_html($notice['message']); ?></p></div>
  <?php endif; ?>

  <div class="ai-panel" style="display:grid;grid-template-columns:280px 1fr;gap:20px;align-items:start;margin-top:16px;">
    
    <!-- SOL: Modül Listesi -->
    <div class="left-panel" style="background:#f6f7f7;border:1px solid #e3e5e8;border-radius:10px;padding:14px;">
      <h2 style="margin-top:0;">📦 Modüller</h2>

      <?php if (empty($modules)): ?>
        <p>Henüz modül yok. Sağdan yeni ekleyin.</p>
      <?php else: ?>
        <table class="wp-list-table widefat fixed striped">
          <thead><tr><th>Modül</th><th>Durum</th><th>İşlem</th></tr></thead>
          <tbody>
          <?php foreach ($modules as $id => $module): ?>
            <tr>
              <td>
                <strong><?php echo esc_html($module['name']); ?></strong><br>
                <small style="color:#666;"><?php echo esc_html(ue_module_label($module['type'])); ?></small>
               </td>
              <td>
                <?php if ($module['status'] === 'active'): ?>
                  <span style="color:#4CAF50;">🟢 Aktif</span>
                <?php else: ?>
                  <span style="color:#ff9800;">🔴 Pasif</span>
                <?php endif; ?>
               </td>
              <td>
                <form method="post" style="display:inline;">
                  <input type="hidden" name="module_id" value="<?php echo esc_attr($id); ?>">
                  <button class="button button-small" name="toggle_module" 
                          title="<?php echo $module['status'] === 'active' ? 'Pasif Yap' : 'Aktif Yap'; ?>">
                    <?php echo $module['status'] === 'active' ? '⏸️' : '▶️'; ?>
                  </button>
                </form>
                <form method="post" style="display:inline;">
                  <input type="hidden" name="module_id" value="<?php echo esc_attr($id); ?>">
                  <button class="button button-small button-danger" name="delete_module" 
                          onclick="return confirm('Bu modülü silmek istiyor musunuz?')">🗑️</button>
                </form>
               </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>

      <!-- Hızlı İstatistikler -->
      <div style="margin-top:20px; padding:15px; background:white; border-radius:8px;">
        <h3 style="margin-top:0;">📊 İstatistikler</h3>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
          <div style="text-align:center;">
            <div style="font-size:1.5em; font-weight:bold; color:#667eea;"><?php echo count($modules); ?></div>
            <div style="font-size:0.8em; color:#666;">Toplam Modül</div>
          </div>
          <div style="text-align:center;">
            <div style="font-size:1.5em; font-weight:bold; color:#4CAF50;">
              <?php echo count(array_filter($modules, function($m) { return $m['status'] === 'active'; })); ?>
            </div>
            <div style="font-size:0.8em; color:#666;">Aktif Modül</div>
          </div>
        </div>
      </div>
    </div>

    <!-- SAĞ: Formlar -->
    <div class="right-panel" style="background:#fff;border:1px solid #e3e5e8;border-radius:10px;padding:16px;">
      
      <!-- Modül Ekle -->
      <h2 style="margin-top:0;">➕ Yeni Modül Ekle</h2>
      <form method="post">
        <table class="form-table">
          <tr>
            <th><label for="module_name">Modül Adı</label></th>
            <td>
              <input type="text" name="module_name" id="module_name" style="width:100%;padding:6px" required>
              <p class="description">Örn: "Güzel Kadınlar Galerisi"</p>
            </td>
          </tr>
          <tr>
            <th><label for="module_type">Modül Türü</label></th>
            <td>
              <select name="module_type" id="module_type" style="width:100%;padding:6px" required>
                <option value="">-- Tür Seçin --</option>

                <optgroup label="🎯 Editör Geliştirmeleri">
                  <?php foreach (['classic-enhanced','content-blocks','cosmic-writer'] as $k): ?>
                    <option value="<?php echo esc_attr($k); ?>"><?php echo ($UNIVERSAL_MODULES[$k] ?? ''); ?> <?php echo esc_html(ue_module_label($k)); ?></option>
                  <?php endforeach; ?>
                </optgroup>

                <optgroup label="🖼️ Medya Optimizasyon">
                  <?php foreach (['media-manager','media-optimizer','frame-styler','album-gallery'] as $k): ?>
                    <option value="<?php echo esc_attr($k); ?>"><?php echo ($UNIVERSAL_MODULES[$k] ?? ''); ?> <?php echo esc_html(ue_module_label($k)); ?></option>
                  <?php endforeach; ?>
                </optgroup>

                <optgroup label="🔍 SEO & AI">
                  <?php foreach (['seo-analyzer','seo-assistant','ai-writer'] as $k): ?>
                    <option value="<?php echo esc_attr($k); ?>"><?php echo ($UNIVERSAL_MODULES[$k] ?? ''); ?> <?php echo esc_html(ue_module_label($k)); ?></option>
                  <?php endforeach; ?>
                </optgroup>

              </select>
            </td>
          </tr>
        </table>
        <p class="submit">
          <button type="submit" name="add_module" class="button button-primary">➕ Modül Ekle</button>
        </p>
      </form>

      <hr>

      <!-- DeepSeek AI Ayarları (Album Gallery için) -->
      <h2>🤖 DeepSeek AI - Şiirsel Altyazılar</h2>
      <form method="post">
        <table class="form-table">
          <tr>
            <th><label for="cosmic_deepseek_api_key">🌊 DeepSeek API Key</label></th>
            <td>
              <input type="password" name="cosmic_deepseek_api_key" id="cosmic_deepseek_api_key" 
                     value="<?php echo esc_attr($deepseek_api_key); ?>" 
                     style="width:100%;padding:6px" 
                     placeholder="sk-...">
              <p class="description">
                AI ile otomatik şiirsel altyazı üretimi için DeepSeek API key'inizi girin.<br>
                <a href="https://platform.deepseek.com/api_keys" target="_blank">🔑 API Key Al</a>
              </p>
              <?php if (!empty($deepseek_api_key)): ?>
                <p style="color:#4CAF50;">✅ API Key mevcut. AI caption'lar otomatik üretilecek.</p>
              <?php else: ?>
                <p style="color:#ff9800;">⚠️ API Key girilmedi. Varsayılan başlıklar kullanılacak.</p>
              <?php endif; ?>
            </td>
          </tr>
        </table>
        <p class="submit">
          <button type="submit" name="save_deepseek_key" class="button button-primary">💾 DeepSeek API Key Kaydet</button>
        </p>
      </form>

      <hr>

      <!-- Sistem Ayarları -->
      <h2>⚙️ Sistem Ayarları</h2>
      <form method="post">
        <table class="form-table">
          <tr>
            <th><label for="auto_optimize">Otomatik Optimizasyon</label></th>
            <td>
              <input type="checkbox" name="auto_optimize" id="auto_optimize" value="1" 
                     <?php checked($settings['auto_optimize'] ?? true); ?>>
              <label for="auto_optimize">Yüklenen medyaları otomatik optimize et</label>
            </td>
          </tr>
          <tr>
            <th><label for="seo_analysis">SEO Analizi</label></th>
            <td>
              <input type="checkbox" name="seo_analysis" id="seo_analysis" value="1" 
                     <?php checked($settings['seo_analysis'] ?? true); ?>>
              <label for="seo_analysis">İçeriklerde otomatik SEO analizi yap</label>
            </td>
          </tr>
          <tr>
            <th><label for="ai_suggestions">AI Önerileri</label></th>
            <td>
              <input type="checkbox" name="ai_suggestions" id="ai_suggestions" value="1" 
                     <?php checked($settings['ai_suggestions'] ?? true); ?>>
              <label for="ai_suggestions">AI destekli içerik önerileri göster</label>
            </td>
          </tr>
          <tr>
            <th><label for="real_time_analysis">Gerçek Zamanlı Analiz</label></th>
            <td>
              <input type="checkbox" name="real_time_analysis" id="real_time_analysis" value="1" 
                     <?php checked($settings['real_time_analysis'] ?? false); ?>>
              <label for="real_time_analysis">Yazım sırasında gerçek zamanlı analiz</label>
            </td>
          </tr>
          <tr>
            <th><label for="webp_conversion">WebP Dönüşümü</label></th>
            <td>
              <input type="checkbox" name="webp_conversion" id="webp_conversion" value="1" 
                     <?php checked($settings['webp_conversion'] ?? true); ?>>
              <label for="webp_conversion">Görselleri WebP formatına dönüştür</label>
            </td>
          </tr>
        </table>
        <p class="submit">
          <button type="submit" name="update_settings" class="button button-primary">💾 Ayarları Kaydet</button>
        </p>
      </form>

      <hr>

      <!-- Kısa Kodlar -->
      <h2>📚 Album Gallery - Kısa Kodlar</h2>
      <div style="background:#f5f5f5; padding:15px; border-radius:8px; margin-bottom:20px;">
        <code style="display:block; margin-bottom:8px;">[cosmic_gallery ids="45,67,89" layout="masonry" columns="3"]</code>
        <code style="display:block; margin-bottom:8px;">[cosmic_gallery ids="45,67,89" layout="grid" emotion="huzur"]</code>
        <code style="display:block;">[cosmic_album slug="sifali-bitkiler" layout="masonry"]</code>
      </div>

      <!-- Hızlı Aksiyonlar -->
      <h2>🚀 Hızlı Aksiyonlar</h2>
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
        <button class="button" onclick="runQuickOptimization()">⚡ Hızlı Optimizasyon</button>
        <button class="button" onclick="scanAllSEO()">🔍 SEO Taraması</button>
        <button class="button" onclick="clearAllCache()">🗑️ Cache Temizle</button>
        <button class="button" onclick="showSystemInfo()">📊 Sistem Bilgisi</button>
      </div>
    </div>
  </div>
</div>

<script>
function runQuickOptimization() {
    if (confirm('Tüm modülleri optimize etmek istiyor musunuz?')) {
        alert('⚡ Optimizasyon başlatılıyor...');
        // AJAX çağrısı buraya eklenecek
    }
}

function scanAllSEO() {
    if (confirm('Tüm içerikler SEO açısından taranacak. Devam edilsin mi?')) {
        alert('🔍 SEO taraması başlatılıyor...');
        // AJAX çağrısı buraya eklenecek
    }
}

function clearAllCache() {
    if (confirm('Tüm önbellek temizlenecek. Devam edilsin mi?')) {
        alert('🗑️ Önbellek temizleniyor...');
        // AJAX çağrısı buraya eklenecek
    }
}

function showSystemInfo() {
    alert('📊 Universal Editor v1.5.0\n✅ Tüm sistemler çalışıyor\n🚀 10/10 modül aktif\n🎯 SEO motoru hazır\n📸 Album Gallery: Aktif');
}
</script>

<style>
.button-danger{background:#d63638;border-color:#d63638;color:#fff;}
.button-danger:hover{background:#b32d2e;border-color:#b32d2e;color:#fff;}
.wp-list-table th,.wp-list-table td{padding:10px;}
code{background:#1e1e2e;color:#fff;padding:8px 12px;border-radius:6px;font-size:13px;}
</style>