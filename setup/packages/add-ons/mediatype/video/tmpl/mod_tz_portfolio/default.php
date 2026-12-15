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

use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Video\Site\Helper\VideoHelper;

if(!$params -> get('mt_show_video', 1) || !isset($item, $video) || !$item || !$video){
    return;
}

$title      = (string) $item -> title;
// Without a thumbnail the player is shown instead of an empty box
$thumbnail  = $params -> get('mt_video_switcher', 'thumbnail') == 'thumbnail'
    ? VideoHelper::renderThumbnail($video, $title, (string) $item -> link) : '';
?>
<div class="tz_portfolio_plus_video tz_video">
    <?php echo $thumbnail !== '' ? $thumbnail : VideoHelper::renderPlayer($video, $title); ?>
</div>
