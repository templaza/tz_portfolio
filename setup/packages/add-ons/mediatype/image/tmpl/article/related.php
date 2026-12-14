<?php
/*------------------------------------------------------------------------

# TZ Portfolio Plus Extension

# ------------------------------------------------------------------------

# author    DuongTVTemPlaza

# copyright Copyright (C) 2015 templaza.com. All Rights Reserved.

# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Websites: http://templaza.com

# Technical Support:  Forum - http://templaza.com/Forum

-------------------------------------------------------------------------*/

// No direct access.
defined('_JEXEC') or die;

$item   = $this -> item;
$image  = $this -> image;
$params = $this -> params;

if($item && $image && isset($image -> url) && !empty($image -> url)):
    if($params -> get('mt_image_related_show_image', 1)):
        $caption    = (isset($image -> caption) && $image -> caption) ? $image -> caption : $item -> title;
?>
<div class="TzImage mb-1">
    <a href="<?php echo htmlspecialchars((string) $item -> link, ENT_QUOTES, 'UTF-8', false);?>">
        <img src="<?php echo $this -> escape($image -> related_url);?>"
             alt="<?php echo $this -> escape($caption);?>"
             title="<?php echo $this -> escape($caption);?>"
             itemprop="image" loading="lazy"/>
    </a>
</div>
<?php
    endif;
endif;
