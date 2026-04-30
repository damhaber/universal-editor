/**
 * 🔍 SEO Analyzer - Content analysis and optimization
 * AI-writer.js yapısıyla birebir aynı formatta
 */
jQuery(document).ready(function($) {
    console.log('🔍 SEO Analyzer yüklendi!');

    let seoDebounceTimer = null;
    let currentSeoScore = 0;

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

    function escapeHtml(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function showSEOLoading() {
        $('.ue-seo-loading').fadeIn(200);
    }

    function hideSEOLoading() {
        $('.ue-seo-loading').fadeOut(200);
    }

    function updateSEOScoreCircle(score) {
        const circumference = 283;
        const offset = circumference - (score / 100) * circumference;
        $('.ue-seo-score-value').css('stroke-dashoffset', offset);
        $('.ue-seo-score-number').text(score);
        
        // Renk değişimi
        let color = '#ff4444';
        if (score >= 70) color = '#4caf50';
        else if (score >= 50) color = '#ff9800';
        $('.ue-seo-score-value').css('stroke', color);
    }

    function updateSEOPanel(data) {
        if (!data) return;

        // Skor
        currentSeoScore = data.score || 0;
        updateSEOScoreCircle(currentSeoScore);

        // Kelime sayısı
        $('#ue-word-count').text(data.word_count || 0);
        
        // Okuma süresi
        $('#ue-reading-time').text((data.reading_time || 1) + ' dk');
        
        // Okunabilirlik skoru (basit hesaplama)
        let readability = 'İyi';
        if (data.word_count < 300) readability = 'Geliştirilmeli';
        else if (data.word_count < 600) readability = 'Orta';
        $('#ue-readability').text(readability);

        // Başlık analizi
        if (data.title_analysis) {
            const titleHtml = `<span class="check-${data.title_analysis.status}">${escapeHtml(data.title_analysis.message)}</span>`;
            $('#ue-title-analysis').html(titleHtml);
        }

        // H1 analizi
        if (data.h1_analysis) {
            const h1Html = `<span class="check-${data.h1_analysis.status}">${escapeHtml(data.h1_analysis.message)}</span>`;
            $('#ue-h1-analysis').html(h1Html);
        }

        // Alt başlıklar analizi
        if (data.headings_analysis) {
            const headingsHtml = `<span class="check-${data.headings_analysis.status}">${escapeHtml(data.headings_analysis.message)}</span>`;
            $('#ue-headings-analysis').html(headingsHtml);
        }

        // Görsel analizi
        if (data.images_analysis) {
            const imagesHtml = `<span class="check-${data.images_analysis.status}">${escapeHtml(data.images_analysis.message)}</span>`;
            $('#ue-images-analysis').html(imagesHtml);
        }

        // Bağlantı analizi
        if (data.links_analysis) {
            const linksHtml = `<span class="check-${data.links_analysis.status}">${escapeHtml(data.links_analysis.message)}</span>`;
            $('#ue-links-analysis').html(linksHtml);
        }

        // Öneriler listesi
        if (data.suggestions && data.suggestions.length) {
            let suggestionsHtml = '';
            data.suggestions.forEach(function(suggestion) {
                let icon = '⚠️';
                if (suggestion.includes('✅')) icon = '✅';
                else if (suggestion.includes('🌟')) icon = '🌟';
                else if (suggestion.includes('📝')) icon = '📝';
                else if (suggestion.includes('🏷️')) icon = '🏷️';
                else if (suggestion.includes('📑')) icon = '📑';
                else if (suggestion.includes('🖼️')) icon = '🖼️';
                else if (suggestion.includes('✍️')) icon = '✍️';
                else if (suggestion.includes('🔗')) icon = '🔗';
                
                suggestionsHtml += `<li>${icon} ${escapeHtml(suggestion)}</li>`;
            });
            $('#ue-suggestions-list').html(suggestionsHtml);
        }
    }

    function runSEOAnalysis() {
        const content = getEditorHtml();
        const title = getTitle();
        
        if (!content && !title) {
            console.log('⏸️ SEO analiz için içerik yok');
            return;
        }

        showSEOLoading();

        $.ajax({
            url: ue_seo_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'ue_seo_analyze',
                content: content,
                title: title,
                nonce: ue_seo_ajax.nonce
            },
            success: function(response) {
                hideSEOLoading();
                if (response && response.success && response.data) {
                    updateSEOPanel(response.data);
                    console.log('✅ SEO analiz tamamlandı, skor:', response.data.score);
                } else {
                    console.error('❌ SEO analiz hatası:', response);
                    showMessage(ue_seo_ajax.strings.error, 'error');
                }
            },
            error: function(xhr, status, error) {
                hideSEOLoading();
                console.error('❌ SEO analiz AJAX hatası:', error);
                showMessage(ue_seo_ajax.strings.error, 'error');
            }
        });
    }

    function autoAnalyze() {
        if (seoDebounceTimer) {
            clearTimeout(seoDebounceTimer);
        }
        seoDebounceTimer = setTimeout(function() {
            runSEOAnalysis();
        }, 800);
    }

    function showMessage(message, type = 'info') {
        const colors = {
            success: '#16a34a',
            error: '#dc2626',
            info: '#667eea',
            warning: '#d97706'
        };

        $('.ue-seo-message').remove();
        $('<div>')
            .addClass('ue-seo-message')
            .css({
                position: 'fixed', bottom: '20px', right: '20px', padding: '12px 18px',
                background: colors[type] || colors.info, color: '#fff', borderRadius: '8px',
                zIndex: '999999', boxShadow: '0 4px 12px rgba(0,0,0,.15)', fontSize: '13px', fontWeight: '500'
            })
            .text(message)
            .appendTo('body')
            .delay(3000).fadeOut(400, function() { $(this).remove(); });
    }

    // SEO Analiz butonu
    $('.ue-seo-analyze-btn').on('click', function() {
        runSEOAnalysis();
    });

    // Otomatik analiz - TinyMCE değişiklikleri
    const editor = getTinyEditor();
    if (editor) {
        editor.on('keyup change', function() {
            autoAnalyze();
        });
    }

    // Textarea değişiklikleri
    $('#content').on('input propertychange', function() {
        autoAnalyze();
    });

    // Başlık değişiklikleri
    $(document).on('input change', '#title, input[name="post_title"], #post-title-0, .editor-post-title__input', function() {
        autoAnalyze();
    });

    // Sayfa yüklendiğinde otomatik analiz
    setTimeout(function() {
        runSEOAnalysis();
    }, 1000);

    // Ana sayfada mutation observer ile izleme
    const titleObserver = new MutationObserver(function() {
        autoAnalyze();
    });
    
    const titleInputs = document.querySelectorAll('#title, input[name="post_title"], #post-title-0, .editor-post-title__input');
    titleInputs.forEach(function(input) {
        if (input) {
            titleObserver.observe(input, { attributes: true, childList: true, subtree: true });
        }
    });
});