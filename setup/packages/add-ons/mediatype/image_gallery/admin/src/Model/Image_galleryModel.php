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
namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Image_gallery\Administrator\Model;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnAdminModel;
use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Image_gallery\Site\Helper\GalleryHelper;

class Image_galleryModel extends AddOnAdminModel {

    /**
     * The prefixes of the resized copies, from the "Image Size" option of the add-on.
     */
    protected function getSizePrefixes(){
        $params     = $this -> getState('params');
        $sizes      = $params ? $params -> get('image_gallery_size') : null;
        $prefixes   = array();

        if($sizes && !is_array($sizes) && preg_match_all('/(\{.*?\})/', (string) $sizes, $match)){
            $sizes  = $match[1];
        }

        foreach((array) $sizes as $size){
            $size   = is_string($size) ? json_decode($size) : (object) $size;
            if(isset($size -> image_name_prefix) && preg_match('/^[A-Za-z0-9_-]{1,40}$/D', (string) $size -> image_name_prefix)){
                $prefixes[] = (string) $size -> image_name_prefix;
            }
        }

        return $prefixes;
    }

    // Moves the uploaded images next to the article's other images, then saves the gallery with the article's media
    public function save($data){
        $input      = Factory::getApplication() -> input;
        $articleId  = (int) ($data -> id ?? 0);

        if(!$articleId){
            return;
        }

        // The temporary folder is the one the form made up: nothing else is ever read or removed
        $tmpFolder  = $input -> getString('image_gallery_folder', '');
        $tmpPath    = preg_match('/^gallery_[a-z0-9]{6,40}$/D', $tmpFolder)
            ? Factory::getApplication() -> getConfig() -> get('tmp_path') . '/' . $tmpFolder : '';

        $images     = array_values((array) $input -> get('image_gallery_image', array(), 'array'));
        $sources    = array_values((array) $input -> get('image_gallery_source', array(), 'array'));
        $titles     = array_values((array) $input -> get('image_gallery_image_title', array(), 'array'));

        $root       = JPATH_ROOT . '/' . GalleryHelper::IMAGE_FOLDER;
        $dest       = $root . '/' . $articleId;
        $prefixes   = $this -> getSizePrefixes();
        $resized    = static function($image, $prefix){
            return File::stripExt($image) . '_' . $prefix . '.' . File::getExt($image);
        };

        // "Save as Copy": the new article starts with the images of the one it was copied from
        $sourceId   = $input -> getInt('id');
        if($input -> getCmd('task') == 'save2copy' && $sourceId && $sourceId != $articleId
            && is_dir($root . '/' . $sourceId) && !is_dir($dest)){
            Folder::copy($root . '/' . $sourceId, $dest, '', true);
        }

        $keep       = array();
        $keepTitles = array();

        foreach($images as $i => $image){
            $image  = GalleryHelper::cleanImage($image);
            $source = isset($sources[$i]) ? (string) $sources[$i] : 'server';
            $legacy = strpos($image, '/') !== false;

            if($image === ''){
                continue;
            }

            if($source == 'client'){
                // Just uploaded: move it, and its resized copies, out of the temporary folder
                if($legacy || $tmpPath === '' || !is_file($tmpPath . '/' . $image)){
                    continue;
                }
                if(!is_dir($dest . '/resize')){
                    Folder::create($dest . '/resize');
                }
                if(!File::move($tmpPath . '/' . $image, $dest . '/' . $image)){
                    continue;
                }
                foreach($prefixes as $prefix){
                    if(is_file($tmpPath . '/resize/' . $resized($image, $prefix))){
                        File::move($tmpPath . '/resize/' . $resized($image, $prefix), $dest . '/resize/' . $resized($image, $prefix));
                    }
                }
            }elseif(!is_file(JPATH_ROOT . '/' . GalleryHelper::path($image, $articleId))){
                continue;
            }

            if(!in_array($image, $keep, true)){
                $keep[]         = $image;
                $keepTitles[]   = isset($titles[$i]) && is_scalar($titles[$i]) ? trim(strip_tags((string) $titles[$i])) : '';
            }
        }

        // Remove the images the editor took out of the gallery
        if(is_dir($dest)){
            foreach(Folder::files($dest, '.', false, false) as $file){
                if(in_array($file, $keep, true) || GalleryHelper::cleanImage($file) === ''){
                    continue;
                }
                File::delete($dest . '/' . $file);
                foreach($prefixes as $prefix){
                    if(is_file($dest . '/resize/' . $resized($file, $prefix))){
                        File::delete($dest . '/resize/' . $resized($file, $prefix));
                    }
                }
            }
        }

        if($tmpPath !== '' && is_dir($tmpPath)){
            Folder::delete($tmpPath);
        }

        $featured   = GalleryHelper::cleanImage($input -> getString('image_featured', ''));

        // __save() merges with what is stored, so every key is always written
        $this -> __save($data, array(
            'url'       => $keep,
            'caption'   => $keepTitles,
            'featured'  => in_array($featured, $keep, true) ? $featured : ($keep[0] ?? ''),
        ));
    }

    public function delete(&$article){
        if(is_object($article) && !empty($article -> id) && (int) $article -> id > 0){
            $folder = JPATH_ROOT . '/' . GalleryHelper::IMAGE_FOLDER . '/' . (int) $article -> id;

            if(is_dir($folder)){
                Folder::delete($folder);
            }
        }
    }
}
