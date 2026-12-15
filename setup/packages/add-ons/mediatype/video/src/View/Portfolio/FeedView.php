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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Video\Site\View\Portfolio;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Video\Site\Helper\VideoHelper;

/**
 * In a feed the thumbnail of the video is added before the description of the article.
 */
class FeedView extends BaseHtmlView
{
    protected $item     = null;
    protected $params   = null;

    public function display($tpl = null){
        $model  = $this -> getModel();
        $item   = $this -> item ?: $model -> getItem();

        $this -> params = $model -> getState('params');

        if(!$item || !isset($item -> media -> video) || !$this -> params -> get('mt_video_show_feed_image', 1)){
            return;
        }

        $video  = VideoHelper::prepare($item -> media -> video, $this -> params, array('size' => 'mt_video_feed_size'));

        if($video && $video -> thumbnail !== ''){
            $item -> description    = '<p>' . VideoHelper::renderThumbnail($video, (string) ($item -> title ?? '')) . '</p>'
                . ($item -> description ?? '');
        }
    }
}
