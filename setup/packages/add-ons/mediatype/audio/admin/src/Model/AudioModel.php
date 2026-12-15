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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Audio\Administrator\Model;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Http\HttpFactory;
use Joomla\CMS\Image\Image;
use Joomla\CMS\Language\Text;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnAdminModel;
use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Audio\Site\Helper\AudioHelper;

class AudioModel extends AddOnAdminModel
{
    // Image types a thumbnail can have, with the extension it is stored with
    const IMAGE_TYPES   = array(
        IMAGETYPE_JPEG  => 'jpg',
        IMAGETYPE_PNG   => 'png',
        IMAGETYPE_GIF   => 'gif',
        IMAGETYPE_WEBP  => 'webp',
    );

    /**
     * Saves the audio with the media of the article and makes its thumbnails.
     */
    public function save($data){
        $app    = Factory::getApplication();
        $input  = $app -> getInput();
        $params = $this -> getState('params');
        $name   = $this -> getName();
        $form   = $input -> get('jform', array(), 'array');
        $form   = isset($form['media'][$name]) && is_array($form['media'][$name]) ? $form['media'][$name] : array();
        $copy   = $input -> getCmd('task') == 'save2copy';
        $text   = function ($key) use ($form) {
            return isset($form[$key]) && is_scalar($form[$key]) ? trim((string) $form[$key]) : '';
        };

        // The audio saved before
        $old    = null;
        if(isset($data -> media) && is_string($data -> media) && $data -> media !== ''){
            $registry   = new Registry($data -> media);
            $old        = $registry -> get($name);
        }

        $oldThumbnail   = AudioHelper::cleanThumbnail($old -> thumbnail ?? '');
        $type           = $text('type') === 'embed' ? 'embed' : 'soundcloud';
        $code           = AudioHelper::cleanCode($text('code'));
        // The embed code goes through the text filters of the user's groups, like the text of an article
        $embed          = $type === 'embed' ? trim(ComponentHelper::filterText($text('embed_code'))) : '';
        $audio          = array(
            'type'          => $type,
            'code'          => $type === 'soundcloud' ? $code : '',
            'embed_code'    => $embed,
            'thumbnail'     => $oldThumbnail,
            'caption'       => strip_tags($text('caption')),
        );

        if($type === 'soundcloud' && $code === '' && $text('code') !== ''){
            $app -> enqueueMessage(Text::_('PLG_MEDIATYPE_AUDIO_SOUNDCLOUD_CODE_INVALID'), 'warning');
        }

        // Without audio there is no thumbnail either
        if(($type === 'embed' && $embed === '') || ($type === 'soundcloud' && $code === '')){
            if(!$copy){
                $this -> deleteThumbnails($oldThumbnail);
            }

            $audio['thumbnail'] = '';
            $audio['caption']   = '';

            $this -> __save($data, $audio);

            return true;
        }

        $remove = $text('thumbnail_remove') !== '';
        $source = null;     // Path of the new image
        $temp   = false;    // The new image is a temporary file of this request
        $upload = false;
        $files  = $input -> files -> get('jform', array(), 'array');
        $file   = $files['media'][$name]['thumbnail_client'] ?? null;

        if(is_array($file) && !empty($file['tmp_name']) && empty($file['error']) && is_uploaded_file($file['tmp_name'])){
            // An image uploaded from the computer
            $source = $file['tmp_name'];
            $upload = true;
        }elseif(($server = $text('thumbnail_server')) !== ''){
            // An image chosen from the media of the site
            $source = $this -> serverImage($server);

            if(!$source){
                $app -> enqueueMessage(Text::_('PLG_MEDIATYPE_AUDIO_THUMBNAIL_ERROR_WARNINVALID'), 'notice');
                return false;
            }
        }elseif($copy && $oldThumbnail !== ''){
            // A copy of an article gets its own copy of the thumbnail
            $original   = JPATH_ROOT . '/' . AudioHelper::thumbnailBySize($oldThumbnail, 'o');
            $source     = !$remove && is_file($original) ? $original : null;

            $audio['thumbnail'] = '';
        }elseif($type === 'soundcloud' && ($oldThumbnail === '' || $remove)){
            // The artwork of the track
            $source = $this -> soundcloudArtwork($code);
            $temp   = (bool) $source;

            if(!$source && $oldThumbnail === ''){
                $app -> enqueueMessage(Text::_('PLG_MEDIATYPE_AUDIO_SOUNDCLOUD_THUMBNAIL_NOT_FOUND'), 'notice');
            }
        }

        if($remove && !$copy){
            $this -> deleteThumbnails($oldThumbnail);
            $audio['thumbnail'] = '';
        }

        if($source){
            $error  = null;
            $new    = $this -> makeThumbnails($source, $data, $params, $upload, $copy ? '' : $oldThumbnail, $error);

            if($temp && is_file($source)){
                File::delete($source);
            }

            if(!$new){
                $app -> enqueueMessage(Text::_($error ?: 'PLG_MEDIATYPE_AUDIO_THUMBNAIL_ERROR_WARNINVALID'), 'notice');
                return false;
            }

            $audio['thumbnail'] = $new;
        }

        $this -> __save($data, $audio);

        return true;
    }

