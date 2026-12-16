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

class TZ_PortfolioSetupControllerInstall extends TZ_PortfolioSetupControllerLegacy
{
    public function extract(){

        // Test if package really exists
        if (!file_exists(COM_TZ_PORTFOLIO_SETUP_PACKAGES)) {
            $this->setInfo('COM_TZ_PORTFOLIO_SETUP_ERROR_PACKAGE_DOESNT_EXIST', false);
            return $this->output();
        }

        $this->setInfo('COM_TZ_PORTFOLIO_SETUP_EXTRACT_SUCCESS', true, array('path' => COM_TZ_PORTFOLIO_SETUP_PACKAGES));
        return $this->output();
    }
}