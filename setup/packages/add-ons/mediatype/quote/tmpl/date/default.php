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

$quote  = $this -> item && isset($this -> quote) ? $this -> quote : null;

if(!$quote){
    return;
}

$text   = isset($quote -> text) ? trim((string) $quote -> text) : '';
$author = isset($quote -> author) ? trim((string) $quote -> author) : '';
$showText   = $text !== '' && $this -> params -> get('show_quote_text', 1);
$showAuthor = $author !== '' && $this -> params -> get('show_quote_author', 1);

if(!$showText && !$showAuthor){
    return;
}
?>
<div class="TzQuote">
    <figure class="mb-0">
        <?php if($showText): // Editor text, filtered by Joomla's text filters when the article is saved ?>
        <blockquote class="blockquote"><?php echo $text; ?></blockquote>
        <?php endif; ?>
        <?php if($showAuthor): ?>
        <figcaption class="blockquote-footer mb-0"><?php echo htmlspecialchars($author, ENT_QUOTES, 'UTF-8'); ?></figcaption>
        <?php endif; ?>
    </figure>
</div>
