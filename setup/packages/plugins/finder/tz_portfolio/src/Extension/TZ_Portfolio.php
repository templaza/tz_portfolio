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

namespace TemPlaza\Component\TZ_Portfolio\Plugin\Finder\TZ_Portfolio\Extension;

// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Event\Finder as FinderEvent;
use Joomla\Component\Finder\Administrator\Indexer\Adapter;
use Joomla\Component\Finder\Administrator\Indexer\Helper;
use Joomla\Component\Finder\Administrator\Indexer\Indexer;
use Joomla\Component\Finder\Administrator\Indexer\Result;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\SearchHelper;

/**
 * Indexes the articles of TZ Portfolio for the Smart Search of Joomla.
 */
final class TZ_Portfolio extends Adapter implements SubscriberInterface
{
    use DatabaseAwareTrait;

    /** The contexts of an article: administrator and site form */
    private const ARTICLE_CONTEXTS  = ['com_tz_portfolio.article', 'com_tz_portfolio.form'];

    protected $context = 'TZ_Portfolio';

    protected $extension = 'com_tz_portfolio';

    protected $layout = 'article';

    protected $type_title = 'Portfolio';

    protected $table = '#__tz_portfolio_content';

    protected $autoloadLanguage = true;

    public static function getSubscribedEvents(): array
    {
        return array_merge(parent::getSubscribedEvents(), [
            'onFinderCategoryChangeState' => 'onFinderCategoryChangeState',
            'onFinderChangeState'         => 'onFinderChangeState',
            'onFinderAfterDelete'         => 'onFinderAfterDelete',
            'onFinderAfterSave'           => 'onFinderAfterSave',
            'onAddOnAfterSave'            => 'onAddOnAfterSave',
        ]);
    }

    /**
     * @return  boolean
     */
    protected function setup()
    {
        return true;
    }

    /**
     * Indexes an article after it is saved. TZ Portfolio stores the categories, the extra fields and
     * the tags after the event onContentAfterSave, so this waits for its own later event.
     */
    public function onAddOnAfterSave(Event $event): void
    {
        [$context, $table] = array_pad(array_values($event->getArguments()), 2, null);

        if (\in_array($context, self::ARTICLE_CONTEXTS, true) && !empty($table->id)) {
            $this->reindex((int) $table->id);
        }
    }

    /**
     * Updates the articles of a category after the category is saved: its title, state or access may be different.
     */
    public function onFinderAfterSave(FinderEvent\AfterSaveEvent $event): void
    {
        if ($event->getContext() === 'com_tz_portfolio.category' && !$event->getIsNew()) {
            $this->reindexCategories([(int) $event->getItem()->id]);
        }
    }

    /**
     * Updates the articles of categories that were published or unpublished.
     */
    public function onFinderCategoryChangeState(FinderEvent\AfterCategoryChangeStateEvent $event): void
    {
        if ($event->getExtension() === $this->extension) {
            $this->reindexCategories($event->getPks());
        }
    }

    /**
     * Updates articles after their state was changed in a list.
     */
    public function onFinderChangeState(FinderEvent\AfterChangeStateEvent $event): void
    {
        $context = $event->getContext();

        if (\in_array($context, self::ARTICLE_CONTEXTS, true)) {
            $this->itemStateChange($event->getPks(), $event->getValue());
        }

        // The plugin itself is disabled
        if ($context === 'com_plugins.plugin' && $event->getValue() === 0) {
            $this->pluginDisable($event->getPks());
        }
    }

    /**
     * Removes a deleted article from the index.
     */
    public function onFinderAfterDelete(FinderEvent\AfterDeleteEvent $event): void
    {
        if (\in_array($event->getContext(), self::ARTICLE_CONTEXTS, true)) {
            $this->remove((int) $event->getItem()->id);
        }
    }

