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

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Table\Asset;
use Joomla\Filesystem\Folder;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

/**
 * Copies the data of TZ Portfolio+ (#__tz_portfolio_plus_* tables) to TZ Portfolio (#__tz_portfolio_*).
 *
 * TZ Portfolio+ is never changed: its tables, assets, menu items and modules stay as they are, so it
 * keeps working until it is uninstalled. The copy keeps the ids, so every link between articles,
 * categories, fields, tags and layouts stays right.
 *
 * @since   5.0.0
 */
class MigrateModel extends BaseDatabaseModel
{
    /**
     * Tables copied as they are (same ids). Add-ons and styles (#__tz_portfolio_plus_extensions) are not
     * copied: TZ Portfolio has its own, the data of the add-ons is moved to them in mapExtensions().
     */
    protected const TABLES = array('categories', 'content', 'content_category_map', 'content_featured_map',
        'content_rating', 'content_rejected', 'fieldgroups', 'fields', 'field_content_map',
        'field_fieldgroup_map', 'tags', 'tag_content_map', 'templates', 'addon_data', 'addon_meta');

    /** Columns that may hold paths to images/tz_portfolio_plus or media/tz_portfolio_plus */
    protected const PATH_COLUMNS = array(
        'content'       => array('introtext', 'fulltext', 'images', 'media', 'attribs'),
        'categories'    => array('description', 'images', 'params'),
        'fields'        => array('images', 'params', 'value', 'default_value'),
        'field_content_map' => array('value'),
        'addon_data'    => array('value'),
        'extensions'    => array('params'),
    );

    /** Options of TZ Portfolio+ that TZ Portfolio does not use any more */
    protected const OBSOLETE_OPTIONS = array('enable_bootstrap', 'bootstrapversion', 'enable_bootstrap_js',
        'layout_type', 'tz_column_width', 'show_layout');

    /** Modules of TZ Portfolio+ whose TZ Portfolio module is not named mod_tz_portfolio_<the same name> */
    protected const PLUS_MODULES = array(
        'mod_tz_portfolio_plus_portfolio'   => 'mod_tz_portfolio',
        'mod_tz_flex_grid'                  => 'mod_tz_portfolio_flex_grid',
        'mod_tz_infinite_carousel'          => 'mod_tz_portfolio_infinite_carousel',
    );

    protected const PLUS = 'com_tz_portfolio_plus';
    protected const TP   = 'com_tz_portfolio';

    /** @var array|null  Names of the existing tables (lower case, with prefix) */
    protected $tableList;

    /** @var array  Ids of the TZ Portfolio+ add-ons and styles => ids of the same ones in TZ Portfolio */
    protected $extensionMap = array();

    /**
     * @return  boolean  True when the tables of TZ Portfolio+ exist.
     */
    public function hasSource()
    {
        return $this -> tableExists('#__tz_portfolio_plus_content')
            && $this -> tableExists('#__tz_portfolio_plus_categories');
    }

    /**
     * @return  boolean  True when TZ Portfolio holds more than the data made by its installer.
     */
    public function hasTargetData()
    {
        foreach (array('content', 'fields', 'fieldgroups', 'tags', 'addon_data', 'addon_meta') as $name) {
            if ($this -> countRows('#__tz_portfolio_' . $name)) {
                return true;
            }
        }

        // The installer makes the default layout (id 1)
        if ($this -> countRows('#__tz_portfolio_templates', 'id > 1')) {
            return true;
        }

        // The installer makes the ROOT (id 1) and "Uncategorised" (id 2) categories
        return $this -> countRows('#__tz_portfolio_categories', 'id > 2') > 0;
    }

    /**
     * @return  array  Rows of [label, rows in TZ Portfolio+, rows in TZ Portfolio].
     */
    public function getSummary()
    {
        $rows   = array(
            'categories'    => array('COM_TZ_PORTFOLIO_CATEGORIES', 'id > 1'),
            'content'       => array('COM_TZ_PORTFOLIO_ARTICLES', null),
            'fields'        => array('COM_TZ_PORTFOLIO_FIELDS', null),
            'fieldgroups'   => array('COM_TZ_PORTFOLIO_FIELD_GROUPS', null),
            'tags'          => array('COM_TZ_PORTFOLIO_TAGS', null),
            'templates'     => array('COM_TZ_PORTFOLIO_TEMPLATE_STYLES', null),
            'addon_data'    => array('COM_TZ_PORTFOLIO_MIGRATE_ADDON_DATA', null),
        );
        $summary    = array();

        foreach ($rows as $name => $row) {
            $summary[]  = (object) array(
                'label' => Text::_($row[0]),
                'plus'  => $this -> countRows('#__tz_portfolio_plus_' . $name, $row[1]),
                'tp'    => $this -> countRows('#__tz_portfolio_' . $name, $row[1]),
            );
        }

        return $summary;
    }

