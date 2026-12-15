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

namespace TemPlaza\Component\TZ_Portfolio\Module\SingleArticle\Site\Dispatcher;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseInterface;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;
use TemPlaza\Component\TZ_Portfolio\Module\SingleArticle\Site\Model\ArticleModel;
use TemPlaza\Component\TZ_Portfolio\Module\SingleArticle\Site\View\Article\HtmlView;

/**
 * Dispatcher of mod_tz_portfolio_single_article: shows one article as on its page, with the Layout Builder
 * of the TZ Portfolio style.
 */
class Dispatcher extends AbstractModuleDispatcher
{
    /**
     * Returns the layout data, or false when there is nothing to show.
     *
     * @return  array|false
     */
    protected function getLayoutData()
    {
        if (!ComponentHelper::isEnabled('com_tz_portfolio')) {
            return false;
        }

        $data   = parent::getLayoutData();
        $params = $data['params'];
        $id     = (int) $params -> get('article_id');

        if (!$id) {
            return false;
        }

        $app        = $this -> getApplication();
        $component  = $app -> bootComponent('com_tz_portfolio');
        $sitePath   = JPATH_SITE . '/components/com_tz_portfolio';

        // The article layouts use the language of the component
        $app -> getLanguage() -> load('com_tz_portfolio', JPATH_SITE)
            || $app -> getLanguage() -> load('com_tz_portfolio', $sitePath);

        // Options of the component, the module options win; the article options win over both (as on its page)
        $state  = clone ComponentHelper::getParams('com_tz_portfolio');
        $state -> merge($params);
        $state -> set('show_page_heading', 0);

        $db     = Factory::getContainer() -> get(DatabaseInterface::class);
        $model  = new ArticleModel(array('ignore_request' => true, 'name' => 'article', 'dbo' => $db),
            $component -> getMVCFactory());
        $model -> setDatabase($db);
        $model -> setState('article.id', $id);
        $model -> setState('article.catid', null);
        $model -> setState('list.offset', 0);
        $model -> setState('params', $state);
        $model -> setState('filter.language', Multilanguage::isEnabled());

        $user   = $app -> getIdentity();
        if (!$user -> authorise('core.edit.state', 'com_tz_portfolio') && !$user -> authorise('core.edit', 'com_tz_portfolio')) {
            $model -> setState('filter.published', 1);
            $model -> setState('filter.archived', 2);
        }

        $view   = new HtmlView(array(
            'name'          => 'article',
            'option'        => 'com_tz_portfolio',
            'base_path'     => $sitePath,
            'template_path' => array($sitePath . '/tmpl/article'),
            'layout'        => 'default',
        ));
        $view -> addTemplatePath(JPATH_THEMES . '/' . $app -> getTemplate() . '/html/com_tz_portfolio/article');
        $view -> setModel($model, true);

        if (method_exists($view, 'setDocument')) {
            $view -> setDocument($app -> getDocument());
        } else {
            $view -> document   = $app -> getDocument();
        }

        // Layout of the style chosen in the module
        $style  = null;
        if ($styleId = (int) $params -> get('template_id', 0)) {
            $style  = $this -> getStyle($styleId);
            $view -> setModuleStyle($style);
        }

        try {
            ob_start();
            $view -> display();
            $data['html']   = trim(ob_get_clean());
        } catch (\Throwable $e) {
            ob_end_clean();

            // Not found, not published or not allowed: the module shows nothing
            Log::add('mod_tz_portfolio_single_article: ' . $e -> getMessage(), Log::DEBUG, 'mod_tz_portfolio_single_article');

            return false;
        }

        if ($data['html'] === '') {
            return false;
        }

        $data['moduleclass_sfx']    = htmlspecialchars((string) $params -> get('moduleclass_sfx', ''), ENT_QUOTES, 'UTF-8');

        $this -> loadAssets($style);

        return $data;
    }

    /**
     * A style layout with the paths the view needs, or null.
     */
    protected function getStyle($id)
    {
        $style  = TZ_PortfolioTemplate::getTemplateById($id);

        if (!$style || empty($style -> template)) {
            return null;
        }

        $style  = clone $style;
        $layout = $style -> params -> get('layout', 'default');

        if (empty($style -> layout)) {
            $style -> layout    = TZ_PortfolioTemplate::getStyleDefaultLayout($style -> template);
        }

        $style -> jpath_base    = JPATH_THEMES . '/' . $this -> getApplication() -> getTemplate()
            . '/html/com_tz_portfolio/styles/' . $style -> template . '/' . $layout;

        return $style;
    }

    /**
     * CSS of TZ Portfolio and of the style, as on the article page.
     */
    protected function loadAssets($style)
    {
        $wa = $this -> getApplication() -> getDocument() -> getWebAssetManager();
        $wa -> getRegistry() -> addExtensionRegistryFile('com_tz_portfolio');
        $wa -> usePreset('com_tz_portfolio.layout')
            -> useStyle('com_tz_portfolio.site');

        $style  = $style ?: TZ_PortfolioTemplate::getTemplate(true);

        if ($style && !empty($style -> template)
            && $css = TZ_PortfolioTemplate::getCssStyleName($style -> template, $this -> getApplication() -> getParams(),
                $style -> params -> get('colors', array()))) {
            $wa -> registerAndUseStyle('com_tz_portfolio.style.' . $style -> template,
                COM_TZ_PORTFOLIO_MEDIA_BASE . '/css/' . $css, array('version' => 'auto'));
        }
    }
}
