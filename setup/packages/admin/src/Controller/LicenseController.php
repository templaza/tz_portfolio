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

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\Filesystem\File;
use Joomla\CMS\Http\HttpFactory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use TemPlaza\Component\TZ_Portfolio\Administrator\Helper\AddonsHelper;

class LicenseController extends BaseController
{

    /**
     * Asks tzportfolio.com for the license of the token key and keeps it on this site.
     */
    public function activePro()
    {
        if (($denied = $this -> denied()) !== null) {
            return $this -> output($denied);
        }

        $key    = trim((string) ComponentHelper::getParams('com_tz_portfolio') -> get('token_key'));

        if ($key === '') {
            return $this -> output($this -> error(Text::_('COM_TZ_PORTFOLIO_INVALID_TOKEN_KEY')));
        }

        $domain     = Uri::getInstance(Uri::root()) -> getHost();
        $response   = $this -> requestLicense($key, $domain);

        if (empty($response -> success) || empty($response -> data -> lic)) {
            return $this -> output($this -> error($this -> explain($response, $domain)));
        }

        $data   = '<?php die("Access Denied"); ?>#x#' . serialize($this -> prepareLicense($response -> data));

        try {
            $saved  = File::write(COM_TZ_PORTFOLIO_ADMIN_PATH . '/includes/license.php', $data);
        } catch (\Exception $exception) {
            Log::add($exception -> getMessage(), Log::WARNING, 'jerror');
            $saved  = false;
        }

        if (!$saved) {
            return $this -> output($this -> error(Text::_('COM_TZ_PORTFOLIO_LICENSE_NOT_SAVED')));
        }

        $result = new \stdClass();
        $result -> state    = 200;
        $result -> success  = true;
        $result -> message  = Text::_('COM_TZ_PORTFOLIO_SETUP_ACTIVE_PRO_VERSION_SUCCESS');

        $app    = Factory::getApplication();
        $app -> enqueueMessage($result -> message);
        $app -> getSession() -> set('application.queue', $app -> getMessageQueue());

        return $this -> output($result);
    }

    /**
     * @return  \stdClass|null  The answer of tzportfolio.com with its HTTP code, null when there is none
     */
    protected function requestLicense($key, $domain)
    {
        try {
            $response   = HttpFactory::getHttp() -> post(COM_TZ_PORTFOLIO_ACTIVE_LICENSE,
                array('key' => $key, 'domain' => $domain, 'produce' => 'tz_portfolio'), array(), 30);
            $answer     = json_decode((string) $response -> getBody());

            if ($answer instanceof \stdClass && isset($answer -> success)) {
                $answer -> code = (int) $response -> getStatusCode();

                return $answer;
            }

            Log::add('License: unexpected answer, HTTP ' . $response -> getStatusCode(), Log::WARNING, 'jerror');
        } catch (\Exception $exception) {
            Log::add($exception -> getMessage(), Log::WARNING, 'jerror');
        }

        return null;
    }

    /**
     * Says why the license was refused.
     */
    protected function explain($response, $domain)
    {
        switch ($response -> code ?? 0) {
            case 401:
                return Text::_('COM_TZ_PORTFOLIO_LICENSE_KEY_REFUSED');
            case 406:
                return Text::sprintf('COM_TZ_PORTFOLIO_LICENSE_DOMAIN_REFUSED', htmlspecialchars($domain, ENT_QUOTES, 'UTF-8'));
        }

        return Text::_('COM_TZ_PORTFOLIO_SETUP_UNABLE_TO_VERIFY');
    }

    /**
     * Turns the answer of tzportfolio.com into the license this site keeps.
     * An empty date never ends.
     *
     * @param   \stdClass  $data  The license, with the days of updates (to_date) and support (support_date)
     */
    protected function prepareLicense($data)
    {
        $end    = function ($days) use ($data) {
            return Factory::getDate((string) $data -> created_date) -> modify('+' . (int) $days . ' days') -> toSql();
        };

        $license    = new \stdClass();
        $license -> reference       = (string) $data -> lic;
        $license -> domain          = (string) ($data -> domain ?? '');
        $license -> expire          = '';
        $license -> support_expire  = '';

        // 2 is a license without an end
        if ((int) ($data -> limit_type ?? 1) !== 2) {
            $license -> expire  = !empty($data -> expired_date) ? (string) $data -> expired_date : $end($data -> to_date ?? 0);
        }

        if (!empty($data -> support_date)) {
            $license -> support_expire  = $end($data -> support_date);
        }

        return $license;
    }

    protected function error($message)
    {
        $result = new \stdClass();
        $result -> state    = 400;
        $result -> success  = false;
        $result -> type     = 'error';
        $result -> message  = $message;

        return $result;
    }

    /**
     * The license tasks change the license of the site: they need a valid form token,
     * sent by POST, and the right to configure the component.
     *
     * @return  \stdClass|null  The answer for a refused request, null when the request is allowed
     */
    protected function denied()
    {
        if (!Session::checkToken('post')) {
            return $this -> error(Text::_('JINVALID_TOKEN_NOTICE'));
        }

        if (!Factory::getApplication() -> getIdentity() -> authorise('core.admin', 'com_tz_portfolio')) {
            return $this -> error(Text::_('JERROR_ALERTNOAUTHOR'));
        }

        return null;
    }

    public function deleteLicense(){
        if (($denied = $this -> denied()) !== null) {
            return $this -> output($denied);
        }


        $result = new \stdClass();
        $file   = COM_TZ_PORTFOLIO_ADMIN_PATH.'/includes/license.php';

        if(file_exists($file)){
            File::delete($file);
        }

        $result -> state    = 200;
        $result -> success  = true;
        $result -> message  = Text::_('COM_TZ_PORTFOLIO_DELETED_LICENSE');

        $app    = Factory::getApplication();
        $app -> enqueueMessage(Text::_('COM_TZ_PORTFOLIO_DELETED_LICENSE'));
        $app->getSession()->set('application.queue', $app->getMessageQueue());

        return $this -> output($result);
    }

    public function output($data = array())
    {
        header('Content-type: text/x-json; UTF-8');

        if (empty($data)) {
            $data = $this->result;
        }

        echo json_encode($data);
        exit;
    }
}
