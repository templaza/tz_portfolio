<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    Sonny

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://tzportfolio.com

# Technical Support:  Forum - https://github.com/templaza/tz_portfolio/issues/

# Family website: http://templaza.com

# Family Support: Forum - https://templaza.com/Forums.html

-------------------------------------------------------------------------*/

// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;

if($feeds = $this -> feedBlog) {
    ?>
    <section class="tpd-card tp-feed-blog">
        <header class="tpd-card__header">
            <h3 class="tpd-card__title"><?php echo Text::_('COM_TZ_PORTFOLIO_LATEST_FROM_OUR_BLOG'); ?></h3>
        </header>
        <ul class="tpd-feed">
            <?php for ($i = 0, $max = min(count($feeds), 5); $i < $max; $i++) {
                $feed   = $feeds[$i];
                $uri    = $feed->uri || !$feed->isPermaLink ? trim($feed->uri) : trim($feed->guid);
                $uri    = $uri && stripos($uri, 'http') === 0 ? $uri : '';
                $title  = htmlspecialchars(trim($feed -> title), ENT_COMPAT, 'UTF-8');
            ?>
                <li>
                    <?php if ($uri) { ?>
                        <a href="<?php echo htmlspecialchars($uri, ENT_COMPAT, 'UTF-8'); ?>" target="_blank" rel="noopener"><?php echo $title; ?></a>
                    <?php } else { ?>
                        <span><?php echo $title; ?></span>
                    <?php } ?>
                    <span class="rss-date"><?php echo HTMLHelper::_('date', $feed->publishedDate, Text::_('DATE_FORMAT_LC3')); ?></span>
                </li>
            <?php } ?>
        </ul>
    </section>
    <?php
}
