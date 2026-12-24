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
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use TemPlaza\Component\TZ_Portfolio\Administrator\Helper\TZ_PortfolioHelper;

$user   = Factory::getApplication()->getIdentity();
$lang   = Factory::getApplication() -> getLanguage();
$xml    = $this -> info;
$stats  = $this -> stats;

$canManage      = $user -> authorise('core.manage', 'com_tz_portfolio');
$canInstall     = $user -> authorise('core.manage', 'com_installer');
$canArticles    = $user -> authorise('core.manage.article', 'com_tz_portfolio');
$canCategories  = $user -> authorise('core.manage.category', 'com_tz_portfolio');
$canCreate      = $user -> authorise('core.create', 'com_tz_portfolio');
$isFree         = defined('COM_TZ_PORTFOLIO_EDITION') && COM_TZ_PORTFOLIO_EDITION == 'free';
$maxArticles    = COM_TZ_PORTFOLIO_FREE_ARTICLES;
$newWindow      = '<span class="visually-hidden"> ' . Text::_('COM_TZ_PORTFOLIO_DASHBOARD_OPENS_NEW_WINDOW') . '</span>';

$tppIntroGuide  = '[{
                    /* Step 1: Video tutorial */
                    element: $("#toolbar-youtube")[0],
                    title: "' . $this->escape(Text::_('COM_TZ_PORTFOLIO_VIDEO_TUTORIALS')). '",
                    intro: "' . $this->escape(Text::_('COM_TZ_PORTFOLIO_INTRO_GUIDE_VIDEO_TUTORIALS_DESC')) . '",
                    position: "left"
                },
                {
                    /* Step 2: Document */
                    element: $("#toolbar-help")[0],
                    title: "' . $this->escape(Text::_('JHELP')). '",
                    intro: "' .$this->escape(Text::_('COM_TZ_PORTFOLIO_INTRO_GUIDE_HELP_DESC')) . '",
                    position: "left"
                },
                '.(($user->authorise('core.admin', 'com_tz_portfolio')
        || $user->authorise('core.options', 'com_tz_portfolio') )?'
                {
                    /* Step 3: Options */
                    element: $("#toolbar-options")[0],
                    title: "' . $this->escape(Text::_('JOPTIONS')). '",
                    intro: "'. $this->escape(Text::_('COM_TZ_PORTFOLIO_INTRO_GUIDE_GLOBAL_CONFIGURATION_DESC')) . '",
                    position: "left"
                },':'').'
                {
                    /* Step 4: Sidebar */
                    element: $(".main-nav-container .collapse-level-1 > '
                .'.item.parent.item-level-2 > a[href=\\"index.php?option=com_tz_portfolio\\"]").parent()[0],
                    title: "' . $this->escape(Text::_('JTOGGLE_SIDEBAR_LABEL')). '",
                    intro: "'. $this->escape(Text::_('COM_TZ_PORTFOLIO_INTRO_GUIDE_SIDEBAR_DESC')) . '",
                    position: "right"
                },
                {
                    /* Step 5: Quick link */
                    element: $(".tpQuicklink")[0],
                    title: "' . $this->escape(Text::_('COM_TZ_PORTFOLIO_QUICK_LINKS')). '",
                    intro: "'. $this->escape(Text::_('COM_TZ_PORTFOLIO_INTRO_GUIDE_QUICK_LINK_DESC')) . '",
                    position: "top"
                }
                '.($canInstall?'
                ,{
                    /* Step 6: Information */
                    element: $(".tpInfo")[0],
                    title: "' . $this->escape(Text::_('COM_TZ_PORTFOLIO_INFORMATION')). '",
                    intro: "'. $this->escape(Text::_('COM_TZ_PORTFOLIO_INTRO_INFORMATION_DESC')) . '",
                    position: "left"
                }':'').']';

/** @var \Joomla\CMS\WebAsset\WebAssetManager $wa */
$wa = $this -> document -> getWebAssetManager();

$wa -> useStyle('com_tz_portfolio.introjs');

if($lang -> isRtl()){
    $wa -> useStyle('com_tz_portfolio.intro-rtl');
}

