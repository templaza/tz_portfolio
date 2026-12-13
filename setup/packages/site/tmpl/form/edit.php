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

// Create shortcut to parameters.
$params = $this->state->get('params');

/** @var Joomla\CMS\WebAsset\WebAssetManager $wa */
$wa = $this->document->getWebAssetManager();
$wa->useScript('keepalive')
    ->useScript('form.validate')
    ->useScript('com_tz_portfolio.jquery-ui')
    /*->useStyle('com_tz_portfolio.jquery-ui')*/;

//$doc    = Factory::getDocument();
//$doc -> addScript(TZ_Portfolio_PlusUri::root(true, null, true).'/js/jquery-ui.min.js', array('version' => 'v=1.11.4'));
//$doc -> addStyleSheet(TZ_Portfolio_PlusUri::root(true, null, true).'/css/jquery-ui.min.css', array('version' => 'v=1.11.4'));
//$doc -> addStyleSheet(TZ_Portfolio_PlusUri::root(true, null, true).'/css/tz_portfolio_plus.min.css', array('version' => 'auto'));

if(!$this -> tagsSuggest){
    $this -> tagsSuggest    = 'null';
}

$wa -> addInlineScript('
(function($){
    "use strict";
    $(document).ready(function(){
        $("#jform_catid").on("change",function(){
            // The main category cannot also be a secondary category.
            var catId   = String(this.value || ""),
                $second = $("#jform_second_catid"),
                $same   = $second.find("option").filter(function(){ return this.value === catId; });

            $second.find("option:disabled").prop("disabled", false);
            if(catId !== ""){
                $same.prop("selected", false).prop("disabled", true);
            }
            $second.trigger("liszt:updated");

            var __second_fancy  = $second.closest("joomla-field-fancy-select")[0];
            if(typeof __second_fancy !== "undefined" && typeof __second_fancy.choicesInstance !== "undefined"){
                __second_fancy.enableAllOptions();
                if(catId !== ""){
                    __second_fancy.choicesInstance.removeActiveItemsByValue(catId);
                    __second_fancy.disableByValue(catId);
                }
            }
        });
        $("#jform_catid").trigger("change");

        // Show the media panel (image upload, video...) of the chosen media type.
        var $mediaBox = $("#tp-edit-media");
        $("#jform_type").on("change", function(){
            var type = String(this.value || ""), found = false;
            $mediaBox.find("[data-media-type]").each(function(){
                var match = this.getAttribute("data-media-type") === type;
                this.hidden = !match;
                found = found || match;
            });
            $mediaBox.find("[data-media-hint]").prop("hidden", found || type !== "");
        }).trigger("change");
        
        $(document).off("click.bs.tab.data-api")
					.on("click.bs.tab.data-api", "[data-toggle=tab]", function (e) {
            e.preventDefault();
              $(this).tab("show");
        });
                
        $(document).ready(function(){
            $("[data-toggle=dropdown]").parent().on("hidden.bs.dropdown", function(){ $(this).show();});
            $("[data-toggle=popover],.hasPopover").on("mouseleave", function () {
                if(!$(this).is(":visible")){
                    $(this).show();
                }
            });
        });
    });
})(jQuery);
');

//$bootstrapClass = '';
//if($params -> get('enable_bootstrap',1) && $params -> get('bootstrapversion', 4) == 4){
//    $bootstrapClass = 'tpp-bootstrap ';
//}elseif($params -> get('enable_bootstrap',1) && $params -> get('bootstrapversion', 4) == 3){
//    $bootstrapClass = 'tzpp_bootstrap3 ';
//}

$menu   = Factory::getApplication() -> getMenu();
$active = $menu -> getActive();
$url    = 'index.php?option=com_tz_portfolio&view='.$this -> getName()
    .((isset($active -> id) && $active -> id)?'&Itemid='.$active -> id:'')
    .'&a_id=' . (int) $this->item->id;
?>

<?php
$user       = Factory::getApplication()->getIdentity();
$canApprove = $user -> authorise('core.approve', 'com_tz_portfolio');
$isNew      = empty($this -> item -> id);
$saveText   = Text::_('JSAVE');
if(!$canApprove){
    $saveText   = Text::_('COM_TZ_PORTFOLIO_SUBMIT_APPROVE');
}
if($canApprove && ($this -> item -> state == 3 || $this -> item -> state == 4)){
    $saveText   = Text::_('COM_TZ_PORTFOLIO_APPROVE_AND_PUBLISH');
}
$heading    = $params->get('show_page_heading') ? $params->get('page_heading') : '';
if(!$heading){
    $heading    = Text::_($isNew ? 'COM_TZ_PORTFOLIO_FORM_CREATE_HEADING' : 'COM_TZ_PORTFOLIO_FORM_EDIT_HEADING');
}
?>
<div class="tp-edit-page<?php echo $this->pageclass_sfx; ?>">
    <div class="tp-edit__header">
        <h1 class="tp-edit__heading"><?php echo $this->escape($heading); ?></h1>
        <?php if(!$isNew && $this -> item -> title){ ?>
            <p class="tp-edit__subtitle"><?php echo $this->escape($this -> item -> title); ?></p>
        <?php } ?>
        <p class="tp-edit__note"><?php echo Text::_('COM_TZ_PORTFOLIO_FORM_REQUIRED_NOTE'); ?></p>
    </div>

    <form action="<?php echo Route::_($url);
    ?>" method="post" name="adminForm" id="adminForm" class="form-validate form-vertical"
          enctype="multipart/form-data">

        <?php echo HTMLHelper::_('uitab.startTabSet', 'tp-tab-edit', array('active' => 'tp-tab-edit__general')); ?>

            <?php
            // Start tab general
            echo HTMLHelper::_('uitab.addTab', 'tp-tab-edit', 'tp-tab-edit__general', Text::_('JDETAILS')); ?>
                <div class="tp-edit__layout">
                    <div class="tp-edit__main">
                        <div class="tp-edit__card tp-edit__card--title">
                            <?php echo $this->form->renderField('title'); ?>
                            <?php echo $this->form->renderField('alias'); ?>
                        </div>

                        <section class="tp-edit__card tp-edit__media" id="tp-edit-media">
                            <h2 class="tp-edit__card-title"><?php echo Text::_('COM_TZ_PORTFOLIO_FORM_PANEL_MEDIA'); ?></h2>
                            <?php echo $this->form->renderField('type'); ?>
                            <?php
                            // One panel per media type add-on; the script below shows the one that matches "Media Type".
                            if($this -> plgTabs && count($this -> plgTabs)) {
                                foreach ($this->plgTabs as $media) {
                                    if(empty($media -> html)){
                                        continue;
                                    }
                                    ?>
                                    <div class="tp-edit__media-panel" data-media-type="<?php echo $this->escape($media -> type -> value); ?>">
                                        <?php echo $media -> html; ?>
                                    </div>
                                    <?php
                                }
                            }
                            ?>
                            <p class="tp-edit__media-hint" data-media-hint hidden><?php echo Text::_('COM_TZ_PORTFOLIO_FORM_MEDIA_HINT'); ?></p>
                        </section>

                        <?php
                        // Before description position
                        echo $this -> loadTemplate('addon_before_description');
                        ?>

                        <div class="tp-edit__content">
                        <?php echo HTMLHelper::_('uitab.startTabSet', 'tp-tab-add-on', array('active' => 'tp-tab-add-on__content')); ?>
                            <?php echo HTMLHelper::_('uitab.addTab', 'tp-tab-add-on', 'tp-tab-add-on__content', Text::_('COM_TZ_PORTFOLIO_TAB_CONTENT')); ?>
                            <?php echo $this->form->getInput('articletext'); ?>
                            <?php echo HTMLHelper::_('uitab.endTab'); ?>

                            <?php
                            // Create extra fields tabs
                            echo HTMLHelper::_('uitab.addTab', 'tp-tab-add-on', 'tp-tab-add-on__fields', Text::_('COM_TZ_PORTFOLIO_TAB_FIELDS'));
                            echo $this-> loadTemplate('extrafields');
                            echo HTMLHelper::_('uitab.endTab');
                            ?>

                            <?php
                            // Create advanced tabs from add-ons
                            if(isset($this -> advancedDesc) && count($this -> advancedDesc)){
                                foreach($this -> advancedDesc as $i => $advance){
                                    echo HTMLHelper::_('uitab.addTab', 'tp-tab-add-on',
                                        'tp-tab-add-on__'.$advance -> group.'-'.$advance -> addon, $advance -> title);
                                    echo $advance -> html;
                                    echo HTMLHelper::_('uitab.endTab');
                                }
                            }
                            ?>

                        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
                        </div>
                    </div>

                    <div class="tp-edit__aside">
                        <section class="tp-edit__card">
                            <h2 class="tp-edit__card-title"><?php echo Text::_('COM_TZ_PORTFOLIO_FORM_PANEL_PUBLISH'); ?></h2>
                            <?php echo $this->form->renderField('state'); ?>
                            <?php echo $this->form->renderField('featured'); ?>
                            <?php echo $this->form->renderField('access'); ?>
                            <?php echo $this->form->renderField('language'); ?>
                            <?php if($isNew){ ?>
                                <input type="hidden" name="<?php echo $this->form->getField('id')->name; ?>" value="0" />
                            <?php }else{ ?>
                                <?php echo $this->form->renderField('id'); ?>
                            <?php } ?>
                        </section>

                        <section class="tp-edit__card">
                            <h2 class="tp-edit__card-title"><?php echo Text::_('COM_TZ_PORTFOLIO_FORM_PANEL_ORGANISE'); ?></h2>
                            <?php echo $this->form->renderField('catid'); ?>
                            <?php echo $this->form->renderField('second_catid'); ?>
                            <div class="control-group">
                                <div class="control-label"><?php echo $this->form->getLabel('tags'); ?></div>
                                <div class="controls">
                                    <?php echo $this -> form -> getInput('tags'); ?>
                                    <div class="form-text"><?php echo Text::_('COM_TZ_PORTFOLIO_FORM_TAGS_DESC'); ?></div>
                                </div>
                            </div>
                        </section>

                        <section class="tp-edit__card">
                            <h2 class="tp-edit__card-title"><?php echo Text::_('COM_TZ_PORTFOLIO_FORM_PANEL_DISPLAY'); ?></h2>
                            <?php echo $this->form->renderField('groupid'); ?>
                            <?php echo $this->form->renderField('template_id'); ?>
                            <?php echo $this -> form -> renderField('priority'); ?>
                        </section>
                    </div>
                </div>

            <?php echo HTMLHelper::_('uitab.endTab'); // End tab general ?>

            <?php // Start tab publishing
            echo HTMLHelper::_('uitab.addTab', 'tp-tab-edit', 'tp-tab-edit__publishing', Text::_('COM_TZ_PORTFOLIO_PUBLISHING')); ?>
                <div class="tp-edit__card tp-edit__card--grid">
                    <?php echo $this->form->renderField('publish_up'); ?>
                    <?php echo $this->form->renderField('publish_down'); ?>
                </div>
            <?php echo HTMLHelper::_('uitab.endTab'); // End tab publishing ?>

            <?php // Start tab options
            echo HTMLHelper::_('uitab.addTab', 'tp-tab-edit', 'tp-tab-edit__options',
                Text::_('JOPTIONS')); ?>

                <?php  $fieldSets = $this->form->getFieldsets('attribs');
                if($fieldSets && count($fieldSets)) {
                    ?>
                    <?php echo HTMLHelper::_('bootstrap.startAccordion', 'tp-ac-edit__article-options', array('active' => 'tp-ac-edit__collapse0'
                    , 'parent' => true)); // Start accordion ?>
                    <?php $i = 0; ?>
                    <?php foreach ($fieldSets as $name => $fieldSet) { ?>
                        <?php echo HTMLHelper::_('bootstrap.addSlide', 'tp-ac-edit__article-options', Text::_($fieldSet->label), 'tp-ac-edit__collapse' . $i++); ?>
                        <?php if (isset($fieldSet->description) && trim($fieldSet->description)) { ?>
                            <p class="tip"><?php echo $this->escape(Text::_($fieldSet->description)); ?></p>
                        <?php } ?>
                        <fieldset class="tp-edit__fieldset">
                            <?php foreach ($this->form->getFieldset($name) as $field) {
                                echo $field->renderField();
                            } ?>
                        </fieldset>
                        <?php echo HTMLHelper::_('bootstrap.endSlide'); ?>
                    <?php } ?>

                    <?php echo HTMLHelper::_('bootstrap.endAccordion');
                } // End accordion?>
            <?php echo HTMLHelper::_('uitab.endTab'); // End tab options ?>

            <?php // Start tab metadata
            echo HTMLHelper::_('uitab.addTab', 'tp-tab-edit', 'tp-tab-edit__metadata',
                Text::_('COM_TZ_PORTFOLIO_METADATA')); ?>
                <div class="tp-edit__card tp-edit__card--grid">
                    <?php echo $this->loadTemplate('metadata'); ?>
                </div>
            <?php echo HTMLHelper::_('uitab.endTab'); // End tab metadata ?>

        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>

        <?php
        // After description position
        echo $this -> loadTemplate('addon_after_description');
        ?>

        <div class="tp-edit__actions">
            <?php if ($params->get('save_history', 0) && $this->item->id) : ?>
                <div class="tp-edit__history"><?php echo $this->form->getInput('contenthistory'); ?></div>
            <?php endif; ?>
            <button type="button" class="tp-edit__btn tp-edit__btn--ghost" title="<?php echo $this->escape(Text::_('JCANCEL')); ?>" onclick="Joomla.submitbutton('article.cancel')">
                <span class="fas fa-times" aria-hidden="true"></span> <span class="tp-edit__btn-text"><?php echo Text::_('JCANCEL') ?></span>
            </button>
            <?php if($canApprove && ($this -> item -> state == 3 || $this -> item -> state == 4)){ ?>
                <button type="button" class="tp-edit__btn tp-edit__btn--danger" onclick="Joomla.submitbutton('article.reject')">
                    <span class="fas fa-ban" aria-hidden="true"></span> <?php echo Text::_('COM_TZ_PORTFOLIO_REJECT') ?>
                </button>
            <?php } ?>
            <?php if(!$canApprove){ ?>
                <button type="button" class="tp-edit__btn tp-edit__btn--secondary" onclick="Joomla.submitbutton('article.draft')">
                    <span class="far fa-file-lines" aria-hidden="true"></span> <?php echo Text::_('COM_TZ_PORTFOLIO_SAVE_DRAFT') ?>
                </button>
            <?php } ?>
            <button type="button" class="tp-edit__btn tp-edit__btn--primary" onclick="Joomla.submitbutton('article.save')">
                <span class="fas fa-check" aria-hidden="true"></span> <?php echo $saveText; ?>
            </button>
        </div>

        <input type="hidden" name="task" value="" />
        <input type="hidden" name="return" value="<?php echo $this->return_page; ?>" />

        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
</div>