    /**
     * @return  array  Site menu items that still open TZ Portfolio+.
     */
    public function getMenuItems()
    {
        $db     = $this -> getDatabase();
        $query  = $db -> getQuery(true)
            -> select($db -> quoteName(array('id', 'title', 'menutype', 'link', 'published')))
            -> from($db -> quoteName('#__menu'))
            -> where($db -> quoteName('client_id') . ' = 0')
            -> where($db -> quoteName('published') . ' IN (0, 1)')
            -> where($db -> quoteName('link') . ' LIKE ' . $db -> quote('index.php?option=com\_tz\_portfolio\_plus%'))
            -> order($db -> quoteName(array('menutype', 'lft')));

        $db -> setQuery($query);
        $items  = $db -> loadObjectList();

        foreach ($items as $item) {
            parse_str((string) parse_url($item -> link, PHP_URL_QUERY), $vars);
            $item -> view   = $vars['view'] ?? '';
        }

        return $items;
    }

    /**
     * Switch the site menu items of TZ Portfolio+ to the same view of TZ Portfolio. The ids of the menu items
     * stay, so the Itemid in links and the home page keep working. Items whose view TZ Portfolio does not have
     * are left as they are.
     *
     * @return  array  Report, one translated line per entry.
     */
    public function migrateMenuItems()
    {
        $db     = $this -> getDatabase();
        $report = array();

        $db -> setQuery($db -> getQuery(true)
            -> select($db -> quoteName('extension_id'))
            -> from($db -> quoteName('#__extensions'))
            -> where($db -> quoteName('type') . ' = ' . $db -> quote('component'))
            -> where($db -> quoteName('element') . ' = ' . $db -> quote(self::TP)));
        $componentId    = (int) $db -> loadResult();

        if (!$componentId) {
            throw new \RuntimeException(Text::_('COM_TZ_PORTFOLIO_MIGRATE_MENUS_NO_COMPONENT'));
        }

        $query  = $db -> getQuery(true)
            -> select($db -> quoteName(array('id', 'title', 'link', 'params', 'published')))
            -> from($db -> quoteName('#__menu'))
            -> where($db -> quoteName('client_id') . ' = 0')
            -> where($db -> quoteName('link') . ' LIKE ' . $db -> quote('index.php?option=com\_tz\_portfolio\_plus%'));

        $db -> setQuery($query);
        $items  = $db -> loadObjectList();
        $done   = 0;

        foreach ($items as $item) {
            parse_str((string) parse_url($item -> link, PHP_URL_QUERY), $vars);
            $view   = isset($vars['view']) ? preg_replace('/[^a-z_]/', '', strtolower((string) $vars['view'])) : '';

            if ($view === '' || !is_dir(JPATH_SITE . '/components/' . self::TP . '/tmpl/' . $view)) {
                // Trashed items are not listed on the page, so they are not reported either
                if ((int) $item -> published >= 0) {
                    $report[]   = Text::sprintf('COM_TZ_PORTFOLIO_MIGRATE_MENUS_REPORT_SKIPPED', $item -> title, $view);
                }
                continue;
            }

            $link   = preg_replace('/([?&])option=com_tz_portfolio_plus(?=&|$)/', '$1option=' . self::TP,
                $item -> link, 1);

            // Masonry of TZ Portfolio+ (Isotope) to the masonry of TZ Portfolio, as for the options
            $params = new Registry($item -> params);

            if ($params -> exists('layout_type')) {
                $masonry    = $params -> get('layout_type') === 'masonry';
                $params -> set('enable_masonry', $masonry ? 1 : 0);

                if ($masonry) {
                    $params -> set('masonry_layout', 'pack');
                }
            }

            foreach (self::OBSOLETE_OPTIONS as $key) {
                $params -> remove($key);
            }

            $json   = $params -> toString();
            $id     = (int) $item -> id;

            $db -> setQuery($db -> getQuery(true)
                -> update($db -> quoteName('#__menu'))
                -> set($db -> quoteName('link') . ' = :link')
                -> set($db -> quoteName('component_id') . ' = :component')
                -> set($db -> quoteName('params') . ' = :params')
                -> where($db -> quoteName('id') . ' = :id')
                -> bind(':link', $link)
                -> bind(':component', $componentId, ParameterType::INTEGER)
                -> bind(':params', $json)
                -> bind(':id', $id, ParameterType::INTEGER));
            $db -> execute();

            $done++;
        }

        array_unshift($report, Text::sprintf('COM_TZ_PORTFOLIO_MIGRATE_MENUS_REPORT', $done));

        // The menus are cached
        $this -> cleanCache('com_menus');
        $this -> cleanCache('mod_menu');

        return $report;
    }

