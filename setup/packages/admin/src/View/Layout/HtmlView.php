<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    Sonny

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://tzportfolio.com

# Technical Support:  Forum - https://github.com/templaza/tz_portfolio/issues/

# Family website: http://templaza.com

# Family Support: Forum - https://templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\Administrator\View\Layout;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Toolbar\Button\DropdownButton;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Uri\Uri;
use TemPlaza\Component\TZ_Portfolio\Administrator\Helper\AddonDatasHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Helper\TZ_PortfolioHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Helper\ToolbarHelper as TZ_PortfolioToolbarHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;

/**
 * Categories view class for the Category package.
 */
class HtmlView extends BaseHtmlView
{
    protected $state        = null;
    protected $item         = null;
    protected $form         = null;
    protected $presets      = null;
    protected $tzlayout     = null;
    protected $includeTypes = null;

    public function display($tpl=null)
    {
        Factory::getApplication() -> getLanguage() -> load('com_templates');
        $model = $this -> getModel();
        $this -> state      = $model -> getState();
        $this -> item       = $model -> getItem();
        $this -> tzlayout   = $model -> getTZLayout();
        $this -> form       = $model -> getForm();
        $this -> presets    = $model -> getPresets();

        if($includeTypes = AddonHelper::getContentTypes()) {
            $this->includeTypes = $includeTypes;
        }

        $this -> addToolbar();

        parent::display($tpl);

        /** @var \Joomla\CMS\WebAsset\WebAssetManager $wa */
        $wa = $this->document->getWebAssetManager();
        $wa -> useScript('com_tz_portfolio.layout-builder');

        // Strings of the layout builder (COM_TZ_PORTFOLIO_LB_*), read in JS through Joomla.Text._().
        foreach($this -> getBuilderStringKeys() as $key){
            Text::script($key);
        }

        $wa -> addInlineScript('
        Joomla.submitbutton = function(task) {
            var form = document.getElementById("layout-form");
            if (task == "layout.cancel" || document.formvalidator.isValid(form)) {
                Joomla.submitform(task, form);
            } else {
                alert(Joomla.Text._("JGLOBAL_VALIDATION_FORM_FAILED"));
            }
        };
        document.addEventListener("change", function(e){
            if (e.target && e.target.name === "jform[params][use_single_layout_builder]") {
                var on = e.target.value == "1";
                document.getElementById("layout_params").hidden = !on;
                document.getElementById("layout_disable").hidden = on;
            }
        });');
        Text::script('JGLOBAL_VALIDATION_FORM_FAILED');
    }

    protected function addToolbar(){

        Factory::getApplication()->input->set('hidemainmenu', true);

        $user   = $this->getCurrentUser();
        $isNew  = ($this -> item -> id == 0);
        $canDo  = ContentHelper::getActions('com_tz_portfolio');

        ToolBarHelper::title(Text::sprintf('COM_TZ_PORTFOLIO_TEMPLATES_MANAGER_TASK',
            Text::_(($isNew)?'COM_TZ_PORTFOLIO_PAGE_ADD_TEMPLATE':'COM_TZ_PORTFOLIO_PAGE_EDIT_TEMPLATE')), 'palette');

        if ($canDo->get('core.edit')) {
            ToolbarHelper::apply($this -> getName().'.apply');
            ToolbarHelper::save($this -> getName().'.save');
        }

        // If checked out, we can still save
        if (!$isNew && $user->authorise('core.edit.state', 'com_tz_portfolio')) {
            ToolbarHelper::save2copy($this -> getName().'.save2copy');
        }

        ToolbarHelper::cancel($this -> getName().'.cancel',Text::_('JTOOLBAR_CLOSE'));

        ToolbarHelper::help('JHELP_CONTENT_ARTICLE_MANAGER',false,
            'https://tzportfolio.com/document/administration/32-how-to-use-template-styles-in-tz-portfolio-plus.html?tmpl=component');

        TZ_PortfolioToolbarHelper::customHelp('https://www.youtube.com/channel/UCrLN8LMXTyTahwDKzQ-YOqg/videos'
            ,'COM_TZ_PORTFOLIO_VIDEO_TUTORIALS', 'youtube', 'youtube');
    }

    /** Elements the builder offers: core types and content add-ons, as {value, text, group}. */
    protected function getBuilderElements(): array
    {
        $core       = array_column(AddonHelper::getCoreContentTypes(), 'value');
        $meta       = array('created_date', 'published_date', 'modified_date', 'author', 'category', 'parent_category', 'hits');
        $elements   = array();
        $add        = function($type) use (&$elements, $core, $meta){
            if(!is_object($type) || empty($type -> value) || $type -> value == 'none'){
                return;
            }
            $group  = 'addon';
            if(in_array($type -> value, $core)){
                $group  = in_array($type -> value, $meta) ? 'meta' : 'content';
            }
            $elements[] = array('value' => (string) $type -> value, 'text' => strip_tags((string) $type -> text), 'group' => $group);
        };
        foreach((array) $this -> includeTypes as $type){
            if(is_array($type)){
                array_map($add, $type);
            }else{
                $add($type);
            }
        }
        return $elements;
    }

    /** Language keys the layout builder reads through Joomla.Text._(). */
    protected function getBuilderStringKeys(): array
    {
        return array(
            'COM_TZ_PORTFOLIO_LB_ADDED',
            'COM_TZ_PORTFOLIO_LB_ADDON_LAYOUT',
            'COM_TZ_PORTFOLIO_LB_ADDON_LAYOUT_HELP',
            'COM_TZ_PORTFOLIO_LB_ADDON_OUTPUT',
            'COM_TZ_PORTFOLIO_LB_ADD_COLUMN',
            'COM_TZ_PORTFOLIO_LB_ADD_INNER_ROW',
            'COM_TZ_PORTFOLIO_LB_ADVANCED',
            'COM_TZ_PORTFOLIO_LB_APPLIED',
            'COM_TZ_PORTFOLIO_LB_APPLY',
            'COM_TZ_PORTFOLIO_LB_BACKGROUND',
            'COM_TZ_PORTFOLIO_LB_BREAKPOINT',
            'COM_TZ_PORTFOLIO_LB_COLUMN',
            'COM_TZ_PORTFOLIO_LB_COLUMNS_ON',
            'COM_TZ_PORTFOLIO_LB_COL_WIDTH',
            'COM_TZ_PORTFOLIO_LB_CONTAINER',
            'COM_TZ_PORTFOLIO_LB_COPIED',
            'COM_TZ_PORTFOLIO_LB_COPY',
            'COM_TZ_PORTFOLIO_LB_COPY_FAIL',
            'COM_TZ_PORTFOLIO_LB_CSS_CLASS',
            'COM_TZ_PORTFOLIO_LB_DELETE',
            'COM_TZ_PORTFOLIO_LB_DELETED',
            'COM_TZ_PORTFOLIO_LB_DRAG_COL',
            'COM_TZ_PORTFOLIO_LB_DRAG_OR_CLICK',
            'COM_TZ_PORTFOLIO_LB_DRAG_ROW',
            'COM_TZ_PORTFOLIO_LB_DROP_HERE',
            'COM_TZ_PORTFOLIO_LB_DUPLICATE',
            'COM_TZ_PORTFOLIO_LB_EDITING',
            'COM_TZ_PORTFOLIO_LB_ELEMENT',
            'COM_TZ_PORTFOLIO_LB_ELEMENTS',
            'COM_TZ_PORTFOLIO_LB_ELEMENT_TYPE',
            'COM_TZ_PORTFOLIO_LB_EMPTY_LAYERS',
            'COM_TZ_PORTFOLIO_LB_EMPTY_TEXT',
            'COM_TZ_PORTFOLIO_LB_EMPTY_TITLE',
            'COM_TZ_PORTFOLIO_LB_FLOW',
            'COM_TZ_PORTFOLIO_LB_FLOW_HELP',
            'COM_TZ_PORTFOLIO_LB_FULL_DEFAULT',
            'COM_TZ_PORTFOLIO_LB_GAP',
            'COM_TZ_PORTFOLIO_LB_GROUP_ADDON',
            'COM_TZ_PORTFOLIO_LB_GROUP_CONTENT',
            'COM_TZ_PORTFOLIO_LB_GROUP_META',
            'COM_TZ_PORTFOLIO_LB_HIDDEN',
            'COM_TZ_PORTFOLIO_LB_HIDDEN_ON',
            'COM_TZ_PORTFOLIO_LB_HIDE_HELP',
            'COM_TZ_PORTFOLIO_LB_HIDE_ON',
            'COM_TZ_PORTFOLIO_LB_HTML_ID',
            'COM_TZ_PORTFOLIO_LB_INHERITED',
            'COM_TZ_PORTFOLIO_LB_INLINE',
            'COM_TZ_PORTFOLIO_LB_INNER_ROW',
            'COM_TZ_PORTFOLIO_LB_INSPECTOR',
            'COM_TZ_PORTFOLIO_LB_INTO_COLUMN',
            'COM_TZ_PORTFOLIO_LB_IN_USE',
            'COM_TZ_PORTFOLIO_LB_JSON',
            'COM_TZ_PORTFOLIO_LB_JSON_HELP',
            'COM_TZ_PORTFOLIO_LB_JSON_TITLE',
            'COM_TZ_PORTFOLIO_LB_LAYERS',
            'COM_TZ_PORTFOLIO_LB_LAYOUT',
            'COM_TZ_PORTFOLIO_LB_LIBRARY',
            'COM_TZ_PORTFOLIO_LB_LINK',
            'COM_TZ_PORTFOLIO_LB_LINK_HOVER',
            'COM_TZ_PORTFOLIO_LB_LOAD_ERROR',
            'COM_TZ_PORTFOLIO_LB_MARGIN',
            'COM_TZ_PORTFOLIO_LB_MATCH',
            'COM_TZ_PORTFOLIO_LB_MIGRATED',
            'COM_TZ_PORTFOLIO_LB_MOVE_COLUMN',
            'COM_TZ_PORTFOLIO_LB_MOVE_UPDOWN',
            'COM_TZ_PORTFOLIO_LB_NEW_ROW',
            'COM_TZ_PORTFOLIO_LB_NEW_ROW_WITH',
            'COM_TZ_PORTFOLIO_LB_NONE',
            'COM_TZ_PORTFOLIO_LB_NOTHING_SELECTED',
            'COM_TZ_PORTFOLIO_LB_NO_MATCH',
            'COM_TZ_PORTFOLIO_LB_PADDING',
            'COM_TZ_PORTFOLIO_LB_PREVIEW',
            'COM_TZ_PORTFOLIO_LB_REDO',
            'COM_TZ_PORTFOLIO_LB_RESIZE',
            'COM_TZ_PORTFOLIO_LB_ROW',
            'COM_TZ_PORTFOLIO_LB_ROWS',
            'COM_TZ_PORTFOLIO_LB_ROW_NAME',
            'COM_TZ_PORTFOLIO_LB_ROW_NAME_HELP',
            'COM_TZ_PORTFOLIO_LB_ROW_NAME_PH',
            'COM_TZ_PORTFOLIO_LB_SAME_AS',
            'COM_TZ_PORTFOLIO_LB_SEARCH',
            'COM_TZ_PORTFOLIO_LB_SELECT_HINT',
            'COM_TZ_PORTFOLIO_LB_SELECT_PARENT',
            'COM_TZ_PORTFOLIO_LB_STACK',
            'COM_TZ_PORTFOLIO_LB_STYLE',
            'COM_TZ_PORTFOLIO_LB_TEXT_COLOR',
            'COM_TZ_PORTFOLIO_LB_UNDO',
            'COM_TZ_PORTFOLIO_LB_UP',
            'COM_TZ_PORTFOLIO_LB_USED_LEGEND',
            'COM_TZ_PORTFOLIO_LB_VISIBILITY',
            'COM_TZ_PORTFOLIO_LB_V_ALIGN',
            'COM_TZ_PORTFOLIO_LB_WIDTH',
            'COM_TZ_PORTFOLIO_LB_WIDTH_HELP'
        );
    }
}
