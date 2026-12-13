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

use Joomla\CMS\HTML\HTMLHelper;

$params     = $this -> params;
$layout     = $params -> get('categories_layout', 'list') === 'grid' ? 'grid' : 'list';
$columns    = max(1, min(6, (int) $params -> get('categories_columns', 3)));

$listClass  = 'tp-categories__items tp-categories__items--' . $layout;
if($layout === 'grid'){
    $listClass  .= ' uk-grid-medium uk-child-width-1-1 uk-child-width-1-2@s uk-child-width-1-' . $columns . '@m';
}
?>
<div class="tp-categories tp-categories--<?php echo $layout . $this -> pageclass_sfx; ?>">
    <?php if ($params -> get('show_page_heading', 1)) : ?>
        <h1 class="page-heading">
            <?php echo $this -> escape($params -> get('page_heading')); ?>
        </h1>
    <?php endif; ?>

    <?php if ($params -> get('show_base_description')) : ?>
        <?php if ($params -> get('categories_description')) : ?>
            <div class="tp-categories__desc">
                <?php echo HTMLHelper::_('content.prepare', $params -> get('categories_description'), '',
                    'com_tz_portfolio.categories'); ?>
            </div>
        <?php elseif ($this -> parent -> description) : ?>
            <div class="tp-categories__desc">
                <?php echo HTMLHelper::_('content.prepare', $this -> parent -> description, '',
                    'com_tz_portfolio.categories'); ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="<?php echo $listClass; ?>"<?php echo $layout === 'grid' ? ' data-uk-grid' : ''; ?>>
        <?php echo $this -> loadTemplate('items'); ?>
    </div>
</div>