    /**
     * @return  array  Site modules of TZ Portfolio+, each with the TZ Portfolio module that replaces it
     *                 ("replacement") and whether that module is installed ("replacement_installed").
     */
    public function getModules()
    {
        $db     = $this -> getDatabase();
        $query  = $db -> getQuery(true)
            -> select($db -> quoteName(array('id', 'title', 'module', 'position', 'published')))
            -> from($db -> quoteName('#__modules'))
            -> where($db -> quoteName('client_id') . ' = 0')
            -> where($db -> quoteName('published') . ' IN (0, 1)')
            -> where('(' . $db -> quoteName('module') . ' LIKE ' . $db -> quote('mod\_tz\_portfolio\_plus%')
                . ' OR ' . $db -> quoteName('module') . ' IN (' . implode(',', $db -> quote(array_keys(self::PLUS_MODULES))) . '))')
            -> order($db -> quoteName(array('position', 'ordering')));

        $db -> setQuery($query);
        $modules    = $db -> loadObjectList();

        if (!$modules) {
            return array();
        }

        $db -> setQuery($db -> getQuery(true)
            -> select($db -> quoteName('element'))
            -> from($db -> quoteName('#__extensions'))
            -> where($db -> quoteName('type') . ' = ' . $db -> quote('module'))
            -> where($db -> quoteName('client_id') . ' = 0')
            -> where($db -> quoteName('element') . ' LIKE ' . $db -> quote('mod\_tz\_portfolio%')));
        $installed  = $db -> loadColumn();

        foreach ($modules as $module) {
            $name   = $module -> module;

            if (isset(self::PLUS_MODULES[$name])) {
                $name   = self::PLUS_MODULES[$name];
            } else {
                $name   = 'mod_tz_portfolio_' . substr($name, strlen('mod_tz_portfolio_plus_'));
            }

            $module -> replacement              = $name;
            $module -> replacement_installed    = in_array($name, $installed, true);
        }

        return $modules;
    }

    /**
     * Copy the TZ Portfolio+ data to TZ Portfolio.
     *
     * @param   boolean  $replace  Replace the data TZ Portfolio already has.
     *
     * @return  array  Report, one translated line per entry.
     *
     * @throws  \RuntimeException
     */
    public function migrate($replace = false)
    {
        if (!$this -> hasSource()) {
            throw new \RuntimeException(Text::_('COM_TZ_PORTFOLIO_MIGRATE_NO_SOURCE'));
        }

        if (!$replace && $this -> hasTargetData()) {
            throw new \RuntimeException(Text::_('COM_TZ_PORTFOLIO_MIGRATE_ERROR_NOT_EMPTY'));
        }

        @set_time_limit(0);

        $db     = $this -> getDatabase();
        $copied = array();
        $notes  = array();

        // The tables: all or nothing
        $db -> transactionStart();

        try {
            foreach (self::TABLES as $name) {
                if (!$this -> tableExists('#__tz_portfolio_' . $name)) {
                    continue;
                }

                if ($this -> tableExists('#__tz_portfolio_plus_' . $name)) {
                    $this -> copyTable($name);
                } elseif ($name !== 'templates') {
                    // An older TZ Portfolio+ without this table: the rows TZ Portfolio had are replaced too.
                    // Layouts stay, so TZ Portfolio keeps its default layout.
                    $db -> setQuery('DELETE FROM ' . $db -> quoteName('#__tz_portfolio_' . $name));
                    $db -> execute();
                }

                $copied[]   = $name;
            }

            $this -> mapExtensions($notes);
            $this -> convertCategories();
            $this -> convertLayouts($notes);
            $this -> checkFieldTypes($notes);
            $this -> rewritePaths();

            $db -> transactionCommit();
        } catch (\Throwable $e) {
            $db -> transactionRollback();

            throw new \RuntimeException($e -> getMessage(), 0, $e);
        }

        // Count the rows at the end: the data of add-ons TZ Portfolio does not have is left out
        $report = array();
        foreach ($copied as $name) {
            $report[]   = Text::sprintf('COM_TZ_PORTFOLIO_MIGRATE_REPORT_TABLE', '#__tz_portfolio_' . $name,
                $this -> countRows('#__tz_portfolio_' . $name));
        }
        $report = array_merge($report, $notes);

        /*
         * Not in the transaction above: Joomla's asset table locks #__assets (LOCK TABLES), which commits a
         * running transaction. If it fails, no copied row may keep pointing to an asset of TZ Portfolio+:
         * saving that row in TZ Portfolio would rename the asset of TZ Portfolio+.
         */
        try {
            $this -> copyAssets($report);
        } catch (\Throwable $e) {
            $this -> unlinkPlusAssets();

            $report[]   = Text::sprintf('COM_TZ_PORTFOLIO_MIGRATE_REPORT_ASSETS_ERROR', $e -> getMessage());
        }

        $this -> copyOptions($report);
        $this -> copyFolders($report);

        return $report;
    }

