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

    public function verify()
    {
        if (($denied = $this -> denied()) !== null) {
            return $this -> output($denied);
        }

        $params = ComponentHelper::getParams('com_tz_portfolio');

        $key    = $params -> get('token_key');
        $result = new \stdClass();

        if (!$key) {
            $result -> type     = 'warning';
            $result -> state    = 400;
            $result -> message  = Text::_('COM_TZ_PORTFOLIO_INVALID_TOKEN_KEY');
            return $this->output($result);
        }

        // Verify the key
        $response   = $this -> verifyLicense($key);
        if ($response === false) {
            $result->state = 400;
            $result->message = Text::_('COM_TZ_PORTFOLIO_SETUP_UNABLE_TO_VERIFY');
            return $this->output($result);
        } else {
            $response->state = 200;
            $response->licenses = [$response->data];
        }

        if ($response->success == false) {
            return $this->output($response);
        }
        $response -> type   = 'message';
        ob_start();
        ?>
        <select name="license" data-source-license>
            <?php foreach ($response->licenses as $license) { ?>
                <option value="<?php echo htmlspecialchars((string) $license->lic, ENT_QUOTES, 'UTF-8');?>"><?php echo htmlspecialchars((string) $license->lic, ENT_QUOTES, 'UTF-8'); ?></option>
            <?php } ?>
        </select>
        <?php
        $output = ob_get_contents();
        ob_end_clean();

        $response->html = $output;
        return $this->output($response);
    }

    public function activePro(){
        if (($denied = $this -> denied()) !== null) {
            return $this -> output($denied);
        }

        $uri        = Uri::getInstance();
        $license    = $this -> input -> get('license');
        $lang       = Factory::getApplication('administrator') -> getLanguage();

        $response = HttpFactory::getHttp()->post(COM_TZ_PORTFOLIO_ACTIVE_LICENSE,
            array(
                'license'   => $license,
                'language'  => ($lang -> getTag()),
                'domain'    => ($uri -> getHost()),
                'produce'   => 'tz-portfolio-plus'
            )
        );

        if (!$response) {
            return false;
        }

        $_result    = new \stdClass();
        $result     = json_decode($response -> body);
        if($result){
            if($result -> state == 200 && $result -> license){

                $lic    = $result -> license;
                $data   = '<?php die("Access Denied"); ?>#x#' . serialize($lic);

                $licPath    = COM_TZ_PORTFOLIO_ADMIN_PATH.'/includes/license.php';

                if(file_exists($licPath)){
                    File::delete($licPath);
                }

                File::write($licPath, $data);

                $_result -> state   = 200;
                $_result -> success   = true;
                $_result -> message = Text::_('COM_TZ_PORTFOLIO_SETUP_ACTIVE_PRO_VERSION_SUCCESS');
                $_result -> license = $license;

                $app    = Factory::getApplication();
                $app -> enqueueMessage(Text::_('COM_TZ_PORTFOLIO_SETUP_ACTIVE_PRO_VERSION_SUCCESS'));
                $app->getSession()->set('application.queue', $app->getMessageQueue());

                return $this -> output($_result);
            }else{
                $_result -> state   = 400;
                $_result -> success = false;
                $_result -> message = $result -> message;

                return $this -> output($_result);
            }
        }

        return false;
    }

    /**
     * The license tasks change the license of the site: they need a valid form token,
     * sent by POST, and the right to configure the component.
     *
     * @return  \stdClass|null  The answer for a refused request, null when the request is allowed
     */
    protected function denied()
    {
        $result = new \stdClass();
        $result -> state    = 400;
        $result -> success  = false;
        $result -> type     = 'error';

        if (!Session::checkToken('post')) {
            $result -> message  = Text::_('JINVALID_TOKEN_NOTICE');
            return $result;
        }

        if (!Factory::getApplication() -> getIdentity() -> authorise('core.admin', 'com_tz_portfolio')) {
            $result -> message  = Text::_('JERROR_ALERTNOAUTHOR');
            return $result;
        }

        return null;
    }

    public function verifyLicense($key){
        $post       = array('key' => $key, 'produce' => 'tz_portfolio', 'domain' => Uri::getInstance(Uri::root())->getHost());
        try{
            if($response = HttpFactory::getHttp() -> post(COM_TZ_PORTFOLIO_VERIFY_LICENSE, $post)){
                if($response -> code == 200) {
                    return json_decode($response->body);
                }
            }
        }catch (\Exception $exception){
            Log::add($exception->getMessage(), Log::WARNING, 'jerror');
        }

        return false;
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
