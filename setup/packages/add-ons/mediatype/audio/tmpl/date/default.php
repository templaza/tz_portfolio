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

use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Audio\Site\Helper\AudioHelper;

if(!$this -> params -> get('mt_show_cat_audio', 1) || !$this -> item || !$this -> audio){
    return;
}

$audio      = $this -> audio;
$title      = (string) $this -> item -> title;
// Without a thumbnail the player is shown instead of an empty box
$thumbnail  = $this -> params -> get('mt_audio_switcher', 'thumbnail') == 'thumbnail'
    ? AudioHelper::renderThumbnail($audio, $title, (string) $this -> item -> link) : '';
?>
<div class="tz_audio" itemprop="audio" itemscope itemtype="https://schema.org/AudioObject">
    <?php echo $thumbnail !== '' ? $thumbnail : AudioHelper::renderPlayer($audio, $title); ?>
</div>
