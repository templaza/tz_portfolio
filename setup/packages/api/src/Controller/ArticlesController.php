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

use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Language\Associations;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\Exception\ResourceNotFound;
use Joomla\CMS\MVC\Controller\Exception\Save;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Helper\ACLHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use Tobscure\JsonApi\Exception\InvalidParameterException;

/**
 * Articles: read, create, change and delete.
 */
class ArticlesController extends AbstractController
{
    /**
     * The columns that a request may set. Tags, extra fields, media and the text are handled on their own.
     */
    private const COLUMNS = [
        'title', 'alias', 'articletext', 'state', 'featured', 'catid', 'second_catid', 'groupid', 'type', 'template_id',
        'priority', 'ordering', 'access', 'language', 'created', 'created_by', 'created_by_alias', 'publish_up',
        'publish_down', 'metakey', 'metadesc', 'metadata', 'attribs',
    ];

    /**
     * The media types with plain values. The images of a gallery can only be changed in the form.
     */
    private const MEDIA = ['image', 'video', 'audio', 'quote', 'link'];

    protected $contentType = 'articles';

    protected $default_view = 'articles';

    protected $filters = [
        'search'         => ['filter.search', 'STRING'],
        'state'          => ['filter.published', 'INT'],
        'category'       => ['filter.category', 'INT'],
        'tag'            => ['filter.tag', 'INT'],
        'featured'       => ['filter.featured', 'INT'],
        'author'         => ['filter.author_id', 'INT'],
        'type'           => ['filter.type', 'CMD'],
        'language'       => ['filter.language', 'STRING'],
        'modified_start' => ['filter.modified_start', 'STRING'],
        'modified_end'   => ['filter.modified_end', 'STRING'],
    ];

    protected $orderings = [
        'id'         => 'a.id',
        'title'      => 'a.title',
        'created'    => 'a.created',
        'modified'   => 'a.modified',
        'publish_up' => 'a.publish_up',
        'ordering'   => 'a.ordering',
        'hits'       => 'a.hits',
        'priority'   => 'a.priority',
    ];

    protected function allowAdd($data = [])
    {
        $catid = (int) ($data['catid'] ?? 0);

        if (!$this->allowCategory($catid)) {
            return false;
        }

        if (COM_TZ_PORTFOLIO_EDITION == 'free') {
            // Counted like in the administrator: without the trash
            $model = $this->factory->createModel('Articles', 'Administrator', ['ignore_request' => true]);
            $model->setState('filter.published', '');

            if ($model->getTotal() >= COM_TZ_PORTFOLIO_FREE_ARTICLES) {
                throw new Save(Text::sprintf('COM_TZ_PORTFOLIO_ARTICLE_LIMIT_ERROR', COM_TZ_PORTFOLIO_FREE_ARTICLES), 403);
            }
        }

        return true;
    }

    /**
     * The same rules as in the administrator, see ArticleController::allowEdit().
     */
    protected function allowEdit($data = [], $key = 'id')
    {
        $id      = (int) ($data[$key] ?? 0);
        $article = $this->load($id);
        $request = $this->request();
        $user    = $this->app->getIdentity();
        $asset   = 'com_tz_portfolio.article.' . $id;
        $own     = $article->created_by == $user->id;
        $edit    = $user->authorise('core.edit', $asset);
        $editOwn = $user->authorise('core.edit.own', $asset);
        $pending = \in_array((int) $article->state, [3, 4], true);

        if (ACLHelper::allowApprove($article)) {
            $allow = $edit || $pending || ($editOwn && $own);
        } else {
            $allow = ($edit || $editOwn) && $own && $article->state != 4;
        }

        // An article can only move to a category where the user may create articles
        if ($allow && !empty($request['catid']) && (int) $request['catid'] !== (int) $article->catid) {
            $allow = $this->allowCategory((int) $request['catid']);
        }

        return $allow;
    }

    protected function allowDelete($data = [], $key = 'id'): bool
    {
        $id      = (int) ($data[$key] ?? 0);
        $article = $this->load($id);
        $user    = $this->app->getIdentity();
        $asset   = 'com_tz_portfolio.article.' . $id;

        return $user->authorise('core.delete', $asset)
            || ($user->authorise('core.delete.own', $asset) && $article->created_by == $user->id);
    }

