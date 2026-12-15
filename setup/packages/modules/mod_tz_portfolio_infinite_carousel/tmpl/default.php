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
 */
$e  = function ($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
};

$columns    = (int) $params -> get('infinite_carousel_column', 4);
$columns    = in_array($columns, array(2, 3, 4, 6), true) ? $columns : 4;
$height     = trim((string) $params -> get('slider_height', '450px'));
$height     = preg_match('/^\d+(\.\d+)?(px|em|rem|vh|%)?$/', $height) ? (is_numeric($height) ? $height . 'px' : $height) : '450px';
$options    = array(
    'timer'     => max(100, (int) $params -> get('timer', 1000)),
    'lightbox'  => $params -> get('show_lightbox', 1) ? array_values((array) $params -> get('article_lightbox_option',
        array('zoom', 'slideShow', 'fullScreen', 'thumbs', 'close'))) : false,
);
$rows       = array_chunk($list, $columns);
?>
<div id="tp-mod-infinite-<?php echo (int) $module -> id; ?>" class="tp-mod-infinite<?php echo $moduleclass_sfx; ?>"
     style="--tp-infinite-height:<?php echo $e($height); ?>" data-tp-infinite="<?php echo $e(json_encode($options)); ?>">
    <div class="tp-mod-infinite__rows">
        <?php foreach ($rows as $r => $row) : ?>
            <div class="tp-mod-infinite__row tp-grid tp-cols-1 tp-cols-2@s tp-cols-<?php echo $columns; ?>@l<?php echo $r ? '' : ' tp-active'; ?>">
                <?php foreach ($row as $item) :
                    $special    = in_array($item -> type, $item -> mediatypes);
                    ?>
                    <div class="tp-mod-infinite__item">
                        <?php if (!$special) : ?>
                        <div class="tp-mod-infinite__content">
                            <?php if ($options['lightbox'] && $item -> event -> onContentDisplayMediaType) : ?>
                                <button type="button" class="tp-mod-infinite__lightbox" data-id="<?php echo (int) $item -> id; ?>"
                                        aria-label="<?php echo $e(Text::sprintf('MOD_TZ_PORTFOLIO_INFINITE_CAROUSEL_LIGHTBOX_OPEN', $item -> title)); ?>">
                                    <span class="fa-solid fa-magnifying-glass" aria-hidden="true"></span>
                                </button>
                            <?php endif; ?>

                            <?php if ($item -> params -> get('show_title', 1)) : ?>
                                <h3 class="tp-mod-infinite__title"><a href="<?php echo $item -> link; ?>"><?php echo $e($item -> title); ?></a></h3>
                            <?php endif; ?>

                            <?php echo $item -> event -> beforeDisplayContent; ?>

                    <?php
                    $catList    = $categories[$item -> id] ?? array();
                    $tagList    = $tags[$item -> id] ?? array();
                    $meta       = array();

                    if ($item -> params -> get('show_category', 1) && count($catList)) {
                        $links  = array();
                        foreach ($catList as $category) {
                            $links[]    = '<a href="' . $category -> link . '">' . $e($category -> title) . '</a>';
                        }
                        $meta['category']   = array('fa-solid fa-folder-open', implode(', ', $links));
                    }
                    if ($item -> params -> get('show_created_date', 1)) {
                        $meta['created']    = array('fa-regular fa-clock', HTMLHelper::_('date', $item -> created, Text::_('DATE_FORMAT_LC3')));
                    }
                    if ($item -> params -> get('show_modified_date', 0) && $item -> modified) {
                        $meta['modified']   = array('fa-regular fa-pen-to-square', HTMLHelper::_('date', $item -> modified, Text::_('DATE_FORMAT_LC3')));
                    }
                    if ($item -> params -> get('show_publish_date', 0) && $item -> publish_up) {
                        $meta['published']  = array('fa-regular fa-calendar', HTMLHelper::_('date', $item -> publish_up, Text::_('DATE_FORMAT_LC3')));
                    }
                    if ($item -> params -> get('show_author', 0)) {
                        $meta['author'] = array('fa-solid fa-user', '<a href="' . $item -> author_link . '">' . $e($item -> author) . '</a>');
                    }
                    if ($item -> params -> get('show_hit', 0)) {
                        $meta['hits']   = array('fa-solid fa-eye', Text::sprintf('MOD_TZ_PORTFOLIO_INFINITE_CAROUSEL_HITS', (int) $item -> hits));
                    }
                    if ($item -> params -> get('show_tag', 0) && count($tagList)) {
                        $links  = array();
                        foreach ($tagList as $tag) {
                            $links[]    = '<a href="' . $tag -> link . '">' . $e($tag -> title) . '</a>';
                        }
                        $meta['tags']   = array('fa-solid fa-tag', implode(', ', $links));
                    }
                    ?>

                    <?php if (count($meta) || $item -> event -> beforeDisplayAdditionInfo || $item -> event -> afterDisplayAdditionInfo) : ?>
                        <div class="tp-mod-infinite__meta">
                            <?php echo $item -> event -> beforeDisplayAdditionInfo; ?>
                            <?php foreach ($meta as $key => list($icon, $html)) : ?>
                                <span class="tp-mod-infinite__<?php echo $key; ?>"><span class="<?php echo $icon; ?>" aria-hidden="true"></span> <?php echo $html; ?></span>
                            <?php endforeach; ?>
                            <?php echo $item -> event -> afterDisplayAdditionInfo; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($item -> params -> get('show_introtext', 0)) : ?>
                        <div class="tp-mod-infinite__introtext"><?php echo $item -> introtext; ?></div>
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

                    <?php if ($item -> params -> get('show_readmore', 0)) : ?>
                        <div class="tp-mod-infinite__readmore">
                            <a class="btn btn-secondary btn-sm" href="<?php echo $item -> link; ?>"><?php echo Text::_('MOD_TZ_PORTFOLIO_INFINITE_CAROUSEL_READ_MORE'); ?></a>
                        </div>
                    <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <?php if ($item -> event -> onContentDisplayMediaType) : ?>
                            <div class="tp-mod-infinite__media" data-id="<?php echo (int) $item -> id; ?>"><?php echo $item -> event -> onContentDisplayMediaType; ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($params -> get('show_view_all', 0) && $params -> get('view_all_link')) : ?>
        <div class="tp-mod-infinite__action">
            <a href="<?php echo $e($params -> get('view_all_link')); ?>"<?php
                echo $params -> get('view_all_target') === '_blank' ? ' target="_blank" rel="noopener"' : ''; ?>
               class="btn btn-primary"><?php echo $e($params -> get('view_all_text') ?: Text::_('MOD_TZ_PORTFOLIO_INFINITE_CAROUSEL_VIEW_ALL')); ?></a>
        </div>
    <?php endif; ?>
</div>
