<?php

namespace TemPlaza\Component\TZ_Portfolio\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\Router\Route;

class LayoutsController extends AdminController {
    /**
     * Proxy for getModel.
     *
     * @param   string  $name    The model name. Optional.
     * @param   string  $prefix  The class prefix. Optional.
     * @param   array   $config  The array of possible config values. Optional.
     *
     * @return  \Joomla\CMS\MVC\Model\BaseDatabaseModel
     *
     * @since   1.6
     */
    public function setDefault() {
        // Check for request forgeries.
        $this->checkToken();

        // Changing the default layout is a state change: require the right.
        if (!Factory::getApplication()->getIdentity()->authorise('core.edit.state', 'com_tz_portfolio')) {
            $this->setRedirect(
                Route::_('index.php?option=' . $this->option . '&view=layouts', false),
                Text::_('JERROR_ALERTNOAUTHOR'),
                'error'
            );

            return;
        }

        $cid = $this->input->post->get('cid', array(), 'array');
        $model      = $this->getModel();
        $model->setDefault($cid);
        // Redirect back to the edit screen.
        $this->setRedirect(
            Route::_(
                'index.php?option=' . $this->option . '&view=layouts', false
            )
        );
    }
}