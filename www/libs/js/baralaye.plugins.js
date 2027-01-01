/**
 * Baralaye.com Plugin functionality
 * @author tech@baralaye.com
 */

(function($){

    Baralaye.Plugins = (function() {

        /**
         * Sets Fancy Box modal triggers
         * @private
         */
        function setFancyBox() {
            // Album images use fancyBox 3's automatic data-fancybox binding.
            $('a.ltbx').filter(function() {
                return $(this).closest('.post-album, .album-cover').length === 0;
            }).fancybox({
              padding: 0,
              margin: 20,
              closeClick: true,
            });
            $('.ltbx.images > a').fancybox({
              padding: 0,
              margin: 20,
              closeClick: true,
                helpers: {
                    thumbs: {
                        width: 100,
                        height: 100
                    }
                }
            });
            $('.ltbx.win').each(function(){
                $(this).children('a').eq(0).fancybox({
                    'width':400,
                    'height':400,
                    'autoDimensions':false
                });
            });
            $('a.ltbx.win').fancybox({
                'width':400,
                'height':410,
                'autoDimensions':false,
                'scrolling':'no'
            });
            $('a.gMap').fancybox();
            $('a.ltbx.video').click(function(){
                $.fancybox({
                    'padding'         : 0,
                    'autoScale'       : false,
                    'transitionIn'    : 'none',
                    'transitionOut'   : 'none',
                    'title'           : this.title,
                    'width'           : 640,
                    'height'          : 385,
                    'href'            : this.href.replace(new RegExp("watch\\?v=", "i"), 'v/'),
                    'type'            : 'swf',
                    'swf'             : {
                        'wmode'           : 'transparent',
                        'allowfullscreen' : 'true'
                    }
                });
                return false;
            });
        }

        /**
         * Flickr Photoset function
         * @private
         */
        function flickrPhotoSet() {

            $('.item-list.photoset').each(function(){
                //assign your api key equal to a variable
                var photoSetCont = $(this);
                var apiKey = '2dc0ff4d2daaa11adcdef83d127b8558';
                var photosetID = $(this).attr('id').split('_')[1];
                //to get your latest public photos, use this request: http://api.flickr.com/services/rest/?&method=flickr.people.getPublicPhotos&api_key=' + apiKey + '&user_id=29096781@N02&per_page=15&page=2&format=json&jsoncallback=?
                $.getJSON('https://api.flickr.com/services/rest/?&method=flickr.photosets.getPhotos&api_key=' + apiKey + '&photoset_id=' + photosetID + '&format=json&jsoncallback=?',function(data){
                    //loop through the results with the following function
                    $.each(data.photoset.photo, function(i,item){

                       //build the url of the photo in order to link to it
                       var photoURL_m = 'https://live.staticflickr.com/' + item.server + '/' + item.id + '_' + item.secret + '_m.jpg';
                       var photoURL_b = 'https://live.staticflickr.com/' + item.server + '/' + item.id + '_' + item.secret + '_z.jpg';
                       //turn the photo id into a variable
                       var photoID = item.id;
                       var photoDesc;

                       //create an imgCont string variable which will hold all the link location, title, author link, and author name into a text string
                       var imgCont = "<li class='item'><a class='ltbx' id='"+item.id+"' href='"+ photoURL_b +"' rel='gallery-1' style='background-image:url("+ photoURL_b +")'></a></li>";

                       //append the 'imgCont' variable to the document
                       $(imgCont).appendTo( photoSetCont );

                       //use another ajax request to set the description in the data-caption attribute of the image
                       $.getJSON('https://api.flickr.com/services/rest/?&method=flickr.photos.getInfo&api_key=' + apiKey + '&photo_id=' + item.id + '&format=json&jsoncallback=?',function(data){
                         if (item.title !== undefined){
                           $('#'+item.id).data('caption', "<strong>"+ item.title +"</strong>");
                         }

                         photoDesc = data.photo.description._content;
                         if (photoDesc !== undefined){
                           $('#'+item.id).data('caption', $('#'+item.id).data('caption').concat("<br/> "+ photoDesc));
                         }

                         //Activate Lightbox
                         setFancyBox();
                       });
                   });
               });
           });
        }

        /**
         * Sets up inline Swiper albums in news posts
         * @private
         */
        function setPostAlbums() {
            if (typeof window.Swiper !== 'function') {
                return;
            }
            $('.post-album .swiper').each(function() {
                var el = this;
                if (el.swiper) {
                    return;
                }

                var pointerStart = null;
                var dragged = false;
                var resetTimer = null;

                $(el).find('img').each(function() {
                    if (!this.hasAttribute('loading')) {
                        this.setAttribute('loading', 'lazy');
                    }
                    if (!this.hasAttribute('decoding')) {
                        this.setAttribute('decoding', 'async');
                    }
                });

                var swiper = new window.Swiper(el, {
                    slidesPerView: 1,
                    spaceBetween: 20,
                    autoHeight: true,
                    navigation: {
                        prevEl: $(el).children('.swiper-button-prev')[0] || $(el).find('.swiper-button-prev')[0],
                        nextEl: $(el).children('.swiper-button-next')[0] || $(el).find('.swiper-button-next')[0]
                    },
                    pagination: {
                        el: $(el).children('.swiper-pagination')[0] || $(el).find('.swiper-pagination')[0],
                        clickable: true
                    },
                    keyboard: {
                        enabled: true,
                        onlyInViewport: true
                    },
                    a11y: {
                        enabled: true
                    },
                    touchEventsTarget: 'container',
                    simulateTouch: true,
                    allowTouchMove: true,
                    preventClicks: true,
                    preventClicksPropagation: true,
                    on: {
                        sliderFirstMove: function() {
                            dragged = true;
                        }
                    }
                });

                el.addEventListener('pointerdown', function(e) {
                    clearTimeout(resetTimer);
                    dragged = false;
                    pointerStart = {x: e.clientX, y: e.clientY};
                }, true);

                el.addEventListener('pointermove', function(e) {
                    if (pointerStart && Math.abs(e.clientX - pointerStart.x) + Math.abs(e.clientY - pointerStart.y) > 8) {
                        dragged = true;
                    }
                }, true);

                function endPointer() {
                    pointerStart = null;
                    clearTimeout(resetTimer);
                    resetTimer = setTimeout(function() {
                        dragged = false;
                    }, 500);
                }
                document.addEventListener('pointerup', function() {
                    if (pointerStart) endPointer();
                });
                document.addEventListener('pointercancel', function() {
                    if (pointerStart) endPointer();
                });

                // Stop drags before they reach fancyBox or follow the image link.
                el.addEventListener('click', function(e) {
                    if (!$(e.target).closest('.post-album a').length) {
                        return;
                    }
                    if (e.detail !== 0 && (dragged || swiper.allowClick === false)) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                    }
                }, true);

                $(el).find('img').on('load', function() {
                    if (!swiper.destroyed) {
                        swiper.updateAutoHeight(0);
                    }
                });
            });
        }

        var albumOverlay = null;
        var nextAlbumOverlayId = 0;

        /**
         * Sets up album covers that open news albums in an overlay
         * @private
         */
        function setAlbumCovers() {
            function readAlbum(link) {
                var key = link.getAttribute('data-album');
                var body = link.closest('.post .body') || link.closest('.body');
                function find(scope) {
                    if (!scope) return null;
                    var blocks = scope.querySelectorAll('script.album-data[data-album]');
                    for (var i = 0; i < blocks.length; i++) {
                        if (blocks[i].getAttribute('data-album') === key) return blocks[i];
                    }
                    return null;
                }
                var block = find(body) || find(document);
                if (!block) return [];
                try {
                    var data = JSON.parse(block.textContent);
                    if (!Array.isArray(data)) throw new Error('Album data must be an array');
                    return data;
                } catch (err) {
                    if (window.console && console.warn) {
                        console.warn('Unable to read album data for ' + key + '.', err);
                    }
                    return [];
                }
            }

            function safeUrl(value) {
                if (typeof value !== 'string' || !value) return '';
                try {
                    var url = new URL(value, document.baseURI);
                    return url.protocol === 'http:' || url.protocol === 'https:' ? value : '';
                } catch (err) {
                    return '';
                }
            }

            function create(tag, className, text) {
                var el = document.createElement(tag);
                if (className) el.className = className;
                if (text !== undefined) el.textContent = text;
                return el;
            }

            function openAlbum(link) {
                if (typeof window.Swiper !== 'function') return;
                var data = readAlbum(link);
                if (!data.length) return;
                if (albumOverlay) albumOverlay.close();

                var figure = link.closest('.album-cover');
                var coverCaption = figure && figure.querySelector('figcaption');
                var label = coverCaption ? coverCaption.textContent.trim() : '';
                var id = 'album-overlay-' + (++nextAlbumOverlayId);
                var overlay = create('div', 'album-overlay');
                overlay.setAttribute('role', 'dialog');
                overlay.setAttribute('aria-modal', 'true');
                overlay.setAttribute('aria-label', label || 'Photo album');
                overlay.tabIndex = -1;

                var closeButton = create('button', 'album-overlay-close', '\u00d7');
                closeButton.type = 'button';
                closeButton.setAttribute('aria-label', 'Close album');
                overlay.appendChild(closeButton);

                var content = create('div', 'album-overlay-content');
                var slider = create('div', 'swiper album-overlay-main');
                slider.id = id;
                var wrapper = create('div', 'swiper-wrapper');
                var images = [];

                data.forEach(function(item) {
                    item = item || {};
                    var slide = create('div', 'swiper-slide');
                    var slideFigure = create('figure');
                    var picture = create('picture');
                    var img = create('img');
                    var medium = safeUrl(item.src_medium);
                    var large = safeUrl(item.href_large);
                    img.alt = item.alt || item.caption || '';
                    img.loading = images.length === 0 ? 'eager' : 'lazy';
                    img.decoding = 'async';
                    img.draggable = false;
                    if (large) {
                        var source = create('source');
                        source.media = '(min-width: 901px)';
                        source.srcset = large;
                        picture.appendChild(source);
                    }
                    img.src = medium || large;
                    picture.appendChild(img);
                    slideFigure.appendChild(picture);
                    var caption = create('figcaption', '', item.caption || '');
                    slideFigure.appendChild(caption);
                    slide.appendChild(slideFigure);
                    wrapper.appendChild(slide);
                    images.push(img);
                });

                var prev = create('div', 'swiper-button-prev');
                var next = create('div', 'swiper-button-next');
                var pagination = create('div', 'swiper-pagination');
                slider.appendChild(wrapper);
                slider.appendChild(prev);
                slider.appendChild(next);
                slider.appendChild(pagination);
                content.appendChild(slider);

                var thumbs = create('div', 'swiper album-overlay-thumbs');
                thumbs.setAttribute('role', 'group');
                thumbs.setAttribute('aria-label', 'Album thumbnails');
                var thumbsWrapper = create('div', 'swiper-wrapper');
                var thumbButtons = [];
                var thumbImages = [];
                data.forEach(function(item, index) {
                    item = item || {};
                    var thumb = create('div', 'swiper-slide');
                    var button = create('button', 'album-overlay-thumb');
                    var img = create('img');
                    var medium = safeUrl(item.src_medium);
                    var large = safeUrl(item.href_large);
                    var small = safeUrl(item.src_small);
                    if (!small && medium && medium.indexOf('/medium/') !== -1) {
                        small = medium.replace('/medium/', '/small/');
                    } else if (!small && large && large.indexOf('/large/') !== -1) {
                        small = large.replace('/large/', '/small/');
                    }
                    small = small || medium || large;
                    button.type = 'button';
                    button.tabIndex = index === 0 ? 0 : -1;
                    button.setAttribute('aria-label', 'Show image ' + (index + 1) + ' of ' + data.length +
                        (item.caption ? ': ' + item.caption : ''));
                    img.alt = '';
                    img.width = 300;
                    img.height = 300;
                    img.loading = 'lazy';
                    img.decoding = 'async';
                    img.draggable = false;
                    img.setAttribute('data-src', small);
                    button.appendChild(img);
                    thumb.appendChild(button);
                    thumbsWrapper.appendChild(thumb);
                    thumbButtons.push(button);
                    thumbImages.push(img);
                });
                thumbs.appendChild(thumbsWrapper);
                content.appendChild(thumbs);
                overlay.appendChild(content);

                var html = document.documentElement;
                var body = document.body;
                var savedHtml = [html.style.getPropertyValue('overflow'), html.style.getPropertyPriority('overflow')];
                var savedBody = [body.style.getPropertyValue('overflow'), body.style.getPropertyPriority('overflow')];
                html.style.setProperty('overflow', 'hidden', 'important');
                body.style.setProperty('overflow', 'hidden', 'important');

                var background = [];
                Array.prototype.forEach.call(body.children, function(child) {
                    background.push({el: child, inert: child.inert});
                    child.inert = true;
                });
                body.appendChild(overlay);

                var pausedKeyboards = [];
                Array.prototype.forEach.call(document.querySelectorAll('.post-album .swiper'), function(el) {
                    var other = el.swiper;
                    if (other && other.keyboard && other.keyboard.enabled) {
                        other.keyboard.disable();
                        pausedKeyboards.push(other);
                    }
                });

                var thumbSwiper = new window.Swiper(thumbs, {
                    slidesPerView: 'auto',
                    spaceBetween: window.matchMedia('(max-width: 599px)').matches ? 6 : 8,
                    watchSlidesProgress: true,
                    freeMode: {enabled: true},
                    mouseWheel: {enabled: true, forceToAxis: false},
                    navigation: {enabled: false},
                    keyboard: {enabled: false},
                    a11y: {enabled: false},
                    touchEventsTarget: 'container',
                    preventClicks: true,
                    preventClicksPropagation: true
                });

                var swiper = new window.Swiper(slider, {
                    thumbs: {swiper: thumbSwiper},
                    initialSlide: 0,
                    slidesPerView: 1,
                    spaceBetween: 20,
                    autoHeight: false,
                    navigation: {prevEl: prev, nextEl: next},
                    pagination: {el: pagination, type: 'fraction'},
                    keyboard: {enabled: true, onlyInViewport: false},
                    a11y: {enabled: true},
                    touchEventsTarget: 'container',
                    simulateTouch: true,
                    allowTouchMove: true,
                    preventClicks: true,
                    preventClicksPropagation: true
                });

                function loadThumbnail(img) {
                    var src = img.getAttribute('data-src');
                    if (src !== null) {
                        if (src) img.src = src;
                        img.removeAttribute('data-src');
                    }
                }

                var thumbObserver = null;
                if ('IntersectionObserver' in window) {
                    thumbObserver = new IntersectionObserver(function(entries) {
                        entries.forEach(function(entry) {
                            if (entry.isIntersecting) {
                                loadThumbnail(entry.target);
                                thumbObserver.unobserve(entry.target);
                            }
                        });
                    }, {root: thumbs, rootMargin: '0px 300px'});
                    thumbImages.forEach(function(img) {
                        thumbObserver.observe(img);
                    });
                } else {
                    thumbImages.forEach(loadThumbnail);
                }

                function syncThumbnails() {
                    thumbButtons.forEach(function(button, index) {
                        var active = index === swiper.activeIndex;
                        button.tabIndex = active ? 0 : -1;
                        if (active) button.setAttribute('aria-current', 'true');
                        else button.removeAttribute('aria-current');
                    });
                }
                // Swiper can consider a partially visible thumbnail visible.
                // Bring that thumbnail fully into the strip when needed.
                function keepActiveThumbnailVisible() {
                    if (closed || swiper.destroyed || thumbSwiper.destroyed) return;
                    var active = thumbSwiper.slides[swiper.activeIndex];
                    if (!active) return;
                    var stripRect = thumbs.getBoundingClientRect();
                    var activeRect = active.getBoundingClientRect();
                    if (activeRect.left >= stripRect.left - 1 && activeRect.right <= stripRect.right + 1) return;

                    var width = thumbs.clientWidth;
                    var offset = active.swiperSlideOffset || 0;
                    var target = offset - (width - active.offsetWidth) / 2;
                    var snaps = thumbSwiper.snapGrid;
                    var max = snaps.length ? snaps[snaps.length - 1] : 0;
                    target = Math.max(0, Math.min(target, max));
                    thumbSwiper.setTransition(200);
                    thumbSwiper.setTranslate(-target);
                    thumbSwiper.updateSlidesProgress(-target);
                }

                var thumbSyncTimer = null;
                function scheduleThumbnailVisibility() {
                    syncThumbnails();
                    clearTimeout(thumbSyncTimer);
                    thumbSyncTimer = setTimeout(keepActiveThumbnailVisible, 350);
                }
                swiper.on('slideChange', scheduleThumbnailVisibility);
                swiper.on('resize', scheduleThumbnailVisibility);
                syncThumbnails();

                var closed = false;
                var downTarget = null;
                var downX = 0;
                var downY = 0;

                function restoreStyle(el, saved) {
                    if (saved[0]) el.style.setProperty('overflow', saved[0], saved[1]);
                    else el.style.removeProperty('overflow');
                }

                function close() {
                    if (closed) return;
                    closed = true;
                    document.removeEventListener('keydown', onKeydown, true);
                    document.removeEventListener('focusin', onFocus, true);
                    clearTimeout(thumbSyncTimer);
                    if (thumbObserver) thumbObserver.disconnect();
                    swiper.destroy(true, true);
                    if (!thumbSwiper.destroyed) thumbSwiper.destroy(true, true);
                    if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
                    restoreStyle(html, savedHtml);
                    restoreStyle(body, savedBody);
                    background.forEach(function(entry) {
                        entry.el.inert = entry.inert;
                    });
                    pausedKeyboards.forEach(function(other) {
                        if (!other.destroyed) other.keyboard.enable();
                    });
                    albumOverlay = null;
                    try {
                        link.focus({preventScroll: true});
                    } catch (err) {
                        link.focus();
                    }
                }

                function focusable() {
                    return Array.prototype.filter.call(
                        overlay.querySelectorAll('button, a[href], [tabindex], [role="button"]'),
                        function(el) {
                            return !el.disabled && el.tabIndex >= 0 &&
                                el.getAttribute('aria-disabled') !== 'true' &&
                                el.getClientRects().length > 0;
                        }
                    );
                }

                function onKeydown(e) {
                    if (e.key === 'Escape' || e.key === 'Esc') {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        close();
                    } else if ((e.key === 'ArrowLeft' || e.key === 'ArrowRight') &&
                               thumbButtons.indexOf(document.activeElement) !== -1) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        var nextIndex = thumbButtons.indexOf(document.activeElement) + (e.key === 'ArrowRight' ? 1 : -1);
                        if (nextIndex >= 0 && nextIndex < thumbButtons.length) {
                            swiper.slideTo(nextIndex);
                            thumbButtons[nextIndex].focus({preventScroll: true});
                        }
                    } else if (e.key === 'Tab') {
                        var items = focusable();
                        if (!items.length) {
                            e.preventDefault();
                            overlay.focus();
                            return;
                        }
                        var first = items[0];
                        var last = items[items.length - 1];
                        if (!overlay.contains(document.activeElement) || document.activeElement === overlay) {
                            e.preventDefault();
                            (e.shiftKey ? last : first).focus();
                        } else if (e.shiftKey && document.activeElement === first) {
                            e.preventDefault();
                            last.focus();
                        } else if (!e.shiftKey && document.activeElement === last) {
                            e.preventDefault();
                            first.focus();
                        }
                    }
                }

                function onFocus(e) {
                    if (!overlay.contains(e.target)) closeButton.focus();
                }

                function isBackdrop(target) {
                    return target === overlay || target === content || target === slider ||
                        target === wrapper ||
                        (target.parentNode && target.parentNode === wrapper) ||
                        (target.tagName === 'FIGURE' && target.closest('.album-overlay') === overlay);
                }

                overlay.addEventListener('pointerdown', function(e) {
                    downTarget = e.target;
                    downX = e.clientX;
                    downY = e.clientY;
                });
                overlay.addEventListener('click', function(e) {
                    if (isBackdrop(e.target) && isBackdrop(downTarget) &&
                        Math.abs(e.clientX - downX) + Math.abs(e.clientY - downY) <= 8) {
                        close();
                    }
                });
                closeButton.addEventListener('click', close);
                document.addEventListener('keydown', onKeydown, true);
                document.addEventListener('focusin', onFocus, true);
                albumOverlay = {close: close};
                closeButton.focus();
            }

            $('.album-cover a[data-album]').each(function() {
                var link = this;
                var data = readAlbum(link);
                var label = link.querySelector('.album-cover-label');
                if (!label) {
                    label = create('span', 'album-cover-label');
                    label.setAttribute('aria-hidden', 'true');
                    link.appendChild(label);
                }
                label.textContent = 'View album (' + data.length + (data.length === 1 ? ' photo)' : ' photos)');
                link.setAttribute('role', 'button');
                link.setAttribute('aria-haspopup', 'dialog');
                var img = link.querySelector('img');
                link.setAttribute('aria-label', label.textContent + (img && img.alt ? ': ' + img.alt : ''));

                if (!link.albumCoverBound) {
                    link.albumCoverBound = true;
                    link.addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        openAlbum(link);
                    });
                    link.addEventListener('keydown', function(e) {
                        if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
                            e.preventDefault();
                            openAlbum(link);
                        }
                    });
                }
            });
        }

        function initAlbums() {
            [setPostAlbums, setAlbumCovers].forEach(function(initAlbum) {
                try {
                    initAlbum();
                } catch (err) {
                    if (window.console && console.error) console.error(err);
                }
            });
        }

        // Initialize albums independently of the other site plugins.
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initAlbums);
        } else {
            initAlbums();
        }

        return {

            init: function() {
                initAlbums();
                try {
                    setFancyBox();
                } catch (err) {
                    if (window.console && console.error) console.error(err);
                }
                flickrPhotoSet();
            }

        };

    }());

}(jQuery));