    /**
     * Replace the rows of a TZ Portfolio table with the rows of the TZ Portfolio+ table, ids included.
     *
     * @return  integer  Number of rows copied.
     */
    protected function copyTable($name)
    {
        $db     = $this -> getDatabase();
        $old    = '#__tz_portfolio_plus_' . $name;
        $new    = '#__tz_portfolio_' . $name;

        // Only the columns both tables have: the other TZ Portfolio columns get their default value
        $columns    = array_values(array_intersect(array_keys($db -> getTableColumns($new)),
            array_keys($db -> getTableColumns($old))));
        $columns    = implode(', ', $db -> quoteName($columns));

        $db -> setQuery('DELETE FROM ' . $db -> quoteName($new));
        $db -> execute();

        $db -> setQuery('INSERT INTO ' . $db -> quoteName($new) . ' (' . $columns . ') SELECT ' . $columns
            . ' FROM ' . $db -> quoteName($old));
        $db -> execute();

        return $this -> countRows($new);
    }

    /**
     * Find the TZ Portfolio add-on and style for each one of TZ Portfolio+, copy its options and move
     * its data to the TZ Portfolio id. Data of add-ons TZ Portfolio does not have is not kept.
     */
    protected function mapExtensions(array &$report)
    {
        $db     = $this -> getDatabase();

        if (!$this -> tableExists('#__tz_portfolio_plus_extensions')) {
            return;
        }

        $key    = function ($row) {
            $kind   = (strpos($row -> type, 'template') !== false || strpos($row -> type, 'style') !== false)
                ? 'style' : 'addon';

            return $kind . '|' . $row -> folder . '|' . $row -> element;
        };

        $db -> setQuery($db -> getQuery(true)
            -> select($db -> quoteName(array('id', 'name', 'type', 'folder', 'element', 'params', 'published')))
            -> from($db -> quoteName('#__tz_portfolio_extensions')));
        $tp     = array();
        foreach ($db -> loadObjectList() as $row) {
            $tp[$key($row)] = $row;
        }

        $db -> setQuery($db -> getQuery(true)
            -> select($db -> quoteName(array('id', 'name', 'type', 'folder', 'element', 'params', 'published')))
            -> from($db -> quoteName('#__tz_portfolio_plus_extensions')));

        $map        = array();
        $this -> extensionMap   = array();
        foreach ($db -> loadObjectList() as $row) {
            $k  = $key($row);

            if (!isset($tp[$k])) {
                if (strpos($k, 'addon|') === 0) {
                    $report[]   = Text::sprintf('COM_TZ_PORTFOLIO_MIGRATE_REPORT_ADDON_MISSING', $row -> name,
                        $row -> folder . '/' . $row -> element);
                }
                continue;
            }

            $map[(int) $row -> id]  = (int) $tp[$k] -> id;
            $this -> extensionMap[(int) $row -> id] = (int) $tp[$k] -> id;

            // Options and state of the add-on
            $params = trim((string) $row -> params);
            $query  = $db -> getQuery(true)
                -> update($db -> quoteName('#__tz_portfolio_extensions'))
                -> set($db -> quoteName('published') . ' = ' . (int) $row -> published)
                -> where($db -> quoteName('id') . ' = ' . (int) $tp[$k] -> id);

            if ($params !== '' && $params !== '{}' && $params !== '[]') {
                $query -> set($db -> quoteName('params') . ' = ' . $db -> quote($params));
            }

            $db -> setQuery($query);
            $db -> execute();
        }

        // Data of the add-ons (addon_data.extension_id, addon_meta.addon_id)
        foreach (array('addon_data' => 'extension_id', 'addon_meta' => 'addon_id') as $name => $column) {
            $table  = '#__tz_portfolio_' . $name;

            if (!$this -> tableExists($table)) {
                continue;
            }

            $query  = $db -> getQuery(true)
                -> delete($db -> quoteName($table));

            if (count($map)) {
                $query -> where($db -> quoteName($column) . ' NOT IN (' . implode(',', array_keys($map)) . ')');
            }

            $db -> setQuery($query);
            $db -> execute();

            $cases  = array();
            foreach ($map as $from => $to) {
                if ($from !== $to) {
                    $cases[]    = 'WHEN ' . $from . ' THEN ' . $to;
                }
            }

            if (count($cases)) {
                // One statement, so an id is never moved twice
                $db -> setQuery('UPDATE ' . $db -> quoteName($table) . ' SET ' . $db -> quoteName($column)
                    . ' = CASE ' . $db -> quoteName($column) . ' ' . implode(' ', $cases) . ' ELSE '
                    . $db -> quoteName($column) . ' END');
                $db -> execute();
            }
        }
    }

