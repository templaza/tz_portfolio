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

namespace TemPlaza\Component\TZ_Portfolio\Administrator\View\Dashboard;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\Helpers\Sidebar;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Helper\AddonsHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Helper\StylesHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Helper\TZ_PortfolioHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Helper\ToolbarHelper as TZ_PortfolioToolbarHelper;

/**
 * Dashboard view.
 *
 * @package		Joomla.Administrator
 * @subpakage	TZ.Portfolio
 */
class HtmlView extends BaseHtmlView {
//    protected $xml;

    /* @since 2.2.7 */
    protected $license;

    protected $info;

    /* @since 5.0.0 */
    protected $showMigrate  = false;

    /* @since 5.0.0 */
    protected $hasPlusData  = false;

    /* @since 5.0.0 */
    protected $stats;

    /* @since 5.0.0 */
    protected $recentArticles   = array();

    /* @since 5.0.0 */
    protected $addonsInstalled  = 0;

    /* @since 5.0.0 */
    protected $stylesInstalled  = 0;

    /**
     * Display the view.
     */
    public function display($tpl = null) {

        $this -> info   = $this -> get('Information');

        // Offer the migration when TZ Portfolio+ data exists and TZ Portfolio is still empty
        if ($this -> getCurrentUser() -> authorise('core.admin', 'com_tz_portfolio')) {
            $migrate    = Factory::getApplication() -> bootComponent('com_tz_portfolio') -> getMVCFactory()
                -> createModel('Migrate', 'Administrator', array('ignore_request' => true));

            $this -> hasPlusData    = $migrate && $migrate -> hasSource();
            $this -> showMigrate    = $this -> hasPlusData && !$migrate -> hasTargetData();
        }

        $this -> license    = $this -> get('License');

        $user   = $this -> getCurrentUser();

        $this -> stats  = $this -> get('ContentStats');

        if ($user -> authorise('core.manage.article', 'com_tz_portfolio')) {
            $this -> recentArticles = $this -> getModel() -> getRecentArticles(5);
        }

        $this -> addonsInstalled    = (int) AddonsHelper::getTotal();
        $this -> stylesInstalled    = (int) StylesHelper::getTotal();

        $this -> document -> getWebAssetManager() -> useStyle('com_tz_portfolio.dashboard');

        // We don't need toolbar in the modal window.
        if ($this -> getLayout() !== 'modal') {
            $this -> addToolbar();
        }

        parent::display($tpl);
    }

    /**
     * Add the page title and toolbar.
     *
     * @since	1.6
     */
    protected function addToolbar()
    {
        $user   = $this -> getCurrentUser();

        ToolbarHelper::title(Text::_('COM_TZ_PORTFOLIO_DASHBOARD'), 'home-2');

        // The Migrate view stays reachable after the first migration, as long as TZ Portfolio+ data exists
        if ($this -> hasPlusData) {
            ToolbarHelper::link(Route::_('index.php?option=com_tz_portfolio&view=migrate'),
                Text::_('COM_TZ_PORTFOLIO_MIGRATE_OPEN'), 'upload');
        }

        if ($user->authorise('core.admin', 'com_tz_portfolio')
            || $user->authorise('core.options', 'com_tz_portfolio')) {
            ToolbarHelper::preferences('com_tz_portfolio');
        }

        ToolbarHelper::help('JHELP_CONTENT_ARTICLE_MANAGER',false,
            'https://tzportfolio.com/document.html?tmpl=component');

        TZ_PortfolioToolbarHelper::customHelp('https://www.youtube.com/channel/UCrLN8LMXTyTahwDKzQ-YOqg/videos'
            ,'COM_TZ_PORTFOLIO_VIDEO_TUTORIALS', 'youtube', 'youtube');

        ToolbarHelper::link('javascript:', Text::_('COM_TZ_PORTFOLIO_INTRO_GUIDE'), 'support');

        Sidebar::setAction('index.php?option=com_tz_portfolio&view=dashboard');
//        JHtmlSidebar::setAction('index.php?option=com_tz_portfolio&view=dashboard');

    }

    /**
     * Display quick icon button.
     *
     * @param	string	$link
     * @param	string	$image
     * @param	string	$text
     */
    protected function _quickIcon($link, $image, $text) {
        $button	= array(
            'link'	=> Route::_($link),
//            'image'	=> 'administrator/components/com_tz_portfolio/assets/' . $image,
            'image'	=> $image,
            'text'	=> Text::_($text)
        );

        $this->button	= $button;
        echo $this->loadTemplate('button');
    }
}