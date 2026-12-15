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

namespace TemPlaza\Component\TZ_Portfolio\Module\FlexGrid\Site\Dispatcher;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;

/**
 * Dispatcher of mod_tz_portfolio_flex_grid.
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
        $helper = $this -> getHelperFactory() -> getHelper('FlexGridHelper', $data);

        $data['list']   = $helper -> getList($params, $app);

        if (!count($data['list'])) {
            return false;
        }

        $data['moduleclass_sfx']    = htmlspecialchars((string) $params -> get('moduleclass_sfx', ''), ENT_QUOTES, 'UTF-8');
        $data['categories']         = $helper -> getCategoriesByArticle($data['list']);
        $data['tags']               = $helper -> getTagsByArticle($data['list'], $params);
        $data['filter']             = array();

        if ($params -> get('show_filter', 1)) {
            $data['filter'] = $params -> get('tz_filter_type', 'categories') === 'tags'
                ? $helper -> getTagsFilter($data['list']) : $helper -> getCategoriesFilter($data['list']);
        }

        $wa = $app -> getDocument() -> getWebAssetManager();
        $wa -> getRegistry() -> addExtensionRegistryFile('com_tz_portfolio');
        $wa -> getRegistry() -> addExtensionRegistryFile('mod_tz_portfolio_flex_grid');
        $wa -> useStyle('fontawesome');
        $wa -> useStyle('mod_tz_portfolio_flex_grid') -> useScript('mod_tz_portfolio_flex_grid');

        if ($params -> get('show_lightbox', 1)) {
            $wa -> useScript('jquery')
                -> useStyle('com_tz_portfolio.fancybox')
                -> useScript('com_tz_portfolio.fancybox');
        }

        return $data;
    }
}
