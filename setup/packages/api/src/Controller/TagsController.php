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

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\Exception\ResourceNotFound;

/**
 * Tags: read, create, change and delete.
 */
class TagsController extends AbstractController
{
    private const COLUMNS = ['title', 'alias', 'description', 'published'];

    protected $contentType = 'tags';

    protected $default_view = 'tags';

    protected $filters = [
        'search' => ['filter.search', 'STRING'],
        'state'  => ['filter.published', 'INT'],
    ];

    protected $orderings = ['id' => 't.id', 'title' => 't.title'];

    protected function allowAdd($data = [])
    {
        return (bool) $this->app->getIdentity()->authorise('core.create', 'com_tz_portfolio.tag');
    }

    protected function allowEdit($data = [], $key = 'id')
    {
        $this->load((int) ($data[$key] ?? 0));

        return (bool) $this->app->getIdentity()->authorise('core.edit', 'com_tz_portfolio.tag');
    }

    protected function allowDelete($data = [], $key = 'id'): bool
    {
        $this->load((int) ($data[$key] ?? 0));

        return (bool) $this->app->getIdentity()->authorise('core.delete', 'com_tz_portfolio.tag');
    }

    protected function preprocessSaveData(array $data): array
    {
        $id   = (int) ($data['id'] ?? 0);
        $tag  = $id ? $this->load($id) : null;
        $data = ['id' => $id] + array_intersect_key($this->request(), array_flip(self::COLUMNS));

        $data['title']     ??= $tag->title ?? '';
        $data['published'] ??= $tag->published ?? 1;

        // Like the switch in the list of the administrator
        if (!$this->app->getIdentity()->authorise('core.edit.state', 'com_tz_portfolio.tag')) {
            $data['published'] = $tag->published ?? 0;
        }

        return $data;
    }

    private function load(int $id): object
    {
        $table = $this->getModel('tag')->getTable();

        if (!$id || !$table->load($id)) {
            throw new ResourceNotFound(Text::_('JLIB_APPLICATION_ERROR_RECORD'), 404);
        }

        return $table;
    }
}
