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

namespace TemPlaza\Component\TZ_Portfolio\Api\Model;

// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Model\CategoriesModel as AdministratorModel;

/**
 * The categories as the web services show them.
 */
class CategoriesModel extends AdministratorModel
{
    use ItemFromListTrait;

    public function getListQuery()
    {
        $this->setState('list.select', 'a.*');
        $this->setState('filter.extension', 'com_tz_portfolio');

        $query = parent::getListQuery();

        if ($id = (int) $this->getState('filter.id')) {
            $query->where('a.id = ' . $id);
        }

        if ($parent = (int) $this->getState('filter.parent_id')) {
            $query->where('a.parent_id = ' . $parent);
        }

        if (!$this->isEditor()) {
            $query->where('(a.published = 1 OR a.created_user_id = ' . (int) $this->getCurrentUser()->id . ')');
        }

        return $query;
    }

    public function getItems()
    {
        $editor = $this->isEditor();

        return array_map(fn($row) => (object) [
            'id'              => (int) $row->id,
            'title'           => $row->title,
            'alias'           => $row->alias,
            'path'            => $row->path,
            'parent_id'       => (int) $row->parent_id,
            'level'           => (int) $row->level,
            'published'       => (int) $row->published,
            'access'          => (int) $row->access,
            'language'        => $row->language,
            'groupid'         => (int) $row->groupid,
            'template_id'     => (int) $row->template_id,
            'image'           => $row->images ? $this->address(explode('#', $row->images)[0]) : null,
            'images'          => (string) $row->images,
            'description'     => (string) $row->description,
            'note'            => $editor ? $row->note : '',
            'created_user_id' => (int) $row->created_user_id,
            'created_time'    => $this->date($row->created_time),
            'modified_time'   => $this->date($row->modified_time),
            'metakey'         => (string) $row->metakey,
            'metadesc'        => (string) $row->metadesc,
            'metadata'        => (new Registry($row->metadata))->toObject(),
            'params'          => $editor ? (new Registry($row->params))->toObject() : new \stdClass(),
        ], ListModel::getItems() ?: []);
    }
}
