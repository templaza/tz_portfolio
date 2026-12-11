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


//no direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;

HTMLHelper::_('behavior.formvalidator');
HTMLHelper::_('behavior.keepalive');

/** @var \Joomla\CMS\WebAsset\WebAssetManager $wa */
$wa = $this->document->getWebAssetManager();

// jQuery is still used by the Menus Assignment tab.
$wa->useScript('core')
    ->useScript('jquery');

$jTab   = 'uitab';
?>
<form name="adminForm" method="post" id="layout-form" class="tpArticle" enctype="multipart/form-data"
      action="index.php?option=com_tz_portfolio&view=<?php echo $this -> getName(); ?>&layout=edit&id=<?php
      echo $this -> item -> id?>">
    <div class="form-horizontal" id="tpp-layout-edit">
        <?php echo HTMLHelper::_('tzbootstrap.addrow');?>
            <div class="col-md-6">
                <?php echo $this -> form -> renderField('title'); ?>
                <?php echo $this -> form -> renderField('home'); ?>
            </div>
            <div class="col-md-6">
                <?php echo $this -> form -> renderField('template'); ?>
                <?php echo $this -> form -> renderField('id'); ?>
            </div>
        <?php echo HTMLHelper::_('tzbootstrap.endrow');?>

        <div class="main-card">
        <?php echo HTMLHelper::_($jTab.'.startTabSet', 'myTab', array('active' => 'layout', 'recall' => true)); ?>

            <?php
            $use_single_lb  = true;
            if(isset($this -> item -> params) && !empty($this -> item -> params) && isset($this -> item -> params -> use_single_layout_builder)) {
                $use_single_lb = filter_var($this -> item -> params -> use_single_layout_builder, FILTER_VALIDATE_BOOLEAN);
            }
            ?>
            <?php echo HTMLHelper::_($jTab.'.addTab', 'myTab', 'layout', Text::_('COM_TZ_PORTFOLIO_LAYOUT', true)); ?>
            <div id="layout_params" class="p-3"<?php echo $use_single_lb ? '' : ' hidden'; ?>>
                <tzp-layout-builder name="jform[attrib]"
                    value="<?php echo $this -> escape(json_encode($this -> tzlayout)); ?>"
                    elements="<?php echo $this -> escape(json_encode($this -> getBuilderElements())); ?>"></tzp-layout-builder>
                <noscript><?php echo Text::_('COM_TZ_PORTFOLIO_LB_NEEDS_JS'); ?></noscript>
            </div>
            <div id="layout_disable" class="p-4"<?php echo $use_single_lb ? ' hidden' : ''; ?>>
                <h3 class="text-center"><?php echo Text::_('COM_TZ_PORTFOLIO_LAYOUT_DISABLED');?></h3>
            </div>
            <?php echo HTMLHelper::_($jTab.'.endTab'); ?>

            <?php // Style options moved into their own tab so the builder can use the full width. ?>
            <?php echo HTMLHelper::_($jTab.'.addTab', 'myTab', 'options', Text::_('COM_TZ_PORTFOLIO_LB_OPTIONS_TAB', true)); ?>
            <div class="p-3">
            <?php echo HTMLHelper::_('bootstrap.startAccordion', 'menuOptions', array('active' => 'collapse0'));?>
            <?php  $fieldSets = $this->form->getFieldsets('params'); ?>
            <?php $i = 0;?>
            <?php foreach ($fieldSets as $name => $fieldSet) :?>
                <?php
                $fields = $this->form->getFieldset($name);
                if($fields && count($fields)):
                    $fieldSetLabel  = $fieldSet->label?$fieldSet->label:strtoupper('COM_TZ_PORTFOLIO_'.$name.'_FIELDSET_LABEL');
                    ?>
                    <?php echo HTMLHelper::_('bootstrap.addSlide', 'menuOptions', Text::_($fieldSetLabel), 'collapse' . $i++); ?>
                    <?php if (isset($fieldSet->description) && trim($fieldSet->description)) : ?>
                        <p class="tip"><?php echo $this->escape(Text::_($fieldSet->description));?></p>
                    <?php endif; ?>
                    <fieldset>
                        <?php foreach ($fields as $field){
                            echo $field -> renderField();
                        } ?>
                    </fieldset>
                    <?php echo HTMLHelper::_('bootstrap.endSlide');?>
                <?php endif;?>
            <?php endforeach; ?>
            <?php echo HTMLHelper::_('bootstrap.endAccordion');?>
            </div>
            <?php echo HTMLHelper::_($jTab.'.endTab'); ?>

            <?php echo HTMLHelper::_($jTab.'.addTab', 'myTab', 'menus_assignment', Text::_('COM_TZ_PORTFOLIO_MENUS_ASSIGNMENT', true)); ?>
            <?php echo $this -> loadTemplate('menu_assignment'); ?>
            <?php echo HTMLHelper::_($jTab.'.endTab'); ?>

            <?php echo HTMLHelper::_($jTab.'.addTab', 'myTab', 'categories_assignment', Text::_('COM_TZ_PORTFOLIO_CATEGORIES_ASSIGNMENT', true)); ?>
            <?php echo $this->form->getInput('categories_assignment'); ?>
            <?php echo HTMLHelper::_($jTab.'.endTab'); ?>

            <?php echo HTMLHelper::_($jTab.'.addTab', 'myTab', 'articles_assignment', Text::_('COM_TZ_PORTFOLIO_ARTICLES_ASSIGNMENT', true)); ?>
            <?php echo $this->form->getInput('articles_assignment'); ?>
            <?php echo HTMLHelper::_($jTab.'.endTab'); ?>

            <?php echo HTMLHelper::_($jTab.'.addTab', 'myTab', 'presets', Text::_('Preset', true)); ?>
            <?php echo $this -> loadTemplate('presets');?>
            <?php echo HTMLHelper::_($jTab.'.endTab'); ?>

        <?php echo HTMLHelper::_($jTab.'.endTabSet'); ?>
        </div>
    </div>

    <input type="hidden" value="com_tz_portfolio" name="option">
    <input type="hidden" value="" name="task">
    <?php echo HTMLHelper::_('form.token');?>
</form>