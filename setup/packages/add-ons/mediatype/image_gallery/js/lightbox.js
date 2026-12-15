/**
 * Image Gallery add-on lightbox: opens the images of one gallery in Fancybox (shipped with TZ Portfolio).
 */
jQuery(function ($) {
    'use strict';

    if (!$.fancybox) {
        return;
    }

    // Fancybox prints the caption as HTML, so it gets text only
    var escapeHtml = function (text) {
        return $('<div>').text(text || '').html();
    };

    $(document).on('click', '[data-tz-image-gallery] a.image-gallery-zoom', function (event) {
        event.preventDefault();

        var $gallery = $(this).closest('[data-tz-image-gallery]');
        // FlexSlider clones the first and last slide for looping: leave the copies out
        var $links = $gallery.find('.slides > li:not(.clone) a.image-gallery-zoom');
        var href = this.href;
        var buttons = [];
        var index = 0;

        try {
            buttons = JSON.parse($gallery.attr('data-lightbox-buttons') || '[]');
        } catch (error) {
            buttons = [];
        }

        if (!Array.isArray(buttons) || !buttons.length) {
            buttons = ['close'];
        }

        var items = $links.map(function (i) {
            if (this.href === href) {
                index = i;
            }

            return {
                src: this.href,
                type: 'image',
                opts: {
                    caption: escapeHtml(this.getAttribute('data-caption')),
                    thumb: this.getAttribute('data-thumb')
                }
            };
        }).get();

        $.fancybox.open(items, {
            loop: true,
            buttons: buttons,
            thumbs: {
                autoStart: window.innerWidth >= 768 && buttons.indexOf('thumbs') !== -1
            }
        }, index);
    });
});
