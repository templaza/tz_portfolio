<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    DuongTVTemPlaza

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://tzportfolio.com

# Technical Support:  Forum - https://github.com/templaza/tz_portfolio/issues/

# Family website: http://templaza.com

# Family Support: Forum - https://templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Vote\Site\Controller;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnController;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

defined('_JEXEC') or die;

class DisplayController extends AddOnController {
    public function display($cachable = false, $urlparams = array())
    {
        $wa = Factory::getApplication() -> getDocument() -> getWebAssetManager();

        if(!$wa -> assetExists('style', 'com_tz_portfolio.addon.content.vote')){
            $wa -> registerStyle('com_tz_portfolio.addon.content.vote', TZ_PortfolioUri::root()
                . '/add-ons/content/vote/css/vote.css');
        }
        if(!$wa -> assetExists('script', 'com_tz_portfolio.addon.content.vote')){
            $wa -> registerScript('com_tz_portfolio.addon.content.vote', TZ_PortfolioUri::root()
                . '/add-ons/content/vote/js/vote.tz_portfolio.js',
                array('version' => 'auto', 'relative' => true), [], ['jquery']);
        }
        $wa -> useStyle('com_tz_portfolio.addon.content.vote')
            -> useScript('com_tz_portfolio.addon.content.vote');

        return parent::display($cachable, $urlparams);
    }
}