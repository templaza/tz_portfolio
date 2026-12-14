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

namespace TemPlaza\Component\TZ_Portfolio\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Http\HttpFactory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\CurrentUserInterface;
use Joomla\Filesystem\Path;
use Joomla\Input\Input;
use Joomla\Utilities\ArrayHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnModel;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;

class Addon_dataController extends FormController
{
    public $addon_id = null;
    public $addon_view = null;
    public function __construct($config = [], ?MVCFactoryInterface $factory = null, ?CMSWebApplicationInterface $app = null, ?Input $input = null, ?FormFactoryInterface $formFactory = null)
    {
        parent::__construct($config, $factory, $app, $input, $formFactory);
        $this->addon_id = $this->input->getInt('addon_id');
        $this->addon_view = $this->input->getCmd('addon_return');
    }

    public function add(): bool
    {
        $context = "$this->option.edit.$this->context";

        // Access check.
        if (!$this->allowAdd()) {
            // Set the internal error and also the redirect error.
            $this->setMessage(Text::_('JLIB_APPLICATION_ERROR_CREATE_RECORD_NOT_PERMITTED'), 'error');

            $this->setRedirect(
                Route::_(
                    'index.php?option=' . $this->option . '&view=' . $this->view_list
                    . $this->getRedirectToListAppend(),
                    false
                )
            );

            return false;
        }

        // Clear the record edit information from the session.
        $this->app->setUserState($context . '.data', null);

        $addonID = $this->input->getCmd('addon_id');
        $addonView = $this->input->getCmd('addon_view');

        // Redirect to the edit screen.
        $this->setRedirect(
            Route::_(
                'index.php?option=' . $this->option . '&view=addon_datas&addon_id=' . $addonID . '&addon_view=' . $addonView
                . $this->getRedirectToItemAppend(),
                false
            )
        );

        return true;
    }

    public function save($key = null, $urlVar = null) {
        $this->checkToken();
        $model   = $this->getModel();
        $data = $input   = $this->input->post->get('jform', [], 'array');
        $addon = AddonHelper::getPluginById($this->addon_id);

        if (!$addon) {
            throw new \Exception(Text::_('JLIB_APPLICATION_ERROR_RECORD'), 404);
        }

        $item = array();
        $item['id'] = (int) ($data['id'] ?? 0);
        unset($data['id']);
        $item['extension_id'] = $this->addon_id;
        if (empty($data['element']) || !is_string($data['element'])) {
            $data['element'] = $addon->name;
        }
        $item['element'] = preg_replace('/[^a-z0-9_]/i', '', $data['element']);
        unset($data['element']);

        // A record can only be changed through the add-on it belongs to
        if ($item['id'] && !$this->ownsRecord($item['id'])) {
            throw new \Exception(Text::_('JLIB_APPLICATION_ERROR_EDIT_NOT_PERMITTED'), 403);
        }

        $item['value'] = json_encode($data);

        $addOnModel = $this->getAddOnModel($item['element'], $addon->type, $addon->name);

        // The add-on can check and shape the record before it is stored (the stored record is still
        // the old one here): prepareSaveData() returns the row to store, or false with an error.
        if ($addOnModel && method_exists($addOnModel, 'prepareSaveData')) {
            $item = $addOnModel->prepareSaveData($item, $data);

            if ($item === false) {
                return $this->saveFailed($addOnModel->getError(), (int) ($input['id'] ?? 0));
            }
        }

        $table = $model->save($item);

        if ($table === false) {
            return $this->saveFailed($model->getError(), $item['id']);
        }

        if ($addOnModel) {
            $input['id'] = $table->id;
            $addOnModel->save($input);
        }

        $url = 'index.php?option=' . $this->option . '&view=' . $this->view_list
            . '&addon_id=' . $this->addon_id ;
        if (!empty($this->addon_view)) {
            $url .= '&addon_view=' . $this->addon_view;
        }
        // Check if there is a return value
        $return = $this->input->get('return', null, 'base64');

        if (!\is_null($return) && Uri::isInternal(base64_decode($return))) {
            $url = base64_decode($return);
        }

        // Redirect to the list screen.
        $this->setRedirect(Route::_($url, false));

        return true;
    }

