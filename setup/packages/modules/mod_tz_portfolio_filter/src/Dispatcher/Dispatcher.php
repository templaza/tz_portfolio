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

namespace TemPlaza\Component\TZ_Portfolio\Module\Filter\Site\Dispatcher;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\WebAsset\WebAssetManager;
use Joomla\Input\Input;
use TemPlaza\Component\TZ_Portfolio\Administrator\Extension\TZ_PortfolioComponent;

defined('_JEXEC') or die;

/**
 * Dispatcher class for mod_tz_portfolio
 *
 */
class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    /**
     * Returns the layout data.
     *
     * @return  array
     *
     * @since   4.2.0
     */
    protected function getLayoutData()
    {
        // The component registers the "tzcategory" helper, which the category filter needs on every page
        $this->getApplication()->bootComponent('com_tz_portfolio');

        $data   = parent::getLayoutData();
        $helper = $this -> getHelperFactory()-> getHelper('FilterHelper', $data);

        /**
         * Load styles and scripts of com_tz_portfolio to use this module
         * @var WebAssetManager $wa
         * */
        $wa     = $this->getApplication() -> getDocument() -> getWebAssetManager();

        $wa -> getRegistry() -> addExtensionRegistryFile('com_tz_portfolio');

        $module = $data['module'];

//        $wa -> registerScript($module -> module.'.resize', Uri::base().'/media/'.$module -> module);

//        $data['list'] = $helper -> getList($data['params'], $this->getApplication());

        $app    = $this -> getHelperFactory();
        $params = $data['params'];

        $data['advfilter']       = $helper -> getAdvFilterFields($params);
        $data['categoryOptions'] = $helper -> getCategoriesOptions($params, $this->getApplication());

        $wa -> usePreset('com_tz_portfolio.layout');

//        $data['button_text']    = htmlspecialchars($params->get('button_text',
//            Text::_('MOD_TZ_PORTFOLIO_FILTER_SEARCHBUTTON_TEXT')), ENT_COMPAT, 'UTF-8');

//        $show_filter = $data['params'] -> get('show_filter',1);
//
//        if($show_filter) {
//            $data['filter_tag'] = $helper -> getTagsFilterByArticle($data['params'], $this->getApplication());
//            $data['filter_cat'] = $helper -> getCategoriesFilterByArticle($data['params'], $this->getApplication());
//        }

        return $data;
    }

//    public function dispatch()
//    {
////        $wa     = Factory::getDocument() -> getWebAssetManager();
//
//        parent::dispatch();
//    }
}
