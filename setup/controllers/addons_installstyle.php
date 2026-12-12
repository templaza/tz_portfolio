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
use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioInstaller;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

class TZ_PortfolioSetupControllerAddons_InstallStyle extends TZ_PortfolioSetupControllerLegacy
{
    protected $extensionProtected   = array();

    public function __construct(array $config = array())
    {
        parent::__construct($config);

        $this -> extensionProtected = array(
            'system',
            'elegant'
        );
    }

    public function install()
	{
		// Get a list of folders in the module and plugins.
		$path = $this->input->get('path', '', 'default');

		// Determines which module to install on the site
		$style = $this->input->get('style', '', 'cmd');
			
		// Construct the absolute path to the module
		$absolutePath = $path . '/' . $style;

		// Try to install the module now.
		$state = $this->installStyle($style, $absolutePath);

		TZ_PortfolioTemplate::loadLanguage($style);

        $lang   = Factory::getApplication() -> getLanguage();
        $key    = 'TZ_PORTFOLIO_TPL_'.$style;
        if(!$lang -> hasKey('TZ_PORTFOLIO_TPL_'.$style)){
            $key    = 'TZ_PORTFOLIO_PLUS_TPL_'.$style;
        }

        $this->setInfo(Text::sprintf('Style %1$s installed on the site', Text::_($key)), true);
		return $this->output();
	}

	public function installStyle($element, $path)
	{

        // Get TZ Portfolio Plus's installer instance
        $installer    = TZ_PortfolioInstaller::getInstance();

        // Prevent any output from the installer
        ob_start();

        // Install the plugin now
        $state = $installer->install($path);

        ob_end_clean();

        // Set protected style
        if(in_array($element, $this -> extensionProtected)) {
            $this->setProtected($element);
        }

        // Set default style
        $this -> setDefaultStyle($element);

        return $state;
	}

	/**
	 * Make the style's default layout ("<style> - Default") the default layout after a fresh install and give it the default layout builder
	 * structure when it has none, so the site renders articles with it.
	 */
    protected function setDefaultStyle($style){

        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $title  = $style.' - Default';

        // Get the layout created for this style when it was installed
        $query  = $db -> getQuery(true)
            -> select($db -> quoteName(array('id', 'layout')))
            -> from($db -> quoteName('#__tz_portfolio_plus_templates'))
            -> where($db -> quoteName('template').' = :template')
            -> bind(':template', $style)
            -> bind(':title', $title)
            // The title is translated by the style installer, so prefer "<style> - Default" but fall back to the oldest layout
            -> order('CASE WHEN '.$db -> quoteName('title').' = :title THEN 0 ELSE 1 END ASC')
            -> order($db -> quoteName('id').' ASC');
        $db -> setQuery($query, 0, 1);

        if(!$item = $db -> loadObject()){
            return false;
        }

        $id = (int) $item -> id;

        // Fill an empty layout with the default layout builder structure
        $defaultFile    = JPATH_ROOT.'/media/com_tz_portfolio/style/default.json';
        if(empty($item -> layout) && file_exists($defaultFile)){
            $layout = file_get_contents($defaultFile);

            if($layout && json_decode($layout) !== null){
                $query  = $db -> getQuery(true)
                    -> update($db -> quoteName('#__tz_portfolio_plus_templates'))
                    -> set($db -> quoteName('layout').' = :layout')
                    -> where($db -> quoteName('id').' = :id')
                    -> bind(':layout', $layout)
                    -> bind(':id', $id, ParameterType::INTEGER);
                $db -> setQuery($query) -> execute();
            }
        }

        // Keep the current default layout if it belongs to an installed style
        $query  = $db -> getQuery(true)
            -> select('COUNT(t.id)')
            -> from($db -> quoteName('#__tz_portfolio_plus_templates', 't'))
            -> join('INNER', $db -> quoteName('#__tz_portfolio_plus_extensions', 'e')
                .' ON '.$db -> quoteName('e.element').' = '.$db -> quoteName('t.template'))
            -> where($db -> quoteName('t.home').' = 1')
            -> where($db -> quoteName('t.template').' <> '.$db -> quote(''))
            -> where($db -> quoteName('e.type').' IN ('.$db -> quote('tz_portfolio-template').','
                .$db -> quote('tz_portfolio_plus-template').','.$db -> quote('tz_portfolio-style').')');
        $db -> setQuery($query);

        if($db -> loadResult()){
            return false;
        }

        // Only one layout can be the default
        $query  = $db -> getQuery(true)
            -> update($db -> quoteName('#__tz_portfolio_plus_templates'))
            -> set($db -> quoteName('home').' = 0');
        $db -> setQuery($query) -> execute();

        $query  = $db -> getQuery(true)
            -> update($db -> quoteName('#__tz_portfolio_plus_templates'))
            -> set($db -> quoteName('home').' = 1')
            -> where($db -> quoteName('id').' = :id')
            -> bind(':id', $id, ParameterType::INTEGER);
        $db -> setQuery($query) -> execute();

        return true;
    }

    protected function setProtected($style){

        if(!$style){
            return false;
        }

        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $query  = $db -> getQuery(true);

        $query -> update('#__tz_portfolio_plus_extensions');
        $query -> set('protected = 1');
        $query -> where('element='.$db -> quote($style));
        $query -> where('type='.$db -> quote('tz_portfolio_plus-template'));
        $db -> setQuery($query);
        $db -> execute();

        $query -> clear();
        $query -> update('#__tz_portfolio_plus_templates');
        $query -> set('protected = 1');
        $query -> where('template='.$db -> quote($style));
        $db -> setQuery($query);
        $db -> execute();

        return true;
    }
	
}
