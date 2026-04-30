/**
 * Cosmic Gallery JS v6.1 - NO FLICKER
 * Sadece lightbox ve interaktif özellikler
 * Layout fix'i tamamen CSS'de
 */

(function($) {
    'use strict';
    
    $(document).ready(function() {
        initLightboxSystem();
    });
    
    function initLightboxSystem() {
        // Lightbox HTML yoksa oluştur
        if ($('#cosmic-lightbox').length === 0) {
            $('body').append(`
                <div id="cosmic-lightbox">
                    <img id="cosmic-lightbox-img">
                    <div id="cosmic-lightbox-caption"></div>
                    <button class="lightbox-close">&times;</button>
                    <button class="lightbox-prev">❮</button>
                    <button class="lightbox-next">❯</button>
                </div>
            `);
            
            var $lb = $('#cosmic-lightbox');
            
            // Kapatma
            $lb.on('click', function(e) {
                if ($(e.target).is($lb) || $(e.target).hasClass('lightbox-close')) {
                    $lb.hide().removeClass('active');
                    $('body').css('overflow', '');
                }
            });
            
            // Önceki
            $lb.find('.lightbox-prev').on('click', function(e) {
                e.stopPropagation();
                var idx = window.cosmicCurrentIndex || 0;
                idx--;
                if (idx < 0) idx = (window.cosmicImages || []).length - 1;
                if (window.cosmicImages && window.cosmicImages[idx]) {
                    updateLightboxImage(idx);
                }
            });
            
            // Sonraki
            $lb.find('.lightbox-next').on('click', function(e) {
                e.stopPropagation();
                var idx = window.cosmicCurrentIndex || 0;
                idx++;
                if (idx >= (window.cosmicImages || []).length) idx = 0;
                if (window.cosmicImages && window.cosmicImages[idx]) {
                    updateLightboxImage(idx);
                }
            });
        }
    }
    
    function updateLightboxImage(index) {
        var img = window.cosmicImages[index];
        if (img) {
            $('#cosmic-lightbox-img').attr('src', img.url);
            $('#cosmic-lightbox-caption').text(img.caption || '');
            window.cosmicCurrentIndex = index;
        }
    }
    
    // Global lightbox fonksiyonu - SADECE BURADA
    window.cosmicOpenLightbox = function(element) {
        var $img = $(element);
        var currentUrl = $img.data('full') || $img.attr('src');
        var currentCaption = $img.data('caption') || '';
        var currentIndex = parseInt($img.data('index')) || 0;
        
        // Tüm görselleri topla
        window.cosmicImages = [];
        $('.cosmic-gallery-img').each(function(idx) {
            var $this = $(this);
            window.cosmicImages.push({
                url: $this.data('full') || $this.attr('src'),
                caption: $this.data('caption') || '',
                index: idx
            });
        });
        
        window.cosmicCurrentIndex = currentIndex;
        
        $('#cosmic-lightbox-img').attr('src', currentUrl);
        $('#cosmic-lightbox-caption').text(currentCaption);
        $('#cosmic-lightbox').show().addClass('active');
        $('body').css('overflow', 'hidden');
    };
    
    // Klavye eventleri
    $(document).on('keydown', function(e) {
        var $lb = $('#cosmic-lightbox');
        if (!$lb.hasClass('active')) return;
        
        if (e.key === 'Escape') {
            $lb.hide().removeClass('active');
            $('body').css('overflow', '');
        } else if (e.key === 'ArrowLeft') {
            $lb.find('.lightbox-prev').click();
        } else if (e.key === 'ArrowRight') {
            $lb.find('.lightbox-next').click();
        }
    });
    
})(jQuery);