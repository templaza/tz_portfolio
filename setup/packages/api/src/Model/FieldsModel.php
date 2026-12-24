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
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Common\ExtraFieldCommon;
use TemPlaza\Component\TZ_Portfolio\Administrator\Model\FieldsModel as AdministratorModel;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\ExtraFieldsFrontHelper;

/**
 * The extra fields as the web services show them.
 */
class FieldsModel extends AdministratorModel
{
    use ItemFromListTrait;

    protected function getListQuery()
    {
        $query = parent::getListQuery();

        if ($id = (int) $this->getState('filter.id')) {
            $query->where('f.id = ' . $id);
        }

        if (!$this->isEditor()) {
            $query->where('f.published = 1')
                ->where('(f.list_view = 1 OR f.detail_view = 1 OR f.advanced_search = 1)');
        }

        return $query;
    }

    public function getItems()
    {
        $rows   = ListModel::getItems() ?: [];
        $groups = $rows ? $this->groups() : [];

        return array_map(static function ($row) use ($groups) {
            $addon   = ExtraFieldsFrontHelper::getExtraField($row);
            $addon   = $addon instanceof ExtraFieldCommon ? $addon : null;
            $options = [];

            foreach (json_decode((string) $row->value) ?: [] as $option) {
                if (\is_object($option) && isset($option->text) && trim((string) $option->text) !== '') {
                    // An option without a value is stored with its text
                    $options[] = [
                        'value' => (string) (($option->value ?? '') !== '' ? $option->value : $option->text),
                        'text'  => trim(strip_tags((string) $option->text)),
                    ];
                }
            }

            return (object) [
                'id'              => (int) $row->id,
                'title'           => $row->title,
                'type'            => $row->type,
                'groups'          => $groups[(int) $row->id] ?? [],
                'multiple'        => $addon && $addon->multiple,
                'options'         => $options,
                'required'        => (bool) (new Registry($row->params))->get('required', 0),
                'description'     => (string) $row->description,
                'published'       => (int) $row->published,
                'access'          => (int) $row->access,
                'list_view'       => (int) $row->list_view,
                'detail_view'     => (int) $row->detail_view,
                'advanced_search' => (int) $row->advanced_search,
                'ordering'        => (int) $row->ordering,
                'created_by'      => (int) $row->created_by,
            ];
        }, $rows);
    }

    /**
     * @return  array  The groups by field
     */
    private function groups(): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['m.fieldsid', 'g.id', 'g.name']))
            ->from($db->quoteName('#__tz_portfolio_field_fieldgroup_map', 'm'))
            ->join('INNER', $db->quoteName('#__tz_portfolio_fieldgroups', 'g'), $db->quoteName('g.id') . ' = ' . $db->quoteName('m.groupid'))
            ->whereIn($db->quoteName('g.access'), $this->getCurrentUser()->getAuthorisedViewLevels())
            ->order($db->quoteName('g.id'));

        $groups = [];

        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $groups[(int) $row->fieldsid][] = ['id' => (int) $row->id, 'name' => $row->name];
        }

        return $groups;
    }
}
