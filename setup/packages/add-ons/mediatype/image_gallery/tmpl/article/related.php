<?php
/*------------------------------------------------------------------------

# TZ Portfolio Plus Extension

# ------------------------------------------------------------------------

# author    DuongTVTemPlaza

# copyright Copyright (C) 2015 templaza.com. All Rights Reserved.

# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Websites: http://www.templaza.com

# Technical Support:  Forum - http://templaza.com/Forum

-------------------------------------------------------------------------*/

// No direct access.
defined('_JEXEC') or die;

$item   = $this -> item;
$slider = $this -> image_gallery;
$params = $this -> params;

if(!$item || !$slider || !$params -> get('mt_img_gallery_related_show_image', 1)){
    return;
}

$alt    = $slider -> caption[0] !== '' ? $slider -> caption[0] : $item -> title;
?>
<a<?php echo $params -> get('tz_use_lightbox', 1) ? ' class="fancybox fancybox.iframe"' : ''; ?>
    href="<?php echo htmlspecialchars((string) $item -> link, ENT_QUOTES, 'UTF-8'); ?>">
    <img src="<?php echo htmlspecialchars($slider -> url[0], ENT_QUOTES, 'UTF-8'); ?>"
         alt="<?php echo htmlspecialchars((string) $alt, ENT_QUOTES, 'UTF-8'); ?>"
         itemprop="thumbnailUrl"/>
</a>
