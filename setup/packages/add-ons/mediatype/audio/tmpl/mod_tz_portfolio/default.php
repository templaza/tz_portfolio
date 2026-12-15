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

if(!$params -> get('mt_show_audio', 1) || !isset($item, $audio) || !$item || !$audio){
    return;
}

$title      = (string) $item -> title;
// Without a thumbnail the player is shown instead of an empty box
$thumbnail  = $params -> get('mt_audio_switcher', 'thumbnail') == 'thumbnail'
    ? AudioHelper::renderThumbnail($audio, $title, (string) $item -> link) : '';
?>
<div class="tz_audio">
    <?php echo $thumbnail !== '' ? $thumbnail : AudioHelper::renderPlayer($audio, $title); ?>
</div>
