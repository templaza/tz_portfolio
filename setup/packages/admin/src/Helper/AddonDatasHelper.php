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

namespace TemPlaza\Component\TZ_Portfolio\Administrator\Helper;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Factory;
use Joomla\Filesystem\File;
use Joomla\CMS\Table\Table;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;

class AddonDatasHelper{
    public static function getRootURL($addon_id, $root_view = 'addon_datas', $default_view = null){
        if($addon_id){
            return 'index.php?option=com_tz_portfolio&view='.$root_view.'&addon_id='.$addon_id.(!empty($default_view) ? '&addon_view='.$default_view : '');
        }
        return false;
    }

    public static function getActions($id, $section = 'addon',$parent_section = '')
    {
        $component  = 'com_tz_portfolio';
        $user	    = Factory::getApplication()->getIdentity();
        $result	    = new \Joomla\Registry\Registry();

        $path       = JPATH_ADMINISTRATOR . '/components/com_tz_portfolio/access.xml';

        if($addon  = AddonHelper::getPluginById($id)){
            $_path   = COM_TZ_PORTFOLIO_ADDON_PATH.'/'.$addon -> type.'/'. $addon -> name.'/access.xml';
            if(file_exists($_path)){
                $path   = $_path;
            }
        }

        $assetName = $component;

        if ($section && $id)
        {
            $assetName = $component . '.' . $section . '.' . (int) $id;

            $tblAsset   = Table::getInstance('Asset', 'Table');
            if(!$tblAsset -> loadByName($assetName)){
                $assetName  = $component . '.' . $parent_section;
            }
        }elseif (empty($id))
        {
            $assetName = $component . '.' . $section;
        }

        $actions = Access::getActionsFromFile($path, "/access/section[@name='addon']/");

        foreach ($actions as $action)
        {
            $result->set($action->name, $user->authorise($action->name, $assetName));
        }

        return $result;
    }

    public static function getUrlFromServer($xmlTag = 'addonurl', $json = true) : string
    {
        if(!$xmlTag){
            return false;
        }

        $url    = false;

        // Get update data
        $xml        = TZ_PortfolioHelper::getXMLManifest();
        if($updateServer = $xml -> updateservers){
            if(isset($updateServer -> server) && $updateServer -> server){

                foreach ($updateServer -> server as $server){
                    if($responseUpdate = TZ_PortfolioHelper::getDataFromServer((string) $server)){
                        $xmlUpdate  = simplexml_load_string( $responseUpdate -> body);

                        if($update = $xmlUpdate -> xpath('update['.((int) $server['pirority']).']')) {
                            $update = $update[0];
                            if(isset($update -> listupdate)) {
                                $listUpdate = $update -> listupdate;
                                if(isset($listUpdate -> {$xmlTag}) && $listUpdate -> {$xmlTag}){
                                    $url    = (string) $listUpdate -> {$xmlTag};
                                }
                            }
                        }
                        break;
                    }
                }
            }
        }
        if ($url && !$json) {
            $url = preg_replace('/\?format=json/', '', $url);
        }
        return $url;
    }

    public static function getAddonServerData($name, $type, $data = null) : object|false
    {
        if(!$data){
            $url        = self::getUrlFromServer();
            $response   = TZ_PortfolioHelper::getDataFromServer($url);
            $data       = \json_decode($response -> body);
        }
        foreach ($data->items as $item){
            $tmp = explode('-', $item -> produce_code);
            if (is_array($tmp) && count($tmp) == 2) {
                list($element, $folder) = $tmp;
                if($element == $name && $folder == $type){
                    return $item;
                }
            }
        }
        return false;
    }
}