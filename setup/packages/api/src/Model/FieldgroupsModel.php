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
use TemPlaza\Component\TZ_Portfolio\Administrator\Model\GroupsModel as AdministratorModel;

/**
 * The groups of extra fields as the web services show them.
 */
class FieldgroupsModel extends AdministratorModel
{
    use ItemFromListTrait;

    protected function getListQuery()
    {
        $query = parent::getListQuery();

        if ($id = (int) $this->getState('filter.id')) {
            $query->where('g.id = ' . $id);
        }

        if (!$this->isEditor()) {
            $query->where('g.published = 1');
        }

        return $query;
    }

    public function getItems()
    {
        return array_map(static fn($row) => (object) [
            'id'          => (int) $row->id,
            'name'        => $row->name,
            'description' => (string) $row->description,
            'published'   => (int) $row->published,
            'access'      => (int) $row->access,
            'ordering'    => (int) $row->ordering,
            'fields'      => (int) $row->total,
        ], ListModel::getItems() ?: []);
    }
}
