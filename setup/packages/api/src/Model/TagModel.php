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
use Joomla\CMS\Language\Text;
use Joomla\Database\ParameterType;
use TemPlaza\Component\TZ_Portfolio\Administrator\Model\TagModel as AdministratorModel;

/**
 * Saves and deletes a tag for the web services.
 */
class TagModel extends AdministratorModel
{
    public function save($data)
    {
        $id    = (int) ($data['id'] ?? 0);
        $alias = ApplicationHelper::stringURLSafe((string) ($data['alias'] ?? ''));

        // Fill the state before the save sets the new id in it. The first read would replace the id otherwise
        $this->getState();

        // The title and the alias of a tag are unique
        if ($this->exists('title', (string) $data['title'], $id) || ($alias !== '' && $this->exists('alias', $alias, $id))) {
            $this->setError(Text::sprintf('COM_TZ_PORTFOLIO_API_ERROR_TAG_EXISTS', $data['title']));

            return false;
        }

        if ($alias === '' && !$id) {
            [, $data['alias']] = $this->generateNewTitle(0, ApplicationHelper::stringURLSafe($data['title']), $data['title']);
        }

        unset($data['articles_assignment']);

        return parent::save($data);
    }

    private function exists(string $column, string $value, int $id): bool
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__tz_portfolio_tags'))
            ->where($db->quoteName($column) . ' = :value')
            ->where($db->quoteName('id') . ' <> :id')
            ->bind(':value', $value)
            ->bind(':id', $id, ParameterType::INTEGER);

        return (bool) $db->setQuery($query)->loadResult();
    }
}
