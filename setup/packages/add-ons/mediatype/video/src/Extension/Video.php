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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Video\Extension;

use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;
use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Video\Site\Helper\VideoHelper;

defined('_JEXEC') or die;

/**
 * Video media type: a YouTube or Vimeo video or an embed code, with a thumbnail.
 */
class Video extends AddOn
{
    protected $autoloadLanguage = true;

    public function onContentDisplayMediaType($context, &$article, $params, $page = 0, $layout = null){
        if($article){
            // For the module layout; the views prepare the video themselves
            $this -> setVariable('video', isset($article -> media -> video) && $params
                ? VideoHelper::prepare($article -> media -> video, $params) : null);
            $this -> setVariable('item', $article);

            // The add-on has article, portfolio and date views: other listings show the video like the portfolio view
            if(in_array($context, array('com_tz_portfolio.tags', 'com_tz_portfolio.users',
                'com_tz_portfolio.featured', 'com_tz_portfolio.search'))){
                $context    = 'com_tz_portfolio.portfolio';
            }

            return parent::onContentDisplayMediaType($context, $article, $params, $page, $layout);
        }
    }
}
