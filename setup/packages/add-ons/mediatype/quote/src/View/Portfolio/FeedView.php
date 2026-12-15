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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Quote\Site\View\Portfolio;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

/**
 * In a feed the quote replaces the description and the author of the article.
 */
class FeedView extends BaseHtmlView
{
    protected $item     = null;
    protected $params   = null;

    public function display($tpl = null){
        $model  = $this -> getModel();
        $item   = $this -> item ?: $model -> getItem();

        $this -> params = $model -> getState('params');

        if($item && isset($item -> media -> quote)){
            $quote  = $item -> media -> quote;

            $item -> description        = '<em>' . (string) ($quote -> text ?? '') . '</em>';
            $item -> created_by_alias   = null;
            $item -> author             = strip_tags((string) ($quote -> author ?? ''));
        }
    }
}