    /**
     * Whether a record belongs to the add-on of the request.
     *
     * @param   integer  $id  The id of the record
     *
     * @return  boolean
     */
    protected function ownsRecord($id)
    {
        $table = $this->getModel()->getTable();

        return $table->load((int) $id) && (int) $table->extension_id === (int) $this->addon_id;
    }

    /**
     * Goes back to the edit form with the error of a failed save.
     *
     * @param   mixed    $error  The error message
     * @param   integer  $id     The id of the record
     *
     * @return  boolean  Always false
     */
    protected function saveFailed($error, $id)
    {
        $this->setMessage($error ? (string) $error : Text::_('JLIB_APPLICATION_ERROR_SAVE_FAILED'), 'error');

        $url = 'index.php?option=' . $this->option . '&view=' . $this->view_list
            . '&addon_id=' . (int) $this->addon_id . '&addon_view=' . $this->input->getCmd('addon_view')
            . '&layout=edit&id=' . (int) $id;
        if (!empty($this->addon_view)) {
            $url .= '&return=' . $this->addon_view;
        }

        $this->setRedirect(Route::_($url, false));

        return false;
    }

    protected function getAddOnModel($element, $type, $name)
    {
        $app = Factory::getApplication();
        $prefix = empty($prefix) ? ($app->isClient('administrator') ? 'Administrator' : 'Site') : $prefix;

        $modelClass = '\\TemPlaza\\Component\\TZ_Portfolio\\AddOn\\' . ucfirst($type) . '\\' . ucfirst($name) . '\\'.$prefix.'\\Model\\' . ucfirst($element) . 'Model';

        if (!class_exists($modelClass)) {
            return false;
        }

        $model = new $modelClass();

        if ($model === null) {
            return false;
        }

        if ($model instanceof CurrentUserInterface && $this->app->getIdentity()) {
            $model->setCurrentUser($this->app->getIdentity());
        }

        return $model;
    }

    public function cancel($key = null)
    {
        $this->checkToken();

        $url = 'index.php?option=' . $this->option . '&view=' . $this->view_list
            . '&addon_id=' . $this->addon_id ;
        if (!empty($this->addon_view)) {
            $url .= '&addon_view=' . $this->addon_view;
        }
        // Check if there is a return value
        $return = $this->input->get('return', null, 'base64');

        if (!\is_null($return) && Uri::isInternal(base64_decode($return))) {
            $url = base64_decode($return);
        }

        // Redirect to the list screen.
        $this->setRedirect(Route::_($url, false));
    }

    public function delete()
    {
        $this->checkToken();

        $cid = $this->input->get('cid', array(), 'array');
        $model = $this->getModel();
        $addon = AddonHelper::getPluginById($this->addon_id);
        $remove = array();

        foreach ($cid as $id) {
            $table = $model->getTable();

            // Only the records of the add-on of the request
            if (!$addon || !$table->load((int) $id) || (int) $table->extension_id !== (int) $this->addon_id) {
                continue;
            }

            // The add-on can clean up what belongs to the record (files for example) before it is removed
            $addOnModel = $this->getAddOnModel(preg_replace('/[^a-z0-9_]/i', '', (string) $table->element), $addon->type, $addon->name);

            if ($addOnModel && method_exists($addOnModel, 'beforeDeleteData')) {
                $addOnModel->beforeDeleteData($table);
            }

            $remove[] = (int) $id;
        }

        $model->remove($remove);
        $url = 'index.php?option=' . $this->option . '&view=' . $this->view_list
            . '&addon_id=' . $this->addon_id ;
        if (!empty($this->addon_view)) {
            $url .= '&addon_view=' . $this->addon_view;
        }
        // Check if there is a return value
        $return = $this->input->get('return', null, 'base64');

        if (!\is_null($return) && Uri::isInternal(base64_decode($return))) {
            $url = base64_decode($return);
        }

        // Redirect to the list screen.
        $this->setRedirect(Route::_($url, false));
    }
}