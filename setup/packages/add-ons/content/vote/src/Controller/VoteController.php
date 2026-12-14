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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Vote\Site\Controller;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Response\JsonResponse;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Vote\Helper\VoteHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnController;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\ArticleHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\CategoriesHelper;

defined('_JEXEC') or die;

class VoteController extends AddOnController {

    public function getModel($name = 'vote', $prefix = '', $config = array('ignore_request' => true))
    {
        $cid            = $this -> input -> getInt('cid');
        if($article    = ArticleHelper::getArticleById($cid)) {

            $app = Factory::getApplication('site');
            $params = $app->getParams('com_tz_portfolio');

            $artParams = new Registry();
            if ($article->attribs) {
                $artParams->loadString($article->attribs);
            }
            $category = CategoriesHelper::getMainCategoriesByArticleId($cid);

            $catParams = new Registry();
            if ($category && is_array($category)) {
                $category = $category[0];
            }
            if ($category && $category->params) {
                $catParams->loadString($category->params);
            }

            $addonParams = new Registry();
            if ($this->addon->params) {
                $addonParams->loadString($this->addon->params);
            }

            $params->merge($addonParams);
            $params->merge($catParams);
            $params->merge($artParams);

            $article->params = $params;

            $this->article = $article;
            $this->trigger_params = $params;

            $_config = array('article' => $article, 'trigger_params' => $params, 'addon' => $this->addon);
            $config = array_merge($config, $_config);
        }
        $config['base_path']    = $this->basePath;

        return parent::getModel($name, $prefix, $config);
    }
    
    public function vote(){

        $result     = true;
        $message    = '';
        $html       = '';
        $dataReturn = new \stdClass();
        $input      = $this -> input;
        $app        = Factory::getApplication();

        // Get current Ip
        $currip = $input -> server -> get('REMOTE_ADDR', '', 'string');

        $cid            = $input -> getInt('cid');
        $user_rating    = $input -> getInt('user_rating');

        // A vote changes data: only accept it by POST, with a rating from 1 to 5,
        // for a published article the visitor is allowed to see
        if($input -> getMethod() != 'POST' || !$this -> canVote($cid)){
            echo new JsonResponse($dataReturn, Text::_('PLG_CONTENT_VOTE_ARTICLE_NOT_FOUND'), true);
            $app -> close();
        }
        if($user_rating < 1 || $user_rating > 5){
            echo new JsonResponse($dataReturn, Text::_('PLG_CONTENT_VOTE_INVALID_RATING'), true);
            $app -> close();
        }

        if(($votesdb = VoteHelper::getVoteByArticleId($cid)) && $votesdb -> lastip == $currip){

            // You are voted
            $message    = Text::_('PLG_CONTENT_VOTE_RATED');
        }else {
            if($model  = $this -> getModel()){

                $message  = Text::_('PLG_CONTENT_VOTE_THANKS');

                if(!$model -> save(array('cid' => $cid, 'user_rating' => $user_rating))){
                    $message    = $model -> getError();
                    $result     = false;
                }
                else{

                    if($item = $model -> getItem()){
                        $dataReturn -> rating_sum   = $item -> rating_sum;
                        $dataReturn -> rating_count = $item -> rating_count;
                    }
                }
            }
        }

        echo new JsonResponse($dataReturn, $message, !$result);

        $app -> close();
    }

    /**
     * The article must be published now, in a published main category, and both must be
     * in the visitor's view levels.
     */
    protected function canVote($cid){
        if($cid <= 0){
            return false;
        }

        $db     = Factory::getContainer() -> get(DatabaseInterface::class);
        $levels = Factory::getApplication() -> getIdentity() -> getAuthorisedViewLevels();
        $now    = Factory::getDate() -> toSql();
        $query  = $db -> getQuery(true)
            -> select('a.id')
            -> from($db -> quoteName('#__tz_portfolio_content', 'a'))
            -> join('INNER', $db -> quoteName('#__tz_portfolio_content_category_map', 'm')
                . ' ON m.contentid = a.id AND m.main = 1')
            -> join('INNER', $db -> quoteName('#__tz_portfolio_categories', 'c') . ' ON c.id = m.catid')
            -> where('a.id = :id')
            -> where('a.state = 1')
            -> where('c.published = 1')
            -> whereIn('a.access', $levels)
            -> whereIn('c.access', $levels)
            -> where('(a.publish_up IS NULL OR a.publish_up = ' . $db -> quote($db -> getNullDate())
                . ' OR a.publish_up <= :up)')
            -> where('(a.publish_down IS NULL OR a.publish_down = ' . $db -> quote($db -> getNullDate())
                . ' OR a.publish_down >= :down)')
            -> bind(':id', $cid, ParameterType::INTEGER)
            -> bind(':up', $now)
            -> bind(':down', $now);
        $db -> setQuery($query);

        return (bool) $db -> loadResult();
    }
}