<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    TemPlaza

# Copyright: Copyright (C) 2011-2026 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://tzportfolio.com

# Technical Support:  Forum - https://github.com/templaza/tz_portfolio/issues/

# Family website: http://templaza.com

# Family Support: Forum - https://templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\Module\FlexGrid\Site\Helper;

// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\CategoriesHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\ExtraFieldsFrontHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\QueryHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\TagHelper;

/**
 * Articles of mod_tz_portfolio_flex_grid.
 */
class FlexGridHelper
{
    /** @var  object  The module */
    protected $module;

    /** @var  array  Articles by module id */
    protected static $cache = array();

    public function __construct($config = array())
    {
        $this -> module = $config['module'];
    }

    /**
     * Get the articles with the output of the add-ons (media, meta, ...).
     *
     * @param   Registry         $params  Module options
     * @param   SiteApplication  $app     The application
     *
     * @return  array
     */
    public function getList(Registry $params, SiteApplication $app)
    {
        $storeId    = (int) $this -> module -> id;

        if (isset(self::$cache[$storeId])) {
            return self::$cache[$storeId];
        }

        self::$cache[$storeId]  = array();

        $db     = Factory::getContainer() -> get(DatabaseInterface::class);
        $query  = $this -> getListQuery($params, $app, $db);

        $db -> setQuery($query, 0, max(1, (int) $params -> get('article_limit', 5)));

        if (!($items = $db -> loadObjectList())) {
            return self::$cache[$storeId];
        }

        $context    = 'modules.' . $this -> module -> module;
        $layout     = $params -> get('layout', 'default');
        $module     = $this -> module;

        PluginHelper::importPlugin('content');
        AddonHelper::importPlugin('content');
        AddonHelper::importPlugin('mediatype');

        $app -> triggerEvent('onAlwaysLoadDocument', array($context));
        $app -> triggerEvent('onLoadData', array($context, $items, $params));

        // Media types shown instead of the article (Link, Quote, ...)
        $specialTypes   = array();
        foreach ($app -> triggerEvent('onAddMediaType') as $result) {
            if (isset($result -> special) && $result -> special) {
                $specialTypes[] = $result -> value;
            }
        }

        $ssl    = Uri::getInstance() -> isSsl() ? 1 : 2;
        $ids    = ArrayHelper::getColumn($items, 'id');

        $mainCategories     = CategoriesHelper::getCategoriesByArticleId($ids, array('main' => true));
        $secondCategories   = CategoriesHelper::getCategoriesByArticleId($ids, array('main' => false));

        foreach ($items as $i => $item) {
            $item -> params = clone $params;

            $app -> triggerEvent('onTPContentBeforePrepare', array($context, &$item, &$item -> params));

            if ($mainCategories && isset($mainCategories[$item -> id])) {
                $category               = $mainCategories[$item -> id];
                $item -> catid          = $category -> id;
                $item -> catslug        = $category -> alias ? $category -> id . ':' . $category -> alias : $category -> id;
                $item -> category_title = $category -> title;
                $item -> category_link  = $category -> link;
            } else {
                $item -> category_link  = Route::_(RouteHelper::getCategoryRoute($item -> catslug, $item -> language));
            }

            $item -> second_categories  = $secondCategories[$item -> id] ?? array();

            $item -> link       = Route::_(RouteHelper::getArticleRoute($item -> slug, $item -> catslug, $item -> language));
            $item -> fullLink   = Route::_(RouteHelper::getArticleRoute($item -> slug, $item -> catslug, $item -> language), true, $ssl);
            $item -> author_link    = Route::_(RouteHelper::getUserRoute($item -> created_by, $item -> language,
                $params -> get('usermenuitem', 'auto')));

            if (!empty($item -> media)) {
                $item -> media  = (new Registry($item -> media)) -> toObject();
            }

            $item -> mediatypes = $specialTypes;
            $item -> event      = new \stdClass();

            // Content plugins work on "text"
            $item -> text   = $item -> introtext;
            $app -> triggerEvent('onContentPrepare', array($context, &$item, &$item -> params, 0));
            $item -> introtext  = $item -> text;

            if ($limit = (int) $item -> params -> get('introtext_limit')) {
                $item -> introtext  = '<p>' . HTMLHelper::_('string.truncate', $item -> introtext, $limit, true, false) . '</p>';
            }

            $events = array(
                'beforeDisplayContent'      => 'onContentBeforeDisplay',
                'afterDisplayContent'       => 'onContentAfterDisplay',
                'beforeDisplayAdditionInfo' => 'onBeforeDisplayAdditionInfo',
                'afterDisplayAdditionInfo'  => 'onAfterDisplayAdditionInfo',
                'contentDisplayListView'    => 'onContentDisplayListView',
                'onContentDisplayMediaType' => 'onContentDisplayMediaType',
            );

            foreach ($events as $key => $event) {
                $results    = $app -> triggerEvent($event, array($context, &$item, &$item -> params, 0, $layout, $module));
                $item -> event -> {$key}    = trim(implode("\n", array_unique(array_filter($results, 'is_string'))));
            }

            // An add-on can drop the article (it returns no item)
            if (!$item) {
                unset($items[$i]);
                continue;
            }

            $item -> extrafields    = ExtraFieldsFrontHelper::getExtraFields($item, $item -> params, false, array('filter.list_view' => true));

            $app -> triggerEvent('onTPContentAfterPrepare', array($context, &$item, &$item -> params, 0, $layout, $module));
        }

        self::$cache[$storeId]  = array_values($items);

        return self::$cache[$storeId];
    }