$wa -> addInlineScript('
(function($){
    "use strict";
    $(document).ready(function(){

        tppIntroGuide("' . $this->getName() . '",'.$tppIntroGuide.', '
        . (TZ_PortfolioHelper::introGuideSkipped($this->getName()) ? 1 : 0) . ', "' . Session::getFormToken() . '");

        /* Returns true when the online version is newer than the installed one */
        var isNewer = function (curVer, onVer) {
            var cur = String(curVer).split("."), on = String(onVer).split(".");
            for (var i = 0; i < Math.max(cur.length, on.length); i++) {
                var a = parseInt(cur[i] || 0, 10), b = parseInt(on[i] || 0, 10);
                if (a !== b) {
                    return b > a;
                }
            }
            return false;
        };

        var $version = $("[data-tpd-version]");
        if ($version.length) {
            $.ajax({
                url: "index.php?option=com_tz_portfolio",
                type: "POST",
                dataType: "json",
                data: {
                    task: "dashboard.checkupdate"
                }
            }).done(function(result){
                if (result && result.success == true && result.data) {
                    var latest = String(result.data);
                    $version.find("[data-tpd-latest]").text(latest);
                    $version.attr("data-state", isNewer($version.attr("data-tpd-version"), latest) ? "outdated" : "latest");
                } else {
                    $version.attr("data-state", "error");
                }
            }).fail(function(){
                $version.attr("data-state", "error");
            });
        }

        var $feed = $("[data-tpd-feed]");
        if ($feed.length) {
            $.ajax({
                url: "index.php?option=com_tz_portfolio",
                type: "POST",
                dataType: "json",
                data: {
                    format: "ajax",
                    view:   "dashboard",
                    layout: "feed:default"
                }
            }).done(function(result){
                if (result && result.data) {
                    $feed.html(result.data);
                }
            });
        }
    });
})(jQuery);
', ['position' => 'after'], [], ['com_tz_portfolio.introguide']);

/* Quick links, grouped by task. Each entry: ACL action(s), link, icon, title, description */
$configLink = 'index.php?option=com_config&view=component&component=com_tz_portfolio&return='
    . urlencode(base64_encode(Uri::getInstance()));

$groups = array(
    'COM_TZ_PORTFOLIO_DASHBOARD_GROUP_CONTENT' => array(
        array('core.manage.article', 'index.php?option=com_tz_portfolio&view=articles', 'fa-file-lines',
            'COM_TZ_PORTFOLIO_ARTICLES', 'COM_TZ_PORTFOLIO_DASHBOARD_ARTICLES_DESC'),
        array('core.manage.category', 'index.php?option=com_tz_portfolio&view=categories', 'fa-folder-open',
            'COM_TZ_PORTFOLIO_CATEGORIES', 'COM_TZ_PORTFOLIO_DASHBOARD_CATEGORIES_DESC'),
        array('core.manage.article', 'index.php?option=com_tz_portfolio&view=featured', 'fa-star',
            'COM_TZ_PORTFOLIO_FEATURED', 'COM_TZ_PORTFOLIO_DASHBOARD_FEATURED_DESC'),
        array('core.manage.tag', 'index.php?option=com_tz_portfolio&view=tags', 'fa-tags',
            'COM_TZ_PORTFOLIO_TAGS', 'COM_TZ_PORTFOLIO_DASHBOARD_TAGS_DESC'),
    ),
    'COM_TZ_PORTFOLIO_DASHBOARD_GROUP_FIELDS' => array(
        array('core.manage.field', 'index.php?option=com_tz_portfolio&view=fields', 'fa-list-check',
            'COM_TZ_PORTFOLIO_FIELDS', 'COM_TZ_PORTFOLIO_DASHBOARD_FIELDS_DESC'),
        array('core.manage.group', 'index.php?option=com_tz_portfolio&view=groups', 'fa-layer-group',
            'COM_TZ_PORTFOLIO_FIELD_GROUPS', 'COM_TZ_PORTFOLIO_DASHBOARD_FIELD_GROUPS_DESC'),
    ),
    'COM_TZ_PORTFOLIO_DASHBOARD_GROUP_APPEARANCE' => array(
        array('core.manage.template', 'index.php?option=com_tz_portfolio&view=styles', 'fa-palette',
            'COM_TZ_PORTFOLIO_TEMPLATES', 'COM_TZ_PORTFOLIO_DASHBOARD_STYLES_DESC'),
        array('core.manage.style', 'index.php?option=com_tz_portfolio&view=layouts', 'fa-table-columns',
            'COM_TZ_PORTFOLIO_TEMPLATE_STYLES', 'COM_TZ_PORTFOLIO_DASHBOARD_LAYOUTS_DESC'),
    ),
    'COM_TZ_PORTFOLIO_DASHBOARD_GROUP_SYSTEM' => array(
        array('core.manage.addon', 'index.php?option=com_tz_portfolio&view=addons', 'fa-puzzle-piece',
            'COM_TZ_PORTFOLIO_ADDONS', 'COM_TZ_PORTFOLIO_DASHBOARD_ADDONS_DESC'),
        array('core.manage.extension', 'index.php?option=com_tz_portfolio&view=extension&layout=upload', 'fa-box-open',
            'COM_TZ_PORTFOLIO_EXTENSIONS', 'COM_TZ_PORTFOLIO_DASHBOARD_EXTENSIONS_DESC'),
        array('core.manage.acl', 'index.php?option=com_tz_portfolio&view=acls', 'fa-user-shield',
            'COM_TZ_PORTFOLIO_ACL', 'COM_TZ_PORTFOLIO_DASHBOARD_ACL_DESC'),
        array(array('core.manage.admin', 'core.manage.options'), $configLink, 'fa-gear',
            'COM_TZ_PORTFOLIO_CONFIGURE', 'COM_TZ_PORTFOLIO_DASHBOARD_CONFIGURATION_DESC'),
    ),
);

$tones  = array(
    'COM_TZ_PORTFOLIO_DASHBOARD_GROUP_CONTENT'      => 'content',
    'COM_TZ_PORTFOLIO_DASHBOARD_GROUP_FIELDS'       => 'fields',
    'COM_TZ_PORTFOLIO_DASHBOARD_GROUP_APPEARANCE'   => 'appearance',
    'COM_TZ_PORTFOLIO_DASHBOARD_GROUP_SYSTEM'       => 'system',
);

$canAccess = function ($actions) use ($user) {
    foreach ((array) $actions as $action) {
        if ($user -> authorise($action, 'com_tz_portfolio')) {
            return true;
        }
    }
    return false;
};

/* Key figures shown at the top */
$kpis   = array();
if ($canArticles) {
    $meta   = array(Text::sprintf('COM_TZ_PORTFOLIO_DASHBOARD_N_PUBLISHED', $stats -> published));
    if ($stats -> unpublished) {
        $meta[] = Text::sprintf('COM_TZ_PORTFOLIO_DASHBOARD_N_UNPUBLISHED', $stats -> unpublished);
    }
    if ($stats -> review) {
        $meta[] = Text::sprintf('COM_TZ_PORTFOLIO_DASHBOARD_N_AWAITING_REVIEW', $stats -> review);
    }
    $kpis[] = array('index.php?option=com_tz_portfolio&view=articles', 'fa-file-lines', 'content',
        $stats -> articles, 'COM_TZ_PORTFOLIO_ARTICLES', implode(' · ', $meta), true);
    $kpis[] = array('index.php?option=com_tz_portfolio&view=featured', 'fa-star', 'content',
        $stats -> featured, 'COM_TZ_PORTFOLIO_FEATURED', '', false);
}
if ($canCategories) {
    $kpis[] = array('index.php?option=com_tz_portfolio&view=categories', 'fa-folder-open', 'content',
        $stats -> categories, 'COM_TZ_PORTFOLIO_CATEGORIES', '', false);
}
if ($user -> authorise('core.manage.field', 'com_tz_portfolio')) {
    $kpis[] = array('index.php?option=com_tz_portfolio&view=fields', 'fa-list-check', 'fields',
        $stats -> fields, 'COM_TZ_PORTFOLIO_FIELDS', '', false);
}

$stateLabels    = array(
    1   => array('JPUBLISHED', 'success'),
    0   => array('JUNPUBLISHED', 'muted'),
    2   => array('JARCHIVED', 'muted'),
    -3  => array('COM_TZ_PORTFOLIO_DRAFT', 'muted'),
    3   => array('COM_TZ_PORTFOLIO_PENDING', 'warning'),
    4   => array('COM_TZ_PORTFOLIO_UNDER_REVIEW', 'warning'),
);
?>

<?php echo HTMLHelper::_('tzbootstrap.addrow');?>
<?php if(!empty($this -> sidebar)){?>
    <div id="j-sidebar-container" class="col-md-2">
        <?php echo $this -> sidebar; ?>
    </div>
<?php } ?>

<?php echo HTMLHelper::_('tzbootstrap.startcontainer', '10', !empty($this -> sidebar),
    array('containerclass' => false));?>

    <div class="tp-dashboard">
        <?php if ($this -> showMigrate) { ?>
            <div class="alert alert-info d-flex flex-wrap align-items-center gap-3">
                <span><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_NOTICE'); ?></span>
                <a class="btn btn-primary btn-sm" href="<?php echo Route::_('index.php?option=com_tz_portfolio&view=migrate'); ?>"><?php
                    echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_OPEN'); ?></a>
            </div>
        <?php } ?>

        <section class="tpd-hero">
            <div class="tpd-hero__text">
                <h2 class="tpd-hero__title"><?php echo Text::_('COM_TZ_PORTFOLIO_DASHBOARD_WELCOME'); ?></h2>
                <p class="tpd-hero__desc"><?php echo Text::_('COM_TZ_PORTFOLIO_DASHBOARD_WELCOME_DESC'); ?></p>
            </div>
            <?php if ($canCreate && ($canArticles || $canCategories)) { ?>
            <div class="tpd-hero__actions">
                <?php if ($canArticles) { ?>
                <a class="btn btn-primary" href="<?php echo Route::_('index.php?option=com_tz_portfolio&task=article.add'); ?>">
                    <span class="fa-solid fa-plus" aria-hidden="true"></span>
                    <?php echo Text::_('COM_TZ_PORTFOLIO_DASHBOARD_NEW_ARTICLE'); ?></a>
                <?php } ?>
                <?php if ($canCategories) { ?>
                <a class="btn btn-outline-secondary" href="<?php echo Route::_('index.php?option=com_tz_portfolio&task=category.add'); ?>">
                    <span class="fa-solid fa-folder-plus" aria-hidden="true"></span>
                    <?php echo Text::_('COM_TZ_PORTFOLIO_DASHBOARD_NEW_CATEGORY'); ?></a>
                <?php } ?>
            </div>
            <?php } ?>
        </section>

        <?php if (count($kpis)) { ?>
        <div class="tpd-kpis">
            <?php foreach ($kpis as $kpi) {
                list($link, $icon, $tone, $value, $label, $meta, $isArticles) = $kpi; ?>
                <a class="tpd-kpi tpd-tone-<?php echo $tone; ?>" href="<?php echo Route::_($link); ?>">
                    <span class="tpd-kpi__icon" aria-hidden="true"><span class="fa-solid <?php echo $icon; ?>"></span></span>
                    <span class="tpd-kpi__body">
                        <span class="tpd-kpi__label"><?php echo Text::_($label); ?></span>
                        <span class="tpd-kpi__value"><?php echo (int) $value; ?></span>
                        <?php if ($meta) { ?>
                            <span class="tpd-kpi__meta"><?php echo $this -> escape($meta); ?></span>
                        <?php } ?>
                        <?php if ($isArticles && $isFree) {
                            $used   = min(100, round($stats -> articles * 100 / $maxArticles)); ?>
                            <span class="tpd-meter<?php echo $used >= 80 ? ' is-high' : ''; ?>" aria-hidden="true"><span style="width: <?php echo $used; ?>%"></span></span>
                            <span class="tpd-kpi__meta"><?php echo Text::sprintf('COM_TZ_PORTFOLIO_DASHBOARD_FREE_LIMIT',
                                    $stats -> articles, $maxArticles); ?></span>
                        <?php } ?>
                    </span>
                </a>
            <?php } ?>
        </div>
        <?php } ?>

        <div class="tpd-layout">
            <div class="tpd-main">
                <?php if ($canArticles) { ?>
                <section class="tpd-card">
                    <header class="tpd-card__header">
                        <h3 class="tpd-card__title"><?php echo Text::_('COM_TZ_PORTFOLIO_DASHBOARD_RECENT_ARTICLES'); ?></h3>
                        <a class="tpd-card__link" href="<?php echo Route::_('index.php?option=com_tz_portfolio&view=articles'); ?>"><?php
                            echo Text::_('COM_TZ_PORTFOLIO_DASHBOARD_VIEW_ALL'); ?> <span class="fa-solid fa-arrow-right" aria-hidden="true"></span></a>
                    </header>
                    <?php if (count($this -> recentArticles)) { ?>
                    <ul class="tpd-list">
                        <?php foreach ($this -> recentArticles as $item) {
                            $state  = isset($stateLabels[(int) $item -> state]) ? $stateLabels[(int) $item -> state]
                                : array('JUNPUBLISHED', 'muted'); ?>
                            <li class="tpd-list__item">
                                <div class="tpd-list__main">
                                    <a class="tpd-list__title" href="<?php echo Route::_('index.php?option=com_tz_portfolio&task=article.edit&id='
                                        . (int) $item -> id); ?>"><?php echo $this -> escape($item -> title); ?></a>
                                    <?php if ($item -> featured) { ?>
                                        <span class="fa-solid fa-star tpd-list__featured" aria-hidden="true" title="<?php echo $this -> escape(Text::_('COM_TZ_PORTFOLIO_FEATURED')); ?>"></span>
                                        <span class="visually-hidden"><?php echo Text::_('COM_TZ_PORTFOLIO_FEATURED'); ?></span>
                                    <?php } ?>
                                    <div class="tpd-list__meta">
                                        <?php if ($item -> category_title) { ?>
                                            <span><span class="fa-regular fa-folder" aria-hidden="true"></span> <?php echo $this -> escape($item -> category_title); ?></span>
                                        <?php } ?>
                                        <?php if ($item -> author_name) { ?>
                                            <span><span class="fa-regular fa-user" aria-hidden="true"></span> <?php echo $this -> escape($item -> author_name); ?></span>
                                        <?php } ?>
                                        <span><span class="fa-regular fa-calendar" aria-hidden="true"></span> <?php
                                            echo HTMLHelper::_('date', $item -> created, Text::_('DATE_FORMAT_LC4')); ?></span>
                                    </div>
                                </div>
                                <span class="tpd-badge tpd-badge--<?php echo $state[1]; ?>"><?php echo Text::_($state[0]); ?></span>
                            </li>
                        <?php } ?>
                    </ul>
                    <?php } else { ?>
                    <div class="tpd-empty">
                        <span class="fa-regular fa-images" aria-hidden="true"></span>
                        <p><?php echo Text::_('COM_TZ_PORTFOLIO_DASHBOARD_NO_ARTICLES'); ?></p>
                        <?php if ($canCreate) { ?>
                        <a class="btn btn-primary btn-sm" href="<?php echo Route::_('index.php?option=com_tz_portfolio&task=article.add'); ?>"><?php
                            echo Text::_('COM_TZ_PORTFOLIO_DASHBOARD_NEW_ARTICLE'); ?></a>
                        <?php } ?>
                    </div>
                    <?php } ?>
                </section>
                <?php } ?>

                <section class="tpd-card tpQuicklink">
                    <header class="tpd-card__header">
                        <h3 class="tpd-card__title"><?php echo Text::_('COM_TZ_PORTFOLIO_QUICK_LINKS'); ?></h3>
                    </header>
                    <div class="tpd-card__body">
                        <?php foreach ($groups as $groupTitle => $links) {
                            $links  = array_filter($links, function ($link) use ($canAccess) {
                                return $canAccess($link[0]);
                            });
                            if (!count($links)) {
                                continue;
                            } ?>
                            <div class="tpd-group tpd-tone-<?php echo $tones[$groupTitle]; ?>">
                                <h4 class="tpd-group__title"><?php echo Text::_($groupTitle); ?></h4>
                                <div class="tpd-links">
                                    <?php foreach ($links as $link) { ?>
                                        <a class="tpd-link" href="<?php echo Route::_($link[1]); ?>">
                                            <span class="tpd-link__icon" aria-hidden="true"><span class="fa-solid <?php echo $link[2]; ?>"></span></span>
                                            <span class="tpd-link__text">
                                                <span class="tpd-link__title"><?php echo Text::_($link[3]); ?></span>
                                                <span class="tpd-link__desc"><?php echo Text::_($link[4]); ?></span>
                                            </span>
                                        </a>
                                    <?php } ?>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </section>
            </div>

            <?php if ($canInstall) { ?>
            <aside class="tpd-side tpInfo">
                <section class="tpd-card tpd-version" data-tpd-version="<?php echo $this -> escape($xml -> version); ?>" data-state="checking">
                    <div class="tpd-version__head">
                        <span class="tpd-version__logo" aria-hidden="true"><span class="fa-solid fa-briefcase"></span></span>
                        <div>
                            <div class="tpd-version__name">TZ Portfolio <span class="tpd-version__number"><?php echo $this -> escape($xml -> version); ?></span></div>
                            <div class="tpd-version__status">
                                <span class="tpd-version__state tpd-version__state--checking"><span class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></span> <?php
                                    echo Text::_('COM_TZ_PORTFOLIO_CHECKING_FOR_UPDATES'); ?></span>
                                <span class="tpd-version__state tpd-version__state--latest"><span class="fa-solid fa-circle-check" aria-hidden="true"></span> <?php
                                    echo Text::_('COM_TZ_PORTFOLIO_SOFTWARE_IS_UP_TO_DATE'); ?></span>
                                <span class="tpd-version__state tpd-version__state--outdated"><span class="fa-solid fa-circle-exclamation" aria-hidden="true"></span> <?php
                                    echo Text::_('COM_TZ_PORTFOLIO_REQUIRES_UPDATING'); ?></span>
                                <span class="tpd-version__state tpd-version__state--error"><span class="fa-solid fa-triangle-exclamation" aria-hidden="true"></span> <?php
                                    echo Text::_('COM_TZ_PORTFOLIO_DASHBOARD_UPDATE_CHECK_FAILED'); ?></span>
                            </div>
                        </div>
                    </div>
                    <p class="tpd-version__latest"><?php echo Text::_('COM_TZ_PORTFOLIO_DASHBOARD_LATEST'); ?>: <strong data-tpd-latest></strong></p>
                    <?php if ($user -> authorise('core.manage', 'com_installer')) { ?>
                    <a class="btn btn-warning btn-sm w-100 tpd-version__update" href="<?php echo Route::_('index.php?option=com_installer&view=update'); ?>"><?php
                        echo Text::_('COM_TZ_PORTFOLIO_UPDATE_NOW'); ?></a>
                    <?php } ?>
                </section>


                <?php echo $this -> loadTemplate('license'); ?>

                <?php echo $this -> loadTemplate('statistics'); ?>

                <div data-tpd-feed></div>

                <section class="tpd-card">
                    <header class="tpd-card__header">
                        <h3 class="tpd-card__title"><?php echo Text::_('COM_TZ_PORTFOLIO_DASHBOARD_RESOURCES'); ?></h3>
                    </header>
                    <ul class="tpd-resources">
                        <li><a href="https://docs.tzportfolio.com/" target="_blank" rel="noopener">
                                <span class="fa-solid fa-book" aria-hidden="true"></span><?php echo Text::_('COM_TZ_PORTFOLIO_DASHBOARD_DOCUMENTATION') . $newWindow; ?></a></li>
                        <li><a href="https://www.youtube.com/channel/UCrLN8LMXTyTahwDKzQ-YOqg/videos" target="_blank" rel="noopener">
                                <span class="fa-solid fa-circle-play" aria-hidden="true"></span><?php echo Text::_('COM_TZ_PORTFOLIO_VIDEO_TUTORIALS') . $newWindow; ?></a></li>
                        <li><a href="<?php echo $this -> escape($xml -> forumUrl); ?>" target="_blank" rel="noopener">
                                <span class="fa-solid fa-life-ring" aria-hidden="true"></span><?php echo Text::_('COM_TZ_PORTFOLIO_SUPPORT_DESC') . $newWindow; ?></a></li>
                        <li><a href="<?php echo $this -> escape($xml -> facebookGroupUrl); ?>" target="_blank" rel="noopener">
                                <span class="fa-solid fa-users" aria-hidden="true"></span><?php echo Text::_('COM_TZ_PORTFOLIO_DASHBOARD_FACEBOOK_GROUP') . $newWindow; ?></a></li>
                        <li><a href="<?php echo $this -> escape($xml -> facebookUrl); ?>" target="_blank" rel="noopener">
                                <span class="fa-solid fa-thumbs-up" aria-hidden="true"></span><?php echo Text::_('COM_TZ_PORTFOLIO_FANPAGE') . $newWindow; ?></a></li>
                    </ul>
                    <p class="tpd-resources__about"><?php echo Text::_('COM_TZ_PORTFOLIO_DESCRIPTION_2'); ?></p>
                </section>

                <?php if (!$this -> license) { ?>
                <section class="tpd-card tpd-promo">
                    <span class="tpd-promo__icon" aria-hidden="true"><span class="fa-solid fa-gift"></span></span>
                    <div>
                        <h3 class="tpd-promo__title"><?php echo Text::_('COM_TZ_PORTFOLIO_GET_FREE_PERSONAL_LICENSE'); ?></h3>
                        <a href="<?php echo $this -> escape($xml -> freelicenseUrl); ?>" class="btn btn-sm btn-light" target="_blank" rel="noopener"><?php
                            echo Text::_('COM_TZ_PORTFOLIO_GET_NOW'); ?> <span class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></span><?php echo $newWindow; ?></a>
                    </div>
                </section>
                <?php } ?>
            </aside>
            <?php } ?>
        </div>
    </div>
<?php echo HTMLHelper::_('tzbootstrap.endcontainer');?>
<?php echo HTMLHelper::_('tzbootstrap.endrow');?>
