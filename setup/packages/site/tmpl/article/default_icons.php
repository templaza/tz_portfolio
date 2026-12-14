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
use Joomla\CMS\Language\Text;

$params     = $this -> item -> params;
$canEdit	= $this->item->params->get('access-edit');
?>

<?php if (!$this->print) : ?>
    <?php if ($canEdit) : ?>
        <div class="tp-item-icon">
            <details class="tp-dropdown">
                <summary class="btn btn-sm btn-outline-secondary" aria-label="<?php echo Text::_('COM_TZ_PORTFOLIO_ARTICLE_TOOLS'); ?>">
                    <i class="fas fa-cog" aria-hidden="true"></i> <i class="fas fa-caret-down" aria-hidden="true"></i>
                </summary>
                <?php // Note the actions class is deprecated. Use dropdown-menu instead. ?>
                <ul class="actions">
                    <?php if ($canEdit) : ?>
                        <li class="edit-icon"> <?php echo HTMLHelper::_('tpicon.edit', $this->item, $params); ?> </li>
                    <?php endif; ?>
                </ul>
            </details>
        </div>
    <?php endif; ?>
<?php else : ?>
    <div class="pull-right float-right">
        <?php echo HTMLHelper::_('tpicon.print_screen',  $this->item, $params); ?>
    </div>
<?php endif; ?>