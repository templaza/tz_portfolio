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
use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;

$params     = $this -> params;
$showEmpty  = $params -> get('show_empty_categories_cat', 0);
$showCount  = $params -> get('show_cat_num_articles_cat', 1) == 1;
$showImage  = $params -> get('show_description_image', 0);
$showDesc   = $params -> get('show_subcat_desc_cat', 1);
$showChild  = $this -> maxLevelcat > 1;

if (empty($this -> items[$this -> parent -> id]) || $this -> maxLevelcat == 0) {
    return;
}

foreach ($this -> items[$this -> parent -> id] as $item) :
    $children   = $item -> getChildren();

    if (!$showEmpty && !$item -> numitems && !count($children)) {
        continue;
    }

    $link   = Route::_(RouteHelper::getCategoryRoute($item -> id));
    $image  = '';
    if ($showImage && $item -> images) {
        $image  = HTMLHelper::_('cleanImageURL', $item -> images) -> url;
        if (!preg_match('#^(https?:)?//#i', $image) && strpos($image, '/') !== 0) {
            $image  = Uri::root(true) . '/' . $image;
        }
    }

    // Sub categories shown as links inside the item
    $subs   = [];
    if ($showChild) {
        foreach ($children as $child) {
            if ($showEmpty || $child -> numitems || count($child -> getChildren())) {
                $subs[] = $child;
            }
        }
    }
    ?>
    <div>
        <article class="tp-categories__item<?php echo $image ? ' has-image' : ''; ?>">
            <?php if ($image) : ?>
                <a class="tp-categories__media" href="<?php echo $link; ?>" tabindex="-1" aria-hidden="true">
                    <img src="<?php echo $this -> escape($image); ?>" alt="" loading="lazy"/>
                </a>
            <?php endif; ?>

            <div class="tp-categories__body">
                <h2 class="tp-categories__title">
                    <a href="<?php echo $link; ?>"><?php echo $this -> escape($item -> title); ?></a>
                </h2>

                <?php if ($showDesc && $item -> description) : ?>
                    <div class="tp-categories__text">
                        <?php echo HTMLHelper::_('content.prepare', $item -> description, '', 'com_tz_portfolio.categories'); ?>
                    </div>
                <?php endif; ?>

                <?php if (count($subs)) : ?>
                    <ul class="tp-categories__subs">
                        <?php foreach ($subs as $child) : ?>
                            <li>
                                <a href="<?php echo Route::_(RouteHelper::getCategoryRoute($child -> id)); ?>"><?php
                                    echo $this -> escape($child -> title); ?><?php
                                    if ($showCount) : ?> <span><?php echo (int) $child -> numitems; ?></span><?php endif; ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="tp-categories__aside">
                <?php if ($showCount) : ?>
                    <span class="tp-categories__count"><?php
                        echo Text::plural('COM_TZ_PORTFOLIO_CATEGORIES_N_ITEMS', (int) $item -> numitems); ?></span>
                <?php endif; ?>
                <a class="tp-categories__arrow" href="<?php echo $link; ?>" aria-label="<?php
                    echo $this -> escape($item -> title); ?>">&rarr;</a>
            </div>
        </article>
    </div>
<?php endforeach;
