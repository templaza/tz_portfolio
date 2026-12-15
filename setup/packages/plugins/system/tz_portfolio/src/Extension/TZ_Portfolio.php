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

namespace TemPlaza\Component\TZ_Portfolio\Plugin\System\TZ_Portfolio\Extension;

// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Filesystem\Folder;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\DispatcherInterface;
use Joomla\Event\Priority;
use Joomla\Filesystem\Path;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;

class TZ_Portfolio extends CMSPlugin {

    /**
     * Constructor
     *
     * @param   DispatcherInterface  &$subject  The object to observe
     * @param   array                $config    An optional associative array of configuration settings.
     *                                          Recognized key values include 'name', 'group', 'params', 'language'
     *                                         (this list is not meant to be comprehensive).
     */
    public function __construct($subject, $config = array())
    {
        if (file_exists(JPATH_ADMINISTRATOR.'/components/com_tz_portfolio/includes/defines.php')) {
            require_once JPATH_ADMINISTRATOR.'/components/com_tz_portfolio/includes/defines.php';
        }
        parent::__construct($subject,$config);

        // After every other onAfterRoute, so after TZ Portfolio+ has loaded its add-ons
        if ($subject instanceof DispatcherInterface) {
            $subject -> addListener('onAfterRoute', array($this, 'detachPlusAddons'), Priority::MIN);
        }
    }

    /**
     * On TZ Portfolio pages, stop the add-ons of TZ Portfolio+ from answering the events of TZ Portfolio.
     *
     * While TZ Portfolio+ is installed (e.g. after a migration), its system plugin loads its add-ons on every
     * page. They listen to the same events (onContentDisplayMediaType...), so each item showed its image,
     * vote... twice: once from the TZ Portfolio add-on and once from the TZ Portfolio+ add-on.
     */
    public function detachPlusAddons()
    {
        $app    = Factory::getApplication();

        if (!class_exists('TZ_Portfolio_PlusPlugin', false) || !$app -> isClient('site')
            || $app -> input -> getCmd('option') !== 'com_tz_portfolio') {
            return;
        }

        $dispatcher = $this -> getDispatcher();

        foreach ($dispatcher -> getListeners() as $event => $listeners) {
            // Being dispatched now, and the add-ons of TZ Portfolio+ do not use it
            if ($event === 'onAfterRoute') {
                continue;
            }

            foreach ($listeners as $listener) {
                $owner  = null;

                if ($listener instanceof \Closure) {
                    $owner  = (new \ReflectionFunction($listener)) -> getClosureThis();
                } elseif (is_array($listener) && isset($listener[0]) && is_object($listener[0])) {
                    $owner  = $listener[0];
                }

                if ($owner instanceof \TZ_Portfolio_PlusPlugin) {
                    $dispatcher -> removeListener($event, $listener);
                }
            }
        }
    }

    public function onAfterRoute(){
        $app    = Factory::getApplication();
        $option = $app -> input -> get('option');
        $task   = $app -> input -> get('task');
        if(class_exists('TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper')
            && $this -> _tppAllowImport()) {
            if(file_exists(COM_TZ_PORTFOLIO_ADDON_PATH)){
                $plgGroups  = Folder::folders(COM_TZ_PORTFOLIO_ADDON_PATH);
                if(count($plgGroups)){

                    foreach($plgGroups as $group){
                        if($group != 'extrafields') {
                            if($app ->isClient('administrator')  || ($app ->isClient('site')
                                    && ($group != 'user' ||($group == 'user'
                                            && $option == 'com_users' && $task != 'user.login'
                                            && $task != 'user.logout')))) {
                                AddonHelper::importPlugin($group);
                            }
                        }
                    }
                }
            }
        }

    }

    public function onContentPrepareForm($form, $data){
        if(version_compare(JVERSION, '3.10', '<')) {
            $form_name = $form->getName();
            list($options, $view) = explode('.', $form_name);
            $is_my_module  = false;
            if($form_name == 'com_modules.module'){
                $module     	= (!empty($data) && isset($data -> module) && !empty($data -> module))?$data -> module:false;
                $is_my_module  	= ($module && preg_match('/^mod_tz_portfolio/i', $module))?true:$is_my_module;
            }

            if ($options == 'com_tz_portfolio' || $is_my_module) {
                $fieldsets   = $form -> getFieldsets();
                if($fieldsets && count($fieldsets)){
                    foreach($fieldsets as $fsname => $fieldset){
                        $fields = $form -> getFieldset($fsname);
                        if($fields && count($fields)){
                            foreach($fields as &$field){
                                $f_type = strtolower($field -> __get('type'));
                                if($f_type != 'radio'){
                                    continue;
                                }
                                if($field -> __get('layout') == 'joomla.form.field.radio.switcher') {
                                    $form->setFieldAttribute($field->__get('fieldname'), 'layout', '', $field->__get('group'));
                                }

                            }
                        }
                    }
                }
            }
        }
    }

    protected function _tppAllowImport(){

        $app    = Factory::getApplication();
        $option = $app -> input -> get('option');
        $task   = $app -> input -> get('task');
        $view   = $app -> input -> get('view');

        if($app -> isClient('administrator')){
            $optionAllows   = array(
                'com_config',
                'com_login',
                'com_checkin',
                'com_cache',
                'com_admin',
                'com_installer',
                'com_plugins'
            );
            if(!$option || ($option && in_array($option, $optionAllows))){
                return false;
            }
            elseif($option == 'com_menus' && ($view == 'menus' || $view == 'items')){
                return false;
            }
            elseif($option == 'com_users' && (!in_array($view, array('user')) && !$task)){
                return false;
            }
        }

        return true;
    }
}
?>