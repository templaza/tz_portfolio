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

use Joomla\Filesystem\File;
use Joomla\CMS\Language\Text;
use Joomla\Filesystem\Folder;

class TZ_PortfolioSetupControllerInstall_Copy extends TZ_PortfolioSetupControllerLegacy
{

    /**
     * Responsible to copy the necessary files over.
     *
     * @since	2.2.7
     * @access	public
     */
    public function initialize()
    {
        // Get which type of data we should be copying
        $type = $this->input->get('type', '');

        // Get the temporary path from the server.
        $tmpPath = $this->input->get('path', '', 'default');

        // Get the path to the zip file
        $archivePath = $tmpPath . '/' . $type . '.zip';

        // Where the extracted items should reside
        $path = $tmpPath . '/' . $type;

        if(file_exists($archivePath)){
            // Extract the admin folder
            $state = $this->tppExtract($archivePath, $path);

            if (!$state) {
                $this->setInfo(Text::sprintf('COM_TZ_PORTFOLIO_SETUP_COPY_ERROR_UNABLE_EXTRACT', $type), false);
                return $this->output();
            }
        }

        // Construct the target path first.
        if ($type == 'admin') {
            $target = JPATH_ADMINISTRATOR . '/components/com_tz_portfolio';
        }

        if ($type == 'site') {
            $target = JPATH_ROOT . '/components/com_tz_portfolio';
        }

        if ($type == 'media') {
            $target = JPATH_ROOT . '/media';
        }

        list($totalFiles, $totalFolders) = $this->copyFiles($path, $target);

        // The web services belong to the site part, but Joomla looks for them in its api folder
        if ($type == 'site' && is_dir($tmpPath . '/api') && is_dir(JPATH_API)) {
            list($apiFiles, $apiFolders) = $this->copyFiles($tmpPath . '/api', JPATH_API . '/components/com_tz_portfolio');

            $totalFiles   += $apiFiles;
            $totalFolders += $apiFolders;
        }

        // Remove the files that this version no longer ships
        $this->removeObsoleteFiles($type);

        $result = $this->getResultObj(Text::sprintf('COM_TZ_PORTFOLIO_SETUP_COPY_FILES_SUCCESS', $totalFiles, $totalFolders), true);

        return $this->output($result);
    }

    /**
     * Copy everything in a folder to another folder.
     *
     * @param   string  $path    The folder to copy from.
     * @param   string  $target  The folder to copy to. It is created when it does not exist.
     *
     * @return  integer[]  The number of files and folders that were copied.
     *
     * @since   5.1.0
     */
    protected function copyFiles($path, $target)
    {
        $files      = Folder::files($path, '.', false, true);
        $folders    = Folder::folders($path, '.', false, true);

        if (!is_dir($target)) {
            Folder::create($target);
        }

        foreach ($files as $file) {
            File::copy($file, $target . '/' . basename($file));
        }

        foreach ($folders as $folder) {
            Folder::copy($folder, $target . '/' . basename($folder), '', true);
        }

        return array(count($files), count($folders));
    }

    /**
     * Delete the files of older versions that are not shipped any more, so
     * an upgrade leaves the same files as a new install.
     *
     * @param   string  $type  The package that was copied (admin, site or media).
     *
     * @since   5.0.0
     */
    protected function removeObsoleteFiles($type)
    {
        $obsolete   = array(
            // UIkit was replaced by the tp-* layout layer (css/grid.css, js/tp-portfolio.js) in 5.0.0
            'admin' => array(
                JPATH_ADMINISTRATOR . '/components/com_tz_portfolio/src/Library/Helper/UIkitHelper.php',
            ),
            'media' => array(
                JPATH_ROOT . '/media/com_tz_portfolio/css/uikit.css',
                JPATH_ROOT . '/media/com_tz_portfolio/css/uikit.min.css',
                JPATH_ROOT . '/media/com_tz_portfolio/css/uikit-rtl.css',
                JPATH_ROOT . '/media/com_tz_portfolio/css/uikit-rtl.min.css',
                JPATH_ROOT . '/media/com_tz_portfolio/js/uikit.js',
                JPATH_ROOT . '/media/com_tz_portfolio/js/uikit.min.js',
                JPATH_ROOT . '/media/com_tz_portfolio/js/uikit-icons.js',
                JPATH_ROOT . '/media/com_tz_portfolio/js/uikit-icons.min.js',
            ),
        );

        if (empty($obsolete[$type])) {
            return;
        }

        foreach ($obsolete[$type] as $file) {
            if (is_file($file)) {
                File::delete($file);
            }
        }
    }
}
