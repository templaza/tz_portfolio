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
 * Groups of extra fields, to read.
 */
class FieldgroupsController extends AbstractController
{
    protected $contentType = 'fieldgroups';

    protected $default_view = 'fieldgroups';

    protected $filters = [
        'search' => ['filter.search', 'STRING'],
        'state'  => ['filter.published', 'INT'],
    ];

    protected $orderings = ['id' => 'g.id', 'name' => 'g.name', 'ordering' => 'g.ordering'];
}
