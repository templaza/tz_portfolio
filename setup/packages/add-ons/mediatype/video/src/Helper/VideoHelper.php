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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Video\Site\Helper;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Uri\Uri;

/**
 * Prepares the video stored with an article and renders it.
 */
class VideoHelper
{
    const IMAGE_EXTENSIONS  = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp');

    /**
     * Returns the stored thumbnail path when it points to an image inside the image folders
     * of TZ Portfolio, an empty string otherwise.
     */
    public static function cleanThumbnail($path)
    {
        $path   = is_scalar($path) ? trim(str_replace('\\', '/', (string) $path)) : '';

        if($path === '' || strpos($path, '..') !== false
            || !preg_match('#^(images/tz_portfolio|media/(tz_portfolio_plus|com_tz_portfolio)/article/cache)/[A-Za-z0-9_\-./]+$#', $path)){
            return '';
        }

        $ext    = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($ext, self::IMAGE_EXTENSIONS, true) ? $path : '';
    }

    /**
     * Returns the path of a thumbnail in one size: name.jpg and the size "m" give name_m.jpg.
     */
    public static function thumbnailBySize($path, $size = 'o')
    {
        $path   = self::cleanThumbnail($path);
        $size   = is_scalar($size) ? preg_replace('/[^A-Za-z0-9]/', '', (string) $size) : '';

        if($path === ''){
            return '';
        }

        if($size === ''){
            $size   = 'o';
        }

        $ext    = pathinfo($path, PATHINFO_EXTENSION);

        return substr($path, 0, -strlen($ext) - 1) . '_' . $size . '.' . $ext;
    }

    /**
     * Returns the id of a YouTube or Vimeo video when it is valid, an empty string otherwise.
     */
    public static function cleanCode($type, $code)
    {
        $code   = is_scalar($code) ? trim((string) $code) : '';

        if($type === 'youtube'){
            return preg_match('/^[A-Za-z0-9_\-]{6,20}$/', $code) ? $code : '';
        }

        if($type === 'vimeo'){
            return preg_match('/^[0-9]{1,20}$/', $code) ? $code : '';
        }

        return '';
    }

    public static function cleanType($type)
    {
        return in_array($type, array('youtube', 'vimeo'), true) ? $type : 'embed';
    }

    /**
     * Returns a width or height for the player: a number with px or %, or the default.
     */
    public static function cleanDimension($value, $default = '')
    {
        $value  = is_scalar($value) ? strtolower(trim((string) $value)) : '';

        if(preg_match('/^([0-9]{1,4})(px|%)?$/', $value, $match) && (int) $match[1] > 0){
            return $match[1] . ($match[2] ?? '');
        }

        return $default;
    }

    /**
     * Builds the address of the YouTube or Vimeo player for a video.
     *
     * @return  string  The URL (not escaped), or an empty string when the video id is not valid
     */
    public static function playerUrl($type, $code, $autoplay = false)
    {
        $code   = self::cleanCode($type, $code);

        if($code === ''){
            return '';
        }

        if($type === 'youtube'){
            return 'https://www.youtube.com/embed/' . $code . ($autoplay ? '?autoplay=1' : '');
        }

        return 'https://player.vimeo.com/video/' . $code . '?title=0&byline=0&portrait=0' . ($autoplay ? '&autoplay=1' : '');
    }

    /**
     * Returns the video of an article ready for a template.
     *
     * @param   object  $video      The video stored with the article
     * @param   object  $params     The options of the view
     * @param   array   $options    size, width, height, autoplay: names of the options to read
     *
     * @return  object|null  With type, url, embed, thumbnail (relative path), caption, width, height and fluid
     */
    public static function prepare($video, $params, array $options = array())
    {
        if(!$video || !is_object($video)){
            return null;
        }

        $type   = self::cleanType($video -> type ?? '');
        $embed  = $type === 'embed' && isset($video -> embed_code) && is_scalar($video -> embed_code)
            ? trim((string) $video -> embed_code) : '';
        $url    = $type !== 'embed' ? self::playerUrl($type, $video -> code ?? '',
            (bool) $params -> get($options['autoplay'] ?? 'mt_video_autoplay', 0)) : '';

        if($embed === '' && $url === ''){
            return null;
        }

        $size       = $params -> get($options['size'] ?? 'mt_video_thumbnail_size', 'o');
        $thumbnail  = self::thumbnailBySize($video -> thumbnail ?? '', $size ?: 'o');

        if($thumbnail !== '' && !is_file(JPATH_ROOT . '/' . $thumbnail)){
            // The size may have been added after the thumbnail was made
            $thumbnail  = self::thumbnailBySize($video -> thumbnail ?? '', 'o');
        }

        return (object) array(
            'type'      => $type,
            'url'       => $url,
            'embed'     => $embed,
            'thumbnail' => $thumbnail,
            'caption'   => isset($video -> title) && is_scalar($video -> title) ? trim(strip_tags((string) $video -> title)) : '',
            'width'     => self::cleanDimension($params -> get($options['width'] ?? 'mt_video_width', ''), '600'),
            'height'    => self::cleanDimension($params -> get($options['height'] ?? 'mt_video_height', ''),
                $type === 'vimeo' ? '255' : '315'),
            'fluid'     => (bool) $params -> get('mt_video_enable_fluidvid', 1),
        );
    }

    /**
     * Returns the full address of a thumbnail.
     */
    public static function thumbnailUrl($thumbnail)
    {
        return $thumbnail !== '' ? Uri::root() . $thumbnail : '';
    }

    /**
     * Renders the player: the embed code of the article or the YouTube or Vimeo player.
     */
    public static function renderPlayer($video, $title = '')
    {
        if(!$video){
            return '';
        }

        if($video -> type === 'embed'){
            // Embed code, filtered by Joomla's text filters when the article is saved
            return $video -> embed;
        }

        $esc    = function ($value) {
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        };

        // A fluid player fills its column and keeps the proportions of the configured size
        $style  = 'border:0';

        if($video -> fluid){
            $ratio  = ctype_digit($video -> width) && ctype_digit($video -> height)
                ? (int) $video -> width . '/' . (int) $video -> height : '16/9';
            $style .= ';width:100%;height:auto;aspect-ratio:' . $ratio;
        }

        return '<iframe width="' . $esc($video -> width) . '" height="' . $esc($video -> height) . '"'
            . ' src="' . $esc($video -> url) . '"'
            . ' title="' . $esc($video -> caption !== '' ? $video -> caption : $title) . '"'
            . ' loading="lazy" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen'
            . ' style="' . $style . '" itemprop="embedUrl"></iframe>';
    }

    /**
     * Renders the thumbnail, linked to the article when a link is given.
     */
    public static function renderThumbnail($video, $title = '', $link = '')
    {
        if(!$video || $video -> thumbnail === ''){
            return '';
        }

        $esc    = function ($value) {
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8', false);
        };
        $alt    = $video -> caption !== '' ? $video -> caption : $title;
        $img    = '<img src="' . $esc(self::thumbnailUrl($video -> thumbnail)) . '" alt="' . $esc($alt) . '"'
            . ' loading="lazy" itemprop="thumbnailUrl"/>';

        return $link !== '' ? '<a href="' . $esc($link) . '">' . $img . '</a>' : $img;
    }
}
