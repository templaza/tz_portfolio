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

/**
 * Gives a model of a list one item: the web services show an item by the same rules and with the same attributes as the list.
 */
trait ItemFromListTrait
{
    /**
     * @param   ?int  $pk  The id, or null for the one of the request
     *
     * @return  object|null  Null when there is no such item, or the user may not see it
     */
    public function getItem($pk = null)
    {
        $this->setState('filter.id', (int) ($pk ?? $this->getState($this->getName() . '.id')));

        return $this->getItems()[0] ?? null;
    }

    /**
     * Whether the user works on this kind of item, and so also sees what is not published.
     */
    protected function isEditor(): bool
    {
        $user = $this->getCurrentUser();

        return $user->authorise('core.edit', 'com_tz_portfolio') || $user->authorise('core.edit.state', 'com_tz_portfolio');
    }

    /**
     * A date, or null when there is none.
     */
    protected function date($value): ?string
    {
        return (int) $value ? (string) $value : null;
    }

    /**
     * The address of a file of the site.
     */
    protected function address(string $path): string
    {
        return \Joomla\CMS\Uri\Uri::root() . implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));
    }
}
