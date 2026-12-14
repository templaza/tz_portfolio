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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\User\Profile\Helper;

use Joomla\CMS\Factory;
use Joomla\CMS\User\UserFactoryInterface;

defined('_JEXEC') or die;

class ProfileHelper{

    protected static $cache = array();

    public static function getAuthorAbout($authorId){
        if(!$authorId){
            return false;
        }

        $storeId    = __METHOD__;
        $storeId    .= serialize($authorId);
        $storeId    = md5($storeId);

        if(isset(self::$cache[$storeId])){
            return self::$cache[$storeId];
        }

        $_author = Factory::getContainer() -> get(UserFactoryInterface::class) -> loadUserById((int) $authorId);

        if(!$_author || !$_author -> id){
            return false;
        }

        $author                 = new \stdClass();
        $author -> id           = $_author -> id;
        $author -> name         = $_author -> name;
        $author -> email        = $_author -> email;
        $author -> url          = self::cleanLink($_author -> getParam('tz_portfolio_plus_user_url'));
        $author -> gender       = $_author -> getParam('tz_portfolio_plus_user_gender');
        $author -> avatar       = $_author -> getParam('tz_portfolio_plus_user_avatar');
        $author -> twitter      = self::cleanLink($_author -> getParam('tz_portfolio_plus_user_twitter'));
        $author -> facebook     = self::cleanLink($_author -> getParam('tz_portfolio_plus_user_facebook'));
        $author -> instagram    = self::cleanLink($_author -> getParam('tz_portfolio_plus_user_instagram'));
        $author -> googleplus   = self::cleanLink($_author -> getParam('tz_portfolio_plus_user_googleplus'));
        $author -> description  = $_author -> getParam('tz_portfolio_plus_user_description');

        self::$cache[$storeId]  = $author;
        return $author;
    }

    /**
     * Users type these links themselves: only keep http(s) links, so nothing like "javascript:" reaches a href.
     * A link without a scheme ("example.com/me") gets https://.
     */
    protected static function cleanLink($link){
        $link   = trim((string) $link);
        if($link === ''){
            return '';
        }
        if(preg_match('#^(https?:)?//#i', $link)){
            return $link;
        }
        if(preg_match('#^[a-z][a-z0-9+.\-]*:#i', $link) || $link[0] == '/' || $link[0] == '#'){
            return '';
        }
        return 'https://' . $link;
    }
}