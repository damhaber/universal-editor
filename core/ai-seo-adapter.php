<?php
/**
 * AI SEO Engine Adapter - Universal Editor Bağlantısı
 * YTC Adapter mantığıyla aynı şekilde çalışır (AI-writer referans alınmıştır)
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('UE_AI_SEO_Adapter')) {
    
    class UE_AI_SEO_Adapter {
        
        const MODULE_SLUG = 'ai-seo-engine';
        
        /**
         * AI SEO Engine modülünün dizinini bul
         */
        public static function get_module_dir() {
            $paths = [
                ABSPATH . 'masal-panel/modules/' . self::MODULE_SLUG,
                ABSPATH . 'wp-content/themes/Haberpro/masal-panel/modules/' . self::MODULE_SLUG,
                WP_CONTENT_DIR . '/modules/' . self::MODULE_SLUG,
            ];
            
            foreach ($paths as $path) {
                if (file_exists($path)) {
                    return wp_normalize_path($path);
                }
            }
            
            return wp_normalize_path(ABSPATH . 'masal-panel/modules/' . self::MODULE_SLUG);
        }
        
        /**
         * Bootstrap dosyasını bul
         */
        public static function get_bootstrap_file() {
            $dir = self::get_module_dir();
            $candidates = [
                $dir . '/ai-seo-engine.php',
                $dir . '/index.php',
                $dir . '/core/init.php',
                $dir . '/bootstrap.php',
            ];
            
            foreach ($candidates as $file) {
                if (file_exists($file)) {
                    return $file;
                }
            }
            
            return $dir . '/ai-seo-engine.php';
        }
        
        /**
         * AI SEO Engine modülü yüklü mü?
         */
        public static function is_available() {
            // Fonksiyon kontrolü
            if (function_exists('ai_seo_analyze')) {
                return true;
            }
            
            // Class kontrolü
            if (class_exists('AI_SEO_Engine')) {
                return true;
            }
            
            // Global instance kontrolü
            if (isset($GLOBALS['ai_seo_engine'])) {
                return true;
            }
            
            // Dosya kontrolü
            return file_exists(self::get_bootstrap_file());
        }
        
        /**
         * AI SEO Engine modülünü başlat
         */
        public static function bootstrap() {
            // Zaten yüklüyse
            if (function_exists('ai_seo_analyze')) {
                return true;
            }
            
            if (class_exists('AI_SEO_Engine')) {
                return true;
            }
            
            if (isset($GLOBALS['ai_seo_engine'])) {
                return true;
            }
            
            // Dosyayı yüklemeyi dene
            $bootstrap = self::get_bootstrap_file();
            if (!file_exists($bootstrap)) {
                return false;
            }
            
            require_once $bootstrap;
            
            // Global instance varsa
            if (isset($GLOBALS['ai_seo_engine'])) {
                return true;
            }
            
            return function_exists('ai_seo_analyze') || class_exists('AI_SEO_Engine');
        }
        
        /**
         * Normalize text (ytc-adapter'dan alındı)
         */
        private static function normalize_text($value) {
            if (is_string($value)) {
                return trim($value);
            }
            
            if (is_numeric($value)) {
                return (string) $value;
            }
            
            if (is_object($value)) {
                $value = (array) $value;
            }
            
            if (!is_array($value) || empty($value)) {
                return '';
            }
            
            $preferred_keys = [
                'content',
                'text',
                'output',
                'analysis',
                'result',
                'data',
            ];
            
            foreach ($preferred_keys as $key) {
                if (array_key_exists($key, $value)) {
                    $normalized = self::normalize_text($value[$key]);
                    if ($normalized !== '') {
                        return $normalized;
                    }
                }
            }
            
            return '';
        }
        
        /**
         * SEO analiz isteği gönder (YTC adapter formatında)
         * 
         * @param array $payload
         * @return array
         */
        public static function analyze(array $payload = []) {
            if (!self::bootstrap()) {
                return [
                    'success' => false,
                    'message' => 'AI SEO Engine modülü bulunamadı.',
                    'data' => [
                        'score' => 0,
                        'word_count' => 0,
                        'reading_time' => 0,
                        'suggestions' => ['AI SEO Engine kurulu değil - Basit analiz kullanılıyor'],
                        'keyword_density' => 0,
                        'has_h1' => false,
                        'meta_desc' => false,
                        'title_analysis' => ['status' => 'bad', 'message' => 'AI SEO Engine yok'],
                        'headings_analysis' => ['status' => 'warning', 'message' => 'AI SEO Engine yok'],
                        'images_analysis' => ['status' => 'warning', 'message' => 'AI SEO Engine yok'],
                        'links_analysis' => ['status' => 'warning', 'message' => 'AI SEO Engine yok'],
                    ]
                ];
            }
            
            $defaults = [
                'content' => '',
                'title' => '',
                'keywords' => [],
                'language' => 'tr',
                'post_id' => 0,
            ];
            
            $request = wp_parse_args($payload, $defaults);
            
            $result = ['success' => false, 'data' => []];
            
            // Tercih edilen çağrı yöntemleri (AI-writer'daki gibi)
            if (function_exists('ai_seo_analyze')) {
                $response = ai_seo_analyze($request);
                $result = self::normalize_response($response);
            } elseif (class_exists('AI_SEO_Engine')) {
                $engine = AI_SEO_Engine::getInstance();
                if (method_exists($engine, 'analyze')) {
                    $response = $engine->analyze($request);
                    $result = self::normalize_response($response);
                } elseif (method_exists($engine, 'analyze_content')) {
                    $response = $engine->analyze_content($request['content'], $request['title']);
                    $result = self::normalize_response($response);
                } else {
                    $result = [
                        'success' => false,
                        'message' => 'AI SEO Engine metodu bulunamadı',
                        'data' => []
                    ];
                }
            } elseif (isset($GLOBALS['ai_seo_engine'])) {
                $engine = $GLOBALS['ai_seo_engine'];
                if (method_exists($engine, 'analyze')) {
                    $response = $engine->analyze($request);
                    $result = self::normalize_response($response);
                } else {
                    $result = [
                        'success' => false,
                        'message' => 'Global AI SEO Engine metodu bulunamadı',
                        'data' => []
                    ];
                }
            }
            
            return $result;
        }
        
        /**
         * Yanıtı normalize et (AI-writer'daki formatla uyumlu)
         */
        private static function normalize_response($response) {
            // String response ise
            if (is_string($response)) {
                return [
                    'success' => true,
                    'message' => 'SEO analiz tamamlandı',
                    'data' => [
                        'score' => 50,
                        'suggestions' => [$response],
                        'word_count' => 0,
                    ]
                ];
            }
            
            // Array değilse
            if (!is_array($response)) {
                return [
                    'success' => false,
                    'message' => 'Geçersiz yanıt formatı',
                    'data' => []
                ];
            }
            
            // Başarılı yanıt
            if (isset($response['success']) && $response['success'] === true) {
                $data = $response['data'] ?? [];
                
                return [
                    'success' => true,
                    'message' => $response['message'] ?? 'SEO analiz tamamlandı',
                    'data' => [
                        'score' => $data['score'] ?? 0,
                        'word_count' => $data['word_count'] ?? 0,
                        'reading_time' => $data['reading_time'] ?? 0,
                        'suggestions' => $data['suggestions'] ?? [],
                        'keyword_density' => $data['keyword_density'] ?? 0,
                        'has_h1' => $data['has_h1'] ?? false,
                        'meta_desc' => $data['meta_desc'] ?? false,
                        'title_analysis' => $data['title_analysis'] ?? ['status' => 'warning', 'message' => 'Analiz yapılamadı'],
                        'h1_analysis' => $data['h1_analysis'] ?? ['status' => 'warning', 'message' => 'Analiz yapılamadı'],
                        'headings_analysis' => $data['headings_analysis'] ?? ['status' => 'warning', 'message' => 'Analiz yapılamadı'],
                        'images_analysis' => $data['images_analysis'] ?? ['status' => 'warning', 'message' => 'Analiz yapılamadı'],
                        'links_analysis' => $data['links_analysis'] ?? ['status' => 'warning', 'message' => 'Analiz yapılamadı'],
                    ]
                ];
            }
            
            // Doğrudan data dönmüşse
            if (isset($response['score']) || isset($response['suggestions'])) {
                return [
                    'success' => true,
                    'message' => 'SEO analiz tamamlandı',
                    'data' => [
                        'score' => $response['score'] ?? 0,
                        'word_count' => $response['word_count'] ?? 0,
                        'reading_time' => $response['reading_time'] ?? 0,
                        'suggestions' => $response['suggestions'] ?? [],
                        'keyword_density' => $response['keyword_density'] ?? 0,
                        'has_h1' => $response['has_h1'] ?? false,
                        'meta_desc' => $response['meta_desc'] ?? false,
                        'title_analysis' => $response['title_analysis'] ?? [],
                        'h1_analysis' => $response['h1_analysis'] ?? [],
                        'headings_analysis' => $response['headings_analysis'] ?? [],
                        'images_analysis' => $response['images_analysis'] ?? [],
                        'links_analysis' => $response['links_analysis'] ?? [],
                    ]
                ];
            }
            
            // Hata durumu
            return [
                'success' => false,
                'message' => $response['message'] ?? 'SEO analiz başarısız',
                'data' => []
            ];
        }
        
        /**
         * SEO puanı önerisi (basit fallback)
         */
        public static function suggest_score($content, $title = '') {
            $result = self::analyze([
                'content' => $content,
                'title' => $title,
            ]);
            
            if ($result['success'] && isset($result['data']['score'])) {
                return (int) $result['data']['score'];
            }
            
            // Fallback: Basit hesaplama
            $word_count = str_word_count(wp_strip_all_tags($content));
            $score = 50;
            if ($word_count > 300) $score += 20;
            if ($word_count > 500) $score += 10;
            if (!empty($title)) $score += 10;
            if (strlen($title) > 20 && strlen($title) < 60) $score += 10;
            if (preg_match('/<h1[^>]*>/i', $content)) $score += 10;
            if (preg_match_all('/<h[2-3][^>]*>/i', $content, $matches) && count($matches[0]) > 2) $score += 10;
            
            return min($score, 100);
        }
        
        /**
         * SEO önerileri al
         */
        public static function get_suggestions($content, $title = '') {
            $result = self::analyze([
                'content' => $content,
                'title' => $title,
            ]);
            
            if ($result['success'] && !empty($result['data']['suggestions'])) {
                return $result['data']['suggestions'];
            }
            
            // Fallback öneriler (AI-writer'daki gibi detaylı)
            $suggestions = [];
            $word_count = str_word_count(wp_strip_all_tags($content));
            
            if ($word_count < 300) {
                $suggestions[] = '⚠️ İçerik 300 kelimeden kısa. Daha detaylı içerik hazırlayın.';
            } elseif ($word_count >= 300 && $word_count < 600) {
                $suggestions[] = '✅ İçerik uzunluğu ideal seviyede, daha da zenginleştirebilirsiniz.';
            } else {
                $suggestions[] = '🌟 Harika! İçerik uzunluğu yeterli.';
            }
            
            if (empty($title)) {
                $suggestions[] = '📝 Başlık ekleyin.';
            } elseif (strlen($title) > 60) {
                $suggestions[] = '✂️ Başlık 60 karakterden uzun, kısaltın.';
            } elseif (strlen($title) < 30) {
                $suggestions[] = '📏 Başlık 30 karakterden kısa, biraz daha açıklayıcı olabilir.';
            }
            
            if (!preg_match('/<h1[^>]*>/i', $content)) {
                $suggestions[] = '🏷️ H1 etiketi ekleyerek içeriğin ana başlığını belirtin.';
            }
            
            $h2_count = preg_match_all('/<h2[^>]*>/i', $content, $matches);
            if ($h2_count < 2 && $word_count > 300) {
                $suggestions[] = '📑 Alt başlıklar (H2) ekleyerek içeriği bölümlere ayırın.';
            }
            
            preg_match_all('/<img[^>]+>/i', $content, $images);
            $total_images = count($images[0]);
            if ($total_images === 0 && $word_count > 200) {
                $suggestions[] = '🖼️ Görsel eklemek içeriğinizi daha çekici hale getirir.';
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
                    $suggestions[] = '🖼️ Tüm görsellerinize alt text (alternatif metin) ekleyin.';
                }
            }
            
            $total_links = preg_match_all('/<a[^>]+href=["\'][^"\']+["\'][^>]*>/i', $content, $matches);
            if ($total_links < 2) {
                $suggestions[] = '🔗 İç bağlantılar ekleyerek diğer içeriklerinize yönlendirme yapın.';
            }
            
            if (empty($suggestions)) {
                $suggestions[] = '✅ SEO açısından iyi görünüyor!';
            }
            
            return $suggestions;
        }
    }
}