/**
 * 🚀 COSMIC EDITOR - TANRISAL JAVASCRIPT
 * Gerçek zamanlı SEO analiz ve akıllı şablonlar
 */

// ÖNCE kontrol et - eğer zaten tanımlıysa tekrar tanımlama
if (typeof window.CosmicEditor === 'undefined') {

class CosmicEditor {
    
    constructor() {
        this.init();
    }
    
    init() {
        this.bindEvents();
        this.startRealtimeAnalysis();
    }
    
    bindEvents() {
        // Şablon butonlarına tıklama
        jQuery(document).on('click', '.template-btn', (e) => {
            this.loadTemplate(e.target.dataset.template);
        });
        
        // Medya optimize butonu
        jQuery('#get-media-suggestions').on('click', () => {
            this.suggestMediaOptimization();
        });
        
        // İçerik analiz butonu
        jQuery('#analyze-content').on('click', () => {
            this.analyzeContentForSuggestions();
        });
        
        // Görsel öneriler butonu
        jQuery('#suggest-images').on('click', () => {
            this.smartImageSuggestions();
        });
        
        // SEO analiz butonu - DÜZELTİLDİ
        jQuery('#run-seo-analysis').on('click', () => {
            this.runSEOAnalysis();
        });
        
        // İçerik değişikliklerini dinle
        jQuery('#content').on('input change', () => {
            this.analyzeContent();
        });
        
        // Başlık değişikliklerini dinle
        jQuery('#title').on('input change', () => {
            this.analyzeContent();
        });
    }
    
    startRealtimeAnalysis() {
        // Sayfa yüklendiğinde ilk analiz
        setTimeout(() => {
            this.analyzeContent();
        }, 1000);
        
        // Her 5 saniyede bir analiz
        setInterval(() => {
            this.analyzeContent();
        }, 5000);
    }
    
    // 🆕 MANUEL SEO ANALİZ FONKSİYONU - DÜZELTİLDİ
    runSEOAnalysis() {
        const content = jQuery('#content').val();
        const title = jQuery('#title').val() || 'Başlıksız İçerik'; // ✅ TITLE EKLENDİ
        
        console.log("🚀 SEO Analiz Başlatılıyor:", { 
            contentLength: content?.length, 
            title: title 
        });

        if (!content || content.length < 10) {
            this.showMessage('❌ SEO analiz için içerik gerekli', 'error');
            return;
        }

        this.showMessage('🔍 SEO analiz ediliyor...', 'info');

        jQuery.ajax({
            url: cosmic_editor.ajax_url,
            type: 'POST',
            data: {
                action: 'cosmic_analyze_seo',
                content: content,
                title: title, // ✅ TITLE PARAMETRESİ EKLENDİ
                nonce: cosmic_editor.nonce
            },
            success: (response) => {
                console.log("✅ SEO Analiz Sonucu:", response);
                if (response.success) {
                    this.updateSEOPanel(response.data);
                    this.showMessage('✅ SEO analiz tamamlandı!', 'success');
                } else {
                    this.showMessage('❌ SEO analiz hatası: ' + response.data, 'error');
                }
            },
            error: (xhr, status, error) => {
                console.error('SEO analiz hatası:', error);
                this.showMessage('❌ SEO analiz bağlantı hatası', 'error');
            }
        });
    }
    
    analyzeContent() {
        const content = jQuery('#content').val();
        const title = jQuery('#title').val() || 'Başlıksız İçerik'; // ✅ TITLE EKLENDİ
        
        // Eğer içerik yoksa veya çok kısaysa analiz etme
        if (!content || content.length < 10) {
            return;
        }
        
        jQuery.ajax({
            url: cosmic_editor.ajax_url,
            type: 'POST',
            data: {
                action: 'cosmic_analyze_seo',
                content: content,
                title: title, // ✅ TITLE PARAMETRESİ EKLENDİ
                nonce: cosmic_editor.nonce
            },
            success: (response) => {
                if (response.success) {
                    this.updateSEOPanel(response.data);
                }
            },
            error: (xhr, status, error) => {
                console.error('SEO analiz hatası:', error);
            }
        });
    }
    
    updateSEOPanel(data) {
        console.log("📊 SEO Panel Güncelleniyor:", data);
        
        // SEO skorunu güncelle
        if (data.score !== undefined) {
            jQuery('.score').text(data.score);
            jQuery('.score-circle').css('background', 
                `conic-gradient(#4CAF50 ${data.score}%, #ddd ${data.score}%)`);
        }
        
        // İstatistikleri güncelle
        if (data.word_count !== undefined) {
            jQuery('#word-count').text(data.word_count);
        }
        
        if (data.reading_time !== undefined) {
            jQuery('#reading-time').text(data.reading_time + 'dk');
        }
        
        if (data.keyword_density !== undefined) {
            jQuery('#keyword-density').text(data.keyword_density + '%');
        }
        
        // Önerileri güncelle
        const suggestionsList = jQuery('#seo-suggestions-list');
        suggestionsList.empty();
        
        if (data.suggestions && data.suggestions.length > 0) {
            data.suggestions.forEach(suggestion => {
                suggestionsList.append(`<li>${suggestion}</li>`);
            });
        } else {
            suggestionsList.append('<li>✅ Mükemmel! SEO optimizasyonu tamam.</li>');
        }
    }
    
    // İçerik analizi için özel fonksiyon
    analyzeContentForSuggestions() {
        const content = jQuery('#content').val();
        const title = jQuery('#title').val();
        
        if (!content && !title) {
            this.showMessage('❌ Analiz için içerik gerekli', 'error');
            return;
        }
        
        this.showMessage('🔍 İçerik analiz ediliyor...', 'info');
        
        setTimeout(() => {
            const analysis = [];
            const wordCount = content ? content.split(/\s+/).length : 0;
            
            analysis.push(`📊 Kelime Sayısı: ${wordCount}`);
            
            if (wordCount < 300) {
                analysis.push('💡 İçeriği 300+ kelimeye çıkarın');
            } else {
                analysis.push('✅ İdeal içerik uzunluğu');
            }
            
            if (title && title.length > 50) {
                analysis.push('💡 Başlık 60 karakteri geçmemeli');
            } else {
                analysis.push('✅ Optimize başlık uzunluğu');
            }
            
            // Başlık analizi
            const hasH2 = content.includes('<h2');
            if (!hasH2) {
                analysis.push('📝 H2 başlıkları ekleyin');
            }
            
            // Görsel analizi
            const imageCount = (content.match(/<img/g) || []).length;
            analysis.push(`🖼️ Görsel Sayısı: ${imageCount}`);
            
            const analysisHTML = analysis.map(item => 
                `<div style="margin-bottom: 3px; font-size: 12px;">${item}</div>`
            ).join('');
            
            // Eğer content-analysis elementi yoksa oluştur
            if (jQuery('#content-analysis').length === 0) {
                jQuery('#cosmic-seo-panel').append(`
                    <div id="content-analysis" style="margin-top: 15px; padding: 10px; background: #f8f9fa; border-radius: 5px;">
                        ${analysisHTML}
                    </div>
                `);
            } else {
                jQuery('#content-analysis').html(analysisHTML);
            }
            
            this.showMessage('✅ İçerik analizi tamamlandı!', 'success');
        }, 1200);
    }
    
    // Akıllı görsel önerileri
    smartImageSuggestions() {
        const title = jQuery('#title').val();
        const content = jQuery('#content').val();
        
        if (!title && !content) {
            this.showMessage('❌ Önce başlık veya içerik giriniz', 'error');
            return;
        }
        
        this.showMessage('🤖 Görsel temaları analiz ediliyor...', 'info');
        
        // Anahtar kelimeleri çıkar
        const text = title + ' ' + content;
        const keywords = this.extractKeywords(text).slice(0, 4);
        
        setTimeout(() => {
            const themes = [
                `"${keywords[0]}" temalı profesyonel fotoğraf`,
                `"${keywords[1]}" odaklı infografik`,
                `"${title.substring(0, 25)}" başlıklı kapak`,
                `Renk uyumlu ${keywords[2]} temalı tasarım`,
                `Modern ${keywords[3]} konsepti`
            ];
            
            const themesHTML = themes.map(theme => 
                `<li>${theme}</li>`
            ).join('');
            
            jQuery('#image-themes-list').html(themesHTML);
            jQuery('#suggestions-result').show();
            
            this.showMessage('✅ Görsel önerileri hazır!', 'success');
        }, 1500);
    }
    
    // Anahtar kelime çıkarımı
    extractKeywords(text) {
        if (!text) return ['içerik', 'başlık', 'tasarım', 'profesyonel'];
        
        const cleanText = text.replace(/<[^>]*>/g, '').toLowerCase();
        const words = cleanText.split(/\s+/);
        const commonWords = ['bir', 've', 'ile', 'için', 'bu', 'şu', 'olarak', 'ama', 'fakat', 'ancak', 'çünkü'];
        
        const wordFreq = {};
        words.forEach(word => {
            if (word.length > 3 && !commonWords.includes(word)) {
                wordFreq[word] = (wordFreq[word] || 0) + 1;
            }
        });
        
        // En sık kullanılan kelimeleri döndür
        return Object.keys(wordFreq)
            .sort((a, b) => wordFreq[b] - wordFreq[a])
            .slice(0, 5);
    }
    
    // Medya optimizasyon önerileri
    suggestMediaOptimization() {
        const content = jQuery('#content').val();
        const images = jQuery('#content').val().match(/<img/g) || [];
        
        this.showMessage('📸 Medya analiz ediliyor...', 'info');
        
        setTimeout(() => {
            const suggestions = [];
            
            if (images.length === 0) {
                suggestions.push('❌ İçerikte görsel bulunamadı');
                suggestions.push('💡 Konuyla ilgili en az 1 görsel ekleyin');
            } else {
                suggestions.push(`✅ ${images.length} görsel tespit edildi`);
                suggestions.push('💡 Görsellerin alt textlerini optimize edin');
                suggestions.push('💡 Görsel boyutlarını kontrol edin');
            }
            
            suggestions.push('🎯 Ön görsel için 1200x630 piksel önerilir');
            suggestions.push('⚡ Görsel sıkıştırma için WebP formatı');
            
            const suggestionsHTML = suggestions.map(suggestion => 
                `<div style="margin-bottom: 5px; font-size: 12px;">${suggestion}</div>`
            ).join('');
            
            jQuery('#media-ai-result').html(suggestionsHTML).show();
            
            this.showMessage('✅ Medya analizi tamamlandı!', 'success');
        }, 1000);
    }
    
    loadTemplate(templateType) {
        const templates = {
            news: {
                title: "📰 Manşet Haber Başlığı",
                content: `<h2>Önemli Gelişme: Ana Başlık</h2>
<p><strong>Özet:</strong> Haberin kısa özeti buraya gelir. Okuyucuya temel bilgileri verir.</p>

<h3>Detaylı Bilgiler</h3>
<p>Haberin detaylı açıklaması bu bölümde yer alır. Olayın nasıl geliştiği, etkileri ve sonuçları anlatılır.</p>

<h3>Uzman Görüşleri</h3>
<p>Konuyla ilgili uzmanların görüşlerine yer verilir. Bu bölüm habere derinlik katar.</p>

<h3>Sonuç ve Etkileri</h3>
<p>Haberin olası sonuçları ve etkileri burada değerlendirilir.</p>`
            },
            blog: {
                title: "✍️ İlham Verici Blog Yazısı",
                content: `<h2>Merak Uyandıran Blog Başlığı</h2>
<p><em>Giriş:</em> Okuyucuyu içine çekecek güçlü bir giriş paragrafı. Sorunu veya konuyu tanımlayın.</p>

<h3>Ana Konuya Giriş</h3>
<p>Bu bölümde asıl konuya geçiş yapın. Temel kavramları açıklayın.</p>

<h3>Pratik İpuçları</h3>
<ul>
<li>İpucu 1: Kısa ve net açıklama</li>
<li>İpucu 2: Uygulanabilir öneri</li>
<li>İpucu 3: Somut örnek</li>
</ul>

<h3>Sonuç ve Çağrı</h3>
<p>Yazıyı özetleyin ve okuyucuya bir çağrıda bulunun. Yorum bırakmalarını veya paylaşmalarını isteyin.</p>`
            },
            product: {
                title: "🛍️ Ürün İncelemesi: [Ürün Adı]",
                content: `<h2>[Ürün Adı] - Detaylı İnceleme</h2>
<p><strong>Genel Bakış:</strong> Ürünün kısa tanıtımı ve temel özellikleri.</p>

<h3>📦 Teknik Özellikler</h3>
<ul>
<li>Özellik 1: Detay</li>
<li>Özellik 2: Detay</li>
<li>Özellik 3: Detay</li>
</ul>

<h3>👍 Avantajları</h3>
<p>Ürünün güçlü yönleri ve kullanıcıya sağladığı faydalar.</p>

<h3>👎 Dezavantajları</h3>
<p>Ürünün zayıf yönleri ve geliştirilmesi gereken noktalar.</p>

<h3>💡 Kullanıcı Deneyimi</h3>
<p>Gerçek kullanım senaryoları ve performans değerlendirmesi.</p>

<h3>🎯 Son Karar</h3>
<p>Kimler almalı, kimler almamalı? Net bir öneri.</p>`
            },
            review: {
                title: "⭐ Ürün Değerlendirmesi: [Ürün Adı]",
                content: `<h2>[Ürün Adı] - Detaylı Değerlendirme</h2>
<p><strong>Genel İzlenim:</strong> Üründen genel beklentiler ve ilk izlenimler.</p>

<h3>🎯 Kullanım Amacı</h3>
<p>Ürünün hangi ihtiyaçlara cevap verdiği ve hedef kitle.</p>

<h3>✨ Olumlu Yönler</h3>
<ul>
<li>Avantaj 1: Açıklama</li>
<li>Avantaj 2: Açıklama</li>
<li>Avantaj 3: Açıklama</li>
</ul>

<h3>⚡ Geliştirilebilir Yönler</h3>
<ul>
<li>Eksik 1: Açıklama</li>
<li>Eksik 2: Açıklama</li>
</ul>

<h3>💎 Sonuç</h3>
<p>Genel değerlendirme ve kullanıcıya öneriler.</p>`
            },
            listicle: {
                title: "📊 Liste: [Konu Başlığı]",
                content: `<h2>[Konu Başlığı] - En İyi 5 Öneri</h2>
<p><strong>Giriş:</strong> Listenin amacı ve neden önemli olduğu.</p>

<h3>1. Birinci Madde</h3>
<p>Detaylı açıklama ve gerekçeler.</p>

<h3>2. İkinci Madde</h3>
<p>Detaylı açıklama ve gerekçeler.</p>

<h3>3. Üçüncü Madde</h3>
<p>Detaylı açıklama ve gerekçeler.</p>

<h3>4. Dördüncü Madde</h3>
<p>Detaylı açıklama ve gerekçeler.</p>

<h3>5. Beşinci Madde</h3>
<p>Detaylı açıklama ve gerekçeler.</p>

<h3>🎯 Sonuç</h3>
<p>Listeden çıkarılacak genel mesaj ve tavsiyeler.</p>`
            }
        };
        
        const template = templates[templateType];
        if (template) {
            // 🎯 WORDPRESS BAŞLIK ALANLARINI GÜNCELLE
            const titleSelectors = [
                '#title', 
                'input[name="post_title"]', 
                '#post-title-0',
                '.editor-post-title__input'
            ];
            
            let titleUpdated = false;
            titleSelectors.forEach(selector => {
                const titleField = jQuery(selector);
                if (titleField.length && !titleUpdated) {
                    titleField.val(template.title);
                    titleField.trigger('change');
                    titleField.trigger('input');
                    titleUpdated = true;
                }
            });
            
            // 🎯 İÇERİK YÜKLE
            if (typeof tinymce !== 'undefined') {
                const editor = tinymce.get('content');
                if (editor) {
                    editor.setContent(template.content);
                } else {
                    // TinyMCE henüz hazır değilse, event dinle
                    jQuery(document).on('tinymce-editor-init', () => {
                        const editor = tinymce.get('content');
                        if (editor) {
                            editor.setContent(template.content);
                        }
                    });
                    jQuery('#content').val(template.content);
                }
            } else {
                jQuery('#content').val(template.content);
            }
            
            // 🎯 DEĞİŞİKLİKLERİ TETİKLE
            jQuery('#content').trigger('input');
            jQuery('#content').trigger('change');
            
            // 🎯 FOCUS TITLE ALANINA
            setTimeout(() => {
                const titleField = jQuery('#title, input[name="post_title"]').first();
                if (titleField.length) {
                    titleField.focus();
                }
            }, 100);
            
            this.showMessage(`🎯 "${templateType}" şablonu yüklendi! Başlık ve içerik hazır.`, 'success');
        }
    }
    
    showMessage(message, type = 'info') {
        const colors = {
            success: '#4CAF50',
            error: '#f44336',
            info: '#2196F3',
            warning: '#ff9800'
        };
        
        // Önceki mesajları temizle
        jQuery('.cosmic-message').remove();
        
        const messageDiv = jQuery('<div>')
            .addClass('cosmic-message')
            .css({
                'position': 'fixed',
                'top': '20px',
                'right': '20px',
                'padding': '15px 20px',
                'background': colors[type],
                'color': 'white',
                'borderRadius': '5px',
                'zIndex': '999999',
                'boxShadow': '0 5px 15px rgba(0,0,0,0.3)',
                'fontSize': '14px',
                'fontWeight': 'bold'
            })
            .text(message)
            .appendTo('body');
        
        setTimeout(() => {
            messageDiv.fadeOut(500, () => messageDiv.remove());
        }, 3000);
    }
}

// Global scope'a tanımla
window.CosmicEditor = CosmicEditor;

} // END if typeof check

// 🚀 COSMIC EDITOR'Ü BAŞLAT - GÜVENLİ BAŞLATMA
jQuery(document).ready(() => {
    // cosmic_editor objesi tanımlı mı kontrol et
    if (typeof cosmic_editor !== 'undefined') {
        // Eğer instance zaten yoksa oluştur
        if (typeof window.cosmicEditorInstance === 'undefined') {
            window.cosmicEditorInstance = new CosmicEditor();
            console.log('🚀 Cosmic Editor başlatıldı');
        } else {
            console.log('🚀 Cosmic Editor zaten çalışıyor');
        }
    } else {
        console.warn('Cosmic Editor: cosmic_editor objesi tanımlı değil');
        
        // Yine de başlatmayı dene
        if (typeof window.cosmicEditorInstance === 'undefined') {
            window.cosmicEditorInstance = new CosmicEditor();
            console.log('🚀 Cosmic Editor fallback başlatıldı');
        }
    }
});