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

//no direct access
defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;

$app            = Factory::getApplication();
$upper_limit    = $app -> getLanguage() -> getUpperLimitSearchWord();
$params         = $this -> params;
$mnuActive      = $app -> getMenu() -> getActive();
$itemId         = $mnuActive ? (int) $mnuActive -> id : 0;
$actionUrl      = Route::_('index.php?option=com_tz_portfolio' . ($itemId ? '&Itemid=' . $itemId : ''));
$resetUrl       = Route::_('index.php?option=com_tz_portfolio&view=search' . ($itemId ? '&Itemid=' . $itemId : ''));

// Field groups that have something to show
$groups = array();
if($advFilterFields = $this -> advFilterFields){
    foreach($advFilterFields as $group){
        if(empty($group -> fields)){
            continue;
        }
        $inputs = array();
        foreach($group -> fields as $field){
            if($searchinput = $field -> getSearchInput()){
                $inputs[]   = $searchinput;
            }
        }
        if(count($inputs)){
            $group -> inputs    = $inputs;
            $groups[]           = $group;
        }
    }
}

// Open the filter panel when a filter is in use
$activeFilters  = array_filter((array) $app -> input -> get('fields', array(), 'array'), function($value){
    return is_array($value) ? count(array_filter($value, 'strlen')) > 0 : (string) $value !== '';
});
$useTabs    = $params -> get('show_s_gfield_title', 1) && count($groups) > 1;
?>
<form id="searchForm" class="tp-search__form" action="<?php echo $actionUrl; ?>" method="post">
    <div class="tp-search__bar">
        <div class="tp-search__field">
            <span class="fas fa-magnifying-glass" aria-hidden="true"></span>
            <label for="search-searchword" class="visually-hidden"><?php echo Text::_('COM_TZ_PORTFOLIO_SEARCH_KEYWORD'); ?></label>
            <input type="search" name="searchword" id="search-searchword" size="30" maxlength="<?php echo $upper_limit; ?>"
                   placeholder="<?php echo $this -> escape(rtrim(Text::_('COM_TZ_PORTFOLIO_SEARCH_KEYWORD'), ': ')); ?>"
                   value="<?php echo $this->escape($this->state -> get('filter.searchword')); ?>" />
        </div>
        <?php if($params -> get('show_search_category',0)) { ?>
            <div class="tp-search__category">
                <label class="visually-hidden" for="catid"><?php echo Text::_('COM_TZ_PORTFOLIO_FILTER_CATEGORY'); ?></label>
                <select name="id" class="form-select" id="catid">
                    <?php echo HTMLHelper::_('select.options', $this->catOptions, 'value', 'text',
                        $this->state->get('filter.category_id')); ?>
                </select>
            </div>
        <?php } ?>
        <button type="submit" class="tp-search__submit">
            <span class="fas fa-magnifying-glass" aria-hidden="true"></span>
            <?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?>
        </button>
    </div>

    <?php if(count($groups)){ ?>
        <details class="tp-search__filters"<?php echo count($activeFilters) ? ' open' : ''; ?>>
            <summary>
                <span class="fas fa-sliders" aria-hidden="true"></span>
                <?php echo Text::_('COM_TZ_PORTFOLIO_SEARCH_FILTERS'); ?>
                <?php if(count($activeFilters)){ ?>
                    <span class="tp-search__filters-count"><?php echo count($activeFilters); ?></span>
                <?php } ?>
            </summary>
            <div class="tp-search__filters-body">
                <?php
                if($useTabs){
                    echo HTMLHelper::_('uitab.startTabSet', 'tp-search-groups', array('active' => 'tp-search-group-' . $groups[0] -> id));
                }
                foreach($groups as $group){
                    if($useTabs){
                        echo HTMLHelper::_('uitab.addTab', 'tp-search-groups', 'tp-search-group-' . $group -> id, $this -> escape($group -> name));
                    }
                    ?>
                    <div class="tp-search__fields">
                        <?php foreach($group -> inputs as $input){ ?>
                            <div class="tp-search__fieldbox"><?php echo $input; ?></div>
                        <?php } ?>
                    </div>
                    <?php
                    if($useTabs){
                        echo HTMLHelper::_('uitab.endTab');
                    }
                }
                if($useTabs){
                    echo HTMLHelper::_('uitab.endTabSet');
                }
                ?>
                <div class="tp-search__filter-actions">
                    <a class="tp-search__reset" href="<?php echo $resetUrl; ?>"><?php echo Text::_('JSEARCH_FILTER_CLEAR'); ?></a>
                    <button type="submit" class="tp-search__submit tp-search__submit--small">
                        <?php echo Text::_('COM_TZ_PORTFOLIO_SEARCH_APPLY_FILTERS'); ?>
                    </button>
                </div>
            </div>
        </details>
    <?php } ?>
    <input type="hidden" name="task" value="search.search" />
</form>
