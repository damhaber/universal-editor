<?php
/**
 * Universal Editor - AI Writer Module
 * YTC consumer-standard integration.
 */

if (!defined('ABSPATH')) {
    exit;
}

class UniversalEditor_AIWriter {
    private static $instance = null;
    private $module_base_path;
    private $feature_base_path;
    private $module_base_url;
    private $feature_base_url;

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        $this->module_base_path = wp_normalize_path(ABSPATH . 'masal-panel/modules/universal-editor');
        $this->feature_base_path = $this->module_base_path . '/features/AI-writer';
        $this->module_base_url = site_url('/masal-panel/modules/universal-editor');
        $this->feature_base_url = $this->module_base_url . '/features/AI-writer';

        $this->maybe_load_adapter();
        $this->maybe_load_formatter();
        $this->init_hooks();

        if (function_exists('error_log')) {
            error_log('✅ UniversalEditor_AIWriter YTC consumer mode başlatıldı');
        }
    }

    private function init_hooks() {
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('edit_form_after_editor', [$this, 'render_ai_surface'], 5);

        // Legacy inline handlers.
        add_action('wp_ajax_ai_generate_content', [$this, 'ajax_generate_content_legacy']);
        add_action('wp_ajax_ai_improve_text', [$this, 'ajax_improve_text_legacy']);
        add_action('wp_ajax_ai_summarize_content', [$this, 'ajax_summarize_content_legacy']);

        // Asset JS handlers.
        add_action('wp_ajax_generate_content', [$this, 'ajax_generate_content']);
        add_action('wp_ajax_summarize_content', [$this, 'ajax_summarize_content']);
        add_action('wp_ajax_optimize_content', [$this, 'ajax_optimize_content']);
        add_action('wp_ajax_analyze_writing_style', [$this, 'ajax_analyze_writing_style']);
        add_action('wp_ajax_suggest_titles', [$this, 'ajax_suggest_titles']);
        add_action('wp_ajax_ue_ytc_transform', [$this, 'ajax_ue_ytc_transform']);

        add_filter('mce_buttons', [$this, 'add_ai_writer_button']);
        add_filter('mce_external_plugins', [$this, 'add_ai_writer_plugin']);
    }

    private function maybe_load_adapter() {
        if (class_exists('UE_YTC_Adapter')) {
            return;
        }

        $adapter = $this->module_base_path . '/core/ytc-adapter.php';
        if (file_exists($adapter)) {
            require_once $adapter;
        }
    }

    private function maybe_load_formatter() {
        if (class_exists('UE_Result_Formatter')) {
            return;
        }

        $formatter = $this->module_base_path . '/core/class-ue-result-formatter.php';
        if (file_exists($formatter)) {
            require_once $formatter;
        }
    }

    public function enqueue_assets($hook) {
        if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
            return;
        }

        $css_path = $this->feature_base_path . '/assets/css/ai-writer.css';
        $js_path = $this->feature_base_path . '/assets/js/ai-writer.js';

        if (file_exists($css_path)) {
            wp_enqueue_style('ai-writer-css', $this->feature_base_url . '/assets/css/ai-writer.css', [], (string) filemtime($css_path));
        } else {
            $this->add_inline_css();
        }

        if (file_exists($js_path)) {
            wp_enqueue_script('ai-writer-js', $this->feature_base_url . '/assets/js/ai-writer.js', ['jquery', 'wp-util'], (string) filemtime($js_path), true);
        } else {
            $this->add_inline_js();
            wp_register_script('ai-writer-js', false, ['jquery', 'wp-util'], '2.0.0', true);
            wp_enqueue_script('ai-writer-js');
        }

        wp_localize_script('ai-writer-js', 'ai_writer', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ai_writer_nonce'),
            'assets_url' => $this->feature_base_url . '/assets',
            'ytc_available' => class_exists('UE_YTC_Adapter') && UE_YTC_Adapter::is_available(),
        ]);
    }

    private function add_inline_css() {
        $css = '
        .ai-writer-surface{background:#fff;border:1px solid #dbe3ef;border-radius:12px;padding:18px;margin:16px 0 18px;box-shadow:0 1px 2px rgba(15,23,42,.05)}
        .ai-writer-surface__header{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid #e5e7eb}
        .ai-writer-surface__header h3{margin:0 0 6px;font-size:18px;line-height:1.3}.ai-writer-surface__header p{margin:0;color:#475569}
        .ai-writer-surface__status{padding:6px 10px;border-radius:999px;font-size:12px;font-weight:600;white-space:nowrap}.ai-writer-surface__status.is-ready{background:#dcfce7;color:#166534}.ai-writer-surface__status.is-fallback{background:#fef3c7;color:#92400e}
        .ai-writer-surface__grid{display:grid;grid-template-columns:minmax(0,1fr) 260px;gap:18px}.ai-writer-toolbar{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px}.ai-writer-quick-settings{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-bottom:12px}.ai-writer-quick-settings label{display:flex;flex-direction:column;gap:6px}.ai-writer-quick-settings select{max-width:100%}
        .ai-writer-progress{display:flex;align-items:center;gap:8px;padding:10px 12px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;margin-bottom:12px}.ai-writer-results{background:#f8fafc;border:1px solid #dbe3ef;border-radius:10px;padding:14px;color:#0f172a}.ai-writer-results *{color:inherit}.ai-result-card{background:#fff;border:1px solid #dbe3ef;border-radius:10px;padding:14px;color:#0f172a}.ai-result-card h4{margin:0 0 12px;font-size:16px;line-height:1.4;color:#1d4ed8}.ai-result-body,.ai-result-body *{color:#0f172a !important}.ai-result-body{background:#fff;border:1px solid #e2e8f0;border-radius:8px;padding:12px;line-height:1.7;word-break:break-word}.ai-result-body a{color:#2563eb !important}.ai-result-card .button{color:initial}.ai-result-card ::selection,.ai-result-card *::selection{background:#dbeafe;color:#0f172a}.ai-writer-surface__aside{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:14px}.ai-writer-surface__aside h4{margin-top:0;margin-bottom:10px}.ai-writer-surface__aside ol{margin:0 0 10px 18px}.ai-writer-surface__aside p{margin:0}
        @media (max-width: 1200px){.ai-writer-surface__grid{grid-template-columns:1fr}.ai-writer-quick-settings{grid-template-columns:1fr}}
        .ai-writer-panel {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 20px;
            margin: 15px 0;
        }
        .ai-writer-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }
        .ai-writer-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 15px;
        }
        .ai-writer-btn {
            background: #667eea;
            color: #fff;
            border: none;
            padding: 10px 15px;
            border-radius: 6px;
            cursor: pointer;
        }
        .ai-writer-result {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 15px;
            margin-top: 15px;
        }';

        add_action('admin_head', static function () use ($css) {
            echo '<style>' . $css . '</style>';
        });
    }

    private function add_inline_js() {
        $js = '
        jQuery(document).ready(function($) {
            function getSelectedText() {
                if (typeof tinymce !== "undefined") {
                    const editor = tinymce.activeEditor;
                    if (editor && !editor.isHidden()) {
                        return editor.selection.getContent({format: "text"});
                    }
                }
                return window.getSelection().toString();
            }
            $(document).on("click", ".ai-improve-btn", function() {
                const selectedText = getSelectedText();
                if (!selectedText) {
                    alert("Lütfen iyileştirmek için metin seçin!");
                    return;
                }
                $.post(ai_writer.ajax_url, {
                    action: "ai_improve_text",
                    text: selectedText,
                    nonce: ai_writer.nonce
                }, function(response) {
                    if (response && response.success && response.data && response.data.content) {
                        alert("Dönüşüm hazır. Sonuç panelini kontrol edin.");
                    }
                });
            });
        });';

        add_action('admin_footer', static function () use ($js) {
            echo '<script>' . $js . '</script>';
        });
    }


    public function render_ai_surface($post) {
        if (!is_object($post) || !isset($post->post_type) || $post->post_type !== 'post') {
            return;
        }

        $ytc_ready = class_exists('UE_YTC_Adapter') && UE_YTC_Adapter::is_available();
        ?>
        <div id="cosmic-ai-writer-surface" class="ai-writer-surface cosmic-panel">
            <div class="ai-writer-surface__header">
                <div>
                    <h3>🤖 YTC AI Yazım Alanı</h3>
                    <p>Yazıyı düzenle, geliştir, özetle ve başlık önerileri al. Bu alan editörün hemen altında, SEO panelinin üstünde çalışır.</p>
                </div>
                <div class="ai-writer-surface__status <?php echo $ytc_ready ? 'is-ready' : 'is-fallback'; ?>">
                    <?php echo $ytc_ready ? 'YTC bağlı' : 'YTC bulunamadı'; ?>
                </div>
            </div>

            <div class="ai-writer-surface__grid">
                <div class="ai-writer-surface__main">
                    <div class="ai-writer-toolbar">
                        <button type="button" class="button button-primary" id="ai-generate-content">Taslak Üret</button>
                        <button type="button" class="button" id="ai-summarize">Özetle</button>
                        <button type="button" class="button" id="improve-readability">Akıcılığı Artır</button>
                        <button type="button" class="button" id="optimize-seo">SEO Güçlendir</button>
                        <button type="button" class="button" id="optimize-tone">Tonu Düzelt</button>
                        <button type="button" class="button" id="analyze-style">Stili Analiz Et</button>
                        <button type="button" class="button" id="ai-suggest-titles">Başlık Öner</button>
                    </div>

                    <div class="ai-writer-quick-settings">
                        <label>
                            <span>Yazım Stili</span>
                            <select id="ai-writing-style">
                                <option value="standard">Dengeli</option>
                                <option value="formal">Daha Resmi</option>
                                <option value="clear">Daha Net</option>
                                <option value="compact">Daha Kısa</option>
                            </select>
                        </label>
                        <label>
                            <span>İçerik Şablonu</span>
                            <select id="ai-content-template">
                                <option value="article">Makale</option>
                                <option value="news">Haber</option>
                                <option value="analysis">Analiz</option>
                                <option value="guide">Rehber</option>
                            </select>
                        </label>
                    </div>

                    <div id="ai-progress" class="ai-writer-progress" style="display:none;">
                        <span class="spinner is-active" aria-hidden="true"></span>
                        <span class="ai-progress-text">İşleniyor...</span>
                    </div>

                    <div id="optimizer-results" class="ai-writer-results" style="display:none;"></div>
                </div>

                <aside class="ai-writer-surface__aside">
                    <h4>Hızlı kullanım</h4>
                    <ol>
                        <li>Yazını editörde oluştur.</li>
                        <li>Bu panelden geliştirme aksiyonunu seç.</li>
                        <li>Sonucu editöre uygula ya da başlığı güncelle.</li>
                    </ol>
                    <p class="description">Seçili metinle çalışmak istiyorsan TinyMCE içinde ilgili bölümü seçip mevcut AI Writer butonunu da kullanabilirsin.</p>
                </aside>
            </div>
        </div>
        <?php
    }

    public function add_ai_writer_button($buttons) {
        $buttons[] = 'ai_writer';
        return $buttons;
    }

    public function add_ai_writer_plugin($plugin_array) {
        $plugin_path = $this->feature_base_path . '/assets/js/ai-writer.js';
        if (file_exists($plugin_path)) {
            $plugin_array['ai_writer'] = $this->feature_base_url . '/assets/js/ai-writer.js';
        }
        return $plugin_array;
    }

    private function verify_nonce() {
        $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash((string) $_POST['nonce'])) : '';
        if ($nonce === '') {
            wp_send_json_error('Geçersiz istek.', 403);
        }

        if (wp_verify_nonce($nonce, 'ai_writer_nonce') || wp_verify_nonce($nonce, 'cosmic_editor_nonce')) {
            return;
        }

        wp_send_json_error('Geçersiz istek.', 403);
    }

    private function get_editor_text() {
        if (!empty($_POST['text'])) {
            return trim(wp_strip_all_tags(wp_unslash((string) $_POST['text'])));
        }
        if (!empty($_POST['content'])) {
            return trim(wp_strip_all_tags(wp_unslash((string) $_POST['content'])));
        }
        if (!empty($_POST['prompt'])) {
            return trim(sanitize_textarea_field(wp_unslash((string) $_POST['prompt'])));
        }
        if (!empty($_POST['topic'])) {
            return trim(sanitize_text_field(wp_unslash((string) $_POST['topic'])));
        }
        return '';
    }

    private function run_ytc_transform($text, array $args = []) {
        if (!class_exists('UE_YTC_Adapter')) {
            return [
                'success' => false,
                'message' => 'UE_YTC_Adapter yüklenemedi.',
                'output' => '',
                'summary' => '',
                'meta' => ['reason' => 'missing_adapter'],
            ];
        }

        $payload = wp_parse_args($args, [
            'text' => $text,
            'goal' => 'clarity_rewrite',
            'mode' => 'editor_safe',
            'module' => 'universal-editor',
            'tone' => 'neutral',
            'length' => 'medium',
            'context' => [
                'source' => 'universal-editor',
                'feature' => 'ai-writer',
                'post_id' => isset($_POST['post_id']) ? absint($_POST['post_id']) : 0,
            ],
            'flags' => [
                'preview_only' => true,
                'editor_integration' => true,
            ],
        ]);

        $result = UE_YTC_Adapter::transform($payload);
        $contract = isset($result['contract']) && is_array($result['contract']) ? $result['contract'] : [];
        $output = isset($contract['final_output']) ? trim((string) $contract['final_output']) : '';
        $summary = isset($contract['summary']) ? trim((string) $contract['summary']) : '';

        return [
            'success' => !empty($result['success']) && $output !== '',
            'message' => isset($result['message']) ? (string) $result['message'] : '',
            'output' => $output,
            'summary' => $summary,
            'diff' => isset($contract['diff']) && is_array($contract['diff']) ? $contract['diff'] : [],
            'explanation' => isset($contract['explanation']) && is_array($contract['explanation']) ? $contract['explanation'] : [],
            'confidence' => isset($contract['confidence']) ? (float) $contract['confidence'] : 0.0,
            'risk' => isset($contract['risk']) ? (string) $contract['risk'] : 'unknown',
            'meta' => isset($contract['meta']) && is_array($contract['meta']) ? $contract['meta'] : [],
        ];
    }

    private function fallback_generate_content($topic, $style, $template) {
        $lines = [
            $topic,
            '',
            'Giriş',
            'Bu taslak, editör içinde hızlı başlangıç için oluşturuldu.',
            '',
            'Ana Noktalar',
            '- Konuyu açık ve kısa bir cümleyle tanıt.',
            '- Okuyucuya ana faydayı ilk paragrafta ver.',
            '- Gereksiz tekrarları temizle ve örnek ekle.',
            '',
            'Önerilen Stil: ' . $style,
            'Şablon: ' . $template,
            '',
            'Kapanış',
            'Metni yayın öncesi kendi ses tonuna göre son kez gözden geçir.',
        ];

        return implode("\n", array_filter($lines, static function ($line) {
            return $line !== null;
        }));
    }

    private function fallback_titles($title, $content) {
        $seed = trim($title !== '' ? $title : wp_trim_words(wp_strip_all_tags($content), 8, ''));
        if ($seed === '') {
            $seed = 'İçerik Başlığı';
        }

        return [
            $seed,
            $seed . ': Kısa Rehber',
            $seed . ' Hakkında Bilmeniz Gerekenler',
            $seed . ' İçin Net ve Güçlü Bir Çerçeve',
            $seed . ' — Pratik Bakış',
        ];
    }

    private function build_structured_payload($text, array $extra = []) {
        $text = (string) $text;
        if (class_exists('UE_Result_Formatter')) {
            $formatted = UE_Result_Formatter::format($text);
        } else {
            $formatted = [
                'blocks' => [],
                'preview_html' => nl2br(esc_html($text)),
                'editor_html' => '<p>' . esc_html($text) . '</p>',
                'plain_text' => $text,
                'has_structure' => false,
            ];
        }

        $payload = [
            'content' => $formatted['plain_text'],
            'plain_output' => $formatted['plain_text'],
            'preview' => $formatted['preview_html'],
            'preview_html' => $formatted['preview_html'],
            'editor_html' => $formatted['editor_html'],
            'plain_text' => $formatted['plain_text'],
            'blocks' => $formatted['blocks'],
            'has_structure' => $formatted['has_structure'],
        ];

        return array_merge($payload, $extra);
    }

    public function ajax_generate_content_legacy() {
        $this->verify_nonce();

        $prompt = isset($_POST['prompt']) ? sanitize_textarea_field(wp_unslash((string) $_POST['prompt'])) : '';
        if ($prompt === '') {
            wp_send_json_error('Prompt boş olamaz.', 400);
        }

        $result = $this->run_ytc_transform($prompt, [
            'goal' => 'clarity_rewrite',
            'mode' => 'balanced',
            'tone' => 'neutral',
            'length' => 'medium',
            'context' => [
                'source' => 'universal-editor',
                'editor_action' => 'legacy_generate',
            ],
        ]);

        $content = $result['success'] ? $result['output'] : $this->fallback_generate_content($prompt, 'standard', 'article');

        wp_send_json_success($this->build_structured_payload($content, [
            'message' => $result['success'] ? 'İçerik üretildi.' : 'YTC bulunamadığı için başlangıç taslağı üretildi.',
        ]));
    }

    public function ajax_improve_text_legacy() {
        $this->verify_nonce();

        $text = isset($_POST['text']) ? wp_strip_all_tags(wp_unslash((string) $_POST['text'])) : '';
        if (trim($text) === '') {
            wp_send_json_error('İyileştirilecek metin boş olamaz.', 400);
        }

        $result = $this->run_ytc_transform($text, [
            'goal' => 'clarity_rewrite',
            'mode' => 'editor_safe',
            'tone' => 'neutral',
            'length' => 'same',
            'context' => [
                'source' => 'universal-editor',
                'editor_action' => 'legacy_improve',
            ],
        ]);

        if (!$result['success']) {
            wp_send_json_error('YTC dönüşümü başarısız oldu.', 500);
        }

        wp_send_json_success($this->build_structured_payload($result['output'], [
            'summary' => $result['summary'],
            'message' => 'Metin YTC ile iyileştirildi.',
        ]));
    }

    public function ajax_summarize_content_legacy() {
        $this->verify_nonce();

        $content = isset($_POST['content']) ? wp_strip_all_tags(wp_unslash((string) $_POST['content'])) : '';
        if (trim($content) === '') {
            wp_send_json_error('Özetlenecek içerik boş olamaz.', 400);
        }

        $result = $this->run_ytc_transform($content, [
            'goal' => 'clarity_rewrite',
            'mode' => 'safe',
            'tone' => 'neutral',
            'length' => 'short',
            'context' => [
                'source' => 'universal-editor',
                'editor_action' => 'legacy_summarize',
            ],
        ]);

        $summary = $result['success'] ? wp_trim_words(wp_strip_all_tags($result['output']), 60, '...') : wp_trim_words(wp_strip_all_tags($content), 60, '...');

        wp_send_json_success($this->build_structured_payload($summary, [
            'summary' => $summary,
            'message' => $result['success'] ? 'İçerik özetlendi.' : 'YTC bulunamadığı için temel özet oluşturuldu.',
            'applied_mode' => 'append',
        ]));
    }

    public function ajax_generate_content() {
        $this->verify_nonce();

        $topic = isset($_POST['topic']) ? sanitize_text_field(wp_unslash((string) $_POST['topic'])) : 'İçerik konusu';
        $style = isset($_POST['style']) ? sanitize_key((string) $_POST['style']) : 'standard';
        $template = isset($_POST['template']) ? sanitize_key((string) $_POST['template']) : 'article';

        $seed = sprintf('Konu: %s\nStil: %s\nŞablon: %s\nBu başlık için editör içinde kullanılabilecek güçlü bir başlangıç taslağı hazırla.', $topic, $style, $template);
        $result = $this->run_ytc_transform($seed, [
            'goal' => 'clarity_rewrite',
            'mode' => 'balanced',
            'tone' => $style === 'formal' ? 'formal' : 'neutral',
            'length' => 'medium',
            'context' => [
                'source' => 'universal-editor',
                'editor_action' => 'generate_content',
                'template' => $template,
            ],
        ]);

        $content = $result['success'] ? $result['output'] : $this->fallback_generate_content($topic, $style, $template);

        wp_send_json_success($this->build_structured_payload($content, [
            'message' => $result['success'] ? 'İçerik YTC ile üretildi.' : 'YTC hazır değil; başlangıç taslağı oluşturuldu.',
        ]));
    }

    public function ajax_summarize_content() {
        $this->verify_nonce();

        $content = $this->get_editor_text();
        if ($content === '') {
            wp_send_json_error('İçerik boş.', 400);
        }

        $result = $this->run_ytc_transform($content, [
            'goal' => 'clarity_rewrite',
            'mode' => 'safe',
            'tone' => 'neutral',
            'length' => 'short',
            'context' => [
                'source' => 'universal-editor',
                'editor_action' => 'summarize_content',
            ],
        ]);

        $summary = $result['success'] ? wp_trim_words(wp_strip_all_tags($result['output']), 60, '...') : wp_trim_words(wp_strip_all_tags($content), 60, '...');

        wp_send_json_success($this->build_structured_payload($summary, [
            'summary' => $summary,
            'message' => $result['success'] ? 'İçerik özetlendi.' : 'Temel özet oluşturuldu.',
            'applied_mode' => 'append',
        ]));
    }

    public function ajax_optimize_content() {
        $this->verify_nonce();

        $content = $this->get_editor_text();
        $type = isset($_POST['type']) ? sanitize_key((string) $_POST['type']) : 'readability';

        if ($content === '') {
            wp_send_json_error('İçerik boş.', 400);
        }

        $profiles = [
            'readability' => ['mode' => 'editor_safe', 'tone' => 'neutral', 'length' => 'same'],
            'seo' => ['mode' => 'balanced', 'tone' => 'neutral', 'length' => 'same'],
            'tone' => ['mode' => 'balanced', 'tone' => 'formal', 'length' => 'same'],
        ];
        $profile = isset($profiles[$type]) ? $profiles[$type] : $profiles['readability'];

        $result = $this->run_ytc_transform($content, [
            'goal' => 'clarity_rewrite',
            'mode' => $profile['mode'],
            'tone' => $profile['tone'],
            'length' => $profile['length'],
            'context' => [
                'source' => 'universal-editor',
                'editor_action' => 'optimize_content',
                'optimize_type' => $type,
            ],
        ]);

        if (!$result['success']) {
            wp_send_json_error('YTC dönüşümü başarısız oldu.', 500);
        }

        wp_send_json_success($this->build_structured_payload($result['output'], [
            'message' => 'İçerik optimize edildi.',
            'summary' => $result['summary'],
            'confidence' => $result['confidence'],
            'risk' => $result['risk'],
        ]));
    }

    public function ajax_analyze_writing_style() {
        $this->verify_nonce();

        $content = $this->get_editor_text();
        if ($content === '') {
            wp_send_json_error('İçerik boş.', 400);
        }

        $sentences = preg_split('/[.!?]+/u', $content, -1, PREG_SPLIT_NO_EMPTY);
        $words = preg_split('/\s+/u', trim($content), -1, PREG_SPLIT_NO_EMPTY);
        $avgSentence = !empty($sentences) ? round(count($words) / max(count($sentences), 1), 1) : 0;

        $tone = 'dengeli';
        if ($avgSentence >= 20) {
            $tone = 'detaylı';
        } elseif ($avgSentence <= 10) {
            $tone = 'hızlı ve kısa';
        }

        $analysis = sprintf(
            'Toplam %d kelime, ortalama %.1f kelimelik cümleler. Genel ton %s görünüyor. Uzun cümleleri bölmek ve tekrarları azaltmak metni daha güçlü yapar.',
            count($words),
            $avgSentence,
            $tone
        );

        wp_send_json_success([
            'analysis' => $analysis,
            'message' => 'Yazım stili analiz edildi.',
        ]);
    }


    public function ajax_ue_ytc_transform() {
        $this->verify_nonce();

        $transform = isset($_POST['transform_action']) ? sanitize_key((string) $_POST['transform_action']) : 'rewrite';
        $text = $this->get_editor_text();
        $title = isset($_POST['title']) ? sanitize_text_field(wp_unslash((string) $_POST['title'])) : '';
        $style = isset($_POST['style']) ? sanitize_key((string) $_POST['style']) : 'standard';
        $template = isset($_POST['template']) ? sanitize_key((string) $_POST['template']) : 'article';

        if ($transform === 'generate') {
            $seedTitle = $title !== '' ? $title : 'İçerik konusu';
            $seed = sprintf(
                "Konu: %s\nStil: %s\nŞablon: %s\nBu başlık için editör içinde kullanılabilecek güçlü bir başlangıç taslağı hazırla.",
                $seedTitle,
                $style,
                $template
            );

            $result = $this->run_ytc_transform($seed, [
                'goal' => 'clarity_rewrite',
                'mode' => 'balanced',
                'tone' => $style === 'formal' ? 'formal' : 'neutral',
                'length' => 'medium',
                'context' => [
                    'source' => 'universal-editor',
                    'editor_action' => 'ue_ytc_transform_generate',
                    'template' => $template,
                ],
            ]);

            $content = $result['success']
                ? $result['output']
                : $this->fallback_generate_content($seedTitle, $style, $template);

            wp_send_json_success($this->build_structured_payload($content, [
                'summary' => $result['summary'],
                'message' => $result['success'] ? 'İçerik YTC ile üretildi.' : 'YTC hazır değil; başlangıç taslağı oluşturuldu.',
                'confidence' => $result['confidence'],
                'risk' => $result['risk'],
                'applied_mode' => 'replace',
                'explanation_text' => [],
            ]));
        }

        if ($text === '') {
            wp_send_json_error(['message' => 'Editörde işlenecek metin bulunamadı.'], 400);
        }

        $map = [
            'summarize' => [
                'goal' => 'clarity_rewrite',
                'mode' => 'safe',
                'tone' => 'neutral',
                'length' => 'short',
                'applied_mode' => 'append',
                'title' => 'Özet hazırlandı.',
            ],
            'readability' => [
                'goal' => 'clarity_rewrite',
                'mode' => 'editor_safe',
                'tone' => 'neutral',
                'length' => 'same',
                'applied_mode' => 'replace',
                'title' => 'Akıcılık geliştirildi.',
            ],
            'seo' => [
                'goal' => 'clarity_rewrite',
                'mode' => 'balanced',
                'tone' => 'neutral',
                'length' => 'same',
                'applied_mode' => 'replace',
                'title' => 'SEO optimizasyonu tamamlandı.',
            ],
            'tone' => [
                'goal' => 'clarity_rewrite',
                'mode' => 'balanced',
                'tone' => 'formal',
                'length' => 'same',
                'applied_mode' => 'replace',
                'title' => 'Ton düzenlendi.',
            ],
            'rewrite' => [
                'goal' => 'clarity_rewrite',
                'mode' => 'editor_safe',
                'tone' => 'neutral',
                'length' => 'same',
                'applied_mode' => 'replace',
                'title' => 'Metin yeniden yazıldı.',
            ],
            'safe_transform' => [
                'goal' => 'clarity_rewrite',
                'mode' => 'editor_safe',
                'tone' => 'neutral',
                'length' => 'same',
                'applied_mode' => 'replace',
                'title' => 'Güvenli dönüşüm tamamlandı.',
            ],
            'shorten' => [
                'goal' => 'clarity_rewrite',
                'mode' => 'safe',
                'tone' => 'neutral',
                'length' => 'short',
                'applied_mode' => 'replace',
                'title' => 'Metin kısaltıldı.',
            ],
            'expand' => [
                'goal' => 'clarity_rewrite',
                'mode' => 'balanced',
                'tone' => 'neutral',
                'length' => 'long',
                'applied_mode' => 'replace',
                'title' => 'Metin genişletildi.',
            ],
            'smart_improve' => [
                'goal' => 'clarity_rewrite',
                'mode' => 'balanced',
                'tone' => 'neutral',
                'length' => 'same',
                'applied_mode' => 'replace',
                'title' => 'Akıllı iyileştirme tamamlandı.',
            ],
            'generate' => [
                'goal' => 'clarity_rewrite',
                'mode' => 'balanced',
                'tone' => 'neutral',
                'length' => 'medium',
                'applied_mode' => 'replace',
                'title' => 'Taslak hazırlandı.',
            ],
        ];

        $profile = isset($map[$transform]) ? $map[$transform] : $map['rewrite'];

        $result = $this->run_ytc_transform($text, [
            'goal' => $profile['goal'],
            'mode' => $profile['mode'],
            'tone' => $profile['tone'],
            'length' => $profile['length'],
            'context' => [
                'source' => 'universal-editor',
                'editor_action' => 'ue_ytc_transform',
                'transform_action' => $transform,
            ],
        ]);

        if (!$result['success']) {
            if ($transform === 'summarize') {
                $summary = wp_trim_words(wp_strip_all_tags($text), 60, '...');

                wp_send_json_success($this->build_structured_payload($summary, [
                    'summary' => $summary,
                    'message' => 'Temel özet oluşturuldu.',
                    'confidence' => 0,
                    'risk' => 'fallback',
                    'applied_mode' => 'append',
                    'explanation_text' => [],
                ]));
            }

            wp_send_json_error([
                'message' => $result['message'] !== '' ? $result['message'] : 'YTC dönüşümü başarısız oldu.',
            ], 500);
        }

        $output = $result['output'];
        $summary = $result['summary'];

        if ($transform === 'summarize') {
            $output = wp_trim_words(wp_strip_all_tags($output), 60, '...');
            if ($summary === '') {
                $summary = $output;
            }
        }

        $notes = [];
        if (!empty($result['meta']['reason'])) {
            $notes[] = 'Sebep: ' . (string) $result['meta']['reason'];
        }

        wp_send_json_success($this->build_structured_payload($output, [
            'summary' => $summary,
            'message' => $profile['title'],
            'confidence' => $result['confidence'],
            'risk' => $result['risk'],
            'applied_mode' => $profile['applied_mode'],
            'explanation_text' => $notes,
        ]));
    }

    public function ajax_suggest_titles() {
        $this->verify_nonce();

        $title = isset($_POST['title']) ? sanitize_text_field(wp_unslash((string) $_POST['title'])) : '';
        $content = isset($_POST['content']) ? wp_strip_all_tags(wp_unslash((string) $_POST['content'])) : '';

        wp_send_json_success([
            'titles' => $this->fallback_titles($title, $content),
            'message' => 'Başlık önerileri hazır.',
        ]);
    }
}

UniversalEditor_AIWriter::getInstance();
