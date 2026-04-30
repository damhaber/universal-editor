<?php
/**
 * Album Gallery Module - BİRLEŞTİRİLMİŞ TEK DOSYA
 * admin-ui.php artık GEREK YOK
 */

if (!defined('ABSPATH')) exit;

class Cosmic_Album_Gallery {
    
    private static $instance = null;
    private $api_key = '';
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->api_key = get_option('cosmic_deepseek_api_key', '');
        
        add_action('init', [$this, 'register_post_type']);
        add_action('init', [$this, 'register_taxonomies']);
        
        add_shortcode('cosmic_album', [$this, 'render_album_shortcode']);
        add_shortcode('cosmic_gallery', [$this, 'render_gallery_shortcode']);
        
        add_action('wp_ajax_cosmic_save_album', [$this, 'ajax_save_album']);
        add_action('wp_ajax_cosmic_get_album_images', [$this, 'ajax_get_album_images']);
        add_action('wp_ajax_cosmic_reorder_images', [$this, 'ajax_reorder_images']);
        add_action('wp_ajax_cosmic_ai_caption', [$this, 'ajax_ai_caption']);
        
        // Tüm CSS/JS inline
        add_action('wp_head', [$this, 'inline_css'], 1);
        add_action('wp_footer', [$this, 'inline_js'], 1);
        add_action('admin_head', [$this, 'inline_css'], 1);
        add_action('admin_footer', [$this, 'inline_js'], 1);
    }
    
    // ========== ADMIN UI - DIREKT İÇİNDE (template dosyası YOK) ==========
    public function render_universal_editor_ui($post) {
        if (!is_object($post) || !isset($post->post_type) || $post->post_type !== 'post') return;
        
        $post_id = $post->ID;
        $connected_album_id = get_post_meta($post_id, '_cosmic_connected_album', true);
        
        $albums = get_posts([
            'post_type' => 'cosmic_album',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC'
        ]);
        
        $album_images = [];
        if ($connected_album_id) {
            $album_images = get_post_meta($connected_album_id, '_cosmic_gallery_images', true);
            if (!is_array($album_images)) $album_images = [];
        }
        
        $categories = get_terms([
            'taxonomy' => 'album_category',
            'hide_empty' => false
        ]);
        
        // ========== ADMIN UI HTML ==========
        ?>
        <div id="cosmic-album-panel" style="margin: 20px 0 30px; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px;">
            <input type="hidden" id="cosmic-current-album-id" value="<?php echo esc_attr($connected_album_id); ?>">
            <input type="hidden" id="cosmic-post-id" value="<?php echo esc_attr($post_id); ?>">
            
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #667eea;">
                <h3 style="margin: 0;">📸 Albüm Galerisi</h3>
                <button type="button" id="cosmic-new-album-btn" class="button button-primary" style="background: #10b981;">➕ Yeni Albüm</button>
            </div>
            
            <!-- Albüm Seç -->
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600;">🎯 Albüm Seç</label>
                <select id="cosmic-album-select" style="width: 100%; max-width: 350px; padding: 8px 12px;">
                    <option value="">-- Albüm Seçin --</option>
                    <?php foreach ($albums as $album): 
                        $selected = ($connected_album_id == $album->ID) ? 'selected' : '';
                    ?>
                        <option value="<?php echo $album->ID; ?>" <?php echo $selected; ?>>
                            <?php echo esc_html($album->post_title); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Galeri Ayarları -->
            <div id="cosmic-gallery-settings" style="background: #f8fafc; border-radius: 10px; padding: 15px; margin-bottom: 20px; <?php echo $connected_album_id ? '' : 'display: none;'; ?>">
                <h4 style="margin: 0 0 12px 0;">⚙️ Galeri Ayarları</h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px;">
                    <div>
                        <label style="font-size: 12px;">📐 Galeri Tipi</label>
                        <select id="cosmic-gallery-layout" style="width:100%; padding: 6px;">
                            <option value="grid">Grid</option>
                            <option value="masonry">Masonry</option>
                            <option value="polaroid">Polaroid</option>
                            <option value="circle">Circle</option>
                            <option value="slider">Slider</option>
                            <option value="carousel">Carousel</option>
                        </select>
                    </div>
                    <div>
                        <label style="font-size: 12px;">📏 Sütun</label>
                        <select id="cosmic-gallery-columns" style="width:100%; padding: 6px;">
                            <option value="2">2</option>
                            <option value="3" selected>3</option>
                            <option value="4">4</option>
                        </select>
                    </div>
                    <div>
                        <label style="font-size: 12px;">✨ Hover</label>
                        <select id="cosmic-hover-effect" style="width:100%; padding: 6px;">
                            <option value="zoom">Zoom</option>
                            <option value="fade">Fade</option>
                            <option value="none">Yok</option>
                        </select>
                    </div>
                </div>
                <div style="margin-top: 12px;">
                    <label><input type="checkbox" id="cosmic-show-caption" checked> Altyazıları Göster</label>
                    <label style="margin-left: 15px;"><input type="checkbox" id="cosmic-lightbox" checked> Lightbox Aç</label>
                </div>
                <div style="margin-top: 15px;">
                    <button type="button" id="cosmic-update-shortcode" class="button button-primary" style="background: #8b5cf6;">🔄 Shortcode'u Güncelle</button>
                </div>
            </div>
            
            <!-- Yeni Albüm Formu -->
            <div id="cosmic-new-album-form" style="display: none; background: #f8fafc; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                <h4 style="margin: 0 0 15px 0;">📝 Yeni Albüm</h4>
                <div style="display: flex; gap: 15px;">
                    <input type="text" id="cosmic-album-title" placeholder="Albüm Adı" style="flex:2; padding: 10px;">
                    <select id="cosmic-album-category" style="padding: 10px;">
                        <option value="">Kategori Seç</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo esc_attr($cat->term_id); ?>"><?php echo esc_html($cat->name); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" id="cosmic-create-album" class="button button-primary">Oluştur</button>
                    <button type="button" id="cosmic-cancel-album" class="button">İptal</button>
                </div>
            </div>
            
            <!-- Görseller -->
            <div id="cosmic-images-section" style="<?php echo $connected_album_id ? '' : 'display: none;'; ?>">
                <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                    <h4 style="margin:0;">🖼️ Görseller (<span id="cosmic-image-count"><?php echo count($album_images); ?></span>)</h4>
                    <div>
                        <button type="button" id="cosmic-add-images" class="button">+ Resim Ekle</button>
                        <button type="button" id="cosmic-save-order" class="button" style="background:#667eea; color:white;">💾 Sıralama Kaydet</button>
                        <button type="button" id="cosmic-save-album" class="button button-primary" style="background:#10b981;">💾 Albümü Kaydet</button>
                    </div>
                </div>
                <div id="cosmic-images-sortable" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px;">
                    <?php foreach ($album_images as $index => $img): ?>
                        <div class="cosmic-image-card" data-id="<?php echo esc_attr($img['id']); ?>" data-index="<?php echo $index; ?>" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:10px; position:relative;">
                            <span class="remove-img" data-id="<?php echo esc_attr($img['id']); ?>" style="position:absolute; top:5px; right:5px; background:#ef4444; color:white; border-radius:50%; width:24px; height:24px; text-align:center; cursor:pointer;">&times;</span>
                            <img src="<?php echo esc_url($img['thumbnail']); ?>" style="width:100%; height:150px; object-fit:cover; border-radius:8px;">
                            <textarea class="cosmic-img-caption" data-id="<?php echo esc_attr($img['id']); ?>" style="width:100%; margin-top:8px; padding:6px; font-size:11px; min-height:50px;" placeholder="Altyazı..."><?php echo esc_textarea($img['caption'] ?? ''); ?></textarea>
                            <button class="cosmic-ai-caption-btn" data-id="<?php echo esc_attr($img['id']); ?>" data-url="<?php echo esc_url($img['url']); ?>" style="background:#667eea; color:white; border:none; padding:5px; border-radius:6px; width:100%;">🤖 AI Altyazı</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div style="margin-top: 20px; text-align: right;">
                    <span id="cosmic-save-status" style="font-size:13px;"></span>
                </div>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            var currentAlbumId = $('#cosmic-current-album-id').val();
            var postId = $('#cosmic-post-id').val();
            var albumImages = [];
            var mediaFrame = null;
            var ajaxNonce = window.cosmic_editor?.nonce || '';
            
            // Shortcode Güncelle
            $('#cosmic-update-shortcode').on('click', function() {
                var layout = $('#cosmic-gallery-layout').val();
                var columns = $('#cosmic-gallery-columns').val();
                var hover = $('#cosmic-hover-effect').val();
                var showCaption = $('#cosmic-show-caption').is(':checked') ? 'yes' : 'no';
                var lightbox = $('#cosmic-lightbox').is(':checked') ? 'yes' : 'no';
                
                var shortcode = '';
                if (currentAlbumId) {
                    shortcode = '[cosmic_gallery album_id="' + currentAlbumId + '" layout="' + layout + '" columns="' + columns + '" hover="' + hover + '" show_caption="' + showCaption + '" lightbox="' + lightbox + '"]';
                } else if (albumImages.length > 0) {
                    var ids = albumImages.map(function(img) { return img.id; }).join(',');
                    shortcode = '[cosmic_gallery ids="' + ids + '" layout="' + layout + '" columns="' + columns + '"]';
                } else {
                    alert('Albüm seç veya görsel ekle');
                    return;
                }
                var content = $('#content').val();
                var regex = /\[cosmic_gallery[^\]]*\]/g;
                if (regex.test(content)) {
                    $('#content').val(content.replace(regex, shortcode));
                } else {
                    $('#content').val(content + '\n\n' + shortcode + '\n\n');
                }
                alert('Shortcode güncellendi');
            });
            
            // Albüm değişince
            $('#cosmic-album-select').on('change', function() {
                currentAlbumId = $(this).val();
                $('#cosmic-current-album-id').val(currentAlbumId);
                if (currentAlbumId) {
                    $('#cosmic-images-section, #cosmic-gallery-settings').show();
                    $.ajax({
                        url: ajaxurl, type: 'POST',
                        data: { action: 'cosmic_get_album_images', album_id: currentAlbumId, nonce: ajaxNonce },
                        success: function(res) {
                            if (res.success) {
                                albumImages = res.data.images || [];
                                renderImages();
                                $('#cosmic-image-count').text('(' + albumImages.length + ')');
                            }
                        }
                    });
                    if (postId) {
                        $.ajax({
                            url: ajaxurl, type: 'POST',
                            data: { action: 'cosmic_save_album', connect_to_post: postId, album_id: currentAlbumId, nonce: ajaxNonce }
                        });
                    }
                } else {
                    $('#cosmic-images-section, #cosmic-gallery-settings').hide();
                }
            });
            
            function renderImages() {
                var $container = $('#cosmic-images-sortable');
                $container.empty();
                if (!albumImages.length) {
                    $container.html('<div style="text-align:center; padding:40px;">📷 Henüz resim yok.</div>');
                    return;
                }
                for (var i = 0; i < albumImages.length; i++) {
                    var img = albumImages[i];
                    var html = '<div class="cosmic-image-card" data-id="' + img.id + '" data-index="' + i + '" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:10px; position:relative;">' +
                        '<span class="remove-img" data-id="' + img.id + '" style="position:absolute; top:5px; right:5px; background:#ef4444; color:white; border-radius:50%; width:24px; height:24px; text-align:center; cursor:pointer;">&times;</span>' +
                        '<img src="' + img.thumbnail + '" style="width:100%; height:150px; object-fit:cover; border-radius:8px;">' +
                        '<textarea class="cosmic-img-caption" data-id="' + img.id + '" style="width:100%; margin-top:8px; padding:6px; font-size:11px; min-height:50px;" placeholder="Altyazı...">' + escapeHtml(img.caption || '') + '</textarea>' +
                        '<button class="cosmic-ai-caption-btn" data-id="' + img.id + '" data-url="' + img.url + '" style="background:#667eea; color:white; border:none; padding:5px; border-radius:6px; width:100%;">🤖 AI Altyazı</button>' +
                        '</div>';
                    $container.append(html);
                }
                bindEvents();
            }
            
            function bindEvents() {
                $('.remove-img').off('click').on('click', function() {
                    var id = $(this).data('id');
                    albumImages = albumImages.filter(function(img) { return img.id != id; });
                    renderImages();
                });
                $('.cosmic-img-caption').off('change').on('change', function() {
                    var id = $(this).data('id'), val = $(this).val();
                    for (var i = 0; i < albumImages.length; i++) {
                        if (albumImages[i].id == id) albumImages[i].caption = val;
                    }
                });
                $('.cosmic-ai-caption-btn').off('click').on('click', function() {
                    var $btn = $(this), id = $btn.data('id'), url = $btn.data('url');
                    $btn.text('⏳...').prop('disabled', true);
                    $.ajax({
                        url: ajaxurl, type: 'POST',
                        data: { action: 'cosmic_ai_caption', image_url: url, nonce: ajaxNonce },
                        success: function(res) {
                            if (res.caption) {
                                $('.cosmic-img-caption[data-id="' + id + '"]').val(res.caption);
                                for (var i = 0; i < albumImages.length; i++) {
                                    if (albumImages[i].id == id) albumImages[i].caption = res.caption;
                                }
                                $btn.text('✅');
                                setTimeout(function() { $btn.text('🤖 AI Altyazı').prop('disabled', false); }, 1500);
                            }
                        }
                    });
                });
                $('.cosmic-image-card').attr('draggable', 'true');
                $('.cosmic-image-card').off('dragstart').on('dragstart', function(e) {
                    e.originalEvent.dataTransfer.setData('text/plain', $(this).data('index'));
                }).off('dragover').on('dragover', function(e) {
                    e.preventDefault();
                }).off('drop').on('drop', function(e) {
                    e.preventDefault();
                    var dragIndex = parseInt(e.originalEvent.dataTransfer.getData('text/plain'));
                    var dropIndex = $(this).data('index');
                    if (dragIndex !== dropIndex) {
                        var dragged = albumImages[dragIndex];
                        albumImages.splice(dragIndex, 1);
                        albumImages.splice(dropIndex, 0, dragged);
                        renderImages();
                    }
                });
            }
            
            function escapeHtml(text) {
                return $('<div>').text(text).html();
            }
            
            // Yeni Albüm
            $('#cosmic-new-album-btn').on('click', function() { $('#cosmic-new-album-form').slideToggle(); });
            $('#cosmic-cancel-album').on('click', function() { $('#cosmic-new-album-form').slideUp(); $('#cosmic-album-title').val(''); });
            
            $('#cosmic-create-album').on('click', function() {
                var title = $('#cosmic-album-title').val().trim();
                if (!title) { alert('Albüm adı girin'); return; }
                $.ajax({
                    url: ajaxurl, type: 'POST',
                    data: { action: 'cosmic_save_album', title: title, category_id: $('#cosmic-album-category').val(), nonce: ajaxNonce },
                    success: function(res) { if (res.success) location.reload(); else alert('Hata'); }
                });
            });
            
            // Resim Ekle
            $('#cosmic-add-images').on('click', function() {
                if (!currentAlbumId) { alert('Önce albüm seçin'); return; }
                if (mediaFrame) { mediaFrame.open(); return; }
                mediaFrame = wp.media({ title: 'Resim Ekle', multiple: true, library: { type: 'image' } });
                mediaFrame.on('select', function() {
                    var attachments = mediaFrame.state().get('selection').toJSON();
                    for (var i = 0; i < attachments.length; i++) {
                        var att = attachments[i];
                        albumImages.push({
                            id: att.id, url: att.url,
                            thumbnail: att.sizes?.thumbnail?.url || att.url,
                            caption: att.caption || ''
                        });
                    }
                    renderImages();
                });
                mediaFrame.open();
            });
            
            // Sıralama Kaydet
            $('#cosmic-save-order').on('click', function() {
                if (!currentAlbumId) return;
                var orderIds = albumImages.map(function(img) { return img.id; });
                $.ajax({
                    url: ajaxurl, type: 'POST',
                    data: { action: 'cosmic_reorder_images', album_id: currentAlbumId, order: JSON.stringify(orderIds), nonce: ajaxNonce },
                    success: function(res) { if (res.success) $('#cosmic-save-status').text('✅ Sıralama kaydedildi').css('color', 'green'); }
                });
            });
            
            // Albüm Kaydet
            $('#cosmic-save-album').on('click', function() {
                if (!currentAlbumId) { alert('Albüm seçin'); return; }
                var settings = {
                    layout: $('#cosmic-gallery-layout').val(),
                    columns: $('#cosmic-gallery-columns').val(),
                    hover: $('#cosmic-hover-effect').val(),
                    show_caption: $('#cosmic-show-caption').is(':checked') ? 'yes' : 'no',
                    lightbox: $('#cosmic-lightbox').is(':checked') ? 'yes' : 'no'
                };
                $.ajax({
                    url: ajaxurl, type: 'POST',
                    data: { action: 'cosmic_save_album', album_id: currentAlbumId, images: JSON.stringify(albumImages), settings: JSON.stringify(settings), nonce: ajaxNonce },
                    success: function(res) { if (res.success) $('#cosmic-save-status').text('✅ Kaydedildi').css('color', 'green'); }
                });
            });
            
            if (currentAlbumId) {
                $.ajax({
                    url: ajaxurl, type: 'POST',
                    data: { action: 'cosmic_get_album_images', album_id: currentAlbumId, nonce: ajaxNonce },
                    success: function(res) {
                        if (res.success) { albumImages = res.data.images || []; renderImages(); $('#cosmic-image-count').text('(' + albumImages.length + ')'); }
                    }
                });
            }
        });
        </script>
        <?php
    }
    
    // ========== INLINE CSS ==========
    public function inline_css() {
        ?>
        <style>
        .cosmic-album-front { margin: 30px 0; width: 100%; }
        .cosmic-album-grid { width: 100%; }
        .cosmic-layout-grid .cosmic-album-grid { display: grid; gap: 20px; }
        .cosmic-layout-grid.cosmic-cols-1 .cosmic-album-grid { grid-template-columns: 1fr; }
        .cosmic-layout-grid.cosmic-cols-2 .cosmic-album-grid { grid-template-columns: repeat(2,1fr); }
        .cosmic-layout-grid.cosmic-cols-3 .cosmic-album-grid { grid-template-columns: repeat(3,1fr); }
        .cosmic-layout-grid.cosmic-cols-4 .cosmic-album-grid { grid-template-columns: repeat(4,1fr); }
        .cosmic-layout-masonry .cosmic-album-grid { column-count: 3; column-gap: 20px; display: block; }
        .cosmic-layout-masonry .cosmic-album-card { break-inside: avoid; margin-bottom: 20px; display: inline-block; width: 100%; }
        .cosmic-layout-polaroid .cosmic-album-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 30px; }
        .cosmic-layout-polaroid .cosmic-album-card { background: white; padding: 12px 12px 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); transform: rotate(-1deg); }
        .cosmic-layout-polaroid .cosmic-album-card:nth-child(even) { transform: rotate(2deg); }
        .cosmic-layout-polaroid .cosmic-album-card:hover { transform: rotate(0deg) scale(1.02); }
        .cosmic-layout-circle .cosmic-album-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 20px; }
        .cosmic-layout-circle .cosmic-image-wrapper { border-radius: 50%; overflow: hidden; aspect-ratio: 1/1; }
        .cosmic-layout-circle .cosmic-gallery-img { border-radius: 50%; aspect-ratio: 1/1; object-fit: cover; }
        .cosmic-layout-slider .cosmic-album-grid { display: flex; overflow-x: auto; gap: 20px; scroll-snap-type: x mandatory; }
        .cosmic-layout-slider .cosmic-album-card { flex: 0 0 300px; scroll-snap-align: start; }
        .cosmic-layout-carousel .cosmic-album-grid { display: flex; overflow-x: auto; gap: 20px; }
        .cosmic-layout-carousel .cosmic-album-card { flex: 0 0 calc(33.33% - 20px); }
        .cosmic-album-card { background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1); cursor: pointer; transition: transform 0.3s; }
        .cosmic-album-card:hover { transform: translateY(-5px); }
        .cosmic-gallery-img { width: 100%; height: auto; display: block; }
        .cosmic-hover-zoom .cosmic-gallery-img { transition: transform 0.3s; }
        .cosmic-hover-zoom .cosmic-album-card:hover img { transform: scale(1.05); }
        .cosmic-hover-fade .cosmic-album-card:hover { opacity: 0.85; }
        .cosmic-card-caption { padding: 12px; font-size: 13px; text-align: center; border-top: 1px solid #e2e8f0; }
        #cosmic-lightbox { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.95); z-index: 999999; align-items: center; justify-content: center; }
        #cosmic-lightbox.active { display: flex; }
        #cosmic-lightbox-img { max-width: 90%; max-height: 80%; }
        #cosmic-lightbox-caption { position: absolute; bottom: 30px; text-align: center; color: white; background: rgba(0,0,0,0.7); padding: 15px; border-radius: 10px; left: 0; right: 0; margin: 0 20px; }
        .lightbox-prev, .lightbox-next { position: absolute; top: 50%; background: rgba(255,255,255,0.2); color: white; font-size: 30px; padding: 15px 20px; cursor: pointer; border-radius: 50%; }
        .lightbox-prev { left: 20px; }
        .lightbox-next { right: 20px; }
        .lightbox-close { position: absolute; top: 20px; right: 30px; color: white; font-size: 40px; cursor: pointer; background: none; border: none; }
        @media (max-width: 768px) {
            .cosmic-layout-masonry .cosmic-album-grid { column-count: 2; }
            .cosmic-layout-grid.cosmic-cols-3 .cosmic-album-grid,
            .cosmic-layout-grid.cosmic-cols-4 .cosmic-album-grid { grid-template-columns: repeat(2,1fr); }
            .cosmic-layout-polaroid .cosmic-album-grid { grid-template-columns: repeat(2,1fr); }
            .cosmic-layout-circle .cosmic-album-grid { grid-template-columns: repeat(2,1fr); }
            .cosmic-layout-carousel .cosmic-album-card { flex: 0 0 calc(50% - 20px); }
        }
        @media (max-width: 480px) {
            .cosmic-layout-masonry .cosmic-album-grid { column-count: 1; }
            .cosmic-album-grid:not(.cosmic-layout-slider):not(.cosmic-layout-carousel) { grid-template-columns: 1fr !important; }
        }
        </style>
        <?php
    }
    
    // ========== INLINE JS ==========
    // ========== INLINE JS - SADECE LIGHTBOX, TİP DEĞİŞTİRME YOK ==========
    public function inline_js() {
        ?>
        <script>
        (function() {
            // Lightbox HTML yoksa oluştur
            if (!document.getElementById('cosmic-lightbox')) {
                var lb = document.createElement('div');
                lb.id = 'cosmic-lightbox';
                lb.innerHTML = '<img id="cosmic-lightbox-img"><div id="cosmic-lightbox-caption"></div><button class="lightbox-close">&times;</button><button class="lightbox-prev">❮</button><button class="lightbox-next">❯</button>';
                document.body.appendChild(lb);
            }
            
            var $lb = document.getElementById('cosmic-lightbox');
            var currentImages = [];
            var currentIndex = 0;
            
            function updateImage(i) {
                if (currentImages[i]) {
                    document.getElementById('cosmic-lightbox-img').src = currentImages[i].url;
                    document.getElementById('cosmic-lightbox-caption').innerText = currentImages[i].caption || '';
                    currentIndex = i;
                }
            }
            
            // Lightbox eventleri
            if ($lb) {
                $lb.addEventListener('click', function(e) {
                    if (e.target === $lb || e.target.classList.contains('lightbox-close')) {
                        $lb.classList.remove('active');
                        document.body.style.overflow = '';
                    }
                });
                
                var prevBtn = $lb.querySelector('.lightbox-prev');
                var nextBtn = $lb.querySelector('.lightbox-next');
                
                if (prevBtn) {
                    prevBtn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        currentIndex--;
                        if (currentIndex < 0) currentIndex = currentImages.length - 1;
                        updateImage(currentIndex);
                    });
                }
                
                if (nextBtn) {
                    nextBtn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        currentIndex++;
                        if (currentIndex >= currentImages.length) currentIndex = 0;
                        updateImage(currentIndex);
                    });
                }
            }
            
            // Klavye
            document.addEventListener('keydown', function(e) {
                if (!$lb || !$lb.classList.contains('active')) return;
                if (e.key === 'Escape') {
                    $lb.classList.remove('active');
                    document.body.style.overflow = '';
                } else if (e.key === 'ArrowLeft') {
                    if (prevBtn) prevBtn.click();
                } else if (e.key === 'ArrowRight') {
                    if (nextBtn) nextBtn.click();
                }
            });
            
            // 🔥 SADECE LIGHTBOX - TİP DEĞİŞTİRME YOK!
            function initLightbox() {
                document.querySelectorAll('.cosmic-album-card').forEach(function(card, idx) {
                    if (card.getAttribute('data-lightbox-listener')) return;
                    card.setAttribute('data-lightbox-listener', 'true');
                    
                    var container = card.closest('.cosmic-album-front');
                    var lightboxEnabled = container ? container.getAttribute('data-lightbox') !== 'no' : true;
                    
                    if (lightboxEnabled) {
                        card.style.cursor = 'pointer';
                        card.addEventListener('click', function(e) {
                            if (e.target.closest('.cosmic-card-caption')) return;
                            
                            var all = [];
                            var currentContainer = card.closest('.cosmic-album-front');
                            var currentIdx = 0;
                            
                            if (currentContainer) {
                                var imgs = currentContainer.querySelectorAll('.cosmic-gallery-img');
                                imgs.forEach(function(img, i) {
                                    all.push({
                                        url: img.getAttribute('data-full') || img.src,
                                        caption: img.getAttribute('data-caption') || ''
                                    });
                                    if (img === card.querySelector('.cosmic-gallery-img')) currentIdx = i;
                                });
                            }
                            
                            var img = card.querySelector('.cosmic-gallery-img');
                            var url = img.getAttribute('data-full') || img.src;
                            var caption = img.getAttribute('data-caption') || '';
                            
                            if (window.cosmicLightbox) {
                                window.cosmicLightbox.open(url, caption, all, currentIdx);
                            }
                        });
                    }
                });
            }
            
            window.cosmicLightbox = {
                open: function(url, caption, all, i) {
                    currentImages = all || [];
                    currentIndex = i || 0;
                    document.getElementById('cosmic-lightbox-img').src = url;
                    document.getElementById('cosmic-lightbox-caption').innerText = caption || '';
                    $lb.classList.add('active');
                    document.body.style.overflow = 'hidden';
                }
            };
            
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initLightbox);
            } else {
                initLightbox();
            }
            
            new MutationObserver(initLightbox).observe(document.body, { childList: true, subtree: true });
        })();
        </script>
        <?php
    }
    
    // ========== POST TYPE ==========
    public function register_post_type() {
        register_post_type('cosmic_album', [
            'labels' => ['name' => 'Cosmic Albümler', 'singular_name' => 'Albüm', 'add_new' => 'Yeni Albüm'],
            'public' => true, 'has_archive' => false, 'supports' => ['title', 'thumbnail'], 'show_in_rest' => true, 'show_ui' => true, 'show_in_menu' => false,
        ]);
    }
    
    public function register_taxonomies() {
        register_taxonomy('album_category', 'cosmic_album', ['labels' => ['name' => 'Kategoriler'], 'hierarchical' => true, 'show_ui' => true, 'show_in_rest' => true]);
    }
    
    // ========== AJAX ==========
    public function ajax_save_album() {
        $nonce = $_POST['nonce'] ?? '';
        if (!wp_verify_nonce($nonce, 'cosmic_editor_nonce')) wp_send_json_error('Güvenlik hatası', 403);
        
        if(isset($_POST['title'])){
            $album_id = wp_insert_post(['post_title'=>sanitize_text_field($_POST['title']), 'post_type'=>'cosmic_album', 'post_status'=>'publish']);
            if(!is_wp_error($album_id)) wp_send_json_success(['album_id'=>$album_id]);
            wp_send_json_error('Oluşturulamadı');
        }
        if(isset($_POST['connect_to_post']) && isset($_POST['album_id'])){
            update_post_meta(intval($_POST['connect_to_post']), '_cosmic_connected_album', intval($_POST['album_id']));
            wp_send_json_success('Bağlandı');
        }
        if(isset($_POST['album_id']) && isset($_POST['images'])){
            update_post_meta(intval($_POST['album_id']), '_cosmic_gallery_images', json_decode(stripslashes($_POST['images']), true));
            if(isset($_POST['settings'])) update_post_meta(intval($_POST['album_id']), '_cosmic_gallery_settings', json_decode(stripslashes($_POST['settings']), true));
            wp_send_json_success('Kaydedildi');
        }
        wp_send_json_error('Geçersiz istek');
    }
    
    public function ajax_get_album_images() {
        $nonce = $_POST['nonce'] ?? '';
        if (!wp_verify_nonce($nonce, 'cosmic_editor_nonce')) wp_send_json_error('Güvenlik hatası', 403);
        $album_id = intval($_POST['album_id'] ?? 0);
        wp_send_json_success(['images'=>get_post_meta($album_id, '_cosmic_gallery_images', true) ?: [], 'settings'=>get_post_meta($album_id, '_cosmic_gallery_settings', true) ?: []]);
    }
    
    public function ajax_reorder_images() {
        $nonce = $_POST['nonce'] ?? '';
        if (!wp_verify_nonce($nonce, 'cosmic_editor_nonce')) wp_send_json_error('Güvenlik hatası', 403);
        $album_id = intval($_POST['album_id'] ?? 0);
        $order = json_decode(stripslashes($_POST['order'] ?? '[]'), true);
        $current = get_post_meta($album_id, '_cosmic_gallery_images', true);
        if(!is_array($current)) wp_send_json_error('Albüm yok');
        $reordered = [];
        foreach($order as $id) foreach($current as $img) if($img['id']==$id){ $reordered[]=$img; break; }
        update_post_meta($album_id, '_cosmic_gallery_images', $reordered);
        wp_send_json_success('Sıralama kaydedildi');
    }
    
    public function ajax_ai_caption() {
        $nonce = $_POST['nonce'] ?? '';
        if (!wp_verify_nonce($nonce, 'cosmic_editor_nonce')) wp_send_json(['error'=>'Güvenlik hatası'], 403);
        if(empty($this->api_key)){ $caps=['✨ Anın büyüsü','📸 Zaman durdu','🎨 Hayal gücü']; wp_send_json(['caption'=>$caps[array_rand($caps)]]); return; }
        $response = wp_remote_post('https://api.deepseek.com/v1/chat/completions', [
            'headers'=>['Authorization'=>'Bearer '.$this->api_key, 'Content-Type'=>'application/json'],
            'body'=>json_encode(['model'=>'deepseek-chat', 'messages'=>[['role'=>'system','content'=>'Fotoğraf için kısa Türkçe altyazı.'], ['role'=>'user','content'=>sanitize_url($_POST['image_url']??'')]], 'temperature'=>0.9, 'max_tokens'=>100]),
            'timeout'=>30
        ]);
        if(!is_wp_error($response)){ $body=json_decode(wp_remote_retrieve_body($response),true); if(isset($body['choices'][0]['message']['content'])){ wp_send_json(['caption'=>trim($body['choices'][0]['message']['content'])]); return; } }
        wp_send_json(['caption'=>'📸 Anın büyüsü']);
    }
    
    // ========== SHORTCODES ==========
    public function render_album_shortcode($atts) {
        $atts = shortcode_atts(['id'=>0,'layout'=>'grid','columns'=>3], $atts);
        $album_id = intval($atts['id']);
        if(!$album_id) return '<p style="color:#ef4444;">❌ Albüm ID gerekli</p>';
        $images = get_post_meta($album_id, '_cosmic_gallery_images', true);
        $settings = get_post_meta($album_id, '_cosmic_gallery_settings', true);
        if(is_array($settings)) $atts = array_merge($atts, $settings);
        if(!is_array($images) || empty($images)) return '<p>📷 Albümde resim yok</p>';
        ob_start(); $this->render_frontend_gallery($images, $atts); return ob_get_clean();
    }
    
    public function render_gallery_shortcode($atts) {
        $atts = shortcode_atts(['ids'=>'','album_id'=>0,'columns'=>3,'layout'=>'grid','hover'=>'zoom','lightbox'=>'yes','show_caption'=>'yes'], $atts);
        if(!empty($atts['album_id'])){
            $images = get_post_meta($atts['album_id'], '_cosmic_gallery_images', true);
            if(is_array($images) && !empty($images)){ ob_start(); $this->render_frontend_gallery($images, $atts); return ob_get_clean(); }
        }
        $ids = array_map('intval', explode(',', $atts['ids']));
        if(empty($ids)) return '';
        $images = [];
        foreach($ids as $id){
            $url = wp_get_attachment_image_url($id, 'medium');
            if($url) $images[] = ['id'=>$id, 'url'=>$url, 'full_url'=>wp_get_attachment_image_url($id,'full'), 'caption'=>get_post_meta($id,'_wp_attachment_image_alt',true), 'thumbnail'=>wp_get_attachment_image_url($id,'thumbnail')];
        }
        if(empty($images)) return '';
        ob_start(); $this->render_frontend_gallery($images, $atts); return ob_get_clean();
    }
    
    private function render_frontend_gallery($images, $atts) {
        $layout = $atts['layout'] ?? 'grid';
        $columns = intval($atts['columns'] ?? 3);
        $hover = $atts['hover'] ?? 'zoom';
        $lightbox = $atts['lightbox'] ?? 'yes';
        $show_caption = $atts['show_caption'] ?? 'yes';
        
        if(isset($atts['random']) && $atts['random']==='yes') shuffle($images);
        
        // Sütun sınıfı
        $cols_class = 'cosmic-cols-' . min($columns, 4);
        
        // 🔥 KRİTİK: Layout class'ı doğrudan container'da
        $layout_class = 'cosmic-layout-' . $layout;
        $hover_class = 'cosmic-hover-' . $hover;
        
        ?>
        <div class="cosmic-album-front <?php echo esc_attr($layout_class); ?> <?php echo esc_attr($cols_class); ?> <?php echo esc_attr($hover_class); ?>" data-layout="<?php echo esc_attr($layout); ?>" data-lightbox="<?php echo esc_attr($lightbox); ?>">
            <div class="cosmic-album-grid">
                <?php foreach ($images as $index => $img): 
                    $img_url = $img['full_url'] ?? $img['url'];
                    $thumb_url = $img['thumbnail'] ?? $img['url'];
                    $caption = $img['caption'] ?? '';
                ?>
                    <div class="cosmic-album-card">
                        <div class="cosmic-image-wrapper">
                            <img src="<?php echo esc_url($thumb_url); ?>" 
                                 alt="<?php echo esc_attr($caption); ?>" 
                                 class="cosmic-gallery-img" 
                                 loading="lazy" 
                                 data-full="<?php echo esc_url($img_url); ?>" 
                                 data-caption="<?php echo esc_attr($caption); ?>" 
                                 data-index="<?php echo $index; ?>">
                        </div>
                        <?php if ($show_caption === 'yes' && !empty($caption)): ?>
                            <div class="cosmic-card-caption"><?php echo esc_html($caption); ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }
}

Cosmic_Album_Gallery::get_instance();