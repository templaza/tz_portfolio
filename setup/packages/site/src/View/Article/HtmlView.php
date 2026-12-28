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

namespace TemPlaza\Component\TZ_Portfolio\Site\View\Article;

// No direct access.
defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\Site\View\StyleTemplatePathTrait;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Router\Route;
use Joomla\Registry\Registry;
use Joomla\CMS\Language\Text;
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Categories\Categories;
use Joomla\CMS\WebAsset\WebAssetManager;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\TagHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\CategoriesHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\ExtraFieldsFrontHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\LayoutBuilderHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;

/**
 * HTML Article View class for the TZ Portfolio component.
 */
class HtmlView extends BaseHtmlView
{
    use StyleTemplatePathTrait;

    protected $item;
    protected $params;
    protected $print;
    protected $state;
    protected $user;
    protected $generateLayout;
    protected $layoutCss    = [];
    protected $listMedia;
    protected $authorParams;
    protected $itemsRelated;
    protected $listTags;

    /**
     * True when the user may only see the intro text (Show Unauthorised Links).
     *
     * @var    boolean
     * @since  5.1.2
     */
    protected $restricted   = false;

    function display($tpl = null)
    {
        // Initialise variables.
        $app		= Factory::getApplication();

        $tmpl   = $app -> input -> getString('tmpl');
//        if($tmpl){
////            HTMLHelper::_('bootstrap.framework');
////            HTMLHelper::_('jquery.framework');
//
////            $wa -> useScript('bootstrap');
//        }

//        /* @var WebAssetManager $wa */
//        $wa = $this -> document -> getWebAssetManager();
//        $wa -> registerAndUseStyle('com_tz_portfolio.addon.content.vote2', TZ_PortfolioUri::root()
//            . '/add-ons/content/vote/css/vote.css'/*, array('version' => 'auto')*/);

        $user		= Factory::getApplication()->getIdentity();
        $dispatcher	= Factory::getApplication()->getDispatcher();

        $this->state	= $this->get('State');
        $params	        = $this->state->get('params');
        $this->item		= $this->get('Item');
        $offset         = $this->state->get('list.offset');
        $related        = $this -> get('ItemRelated');

        // Merge article params. If this is single-article view, menu params override article params
        // Otherwise, article params override menu item params
        $this->params	= $this->state->get('params');

        $active	= $app->getMenu()->getActive();
        $temp	= clone ($this->params);
        $tempR	= clone ($this->params);

        PluginHelper::importPlugin('content');
        AddonHelper::importPlugin('mediatype');
        AddonHelper::importPlugin('content');
        AddonHelper::importPlugin('user');

        if($this -> item -> id && $params -> get('show_tags',1)) {
            $this -> item -> listTags = TagHelper::getTagsByArticleId($this -> item -> id, array(
                    'orderby' => 'm.contentid',
                    'menuActive' => $params -> get('menu_active', 'auto')
                )
            );
        }


        $mediatypes = array();
        if($results    = $app -> triggerEvent('onAddMediaType')){
            foreach($results as $result){
                if(isset($result -> special) && $result -> special) {
                    $mediatypes[] = $result -> value;
                }
            }
        }

        if($tmpl){
            $tmpl   = '&amp;tmpl='.$tmpl;
        }

        if($params -> get('tz_use_lightbox', 0) && !$tmpl){
            $tmpl   = '&amp;tmpl=component';
        }

        $this->print = $app->input->getBool('print');
        $this->user		= $user;

        // Check for errors.
        if (count($errors = $this->get('Errors'))) {
            throw new \Exception(implode("\n", $errors), 500);
        }

        // Create a shortcut for $item.
        $item = &$this->item;

        $app -> triggerEvent('onTPContentBeforePrepare', array('com_tz_portfolio.article',
            &$item, &$this->params, $offset));

        // Get second categories
        $second_categories  = CategoriesHelper::getCategoriesByArticleId($item -> id,
            array('main' => false, 'reverse_contentid' => false));
        $item -> second_categories  = $second_categories;

        // Add router helpers.
        $item->slug			= $item->alias ? ($item->id.':'.$item->alias) : $item->id;
        $item->catslug		= $item->category_alias ? ($item->catid.':'.$item->category_alias) : $item->catid;
        $item->parent_slug	= $item->category_alias ? ($item->parent_id.':'.$item->parent_alias) : $item->parent_id;

        // TODO: Change based on shownoauth
        $item->readmore_link = null;

        // Check to see which parameters should take priority
        if ($active) {
            $currentLink = $active->link;
            // If the current view is the active item and an article view for this article, then the menu item params take priority
            if (strpos($currentLink, 'view=article') && (strpos($currentLink, '&id='.(string) $item->id))) {
                // $item->params are the article params, $temp are the menu item params
                // Merge so that the menu item params take priority
                $item->params->merge($temp);
                // Load layout from active query (in case it is an alternative menu item)
                if (isset($active->query['layout'])) {
                    $this->setLayout($active->query['layout']);
                }
            }
            else {
                // Current view is not a single article, so the article params take priority here
                // Merge the menu item params with the article params so that the article params take priority
                $temp->merge($item->params);
                $item->params = $temp;

                // Check for alternative layouts (since we are not in a single-article menu item)
                // Single-article menu item layout takes priority over alt layout for an article
                if ($layout = $item->params->get('article_layout')) {
                    $this->setLayout($layout);
                }
            }
        }
        else {
            // Merge so that article params take priority
            $temp->merge($item->params);
            $item->params = $temp;
            // Check for alternative layouts (since we are not in a single-article menu item)
            // Single-article menu item layout takes priority over alt layout for an article
            if ($layout = $item->params->get('article_layout')) {
                $this->setLayout($layout);
            }
        }

        $item -> params -> set('show_cat_icons', $item -> params -> get('show_icons'));

//        // Disable email icon with joomla 4.x
//        if(COM_TZ_PORTFOLIO_JVERSION_4_COMPARE) {
//            $item->params->set('show_email_icon', 0);
//        }

        // Create "link" and "fullLink" for article object
        $tmpl   = null;
        if($item -> params -> get('tz_use_lightbox',0)){
            $tmpl   = '&amp;tmpl=component';
        }

        $config = Factory::getConfig();
        $ssl    = 2;
        if($config -> get('force_ssl')){
            $ssl    = $config -> get('force_ssl');
        }
        $uri    = Uri::getInstance();
        if($uri -> isSsl()){
            $ssl    = 1;
        }

        $item ->link        = Route::_(RouteHelper::getArticleRoute($item -> slug,$item -> catid).$tmpl);
        $item -> fullLink   = Route::_(RouteHelper::getArticleRoute($item -> slug,$item -> catid), true, $ssl);

        $item->parent_link = Route::_(RouteHelper::getCategoryRoute($item->parent_slug));
        $item -> category_link  = Route::_(RouteHelper::getCategoryRoute($item->catslug));

        $item -> author_link    = Route::_(RouteHelper::getUserRoute($item -> created_by,
            $params -> get('user_menu_active','auto')));

        // Check the view access to the article (the model has already computed the values).
        if ($item->params->get('access-view') != true && $item->params->get('show_noauth') != true) {
            throw new \Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        // The user may know that the article exists, but may only read its intro text.
        $this -> restricted = $item->params->get('access-view') != true;
        if ($this -> restricted) {
            $item->fulltext = '';
            $item->urls     = '';
            $item->params->set('show_intro', 1);
            $item->params->set('project_link', '');
        }

        //
        // Process the content plugins.
        //

        $app -> triggerEvent('onAlwaysLoadDocument', array('com_tz_portfolio.article'));
        $app -> triggerEvent('onLoadData', array('com_tz_portfolio.article', $this -> item, $params));

        if ($item->params->get('show_intro', 1)) {
            $item->text = $item->introtext.' '.$item->fulltext;
        }
        elseif ($item->fulltext) {
            $item->text = $item->fulltext;
        }
        else  {
            $item->text = $item->introtext;
        }

        if ($item->params->get('show_intro', 1)) {
            $text = $item->introtext.' '.$item->fulltext;
        }
        elseif ($item->fulltext) {
            $text = $item->fulltext;
        }
        else  {
            $text = $item->introtext;
        }

        if($item -> introtext && !empty($item -> introtext)) {
            $item->text = $item->introtext;
            $results = $app -> triggerEvent('onContentPrepare', array('com_tz_portfolio.article', &$item, &$item->params, $offset));
            $results = $app -> triggerEvent('onContentAfterTitle', array('com_tz_portfolio.article', &$item, &$item->params, $offset));
            $results = $app -> triggerEvent('onContentBeforeDisplay', array('com_tz_portfolio.article', &$item, &$item->params, $offset));
            $results = $app -> triggerEvent('onContentAfterDisplay', array('com_tz_portfolio.article', &$item, &$item->params, $offset));

            $item->introtext = $item->text;
        }
        if($item -> fulltext && !empty($item -> fulltext)) {
            $item->text = $item->fulltext;
            $results = $app -> triggerEvent('onContentPrepare', array('com_tz_portfolio.article', &$item, &$item -> params, $offset));
            $results = $app -> triggerEvent('onContentAfterTitle', array('com_tz_portfolio.article', &$item, &$item -> params, $offset));
            $results = $app -> triggerEvent('onContentBeforeDisplay', array('com_tz_portfolio.article', &$item, &$item -> params, $offset));
            $results = $app -> triggerEvent('onContentAfterDisplay', array('com_tz_portfolio.article', &$item, &$item -> params, $offset));

            $item->fulltext = $item->text;
        }

        $item -> text   = $text;

        $app -> triggerEvent('onTPContentPrepare', array ('com_tz_portfolio.article', &$item, &$item -> params, $offset));

        $results = $app -> triggerEvent('onContentPrepare', array ('com_tz_portfolio.article', &$item, &$item -> params, $offset));

        $item->event = new \stdClass();
        $results = $app -> triggerEvent('onContentDisplayAuthorAbout',
            array('com_tz_portfolio.article', $item -> author_id, &$item->params, &$item, $offset));
        $item->event->authorAbout = trim(implode("\n", $results));

        $results = $app -> triggerEvent('onContentAfterTitle',
            array('com_tz_portfolio.article', &$item, &$item -> params, $offset));
        $item->event->afterDisplayTitle = trim(implode("\n", $results));

        $results = $app -> triggerEvent('onContentBeforeDisplay',
            array('com_tz_portfolio.article', &$item, &$item -> params, $offset));
        $item->event->beforeDisplayContent = trim(implode("\n", $results));

        $results = $app -> triggerEvent('onContentAfterDisplay',
            array('com_tz_portfolio.article', &$item, &$item -> params, $offset));
        $item->event->afterDisplayContent = trim(implode("\n", $results));

        // Trigger portfolio's plugin
        $results = $app -> triggerEvent('onContentDisplayCommentCount',
            array('com_tz_portfolio.article',&$item,&$item -> params,$offset));
        $item -> event -> contentDisplayCommentCountCount  = trim(implode("\n",$results));

        $results = $app -> triggerEvent('onContentDisplayVote',
            array('com_tz_portfolio.article', &$item, &$item -> params, $offset));
        $item->event->contentDisplayVote = trim(implode("\n", $results));

        $results    = $app -> triggerEvent('onBeforeDisplayAdditionInfo',
            array('com_tz_portfolio.article',
                &$item, &$item -> params, $offset));
        $item -> event -> beforeDisplayAdditionInfo   = trim(implode("\n", $results));

        $results    = $app -> triggerEvent('onAfterDisplayAdditionInfo',
            array('com_tz_portfolio.article',
                &$item, &$item -> params, $offset));
        $item -> event -> afterDisplayAdditionInfo   = trim(implode("\n", $results));

        $results    = $app -> triggerEvent('onContentDisplayMediaType',
            array('com_tz_portfolio.article',
                &$item, &$item -> params, $offset));
        $item -> event -> onContentDisplayMediaType    = $this -> restricted ? '' : trim(implode("\n", $results));

        $item->event->contentDisplayArticleView = null;

        if($template   = TZ_PortfolioTemplate::getTemplate(true)){
            $tplparams  = $template -> params;
            if(!$this -> restricted && !$tplparams -> get('use_single_layout_builder',1)){
                $results = $app -> triggerEvent('onContentDisplayArticleView',
                    array('com_tz_portfolio.article',
                        &$item, &$item->params, $offset));
                $item->event->contentDisplayArticleView = trim(implode("\n", $results));
            }
        }

        // Increment the hit counter of the article.
        if (!$this->params->get('intro_only') && $offset == 0) {
            $model = $this->getModel();
            $model->hit();
        }

        foreach($related as $i => &$itemR){

            $app -> triggerEvent('onTPContentBeforePrepare', array('com_tz_portfolio.article',
                &$itemR, &$item -> params, $offset, 'related'));

            $itemR -> link   = Route::_(RouteHelper::getArticleRoute($itemR -> slug, $itemR -> catid).$tmpl);

            $media      = $itemR -> media;
            $registry   = new Registry();
            $registry -> loadString($media);

            $media              = $registry -> toObject();
            $itemR -> media     = $media;

            $itemR -> event = new \stdClass();
            $results    = $app -> triggerEvent('onContentDisplayMediaType',array('com_tz_portfolio.article',
                &$itemR, &$item -> params, $offset, 'related'));

            if($itemR) {
                $itemR->event->onContentDisplayMediaType = trim(implode("\n", $results));

                $itemR->mediatypes = $mediatypes;
            }else{

                unset($related[$i]);
            }

            $app -> triggerEvent('onTPContentAfterPrepare', array('com_tz_portfolio.article',
                &$itemR, &$item -> params, $offset, 'related'));
        }

        $this -> itemsRelated   = $related;

        // Get article's extrafields
//        JLoader::import('extrafields', COM_TZ_PORTFOLIO_SITE_HELPERS_PATH);
        $extraFields    = ExtraFieldsFrontHelper::getExtraFields($this -> item, $params,
            false, array('filter.detail_view' => true));
        $this -> item -> extrafields    = $this -> restricted ? array() : $extraFields;

        $app -> triggerEvent('onTPContentAfterPrepare', array('com_tz_portfolio.article',
            &$item, &$item -> params, $offset));

        if(isset($item -> listTags)){
            $this -> listTags   = $item -> listTags;
        }

        //Escape strings for HTML output
        $this->pageclass_sfx = $this->item->params->get('pageclass_sfx') ? htmlspecialchars($this->item->params->get('pageclass_sfx', '')) : '';

        $this->_prepareDocument();

        // Ask guests to log in to read the rest of the article.
        if ($this -> restricted && $user->guest) {
            $loginLink  = Route::_('index.php?option=com_users&view=login&return='.base64_encode(Uri::getInstance()->toString()));
            $item->introtext    .= '<p class="readmore"><a class="btn btn-secondary" href="'.$loginLink.'">'
                .Text::_('COM_TZ_PORTFOLIO_LOGIN_TO_READ_MORE').'</a></p>';
        }

        $this -> generateLayout($item,$params,$dispatcher);

        parent::display($tpl);

    }

    /**
     * Prepares the document
     */
    protected function _prepareDocument()
    {
        $app	= Factory::getApplication();
        $menus	= $app->getMenu();
        $pathway = $app->getPathway();
        $title = null;

        // Because the application sets a default page title,
        // we need to get it from the menu item itself
        $menu = $menus->getActive();
        if ($menu)
        {
            $this->params->def('page_heading', $this->params->get('page_title', $menu->title));
        }
        else
        {
            $this->params->def('page_heading', Text::_('JGLOBAL_ARTICLES'));
        }

        $title = $this->params->get('page_title', '');

        $id = null;
        if($menu && isset($menu -> query) && isset($menu -> query['id'])) {
            $id = (int)@$menu->query['id'];
        }

        // if the menu item does not concern this article
        if ($menu && ($menu->query['option'] != 'com_tz_portfolio' || $menu->query['view'] != 'article' || $id != $this->item->id))
        {
            // If this is not a single article menu item, set the page title to the article title
            if ($this->item->title) {
                $title = $this->item->title;
            }
            $path = array(array('title' => $this->item->title, 'link' => ''));

            $catIds     = $this -> params -> get('catid');
            $catAllow   = true;

            if($catIds && is_array($catIds)){
                $catIds = array_filter($catIds);
                $catIds = array_values($catIds);
                if(!count($catIds) || in_array($this -> item -> catid, $catIds)) {
                    $catAllow = false;
                }
            }

            if($catAllow){
                $category = Categories::getInstance('TZ_Portfolio')->get($this->item->catid);
                // Stop at the root node: its id is the string 'root' and "'root' > 1" is true on PHP 8,
                // so the old "id > 1" check let ROOT into the breadcrumb
                while ($category && ($menu->query['option'] != 'com_tz_portfolio' || $menu->query['view'] == 'article' || $id != $category->id) && $category->level > 0)
                {
                    $path[] = array('title' => $category->title, 'link' => RouteHelper::getCategoryRoute($category->id));
                    $category = $category->getParent();
                }
            }
            $path = array_reverse($path);
            foreach($path as $item)
            {
                $pathway->addItem($item['title'], $item['link']);
            }
        }

        // Check for empty title and add site name if param is set
        if (empty($title)) {
            $title = $app->getCfg('sitename');
        }
        elseif ($app->getCfg('sitename_pagetitles', 0) == 1) {
            $title = Text::sprintf('JPAGETITLE', $app->getCfg('sitename'), $title);
        }
        elseif ($app->getCfg('sitename_pagetitles', 0) == 2) {
            $title = Text::sprintf('JPAGETITLE', $title, $app->getCfg('sitename'));
        }
        if (empty($title)) {
            $title = $this->item->title;
        }
        $this->document->setTitle($title);

        $metadata   = $this -> item -> metadata;
        if($metadata -> get('page_title')){
            $this -> document -> setTitle($metadata -> get('page_title'));
        }

        $description    = null;
        if ($this->item->metadesc){
            $description    = $this -> item -> metadesc;
        }elseif(!empty($this -> item -> introtext)){
            $description    = strip_tags($this -> item -> introtext);
            $description    = explode(' ',$description);
            $description    = array_splice($description,0,25);
            $description    = trim(implode(' ',$description));
            if(!strpos($description,'...'))
                $description    .= '...';
        }elseif (!$this->item->metadesc && $this->params->get('menu-meta_description'))
        {
            $description    = $this -> params -> get('menu-meta_description');
        }

        if($description){
            $this -> document -> setDescription($description);
        }

        $tags   = null;

        if ($this->item->metakey)
        {
            $tags   = $this->item->metakey;
        }elseif($this -> listTags){
            foreach($this -> listTags as $tag){
                $tags[] = $tag -> alias;
            }
            $tags   = implode(',',$tags);
        }
        elseif (!$this->item->metakey && $this->params->get('menu-meta_keywords'))
        {
            $tags   = $this->params->get('menu-meta_keywords');
        }

        if ($this->params->get('robots'))
        {
            $this->document->setMetadata('robots', $this->params->get('robots'));
        }

        if ($app->getCfg('MetaAuthor') == '1')
        {
            $this->document->setMetaData('author', $this->item->author);
        }

        // Set metadata tags with prefix property "og:"
        $this -> document -> addCustomTag('<meta property="og:title" content="'.$title.'"/>');
        $this -> document -> addCustomTag('<meta property="og:url" content="'.$this -> item -> fullLink.'"/>');
        $this -> document -> addCustomTag('<meta property="og:type" content="article"/>');
        if($description){
            $this -> document -> addCustomTag('<meta property="og:description" content="'.$description.'"/>');
        }
        //// End set meta tags with prefix property "og:" ////

        // Set meta tags with prefix property "article:"
        $this -> document -> addCustomTag('<meta property="article:author" content="'.htmlspecialchars((string) $this->item->author, ENT_QUOTES, 'UTF-8').'"/>');
        $this -> document -> addCustomTag('<meta property="article:published_time" content="'
            .$this->item->created.'"/>');
        $this -> document -> addCustomTag('<meta property="article:modified_time" content="'
            .$this->item->modified.'"/>');
        $this -> document -> addCustomTag('<meta property="article:section" content="'
            .$this->escape($this->item->category_title).'"/>');
        if($tags){
            $tags   = htmlspecialchars($tags);
            $this -> document-> setMetaData('keywords',$tags);
            $this -> document -> addCustomTag('<meta property="article:tag" content="'.$tags.'"/>');
        }
        ///// End set meta tags with prefix property "article:" ////

        $mdata = $this->item->metadata->toArray();
        foreach ($mdata as $k => $v)
        {
            if ($v)
            {
                $this->document->setMetadata($k, $v);
            }
        }

        // If there is a pagebreak heading or title, add it to the page title
        if (!empty($this->item->page_title))
        {
            $this->item->title = $this->item->title . ' - ' . $this->item->page_title;
            $this->document->setTitle($this->item->page_title . ' - ' . Text::sprintf('PLG_CONTENT_PAGEBREAK_PAGE_NUM', $this->state->get('list.offset') + 1));
        }

        if ($this->print)
        {
            $this->document->setMetaData('robots', 'noindex, nofollow');
        }
    }

    protected function FindUserItemId($_userid=null){
        $app		= Factory::getApplication();
        $menus		= $app->getMenu('site');
        $active     = $menus->getActive();
        if($_userid){
            $userid    = intval($_userid);
        }

        $component	= ComponentHelper::getComponent('com_tz_portfolio');
        $items		= $menus->getItems('component_id', $component->id);

        if($this -> params -> get('user_menu_active') && $this -> params -> get('user_menu_active') != 'auto'){
            return $this -> params -> get('user_menu_active');
        }

        foreach ($items as $item)
        {
            if (isset($item->query) && isset($item->query['view'])) {
                $view = $item->query['view'];

                if (isset($item -> query['created_by'])) {
                    if ($item->query['created_by'] == $userid) {
                        return $item -> id;
                    }
                }
                else{
                    if($item -> home == 1){
                        $homeId = $item -> id;
                    }
                }
            }
        }

        if(!isset($active -> id)) {
            if(isset($homeId)){
                return $homeId;
            } else {
                return 0;
            }
        }

        return $active -> id;
    }

    public function generateLayout(&$article,&$params,$dispatcher){
        if($template   = TZ_PortfolioTemplate::getTemplate(true)){
            $tplparams  = $template -> params;
            if($tplparams -> get('use_single_layout_builder',1)){

                $core_types         = AddonHelper::getCoreContentTypes();
                $this -> core_types = ArrayHelper::getColumn($core_types, 'value');
                $this->_generateLayout($article, $params, $dispatcher);
                return $this -> generateLayout;
            }
        }
        return false;
    }

    /**
     * Render the template style's layout (schema v2; v1 layouts are converted on the fly).
     */
    protected function _generateLayout(&$article,&$params, $dispatcher){
        $template = TZ_PortfolioTemplate::getTemplate(true);
        if(!$template || !($layout = LayoutBuilderHelper::normalize($template -> layout))){
            return;
        }

        $this -> layoutCss  = [LayoutBuilderHelper::baseCss()];
        $html   = '';
        foreach($layout['rows'] as $row){
            $html  .= $this -> renderLayoutRow($row, $dispatcher, false);
        }

        if($html !== ''){
            /* @var WebAssetManager $wa */
            $wa = $this -> document -> getWebAssetManager();
            $wa -> addInlineStyle(implode("\n", $this -> layoutCss));
            $this -> generateLayout .= $html;
        }
    }

    /**
     * Render one row of the layout. Empty rows (no element printed anything) are skipped.
     */
    protected function renderLayoutRow(array $row, $dispatcher, bool $nested){
        $columns    = '';
        foreach($row['columns'] as $column){
            $columns   .= $this -> renderLayoutColumn($column, $dispatcher);
        }
        if($columns === ''){
            return '';
        }

        $s      = $row['settings'];
        $id     = LayoutBuilderHelper::rowHtmlId($row);
        if($nested && empty($s['htmlId'])){
            $id    .= '-inner';
        }

        // Colours and spacing, as v1 did, scoped to the row id.
        $rules  = '';
        foreach(['background' => 'background', 'color' => 'color', 'margin' => 'margin', 'padding' => 'padding'] as $key => $prop){
            if($s[$key] !== ''){
                $rules .= $prop.':'.$s[$key].';';
            }
        }
        $selector   = '#'.addcslashes($id, '.:');
        if($rules){
            $this -> layoutCss[]    = $selector.'{'.$rules.'}';
        }
        if($s['link'] !== ''){
            $this -> layoutCss[]    = $selector.' a{color:'.$s['link'].';}';
        }
        if($s['linkHover'] !== ''){
            $this -> layoutCss[]    = $selector.' a:hover{color:'.$s['linkHover'].';}';
        }

        $class      = trim($s['class'].' '.LayoutBuilderHelper::hiddenClasses($s['hidden']));
        $container  = $nested ? '' : LayoutBuilderHelper::containerClass($s['container']);
        $grid       = LayoutBuilderHelper::gridClasses($s);

        $out    = '<div id="'.htmlspecialchars($id, ENT_QUOTES).'" class="'.htmlspecialchars($class, ENT_QUOTES).'">';
        if($container){
            $out   .= '<div class="'.$container.'">';
        }
        $out   .= '<div class="'.$grid.'">'."\n".$columns.'</div>';
        if($container){
            $out   .= '</div>';
        }
        return $out.'</div>'."\n";
    }

    protected function renderLayoutColumn(array $column, $dispatcher){
        $items  = [];
        foreach($column['items'] as $item){
            if($item['type'] === 'row'){
                $html   = $this -> renderLayoutRow($item, $dispatcher, true);
            }else{
                $html   = $this -> renderLayoutElement($item['element'], $dispatcher);
                $class  = trim($item['settings']['class'].' '.LayoutBuilderHelper::hiddenClasses($item['settings']['hidden']));
                if($html !== '' && $class !== ''){
                    $html   = '<div class="'.htmlspecialchars($class, ENT_QUOTES).'">'.$html.'</div>';
                }
            }
            if($html !== ''){
                $items[]    = $html;
            }
        }
        if(!count($items)){
            return '';
        }

        // One element prints as before; several get a block each so they stack (or line up when in-line).
        if(count($items) > 1){
            $items  = array_map(function($html){ return '<div class="tpp-item">'.$html.'</div>'; }, $items);
        }

        $s      = $column['settings'];
        $class  = trim(preg_replace('/\s+/', ' ', LayoutBuilderHelper::widthClasses($column['width'])
            .' '.$s['class'].' '.LayoutBuilderHelper::hiddenClasses($s['hidden'])));

        $inner  = implode("\n", $items);
        if($s['flow'] === 'inline'){
            $inner  = '<div class="tpp-flow-inline">'.$inner.'</div>';
        }

        return '<div class="'.htmlspecialchars($class, ENT_QUOTES).'">'.$inner.'</div>'."\n";
    }

    /**
     * HTML of one element: a core template (default_<type>.php) or a content add-on ("plugin" or "plugin:layout").
     */
    protected function renderLayoutElement(string $type, $dispatcher){
        if($type === '' || $type === 'none'){
            return '';
        }

        if(in_array($type, $this -> core_types)) {
            $html = $this->loadTemplate($type);
            return $html ? trim($html) : '';
        }

        // Add-ons can show more than the intro text
        if($this -> restricted) {
            return '';
        }

        $html   = null;
        $plugin = $type;
        $layout = null;
        if(strpos($type, ':') !== false){
            list($plugin, $layout)  = explode(':', $type, 2);
        }
        if($plugin_obj = AddonHelper::getPlugin('content', $plugin)) {
            $className      = '\\TemPlaza\\Component\\TZ_Portfolio\\AddOn\\Content\\'.ucfirst($plugin).'\\Extension\\'.ucfirst($plugin);

            if(!class_exists($className)){
                AddonHelper::importPlugin('content', $plugin);
            }
            if(class_exists($className)) {
                $registry   = new Registry($plugin_obj -> params);

                $plgClass = AddonHelper::getInstance($plugin_obj -> type,
                    $plugin_obj -> name, true, $dispatcher, array(
                        'params'    => $registry
                    ));

                if(method_exists($plgClass, 'onContentDisplayArticleView')) {
                    $html = $plgClass->onContentDisplayArticleView('com_tz_portfolio.'
                        .$this -> getName(), $this->item, $this->item->params
                        , $this->state->get('list.offset'), $layout);
                }
            }
            if(is_array($html)) {
                $html = implode("\n", $html);
            }
        }
        return $html ? trim($html) : '';
    }
}
