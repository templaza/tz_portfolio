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

namespace TemPlaza\Component\TZ_Portfolio\Api\View\Fields;

// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\JsonApiView as BaseApiView;

/**
 * The attributes of an extra field.
 */
class JsonapiView extends BaseApiView
{
    protected $fieldsToRenderItem = [
        'id', 'title', 'type', 'groups', 'multiple', 'options', 'required', 'description', 'published', 'access', 'list_view',
        'detail_view', 'advanced_search', 'ordering',
    ];

    protected $fieldsToRenderList = [
        'id', 'title', 'type', 'groups', 'multiple', 'options', 'required', 'description', 'published', 'access', 'list_view',
        'detail_view', 'advanced_search', 'ordering',
    ];
}
