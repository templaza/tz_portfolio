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

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;

extract($displayData);

$allowEdit  = false;

if(isset($field) && $field) {
    if($edit = $field -> getAttribute('edit')) {
        $allowEdit  = $edit;
    }
}

$doc    = Factory::getApplication()->getDocument();

/* @var \Joomla\CMS\WebAsset\WebAssetManager $wa */
$wa     = $doc->getWebAssetManager();
?>

<?php
$function   = 'tppSelectArticle_'.$id;
$modalId    = 'tppModalArticle_' . $id;
// Render the modal
echo HTMLHelper::_(
    'bootstrap.renderModal',
    $modalId,
    array(
        'url'        => $link.'&function='.$function,
        'title'      => Text::_('COM_TZ_PORTFOLIO_CHANGE_ARTICLE'),
        'width'      => '400px',
        'height'     => '800px',
        'modalWidth' => '70',
        'bodyHeight' => '70',
        'closeButton' => true,
        'footer'      => '<a class="btn" data-dismiss="modal" data-bs-dismiss="modal" aria-hidden="true">' . Text::_('JCANCEL') . '</a>',
    )
);
if(strpos('form-control', $class) == false){
    $class  .= ' form-control';
}
if(strpos('class=', $class) == false){
    $class  = 'class="'.$class.'"';
}
?>
<div class="input-append input-group">
    <input type="text" <?php echo $required; ?> readonly="readonly" id="<?php echo $id; ?>_name" value="<?php
            echo htmlspecialchars((string) $title, ENT_QUOTES, 'UTF-8'); ?>" <?php echo (!empty($size)?$size:''). $class; ?>  placeholder="<?php echo Text::_('COM_TZ_PORTFOLIO_SELECT_AN_ARTICLE');?>" />
    <a id="<?php echo $id; ?>_select" class="btn btn-primary hasTooltip" title="<?php echo Text::_('COM_TZ_PORTFOLIO_CHANGE_ARTICLE');
        ?>" data-toggle="modal" data-bs-toggle="modal" href="#<?php echo $modalId;?>"><i class="icon-file me-1"></i><?php
        echo Text::_('JSELECT');?></a>
    <?php if($allowEdit){?>
        <a id="<?php echo $id; ?>_edit" class="btn<?php echo $value ? '' : ' hidden';?>" target="_blank"
           href="index.php?option=com_tz_portfolio&task=article.edit&id=<?php
           echo $value; ?>"><span class="icon-edit"></span><?php echo Text::_('JACTION_EDIT'); ?></a>
    <?php } ?>
    <a href="javascript:" id="<?php echo $id; ?>_clear" class="btn btn-danger<?php echo $value ? '' : ' hidden';?>" onclick="return tppClearArticle('<?php
    echo $id; ?>')"><span class="icon-remove"></span> <?php echo Text::_('JCLEAR'); ?></a>
</div>

    <input class="input-small" id="<?php echo $id; ?>" type="hidden" name="<?php echo $name; ?>" value="<?php
    echo htmlspecialchars($value, ENT_COMPAT, 'UTF-8') ?>"/>
<?php
//$doc    = Factory::getApplication() -> getDocument();
$wa->addInlineScript('
    (function(window){
        "use strict";
        window.tppClearArticle = function(id) {
            var field = document.getElementById(id);
            document.getElementById(id + "_name").value = "";
            field.value = "";
            document.getElementById(id + "_clear").classList.add("hidden");
            var edit = document.getElementById(id + "_edit");
            if (edit) edit.classList.add("hidden");
            document.getElementById(id + "_select").classList.remove("hidden");
            field.dispatchEvent(new Event("change", {bubbles: true}));
            '.($submitform?'field.closest("form").submit();':'').'
            return false;
        };
        window.'.$function.' = function(ids, titles, category){
            if (ids.length) {
                var fieldId = "'.$id.'";
                var field = document.getElementById(fieldId);
                var articleId = Array.isArray(ids) ? ids[0] : ids;
                field.value = articleId;
                document.getElementById(fieldId + "_name").value = Array.isArray(titles) ? titles[0] : titles;
                var modal = document.getElementById("'.$modalId.'");
                var instance = bootstrap.Modal.getOrCreateInstance(modal);
                // Bootstrap ignores hide() while the opening transition is active.
                var closeModal = function() { instance.hide(); };
                modal.addEventListener("shown.bs.modal", closeModal, {once: true});
                modal.addEventListener("hidden.bs.modal", function() {
                    modal.removeEventListener("shown.bs.modal", closeModal);
                }, {once: true});
                instance.hide();
                document.getElementById(fieldId + "_clear").classList.remove("hidden");
                '.($allowEdit?'
                var edit = document.getElementById(fieldId + "_edit");
                edit.classList.remove("hidden");
                edit.href = "index.php?option=com_tz_portfolio&task=article.edit&id=" + articleId;
                document.getElementById(fieldId + "_select").classList.add("hidden");':'').'
                field.dispatchEvent(new Event("change", {bubbles: true}));
                '.($submitform?'field.closest("form").submit();':'').'
            }
        };
    })(window);', ['position' => 'after']);