    /**
     * Categories of TZ Portfolio+ have the extension com_tz_portfolio_plus.
     */
    protected function convertCategories()
    {
        $db     = $this -> getDatabase();
        $query  = $db -> getQuery(true)
            -> update($db -> quoteName('#__tz_portfolio_categories'))
            -> set($db -> quoteName('extension') . ' = ' . $db -> quote(self::TP))
            -> where($db -> quoteName('extension') . ' = ' . $db -> quote(self::PLUS));

        $db -> setQuery($query);
        $db -> execute();
    }

    /**
     * Layouts of a style TZ Portfolio does not have (e.g. Elegant) move to the System style. The ids stay,
     * so articles and categories keep their layout. Exactly one layout stays the default one.
     */
    protected function convertLayouts(array &$report)
    {
        $db     = $this -> getDatabase();
        $table  = '#__tz_portfolio_templates';

        $db -> setQuery($db -> getQuery(true)
            -> select($db -> quoteName(array('id', 'template', 'home')))
            -> from($db -> quoteName($table))
            -> order($db -> quoteName('id')));
        $layouts    = $db -> loadObjectList();

        if (!count($layouts)) {
            return;
        }

        $moved  = array();
        $homes  = array();
        foreach ($layouts as $layout) {
            if (!is_file(JPATH_SITE . '/components/com_tz_portfolio/styles/' . $layout -> template . '/template.xml')) {
                $moved[]    = (int) $layout -> id;
            }
            if ((int) $layout -> home) {
                $homes[]    = (int) $layout -> id;
            }
        }

        if (count($moved)) {
            $db -> setQuery($db -> getQuery(true)
                -> update($db -> quoteName($table))
                -> set($db -> quoteName('template') . ' = ' . $db -> quote('system'))
                -> where($db -> quoteName('id') . ' IN (' . implode(',', $moved) . ')'));
            $db -> execute();

            $report[]   = Text::sprintf('COM_TZ_PORTFOLIO_MIGRATE_REPORT_LAYOUTS', count($moved));
        }

        if (count($homes) !== 1) {
            $home   = count($homes) ? $homes[0] : (int) $layouts[0] -> id;

            $db -> setQuery('UPDATE ' . $db -> quoteName($table) . ' SET ' . $db -> quoteName('home')
                . ' = CASE WHEN ' . $db -> quoteName('id') . ' = ' . $home . ' THEN 1 ELSE 0 END');
            $db -> execute();
        }
    }