    /**
     * @return  \Joomla\Database\QueryInterface
     */
    protected function getListQuery(Registry $params, SiteApplication $app, DatabaseInterface $db)
    {
        $query  = $db -> getQuery(true);
        $now    = Factory::getDate() -> toSql();
        $null   = $db -> getNullDate();

        $query -> select('c.*, c.id AS content_id, m.catid, cc.title AS category_title')
            -> select('u.name AS author, u.name AS user_name, u.id AS user_id')
            -> select('CASE WHEN CHAR_LENGTH(c.alias) THEN CONCAT_WS(":", c.id, c.alias) ELSE c.id END AS slug')
            -> select('CASE WHEN CHAR_LENGTH(cc.alias) THEN CONCAT_WS(":", cc.id, cc.alias) ELSE cc.id END AS catslug')
            -> from($db -> quoteName('#__tz_portfolio_content', 'c'))
            -> join('INNER', $db -> quoteName('#__tz_portfolio_content_category_map', 'm') . ' ON m.contentid = c.id')
            -> join('INNER', $db -> quoteName('#__tz_portfolio_categories', 'cc') . ' ON cc.id = m.catid')
            -> join('LEFT', $db -> quoteName('#__users', 'u') . ' ON u.id = c.created_by')
            -> where('c.state = 1')
            -> where('cc.published = 1')
            -> where('(c.publish_up IS NULL OR c.publish_up = :null1 OR c.publish_up <= :now1)')
            -> where('(c.publish_down IS NULL OR c.publish_down = :null2 OR c.publish_down >= :now2)')
            -> bind(':null1', $null)
            -> bind(':null2', $null)
            -> bind(':now1', $now)
            -> bind(':now2', $now);

        // Access levels of the visitor
        if (!$params -> get('show_noauth', 0)) {
            $groups = $app -> getIdentity() -> getAuthorisedViewLevels();
            $query -> whereIn('c.access', $groups)
                -> whereIn('cc.access', $groups);
        }

        // Language
        if ($app -> getLanguageFilter()) {
            $query -> whereIn('c.language', array($app -> getLanguage() -> getTag(), '*'), ParameterType::STRING);
        }

        // Categories
        $catids = array_filter(ArrayHelper::toInteger((array) $params -> get('catid', array())));
        if (count($catids)) {
            $query -> whereIn('m.catid', $catids);
        }

        // Media types
        $types  = array_values(array_filter((array) $params -> get('media_types', array())));
        if (count($types)) {
            $query -> whereIn('c.type', $types, ParameterType::STRING);
        }

        $query -> order(QueryHelper::orderbySecondary($params -> get('orderby_sec', 'rdate'), 'created'))
            -> group('c.id');

        return $query;
    }

    /**
     * @return  array  Categories of each article (article id => categories)
     */
    public function getCategoriesByArticle(array $items)
    {
        if (!count($items)) {
            return array();
        }

        return CategoriesHelper::getCategoriesByArticleId(ArrayHelper::getColumn($items, 'id'),
            array('reverse_contentid' => true)) ?: array();
    }

    /**
     * @return  array  Tags of each article (article id => tags)
     */
    public function getTagsByArticle(array $items, Registry $params)
    {
        if (!count($items)) {
            return array();
        }

        return TagHelper::getTagsByArticleId(ArrayHelper::getColumn($items, 'id'), array(
            'orderby'           => 'm.contentid',
            'menuActive'        => $params -> get('tagmenuitem', 'auto'),
            'reverse_contentid' => true,
        )) ?: array();
    }

    /**
     * @return  array  Tags of the filter bar
     */
    public function getTagsFilter(array $items)
    {
        if (!count($items)) {
            return array();
        }

        return TagHelper::getTagsFilterByArticleId(ArrayHelper::getColumn($items, 'id')) ?: array();
    }

    /**
     * @return  array  Categories of the filter bar
     */
    public function getCategoriesFilter(array $items)
    {
        if (!count($items)) {
            return array();
        }

        return CategoriesHelper::getCategoriesByArticleId(ArrayHelper::getColumn($items, 'id'),
            array('reverse_contentid' => false, 'groupby' => 'c.id')) ?: array();
    }
}
