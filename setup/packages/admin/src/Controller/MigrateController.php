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

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

/**
 * Copies the TZ Portfolio+ data to TZ Portfolio (view "migrate").
 *
 * @since   5.0.0
 */
class MigrateController extends BaseController
{
    public function run()
    {
        $this -> checkToken();

        $app    = $this -> app;

        if (!$app -> getIdentity() -> authorise('core.admin', 'com_tz_portfolio')) {
            throw new \Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this -> setRedirect(Route::_('index.php?option=com_tz_portfolio&view=migrate', false));

        /** @var \TemPlaza\Component\TZ_Portfolio\Administrator\Model\MigrateModel $model */
        $model  = $this -> getModel('Migrate', 'Administrator', array('ignore_request' => true));

        try {
            $report = $model -> migrate((bool) $this -> input -> getInt('replace', 0));

            $app -> setUserState('com_tz_portfolio.migrate.report', $report);
            $this -> setMessage(Text::_('COM_TZ_PORTFOLIO_MIGRATE_SUCCESS'));
        } catch (\Throwable $e) {
            $this -> setMessage(Text::sprintf('COM_TZ_PORTFOLIO_MIGRATE_ERROR', $e -> getMessage()), 'error');
        }

        return true;
    }

    /**
     * Switch the site menu items of TZ Portfolio+ to TZ Portfolio.
     */
    public function menus()
    {
        $this -> checkToken();

        $app    = $this -> app;

        if (!$app -> getIdentity() -> authorise('core.admin', 'com_tz_portfolio')
            || !$app -> getIdentity() -> authorise('core.edit', 'com_menus')) {
            throw new \Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this -> setRedirect(Route::_('index.php?option=com_tz_portfolio&view=migrate', false));

        /** @var \TemPlaza\Component\TZ_Portfolio\Administrator\Model\MigrateModel $model */
        $model  = $this -> getModel('Migrate', 'Administrator', array('ignore_request' => true));

        try {
            $report = $model -> migrateMenuItems();

            $app -> setUserState('com_tz_portfolio.migrate.report', $report);
            $this -> setMessage(Text::_('COM_TZ_PORTFOLIO_MIGRATE_MENUS_SUCCESS'));
        } catch (\Throwable $e) {
            $this -> setMessage(Text::sprintf('COM_TZ_PORTFOLIO_MIGRATE_ERROR', $e -> getMessage()), 'error');
        }

        return true;
    }
}
