<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    Sonny

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://tzportfolio.com

# Technical Support:  Forum - https://github.com/templaza/tz_portfolio/issues/

# Family website: http://templaza.com

# Family Support: Forum - https://templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Image\Image;
use Joomla\CMS\Session\Session;
use Joomla\Filesystem\Folder;
use Joomla\Filesystem\Path;
use Joomla\Filesystem\File;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\Registry\Registry;
use stdClass;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;

class AjaxController extends BaseController
{
    public function gallery_upload()
    {
        header('Content-Type: application/json');
        try {
            $japp   = Factory::getApplication();
            $input  = $japp -> input;

            // Uploading writes files: administrator only, with a valid token and the right to create or edit articles
            $user   = $japp -> getIdentity();
            if(!$japp->isClient('administrator') || !Session::checkToken('request')
                || (!$user -> authorise('core.create', 'com_tz_portfolio')
                    && !$user -> authorise('core.edit', 'com_tz_portfolio')
                    && !$user -> authorise('core.edit.own', 'com_tz_portfolio'))){
                throw new \RuntimeException('You are not authorized!');
            }

            // Get the uploaded file information.
            // Filter type 'raw': the image check below decides what is accepted. See JInputFiles::get.
            $userfile   =   $input->files->get('file', null, 'raw');
            $folder     =   $input->get('folder','');
            $addon_type      =   $input->get('type','');
            $addon_name       =   $input->get('name','');
            if (
                !isset($userfile['error']) ||
                is_array($userfile['error'])
            ) {
                throw new \RuntimeException('Invalid parameters.');
            }

            switch ($userfile['error']) {
                case UPLOAD_ERR_OK:
                    break;
                case UPLOAD_ERR_NO_FILE:
                    throw new \RuntimeException('No file sent.');
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    throw new \RuntimeException('Exceeded filesize limit.');
                default:
                    throw new \RuntimeException('Unknown errors.');
            }

            // The folder is the temporary one the gallery field created (uniqid('gallery_'))
            if (!preg_match('/^gallery_[a-z0-9]{6,40}$/', (string) $folder)) {
                throw new \RuntimeException('Invalid parameters.');
            }

            // Only real images, whatever the file is called
            $extension  = strtolower(File::getExt($userfile['name']));
            $basename   = ApplicationHelper::stringURLSafe(File::stripExt($userfile['name']));
            if (!in_array($extension, array('bmp', 'gif', 'jpg', 'jpeg', 'png', 'webp'), true) || $basename === ''
                || !is_uploaded_file($userfile['tmp_name']) || !@getimagesize($userfile['tmp_name'])) {
                throw new \RuntimeException('Only image files can be uploaded.');
            }

            // Build the appropriate paths.
            $filename           =   $basename . '.' . $extension;

            $config             =   Factory::getApplication()->getConfig();
            $tmp_dest           =   $config->get('tmp_path') . '/' .$folder . '/' . $filename;
            $tmp_resize_folder  =   $config->get('tmp_path') . '/' .$folder . '/resize';
            $tmp_src            =   $userfile['tmp_name'];
            if (!File::upload($tmp_src, $tmp_dest)) {
                throw new \RuntimeException('Failed to move uploaded file.');
            }

            // Resize image
            if (Folder::create($tmp_resize_folder)) {
                $addon      =   AddonHelper::getAddOn($addon_type,$addon_name);
                $params     =   new Registry($addon->params);
                // Sizes of the add-on: "gallery_size", or "<add-on name>_size" (image_gallery_size...)
                $size_param = preg_replace('/[^a-z0-9_]/', '', strtolower((string) $addon_name)) . '_size';
                if ($params && $image_size = ($params->get('gallery_size') ?: $params->get($size_param))) {
                    if($image_size && !is_array($image_size) && preg_match_all('/(\{.*?\})/',$image_size,$match)) {
                        $image_size = $match[1];
                    }
                    $image_gallery   =   new Image();

                    $image_gallery -> destroy();
                    $image_gallery -> loadFile($tmp_dest);

                    foreach ($image_size as $_size) {
                        $size = json_decode($_size);

                        $newPath = $tmp_resize_folder . DIRECTORY_SEPARATOR
                            . File::stripExt($filename)
                            . '_' . $size->image_name_prefix . '.' . File::getExt($filename);

                        // Create new ratio from new with of image size param
                        $imageProperties   = $image_gallery->getImageFileProperties($tmp_dest);
                        $newH              = ($imageProperties->height * $size->width) / ($imageProperties->width);
                        $newImage          = $image_gallery->resize($size->width, $newH);

                        // Before upload image to file must delete original file
                        if (file_exists($newPath)) {
                            // Execute delete image
                            File::delete($newPath);
                        }

                        // Generate image to file
                        if (!$newImage->toFile($newPath, $imageProperties->type)) {
                            throw new \RuntimeException('Failed to resize image!');
                        }

                    }
                } else {
                    throw new \RuntimeException('Failed to read Addon parameter.');
                }
            } else {
                throw new \RuntimeException('Failed to create resize folder!.');
            }

            // All good, send the response
            echo json_encode([
                'status' => 'ok',
                'name'  => $filename
            ]);

        } catch (\RuntimeException $e) {
            // Something went wrong, send the err message as JSON
            http_response_code(400);

            echo json_encode([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
        die();
    }
}