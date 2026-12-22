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

namespace TemPlaza\Component\TZ_Portfolio\Site\Helper;

// no direct access
defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Common\ExtraFieldCommon;

/**
 * Keyword search in articles: which places are searched, how the keyword is read,
 * and the readable text of extra field values.
 */
class SearchHelper
{
    /** The places searched besides the title */
    const PLACES    = array('content', 'fields', 'category', 'tags');

    /** More words than this are ignored */
    const MAX_TERMS = 10;

    /** The published fields, by the access levels they were loaded for */
    protected static $fields    = array();

    /**
     * The places to search, from the option "search_in". The title is always searched.
     *
     * @param   Registry  $params  The options of the page
     *
     * @return  string[]
     */
    public static function places($params){
        $places = array_filter((array) $params -> get('search_in', array()), 'is_string');

        if(!count($places)){
            return self::PLACES;
        }

        return array_values(array_intersect(self::PLACES, $places));
    }

    /**
     * Splits a keyword into terms. Words in double quotes stay together.
     *
     * @param   string  $keyword  What the visitor typed
     * @param   string  $match    "exact" keeps the whole keyword as one term
     *
     * @return  string[]
     */
    public static function terms($keyword, $match = 'all'){
        $keyword    = trim(preg_replace('/\s+/u', ' ', (string) $keyword) ?? '');

        if($match === 'exact'){
            $keyword    = trim($keyword, '" ');

            return $keyword !== '' ? array($keyword) : array();
        }

        preg_match_all('/"([^"]+)"|([^\s"]+)/u', $keyword, $matches, PREG_SET_ORDER);

        $terms  = array();

        foreach($matches as $found){
            $term   = trim($found[1] !== '' ? $found[1] : ($found[2] ?? ''));

            if($term !== ''){
                $terms[mb_strtolower($term)]    = $term;
            }
        }

        return array_slice(array_values($terms), 0, self::MAX_TERMS);
    }

    /**
     * Adds the keyword to a query that lists articles with the alias "c".
     *
     * @param   \Joomla\Database\QueryInterface  $query    The query
     * @param   string                           $keyword  What the visitor typed
     * @param   Registry                         $params   The options of the page
     *
     * @return  void
     */
    public static function filterByKeyword($query, $keyword, $params){
        $match  = (string) $params -> get('search_match', 'all');
        $terms  = self::terms($keyword, $match);

        if(!count($terms)){
            return;
        }

        $places = self::places($params);
        $where  = array();

        foreach($terms as $term){
            $where[]    = '(' . implode(' OR ', self::termConditions($term, $places)) . ')';
        }

        $query -> where('(' . implode($match === 'any' ? ' OR ' : ' AND ', $where) . ')');
    }

    /**
     * The conditions that find one term, one for each place.
     *
     * @param   string    $term    The term
     * @param   string[]  $places  The places to search
     *
     * @return  string[]
     */
    protected static function termConditions($term, array $places){
        $db         = Factory::getContainer() -> get(DatabaseInterface::class);
        $like       = $db -> quote('%' . $db -> escape($term, true) . '%', false);
        $levels     = implode(',', self::viewLevels());
        $conditions = array('c.title LIKE ' . $like);

        if(in_array('content', $places, true)){
            $conditions[]   = 'c.introtext LIKE ' . $like;
            $conditions[]   = 'c.fulltext LIKE ' . $like;
        }

        if(in_array('category', $places, true)){
            $conditions[]   = 'c.id IN (SELECT sm.contentid FROM #__tz_portfolio_content_category_map AS sm'
                . ' INNER JOIN #__tz_portfolio_categories AS sc ON sc.id = sm.catid'
                . ' WHERE sc.published = 1 AND sc.access IN (' . $levels . ') AND sc.title LIKE ' . $like . ')';
        }

        if(in_array('tags', $places, true)){
            $conditions[]   = 'c.id IN (SELECT sx.contentid FROM #__tz_portfolio_tag_content_map AS sx'
                . ' INNER JOIN #__tz_portfolio_tags AS st ON st.id = sx.tagsid'
                . ' WHERE st.published = 1 AND st.title LIKE ' . $like . ')';
        }

        if(in_array('fields', $places, true) && $values = self::fieldConditions($term, $like)){
            $conditions[]   = 'c.id IN (SELECT sf.contentid FROM #__tz_portfolio_field_content_map AS sf'
                . ' WHERE ' . implode(' OR ', $values) . ')';
        }

        return $conditions;
    }