    /**
     * Report extra fields whose type has no add-on in TZ Portfolio.
     */
    protected function checkFieldTypes(array &$report)
    {
        $db     = $this -> getDatabase();

        $db -> setQuery($db -> getQuery(true)
            -> select($db -> quoteName('element'))
            -> from($db -> quoteName('#__tz_portfolio_extensions'))
            -> where($db -> quoteName('folder') . ' = ' . $db -> quote('extrafields')));
        $types  = $db -> loadColumn();

        $db -> setQuery($db -> getQuery(true)
            -> select($db -> quoteName(array('title', 'type')))
            -> from($db -> quoteName('#__tz_portfolio_fields')));

        foreach ($db -> loadObjectList() as $field) {
            if (!in_array($field -> type, $types, true)) {
                $report[]   = Text::sprintf('COM_TZ_PORTFOLIO_MIGRATE_REPORT_FIELD_TYPE', $field -> title, $field -> type);
            }
        }
    }

    /**
     * Point the copied rows to images/tz_portfolio and media/com_tz_portfolio (copied in copyFolders()),
     * the folders TZ Portfolio uses (COM_TZ_PORTFOLIO_IMAGES_BASE and COM_TZ_PORTFOLIO_MEDIA_BASE).
     * Links to TZ Portfolio+ pages in the text (index.php?option=com_tz_portfolio_plus&view=article...)
     * point to TZ Portfolio, so they keep working once TZ Portfolio+ is uninstalled.
     */
    protected function rewritePaths()
    {
        $db     = $this -> getDatabase();
        $pairs  = array(
            'images/tz_portfolio_plus/'     => 'images/tz_portfolio/',
            'images\\/tz_portfolio_plus\\/' => 'images\\/tz_portfolio\\/',
            'media/tz_portfolio_plus/'      => 'media/com_tz_portfolio/',
            'media\\/tz_portfolio_plus\\/'  => 'media\\/com_tz_portfolio\\/',
            'option=com_tz_portfolio_plus&' => 'option=com_tz_portfolio&',
            'option=com_tz_portfolio_plus"' => 'option=com_tz_portfolio"',
        );

        foreach (self::PATH_COLUMNS as $name => $columns) {
            $table      = '#__tz_portfolio_' . $name;

            if (!$this -> tableExists($table)) {
                continue;
            }

            $existing   = array_keys($db -> getTableColumns($table));

            foreach (array_intersect($columns, $existing) as $column) {
                $value  = $db -> quoteName($column);

                foreach ($pairs as $from => $to) {
                    $value  = 'REPLACE(' . $value . ', ' . $db -> quote($from) . ', ' . $db -> quote($to) . ')';
                }

                $db -> setQuery('UPDATE ' . $db -> quoteName($table) . ' SET ' . $db -> quoteName($column) . ' = '
                    . $value . ' WHERE ' . $db -> quoteName($column) . ' LIKE ' . $db -> quote('%tz\_portfolio\_plus%'));
                $db -> execute();
            }
        }
    }

