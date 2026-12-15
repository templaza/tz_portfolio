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

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/**
 * @var  array                      $list        Articles
 * @var  array                      $categories  Categories by article id
 * @var  array                      $tags        Tags by article id
 * @var  object                     $module
 * @var  \Joomla\Registry\Registry  $params
 * @var  string                     $moduleclass_sfx
 * @var  array                      $carousel    Options of the carousel script
 */
$e  = function ($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
};
?>
<div id="tp-mod-carousel-<?php echo (int) $module -> id; ?>" class="tp-mod-carousel<?php echo $moduleclass_sfx; ?>"<?php
    echo $carousel['rtl'] ? ' dir="rtl"' : ''; ?>
     data-tp-carousel="<?php echo $e(json_encode($carousel)); ?>"
     data-tp-carousel-text="<?php echo $e(json_encode(array(
         'prev'  => Text::_('MOD_TZ_PORTFOLIO_CAROUSEL_PREVIOUS'),
         'next'  => Text::_('MOD_TZ_PORTFOLIO_CAROUSEL_NEXT'),
         'goto'  => Text::_('MOD_TZ_PORTFOLIO_CAROUSEL_GO_TO_SLIDE'),
     ))); ?>">
    <div class="tp-mod-carousel__track" tabindex="0" aria-roledescription="carousel" aria-label="<?php echo $e($module -> title); ?>">
        <?php foreach ($list as $i => $item) :
            $special    = in_array($item -> type, $item -> mediatypes);
            ?>
            <div class="tp-mod-carousel__item" aria-roledescription="slide" aria-label="<?php echo ($i + 1) . ' / ' . count($list); ?>">
                <?php if ($item -> event -> onContentDisplayMediaType) : ?>
                    <div class="tp-mod-carousel__media"><?php echo $item -> event -> onContentDisplayMediaType; ?></div>
                <?php endif; ?>

                <?php if (!$special) : ?>
                    <?php if ($item -> params -> get('show_title', 1)) : ?>
                        <h3 class="tp-mod-carousel__title"><a href="<?php echo $item -> link; ?>"><?php echo $e($item -> title); ?></a></h3>
                    <?php endif; ?>

                    <?php echo $item -> event -> beforeDisplayContent; ?>

                    <?php
                    $catList    = $categories[$item -> id] ?? array();
                    $tagList    = $tags[$item -> id] ?? array();
                    $meta       = array();

                    if ($item -> params -> get('show_category_main', 1) && !empty($item -> category_title)) {
                        $links  = array('<a href="' . $item -> category_link . '">' . $e($item -> category_title) . '</a>');

                        if ($item -> params -> get('show_category_sec', 1)) {
                            foreach ($item -> second_categories as $category) {
                                $links[]    = '<a href="' . $category -> link . '">' . $e($category -> title) . '</a>';
                            }
                        }
                        $meta['category']   = array('fa-solid fa-folder-open', implode(', ', $links));
                    }
                    if ($item -> params -> get('show_created_date', 1)) {
                        $meta['created']    = array('fa-regular fa-clock', HTMLHelper::_('date', $item -> created, Text::_('DATE_FORMAT_LC3')));
                    }
                    if ($item -> params -> get('show_modified_date', 1) && $item -> modified) {
                        $meta['modified']   = array('fa-regular fa-pen-to-square', HTMLHelper::_('date', $item -> modified, Text::_('DATE_FORMAT_LC3')));
                    }
                    if ($item -> params -> get('show_publish_date', 1) && $item -> publish_up) {
                        $meta['published']  = array('fa-regular fa-calendar', HTMLHelper::_('date', $item -> publish_up, Text::_('DATE_FORMAT_LC3')));
                    }
                    if ($item -> params -> get('show_author', 1)) {
                        $meta['author'] = array('fa-solid fa-user', '<a href="' . $item -> author_link . '">' . $e($item -> author) . '</a>');
                    }
                    if ($item -> params -> get('show_hit', 1)) {
                        $meta['hits']   = array('fa-solid fa-eye', Text::sprintf('MOD_TZ_PORTFOLIO_CAROUSEL_HITS', (int) $item -> hits));
                    }
                    if ($item -> params -> get('show_tag', 1) && count($tagList)) {
                        $links  = array();
                        foreach ($tagList as $tag) {
                            $links[]    = '<a href="' . $tag -> link . '">' . $e($tag -> title) . '</a>';
                        }
                        $meta['tags']   = array('fa-solid fa-tag', implode(', ', $links));
                    }
                    ?>

                    <?php if (count($meta) || $item -> event -> beforeDisplayAdditionInfo || $item -> event -> afterDisplayAdditionInfo) : ?>
                        <div class="tp-mod-carousel__meta">
                            <?php echo $item -> event -> beforeDisplayAdditionInfo; ?>
                            <?php foreach ($meta as $key => list($icon, $html)) : ?>
                                <span class="tp-mod-carousel__<?php echo $key; ?>"><span class="<?php echo $icon; ?>" aria-hidden="true"></span> <?php echo $html; ?></span>
                            <?php endforeach; ?>
                            <?php echo $item -> event -> afterDisplayAdditionInfo; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($item -> params -> get('show_introtext', 1)) : ?>
                        <div class="tp-mod-carousel__introtext"><?php echo $item -> introtext; ?></div>
                    <?php endif; ?>

                    <?php if (!empty($item -> extrafields)) : ?>
                        <div class="tp-extrafield__list">
                            <?php foreach ($item -> extrafields as $field) : ?>
                                <div class="tp-extrafield__item">
                                    <?php if ($field -> hasTitle()) : ?>
                                        <div class="tp-extrafield__label"><?php echo $field -> getTitle(); ?></div>
                                    <?php endif; ?>
                                    <div class="tp-extrafield__value"><?php echo $field -> getListing(); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php echo $item -> event -> contentDisplayListView; ?>

                    <?php if ($item -> params -> get('show_readmore', 1)) : ?>
                        <div class="tp-mod-carousel__readmore">
                            <a class="btn btn-secondary btn-sm" href="<?php echo $item -> link; ?>"><?php echo Text::_('MOD_TZ_PORTFOLIO_CAROUSEL_READ_MORE'); ?></a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($carousel['nav']) : ?>
        <div class="tp-mod-carousel__nav">
            <button type="button" class="tp-mod-carousel__prev" aria-label="<?php echo Text::_('MOD_TZ_PORTFOLIO_CAROUSEL_PREVIOUS'); ?>"><?php
                echo $e($params -> get('cr_prev_text', '‹')); ?></button>
            <button type="button" class="tp-mod-carousel__next" aria-label="<?php echo Text::_('MOD_TZ_PORTFOLIO_CAROUSEL_NEXT'); ?>"><?php
                echo $e($params -> get('cr_next_text', '›')); ?></button>
        </div>
    <?php endif; ?>

    <?php if ($carousel['dots']) : ?>
        <div class="tp-mod-carousel__dots"></div>
    <?php endif; ?>

    <?php if ($params -> get('show_view_all', 0) && $params -> get('view_all_link')) : ?>
        <div class="tp-mod-carousel__action">
            <a href="<?php echo $e($params -> get('view_all_link')); ?>"<?php
                echo $params -> get('view_all_target') === '_blank' ? ' target="_blank" rel="noopener"' : ''; ?>
               class="btn btn-primary"><?php echo $e($params -> get('view_all_text') ?: Text::_('MOD_TZ_PORTFOLIO_CAROUSEL_VIEW_ALL')); ?></a>
        </div>
    <?php endif; ?>
</div>
