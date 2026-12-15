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
namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Image_gallery\Site\View\Article;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Image_gallery\Site\Helper\GalleryHelper;

/**
 * Image gallery of an article: a slider with a lightbox, or one image for related articles.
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
            $related    = $this -> getLayout() == 'related';

            $this -> image_gallery  = GalleryHelper::prepare($item -> media -> image_gallery, $item -> id,
                $params -> get($related ? 'mt_img_gallery_related_size' : 'mt_img_gallery_size', 'o'),
                $params -> get('mt_img_gallery_thumb_size', 'o'));

            if($this -> image_gallery && !$related){
                $this -> sliderId           = GalleryHelper::uniqueId($item -> id);
                $this -> sliderOptions      = GalleryHelper::sliderOptions($params);
                $this -> lightboxButtons    = GalleryHelper::lightboxButtons($params);

                GalleryHelper::useAssets(true);

                // The first image is the picture of the article when it is shared
                $doc    = Factory::getApplication() -> getDocument();
                $doc -> setMetaData('og:image', $this -> image_gallery -> url[0], 'property');
                $doc -> setMetaData('twitter:image', $this -> image_gallery -> url[0]);
            }
        }

        parent::display($tpl);
    }
}
