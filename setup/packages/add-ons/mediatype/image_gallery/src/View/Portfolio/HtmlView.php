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
namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Image_gallery\Site\View\Portfolio;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Image_gallery\Site\Helper\GalleryHelper;

/**
 * Image gallery of an article in a listing.
 */
class HtmlView extends BaseHtmlView
{
    protected $item             = null;
    protected $params           = null;
    protected $image_gallery    = null;
    protected $sliderId         = '';
    protected $sliderOptions    = array();
    protected $lightboxButtons  = array();

    public function display($tpl = null){
        $model  = $this -> getModel();
        $params = $model -> getState('params');
        $item   = $model -> getItem();

        $this -> params = $params;
        $this -> item   = $item;

        if($item && isset($item -> media -> image_gallery)){
            $this -> image_gallery  = GalleryHelper::prepare($item -> media -> image_gallery, $item -> id,
                $params -> get('mt_cat_img_gallery_size', 'o'), $params -> get('mt_img_gallery_thumb_size', 'o'));

            // In a listing the gallery is one image, unless the "gallery" display is chosen
            if($this -> image_gallery && $params -> get('mt_img_gallery_switcher', 'image') == 'gallery'){
                $this -> sliderId       = GalleryHelper::uniqueId($item -> id);
                $this -> sliderOptions  = GalleryHelper::sliderOptions($params, false);

                GalleryHelper::useAssets(false);
            }
        }

        parent::display($tpl);
    }
}