    /**
     * Deletes the thumbnails of an article when the article is deleted.
     */
    public function delete(&$article){
        if(is_object($article) && !empty($article -> media) && is_string($article -> media)){
            $registry   = new Registry($article -> media);
            $media      = $registry -> get($this -> getName());

            if($media && isset($media -> thumbnail)){
                $this -> deleteThumbnails(AudioHelper::cleanThumbnail($media -> thumbnail));
            }
        }
    }

    /**
     * Returns the full path of an image chosen from the site: it has to be a file inside the images folder.
     */
    protected function serverImage($path)
    {
        $path   = explode('#', str_replace('\\', '/', $path))[0];
        $root   = realpath(JPATH_ROOT . '/images');
        $file   = realpath(JPATH_ROOT . '/' . ltrim($path, '/'));

        if(!$root || !$file || !is_file($file) || strpos($file, $root . DIRECTORY_SEPARATOR) !== 0){
            return null;
        }

        return $file;
    }

    /**
     * Downloads the artwork of a SoundCloud track to a temporary file.
     * The address of the artwork comes from the oEmbed service of SoundCloud, which needs no API key.
     *
     * @return  string|null  The path of the temporary file
     */
    protected function soundcloudArtwork($code)
    {
        try{
            $http       = HttpFactory::getHttp();
            $response   = $http -> get('https://soundcloud.com/oembed?format=json&url='
                . rawurlencode('https://api.soundcloud.com/tracks/' . $code), array(), 10);

            if($response -> code != 200){
                return null;
            }

            $info   = json_decode((string) $response -> body);
            $url    = is_object($info) && isset($info -> thumbnail_url) && is_string($info -> thumbnail_url)
                ? $info -> thumbnail_url : '';
            $host   = strtolower((string) parse_url($url, PHP_URL_HOST));

            // Artwork is served from the image servers of SoundCloud only
            if(strpos($url, 'https://') !== 0 || !preg_match('/(^|\.)sndcdn\.com$/', $host)){
                return null;
            }

            $response   = $http -> get($url, array(), 10);
            $body       = (string) $response -> body;

            if($response -> code != 200 || $body === ''){
                return null;
            }

            $file   = Factory::getApplication() -> get('tmp_path') . '/tp_audio_' . bin2hex(random_bytes(8)) . '.tmp';

            return File::write($file, $body) ? $file : null;
        }catch(\Throwable $e){
            return null;
        }
    }

