<?php
/*------------------------------------------------------------------------

# TZ Portfolio Plus Extension

# ------------------------------------------------------------------------

# Author:    DuongTVTemPlaza

# Copyright: Copyright (C) 2011-2019 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

// no direct access
defined('_JEXEC') or die;
use Joomla\Filesystem\Folder;

class TZ_Portfolio_PlusSetupControllerInstall extends TZ_Portfolio_PlusSetupControllerLegacy
{
    public function extract(){

        // Get the package
        $package = COM_TZ_PORTFOLIO_PLUS_SETUP_PACKAGE;

        // Construct storage path
        $storage = COM_TZ_PORTFOLIO_PLUS_SETUP_PACKAGES . '/' . $package;

        $exists = is_file($storage);

        // Test if package really exists
        if (!$exists) {
            $this->setInfo('COM_TZ_PORTFOLIO_PLUS_SETUP_ERROR_PACKAGE_DOESNT_EXIST', false);
            return $this->output();
        }

        // Remove all files in tmp
        try{
            if(is_dir(COM_TZ_PORTFOLIO_PLUS_SETUP_TMP)) {
                Folder::delete(COM_TZ_PORTFOLIO_PLUS_SETUP_TMP);
            }
        }catch (Exception $e){

        }

        // Check if the temporary folder exists
        if (!is_dir(COM_TZ_PORTFOLIO_PLUS_SETUP_TMP)) {
            Folder::create(COM_TZ_PORTFOLIO_PLUS_SETUP_TMP);
        }

        // Generate a temporary folder name
        $fileName = 'com_tz_portfolio_plus_package_' . uniqid();
        $tmp = COM_TZ_PORTFOLIO_PLUS_SETUP_TMP . '/' . $fileName;


        // Delete any folders that already exists
        if (is_dir($tmp)) {
            Folder::delete($tmp);
        }

        // Try to extract the files
        $state = $this->tppExtract($storage, $tmp);

        if (!$state) {
            $this->setInfo('COM_TZ_PORTFOLIO_PLUS_SETUP_ERROR_EXTRACT_ERRORS', false);
            return $this->output();
        }

        $this->setInfo('COM_TZ_PORTFOLIO_PLUS_SETUP_EXTRACT_SUCCESS', true, array('path' => $tmp));
        return $this->output();
    }
}