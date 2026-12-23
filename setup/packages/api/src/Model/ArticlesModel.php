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

use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\CMS\Router\Route;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Model\ArticlesModel as AdministratorModel;
use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Image_gallery\Site\Helper\GalleryHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\SearchHelper;

/**
 * The articles as the web services show them.
 */
class ArticlesModel extends AdministratorModel
{
    use ItemFromListTrait;

    /**
     * The sizes that the add-on Image stores next to the original.
     */
    private const SIZES = ['xs', 's', 'm', 'l', 'xl'];

    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        parent::__construct($config, $factory);

        $this->filter_fields[] = 'a.modified';
    }

    protected function getListQuery()
    {
        $this->setState('list.select', 'a.*');

        $db    = $this->getDatabase();
        $user  = $this->getCurrentUser();
        $query = parent::getListQuery();

        if ($id = (int) $this->getState('filter.id')) {
            $query->where($db->quoteName('a.id') . ' = :id')->bind(':id', $id, ParameterType::INTEGER);
        }

        foreach (['category' => ['content_category_map', 'catid'], 'tag' => ['tag_content_map', 'tagsid']] as $filter => [$table, $column]) {
            if (is_numeric($value = $this->getState('filter.' . $filter))) {
                $query->where($db->quoteName('a.id') . ' IN (' . $db->getQuery(true)
                    ->select($db->quoteName('contentid'))
                    ->from($db->quoteName('#__tz_portfolio_' . $table))
                    ->where($db->quoteName($column) . ' = ' . (int) $value) . ')');
            }
        }

        if (is_numeric($featured = $this->getState('filter.featured'))) {
            $query->where($db->quoteName('a.featured') . ' = ' . (int) (bool) $featured);
        }

        foreach (['modified_start' => '>=', 'modified_end' => '<='] as $filter => $operator) {
            if ($date = strtotime((string) $this->getState('filter.' . $filter))) {
                $query->where($db->quoteName('a.modified') . ' ' . $operator . ' ' . $db->quote(gmdate('Y-m-d H:i:s', $date)));
            }
        }

        // Who does not work on the articles sees what the site shows, and their own articles
        if (!$this->isEditor()) {
            $now    = $db->quote(gmdate('Y-m-d H:i:s'));
            $null   = $db->quote($db->getNullDate());
            $levels = implode(',', array_map('intval', $user->getAuthorisedViewLevels()));

            $query->where('(a.created_by = ' . (int) $user->id . ' OR (a.state IN (1, 2) AND c.published = 1 AND c.access IN (' . $levels . ')'
                . ' AND (a.publish_up IS NULL OR a.publish_up = ' . $null . ' OR a.publish_up <= ' . $now . ')'
                . ' AND (a.publish_down IS NULL OR a.publish_down = ' . $null . ' OR a.publish_down >= ' . $now . ')))');
        }

        return $query;
    }

    public function getItems()
    {
        // Not the parent: it turns the media type into a label for the list of the administrator
        $rows = ListModel::getItems() ?: [];

        if (!$rows) {
            return [];
        }

        $user       = $this->getCurrentUser();
        $editor     = $this->isEditor();
        $ids        = array_map('intval', array_column($rows, 'id'));
        $locked     = $this->locked($ids);
        $categories = $this->categories($ids);
        $tags       = $this->tags($ids);
        $values     = $this->values($ids);

        return array_map(function ($row) use ($user, $editor, $locked, $categories, $tags, $values) {
            $id     = (int) $row->id;
            $works  = $editor || $row->created_by == $user->id;
            $hidden = isset($locked[$id]) && !$works;
            $media  = $hidden ? [] : (json_decode((string) $row->media, true) ?: []);
            $image  = $this->image($id, $media);
            $main   = array_values(array_filter($categories[$id] ?? [], static fn($category) => $category->main))[0] ?? null;

            return (object) [
                'id'               => $id,
                'title'            => $row->title,
                'alias'            => $row->alias,
                'link'             => $this->link($row, $main),
                'state'            => (int) $row->state,
                'featured'         => (int) $row->featured,
                'access'           => (int) $row->access,
                'language'         => $row->language,
                'catid'            => (int) $row->catid,
                'second_catid'     => array_values(array_diff(array_column($categories[$id] ?? [], 'id'), [(int) $row->catid])),
                'categories'       => array_map(static fn($c) => ['id' => $c->id, 'title' => $c->title], $categories[$id] ?? []),
                'tags'             => $tags[$id] ?? [],
                'groupid'          => (int) $row->groupid,
                'introtext'        => $hidden ? '' : (string) $row->introtext,
                'fulltext'         => $hidden ? '' : (string) $row->fulltext,
                'fields'           => $hidden ? [] : $this->fields($id, $values[$id] ?? []),
                'type'             => $row->type,
                'image'            => $image ? $this->address($image[0]) : null,
                'image_sizes'      => (object) array_map([$this, 'address'], $image[1] ?? []),
                'media'            => (object) $media,
                'protected'        => isset($locked[$id]),
                'created'          => $this->date($row->created),
                'created_by'       => (int) $row->created_by,
                'created_by_alias' => $row->created_by_alias,
                'author'           => $row->created_by_alias ?: (string) $row->author_name,
                'modified'         => $this->date($row->modified),
                'publish_up'       => $this->date($row->publish_up),
                'publish_down'     => $this->date($row->publish_down),
                'hits'             => (int) $row->hits,
                'priority'         => (int) $row->priority,
                'ordering'         => (int) $row->ordering,
                'template_id'      => (int) $row->template_id,
                'metakey'          => (string) $row->metakey,
                'metadesc'         => (string) $row->metadesc,
                'metadata'         => (new Registry($row->metadata))->toObject(),
                'attribs'          => $works ? (new Registry($row->attribs))->toObject() : new \stdClass(),
            ];
        }, $rows);
    }

    private function link(object $row, ?object $category): string
    {
        $catid = $category ? $category->id . ':' . $category->alias : (int) $row->catid;

        return Route::link('site', RouteHelper::getArticleRoute($row->id . ':' . $row->alias, $catid, $row->language), false, Route::TLS_IGNORE, true);
    }

    /**
     * The articles that the add-on Password keeps behind a password.
     */
    private function locked(array $ids): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('d.content_id'))
            ->from($db->quoteName('#__tz_portfolio_addon_data', 'd'))
            ->join('INNER', $db->quoteName('#__tz_portfolio_extensions', 'e'), $db->quoteName('e.id') . ' = ' . $db->quoteName('d.extension_id'))
            ->where($db->quoteName('e.folder') . ' = ' . $db->quote('content'))
            ->where($db->quoteName('e.element') . ' = ' . $db->quote('password'))
            ->where($db->quoteName('e.published') . ' = 1')
            ->where($db->quoteName('d.element') . ' = ' . $db->quote('content_password'))
            ->where($db->quoteName('d.value') . " <> ''")
            ->whereIn($db->quoteName('d.content_id'), $ids);

        return array_flip($db->setQuery($query)->loadColumn());
    }

    /**
     * @return  array  The categories by article, the main one first
     */
    private function categories(array $ids): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['m.contentid', 'm.main', 'c.id', 'c.title', 'c.alias']))
            ->from($db->quoteName('#__tz_portfolio_content_category_map', 'm'))
            ->join('INNER', $db->quoteName('#__tz_portfolio_categories', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('m.catid'))
            ->whereIn($db->quoteName('m.contentid'), $ids)
            ->order($db->quoteName('m.main') . ' DESC, ' . $db->quoteName('c.lft'));

        $categories = [];

        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $row->id                              = (int) $row->id;
            $categories[(int) $row->contentid][] = $row;
        }

        return $categories;
    }

    private function tags(array $ids): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['m.contentid', 't.id', 't.title', 't.alias']))
            ->from($db->quoteName('#__tz_portfolio_tag_content_map', 'm'))
            ->join('INNER', $db->quoteName('#__tz_portfolio_tags', 't'), $db->quoteName('t.id') . ' = ' . $db->quoteName('m.tagsid'))
            ->whereIn($db->quoteName('m.contentid'), $ids)
            ->order($db->quoteName('t.title'));

        if (!$this->isEditor()) {
            $query->where($db->quoteName('t.published') . ' = 1');
        }

        $tags = [];

        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $tags[(int) $row->contentid][] = ['id' => (int) $row->id, 'title' => $row->title, 'alias' => $row->alias];
        }

        return $tags;
    }

    /**
     * @return  array  The stored values of the extra fields: article => [field => value]
     */
    private function values(array $ids): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['contentid', 'fieldsid', 'value']))
            ->from($db->quoteName('#__tz_portfolio_field_content_map'))
            ->whereIn($db->quoteName('contentid'), $ids);

        $values = [];

        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $values[(int) $row->contentid][(int) $row->fieldsid] = (string) $row->value;
        }

        return $values;
    }

    /**
     * The extra fields of an article: the value as it is stored, to read and to send back, and the text that people read.
     */
    private function fields(int $id, array $values): array
    {
        $texts  = $values ? SearchHelper::articleFields($id, $this->getCurrentUser()->getAuthorisedViewLevels()) : [];
        $texts  = array_column($texts, 'texts', 'id');
        $fields = [];

        foreach ($this->knownFields() as $field) {
            $value = $values[$field->id] ?? '';

            if ($value === '') {
                continue;
            }

            if ($field->multiple) {
                $value = explode('|', $value);
            } elseif ($field->type === 'project') {
                // Articles by id
                $value = array_map('intval', explode('|', $value));
            } elseif ($value[0] === '{') {
                $value = json_decode($value) ?? $value;
            }

            $fields[] = [
                'id'    => $field->id,
                'title' => $field->title,
                'type'  => $field->type,
                'value' => $value,
                'text'  => implode(', ', $texts[$field->id] ?? []),
            ];
        }

        return $fields;
    }

    private function knownFields(): array
    {
        static $fields;

        if ($fields === null) {
            $model = $this->getMVCFactory()->createModel('Fields', 'Api', ['ignore_request' => true]);
            $model->setState('filter.published', 1);
            $fields = $model->getItems();
        }

        return $fields;
    }

    /**
     * The picture of an article: its image, the first image of its gallery, or the thumbnail of its video or audio.
     *
     * @return  array  Path of the original and the paths of the smaller ones by size, or nothing
     */
    private function image(int $id, array $media): array
    {
        $paths = [$media['image']['url'] ?? '', $media['video']['thumbnail'] ?? '', $media['audio']['thumbnail'] ?? ''];

        if (class_exists(GalleryHelper::class) && ($first = (array) ($media['image_gallery']['url'] ?? []))) {
            $paths[] = GalleryHelper::path((string) reset($first), $id);
        }

        foreach ($paths as $path) {
            $path = \is_string($path) ? ltrim($path, '/') : '';
            $dot  = strrpos($path, '.');

            if (!$dot || str_contains($path, '..')) {
                continue;
            }

            [$name, $type] = [substr($path, 0, $dot), substr($path, $dot)];

            foreach ([$name . '_o' . $type, $path] as $original) {
                if (is_file(JPATH_ROOT . '/' . $original)) {
                    $sizes = [];

                    foreach (self::SIZES as $size) {
                        if (is_file(JPATH_ROOT . '/' . $name . '_' . $size . $type)) {
                            $sizes[$size] = $name . '_' . $size . $type;
                        }
                    }

                    return [$original, $sizes];
                }
            }
        }

        return [];
    }
}
