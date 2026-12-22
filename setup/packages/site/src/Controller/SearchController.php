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

namespace TemPlaza\Component\TZ_Portfolio\Site\Controller;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Menu\SiteMenu;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use TemPlaza\Component\TZ_Portfolio\Site\Model\PortfolioModel;

// no direct access
defined('_JEXEC') or die;

class SearchController extends BaseController
{
    public function search(){
        // Slashes cause errors, <> get stripped anyway later on. # causes problems.
        $badchars = array('#', '>', '<', '\\');
        if($searchword = trim(str_replace($badchars, '', $this->input->getString('searchword', null, 'post')))){
            // Words in double quotes are searched as one phrase, so the quotes stay in the keyword
            $post['searchword'] = $searchword;
        }

        $data	= $this -> input -> getArray();
        if(isset($data['id'])){
            $id			= $this -> input -> getInt('id');
            $post['id']	= $id;
        }

        // The Itemid from the request, we will use this if it's a search page or if there is no search page available
        $itemId         = $this -> input -> getInt('Itemid');
        $post['Itemid'] = $itemId;

        // Set Itemid id for links from menu

        $app    = Factory::getApplication();
        $menu   = $app->getMenu();
        $item   = $menu->getItem($post['Itemid']);

        // Without a menu item of TZ Portfolio, or with one that has no results, look for a search page
        $view   = $item && $item -> component == 'com_tz_portfolio' && isset($item -> query['view'])
            ? $item -> query['view'] : '';

        if($view != 'search' && $view != 'portfolio')
        {
            $view   = 'search';

            // Get item based on component, not link. link is not reliable.
            foreach($menu -> getItems('component', 'com_tz_portfolio') as $menuItem){
                if(isset($menuItem -> query['view']) && $menuItem -> query['view'] == 'search'){
                    $post['Itemid'] = $menuItem -> id;
                    break;
                }
            }
        }

        if($fields = $this->input -> get('fields', array(), 'array')){
            if(count($fields)){
                $fields			= array_filter($fields);
                $post['fields']	= $fields;
            }
        }

        $post['limit']	= $this->input->getUInt('limit', null, 'post');

        unset($post['task']);
        unset($post['submit']);

        $uri = Uri::getInstance();
        $uri->setQuery($post);
        $uri->setVar('option', 'com_tz_portfolio');
        $uri->setVar('view', $view);

        $this->setRedirect(Route::_('index.php' . $uri->toString(array('query', 'fragment')), false));
    }
}