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

use Joomla\CMS\Language\Text;

$params     = &$this -> params;
$searchword = (string) $this -> state -> get('filter.searchword');
?>
<div class="tp-search-page tz-search<?php echo $this->pageclass_sfx;?>">
    <?php if ($params->get('show_page_heading', 1)){ ?>
    <div class="tp-search__header">
        <h1 class="page-heading tp-search__heading">
            <?php echo $this->escape($params->get('page_heading')); ?>
        </h1>
    </div>
    <?php } ?>

    <?php echo $this->loadTemplate('form'); ?>

    <div class="tp-search__summary">
        <?php echo Text::plural('COM_TZ_PORTFOLIO_SEARCH_KEYWORD_N_RESULTS', '<strong>' . (int) $this -> total . '</strong>'); ?>
        <?php if($searchword !== ''){ ?>
            <span class="tp-search__keyword"><?php echo $this -> escape($searchword); ?></span>
        <?php } ?>
    </div>

    <?php if($this -> items){
        echo $this -> loadTemplate('results');
    }else{ ?>
        <div class="tp-search__empty">
            <span class="fas fa-magnifying-glass" aria-hidden="true"></span>
            <p><?php echo $searchword !== ''
                    ? Text::sprintf('COM_TZ_PORTFOLIO_SEARCH_EMPTY_NONE', $this -> escape($searchword))
                    : Text::_('COM_TZ_PORTFOLIO_SEARCH_EMPTY_START'); ?></p>
        </div>
        <?php echo $this->loadTemplate('error');
    } ?>
</div>
