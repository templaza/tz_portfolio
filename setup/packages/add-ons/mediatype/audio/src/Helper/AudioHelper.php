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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Audio\Site\Helper;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Uri\Uri;

/**
 * Prepares the audio stored with an article and renders it.
 */
class AudioHelper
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
     * Returns the id of a SoundCloud track (digits only), or an empty string.
     */
    public static function cleanCode($code)
    {
        $code   = is_scalar($code) ? trim((string) $code) : '';

        return preg_match('/^[0-9]{1,20}$/', $code) ? $code : '';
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
     * Returns a colour as six hexadecimal digits without the hash, or an empty string.
     */
    public static function cleanColor($value)
    {
        $value  = is_scalar($value) ? ltrim(trim((string) $value), '#') : '';

        if(preg_match('/^[0-9a-fA-F]{3}$/', $value)){
            $value  = $value[0] . $value[0] . $value[1] . $value[1] . $value[2] . $value[2];
        }

        return preg_match('/^[0-9a-fA-F]{6}$/', $value) ? strtolower($value) : '';
    }

    /**
     * Builds the address of the SoundCloud player for a track.
     *
     * @return  string  The URL (not escaped), or an empty string when the track id is not valid
     */
    public static function soundcloudUrl($code, $params)
    {
        $code   = self::cleanCode($code);

        if($code === ''){
            return '';
        }

        $query  = array('url' => 'https://api.soundcloud.com/tracks/' . $code);
        $flags  = array(
            'show_artwork'      => array('mt_audio_show_soundcloud_artwork', 1),
            'auto_play'         => array('mt_audio_soundcloud_auto_play', 0),
            'sharing'           => array('mt_audio_show_soundcloud_sharing', 1),
            'buying'            => array('mt_audio_show_soundcloud_buying', 1),
            'download'          => array('mt_audio_show_soundcloud_download', 1),
            'show_user'         => array('mt_audio_show_soundcloud_user', 1),
            'show_playcount'    => array('mt_audio_show_soundcloud_playcount', 1),
            'show_comments'     => array('mt_audio_show_soundcloud_comments', 1),
        );

        foreach($flags as $name => $option){
            $query[$name]   = $params -> get($option[0], $option[1]) ? 'true' : 'false';
        }

        if($color = self::cleanColor($params -> get('mt_audio_soundcloud_color', ''))){
            $query['color'] = $color;
        }

        if($color = self::cleanColor($params -> get('mt_audio_soundcloud_theme_color', ''))){
            $query['theme_color']   = $color;
        }

        return 'https://w.soundcloud.com/player/?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Returns the audio of an article ready for a template.
     *
     * @param   object  $audio      The audio stored with the article
     * @param   object  $params     The options of the view
     * @param   array   $options    size: name of the thumbnail size option; width, height: names of the player options
     *
     * @return  object|null  With type, url, embed, thumbnail (relative path), caption, width and height
     */
    public static function prepare($audio, $params, array $options = array())
    {
        if(!$audio || !is_object($audio)){
            return null;
        }

        $type   = isset($audio -> type) && $audio -> type === 'embed' ? 'embed' : 'soundcloud';
        $embed  = $type === 'embed' && isset($audio -> embed_code) && is_scalar($audio -> embed_code)
            ? trim((string) $audio -> embed_code) : '';
        $url    = $type === 'soundcloud' ? self::soundcloudUrl($audio -> code ?? '', $params) : '';

        if($embed === '' && $url === ''){
            return null;
        }

        $size       = $params -> get($options['size'] ?? 'mt_audio_thumbnail_size', 'o');
        $thumbnail  = self::thumbnailBySize($audio -> thumbnail ?? '', $size ?: 'o');

        if($thumbnail !== '' && !is_file(JPATH_ROOT . '/' . $thumbnail)){
            // The size may have been added after the thumbnail was made
            $thumbnail  = self::thumbnailBySize($audio -> thumbnail ?? '', 'o');
        }

        return (object) array(
            'type'      => $type,
            'url'       => $url,
            'embed'     => $embed,
            'thumbnail' => $thumbnail,
            'caption'   => isset($audio -> caption) && is_scalar($audio -> caption) ? trim(strip_tags((string) $audio -> caption)) : '',
            'width'     => self::cleanDimension($params -> get($options['width'] ?? 'mt_audio_soundcloud_width', '100%'), '100%'),
            'height'    => self::cleanDimension($params -> get($options['height'] ?? 'mt_audio_soundcloud_height', ''), '166'),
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
     * Renders the player: the embed code of the article or the SoundCloud player.
     */
    public static function renderPlayer($audio, $title = '')
    {
        if(!$audio){
            return '';
        }

        if($audio -> type === 'embed'){
            // Embed code, filtered by Joomla's text filters when the article is saved
            return $audio -> embed;
        }

        $esc    = function ($value) {
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        };

        return '<iframe width="' . $esc($audio -> width) . '" height="' . $esc($audio -> height) . '"'
            . ' src="' . $esc($audio -> url) . '"'
            . ' title="' . $esc($audio -> caption !== '' ? $audio -> caption : $title) . '"'
            . ' loading="lazy" allow="autoplay" style="border:0" itemprop="embedUrl"></iframe>';
    }

    /**
     * Renders the thumbnail, linked to the article when a link is given.
     */
    public static function renderThumbnail($audio, $title = '', $link = '')
    {
        if(!$audio || $audio -> thumbnail === ''){
            return '';
        }

        $esc    = function ($value) {
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8', false);
        };
        $alt    = $audio -> caption !== '' ? $audio -> caption : $title;
        $img    = '<img src="' . $esc(self::thumbnailUrl($audio -> thumbnail)) . '" alt="' . $esc($alt) . '"'
            . ' loading="lazy" itemprop="thumbnailUrl"/>';

        return $link !== '' ? '<a href="' . $esc($link) . '">' . $img . '</a>' : $img;
    }
}
