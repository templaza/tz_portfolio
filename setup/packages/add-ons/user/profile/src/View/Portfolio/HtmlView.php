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


namespace TemPlaza\Component\TZ_Portfolio\AddOn\User\Profile\Site\View\Portfolio;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

/**
 * Portfolio view class.
 */
class HtmlView extends BaseHtmlView
{

    protected $params;
    protected $authorAbout;

    public function display($tpl = null){
        $state                  = $this -> get('State');
        $params                 = $state ? $state -> get('params') : null;
        $this -> params         = $params instanceof Registry ? $params : new Registry($params);
        $this -> authorAbout    = $this -> get('AuthorAbout');

        if($this -> authorAbout){
            Factory::getApplication() -> getDocument() -> getWebAssetManager() -> registerAndUseStyle('com_tz_portfolio.addon.user.profile',
                TZ_PortfolioUri::root() . '/add-ons/user/profile/css/style.css', ['version' => 'auto']);
        }

        return parent::display($tpl);
    }
}
