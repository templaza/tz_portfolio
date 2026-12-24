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

use Joomla\CMS\Language\Associations;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\Exception\ResourceNotFound;
use Joomla\CMS\MVC\Controller\Exception\Save;
use Tobscure\JsonApi\Exception\InvalidParameterException;

/**
 * Categories: read, create, change and delete.
 */
class CategoriesController extends AbstractController
{
    private const COLUMNS = [
        'title', 'alias', 'note', 'description', 'parent_id', 'published', 'access', 'language', 'groupid', 'template_id',
        'images', 'metakey', 'metadesc', 'metadata', 'params',
    ];

    protected $contentType = 'categories';

    protected $default_view = 'categories';

    protected $filters = [
        'search'   => ['filter.search', 'STRING'],
        'state'    => ['filter.published', 'INT'],
        'parent'   => ['filter.parent_id', 'INT'],
        'level'    => ['filter.level', 'INT'],
        'access'   => ['filter.access', 'INT'],
        'language' => ['filter.language', 'STRING'],
    ];

    protected $orderings = ['id' => 'a.id', 'title' => 'a.title', 'ordering' => 'a.lft', 'created' => 'a.created_time'];

    protected function allowAdd($data = [])
    {
        return $this->allowIn((int) ($data['parent_id'] ?? 0));
    }

    protected function allowEdit($data = [], $key = 'id')
    {
        $id       = (int) ($data[$key] ?? 0);
        $category = $this->load($id);
        $request  = $this->request();
        $user     = $this->app->getIdentity();
        $asset    = 'com_tz_portfolio.category.' . $id;
        $allow    = $user->authorise('core.edit', $asset)
            || ($user->authorise('core.edit.own', $asset) && $category->created_user_id == $user->id);

        // A category can only move to a category where the user may create categories
        if ($allow && isset($request['parent_id']) && (int) $request['parent_id'] !== (int) $category->parent_id) {
            $allow = $this->allowIn((int) $request['parent_id']);
        }

        return $allow;
    }

    protected function allowDelete($data = [], $key = 'id'): bool
    {
        $id       = (int) ($data[$key] ?? 0);
        $category = $this->load($id);
        $user     = $this->app->getIdentity();
        $asset    = 'com_tz_portfolio.category.' . $id;

        return $user->authorise('core.delete', $asset)
            || ($user->authorise('core.delete.own', $asset) && $category->created_user_id == $user->id);
    }

    protected function preprocessSaveData(array $data): array
    {
        $request  = $this->request();
        $id       = (int) ($data['id'] ?? 0);
        $category = $id ? $this->load($id) : null;
        $data     = ['id' => $id, 'extension' => 'com_tz_portfolio'] + array_intersect_key($request, array_flip(self::COLUMNS));

        $data['title']    ??= $category->title ?? '';
        $data['parent_id']  = (int) ($data['parent_id'] ?? $category->parent_id ?? 0) ?: 1;

        if (!$category) {
            $data += ['access' => (int) $this->app->get('access', 1), 'language' => '*', 'published' => 0];
        }

        $table = $this->getModel('category')->getTable();

        // Only below another category of TZ Portfolio, and not below itself
        if ($data['parent_id'] !== 1 && (!$table->load($data['parent_id']) || $table->extension !== 'com_tz_portfolio'
            || ($category && $table->lft >= $category->lft && $table->rgt <= $category->rgt))) {
            throw new InvalidParameterException(Text::sprintf('COM_TZ_PORTFOLIO_API_ERROR_VALUE', 'parent_id', $data['parent_id']), 400, null, 'parent_id');
        }

        if ($id && Associations::isEnabled()) {
            $data['associations'] = (array) $this->getModel('category')->getItem($id)->associations;
        }

        return $data;
    }

    /**
     * A category with articles or other categories in it stays: they would go with it, or lose their category.
     */
    public function delete($id = null)
    {
        $id    = (int) ($id ?? $this->input->getInt('id'));
        $table = $this->load($id);

        if ($table->rgt - $table->lft > 1 || $this->getModel('category')->hasArticles($id)) {
            throw new Save(Text::sprintf('COM_TZ_PORTFOLIO_API_ERROR_CATEGORY_IN_USE', $table->title), 409);
        }

        parent::delete($id);
    }

    private function load(int $id): object
    {
        $table = $this->getModel('category')->getTable();

        if (!$id || !$table->load($id) || $table->extension !== 'com_tz_portfolio') {
            throw new ResourceNotFound(Text::_('JLIB_APPLICATION_ERROR_RECORD'), 404);
        }

        return $table;
    }

    private function allowIn(int $parent): bool
    {
        return (bool) $this->app->getIdentity()->authorise('core.create', 'com_tz_portfolio.category' . ($parent > 1 ? '.' . $parent : ''));
    }
}
