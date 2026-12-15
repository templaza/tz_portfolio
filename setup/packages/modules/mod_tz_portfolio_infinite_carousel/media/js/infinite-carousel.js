/**
 * TZ Portfolio - Infinite Carousel module (no dependencies).
 *
 * The rows are stacked; every "timer x columns" milliseconds the items of the current row fade out one by one
 * and the items of the next row fade in. The lightbox uses fancyBox of TZ Portfolio when it is loaded.
 */
(function (window, document) {
    'use strict';

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function children(el, className) {
        return Array.prototype.filter.call(el.children, function (child) {
            return child.classList.contains(className);
        });
    }

    function init(root) {
        var options = JSON.parse(root.getAttribute('data-tp-infinite') || '{}'),
            box = root.querySelector('.tp-mod-infinite__rows'),
            rows = box ? children(box, 'tp-mod-infinite__row') : [],
            current = 0, paused = false;

        if (options.lightbox) {
            lightbox(root, options.lightbox, function (open) { paused = open; });
        }

        if (!rows.length) {
            return;
        }

        // The box is as high as the highest row
        function resize() {
            var height = 0;
            rows.forEach(function (row) {
                height = Math.max(height, row.offsetHeight);
            });
            box.style.height = height + 'px';
        }
        resize();
        window.addEventListener('resize', resize);
        window.addEventListener('load', resize);

        if (rows.length < 2) {
            return;
        }

        var columns = children(rows[0], 'tp-mod-infinite__item').length || 1;

        root.addEventListener('mouseenter', function () { paused = true; });
        root.addEventListener('mouseleave', function () { paused = false; });
        root.addEventListener('focusin', function () { paused = true; });
        root.addEventListener('focusout', function () { paused = false; });

        window.setInterval(function () {
            if (paused || document.hidden) {
                return;
            }
            var next = (current + 1) % rows.length;

            children(rows[current], 'tp-mod-infinite__item').forEach(function (item, c) {
                item.style.transitionDelay = reduceMotion ? '0s' : (0.25 * (c + 1)) + 's';
            });
            children(rows[next], 'tp-mod-infinite__item').forEach(function (item, c) {
                item.style.transitionDelay = reduceMotion ? '0s' : (1 + 0.25 * (c + 1)) + 's';
            });
            rows[current].classList.remove('tp-active');
            rows[next].classList.add('tp-active');
            current = next;
        }, Math.max(100, options.timer || 1000) * columns);
    }

    function lightbox(root, buttons, onToggle) {
        var gallery = [];

        Array.prototype.forEach.call(root.querySelectorAll('.tp-mod-infinite__media'), function (media) {
            var img = media.querySelector('img');
            if (img) {
                gallery.push({src: img.currentSrc || img.src, id: media.getAttribute('data-id'), opts: {thumb: img.src}});
            }
        });

        root.addEventListener('click', function (e) {
            var button = e.target.closest('.tp-mod-infinite__lightbox'), $ = window.jQuery, index = 0;
            if (!button || !$ || !$.fancybox || !gallery.length) {
                return;
            }
            e.preventDefault();
            gallery.forEach(function (entry, i) {
                if (entry.id === button.getAttribute('data-id')) {
                    index = i;
                }
            });
            $.fancybox.open(gallery, {
                loop: true,
                buttons: buttons,
                thumbs: {autoStart: window.innerWidth >= 768},
                beforeShow: function () { onToggle(true); },
                afterClose: function () { onToggle(false); }
            }, index);
        });
    }

    function start() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-tp-infinite]'), function (root) {
            if (!root.tpInfinite) {
                root.tpInfinite = true;
                init(root);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})(window, document);
