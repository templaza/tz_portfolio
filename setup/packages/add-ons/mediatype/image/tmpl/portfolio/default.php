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

// No direct access.
defined('_JEXEC') or die;

$item   = $this -> item;
$image  = $this -> image;
$params = $this -> params;

if($params -> get('mt_image_show_image_category', 1) && $item && $image && isset($image -> url) && !empty($image -> url)):
    $caption    = (isset($image -> caption) && $image -> caption) ? $image -> caption : $item -> title;
    $size       = '';

    // "Lazy Load Images" (mt_image_uikit) also prints the image's width and height
    if($params -> get('mt_image_uikit', 0) && $this -> image_properties && is_array($this -> image_properties)){
        $size   = ' width="'.(int) $this -> image_properties[0].'" height="'.(int) $this -> image_properties[1].'"';
    }
?>
<div class="tz_portfolio_image">
    <a href="<?php echo htmlspecialchars((string) $item -> link, ENT_QUOTES, 'UTF-8', false);?>">
        <img src="<?php echo $this -> escape($image -> url); ?>" alt="<?php echo $this -> escape($caption); ?>" title="<?php
        echo $this -> escape($caption); ?>"<?php echo $size; ?> itemprop="thumbnailUrl" loading="lazy"/>
    </a>
</div>
<?php endif;?>
