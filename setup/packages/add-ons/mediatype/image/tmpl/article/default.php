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

if($item && $image && isset($image -> url) && !empty($image -> url)):
    $lightbox   = $params -> get('image_lightbox_enable', 1);
    $caption    = (isset($image -> caption) && $image -> caption) ? $image -> caption : $item -> title;
    $imagesrc   = (isset($image -> url_detail) && trim($image -> url_detail)) ? $image -> url_detail : $image -> url;
    $size       = '';

    // "Lazy Load Images" (mt_image_uikit): native lazy loading with the image's width and height
    $lazy       = $params -> get('mt_image_uikit', 0);
    if($lazy && $this -> image_properties && is_array($this -> image_properties)){
        $size   = ' width="'.(int) $this -> image_properties[0].'" height="'.(int) $this -> image_properties[1].'"';
    }
    ?>
    <div class="tp-image">
        <?php if($lightbox){ ?>
        <a class="image-title" data-thumb="<?php echo $this -> escape($imagesrc); ?>" data-id="image<?php
        echo time();?>"<?php echo $params -> get('image_lightbox_caption_enable', 1)
            ? ' data-caption="'.$this -> escape($this -> escape($caption)).'"' : '';?> href="<?php echo $this -> escape($imagesrc); ?>">
        <?php } ?>
            <img src="<?php echo $this -> escape($imagesrc); ?>" alt="<?php echo $this -> escape($caption); ?>" title="<?php
            echo $this -> escape($caption); ?>"<?php echo $size; ?> itemprop="image"<?php echo $lazy ? ' loading="lazy"' : ''; ?> />
        <?php if($lightbox){ ?>
        </a>
        <?php } ?>
    </div>
<?php endif;
