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

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Model\CategoryModel as AdministratorModel;

/**
 * Saves and deletes a category for the web services.
 */
class CategoryModel extends AdministratorModel
{
    public function save($data)
    {
        if ($id = (int) ($data['id'] ?? 0)) {
            $table = $this->getTable();
            $table->load($id);

            // The request may name some of the options, and the form drops the options of add-ons
            foreach (['params', 'metadata'] as $column) {
                if (isset($data[$column]) && \is_array($data[$column])) {
                    $data[$column] = array_replace((new Registry($table->$column))->toArray(), $data[$column]);
                }
            }
        } else {
            $data['id'] = 0;

            // These columns have no default value in the database
            $data += ['metadesc' => '', 'metakey' => '', 'metadata' => [], 'params' => []];

            if (trim((string) ($data['alias'] ?? '')) === '') {
                [, $data['alias']] = $this->generateNewTitle($data['parent_id'], ApplicationHelper::stringURLSafe($data['title']), $data['title']);
            }
        }

        $data['associations'] ??= [];

        return parent::save($data);
    }

    protected function generateNewTitle($category_id, $alias, $title)
    {
        $table = $this->getTable();

        while ($alias !== '' && $table->load(['alias' => $alias, 'parent_id' => $category_id])) {
            $alias = \Joomla\String\StringHelper::increment($alias, 'dash');
        }

        return [$title, $alias];
    }

    public function hasArticles(int $id): bool
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__tz_portfolio_content_category_map', 'm'))
            ->join('INNER', $db->quoteName('#__tz_portfolio_content', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('m.contentid'))
            ->where($db->quoteName('m.catid') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        return (bool) $db->setQuery($query)->loadResult();
    }
}
