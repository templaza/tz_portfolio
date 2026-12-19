<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    Sonny

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://tzportfolio.com

# Technical Support:  Forum - https://github.com/templaza/tz_portfolio/issues/

# Family website: http://templaza.com

# Family Support: Forum - https://templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\Administrator\Model;

// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Filesystem\Path;
use Joomla\Filesystem\File;
use Joomla\CMS\Feed\FeedFactory;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\CMS\Cache\CacheControllerFactoryInterface;
use TemPlaza\Component\TZ_Portfolio\Administrator\Helper\TZ_PortfolioHelper;

/**
 * About Page Model
 */
class DashboardModel extends ListModel
{
    /**
     * Constructor.
     *
     * @param	array	An optional associative array of configuration settings.
     * @see		JController
     * @since	1.6
     */
    public function __construct($config = array())
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = array(
                'id', 'a.id',
                'title', 'a.title',
                'alias', 'a.alias',
                'checked_out', 'a.checked_out',
                'checked_out_time', 'a.checked_out_time',
                'catid', 'a.catid', 'category_title',
                'state', 'a.state',
                'access', 'a.access', 'access_level',
                'created', 'a.created',
                'created_by', 'a.created_by',
                'ordering', 'a.ordering',
                'featured', 'a.featured',
                'language', 'a.language',
                'hits', 'a.hits',
                'publish_up', 'a.publish_up',
                'publish_down', 'a.publish_down',
                'fp.ordering',
                'groupname','g.name'
            );
        }

        parent::__construct($config);
    }

    protected function populateState($ordering = null, $direction = null)
    {
        $input  = Factory::getApplication() -> input;
        $comp   = $input -> get('option');

        $this -> setState('component', preg_replace('/^com_/', '', $comp));

        parent::populateState($ordering, $direction);
    }

    /**
     * @param	boolean	True to join selected foreign information
     *
     * @return	string
     */
    function getListQuery($resolveFKs = true)
    {
        // Create a new query object.
        $db = $this->getDatabase();
        $query = $db->getQuery(true);

        // Select the required fields from the table.
        $query->select(
            $this->getState(
                'list.select',
                'a.id, a.title, a.alias, a.checked_out, a.checked_out_time, a.state, a.access, a.created, a.hits,' .
                'a.language, a.publish_up, a.publish_down,a.created_by, a.featured'
            )
        );

        $query -> select('a.type');

        $query->from('#__tz_portfolio_content AS a');

        // Join over fields group
        $query -> select('g.name AS groupname,g.id AS groupid');
        if($this -> state -> get('filter.group') != 0){
//            $query -> join('LEFT','#__tz_portfolio_field_content_map AS xc ON xc.contentid=a.id');
            $query -> join('LEFT','#__tz_portfolio_fieldgroups AS g ON xc.groupid=g.id');
        }
        else{
//            $query -> join('LEFT','#__tz_portfolio_categories AS tc ON tc.id=m.catid');
            $query -> join('LEFT','#__tz_portfolio_fieldgroups AS g ON a.groupid=g.id');
        }

        // Join over the language
        $query->select('l.title AS language_title');
        $query->join('LEFT', $db->quoteName('#__languages').' AS l ON l.lang_code = a.language');

        // Join over the content table.
        $query->select('fp.ordering');
        $query->join('INNER', '#__tz_portfolio_content_featured_map AS fp ON fp.content_id = a.id');

        // Join over the users for the checked out user.
        $query->select('uc.name AS editor');
        $query->join('LEFT', '#__users AS uc ON uc.id=a.checked_out');

        // Join over the asset groups.
        $query->select('ag.title AS access_level');
        $query->join('LEFT', '#__viewlevels AS ag ON ag.id = a.access');

        $query -> select('m.catid');
        $query -> join('LEFT', '#__tz_portfolio_content_category_map AS m ON m.contentid = a.id');

        // Join over the categories.
        $query->select('m.catid, c.title AS category_title');
        $query->join('LEFT', '#__tz_portfolio_categories AS c ON c.id = m.catid');
        $query->where('m.main = 1');

        // Join over the users for the author.
        $query->select('ua.name AS author_name');
        $query->join('LEFT', '#__users AS ua ON ua.id = a.created_by');

        // Filter by fields group
        if($this -> state -> get('filter.group')!=0)
            $query -> where('g.id ='.$this -> getState('filter.group'));

        // Filter by access level.
        if ($access = $this->getState('filter.access')) {
            $query->where('a.access = ' . (int) $access);
        }

        // Filter by published state
        $published = $this->getState('filter.published');
        if (is_numeric($published)) {
            $query->where('a.state = ' . (int) $published);
        } elseif ($published === '') {
            $query->where('(a.state = 0 OR a.state = 1)');
        }

        // Filter by search in title
        $search = $this->getState('filter.search');
        if (!empty($search)) {
            if (stripos($search, 'id:') === 0) {
                $query->where('a.id = '.(int) substr($search, 3));
            } else {
                $search = $db->Quote('%'.$db->escape($search, true).'%');
                $query->where('a.title LIKE '.$search.' OR a.alias LIKE '.$search);
            }
        }

        // Filter on the language.
        if ($language = $this->getState('filter.language')) {
            $query->where('a.language = '.$db->quote($language));
        }

        // Add the list ordering clause.
        $query->order($db->escape($this->getState('list.ordering', 'a.title')).' '.$db->escape($this->getState('list.direction', 'ASC')));

        //echo nl2br(str_replace('#__','jos_',(string)$query));
        return $query;
    }

    /**
     * Get extension information
     * @return object|bool
     * */
    public function getInformation(){
        $comp   = $this -> getState('component');

        return TZ_PortfolioHelper::getXMLManifest($comp);
    }

    /**
     * Get feed from website
     * @return array|object|bool
     * */
    public function getFeedBlog(){

        $options = array(
            'defaultgroup'	=> $this -> option,
            'storage' 		=> 'file',
            'caching'		=> true,
            'lifetime'      => 12 * 60 * 60,
            'cachebase'		=> JPATH_ADMINISTRATOR.'/cache'
        );

        $cache = Factory::getContainer()->get(CacheControllerFactoryInterface::class)
            ->createCacheController('', $options);

        $comp   = $this -> getState('component');
        $file   = Path::clean(COM_TZ_PORTFOLIO_ADMIN_PATH.'/'.$comp.'.xml');

        if(!file_exists($file)){
            return false;
        }

        $xml    = simplexml_load_file($file);

        if($xml && $xml->feedBlogUrl){
            $rssurl = trim((string) $xml -> feedBlogUrl);

            // Key the cache by the feed URL so a changed URL never serves an old cached feed.
            $cacheId    = 'feedblog_'.md5($rssurl);

            if($cacheData = $cache -> get($cacheId)){
                return $cacheData;
            }

            $rss    = new FeedFactory();
            if($feeds = $rss->getFeed($rssurl)) {
                $cache -> store($feeds, $cacheId);
                return $feeds;
            }
        }
        return false;
    }

    /**
     * Count the main records of TZ Portfolio for the dashboard.
     *
     * @return  object
     *
     * @since   5.0.0
     */
    public function getContentStats()
    {
        $db     = $this -> getDatabase();
        $stats  = (object) array(
            'articles'      => 0,
            'published'     => 0,
            'unpublished'   => 0,
            'review'        => 0,
            'featured'      => 0,
            'categories'    => 0,
            'tags'          => 0,
            'fields'        => 0
        );

        try {
            // Articles grouped by state (trashed ones are left out)
            $query  = $db -> getQuery(true)
                -> select(array($db -> quoteName('state'), 'COUNT(*) AS ' . $db -> quoteName('total')))
                -> from($db -> quoteName('#__tz_portfolio_content'))
                -> where($db -> quoteName('state') . ' <> -2')
                -> group($db -> quoteName('state'));
            $db -> setQuery($query);

            foreach ((array) $db -> loadObjectList() as $row) {
                $total  = (int) $row -> total;
                $state  = (int) $row -> state;

                $stats -> articles += $total;

                if ($state === 1) {
                    $stats -> published    = $total;
                } elseif ($state === 0) {
                    $stats -> unpublished  = $total;
                } elseif ($state === 3 || $state === 4) {
                    $stats -> review      += $total;
                }
            }

            $query  = $db -> getQuery(true)
                -> select('COUNT(*)')
                -> from($db -> quoteName('#__tz_portfolio_content_featured_map', 'fp'))
                -> join('INNER', $db -> quoteName('#__tz_portfolio_content', 'a'),
                    $db -> quoteName('a.id') . ' = ' . $db -> quoteName('fp.content_id'))
                -> where($db -> quoteName('a.state') . ' <> -2');
            $db -> setQuery($query);
            $stats -> featured  = (int) $db -> loadResult();

            $extension  = 'com_tz_portfolio';
            $query  = $db -> getQuery(true)
                -> select('COUNT(*)')
                -> from($db -> quoteName('#__tz_portfolio_categories'))
                -> where($db -> quoteName('extension') . ' = :extension')
                -> where($db -> quoteName('published') . ' IN (0, 1)')
                -> bind(':extension', $extension);
            $db -> setQuery($query);
            $stats -> categories    = (int) $db -> loadResult();

            $query  = $db -> getQuery(true)
                -> select('COUNT(*)')
                -> from($db -> quoteName('#__tz_portfolio_tags'))
                -> where($db -> quoteName('published') . ' IN (0, 1)');
            $db -> setQuery($query);
            $stats -> tags  = (int) $db -> loadResult();

            $query  = $db -> getQuery(true)
                -> select('COUNT(*)')
                -> from($db -> quoteName('#__tz_portfolio_fields'))
                -> where($db -> quoteName('published') . ' IN (0, 1)');
            $db -> setQuery($query);
            $stats -> fields    = (int) $db -> loadResult();
        } catch (\Exception $exception) {
            // The dashboard still renders with zero counts
        }

        return $stats;
    }

    /**
     * Get the latest articles for the dashboard.
     *
     * @param   int  $limit  Number of articles
     *
     * @return  array
     *
     * @since   5.0.0
     */
    public function getRecentArticles($limit = 5)
    {
        $db     = $this -> getDatabase();
        $limit  = (int) $limit;

        $query  = $db -> getQuery(true)
            -> select($db -> quoteName(array('a.id', 'a.title', 'a.state', 'a.created', 'a.featured',
                'a.checked_out')))
            -> select($db -> quoteName('c.title', 'category_title'))
            -> select($db -> quoteName('ua.name', 'author_name'))
            -> from($db -> quoteName('#__tz_portfolio_content', 'a'))
            -> join('LEFT', $db -> quoteName('#__tz_portfolio_content_category_map', 'm'),
                $db -> quoteName('m.contentid') . ' = ' . $db -> quoteName('a.id')
                . ' AND ' . $db -> quoteName('m.main') . ' = 1')
            -> join('LEFT', $db -> quoteName('#__tz_portfolio_categories', 'c'),
                $db -> quoteName('c.id') . ' = ' . $db -> quoteName('m.catid'))
            -> join('LEFT', $db -> quoteName('#__users', 'ua'),
                $db -> quoteName('ua.id') . ' = ' . $db -> quoteName('a.created_by'))
            -> where($db -> quoteName('a.state') . ' <> -2')
            -> order($db -> quoteName('a.created') . ' DESC')
            -> order($db -> quoteName('a.id') . ' DESC');

        try {
            $db -> setQuery($query, 0, $limit);

            return $db -> loadObjectList() ?: array();
        } catch (\Exception $exception) {
            return array();
        }
    }

    /**
     * Get licence
     * */
    public function getLicense(){

        $license    = TZ_PortfolioHelper::getLicense();

        return $license;
    }
}
