<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('UE_YTC_Adapter')) {
    class UE_YTC_Adapter {
        const MODULE_SLUG = 'yokno-transformation-core';

        public static function get_module_dir() {
            return wp_normalize_path(ABSPATH . 'masal-panel/modules/' . self::MODULE_SLUG);
        }

        public static function get_bootstrap_file() {
            return self::get_module_dir() . '/yokno-transformation-core.php';
        }

        public static function is_available() {
            return function_exists('ytc_transform') || file_exists(self::get_bootstrap_file());
        }

        public static function bootstrap() {
            if (function_exists('ytc_transform')) {
                return true;
            }
            $bootstrap = self::get_bootstrap_file();
            if (!file_exists($bootstrap)) {
                return false;
            }
            require_once $bootstrap;
            return function_exists('ytc_transform');
        }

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
                'text',
                'content',
                'output',
                'final_output',
                'plain_text',
                'plain_output',
                'html',
                'rendered',
                'value',
            ];

            foreach ($preferred_keys as $key) {
                if (array_key_exists($key, $value)) {
                    $normalized = self::normalize_text($value[$key]);
                    if ($normalized !== '') {
                        return $normalized;
                    }
                }
            }

            $parts = [];
            foreach ($value as $item) {
                $normalized = self::normalize_text($item);
                if ($normalized !== '') {
                    $parts[] = $normalized;
                }
            }

            return trim(implode("

", $parts));
        }

        private static function extract_final_output(array $response, array $contract) {
            $candidates = [
                $contract['final_output'] ?? '',
                $contract['output'] ?? '',
                $response['output'] ?? '',
                $response['final_output'] ?? '',
                $response['content'] ?? '',
                $response['raw']['output'] ?? '',
                $response['raw']['final_output'] ?? '',
                $response['raw']['content'] ?? '',
            ];

            if (isset($response['meta']['service_contract']) && is_array($response['meta']['service_contract'])) {
                $service_contract = $response['meta']['service_contract'];
                $candidates[] = $service_contract['final_output'] ?? '';
                $candidates[] = $service_contract['output'] ?? '';
            }

            foreach ($candidates as $candidate) {
                $normalized = self::normalize_text($candidate);
                if ($normalized !== '') {
                    return $normalized;
                }
            }

            return '';
        }

        public static function transform(array $payload = []) {
            if (!self::bootstrap()) {
                return [
                    'success' => false,
                    'message' => 'Yokno Transformation Core modülü bulunamadı.',
                    'contract' => [
                        'final_output' => '',
                        'summary' => '',
                        'explanation' => [],
                        'diff' => [],
                        'confidence' => 0.0,
                        'risk' => 'unknown',
                        'meta' => [
                            'success' => false,
                            'errors' => ['missing_ytc_module'],
                        ],
                    ],
                ];
            }
            $defaults = [
                'text' => '',
                'goal' => 'clarity_rewrite',
                'mode' => 'editor_safe',
                'module' => 'universal-editor',
                'tone' => 'neutral',
                'length' => 'medium',
                'context' => [
                    'source' => 'universal-editor',
                    'language' => function_exists('get_locale') ? get_locale() : 'tr_TR',
                ],
                'flags' => [
                    'preview_only' => true,
                ],
            ];
            $request = wp_parse_args($payload, $defaults);
            $request['text'] = isset($request['text']) ? (string) $request['text'] : '';
            if (!isset($request['context']) || !is_array($request['context'])) {
                $request['context'] = $defaults['context'];
            }
            if (!isset($request['flags']) || !is_array($request['flags'])) {
                $request['flags'] = $defaults['flags'];
            }
            $response = ytc_transform($request);
            $contract = [];
            if (isset($response['contract']) && is_array($response['contract'])) {
                $contract = $response['contract'];
            } elseif (isset($response['meta']['service_contract']) && is_array($response['meta']['service_contract'])) {
                $contract = $response['meta']['service_contract'];
            }

            $final_output = self::extract_final_output($response, $contract);
            $summary = self::normalize_text($contract['summary'] ?? ($response['summary'] ?? ''));

            return [
                'success' => !empty($response['success']),
                'message' => !empty($response['success']) ? 'Dönüşüm tamamlandı.' : 'Dönüşüm tamamlanamadı.',
                'raw' => $response,
                'contract' => [
                    'final_output' => $final_output,
                    'summary' => $summary,
                    'explanation' => isset($contract['explanation']) && is_array($contract['explanation']) ? $contract['explanation'] : [],
                    'diff' => isset($contract['diff']) && is_array($contract['diff']) ? $contract['diff'] : [],
                    'confidence' => isset($contract['confidence']) ? (float) $contract['confidence'] : 0.0,
                    'risk' => isset($contract['risk']) ? (string) $contract['risk'] : 'unknown',
                    'meta' => isset($contract['meta']) && is_array($contract['meta']) ? $contract['meta'] : [],
                ],
            ];
        }
    }
}
