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

// Included by the add-on (not by a view): $item, $image, $image_properties and $params come from it.
if($item && $image && isset($image -> url) && !empty($image -> url)):
    if($params -> get('mt_show_image',1)):
        $caption    = (isset($image -> caption) && $image -> caption) ? $image -> caption : $item -> title;
        $caption    = htmlspecialchars((string) $caption, ENT_QUOTES, 'UTF-8');
        $lazy       = $params -> get('mt_image_uikit', 0);
        $size       = '';

        // "Lazy Load Images" (mt_image_uikit): native lazy loading with the image's width and height
        if($lazy && !empty($image_properties) && is_array($image_properties)){
            $size   = ' width="'.(int) $image_properties[0].'" height="'.(int) $image_properties[1].'"';
        }
        ?>
        <div class="tz_portfolio_plus_image">
            <a href="<?php echo htmlspecialchars((string) $item -> link, ENT_QUOTES, 'UTF-8', false);?>">
                <img src="<?php echo htmlspecialchars((string) $image -> url, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php
                echo $caption; ?>" title="<?php echo $caption; ?>"<?php echo $size; ?> itemprop="image"<?php
                echo $lazy ? ' loading="lazy"' : ''; ?> />
            </a>
        </div>
    <?php endif;?>
<?php endif;?>
