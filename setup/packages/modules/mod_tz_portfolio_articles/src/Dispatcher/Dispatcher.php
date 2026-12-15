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

namespace TemPlaza\Component\TZ_Portfolio\Module\Articles\Site\Dispatcher;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;

/**
 * Dispatcher of mod_tz_portfolio_articles.
 */
class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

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

        $app    = $this -> getApplication();

        // Defines the constants and namespaces of TZ Portfolio
        $app -> bootComponent('com_tz_portfolio');

        $data   = parent::getLayoutData();
        $params = $data['params'];
        $helper = $this -> getHelperFactory() -> getHelper('ArticlesHelper', $data);

        $data['list']   = $helper -> getList($params, $app);

        if (!count($data['list'])) {
            return false;
        }

        $data['moduleclass_sfx']    = htmlspecialchars((string) $params -> get('moduleclass_sfx', ''), ENT_QUOTES, 'UTF-8');
        $data['categories']         = $helper -> getCategoriesByArticle($data['list']);
        $data['tags']               = $helper -> getTagsByArticle($data['list'], $params);

        $wa = $app -> getDocument() -> getWebAssetManager();
        $wa -> getRegistry() -> addExtensionRegistryFile('com_tz_portfolio');
        $wa -> getRegistry() -> addExtensionRegistryFile('mod_tz_portfolio_articles');
        $wa -> useStyle('fontawesome');
        $wa -> useStyle('mod_tz_portfolio_articles');

        // "Load Style": the CSS of the chosen TZ Portfolio style, or of the default style
        if ($params -> get('load_style', 0)) {
            $tplId      = (int) $params -> get('template_id', 0);
            $template   = $tplId ? TZ_PortfolioTemplate::getTemplateById($tplId) : TZ_PortfolioTemplate::getTemplate(true);

            if ($template && !empty($template -> template)
                && $css = TZ_PortfolioTemplate::getCssStyleName($template -> template, $params,
                    $template -> params -> get('colors', array()))) {
                $wa -> registerAndUseStyle('com_tz_portfolio.style.' . $template -> template,
                    COM_TZ_PORTFOLIO_MEDIA_BASE . '/css/' . $css, array('version' => 'auto'));
            }
        }

        return $data;
    }
}
