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

// No direct access.
defined('_JEXEC') or die;

$form   = $this -> form;
$group  = 'media.'.$this -> _name;
$quote  = null;
if($this -> item && isset($this -> item -> media)){
    $quote  = $this -> item -> media;
    if(isset($quote[$this -> _name])) {
        $quote = $quote[$this -> _name];
    }
}
?>

<div class="control-group">
    <div class="control-label"><?php echo $form -> getLabel('author',$group);?></div>
    <div class="controls">
        <?php echo $form -> getInput('author',$group);?>
    </div>
</div>
<div class="control-group">
    <div class="control-label"><?php echo $form -> getLabel('text',$group);?></div>
    <div class="controls">
        <?php echo $form -> getInput('text',$group);?>
    </div>
</div>