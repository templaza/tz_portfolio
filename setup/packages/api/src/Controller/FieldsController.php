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

namespace TemPlaza\Component\TZ_Portfolio\Api\Controller;

// no direct access
defined('_JEXEC') or die;

/**
 * Extra fields, to read: they tell which values an article takes.
 */
class FieldsController extends AbstractController
{
    protected $contentType = 'fields';

    protected $default_view = 'fields';

    protected $filters = [
        'search' => ['filter.search', 'STRING'],
        'state'  => ['filter.published', 'INT'],
        'group'  => ['filter.group', 'INT'],
        'type'   => ['filter.type', 'CMD'],
    ];

    protected $orderings = ['id' => 'f.id', 'title' => 'f.title', 'ordering' => 'f.ordering'];
}
