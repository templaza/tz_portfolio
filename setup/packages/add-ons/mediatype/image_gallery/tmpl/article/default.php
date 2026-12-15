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

if(!$this -> item || !$this -> image_gallery){
    return;
}
?>
<div class="tz_portfolio_plus_image_gallery tz-portfolio-image-gallery">
    <?php echo GalleryHelper::renderSlider($this -> image_gallery, $this -> sliderOptions, $this -> sliderId,
        $this -> item -> title, $this -> lightboxButtons); ?>
</div>
