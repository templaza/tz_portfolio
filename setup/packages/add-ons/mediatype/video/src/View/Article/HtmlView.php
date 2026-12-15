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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Video\Site\View\Article;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Video\Site\Helper\VideoHelper;

/**
 * Shows the video of an article, and its thumbnail in the related articles.
 */
class HtmlView extends BaseHtmlView
{
    protected $item     = null;
    protected $params   = null;
    protected $video    = null;

    public function display($tpl = null){
        $model      = $this -> getModel();
        $related    = $this -> getLayout() === 'related';

        $this -> params = $model -> getState('params');
        $this -> item   = $model -> getItem();
        $this -> video  = null;

        if($this -> item && isset($this -> item -> media -> video)){
            $this -> video  = VideoHelper::prepare($this -> item -> media -> video, $this -> params, array(
                'size'  => $related ? 'mt_video_related_thumb_size' : 'mt_video_thumbnail_size',
            ));
        }

        if($this -> video && !$related && $this -> video -> thumbnail !== ''){
            // The thumbnail is the image of the article when it is shared
            $doc    = Factory::getApplication() -> getDocument();
            $url    = VideoHelper::thumbnailUrl($this -> video -> thumbnail);

            $doc -> setMetaData('og:image', $url, 'property');
            $doc -> setMetaData('twitter:image', $url);
        }

        parent::display($tpl);
    }
}
