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

use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Image_gallery\Site\Helper\GalleryHelper;

$params = $this -> params;
$item   = $this -> item;
$slider = $this -> image_gallery;

if(!$item || !$slider || !$params -> get('mt_show_image_gallery', 1)){
    return;
}
?>
<div class="tz_portfolio_plus_image_gallery tz-portfolio-image-gallery">
    <?php if($this -> sliderId !== ''): ?>
        <?php echo GalleryHelper::renderSlider($slider, $this -> sliderOptions, $this -> sliderId, $item -> title); ?>
    <?php else: ?>
    <a<?php echo $params -> get('tz_use_lightbox', 0) ? ' class="fancybox fancybox.iframe"' : ''; ?>
        href="<?php echo htmlspecialchars((string) $item -> link, ENT_QUOTES, 'UTF-8'); ?>">
        <img src="<?php echo htmlspecialchars($slider -> thumbnail, ENT_QUOTES, 'UTF-8'); ?>"
             alt="<?php echo htmlspecialchars((string) $item -> title, ENT_QUOTES, 'UTF-8'); ?>"
             itemprop="thumbnailUrl"/>
    </a>
    <?php endif; ?>
</div>
