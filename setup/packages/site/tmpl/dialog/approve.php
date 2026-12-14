<?php
/*------------------------------------------------------------------------

# TZ Portfolio Plus Extension

# ------------------------------------------------------------------------

# Author:    DuongTVTemPlaza

# Copyright: Copyright (C) 2011-2018 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://tzportfolio.com

# Technical Support:  Forum - https://github.com/templaza/tz_portfolio/issues/

# Family website: http://templaza.com

# Family Support: Forum - https://templaza.com/Forums.html

-------------------------------------------------------------------------*/

// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

$modalId    = 'tp-myarticle__approve';
$cids       = $this -> state -> get('article.id', array());

?>
    <dialog id="<?php echo $modalId; ?>" class="tp-dialog tp-dialog-modal" aria-labelledby="<?php echo $modalId; ?>-title">
            <button class="tp-dialog__close" type="button" data-tp-dialog-close aria-label="<?php echo Text::_('JCLOSE'); ?>">&times;</button>
            <div class="tp-dialog__header">
                <h4 id="<?php echo $modalId; ?>-title"><?php echo Text::_('COM_TZ_PORTFOLIO_APPROVE_ARTICLE'); ?></h4>
            </div>
            <div class="tp-dialog__body">
                <?php echo Text::_('COM_TZ_PORTFOLIO_DIALOG_CONFIRM_APRROVE_CONTENT'); ?>
            </div>
            <div class="tp-dialog__footer">
                <button type="button" class="btn btn-secondary" data-tp-dialog-close><?php echo Text::_('JCANCEL');?></button>
                <button type="button" class="btn btn-primary" data-submit-button><?php echo Text::_('COM_TZ_PORTFOLIO_APPROVE');?></button>
            </div>
    </dialog>
<?php

//echo JHtml::_(
//    'bootstrap.renderModal',
//    $modalId,
//    array(
//        'title'      => Text::_('COM_TZ_PORTFOLIO_APPROVE_ARTICLE'),
//        'width'      => '100%',
//        'height'     => '500px',
//        'modalWidth' => '40',
//        'closeButton' => true,
//        'class'       => 'tpp-dialog-modal',
//        'footer'      => '<a class="btn btn-default" data-dismiss="modal" href="javascript:void(0);">'
//            . JText::_('JCANCEL') . '</a><a class="btn btn-primary" href="javascript:void(0);" data-submit-button>'
//            . JText::_('COM_TZ_PORTFOLIO_APPROVE') . '</a>',
//    ),
//    JText::_('COM_TZ_PORTFOLIO_DIALOG_CONFIRM_APRROVE_CONTENT')
//);
?>