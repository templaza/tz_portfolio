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

// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Filesystem\Folder;
use Joomla\CMS\MVC\Controller\BaseController;

class TZ_PortfolioSetupController extends BaseController {

    protected $default_view = 'dashboard';

    public function completed(){
        $removed    = true;
        if(is_dir(COM_TZ_PORTFOLIO_SETUP_PATH)){
            $removed    = Folder::delete(COM_TZ_PORTFOLIO_SETUP_PATH);
        }

        // The setup files are gone now: answer and stop here, instead of going on
        // to render the wizard from the files that were just removed.
        header('Content-type: application/json; charset=utf-8');
        echo json_encode(array('state' => (bool) $removed));

        Factory::getApplication() -> close();
    }
}