    /**
     * Turns the request into the data of the form of an article.
     *
     * Only what the request names is changed: Joomla fills up a PATCH request with the stored columns, but some of them
     * would not survive the form, for example the options of add-ons or a status that the form does not offer.
     */
    protected function preprocessSaveData(array $data): array
    {
        $request = $this->request();
        $id      = (int) ($data['id'] ?? 0);
        $article = $id ? $this->load($id) : null;
        $data    = ['id' => $id] + array_intersect_key($request, array_flip(self::COLUMNS));

        // Like in the form, which refuses the dates instead of leaving them out
        if (!$this->app->getIdentity()->authorise('core.edit.state', 'com_tz_portfolio' . ($id ? '.article.' . $id : ''))) {
            unset($data['state'], $data['featured'], $data['ordering'], $data['publish_up'], $data['publish_down']);
        }

        // The form needs these, also when they stay the same
        $data['title'] ??= $article->title ?? '';
        $data['type']  ??= $article->type ?? '';
        $data['catid']   = (int) ($data['catid'] ?? $article->catid ?? 0);

        // Only who may edit the articles of others can give an article to somebody else
        if (isset($data['created_by']) && (int) $data['created_by'] !== (int) ($article->created_by ?? $this->app->getIdentity()->id)
            && !$this->app->getIdentity()->authorise('core.edit', 'com_tz_portfolio')) {
            throw new Save(Text::_('JLIB_APPLICATION_ERROR_SAVE_NOT_PERMITTED'), 403);
        }

        // The API reads and writes UTC, but the form takes dates in the time zone of the user
        foreach (array_intersect(['created', 'publish_up', 'publish_down'], array_keys($data)) as $name) {
            $data[$name] = $this->date($data[$name], $name);
        }

        if (!$article) {
            $data += ['access' => (int) $this->app->get('access', 1), 'language' => '*', 'state' => 0];
        }

        $this->checkCategory($data['catid'], 'catid');

        if (isset($data['second_catid'])) {
            $data['second_catid'] = $this->ids($data['second_catid'], 'second_catid');
            $new                  = array_diff($data['second_catid'], $id ? $this->mapped('content_category_map', 'catid', $id) : []);

            foreach ($new as $catid) {
                $this->checkCategory($catid, 'second_catid');

                if (!$this->allowCategory($catid)) {
                    throw new Save(Text::_('JLIB_APPLICATION_ERROR_SAVE_NOT_PERMITTED'), 403);
                }
            }
        } elseif ($id) {
            $data['second_catid'] = $this->mapped('content_category_map', 'catid', $id, 'main = 0');
        }

        $data['second_catid'] = array_values(array_diff($data['second_catid'] ?? [], [$data['catid']]));

        // The text comes in one piece with a "read more" line, or as introtext and fulltext
        if (!isset($data['articletext']) && (isset($request['introtext']) || isset($request['fulltext']))) {
            $introtext           = (string) ($request['introtext'] ?? $article->introtext ?? '');
            $fulltext            = (string) ($request['fulltext'] ?? $article->fulltext ?? '');
            $data['articletext'] = trim($fulltext) === '' ? $introtext : $introtext . '<hr id="system-readmore" />' . $fulltext;
        }

        $data['tags'] = isset($request['tags']) ? $this->tags($request['tags'])
            : ($id ? $this->mapped('tag_content_map', 'tagsid', $id) : []);

        if (isset($request['fields'])) {
            $groupid             = (int) ($data['groupid'] ?? $article->groupid ?? 0);
            $data['extrafields'] = $this->fields($request['fields'], $groupid ?: $this->groupOfCategory($data['catid']), $id);
        }

        if ($media = $this->media($request, json_decode((string) ($article->media ?? ''), true) ?: [])) {
            // The add-ons read this part of the form themselves
            $data['media'] = $media;
        }

        if (\in_array($data['type'], ['', 'none'], true)) {
            $data['type'] = isset($media['image']['url_server']) && !isset($request['type']) ? 'image' : 'none';
        } elseif (!AddonHelper::getAddOn('mediatype', $data['type'])) {
            throw $this->invalid('type', Text::sprintf('COM_TZ_PORTFOLIO_API_ERROR_VALUE', 'type', $data['type']));
        }

        if ($id && Associations::isEnabled()) {
            $data['associations'] = array_map('intval', (array) $this->getModel('article')->getItem($id)->associations);
        }

        return $data;
    }

    private function load(int $id): object
    {
        $table = $this->getModel('article')->getTable();

        if (!$id || !$table->load($id)) {
            throw new ResourceNotFound(Text::_('JLIB_APPLICATION_ERROR_RECORD'), 404);
        }

        return $table;
    }

    private function allowCategory(int $catid): bool
    {
        return (bool) $this->app->getIdentity()->authorise('core.create', 'com_tz_portfolio.category' . ($catid ? '.' . $catid : ''));
    }

    private function checkCategory(int $catid, string $name): void
    {
        if (!$catid || $this->groupOfCategory($catid) === null) {
            throw $this->invalid($name, Text::sprintf('COM_TZ_PORTFOLIO_API_ERROR_VALUE', $name, $catid));
        }
    }