    /**
     * Copies an image as the original thumbnail of the article and makes the configured sizes.
     *
     * @return  string|null  The path to store (images/tz_portfolio/name.jpg), null with $error on failure
     */
    protected function makeThumbnails($source, $data, $params, $upload, $oldThumbnail, &$error)
    {
        $info   = @getimagesize($source);

        // Only a real image is accepted, whatever the name and the type sent by the browser
        if(!$info || !isset(self::IMAGE_TYPES[$info[2]])){
            $error  = 'PLG_MEDIATYPE_AUDIO_THUMBNAIL_ERROR_WARNFILETYPE';
            return null;
        }

        $ext    = self::IMAGE_TYPES[$info[2]];
        $types  = array_map('strtolower', array_map('trim', explode(',',
            (string) $params -> get('audio_thumbnail_file_type', 'gif,jpg,jpeg,png,webp'))));
        $mimes  = array_map('strtolower', array_map('trim', explode(',',
            (string) $params -> get('audio_thumbnail_mime_type', 'image/jpeg,image/gif,image/png,image/webp'))));

        if(!in_array($ext, $types, true) && !($ext === 'jpg' && in_array('jpeg', $types, true))){
            $error  = 'PLG_MEDIATYPE_AUDIO_THUMBNAIL_ERROR_WARNFILETYPE';
            return null;
        }

        if(!in_array(strtolower($info['mime']), $mimes, true)){
            $error  = 'PLG_MEDIATYPE_AUDIO_THUMBNAIL_ERROR_WARNINVALID_MIME';
            return null;
        }

        $limit  = (float) $params -> get('audio_thumbnail_file_size', 10) * 1024 * 1024;

        if($limit > 0 && filesize($source) > $limit){
            $error  = 'PLG_MEDIATYPE_AUDIO_THUMBNAIL_ERROR_WARNFILETOOLARGE';
            return null;
        }

        if(!is_dir(COM_TZ_PORTFOLIO_IMAGES_PATH)){
            Folder::create(COM_TZ_PORTFOLIO_IMAGES_PATH);
        }

        $alias      = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) ($data -> alias ?? ''));
        $name       = ($alias !== '' ? $alias : 'audio') . '-' . (int) $data -> id . '-a';
        $original   = COM_TZ_PORTFOLIO_IMAGES_PATH . '/' . $name . '_o.' . $ext;

        // A temporary copy first: the new image may be the old original itself
        $work   = COM_TZ_PORTFOLIO_IMAGES_PATH . '/' . $name . '_' . bin2hex(random_bytes(6)) . '.tmp';

        if(!($upload ? File::upload($source, $work) : File::copy($source, $work))){
            $error  = 'PLG_MEDIATYPE_AUDIO_THUMBNAIL_ERROR_WARNINVALID';
            return null;
        }

        $this -> deleteThumbnails($oldThumbnail);
        $this -> deleteThumbnails(COM_TZ_PORTFOLIO_IMAGES_BASE . '/' . $name . '.' . $ext);

        if(!File::move($work, $original)){
            File::delete($work);
            $error  = 'PLG_MEDIATYPE_AUDIO_THUMBNAIL_ERROR_WARNINVALID';
            return null;
        }

        // The sizes of the add-on options
        $sizes  = $this -> prepareImageSize($params -> get('audio_thumbnail_size'));

        if(is_array($sizes) && $info[0] > 0){
            $image  = new Image($original);

            foreach($sizes as $size){
                $size   = is_string($size) ? json_decode($size) : (object) $size;
                $prefix = isset($size -> image_name_prefix) ? (string) $size -> image_name_prefix : '';
                $width  = isset($size -> width) ? (int) $size -> width : 0;

                if(!preg_match('/^[A-Za-z0-9]{1,20}$/', $prefix) || $prefix === 'o' || $width < 1 || $width > 5000){
                    continue;
                }

                $target = COM_TZ_PORTFOLIO_IMAGES_PATH . '/' . $name . '_' . $prefix . '.' . $ext;

                try{
                    if($width >= $info[0]){
                        // A small image is not enlarged: it would only get heavier
                        File::copy($original, $target);
                        continue;
                    }

                    $height = max(1, (int) round($info[1] * $width / $info[0]));
                    $image -> resize($width, $height, true) -> toFile($target, $info[2]);
                }catch(\Throwable $e){
                    // The other sizes and the original are still usable
                }
            }
        }

        return COM_TZ_PORTFOLIO_IMAGES_BASE . '/' . $name . '.' . $ext;
    }

    /**
     * Deletes the original and every size of a stored thumbnail (name.jpg: name_o.jpg, name_m.jpg...).
     */
    protected function deleteThumbnails($thumbnail)
    {
        $thumbnail  = AudioHelper::cleanThumbnail($thumbnail);

        // Thumbnails made by TZ Portfolio Plus stay: they belong to that component
        if($thumbnail === '' || strpos($thumbnail, COM_TZ_PORTFOLIO_IMAGES_BASE . '/') !== 0){
            return;
        }

        $ext    = pathinfo($thumbnail, PATHINFO_EXTENSION);
        $base   = JPATH_ROOT . '/' . substr($thumbnail, 0, -strlen($ext) - 1);

        // glob() reads [ ] * ? as wildcards: they cannot be in a cleaned path
        foreach(glob($base . '_*.' . $ext) ?: array() as $file){
            if(is_file($file) && preg_match('/_[A-Za-z0-9]{1,20}\.' . preg_quote($ext, '/') . '$/', $file)){
                File::delete($file);
            }
        }
    }
}