    /**
     * Copy the permissions: each asset com_tz_portfolio_plus.* gets a twin com_tz_portfolio.* with the same
     * rules, and the copied rows point to the twins. The assets of TZ Portfolio+ are not changed.
     */
    protected function copyAssets(array &$report)
    {
        $db     = $this -> getDatabase();
        $length = strlen(self::PLUS);

        $query  = $db -> getQuery(true)
            -> select('a.' . $db -> quoteName('id') . ', a.' . $db -> quoteName('name') . ', a.'
                . $db -> quoteName('title') . ', a.' . $db -> quoteName('rules') . ', p.'
                . $db -> quoteName('name') . ' AS ' . $db -> quoteName('parent_name'))
            -> from($db -> quoteName('#__assets', 'a'))
            -> join('LEFT', $db -> quoteName('#__assets', 'p') . ' ON p.' . $db -> quoteName('id') . ' = a.'
                . $db -> quoteName('parent_id'))
            -> where('(a.' . $db -> quoteName('name') . ' = ' . $db -> quote(self::PLUS) . ' OR a.'
                . $db -> quoteName('name') . ' LIKE ' . $db -> quote('com\_tz\_portfolio\_plus.%') . ')')
            // Parents first
            -> order('a.' . $db -> quoteName('lft'));

        $db -> setQuery($query);
        $assets     = $db -> loadObjectList();
        $created    = 0;
        $updated    = 0;

        // Add-on data that was copied (the data of add-ons TZ Portfolio does not have was left out)
        $addonData  = array();
        if ($this -> tableExists('#__tz_portfolio_addon_data')) {
            $db -> setQuery($db -> getQuery(true)
                -> select($db -> quoteName('id'))
                -> from($db -> quoteName('#__tz_portfolio_addon_data')));
            $addonData  = array_flip(array_map('intval', $db -> loadColumn()));
        }

        foreach ($assets as $old) {
            $name   = self::TP . substr($old -> name, $length);

            // The ids of the add-ons are not the same in TZ Portfolio
            if (preg_match('/^com_tz_portfolio_plus\.addon\.(\d+)$/', $old -> name, $match)) {
                if (!isset($this -> extensionMap[(int) $match[1]])) {
                    continue;
                }

                $name   = self::TP . '.addon.' . $this -> extensionMap[(int) $match[1]];
            } elseif (preg_match('/^com_tz_portfolio_plus\.addon_data\.(\d+)$/', $old -> name, $match)
                && !isset($addonData[(int) $match[1]])) {
                continue;
            }

            // The parent in TZ Portfolio: the twin of the parent in TZ Portfolio+
            $parentId   = null;

            if ($old -> parent_name && strpos($old -> parent_name, self::PLUS) === 0) {
                $parent = new Asset($db);

                if ($parent -> loadByName(self::TP . substr($old -> parent_name, $length))) {
                    $parentId   = (int) $parent -> id;
                }
            }

            $asset  = new Asset($db);

            if ($asset -> loadByName($name)) {
                // Keep the permissions set for the component in TZ Portfolio, if any
                if ($old -> name === self::PLUS && !in_array(trim((string) $asset -> rules), array('', '{}'), true)) {
                    continue;
                }

                $asset -> rules = $old -> rules;
                $asset -> title = $old -> title;

                // Same place in the tree as in TZ Portfolio+, e.g. an article moved to another category
                if ($parentId && (int) $asset -> parent_id !== $parentId) {
                    $asset -> setLocation($parentId, 'last-child');
                    $asset -> parent_id = $parentId;
                }

                if ($asset -> check() && $asset -> store()) {
                    $updated++;
                }
                continue;
            }

            $parentId   = $parentId ?: 1;

            $asset  = new Asset($db);
            $asset -> setLocation($parentId, 'last-child');
            $asset -> parent_id = $parentId;
            $asset -> name      = $name;
            $asset -> title     = $old -> title;
            $asset -> rules     = $old -> rules;

            if ($asset -> check() && $asset -> store()) {
                $created++;
            }
        }

        // Point the add-ons to their assets
        if (count($this -> extensionMap)) {
            $db -> setQuery('UPDATE ' . $db -> quoteName('#__tz_portfolio_extensions') . ' AS e'
                . ' INNER JOIN ' . $db -> quoteName('#__assets') . ' AS n ON n.name = CONCAT('
                . $db -> quote(self::TP . '.addon.') . ', e.id)'
                . ' SET e.asset_id = n.id'
                . ' WHERE e.id IN (' . implode(',', array_unique($this -> extensionMap)) . ')');
            $db -> execute();
        }

        // Point the copied rows to the new assets
        foreach (self::TABLES as $name) {
            $table  = '#__tz_portfolio_' . $name;

            if (!$this -> tableExists($table) || !array_key_exists('asset_id', $db -> getTableColumns($table))) {
                continue;
            }

            $db -> setQuery('UPDATE ' . $db -> quoteName($table) . ' AS t'
                . ' INNER JOIN ' . $db -> quoteName('#__assets') . ' AS o ON o.id = t.asset_id'
                . ' INNER JOIN ' . $db -> quoteName('#__assets') . ' AS n ON n.name = CONCAT('
                . $db -> quote(self::TP) . ', SUBSTRING(o.name, ' . ($length + 1) . '))'
                . ' SET t.asset_id = n.id'
                . ' WHERE o.name LIKE ' . $db -> quote('com\_tz\_portfolio\_plus.%'));
            $db -> execute();
        }

        // No twin: TZ Portfolio makes the asset again when the item is saved
        $this -> unlinkPlusAssets();

        $report[]   = Text::sprintf('COM_TZ_PORTFOLIO_MIGRATE_REPORT_ASSETS', $created, $updated);
    }