    /**
     * The field group of a category, or null when there is no such category.
     */
    private function groupOfCategory(int $catid): ?int
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('groupid'))
            ->from($db->quoteName('#__tz_portfolio_categories'))
            ->where($db->quoteName('extension') . ' = ' . $db->quote('com_tz_portfolio'))
            ->where($db->quoteName('id') . ' = ' . $catid);
        $group = $db->setQuery($query)->loadResult();

        return $group === null ? null : (int) $group;
    }

    /**
     * What an article is mapped to now.
     *
     * @return  int[]
     */
    private function mapped(string $table, string $column, int $id, string $where = '1 = 1'): array
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName($column))
            ->from($db->quoteName('#__tz_portfolio_' . $table))
            ->where($db->quoteName('contentid') . ' = ' . $id)
            ->where($where);

        return ArrayHelper::toInteger($db->setQuery($query)->loadColumn());
    }

    private function date($value, string $name): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        try {
            $date = Factory::getDate(\is_string($value) ? $value : 'no date', 'UTC');
        } catch (\Exception $e) {
            throw $this->invalid($name, Text::sprintf('COM_TZ_PORTFOLIO_API_ERROR_VALUE', $name, json_encode($value)));
        }

        return $date->setTimezone($this->app->getIdentity()->getTimezone())->format('Y-m-d H:i:s', true);
    }

    /**
     * @return  int[]
     */
    private function ids($value, string $name): array
    {
        $ids = [];

        foreach (\is_array($value) ? $value : [$value] as $id) {
            if (!is_numeric($id) || $id < 1) {
                throw $this->invalid($name, Text::sprintf('COM_TZ_PORTFOLIO_API_ERROR_VALUE', $name, json_encode($id)));
            }

            $ids[] = (int) $id;
        }

        return array_values(array_unique($ids));
    }

    /**
     * Tags as ids, as titles, or as the API gives them: {"id": 3, "title": "Logo"}. A title that does not exist yet makes
     * a new tag.
     *
     * @return  array  Ids, and "#new#title" for a new tag
     */
    private function tags($tags): array
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'title']))
            ->from($db->quoteName('#__tz_portfolio_tags'));
        $known = array_map('mb_strtolower', $db->setQuery($query)->loadAssocList('id', 'title'));
        $data  = [];

        foreach (\is_array($tags) ? $tags : explode(',', (string) $tags) as $tag) {
            $tag   = \is_array($tag) ? ($tag['id'] ?? $tag['title'] ?? '') : $tag;
            $title = trim((string) InputFilter::getInstance()->clean(is_scalar($tag) ? $tag : '', 'STRING'));
            $id    = \is_int($tag) ? false : array_search(mb_strtolower($title), $known, true);

            if ($title === '') {
                continue;
            }

            if ($id !== false) {
                $data[] = (int) $id;
            } elseif (!is_numeric($title)) {
                $data[] = '#new#' . $title;
            } elseif (isset($known[(int) $title])) {
                $data[] = (int) $title;
            } else {
                throw $this->invalid('tags', Text::sprintf('COM_TZ_PORTFOLIO_API_ERROR_VALUE', 'tags', $title));
            }
        }

        return array_values(array_unique($data));
    }

    /**
     * Extra fields by id or by title, {"12": "Blue", "Client": "ACME"}, or as the API gives them,
     * [{"id": 12, "value": "Blue"}].
     *
     * @return  array  id => value for the form
     */
    private function fields($fields, int $groupid, int $id): array
    {
        $known  = $titles = $data = [];
        $stored = null;
        $user   = $this->app->getIdentity();
        $model  = $this->factory->createModel('Fields', 'Api', ['ignore_request' => true]);
        $model->setState('filter.published', 1);

        foreach ($model->getItems() as $field) {
            if (\in_array($groupid, array_column($field->groups, 'id'), true)) {
                $known[$field->id]                       = $field;
                $titles[mb_strtolower($field->title)][] = $field->id;
            }
        }

        foreach (\is_array($fields) ? $fields : [] as $name => $value) {
            if (\is_array($value) && \array_key_exists('value', $value) && (isset($value['id']) || isset($value['title']))) {
                [$name, $value] = [$value['id'] ?? $value['title'], $value['value']];
            }

            $byTitle = $titles[mb_strtolower((string) $name)] ?? [];
            $fieldId = isset($known[$name]) ? (int) $name : (\count($byTitle) === 1 ? $byTitle[0] : 0);

            if (!$fieldId) {
                throw $this->invalid('fields', Text::sprintf('COM_TZ_PORTFOLIO_API_ERROR_FIELD', $name));
            }

            $field = $known[$fieldId];
            $asset = 'com_tz_portfolio.field.' . $fieldId;

            if (!$user->authorise('core.edit.value', $asset)
                && !($user->authorise('core.edit.value.own', $asset) && $field->created_by == $user->id)) {
                // Sent back as the API gave it
                $stored ??= array_column($id ? $this->factory->createModel('Articles', 'Api', ['ignore_request' => true])
                    ->getItem($id)->fields ?? [] : [], 'value', 'id');

                if (\array_key_exists($fieldId, $stored) && $stored[$fieldId] == $value) {
                    continue;
                }

                throw new Save(Text::sprintf('COM_TZ_PORTFOLIO_API_ERROR_FIELD_EDIT', $field->title), 403);
            }

            if ($field->options) {
                $value = $this->options($field, $value);
            }

            $data[$fieldId] = $value ?? '';
        }

        return $data;
    }

    /**
     * The values of the chosen options. An option can be named by its value or by its text.
     *
     * @return  string|string[]
     */
    private function options(object $field, $value)
    {
        $chosen = [];
        $byText = array_column($field->options, 'value', 'text');
        $values = array_column($field->options, 'value', 'value');

        foreach (\is_array($value) ? $value : [$value] as $option) {
            $option = is_scalar($option) ? (string) $option : '';

            if ($option === '') {
                continue;
            }

            if (!isset($values[$option]) && !isset($byText[$option])) {
                throw $this->invalid('fields', Text::sprintf('COM_TZ_PORTFOLIO_API_ERROR_VALUE', $field->title, $option));
            }

            $chosen[] = $values[$option] ?? $byText[$option];
        }

        if ($field->multiple) {
            return $chosen;
        }

        if (\count($chosen) > 1) {
            throw $this->invalid('fields', Text::sprintf('COM_TZ_PORTFOLIO_API_ERROR_VALUE', $field->title, implode(', ', $chosen)));
        }

        return $chosen[0] ?? '';
    }

    /**
     * The media that the request changes, as the form of an article sends it.
     *
     * @param   array  $request  image: a picture of the site, or empty to remove it; media: {"video": {...}}
     * @param   array  $stored   The stored media
     */
    private function media(array $request, array $stored): array
    {
        $media = [];

        foreach ((array) ($request['media'] ?? []) as $name => $values) {
            // Sent back as the API gave it
            if ($values == ($stored[$name] ?? null)) {
                continue;
            }

            if (!\in_array($name, self::MEDIA, true) || !\is_array($values)) {
                throw $this->invalid('media', Text::sprintf('COM_TZ_PORTFOLIO_API_ERROR_MEDIA', $name));
            }

            // The picture itself comes as "image"
            $media[$name] = $name === 'image' ? array_intersect_key($values, ['caption' => 1])
                : array_replace((array) ($stored[$name] ?? []), $values);
        }

        if (\array_key_exists('image', $request)) {
            $image = \is_string($request['image']) ? trim($request['image']) : '';
            $url   = (string) ($stored['image']['url'] ?? '');

            // The address that the API gives is fine too
            if (str_starts_with($image, Uri::root())) {
                $image = rawurldecode(substr($image, \strlen(Uri::root())));
            }

            if ($image === '') {
                $media['image'] = ($media['image'] ?? []) + ($url !== '' ? ['url_remove' => 1] : []);
            } elseif ($url === '' || $image !== preg_replace('/(\.[^.]+)$/', '_o$1', $url)) {
                $media['image'] = ($media['image'] ?? []) + ['url_server' => $this->picture($image)];
            }
        }

        return $media;
    }

    /**
     * Checks a picture before the article is saved, by the options of the add-on Image.
     *
     * @return  string  The path below the root of the site
     */
    private function picture(string $path): string
    {
        $path   = explode('#', ltrim(str_replace('\\', '/', $path), '/'))[0];
        $root   = realpath(JPATH_ROOT . '/images');
        $file   = realpath(JPATH_ROOT . '/' . $path);
        $params = new Registry(AddonHelper::getPlugin('mediatype', 'image')->params ?? '');
        $types  = explode(',', strtolower((string) $params->get('image_file_type', 'bmp,gif,jpg,jpeg,png')));
        $mimes  = explode(',', (string) $params->get('image_mime_type', 'image/jpeg,image/gif,image/png,image/bmp'));

        if (!$root || !$file || !str_starts_with($file, $root . \DIRECTORY_SEPARATOR) || !is_file($file)
            || !\in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), array_map('trim', $types), true)
            || filesize($file) > $params->get('image_file_size', 10) * 1024 * 1024
            || !\in_array(getimagesize($file)['mime'] ?? '', array_map('trim', $mimes), true)) {
            throw $this->invalid('image', Text::sprintf('COM_TZ_PORTFOLIO_API_ERROR_IMAGE', $path));
        }

        return $path;
    }

    private function invalid(string $parameter, string $message): InvalidParameterException
    {
        return new InvalidParameterException($message, 400, null, $parameter);
    }
}
