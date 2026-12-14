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

namespace TemPlaza\Component\TZ_Portfolio\Administrator\View\Migrate;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Migrate from TZ Portfolio+ view.
 *
 * @since   5.0.0
 */
class HtmlView extends BaseHtmlView
{
    protected $hasSource    = false;

    protected $hasTargetData    = false;

    protected $summary      = array();

    protected $menuItems    = array();

    protected $modules      = array();

    protected $report       = array();

    public function display($tpl = null)
    {
        if (!$this -> getCurrentUser() -> authorise('core.admin', 'com_tz_portfolio')) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        /** @var \TemPlaza\Component\TZ_Portfolio\Administrator\Model\MigrateModel $model */
        $model  = $this -> getModel();

        $this -> hasSource  = $model -> hasSource();

        if ($this -> hasSource) {
            $this -> hasTargetData  = $model -> hasTargetData();
            $this -> summary        = $model -> getSummary();
        }

        $this -> menuItems  = $model -> getMenuItems();
        $this -> modules    = $model -> getModules();

        // Result of the last run, shown once
        $app    = Factory::getApplication();
        $this -> report = (array) $app -> getUserState('com_tz_portfolio.migrate.report', array());
        $app -> setUserState('com_tz_portfolio.migrate.report', null);

        ToolbarHelper::title(Text::_('COM_TZ_PORTFOLIO_MIGRATE'), 'upload');
        ToolbarHelper::back('JTOOLBAR_BACK', 'index.php?option=com_tz_portfolio&view=dashboard');

        parent::display($tpl);
    }
}