    /**
     * The conditions that find a term in the values of the extra fields the visitor may see.
     * A field with options stores the value of the option, so its texts are searched here.
     *
     * @param   string  $term  The term
     * @param   string  $like  The quoted LIKE pattern of the term
     *
     * @return  string[]
     */
    protected static function fieldConditions($term, $like){
        $db         = Factory::getContainer() -> get(DatabaseInterface::class);
        $textIds    = array();
        $conditions = array();

        foreach(self::fields(self::viewLevels()) as $field){
            if(!$field -> options){
                // The add-on of the field knows where the text is in its value
                $column = $field -> addon ? $field -> addon -> getSearchColumn('sf.value') : 'sf.value';

                if($column === 'sf.value'){
                    $textIds[]  = $field -> id;
                }elseif($column !== ''){
                    $conditions[]   = '(sf.fieldsid = ' . $field -> id . ' AND ' . $column . ' LIKE ' . $like . ')';
                }
                continue;
            }

            $values = array();

            foreach($field -> options as $value => $text){
                if(mb_stripos($text, $term) !== false){
                    $values[]   = 'CONCAT(' . $db -> quote('|') . ', sf.value, ' . $db -> quote('|') . ') LIKE '
                        . $db -> quote('%|' . $db -> escape((string) $value, true) . '|%', false);
                }
            }

            if($values){
                $conditions[]   = '(sf.fieldsid = ' . $field -> id . ' AND (' . implode(' OR ', $values) . '))';
            }
        }

        if($textIds){
            $conditions[]   = '(sf.fieldsid IN (' . implode(',', $textIds) . ') AND sf.value LIKE ' . $like . ')';
        }

        return $conditions;
    }

    /**
     * The published extra fields that are shown somewhere and may be seen with the given access levels.
     *
     * @param   integer[]  $levels  The access levels
     *
     * @return  object[]  By id: id, title, advanced_search, options (value => text, empty for a free text field),
     *                    addon (the object of the field, or null)
     */
    public static function fields(array $levels){
        $levels = array_unique(ArrayHelper::toInteger($levels));

        if(!count($levels)){
            return array();
        }

        sort($levels);

        $store  = implode(',', $levels);

        if(isset(self::$fields[$store])){
            return self::$fields[$store];
        }

        $db     = Factory::getContainer() -> get(DatabaseInterface::class);
        $query  = $db -> getQuery(true)
            -> select('DISTINCT f.*')
            -> from($db -> quoteName('#__tz_portfolio_fields', 'f'))
            -> join('INNER', $db -> quoteName('#__tz_portfolio_field_fieldgroup_map', 'fm') . ' ON fm.fieldsid = f.id')
            -> join('INNER', $db -> quoteName('#__tz_portfolio_fieldgroups', 'fg') . ' ON fg.id = fm.groupid')
            -> join('INNER', $db -> quoteName('#__tz_portfolio_extensions', 'e') . ' ON e.element = f.type')
            -> where('e.type = ' . $db -> quote('tz_portfolio-addon'))
            -> where('e.folder = ' . $db -> quote('extrafields'))
            -> where('e.published = 1')
            -> where('f.published = 1')
            -> where('fg.published = 1')
            -> where('(f.list_view = 1 OR f.detail_view = 1 OR f.advanced_search = 1)')
            -> whereIn('f.access', $levels)
            -> whereIn('fg.access', $levels)
            -> order('f.ordering, f.id');

        $fields = array();

        foreach((array) $db -> setQuery($query) -> loadObjectList() as $row){
            $addon  = ExtraFieldsFrontHelper::getExtraField($row);

            $fields[(int) $row -> id]   = (object) array(
                'id'                => (int) $row -> id,
                'title'             => (string) $row -> title,
                'advanced_search'   => (int) $row -> advanced_search,
                'options'           => self::options($row -> value),
                'addon'             => $addon instanceof ExtraFieldCommon ? $addon : null,
            );
        }

        return self::$fields[$store] = $fields;
    }