    /**
     * Copied rows that still point to an asset of TZ Portfolio+ get no asset (0). They use the permissions
     * of their parent until they are saved, and the assets of TZ Portfolio+ are never changed from here.
     */
    protected function unlinkPlusAssets()
    {
        $db     = $this -> getDatabase();

        foreach (self::TABLES as $name) {
            $table  = '#__tz_portfolio_' . $name;

            if (!$this -> tableExists($table) || !array_key_exists('asset_id', $db -> getTableColumns($table))) {
                continue;
            }

            $db -> setQuery('UPDATE ' . $db -> quoteName($table) . ' AS t'
                . ' INNER JOIN ' . $db -> quoteName('#__assets') . ' AS o ON o.id = t.asset_id'
                . ' SET t.asset_id = 0'
                . ' WHERE o.name LIKE ' . $db -> quote('com\_tz\_portfolio\_plus%'));
            $db -> execute();
        }
    }

    /**
     * Copy the options of TZ Portfolio+ (Options button) to TZ Portfolio.
     */
    protected function copyOptions(array &$report)
    {
        $db     = $this -> getDatabase();
        $load   = function ($element) use ($db) {
            $db -> setQuery($db -> getQuery(true)
                -> select($db -> quoteName('params'))
                -> from($db -> quoteName('#__extensions'))
                -> where($db -> quoteName('type') . ' = ' . $db -> quote('component'))
                -> where($db -> quoteName('element') . ' = ' . $db -> quote($element)));

            return $db -> loadResult();
        };

        $plusParams = $load(self::PLUS);

        if ($plusParams === null || in_array(trim($plusParams), array('', '{}'), true)) {
            return;
        }

        $plus   = new Registry($plusParams);
        $tp     = new Registry($load(self::TP));

        // Masonry of TZ Portfolio+ (Isotope) to the masonry of TZ Portfolio
        if ($plus -> exists('layout_type')) {
            $masonry    = $plus -> get('layout_type') === 'masonry';
            $tp -> set('enable_masonry', $masonry ? 1 : 0);

            if ($masonry) {
                $tp -> set('masonry_layout', 'pack');
            }
        }

        foreach ($plus -> toArray() as $key => $value) {
            if (!in_array($key, self::OBSOLETE_OPTIONS, true)) {
                $tp -> set($key, $value);
            }
        }

        $db -> setQuery($db -> getQuery(true)
            -> update($db -> quoteName('#__extensions'))
            -> set($db -> quoteName('params') . ' = ' . $db -> quote($tp -> toString()))
            -> where($db -> quoteName('type') . ' = ' . $db -> quote('component'))
            -> where($db -> quoteName('element') . ' = ' . $db -> quote(self::TP)));
        $db -> execute();

        $report[]   = Text::_('COM_TZ_PORTFOLIO_MIGRATE_REPORT_OPTIONS');
    }

    /**
     * Copy the images of TZ Portfolio+. The folders of TZ Portfolio+ stay.
     */
    protected function copyFolders(array &$report)
    {
        $folders    = array(
            'images/tz_portfolio_plus'              => COM_TZ_PORTFOLIO_IMAGES_BASE,
            'media/tz_portfolio_plus/article/cache' => 'media/com_tz_portfolio/article/cache',
        );

        foreach ($folders as $from => $to) {
            if (!is_dir(JPATH_ROOT . '/' . $from)) {
                continue;
            }

            if (!is_dir(dirname(JPATH_ROOT . '/' . $to))) {
                Folder::create(dirname(JPATH_ROOT . '/' . $to));
            }

            try {
                Folder::copy(JPATH_ROOT . '/' . $from, JPATH_ROOT . '/' . $to, '', true);

                $report[]   = Text::sprintf('COM_TZ_PORTFOLIO_MIGRATE_REPORT_FOLDER', $from, $to);
            } catch (\Exception $e) {
                $report[]   = Text::sprintf('COM_TZ_PORTFOLIO_MIGRATE_REPORT_FOLDER_ERROR', $from, $to, $e -> getMessage());
            }
        }
    }

    protected function tableExists($table)
    {
        $db = $this -> getDatabase();

        if ($this -> tableList === null) {
            $this -> tableList  = array_map('strtolower', $db -> getTableList());
        }

        return in_array(strtolower($db -> getPrefix()) . substr($table, 3), $this -> tableList, true);
    }

    protected function countRows($table, $where = null)
    {
        if (!$this -> tableExists($table)) {
            return 0;
        }

        $db     = $this -> getDatabase();
        $query  = $db -> getQuery(true)
            -> select('COUNT(*)')
            -> from($db -> quoteName($table));

        if ($where) {
            $query -> where($where);
        }

        $db -> setQuery($query);

        return (int) $db -> loadResult();
    }
}
