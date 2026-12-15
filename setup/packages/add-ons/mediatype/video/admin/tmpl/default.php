<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    DuongTVTemPlaza

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;

$form   = $this -> form;
$group  = 'media.'.$this -> _name;
$video  = null;

if($this -> item && isset($this -> item -> media)){
    $media  = $this -> item -> media;
    if(isset($media[$this -> _name])) {
        $video = $media[$this -> _name];
    }
}

// Only the field of the chosen type is shown: the video id for YouTube and Vimeo, the code for Embed
Factory::getApplication() -> getDocument() -> getWebAssetManager() -> addInlineScript('
document.addEventListener("DOMContentLoaded", function(){
    var type = document.getElementById("jform_media_video_type");
    if(!type){ return; }
    var row = function(id){
        var field = document.getElementById(id);
        return field ? field.closest(".control-group") : null;
    };
    var update = function(){
        var embed = type.value === "embed", code = row("jform_media_video_code"), html = row("jform_media_video_embed_code");
        if(code){ code.hidden = embed; }
        if(html){ html.hidden = !embed; }
    };
    type.addEventListener("change", update);
    update();
});');
?>
<div class="control-group">
    <div class="control-label"><?php echo $form -> getLabel('type',$group);?></div>
    <div class="controls">
        <?php echo $form -> getInput('type',$group);?>
    </div>
</div>
<div class="control-group">
    <div class="control-label"><?php echo $form -> getLabel('code',$group);?></div>
    <div class="controls">
        <?php echo $form -> getInput('code',$group);?>
    </div>
</div>
<div class="control-group">
    <div class="control-label"><?php echo $form -> getLabel('embed_code',$group);?></div>
    <div class="controls">
        <?php echo $form -> getInput('embed_code',$group);?>
    </div>
</div>
<div class="control-group">
    <div class="control-label"><?php echo $form -> getLabel('thumbnail',$group);?></div>
    <div class="controls">
        <?php echo $form -> getInput('thumbnail',$group);?>
        <?php if($video && !empty($video['thumbnail'])){ ?>
            <div class="control-group">
                <?php echo $form -> getInput('thumbnail_remove',$group,$video['thumbnail']); ?>
            </div>
        <?php } ?>
    </div>
</div>
<div class="control-group">
    <div class="control-label"><?php echo $form -> getLabel('title',$group);?></div>
    <div class="controls">
        <?php echo $form -> getInput('title',$group);?>
    </div>
</div>
