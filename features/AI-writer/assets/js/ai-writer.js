
/**
 * 🤖 AI Writer - Editor aware surface controller
 */
jQuery(document).ready(function($) {
    console.log('🚀 AI Writer yüklendi!');

    function getTinyEditor() {
        if (typeof tinymce === 'undefined') return null;
        const editor = tinymce.get('content') || tinymce.activeEditor;
        if (!editor || editor.isHidden()) return null;
        return editor;
    }

    function getEditorHtml() {
        const editor = getTinyEditor();
        if (editor) {
            return editor.getContent() || '';
        }
        return $('#content').val() || '';
    }

    function getEditorText() {
        const editor = getTinyEditor();
        if (editor) {
            const text = editor.getContent({ format: 'text' }) || '';
            if (text.trim()) return text.trim();
        }
        const raw = $('#content').val() || '';
        return String(raw).replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
    }

    function getSelectedEditorText() {
        const editor = getTinyEditor();
        if (editor) {
            const selection = editor.selection.getContent({ format: 'text' }) || '';
            if (selection.trim()) return selection.trim();
        }
        const selected = window.getSelection ? String(window.getSelection()) : '';
        return selected.trim();
    }

    function getPreferredText() {
        return getSelectedEditorText() || getEditorText();
    }

    function editorHasSelection() {
        const editor = getTinyEditor();
        if (editor && editor.selection) {
            const selected = editor.selection.getContent({ format: 'text' }) || '';
            if (selected.trim()) return true;
        }

        const textarea = $('#content').get(0);
        return !!(textarea && typeof textarea.selectionStart === 'number' && textarea.selectionStart !== textarea.selectionEnd);
    }

    function normalizeWhitespace(value) {
        return String(value || '').replace(/\r\n/g, '\n').replace(/\r/g, '\n').trim();
    }

    function splitIntoParagraphs(value) {
        const normalized = normalizeWhitespace(value);
        if (!normalized) return [];

        const explicitBlocks = normalized.split(/\n\s*\n+/).map(block => block.trim()).filter(Boolean);
        const sourceBlocks = explicitBlocks.length > 1 ? explicitBlocks : [normalized.replace(/\n+/g, ' ')];
        const paragraphs = [];

        sourceBlocks.forEach(function(block) {
            const cleaned = block.replace(/\s+/g, ' ').trim();
            if (!cleaned) return;

            const sentences = cleaned.match(/[^.!?]+[.!?]+(?:["'”’)]*)?|[^.!?]+$/g) || [cleaned];
            let bucket = [];

            sentences.forEach(function(sentenceRaw) {
                const sentence = sentenceRaw.replace(/\s+/g, ' ').trim();
                if (!sentence) return;

                const shouldStartNew = bucket.length >= 2 && /^(Ancak|Ama|Fakat|Bu nedenle|Bununla birlikte|Buna karşılık|Öte yandan|Diğer yandan|Ayrıca|Böylece|Sonuç olarak|Dolayısıyla|Bu kapsamda|Bu bağlamda)\b/i.test(sentence);
                if (shouldStartNew) {
                    paragraphs.push(bucket.join(' ').trim());
                    bucket = [sentence];
                    return;
                }

                bucket.push(sentence);
                if (bucket.length >= 3) {
                    paragraphs.push(bucket.join(' ').trim());
                    bucket = [];
                }
            });

            if (bucket.length) {
                paragraphs.push(bucket.join(' ').trim());
            }
        });

        return paragraphs.filter(Boolean);
    }

    function paragraphsToHtml(value) {
        const paragraphs = splitIntoParagraphs(value);
        if (!paragraphs.length) return '';
        return paragraphs.map(function(paragraph) {
            return '<p>' + escapeHtml(paragraph) + '</p>';
        }).join('');
    }

    function toEditorHtml(value) {
        const raw = normalizeWhitespace(value);
        if (!raw) return '';
        if (/<\/?(p|br|ul|ol|li|h[1-6]|blockquote)\b/i.test(raw)) {
            return raw;
        }
        return paragraphsToHtml(raw) || '<p>' + escapeHtml(raw) + '</p>';
    }

    function toPreviewHtml(value) {
        return paragraphsToHtml(value) || ('<p>' + escapeHtml(normalizeWhitespace(value)) + '</p>');
    }

    function getApplyModes(defaultMode) {
        const modes = [];
        if (editorHasSelection()) {
            modes.push({ key: 'selection', label: 'Seçili Metne Uygula', primary: true });
        }
        if ((defaultMode || 'replace') === 'append') {
            modes.push({ key: 'append', label: 'Editöre Ekle', primary: modes.length === 0 });
        } else {
            modes.push({ key: 'replace', label: 'Tüm Metni Değiştir', primary: modes.length === 0 });
            modes.push({ key: 'append', label: 'Editöre Ekle', primary: false });
        }
        return modes;
    }

    function setEditorContent(content, mode = 'replace') {
        const editor = getTinyEditor();
        if (editor) {
            if (mode === 'append') {
                editor.setContent((editor.getContent() || '') + '<p></p>' + content);
            } else if (mode === 'selection' && editor.selection && editor.selection.getContent({ format: 'text' }).trim()) {
                editor.selection.setContent(content);
            } else {
                editor.setContent(content);
            }
            editor.save();
            return;
        }

        const textarea = $('#content');
        if (mode === 'append') {
            textarea.val((textarea.val() || '') + '\n\n' + content);
            return;
        }

        if (mode === 'selection') {
            const el = textarea.get(0);
            if (el && typeof el.selectionStart === 'number' && el.selectionStart !== el.selectionEnd) {
                const current = textarea.val() || '';
                textarea.val(current.slice(0, el.selectionStart) + content + current.slice(el.selectionEnd));
                return;
            }
        }

        textarea.val(content);
    }

    function setTitle(title) {
        const selectors = ['#title', 'input[name="post_title"]', '#post-title-0', '.editor-post-title__input'];
        for (const selector of selectors) {
            const field = $(selector).first();
            if (field.length) {
                field.val(title).trigger('input').trigger('change');
                return true;
            }
        }
        return false;
    }

    function getTitle() {
        const selectors = ['#title', 'input[name="post_title"]', '#post-title-0', '.editor-post-title__input'];
        for (const selector of selectors) {
            const field = $(selector).first();
            if (field.length && String(field.val()).trim()) {
                return String(field.val()).trim();
            }
        }
        return '';
    }


    function tryParseJson(value) {
        if (typeof value !== 'string') return value;
        const trimmed = value.trim();
        if (!trimmed) return value;
        try {
            return JSON.parse(trimmed);
        } catch (e) {
            return value;
        }
    }

    function normalizeResponse(response) {
        let normalized = tryParseJson(response);

        if (normalized && typeof normalized === 'object' && typeof normalized.data === 'string') {
            const parsedData = tryParseJson(normalized.data);
            if (parsedData && typeof parsedData === 'object') {
                normalized.data = parsedData;
            }
        }

        return normalized;
    }
    function normalizeError(response) {
        const normalized = normalizeResponse(response);
        if (!normalized) return 'Bilinmeyen hata.';
        if (typeof normalized === 'string') return normalized;
        if (normalized.responseJSON) return normalizeError(normalized.responseJSON);
        if (normalized.data) {
            if (typeof normalized.data === 'string') return normalized.data;
            if (typeof normalized.data.message === 'string' && normalized.data.message.trim()) return normalized.data.message;
            if (typeof normalized.data.error === 'string' && normalized.data.error.trim()) return normalized.data.error;
        }
        if (typeof normalized.message === 'string' && normalized.message.trim()) return normalized.message;
        if (typeof normalized.statusText === 'string' && normalized.statusText.trim()) return normalized.statusText;
        return 'İşlem tamamlanamadı.';
    }

    function escapeHtml(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function nl2br(value) {
        return escapeHtml(value).replace(/\n/g, '<br>');
    }

    function encodePayload(payload) {
        try {
            return encodeURIComponent(JSON.stringify(payload || {}));
        } catch (e) {
            return '';
        }
    }

    function decodePayload(value) {
        try {
            return JSON.parse(decodeURIComponent(value || ''));
        } catch (e) {
            return {};
        }
    }

    function renderResultBlock(title, body, extra = '') {
        $('#optimizer-results').html(
            '<div class="ai-result-card">' +
            '<h4>' + escapeHtml(title) + '</h4>' +
            '<div class="ai-result-body">' + body + '</div>' +
            extra +
            '</div>'
        ).show();
    }

    function buildApplyButtons(payload, mode = 'replace') {
        const safePayload = encodePayload(payload || {});
        const buttons = getApplyModes(mode).map(function(item) {
            const buttonClass = item.primary ? 'button button-primary ai-apply-result' : 'button ai-apply-result';
            return '<button type="button" class="' + buttonClass + '" data-mode="' + item.key + '" data-payload="' + safePayload + '">' + escapeHtml(item.label) + '</button>';
        }).join('');

        return '<div class="ai-result-actions" style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;">' +
            buttons +
            '<button type="button" class="button ai-copy-result" data-content="' + encodeURIComponent((payload && (payload.plain_text || payload.content || payload.summary)) || '') + '">Kopyala</button>' +
            '</div>';
    }

    function normalizePayload(response) {
        const normalized = normalizeResponse(response);
        const root = normalized && normalized.data ? normalized.data : normalized || {};
        const plainText = root.plain_text || root.plain_output || root.content || root.final_output || '';
        const editorHtml = root.editor_html || toEditorHtml(plainText);
        const previewHtml = root.preview_html || root.preview || (plainText ? toPreviewHtml(plainText) : '');
        const summary = root.summary || '';
        const mode = root.applied_mode || (summary && !plainText ? 'append' : (editorHasSelection() ? 'selection' : 'replace'));
        return {
            raw: root,
            content: plainText,
            plain_text: plainText,
            editor_html: editorHtml,
            preview_html: previewHtml,
            preview: previewHtml,
            summary: summary,
            message: root.message || '',
            explanationText: Array.isArray(root.explanation_text) ? root.explanation_text : [],
            mode: mode,
            confidence: typeof root.confidence !== 'undefined' ? root.confidence : null,
            risk: root.risk || '',
            blocks: Array.isArray(root.blocks) ? root.blocks : [],
            has_structure: !!root.has_structure
        };
    }

    function renderTransformResult(title, response) {
        const payload = normalizePayload(response);
        let extra = buildApplyButtons(payload, payload.mode);

        if (payload.summary && payload.content && payload.summary !== payload.content) {
            extra = '<div style="margin-top:10px;color:#475569;">' + nl2br(payload.summary) + '</div>' + extra;
        }

        if (payload.explanationText.length) {
            extra = extra + '<div style="margin-top:12px;padding-top:10px;border-top:1px solid #e2e8f0;color:#475569;">' +
                '<strong>Notlar:</strong><br>' + nl2br(payload.explanationText.join('\n')) + '</div>';
        }

        if (payload.confidence !== null || payload.risk) {
            let badges = '<div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;">';
            if (payload.risk) {
                badges += '<span class="button button-small" disabled>Risk: ' + escapeHtml(payload.risk) + '</span>';
            }
            if (payload.confidence !== null && payload.confidence !== '') {
                const pct = Math.round(Number(payload.confidence) * 100);
                badges += '<span class="button button-small" disabled>Confidence: %' + (isNaN(pct) ? 0 : pct) + '</span>';
            }
            badges += '</div>';
            extra = badges + extra;
        }

        renderResultBlock(title, payload.preview_html || payload.preview || toPreviewHtml(payload.content || payload.summary || ''), extra);
        return payload;
    }

    function requestTransform(transformAction, options = {}) {
        const requestData = {
            action: 'ue_ytc_transform',
            transform_action: transformAction,
            text: options.text || '',
            title: options.title || getTitle(),
            style: options.style || ($('#ai-writing-style').val() || 'standard'),
            template: options.template || ($('#ai-content-template').val() || 'article'),
            post_id: $('#post_ID').val() || 0,
            nonce: ai_writer.nonce
        };

        return $.post(ai_writer.ajax_url, requestData).then(function(response) {
            return normalizeResponse(response);
        });
    }

    $(document).on('click', '.ai-apply-result', function() {
        const payload = decodePayload($(this).data('payload') || '');
        const mode = $(this).data('mode') || 'replace';
        setEditorContent(payload, mode);
        const applyMessage = mode === 'selection'
            ? '✅ Sonuç seçili metne uygulandı.'
            : (mode === 'append' ? '✅ Sonuç editöre eklendi.' : '✅ Sonuç tüm metne uygulandı.');
        showMessage(applyMessage, 'success');
    });

    $(document).on('click', '.ai-copy-result', function() {
        const content = decodeURIComponent($(this).data('content') || '');
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(content).then(() => showMessage('✅ Sonuç kopyalandı.', 'success'));
        } else {
            showMessage('Kopyalama bu tarayıcıda desteklenmiyor.', 'warning');
        }
    });

    $('#ai-suggest-titles').on('click', function() {
        const content = getEditorText();
        const title = getTitle();

        if (!content && !title) {
            showMessage('❌ Önce editörde içerik veya başlık olmalı.', 'error');
            return;
        }

        showAILoading('Başlık önerileri alınıyor...');
        $.post(ai_writer.ajax_url, {
            action: 'suggest_titles',
            content: content,
            title: title,
            nonce: ai_writer.nonce
        }).done(function(response) {
            hideAILoading();
            const parsed = normalizeResponse(response);
            if (parsed && parsed.success && parsed.data && Array.isArray(parsed.data.titles)) {
                showTitleSuggestions(parsed.data.titles);
            } else {
                showMessage('❌ ' + normalizeError(response), 'error');
            }
        }).fail(function(xhr) {
            hideAILoading();
            showMessage('❌ ' + normalizeError(xhr), 'error');
        });
    });

    $('#ai-generate-content').on('click', function() {
        showAILoading('İçerik üretiliyor...');
        requestTransform('generate', {
            title: getTitle() || 'İçerik konusu',
            style: $('#ai-writing-style').val() || 'standard',
            template: $('#ai-content-template').val() || 'article'
        }).done(function(response) {
            hideAILoading();
            if (response && response.success) {
                const payload = renderTransformResult('Taslak Sonucu', response);
                showMessage('✅ ' + (payload.message || 'Taslak hazır.'), 'success');
            } else {
                showMessage('❌ ' + normalizeError(response), 'error');
            }
        }).fail(function(xhr) {
            hideAILoading();
            showMessage('❌ ' + normalizeError(xhr), 'error');
        });
    });

    $('#ai-summarize').on('click', function() {
        const content = getPreferredText();
        if (!content) {
            showMessage('❌ Editörde özetlenecek metin bulunamadı.', 'error');
            return;
        }

        showAILoading('İçerik özetleniyor...');
        requestTransform('summarize', { text: content }).done(function(response) {
            hideAILoading();
            if (response && response.success) {
                const payload = renderTransformResult('İçerik Özeti', response);
                showMessage('✅ ' + (payload.message || 'Özet hazır.'), 'success');
            } else {
                showMessage('❌ ' + normalizeError(response), 'error');
            }
        }).fail(function(xhr) {
            hideAILoading();
            showMessage('❌ ' + normalizeError(xhr), 'error');
        });
    });

    $('#improve-readability').on('click', function() { optimizeContent('readability'); });
    $('#optimize-seo').on('click', function() { optimizeContent('seo'); });
    $('#optimize-tone').on('click', function() { optimizeContent('tone'); });
    $('#analyze-style').on('click', function() { analyzeWritingStyle(); });

    function optimizeContent(type) {
        const content = getPreferredText();
        if (!content) {
            showMessage('❌ Editörde işlenecek metin bulunamadı.', 'error');
            return;
        }

        showAILoading('İçerik optimize ediliyor...');
        requestTransform(type, { text: content }).done(function(response) {
            hideAILoading();
            if (response && response.success) {
                const payload = renderTransformResult('Optimizasyon Sonucu', response);
                showMessage('✅ ' + (payload.message || 'İçerik optimize edildi.'), 'success');
            } else {
                showMessage('❌ ' + normalizeError(response), 'error');
            }
        }).fail(function(xhr) {
            hideAILoading();
            showMessage('❌ ' + normalizeError(xhr), 'error');
        });
    }

    function analyzeWritingStyle() {
        const content = getPreferredText();
        if (!content) {
            showMessage('❌ Editörde analiz edilecek metin bulunamadı.', 'error');
            return;
        }

        showAILoading('Yazım stili analiz ediliyor...');
        $.post(ai_writer.ajax_url, {
            action: 'analyze_writing_style',
            content: content,
            nonce: ai_writer.nonce
        }).done(function(response) {
            hideAILoading();
            const parsed = normalizeResponse(response);
            if (parsed && parsed.success && parsed.data && parsed.data.analysis) {
                renderResultBlock('Yazım Stili Analizi', nl2br(parsed.data.analysis));
                showMessage('✅ Stil analizi hazır.', 'success');
            } else {
                showMessage('❌ ' + normalizeError(response), 'error');
            }
        }).fail(function(xhr) {
            hideAILoading();
            showMessage('❌ ' + normalizeError(xhr), 'error');
        });
    }

    function showTitleSuggestions(titles) {
        let html = '<div class="title-suggestions"><h4>💡 Başlık Önerileri:</h4><ul style="margin:0;padding-left:18px;">';
        titles.forEach((title) => {
            const safeTitle = escapeHtml(title);
            html += `<li style="margin-bottom:8px;"><button type="button" class="button title-suggestion-btn" data-title="${encodeURIComponent(title)}">${safeTitle}</button></li>`;
        });
        html += '</ul></div>';
        $('#optimizer-results').html(html).show();
    }

    $(document).on('click', '.title-suggestion-btn', function() {
        const selectedTitle = decodeURIComponent($(this).data('title') || '');
        if (setTitle(selectedTitle)) {
            showMessage('✅ Başlık alana uygulandı.', 'success');
        } else {
            showMessage('❌ Başlık alanı bulunamadı.', 'error');
        }
    });

    function showAILoading(message) {
        $('#ai-progress .ai-progress-text').text(message);
        $('#ai-progress').show();
    }

    function hideAILoading() {
        $('#ai-progress').hide();
    }

    function showMessage(message, type = 'info') {
        const colors = {
            success: '#16a34a',
            error: '#dc2626',
            info: '#2563eb',
            warning: '#d97706'
        };

        $('.cosmic-message').remove();
        $('<div>')
            .addClass('cosmic-message')
            .css({
                position: 'fixed', top: '20px', right: '20px', padding: '14px 18px',
                background: colors[type] || colors.info, color: '#fff', borderRadius: '8px',
                zIndex: '999999', boxShadow: '0 10px 30px rgba(0,0,0,.18)', fontSize: '13px', fontWeight: '600'
            })
            .text(message)
            .appendTo('body')
            .delay(2500).fadeOut(400, function() { $(this).remove(); });
    }
});
