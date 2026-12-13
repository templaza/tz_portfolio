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

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Language\Associations;

$params     = $this -> params;

$user		    = Factory::getApplication()->getIdentity();
$userId		    = $user->get('id');
$listOrder	    = $this->escape($this->state->get('list.ordering'));
$listDirn	    = $this->escape($this->state->get('list.direction'));
$canOrder	    = $user->authorise('core.edit.state', 'com_tz_portfolio.article');
$archived	    = $this->state->get('filter.published') == 2 ? true : false;
$trashed	    = $this->state->get('filter.published') == -2 ? true : false;
$saveOrder	    = $listOrder == 'a.ordering';
$savePriority   = $listOrder == 'a.priority';

if ($saveOrder)
{
	$saveOrderingUrl = 'index.php?option=com_tz_portfolio&task='.$this -> getName().'.saveOrderAjax&tmpl=component';
    HTMLHelper::_('draggablelist.draggable');
}

$assoc		= Associations::isEnabled();

/* @var \Joomla\CMS\WebAsset\WebAssetManager $wa */
$wa = $this -> document -> getWebAssetManager();

$wa -> useScript('com_tz_portfolio.core');

$wa -> addInlineScript('
//console.log(window.TZ_Portfolio);
(function($, TZ_Portfolio){
        "use strict";
        $(document).ready(function(){
            window.TZ_Portfolio.dialogAjax(["'.$this -> getName().'.approve", "'.$this -> getName().'.reject"]);
        });
    })(jQuery, window.TZ_Portfolio);');

$menu   = Factory::getApplication() -> getMenu();
$active = $menu -> getActive();
$url    = 'index.php?option=com_tz_portfolio&view='.$this -> getName()
    .((isset($active -> id) && $active -> id)?'&Itemid='.$active -> id:'');

$canCreate  = $user -> authorise('core.create', 'com_tz_portfolio');
$createUrl  = Route::_('index.php?option=com_tz_portfolio&task=article.add&a_id=0'
    .((isset($active -> id) && $active -> id) ? '&Itemid='.$active -> id : '')
    .'&return='.base64_encode(Route::_($url)));

// Status label and colour of each article state
$statuses   = [
    1   => ['JPUBLISHED', 'published'],
    0   => ['JUNPUBLISHED', 'unpublished'],
    2   => ['JARCHIVED', 'archived'],
    -2  => ['JTRASHED', 'trashed'],
    -3  => ['COM_TZ_PORTFOLIO_DRAFT', 'draft'],
    3   => ['COM_TZ_PORTFOLIO_PENDING', 'pending'],
    4   => ['COM_TZ_PORTFOLIO_UNDER_REVIEW', 'review'],
];
?>

<div class="tp-myarticles-page<?php echo $this->pageclass_sfx;?>">
    <?php if ($params->get('show_page_heading', 1) || $canCreate) : ?>
        <div class="tp-myarticles__header">
            <?php if ($params->get('show_page_heading', 1)) : ?>
                <h1 class="page-heading">
                    <?php echo $this->escape($params->get('page_heading')); ?>
                </h1>
            <?php endif; ?>
            <?php if ($canCreate) : ?>
                <a class="tp-myarticles__new" href="<?php echo $createUrl; ?>">
                    <span class="fas fa-plus" aria-hidden="true"></span>
                    <?php echo Text::_('COM_TZ_PORTFOLIO_CREATE_ARTICLE'); ?>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form action="<?php echo Route::_($url);
    ?>" method="post" name="adminForm" id="adminForm">

    <?php echo HTMLHelper::_('tzbootstrap.addrow');?>
        <?php if(!empty($this -> sidebar)){?>
            <div id="j-sidebar-container" class="span2 col-md-2">
                <?php echo $this -> sidebar; ?>
            </div>
        <?php } ?>

        <?php echo HTMLHelper::_('tzbootstrap.startcontainer', '10', !empty($this -> sidebar));?>

            <div class="tpContainer">
                <div class="tp-myarticles__toolbar">
                    <?php
                    // Search tools bar
                    echo LayoutHelper::render('joomla.searchtools.default', array('view' => $this));
                    ?>
                </div>

                <?php if (empty($this->items)){ ?>
                    <div class="tp-myarticles__empty alert-no-items">
                        <span class="fas fa-folder-open" aria-hidden="true"></span>
                        <p><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></p>
                    </div>
                <?php }else{ ?>
                <div class="tp-myarticles__table">
                <table class="uk-table uk-table-hover uk-table-middle" id="myArticleList">
                    <thead>
                        <tr>
                            <th class="tp-myarticles__check uk-visible@s">
                                <?php echo HTMLHelper::_('grid.checkall'); ?>
                            </th>
                            <th>
                                <?php echo HTMLHelper::_('searchtools.sort', 'JGLOBAL_TITLE', 'a.title', $listDirn, $listOrder); ?>
                            </th>
                            <th class="uk-text-nowrap uk-visible@l">
                                <?php echo HTMLHelper::_('searchtools.sort', 'COM_TZ_PORTFOLIO_TYPE_OF_MEDIA', 'a.type', $listDirn, $listOrder); ?>
                            </th>
                            <th class="uk-text-nowrap uk-visible@l">
                                <?php echo HTMLHelper::_('searchtools.sort', 'COM_TZ_PORTFOLIO_GROUP', 'groupname', $listDirn, $listOrder); ?>
                            </th>

                            <?php if ($assoc) : ?>
                            <th class="uk-text-nowrap uk-visible@l">
                                <?php echo HTMLHelper::_('searchtools.sort', 'COM_TZ_PORTFOLIO_HEADING_ASSOCIATION', 'association', $listDirn, $listOrder); ?>
                            </th>
                            <?php endif;?>

                            <th class="uk-text-nowrap">
                                <?php echo HTMLHelper::_('searchtools.sort', 'JSTATUS', 'a.state', $listDirn, $listOrder); ?>
                            </th>
                            <th class="uk-text-nowrap uk-visible@s">
                                <?php echo HTMLHelper::_('searchtools.sort', 'JDATE', 'a.created', $listDirn, $listOrder); ?>
                            </th>
                            <th class="tp-myarticles__num uk-text-nowrap uk-visible@s">
                                <?php echo HTMLHelper::_('searchtools.sort', 'JGLOBAL_HITS', 'a.hits', $listDirn, $listOrder); ?>
                            </th>
                            <th class="tp-myarticles__num uk-text-nowrap uk-visible@l">
                                <?php echo HTMLHelper::_('searchtools.sort', 'COM_TZ_PORTFOLIO_PRIORITY', 'a.priority', $listDirn, $listOrder); ?>
                            </th>
                        </tr>
                    </thead>
                    <tbody <?php if ($saveOrder) :?> class="js-draggable" data-url="<?php echo $saveOrderingUrl;
                    ?>" data-direction="<?php echo strtolower($listDirn); ?>" data-nested="true"<?php endif; ?>>
                    <?php
                        foreach ($this->items as $i => $item) :

                            $item->max_ordering = 0; //??

                            $filterPublished= $this -> state -> get('filter.published');

                            $canEdit	    = $user->authorise('core.edit',		  'com_tz_portfolio.article.'.$item->id);
                            $canCheckin	    = $user->authorise('core.manage',	  'com_checkin')
                                                || $item->checked_out == $userId || $item->checked_out == 0;
                            $canEditOwn	    = $user->authorise('core.edit.own', 'com_tz_portfolio.article.'.$item->id)
                                                && $item->created_by == $userId;
                            $canDelete      = $filterPublished == -2 && ($user->authorise('core.delete', 'com_tz_portfolio.article.'.$item->id)
                                    ||($user->authorise('core.delete.own', 'com_tz_portfolio.article.'
                                            .$item->id)
                                        && $item->created_by == $userId)) && $canCheckin;
                            $canChange	    = ($user->authorise('core.edit.state', 'com_tz_portfolio.article.'.$item->id)
                                                ||($user->authorise('core.edit.state.own', 'com_tz_portfolio.article.'
                                                .$item->id)
                                                && $item->created_by == $userId)) && $canCheckin;
                            $canApprove     = \TemPlaza\Component\TZ_Portfolio\Administrator\Helper\ACLHelper::allowApprove($item);
                            $status         = $statuses[(int) $item -> state] ?? null;
                            ?>
                            <tr class="row<?php echo $i % 2; ?>" sortable-group-id="<?php echo $item -> catid;
                            ?>" data-dragable-group="<?php echo $item->catid; ?>">
                                <td class="tp-myarticles__check uk-visible@s">
                                    <?php echo HTMLHelper::_('grid.id', $i, $item->id); ?>
                                </td>
                                <td class="tp-myarticles__main">
                                    <div class="tp-myarticles__title">
                                    <?php if ($item->checked_out) : ?>
                                        <?php echo HTMLHelper::_('tpjgrid.checkedout', $i,
                                            $item->editor, $item->checked_out_time, 'myarticles.', $canCheckin); ?>
                                    <?php endif; ?>
                                    <?php
                                    if(($canApprove && ($canEdit || $canEditOwn || $item -> state == 3 || $item -> state == 4)) ||
                                        (!$canApprove && ($canEditOwn || $item -> state == 3 || $item -> state == -3) && $item -> state != 4)){
                                        ?>
                                        <a class="title" href="<?php
                                        echo Route::_('index.php?option=com_tz_portfolio&task=article.edit&a_id='
                                            .$item->id.((isset($active -> id) && $active -> id)?'&Itemid='.$active -> id:'')
                                            .'&return='.base64_encode(Route::_($url)));?>"><?php
                                            echo $this->escape($item->title); ?></a>
                                    <?php }else{ ?>
                                        <span class="title"><?php echo $this->escape($item->title); ?></span>
                                    <?php } ?>
                                    <?php if(isset($item -> rejected_id) && $item -> rejected_id && in_array($item -> state, array(-3,3,4))){ ?>
                                        <span class="tp-status tp-status--rejected"><?php echo Text::_('COM_TZ_PORTFOLIO_REJECTED'); ?></span>
                                    <?php } ?>
                                    <?php if(!empty($item -> featured)){ ?>
                                        <span class="tp-myarticles__featured fas fa-star" title="<?php
                                            echo $this -> escape(Text::_('JFEATURED')); ?>" aria-hidden="true"></span>
                                    <?php } ?>
                                    </div>

                                    <div class="tp-myarticles__meta">
                                        <span>
                                            <a href="<?php echo Route::_(
                                                'index.php?option=com_tz_portfolio&view=myarticles&catid='
                                                .$item -> catid);?>"><?php echo $this->escape($item->category_title); ?></a><?php
                                            if(isset($item -> categories) && $item -> categories && count($item -> categories)):
                                                foreach($item -> categories as $category):?>, <a href="<?php echo Route::_(
                                                        'index.php?option=com_tz_portfolio&view=myarticles&catid='
                                                        .$category -> id);?>"><?php echo $this->escape($category->title); ?></a><?php
                                                endforeach;
                                            endif;?>
                                        </span>
                                        <span><?php echo $this->escape($item->author_name); ?></span>
                                        <span class="uk-hidden@s"><?php
                                            echo HTMLHelper::_('date', $item->created, Text::_('DATE_FORMAT_LC4')); ?></span>
                                    </div>

                                    <?php if(isset($item -> rejected_id) && $item -> rejected_id){ ?>
                                        <div class="tp-reject__message">
                                            <strong><?php echo Text::_('COM_TZ_PORTFOLIO_REASON'); ?>:</strong> <?php echo $item -> rejected_message; ?>
                                        </div>
                                    <?php } ?>
                                    <ul class="tp-myarticles__actions" data-tpp-actions data-tpp-id="<?php
                                    echo $item -> id;?>">
                                        <?php
                                        if($canApprove && ($item -> state == 3 || $item -> state == 4) ){ ?>
                                            <li>
                                                <?php echo HTMLHelper::_('tpjgrid.approveLink', $item -> state, $i,
                                                    $this -> getName());?>
                                            </li>
                                            <li>
                                                <?php echo HTMLHelper::_('tpjgrid.rejectLink', $i,
                                                    $this -> getName());?>
                                            </li>
                                        <?php
                                        }elseif($item -> state != 4){
                                            if($canChange) {
                                                ?>

                                                <li>
                                                    <?php echo HTMLHelper::_('tpjgrid.taskLink', $item->state, $i,
                                                        $this->getName()); ?>
                                                </li>

                                                <?php if(!in_array($item -> state, array(-3, -2, 3))){ ?>
                                                <li>
                                                    <?php echo HTMLHelper::_('tpjgrid.trashLink', $i,
                                                        $this->getName()); ?>
                                                </li>
                                                <?php } ?>

                                                <?php
                                            }
                                                if($canDelete) { ?>
                                                <li>
                                                    <?php echo HTMLHelper::_('tpjgrid.deleteLink', $i,
                                                        $this -> getName());?>
                                                </li>
                                            <?php
                                            }
                                            if($canApprove && $filterPublished != -2){ ?>
                                                <li><?php echo HTMLHelper::_('tpjgrid.featuredLink',$item -> featured, $i,
                                                        $this -> getName(), 'cb', $canChange) ?></li>
                                            <?php } ?>
                                        <?php
                                        }
                                        ?>
                                    </ul>
                                </td>
                                <td class="tp-myarticles__muted uk-visible@l">
                                    <?php echo $this -> escape($item -> type);?>
                                </td>
                                <td class="tp-myarticles__muted uk-visible@l">
                                    <?php echo $this -> escape($item -> groupname);?>
                                </td>
                                <?php if ($assoc) : ?>
                                <td class="uk-visible@l">
                                    <?php if ($item->association) : ?>
                                        <?php echo HTMLHelper::_('contentadministrator.association', $item->id); ?>
                                    <?php endif; ?>
                                </td>
                                <?php endif;?>
                                <td>
                                    <?php if($status){ ?>
                                        <span class="tp-status tp-status--<?php echo $status[1]; ?>"><?php
                                            echo Text::_($status[0]); ?></span>
                                    <?php } ?>
                                </td>
                                <td class="tp-myarticles__muted uk-text-nowrap uk-visible@s">
                                    <?php echo HTMLHelper::_('date', $item->created, Text::_('DATE_FORMAT_LC4')); ?>
                                </td>
                                <td class="tp-myarticles__num uk-visible@s">
                                    <?php echo (int) $item->hits; ?>
                                </td>
                                <td class="tp-myarticles__num uk-visible@l">
                                    <?php echo (int) $item -> priority; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                </table>
                </div>

                <div class="tp-myarticles__footer">
                    <?php echo $this->pagination->getListFooter(); ?>
                </div>
                <?php } ?>

                <input type="hidden" name="task" value="" />
                <input type="hidden" name="boxchecked" value="0" />
                <?php echo HTMLHelper::_('form.token'); ?>
            </div>
        <?php echo HTMLHelper::_('tzbootstrap.endcontainer');?>
    <?php echo HTMLHelper::_('tzbootstrap.endrow');?>
    </form>
</div>
