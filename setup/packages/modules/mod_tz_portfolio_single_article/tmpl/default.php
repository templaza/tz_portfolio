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

// no direct access
defined('_JEXEC') or die;

/**
 * @var  string  $html             The article, rendered by the article view of TZ Portfolio
 * @var  string  $moduleclass_sfx
 * @var  object  $module
 */
?>
<div id="tp-mod-single-article-<?php echo (int) $module -> id; ?>" class="tp-mod-single-article<?php echo $moduleclass_sfx; ?>">
    <?php echo $html; ?>
</div>
