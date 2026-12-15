<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    TemPlaza

# Copyright: Copyright (C) 2011-2026 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://tzportfolio.com

# Technical Support:  Forum - https://github.com/templaza/tz_portfolio/issues/

# Family website: http://templaza.com

# Family Support: Forum - https://templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\Module\SingleArticle\Site\View\Article;

defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\LayoutBuilderHelper;
use TemPlaza\Component\TZ_Portfolio\Site\View\Article\HtmlView as SiteArticleView;

/**
 * The article view of TZ Portfolio, shown in a module: same layouts and Layout Builder as the article page,
 * without changing the page (title, meta data, breadcrumbs). The module can choose the layout of the style.
 */
class HtmlView extends SiteArticleView
{
    /** @var  array  Core elements of the Layout Builder */
    protected $core_types = array();

    /** @var  object|null  Style layout chosen in the module; null = the layout of the page */
    protected $moduleStyle;

    /**
     * @param   object|null  $style  A style layout from TZ_PortfolioTemplate::getTemplateById()
     */
    public function setModuleStyle($style)
    {
        $this -> moduleStyle    = $style ?: null;
    }

    /**
     * The page belongs to its menu item: no title, meta data or breadcrumbs from the module.
     */
    protected function _prepareDocument()
    {
    }

    public function generateLayout(&$article, &$params, $dispatcher)
    {
        if (!$this -> moduleStyle) {
            return parent::generateLayout($article, $params, $dispatcher);
        }

        if (!$this -> moduleStyle -> params -> get('use_single_layout_builder', 1)
            || !($layout = LayoutBuilderHelper::normalize($this -> moduleStyle -> layout))) {
            return false;
        }

        $this -> core_types = ArrayHelper::getColumn(AddonHelper::getCoreContentTypes(), 'value');
        $this -> layoutCss  = array(LayoutBuilderHelper::baseCss());

        $html   = '';
        foreach ($layout['rows'] as $row) {
            $html  .= $this -> renderLayoutRow($row, $dispatcher, false);
        }

        if ($html !== '') {
            $this -> document -> getWebAssetManager() -> addInlineStyle(implode("\n", $this -> layoutCss));
            $this -> generateLayout    .= $html;
        }

        return $this -> generateLayout;
    }

    protected function addStyleTemplatePaths()
    {
        if (!$this -> moduleStyle) {
            parent::addStyleTemplatePaths();

            return;
        }

        if ($this -> tpStylePathsAdded) {
            return;
        }
        $this -> tpStylePathsAdded  = true;

        $paths      = $this -> _path['template'];
        $corePath   = $this -> normalizeTemplatePath($this -> _basePath . '/tmpl/article');
        $stylePath  = $this -> normalizeTemplatePath($this -> moduleStyle -> base_path . '/article');
        $jStylePath = $this -> normalizeTemplatePath($this -> moduleStyle -> jpath_base . '/article');

        // Style folder of the component: just above the core tmpl folder
        if (is_dir($stylePath) && !in_array($stylePath, $paths)) {
            $index  = array_search($corePath, $paths);
            if ($index === false) {
                $paths[]    = $stylePath;
            } else {
                array_splice($paths, $index, 0, array($stylePath));
            }
        }

        // Style folder in the Joomla template: highest priority
        if (is_dir($jStylePath) && !in_array($jStylePath, $paths)) {
            array_unshift($paths, $jStylePath);
        }

        $this -> _path['template']  = $paths;
    }
}
