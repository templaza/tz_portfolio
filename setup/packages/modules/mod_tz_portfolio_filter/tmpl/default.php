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

use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\Registry\Registry;

// Ensure we have the application instance (Joomla 6)
$app = Factory::getApplication();

// Provide safe defaults when template is inspected outside module context
if (!isset($params) || !($params instanceof Registry)) {
    $params = new Registry();
}
if (!isset($module) || !is_object($module)) {
    $module = (object) ['id' => 0];
}
if (!isset($advfilter)) {
    $advfilter = false;
}
if (!isset($categoryOptions) || !is_array($categoryOptions)) {
    $categoryOptions = [];
}

$lang               = $app->getLanguage();
$upper_limit        = $lang->getUpperLimitSearchWord();
$width              = (int) $params->get('width');
$maxlength          = $upper_limit;
$button             = $params->get('button', 0);
$imagebutton        = $params->get('imagebutton', 0);
$button_pos         = $params->get('button_pos', 'left');
$button_text        = htmlspecialchars($params->get('button_text', Text::_('MOD_TZ_PORTFOLIO_FILTER_SEARCHBUTTON_TEXT')), ENT_COMPAT, 'UTF-8');
$text               = htmlspecialchars($params->get('text', Text::_('MOD_TZ_PORTFOLIO_FILTER_SEARCHBOX_TEXT')),
    ENT_COMPAT, 'UTF-8');
$label              = htmlspecialchars($params->get('label',
    Text::_('MOD_TZ_PORTFOLIO_FILTER_LABEL_TEXT')), ENT_COMPAT, 'UTF-8');

$set_Itemid         = (int) $params->get('set_itemid', 0);
$moduleclass_sfx    = htmlspecialchars($params->get('moduleclass_sfx', ''), ENT_COMPAT, 'UTF-8');
$mitemid            = $set_Itemid > 0 ? $set_Itemid : $app->input->get('Itemid');

if ($width)
{
    $moduleclass_sfx .= ' ' . 'mod_search' . $module->id;
    $css = 'div.mod_search' . $module->id . ' input[type="search"]{ width:auto; }';
    // Use WebAssetManager when available (Joomla 6+); fallback to addStyleDeclaration
    $document = $app->getDocument();
    $wa = $document->getWebAssetManager();
    $wa->addInlineStyle($css);
    $width = ' size="' . $width . '"';
}
else
{
    $width = '';
}

$input  = $app->input;
$column     =   [];
// Field widths (css/grid.css): "column" for phones, then @s, @m, @l; "auto" sizes the field to its content
foreach (array('column' => '', 'column_sm' => '@s', 'column_md' => '@m', 'column_lg' => '@l') as $name => $bp) {
    $value  = $params -> get($name, 1);
    if ($value === 'auto') {
        $column[]   = 'tp-w-auto' . $bp;
    } elseif (in_array((int) $value, array(1, 2, 3, 4, 6), true)) {
        $column[]   = 'tp-w-1-' . (int) $value . $bp;
    }
}
$gutter     =   array('gx-1' => 'small', 'gx-2' => 'small', 'gx-3' => 'medium', 'gx-4' => 'large', 'gx-5' => 'large')[$params -> get('gutter', '')] ?? 'small';
$button_width   =   $params -> get('button_width', '') ? ' style="width:'. $params -> get('button_width', '').'px;"' : '';
?>
<div class="tz-filter<?php echo $moduleclass_sfx ?>">
    <form action="<?php echo Route::_('index.php?option=com_tz_portfolio&view=search&Itemid='.$mitemid);?>"
          method="post" class="tp-filter-form">
        <div class="tp-row tp-gap-<?php echo $gutter; ?>">
        <?php if($params -> get('show_search_word', 1)) { ?>
            <div class="<?php echo implode(' ', $column); ?>">
                <div>
                    <?php if($params -> get('show_box_label', 1)){?>
                        <label for="mod_tz_portfolio_filter-searchword" class="form-label"><?php echo $label ?></label>
                    <?php }?>
                    <div>
                        <input type="search" name="searchword" id="mod_tz_portfolio_filter-searchword"
                               maxlength="<?php echo $maxlength; ?>"
                               class="form-control" placeholder="<?php echo $text;?>"
                               value="<?php echo ($input->get('option') == 'com_tz_portfolio') ? htmlspecialchars((string) $input->getString('searchword'), ENT_QUOTES, 'UTF-8') : ''; ?>"/>
                    </div>
                </div>
            </div>
            <?php
        }
        ?>
        <?php if($params -> get('show_category',0)) { ?>
            <div class="<?php echo implode(' ', $column); ?>">
                <div>
                    <?php if($params -> get('show_category_text', 1)){ ?>
                        <label class="form-label" for="catid"><?php echo ($text = $params -> get('category_text'))?$text:Text::_('MOD_TZ_PORTFOLIO_FILTER_CATEGORY');?></label>
                    <?php } ?>
                    <div>
                        <select name="id" class="form-select" id="catid">
                            <?php echo HTMLHelper::_('select.options', $categoryOptions, 'value', 'text',
                                (($input -> get('option') == 'com_tz_portfolio')?$input -> get('id'):'')); ?>
                        </select>
                    </div>
                </div>
            </div>
            <?php
            }
        if($advfilter && $params -> get('show_fields', 1)){
            if ($params -> get('show_group_title', 0)) echo '<div class="tp-w-1-1">';
            require ModuleHelper::getLayoutPath('mod_tz_portfolio_filter', 'default_filter');
            if ($params -> get('show_group_title', 0)) echo '</div>';
        }
        ?>
            <div class="<?php echo $params -> get('search_inline', 0) ? 'tp-w-auto' : 'tp-w-expand'; ?>">
                <?php if($params -> get('button', 1)){?>
                <div<?php echo $button_width; ?>>
                    <?php
                    // Values saved before v5 were UIkit classes (uk-button-*)
                    $buttonStyle = strtr($params -> get('button_style', 'btn-primary'), array('uk-button-default' => 'btn-outline-secondary',
                        'uk-button-text' => 'btn-link', 'uk-button-' => 'btn-'));
                    ?>
                    <button type="submit" class="btn w-100 <?php echo htmlspecialchars($buttonStyle, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php
                        $btn_output = null;
                        if($imagebutton){
                            if($icon = $params -> get('icon')) {
                                $btn_output = '<img src="'.$icon.'" alt="'.$button_text.'"/>';
                            }elseif($iconClass = $params -> get('icon_class')){
                                $btn_output = '<i class="' .$iconClass.'"></i>';
                            }
                        }
                        echo $btn_output.$button_text;
                        ?>
                    </button>
                </div>
                <?php } ?>
            </div>
        </div>
        <input type="hidden" name="option" value="com_tz_portfolio"/>
        <input type="hidden" name="task" value="search.search"/>
        <input type="hidden" name="Itemid" value="<?php echo $mitemid;?>"/>
    </form>
</div>
