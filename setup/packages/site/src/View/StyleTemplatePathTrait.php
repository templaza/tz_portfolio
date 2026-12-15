<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    DuongTVTemPlaza

# Copyright: Copyright (C) 2011-2026 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://tzportfolio.com

# Technical Support:  Forum - https://github.com/templaza/tz_portfolio/issues/

# Family website: http://templaza.com

# Family Support: Forum - https://templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\Site\View;

// No direct access.
defined('_JEXEC') or die;

use Joomla\Filesystem\Path;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;

/**
 * Lets the current TZ Portfolio style override the layouts of a component view.
 *
 * Lookup order, from highest to lowest priority:
 *  1. templates/{template}/html/com_tz_portfolio/styles/{style}/{layout}/{view}/
 *  2. templates/{template}/html/com_tz_portfolio/{view}/   (Joomla's own override)
 *  3. components/com_tz_portfolio/styles/{style}/html/com_tz_portfolio/{layout}/{view}/
 *  4. components/com_tz_portfolio/tmpl/{view}/
 */
trait StyleTemplatePathTrait
{
    /**
     * @var bool True once the style paths have been added.
     */
    protected $tpStylePathsAdded = false;

    public function loadTemplate($tpl = null)
    {
        $this -> addStyleTemplatePaths();

        return parent::loadTemplate($tpl);
    }

    protected function addStyleTemplatePaths()
    {
        if($this -> tpStylePathsAdded){
            return;
        }
        $this -> tpStylePathsAdded  = true;

        $template   = TZ_PortfolioTemplate::getTemplate(true);
        if(!$template || empty($template -> paths) || !isset($this -> _path['template'])){
            return;
        }

        $view   = strtolower($this -> getName());
        $paths  = $this -> _path['template'];

        // Style folder of the component: just above the core tmpl folder.
        if(!empty($template -> base_path)){
            $stylePath  = $this -> normalizeTemplatePath($template -> base_path . '/' . $view);
            if(is_dir($stylePath) && !in_array($stylePath, $paths)){
                $corePath   = $this -> normalizeTemplatePath($this -> _basePath . '/tmpl/' . $view);
                $index      = array_search($corePath, $paths);
                if($index === false){
                    $paths[]    = $stylePath;
                }else{
                    array_splice($paths, $index, 0, [$stylePath]);
                }
            }
        }

        // Style folder in the Joomla template: highest priority.
        if(!empty($template -> jpath_base)){
            $jStylePath = $this -> normalizeTemplatePath($template -> jpath_base . '/' . $view);
            if(is_dir($jStylePath) && !in_array($jStylePath, $paths)){
                array_unshift($paths, $jStylePath);
            }
        }

        $this -> _path['template']  = $paths;
    }

    protected function normalizeTemplatePath($path)
    {
        $path   = Path::clean(trim($path));
        if(substr($path, -1) !== DIRECTORY_SEPARATOR){
            $path  .= DIRECTORY_SEPARATOR;
        }
        return $path;
    }
}
