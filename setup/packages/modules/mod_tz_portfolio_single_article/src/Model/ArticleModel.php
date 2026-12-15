<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    TemPlaza

# Copyright: Copyright (C) 2011-2026 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://tzportfolio.com

# Technical Support:  Forum - https://github.com/templaza/tz_portfolio/issues/

# Family website: http://templaza.com

# Family Support: Forum - https://templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\Module\SingleArticle\Site\Model;

defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\Site\Model\ArticleModel as SiteArticleModel;

/**
 * The article model of TZ Portfolio, with the state set by the module instead of the request.
 */
class ArticleModel extends SiteArticleModel
{
    /**
     * The module sets the state.
     */
    protected function populateState()
    {
    }

    /**
     * A module does not count as a view of the article.
     *
     * @param   integer  $pk  Unused
     *
     * @return  boolean
     */
    public function hit($pk = 0)
    {
        return true;
    }
}
