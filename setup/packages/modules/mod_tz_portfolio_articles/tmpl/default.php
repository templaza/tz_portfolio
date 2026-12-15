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
?>
<div class="tp-mod-articles<?php echo $moduleclass_sfx; ?>">
    <ul class="tp-mod-articles__list">
        <?php foreach ($list as $item) :
            $special    = in_array($item -> type, $item -> mediatypes);
            $media      = $item -> params -> get('show_media', 1) ? $item -> event -> onContentDisplayMediaType : '';
            ?>
            <li class="tp-mod-articles__item">
                <?php if ($media) : ?>
                    <div class="tp-mod-articles__media"><?php echo $media; ?></div>
                <?php endif; ?>

                <?php if (!$special) : ?>
                <div class="tp-mod-articles__body">
                    <?php if ($item -> params -> get('show_title', 1)) : ?>
                        <h3 class="tp-mod-articles__title"><a href="<?php echo $item -> link; ?>"><?php echo $e($item -> title); ?></a></h3>
                    <?php endif; ?>

                    <?php echo $item -> event -> beforeDisplayContent; ?>

                    <?php
                    $catList    = $categories[$item -> id] ?? array();
                    $tagList    = $tags[$item -> id] ?? array();
                    $showAuthor = $item -> params -> get('show_author', 1);
                    $showDate   = $item -> params -> get('show_created_date', 1);
                    $showHit    = $item -> params -> get('show_hit', 1);
                    $showTag    = $item -> params -> get('show_tag', 1) && count($tagList);
                    $showCat    = $item -> params -> get('show_category', 1) && count($catList);

                    if ($showAuthor || $showDate || $showHit || $showTag || $showCat
                        || $item -> event -> beforeDisplayAdditionInfo || $item -> event -> afterDisplayAdditionInfo) : ?>
                        <div class="tp-mod-articles__meta">
                            <?php echo $item -> event -> beforeDisplayAdditionInfo; ?>

                            <?php if ($showAuthor) : ?>
                                <span class="tp-mod-articles__author"><span class="fa-solid fa-user" aria-hidden="true"></span>
                                    <a href="<?php echo $item -> author_link; ?>"><?php echo $e($item -> author); ?></a></span>
                            <?php endif; ?>

                            <?php if ($showDate) : ?>
                                <span class="tp-mod-articles__date"><span class="fa-regular fa-clock" aria-hidden="true"></span>
                                    <?php echo HTMLHelper::_('date', $item -> created, Text::_('DATE_FORMAT_LC3')); ?></span>
                            <?php endif; ?>

                            <?php if ($showHit) : ?>
                                <span class="tp-mod-articles__hits"><span class="fa-solid fa-eye" aria-hidden="true"></span>
                                    <?php echo Text::sprintf('MOD_TZ_PORTFOLIO_ARTICLES_HITS', (int) $item -> hits); ?></span>
                            <?php endif; ?>

                            <?php if ($showTag) : ?>
                                <span class="tp-mod-articles__tags"><span class="fa-solid fa-tag" aria-hidden="true"></span>
                                    <?php foreach ($tagList as $t => $tag) :
                                        echo $t ? ', ' : ''; ?><a href="<?php echo $tag -> link; ?>"><?php echo $e($tag -> title); ?></a><?php
                                    endforeach; ?></span>
                            <?php endif; ?>

                            <?php if ($showCat) : ?>
                                <span class="tp-mod-articles__categories"><span class="fa-solid fa-folder" aria-hidden="true"></span>
                                    <?php foreach ($catList as $c => $category) :
                                        echo $c ? ', ' : ''; ?><a href="<?php echo $category -> link; ?>"><?php echo $e($category -> title); ?></a><?php
                                    endforeach; ?></span>
                            <?php endif; ?>

                            <?php echo $item -> event -> afterDisplayAdditionInfo; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($item -> params -> get('show_introtext', 1)) : ?>
                        <div class="tp-mod-articles__introtext"><?php echo $item -> introtext; ?></div>
                    <?php endif; ?>

                    <?php echo $item -> event -> contentDisplayListView; ?>

                    <?php if ($item -> params -> get('show_readmore', 1)) : ?>
                        <a href="<?php echo $item -> link; ?>" class="tp-mod-articles__readmore btn btn-primary btn-sm"><?php
                            echo $e($item -> params -> get('readmore_text') ?: Text::_('MOD_TZ_PORTFOLIO_ARTICLES_READ_MORE')); ?></a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if ($params -> get('show_view_all', 0) && $params -> get('view_all_link')) : ?>
        <div class="tp-mod-articles__action">
            <a href="<?php echo $e($params -> get('view_all_link')); ?>"<?php
                echo $params -> get('view_all_target') === '_blank' ? ' target="_blank" rel="noopener"' : ''; ?>
               class="btn btn-primary"><?php echo $e($params -> get('view_all_text') ?: Text::_('MOD_TZ_PORTFOLIO_ARTICLES_VIEW_ALL')); ?></a>
        </div>
    <?php endif; ?>
</div>
