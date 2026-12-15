/**
 * Image Gallery add-on: starts FlexSlider on every gallery, with the options printed in its data-options attribute.
 */
jQuery(function ($) {
    'use strict';

    if (!$.fn.flexslider) {
        return;
    }

    $('[data-tz-image-gallery]').each(function () {
        var $slider = $(this);
        var options = {};

        if ($slider.data('tzImageGalleryReady')) {
            return;
        }

        try {
            options = JSON.parse($slider.attr('data-options') || '{}') || {};
        } catch (error) {
            options = {};
        }

        var navType = options.navType || 'none';
        var carousel = $slider.attr('data-carousel') || '';
        var texts = {
            prevText: options.prevText || '',
            nextText: options.nextText || '',
            pauseText: options.pauseText || '',
            playText: options.playText || ''
        };

        // The thumbnail strip drives the main slider
        if (navType === 'thumbnail_slider' && carousel && $(carousel).length) {
            $(carousel).flexslider($.extend({
                animation: 'slide',
                controlNav: false,
                animationLoop: false,
                slideshow: false,
                itemWidth: options.itemWidth || 120,
                itemMargin: options.itemMargin || 5,
                asNavFor: '#' + $slider.attr('id')
            }, texts));
        } else {
            carousel = '';
        }

        $slider.data('tzImageGalleryReady', true).flexslider($.extend({
            animation: options.animation === 'slide' ? 'slide' : 'fade',
            direction: options.direction === 'vertical' ? 'vertical' : 'horizontal',
            slideshow: !!options.slideshow,
            slideshowSpeed: Number(options.slideshowSpeed) || 7000,
            animationSpeed: Number(options.animationSpeed) || 600,
            directionNav: !!options.directionNav,
            controlNav: carousel ? false : (navType === 'thumbnails' ? 'thumbnails' : !!options.controlNav),
            pausePlay: !!options.pausePlay,
            pauseOnAction: !!options.pauseOnAction,
            pauseOnHover: !!options.pauseOnHover,
            useCSS: !!options.useCSS,
            startAt: Number(options.startAt) || 0,
            animationLoop: carousel ? false : !!options.animationLoop,
            smoothHeight: !!options.smoothHeight,
            randomize: !!options.randomize,
            sync: carousel,
            itemWidth: carousel ? 0 : Number(options.itemWidth) || 0,
            itemMargin: carousel ? 0 : Number(options.itemMargin) || 0,
            minItems: Number(options.minItems) || 0,
            maxItems: Number(options.maxItems) || 0
        }, texts));
    });
});
