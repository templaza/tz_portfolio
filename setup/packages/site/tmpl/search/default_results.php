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

if($this -> items):
    $params     = &$this -> params;
    $col        = (int) $params -> get('article_columns', 1);
?>
    <div class="tp-search__results<?php echo $col > 1 ? ' tp-search__results--grid' : ''; ?>"<?php
    echo $col > 1 ? ' style="--tp-search-cols: ' . $col . '"' : ''; ?> itemscope itemtype="http://schema.org/Blog">
        <?php
        foreach($this -> items as $i => $item) {
            $this->item = $item;
        ?>
            <article class="tp-search-item" itemprop="blogPost" itemscope itemtype="http://schema.org/BlogPosting">
            <?php echo $this->loadTemplate('item'); ?>
            </article>
        <?php
        }
        ?>
    </div>
    <?php if (($params->def('show_pagination', 1) == 1
        || ($params->get('show_pagination', 1) == 2)) && ($this->pagination->pagesTotal > 1)) : ?>
        <div class="tp-pagination">
            <?php  if ($params->def('show_pagination_results', 1)) : ?>
                <p class="tp-counter">
                <?php echo $this->pagination->getPagesCounter(); ?>
            </p>
            <?php endif; ?>
            <?php echo $this->pagination->getPagesLinks(); ?>
        </div>
    <?php endif;?>
<?php
endif;
