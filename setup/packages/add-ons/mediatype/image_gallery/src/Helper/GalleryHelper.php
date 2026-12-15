<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    DuongTVTemPlaza

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/
namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Image_gallery\Site\Helper;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\Filesystem\File;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

/**
 * Builds the image list and the slider of an article's image gallery.
 */
class GalleryHelper
{
    /** Folder of the gallery images, below the site root. */
    public const IMAGE_FOLDER   = 'images/tz_portfolio/image_gallery';

    public const IMAGE_TYPES    = array('bmp', 'gif', 'jpg', 'jpeg', 'png', 'webp');

    /**
     * Images imported from TZ Portfolio Plus keep their full path below this folder: the TZ Portfolio+
     * one, or the TZ Portfolio one the Migrate view copies it to and rewrites the paths for.
     */
    protected const LEGACY_PATH = '#^media/(tz_portfolio_plus|com_tz_portfolio)/article/cache/[A-Za-z0-9._/-]+$#D';

    /**
     * A size is part of a file name: letters, numbers, dash and underscore only. "o" is the original image.
     */
    public static function cleanSize($size){
        $size   = is_scalar($size) ? (string) $size : '';

        return preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $size) ? $size : 'o';
    }

    /**
     * A stored image is a plain image file name, or the path of an image imported from TZ Portfolio Plus.
     */
    public static function cleanImage($image){
        $image  = is_scalar($image) ? str_replace('\\', '/', trim((string) $image)) : '';

        if($image === '' || !in_array(strtolower(File::getExt($image)), self::IMAGE_TYPES, true)){
            return '';
        }

        if(strpos($image, '/') !== false){
            return preg_match(self::LEGACY_PATH, $image) && strpos($image, '..') === false ? $image : '';
        }

        return $image[0] !== '.' && preg_match('/^[^\/\\\\:*?"<>|\x00-\x1f]+$/D', $image) ? $image : '';
    }

    /**
     * Path of an image in a given size, relative to the site root.
     */
    public static function path($image, $articleId, $size = 'o'){
        $size   = self::cleanSize($size);

        if(strpos($image, '/') !== false){
            // Imported images always carry the size in the name: photo_o.jpg, photo_m.jpg...
            return File::stripExt($image) . '_' . $size . '.' . File::getExt($image);
        }

        $base   = self::IMAGE_FOLDER . '/' . (int) $articleId . '/';

        return $size === 'o' ? $base . $image
            : $base . 'resize/' . File::stripExt($image) . '_' . $size . '.' . File::getExt($image);
    }

    /**
     * The gallery ready for the templates: url, thumb_url and caption lists with the same keys, plus the
     * thumbnail (the featured image, or the first one). Null when the article has no usable image.
     */
    public static function prepare($gallery, $articleId, $size = 'o', $thumbSize = 'o'){
        $gallery    = is_object($gallery) ? $gallery : (is_array($gallery) ? (object) $gallery : null);
        $urls       = $gallery && isset($gallery -> url) ? array_values((array) $gallery -> url) : array();
        $captions   = $gallery && isset($gallery -> caption) ? array_values((array) $gallery -> caption) : array();
        $featured   = $gallery && isset($gallery -> featured) ? (string) $gallery -> featured : '';
        $root       = Uri::root();

        $result     = (object) array('url' => array(), 'thumb_url' => array(), 'caption' => array(), 'thumbnail' => '');

        foreach($urls as $i => $image){
            if(($clean = self::cleanImage($image)) === ''){
                continue;
            }

            $url    = $root . self::path($clean, $articleId, $size);

            $result -> url[]        = $url;
            $result -> thumb_url[]  = $root . self::path($clean, $articleId, $thumbSize);
            $result -> caption[]    = isset($captions[$i]) && is_scalar($captions[$i]) ? trim((string) $captions[$i]) : '';

            if($featured !== '' && $featured === (string) $image){
                $result -> thumbnail    = $url;
            }
        }

        if(!count($result -> url)){
            return null;
        }

        if($result -> thumbnail === ''){
            $result -> thumbnail    = $result -> url[0];
        }

        return $result;
    }

    /**
     * FlexSlider options from the add-on options. Every value is a boolean, a bounded number or a known word.
     */
    public static function sliderOptions($params, $thumbnailSlider = true){
        $bool   = static function($name, $default) use ($params){
            return (bool) (int) $params -> get($name, $default);
        };
        $int    = static function($name, $default, $max) use ($params){
            return max(0, min($max, (int) $params -> get($name, $default)));
        };

        $animation  = $params -> get('mt_img_gallery_flex_animation') === 'slide' ? 'slide' : 'fade';
        $direction  = $params -> get('mt_img_gallery_flex_direction') === 'vertical' ? 'vertical' : 'horizontal';
        $navType    = 'none';
        $control    = $bool('mt_img_gallery_flex_show_controlNav', 1);

        if($control){
            $navType    = (string) $params -> get('mt_img_gallery_flex_controlnav_type', 'none');
            $navType    = in_array($navType, array('thumbnails', 'thumbnail_slider'), true) ? $navType : 'none';
            if($navType === 'thumbnail_slider' && !$thumbnailSlider){
                $navType    = 'none';
            }
            if($navType !== 'none'){
                $animation  = 'slide';
            }
        }

        return array(
            'navType'           => $navType,
            'animation'         => $animation,
            'direction'         => $direction,
            'slideshow'         => $bool('mt_img_gallery_flex_slideshow', 1),
            'slideshowSpeed'    => max(500, $int('mt_img_gallery_flex_animSpeed', 7000, 600000)),
            'animationSpeed'    => $int('mt_img_gallery_flex_anim_duration', 600, 60000),
            'directionNav'      => $bool('mt_img_gallery_flex_show_arrows', 1),
            'controlNav'        => $control,
            'pausePlay'         => $bool('mt_img_gallery_flex_pausePlay', 1),
            'pauseOnAction'     => $bool('mt_img_gallery_flex_pauseOnAction', 1),
            'pauseOnHover'      => $bool('mt_img_gallery_flex_pauseOnHover', 1),
            'useCSS'            => $bool('mt_img_gallery_flex_useCSS', 1),
            'animationLoop'     => $bool('mt_img_gallery_flex_animLoop', 1),
            'smoothHeight'      => $bool('mt_img_gallery_flex_smoothHeight', 1),
            'randomize'         => $bool('mt_img_gallery_flex_randomize', 0),
            'startAt'           => $int('mt_img_gallery_flex_startAt', 0, 1000),
            'itemWidth'         => $int('mt_img_gallery_flex_itemWidth', 0, 5000),
            'itemMargin'        => $int('mt_img_gallery_flex_itemMargin', 0, 500),
            'minItems'          => $int('mt_img_gallery_flex_minItems', 0, 50),
            'maxItems'          => $int('mt_img_gallery_flex_maxItems', 0, 50),
            'prevText'          => Text::_('JPREVIOUS'),
            'nextText'          => Text::_('JNEXT'),
            'pauseText'         => Text::_('PLG_MEDIATYPE_IMAGE_GALLERY_PAUSE'),
            'playText'          => Text::_('PLG_MEDIATYPE_IMAGE_GALLERY_PLAY'),
        );
    }

    /**
     * The buttons of the lightbox, from the add-on option.
     */
    public static function lightboxButtons($params){
        $allowed    = array('zoom', 'share', 'slideShow', 'fullScreen', 'download', 'thumbs', 'close');
        $buttons    = $params -> get('image_gallery_lightbox_option', array('zoom', 'slideShow', 'fullScreen', 'thumbs', 'close'));
        $buttons    = is_string($buttons) ? json_decode($buttons, true) : (array) $buttons;

        return array_values(array_intersect($allowed, is_array($buttons) ? $buttons : array()));
    }

    private static int $instance = 0;

    /**
     * An id for one slider: the same article can be shown more than once on a page.
     */
    public static function uniqueId($articleId){
        return 'img_gallery_slide' . (int) $articleId . '-' . ++self::$instance;
    }

    /**
     * Loads FlexSlider and the add-on's script, plus the lightbox when asked.
     */
    public static function useAssets($lightbox = false){
        $root   = TZ_PortfolioUri::root() . '/add-ons/mediatype/image_gallery';
        $wa     = Factory::getApplication() -> getDocument() -> getWebAssetManager();
        $assets = array(
            array('style', 'tzportfolio.mediatype.image_gallery.flexslider', '/css/flexslider.css', array()),
            array('style', 'tzportfolio.mediatype.image_gallery', '/css/style.css', array()),
            array('script', 'tzportfolio.mediatype.image_gallery.flexslider', '/js/jquery.flexslider-min.js', array('jquery')),
            array('script', 'tzportfolio.mediatype.image_gallery.slider', '/js/slider.js',
                array('jquery', 'tzportfolio.mediatype.image_gallery.flexslider')),
        );

        $wa -> useScript('jquery');

        if($lightbox){
            $wa -> useStyle('com_tz_portfolio.fancybox');
            $wa -> useScript('com_tz_portfolio.fancybox');
            $assets[]   = array('script', 'tzportfolio.mediatype.image_gallery.lightbox', '/js/lightbox.js',
                array('jquery', 'com_tz_portfolio.fancybox'));
        }

        foreach($assets as $asset){
            list($type, $name, $file, $dependencies) = $asset;

            if(!$wa -> assetExists($type, $name)){
                if($type == 'style'){
                    $wa -> registerStyle($name, $root . $file, array('version' => 'auto'));
                }else{
                    $wa -> registerScript($name, $root . $file, array('version' => 'auto'), array('defer' => true), $dependencies);
                }
            }

            $type == 'style' ? $wa -> useStyle($name) : $wa -> useScript($name);
        }
    }

    /**
     * The slider markup. js/slider.js starts FlexSlider from the data-options attribute.
     *
     * @param   object  $slider     Result of prepare()
     * @param   array   $options    Result of sliderOptions()
     * @param   string  $id         Unique id of this slider
     * @param   string  $title      Alternative text of images without a caption
     * @param   array   $lightbox   Lightbox buttons, or null for a slider without lightbox
     */
    public static function renderSlider($slider, array $options, $id, $title = '', $lightbox = null){
        $esc    = static function($value){
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        };
        $id     = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $id);
        $thumbs = $options['navType'] === 'thumbnails';

        $slide  = static function($i, $withLightbox) use ($slider, $esc, $title, $thumbs){
            $caption    = $slider -> caption[$i];
            $html       = '<li' . ($thumbs ? ' data-thumb="' . $esc($slider -> thumb_url[$i]) . '"' : '') . '>';

            if($withLightbox){
                $html   .= '<a class="image-gallery-zoom" data-thumb="' . $esc($slider -> thumb_url[$i]) . '" data-caption="'
                    . $esc($caption) . '" href="' . $esc($slider -> url[$i]) . '" aria-label="'
                    . $esc(Text::_('PLG_MEDIATYPE_IMAGE_GALLERY_VIEW_IMAGE')) . '"><i class="fas fa-search" aria-hidden="true"></i></a>';
            }

            $html   .= '<img src="' . $esc($slider -> url[$i]) . '" alt="' . $esc($caption !== '' ? $caption : $title) . '"'
                . ($caption !== '' ? ' title="' . $esc($caption) . '"' : '') . ' />';

            if($caption !== ''){
                $html   .= '<p class="flex-caption">' . $esc($caption) . '</p>';
            }

            return $html . '</li>';
        };

        $html   = '<div id="' . $id . '" class="flexslider" data-tz-image-gallery data-options="' . $esc(json_encode($options)) . '"';
        if(is_array($lightbox)){
            $html   .= ' data-lightbox-buttons="' . $esc(json_encode(array_values($lightbox))) . '"';
        }
        if($options['navType'] === 'thumbnail_slider'){
            $html   .= ' data-carousel="#' . $id . '-carousel"';
        }
        $html   .= '><ul class="slides">';
        foreach(array_keys($slider -> url) as $i){
            $html   .= $slide($i, is_array($lightbox));
        }
        $html   .= '</ul></div>';

        if($options['navType'] === 'thumbnail_slider'){
            $html   .= '<div id="' . $id . '-carousel" class="flexslider carousel"><ul class="slides">';
            foreach(array_keys($slider -> url) as $i){
                $html   .= '<li><img src="' . $esc($slider -> thumb_url[$i]) . '" alt="'
                    . $esc($slider -> caption[$i] !== '' ? $slider -> caption[$i] : $title) . '" /></li>';
            }
            $html   .= '</ul></div>';
        }

        return $html;
    }
}
