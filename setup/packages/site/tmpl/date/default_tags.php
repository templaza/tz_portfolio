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

defined('_JEXEC') or die();

use Joomla\CMS\Language\Text;

$params     = $this -> item -> params;
if($params -> get('show_date_tags', 1) && $this -> item && !empty($this -> item -> tags)){
    ?>
    <div class="tpp-item-tags">
        <span class="tp-icon fas fa-tag" aria-hidden="true"></span>
        <?php echo Text::sprintf('COM_TZ_PORTFOLIO_TAGS',''); ?>
        <?php foreach($this -> item -> tags as $i => $item): ?>
            <a href="<?php echo htmlspecialchars($item -> link, ENT_QUOTES, 'UTF-8', false); ?>">#<?php echo $this -> escape($item -> title); ?></a>
            <?php if($i != count($this -> item -> tags) - 1):?><span><?php echo ','?></span><?php endif;?>
        <?php endforeach;?>
    </div>
<?php }
