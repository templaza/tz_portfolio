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

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$user       = Factory::getApplication() -> getIdentity();
$canAddons  = $user -> authorise('core.manage.addon', 'com_tz_portfolio');
$canStyles  = $user -> authorise('core.manage.template', 'com_tz_portfolio');

if (!$canAddons && !$canStyles) {
    return;
}

if ($canAddons) {
    $wa = $this -> document -> getWebAssetManager();
    $wa -> addInlineScript('(function($){
        "use strict";
        $(document).ready(function(){
            var $stat = $("[data-tpd-addon-update]");
            $.ajax({
                "url": "index.php?option=com_tz_portfolio",
                "type": "POST",
                "dataType": "json",
                "data": {
                    "task": "dashboard.statistics"
                }
            }).done(function(result){
                var total = result && result.success && result.data && result.data.addons
                    ? parseInt(result.data.addons.update || 0, 10) : 0;
                $stat.find("[data-tpd-count]").text(total);
                $stat.attr("data-state", total > 0 ? "update" : "ok");
            }).fail(function(){
                $stat.attr("data-state", "ok");
            });
        });
    })(jQuery);');
}
?>
<section class="tpd-card tp-statistic">
    <header class="tpd-card__header">
        <h3 class="tpd-card__title"><?php echo Text::_('COM_TZ_PORTFOLIO_DASHBOARD_EXTENSIONS_TITLE'); ?></h3>
    </header>
    <ul class="tpd-stats">
        <?php if ($canAddons) { ?>
        <li>
            <a href="<?php echo Route::_('index.php?option=com_tz_portfolio&view=addons'); ?>">
                <span class="tpd-stats__label"><span class="fa-solid fa-puzzle-piece" aria-hidden="true"></span><?php
                    echo Text::_('COM_TZ_PORTFOLIO_DASHBOARD_ADDONS_INSTALLED'); ?></span>
                <span class="tpd-stats__value"><?php echo (int) $this -> addonsInstalled; ?></span>
            </a>
        </li>
        <?php } ?>
        <?php if ($canStyles) { ?>
        <li>
            <a href="<?php echo Route::_('index.php?option=com_tz_portfolio&view=styles'); ?>">
                <span class="tpd-stats__label"><span class="fa-solid fa-palette" aria-hidden="true"></span><?php
                    echo Text::_('COM_TZ_PORTFOLIO_DASHBOARD_STYLES_INSTALLED'); ?></span>
                <span class="tpd-stats__value"><?php echo (int) $this -> stylesInstalled; ?></span>
            </a>
        </li>
        <?php } ?>
        <?php if ($canAddons) { ?>
        <li class="tpd-stats__update" data-tpd-addon-update data-state="checking">
            <a href="<?php echo Route::_('index.php?option=com_tz_portfolio&view=addon&layout=upload'); ?>">
                <span class="tpd-stats__label"><span class="fa-solid fa-rotate" aria-hidden="true"></span><?php
                    echo Text::_('COM_TZ_PORTFOLIO_DASHBOARD_ADDON_UPDATES'); ?></span>
                <span class="tpd-stats__value">
                    <span class="fa-solid fa-circle-notch fa-spin tpd-stats__spinner" aria-hidden="true"></span>
                    <span data-tpd-count></span>
                </span>
            </a>
        </li>
        <?php } ?>
    </ul>
</section>
