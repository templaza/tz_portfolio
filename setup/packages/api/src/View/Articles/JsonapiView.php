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

namespace TemPlaza\Component\TZ_Portfolio\Api\View\Articles;

// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\JsonApiView as BaseApiView;

/**
 * The attributes of an article.
 */
class JsonapiView extends BaseApiView
{
    protected $fieldsToRenderItem = [
        'id', 'title', 'alias', 'link', 'state', 'featured', 'access', 'language', 'catid', 'second_catid', 'categories',
        'tags', 'groupid', 'introtext', 'fulltext', 'fields', 'type', 'image', 'image_sizes', 'media', 'protected', 'created',
        'created_by', 'created_by_alias', 'author', 'modified', 'publish_up', 'publish_down', 'hits', 'priority', 'ordering',
        'template_id', 'metakey', 'metadesc', 'metadata', 'attribs',
    ];

    protected $fieldsToRenderList = [
        'id', 'title', 'alias', 'link', 'state', 'featured', 'access', 'language', 'catid', 'second_catid', 'categories',
        'tags', 'groupid', 'introtext', 'fulltext', 'fields', 'type', 'image', 'image_sizes', 'media', 'protected', 'created',
        'created_by', 'created_by_alias', 'author', 'modified', 'publish_up', 'publish_down', 'hits', 'priority', 'ordering',
        'template_id', 'metakey', 'metadesc', 'metadata',
    ];
}