    /**
     * Indexes the articles of categories again, main and secondary.
     *
     * @param   integer[]  $categoryIds  The ids of the categories
     */
    private function reindexCategories(array $categoryIds): void
    {
        $categoryIds = array_filter(array_map('intval', $categoryIds));

        if (!$categoryIds) {
            return;
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('DISTINCT ' . $db->quoteName('contentid'))
            ->from($db->quoteName('#__tz_portfolio_content_category_map'))
            ->whereIn($db->quoteName('catid'), array_values($categoryIds));

        foreach ((array) $db->setQuery($query)->loadColumn() as $id) {
            $this->reindex((int) $id);
        }
    }

    /**
     * Indexes one article.
     *
     * @param   Result  $item  The article
     *
     * @return  void
     */
    protected function index(Result $item)
    {
        if (empty($item->id) || !ComponentHelper::isEnabled($this->extension)) {
            return;
        }

        $item->setLanguage();

        $item->context = 'com_tz_portfolio.article';

        $registry     = new Registry($item->params);
        $item->params = clone ComponentHelper::getParams($this->extension);
        $item->params->merge($registry);
        $item->metadata = new Registry($item->metadata);

        // The index is the same for everybody, so it may not have the text behind a password
        $protected = $this->isProtected((int) $item->id);

        if ($protected) {
            $item->summary = '';
            $item->body    = '';
        }

        $item->summary = Helper::prepareContent((string) $item->summary, $item->params, $item);
        $item->body    = Helper::prepareContent((string) $item->body, $item->params, $item);

        // The address is also the key of the article in the index
        $item->url   = $this->getUrl($item->id, $this->extension, $this->layout);
        $item->route = 'index.php?option=' . $this->extension . '&view=article&id=' . $item->slug
            . ($item->catid ? '&catid=' . (int) $item->catid : '');

        if (!$protected) {
            $this->addImage($item);
        }

        $item->metaauthor = $item->metadata->get('author');

        $item->addInstruction(Indexer::META_CONTEXT, 'metakey');
        $item->addInstruction(Indexer::META_CONTEXT, 'metadesc');
        $item->addInstruction(Indexer::META_CONTEXT, 'metaauthor');
        $item->addInstruction(Indexer::META_CONTEXT, 'author');
        $item->addInstruction(Indexer::META_CONTEXT, 'created_by_alias');

        $access = (int) $item->access;

        // Shown only when the article and its main category are published and may be seen
        $item->state  = $this->translateState((int) $item->state, $item->cat_state === null ? 0 : (int) $item->cat_state);
        $item->access = max($access, (int) $item->cat_access);

        // The installer stores the default of the option as text, the form as a list
        $taxonomies = $this->params->get('taxonomies', 'type,category,tag,fields,language,author');
        $taxonomies = \is_string($taxonomies) ? explode(',', $taxonomies) : (array) $taxonomies;

        if (\in_array('type', $taxonomies)) {
            $item->addTaxonomy('Type', 'Portfolio');
        }

        $author = $item->created_by_alias ?: $item->author;

        if ($author && \in_array('author', $taxonomies)) {
            $item->addTaxonomy('Author', $author, $item->state);
        }

        if (\in_array('language', $taxonomies)) {
            $item->addTaxonomy('Language', $item->language);
        }

        $this->addCategories($item, \in_array('category', $taxonomies));
        $this->addTags($item, \in_array('tag', $taxonomies));

        if (!$protected && (int) $this->params->get('index_fields', 1)) {
            // A field with another access level than the article is left out: the index knows one level only
            $this->addFields($item, array_unique([1, $access]), \in_array('fields', $taxonomies));
        }

        Helper::getContentExtras($item);

        $this->indexer->index($item);
    }

    /**
     * Whether the add-on Password keeps an article behind a password.
     */
    private function isProtected(int $id): bool
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__tz_portfolio_addon_data', 'd'))
            ->join('INNER', $db->quoteName('#__tz_portfolio_extensions', 'e'), $db->quoteName('e.id') . ' = ' . $db->quoteName('d.extension_id'))
            ->where($db->quoteName('e.folder') . ' = ' . $db->quote('content'))
            ->where($db->quoteName('e.element') . ' = ' . $db->quote('password'))
            ->where($db->quoteName('e.published') . ' = 1')
            ->where($db->quoteName('d.element') . ' = ' . $db->quote('content_password'))
            ->where($db->quoteName('d.value') . " <> ''")
            ->where($db->quoteName('d.content_id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        return (bool) $db->setQuery($query)->loadResult();
    }

    /**
     * Adds the categories of an article: the main one and the secondary ones.
     */
    private function addCategories(Result $item, bool $filter): void
    {
        $db    = $this->getDatabase();
        $id    = (int) $item->id;
        $query = $db->getQuery(true)
            ->select($db->quoteName(['c.title', 'c.access', 'c.language']))
            ->from($db->quoteName('#__tz_portfolio_categories', 'c'))
            ->join('INNER', $db->quoteName('#__tz_portfolio_content_category_map', 'm'), $db->quoteName('m.catid') . ' = ' . $db->quoteName('c.id'))
            ->where($db->quoteName('m.contentid') . ' = :id')
            ->where($db->quoteName('c.published') . ' = 1')
            ->order($db->quoteName('m.main') . ' DESC')
            ->bind(':id', $id, ParameterType::INTEGER);

        $titles = [];

        foreach ((array) $db->setQuery($query)->loadObjectList() as $category) {
            if ((int) $category->access === 1 || (int) $category->access === (int) $item->access) {
                $titles[] = $category->title;
            }

            if ($filter) {
                $item->addTaxonomy('Portfolio Category', $category->title, $item->state, (int) $category->access, $category->language);
            }
        }

        $this->addText($item, 'portfolio_categories', $titles);
    }

    /**
     * Adds the tags of an article.
     */
    private function addTags(Result $item, bool $filter): void
    {
        $db    = $this->getDatabase();
        $id    = (int) $item->id;
        $query = $db->getQuery(true)
            ->select($db->quoteName('t.title'))
            ->from($db->quoteName('#__tz_portfolio_tags', 't'))
            ->join('INNER', $db->quoteName('#__tz_portfolio_tag_content_map', 'm'), $db->quoteName('m.tagsid') . ' = ' . $db->quoteName('t.id'))
            ->where($db->quoteName('m.contentid') . ' = :id')
            ->where($db->quoteName('t.published') . ' = 1')
            ->bind(':id', $id, ParameterType::INTEGER);

        $titles = (array) $db->setQuery($query)->loadColumn();

        if ($filter) {
            foreach ($titles as $title) {
                $item->addTaxonomy('Portfolio Tag', $title, $item->state);
            }
        }

        $this->addText($item, 'portfolio_tags', $titles);
    }

    /**
     * Adds the values of the extra fields of an article.
     */
    private function addFields(Result $item, array $levels, bool $filter): void
    {
        $texts = [];

        foreach (SearchHelper::articleFields((int) $item->id, $levels) as $field) {
            $texts = array_merge($texts, $field->texts);

            if ($filter && $field->hasOptions && $field->advanced_search) {
                foreach ($field->texts as $text) {
                    $item->addTaxonomy($field->title, $text, $item->state, (int) $item->access);
                }
            }
        }

        $this->addText($item, 'portfolio_fields', $texts);
    }

    /**
     * Adds texts to the words of an article.
     */
    private function addText(Result $item, string $name, array $texts): void
    {
        $texts = array_filter(array_map('trim', $texts), 'strlen');

        if ($texts) {
            $item->$name = implode(' | ', $texts);
            $item->addInstruction(Indexer::TEXT_CONTEXT, $name);
        }
    }

    /**
     * Adds the image of an article to its result.
     */
    private function addImage(Result $item): void
    {
        $media = json_decode((string) $item->media);
        $url   = isset($media->image->url) && \is_string($media->image->url) ? ltrim($media->image->url, '/') : '';
        $dot   = strrpos($url, '.');

        if ($url === '' || $dot === false) {
            return;
        }

        // Sizes are stored next to the original as name_<size>.ext
        foreach (['_m', '_l', '_s', '_o', ''] as $size) {
            $file = substr($url, 0, $dot) . $size . substr($url, $dot);

            if (is_file(JPATH_ROOT . '/' . $file)) {
                $item->imageUrl = $file;
                $item->imageAlt = isset($media->image->caption) && \is_string($media->image->caption) && $media->image->caption !== ''
                    ? strip_tags($media->image->caption) : $item->title;

                return;
            }
        }
    }

    /**
     * The query that lists the articles to index.
     *
     * @param   mixed  $query  A query to use instead
     *
     * @return  QueryInterface
     */
    protected function getListQuery($query = null)
    {
        if ($query instanceof QueryInterface) {
            return $query;
        }

        $db = $this->getDatabase();

        return $db->getQuery(true)
            ->select('a.id, a.title, a.alias, a.introtext AS summary, a.fulltext AS body, a.media')
            ->select('a.state, m.catid, a.created AS start_date, a.created_by, a.created_by_alias')
            ->select('a.modified, a.modified_by, a.attribs AS params, a.metakey, a.metadesc, a.metadata')
            ->select('a.language, a.access, a.publish_up AS publish_start_date, a.publish_down AS publish_end_date')
            ->select("CASE WHEN a.alias <> '' THEN CONCAT_WS(':', a.id, a.alias) ELSE a.id END AS slug")
            ->select('c.title AS category, c.published AS cat_state, c.access AS cat_access, u.name AS author')
            ->from($db->quoteName('#__tz_portfolio_content', 'a'))
            ->join('LEFT', $db->quoteName('#__tz_portfolio_content_category_map', 'm') . ' ON m.contentid = a.id AND m.main = 1')
            ->join('LEFT', $db->quoteName('#__tz_portfolio_categories', 'c') . ' ON c.id = m.catid')
            ->join('LEFT', $db->quoteName('#__users', 'u') . ' ON u.id = a.created_by')
            ->order('a.id');
    }

    /**
     * The query that reads the state and the access of articles.
     *
     * @return  QueryInterface
     */
    protected function getStateQuery()
    {
        $db = $this->getDatabase();

        return $db->getQuery(true)
            ->select('a.id, a.state, a.access, c.published AS cat_state, c.access AS cat_access')
            ->from($db->quoteName('#__tz_portfolio_content', 'a'))
            ->join('LEFT', $db->quoteName('#__tz_portfolio_content_category_map', 'm') . ' ON m.contentid = a.id AND m.main = 1')
            ->join('LEFT', $db->quoteName('#__tz_portfolio_categories', 'c') . ' ON c.id = m.catid');
    }
}