    /**
     * The values of an article in the fields that may be seen with the given access levels, as readable text.
     *
     * @param   integer    $articleId  The id of the article
     * @param   integer[]  $levels     The access levels
     *
     * @return  object[]  id, title, advanced_search, hasOptions, texts (string[])
     */
    public static function articleFields($articleId, array $levels){
        $fields = self::fields($levels);

        if(!$fields){
            return array();
        }

        $articleId  = (int) $articleId;
        $db         = Factory::getContainer() -> get(DatabaseInterface::class);
        $query      = $db -> getQuery(true)
            -> select($db -> quoteName(array('fieldsid', 'value')))
            -> from($db -> quoteName('#__tz_portfolio_field_content_map'))
            -> where($db -> quoteName('contentid') . ' = ' . $articleId)
            -> whereIn($db -> quoteName('fieldsid'), array_keys($fields));

        $values = (array) $db -> setQuery($query) -> loadAssocList('fieldsid', 'value');
        $result = array();

        foreach($fields as $id => $field){
            if(!isset($values[$id]) || (string) $values[$id] === ''){
                continue;
            }

            $texts  = array();

            if($field -> options){
                foreach(explode('|', (string) $values[$id]) as $value){
                    if(isset($field -> options[$value])){
                        $texts[]    = $field -> options[$value];
                    }
                }
            }else{
                $texts  = $field -> addon ? $field -> addon -> getSearchTexts($values[$id]) : null;
                $texts  = $texts ?? array(self::plainText($values[$id]));
            }

            $texts  = array_values(array_filter(array_map('trim', $texts), 'strlen'));

            if($texts){
                $result[]   = (object) array(
                    'id'                => $id,
                    'title'             => $field -> title,
                    'advanced_search'   => $field -> advanced_search,
                    'hasOptions'        => (bool) $field -> options,
                    'texts'             => $texts,
                );
            }
        }

        return $result;
    }

    /**
     * The options of a field.
     *
     * @param   mixed  $value  The column "value" of the field (JSON)
     *
     * @return  string[]  value => text, empty for a field without options
     */
    protected static function options($value){
        $rows       = json_decode((string) $value);
        $options    = array();

        if(!is_array($rows)){
            return $options;
        }

        foreach($rows as $row){
            if(!is_object($row) || !isset($row -> text) || !is_scalar($row -> text) || trim((string) $row -> text) === ''){
                continue;
            }

            // An option without a value is stored with its text
            $key            = isset($row -> value) && is_scalar($row -> value) && (string) $row -> value !== ''
                ? (string) $row -> value : (string) $row -> text;
            $options[$key]  = trim(strip_tags((string) $row -> text));
        }

        return $options;
    }

    /**
     * A stored value without markup. A value stored as JSON gives its texts.
     *
     * @param   mixed  $value  The value
     *
     * @return  string
     */
    protected static function plainText($value){
        $data   = json_decode((string) $value, true);

        if(is_array($data)){
            $texts  = array();

            array_walk_recursive($data, static function($item) use (&$texts){
                if(is_scalar($item) && !is_bool($item)){
                    $texts[]    = (string) $item;
                }
            });

            $value  = implode(' ', $texts);
        }

        $value  = preg_replace('/<[^>]+>/', ' $0', (string) $value);

        return html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * The access levels of the visitor.
     *
     * @return  integer[]
     */
    protected static function viewLevels(){
        $user   = Factory::getApplication() -> getIdentity();
        $levels = $user ? ArrayHelper::toInteger($user -> getAuthorisedViewLevels()) : array();

        return count($levels) ? array_unique($levels) : array(1);
    }
}
