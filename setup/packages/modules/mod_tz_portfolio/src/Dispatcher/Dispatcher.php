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

namespace TemPlaza\Component\TZ_Portfolio\Module\Portfolio\Site\Dispatcher;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\WebAsset\WebAssetManager;
use Joomla\Input\Input;
use TemPlaza\Component\TZ_Portfolio\Administrator\Extension\TZ_PortfolioComponent;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;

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

        $data   = parent::getLayoutData();
        $helper = $this -> getHelperFactory()-> getHelper('PortfolioHelper', $data);

        /**
         * Load styles and scripts of com_tz_portfolio to use this module
         * @var WebAssetManager $wa
         * */
        $wa     = $this->getApplication() -> getDocument() -> getWebAssetManager();

        $module = $data['module'];

        $wa -> getRegistry() -> addExtensionRegistryFile('com_tz_portfolio');
        $wa -> registerScript($module -> module.'.resize', Uri::base().'/media/'.$module -> module);
//        $wa -> usePreset('com_tz_portfolio.uikit');

        // "Load Style": add the compiled CSS of the chosen TZ Portfolio style (or the default style)
        if($data['params'] -> get('load_style', 0)){
            $tplId      = (int) $data['params'] -> get('template_id', 0);
            $template   = $tplId ? TZ_PortfolioTemplate::getTemplateById($tplId) : TZ_PortfolioTemplate::getTemplate(true);

            if($template && !empty($template -> template)
                && $cssRelativePath = TZ_PortfolioTemplate::getCssStyleName($template -> template,
                    $data['params'], $template -> params -> get('colors', array()))){
                $wa -> registerAndUseStyle('com_tz_portfolio.style.'.$template -> template,
                    COM_TZ_PORTFOLIO_MEDIA_BASE.'/css/'.$cssRelativePath, array('version' => 'auto'));
            }
        }

        $data['list'] = $helper -> getList($data['params'], $this->getApplication());

        $data['tags']       = $helper -> getTagsByArticle($data['params'], $this->getApplication());
        $data['categories'] = $helper -> getCategoriesByArticle($data['params'], $this->getApplication());

        $show_filter = $data['params'] -> get('show_filter',1);

        if($show_filter) {
            $data['filter_tag'] = $helper -> getTagsFilterByArticle($data['params'], $this->getApplication());
            $data['filter_cat'] = $helper -> getCategoriesFilterByArticle($data['params'], $this->getApplication());
        }

        return $data;
    }

//    public function dispatch()
//    {
////        $wa     = Factory::getDocument() -> getWebAssetManager();
////        $wa -> usePreset('com_tz_portfolio.uikit');
//
//        parent::dispatch();
//    }
}
