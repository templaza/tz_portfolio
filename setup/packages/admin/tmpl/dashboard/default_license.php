<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# author    Sonny

# copyright Copyright (C) 2024 tzportfolio.com. All Rights Reserved.

# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://tzportfolio.com

# Family Website: http://templaza.com

# Technical Support:  Forum - http://templaza.com/Forum

-------------------------------------------------------------------------*/


// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Session\Session;
use TemPlaza\Component\TZ_Portfolio\Administrator\Helper\TZ_PortfolioHelper;

$doc    = Factory::getApplication() -> getDocument();
$params = ComponentHelper::getParams('com_tz_portfolio');
$wa     = $doc -> getWebAssetManager();

$wa -> addInlineScript('
    (function($, Joomla){
       $(document).ready(function(){
           $(".tp-license [data-tp-license-delete]").on("click", function(){
               if(confirm("'.htmlspecialchars(Text::_('COM_TZ_PORTFOLIO_DELETE_LICENSE_CONFIRM')).'")) {
                   $.ajax({
                       type: "POST",
                       url: "index.php?option=com_tz_portfolio",
                       data: {
                           "task": "license.deletelicense",
                           "'.Session::getFormToken().'": 1
                       }
                   }).done(function (result) {
                       $("[data-tp-license-loading]").addClass("hide");

                       if (result.state == 400) {
                           Joomla.renderMessages({"error": [result.message]});
                           return false;
                       }

                       if (result.state == 200) {
                           window.location = "index.php?option=com_tz_portfolio";
                       }
                   });
               }
           });
       });
    })(jQuery, Joomla);');
?>
<?php if($license = $this -> license){ ?>
<section class="tpd-card tp-license tp-pro">
    <header class="tpd-card__header">
        <h3 class="tpd-card__title"><?php echo Text::_('COM_TZ_PORTFOLIO_LICENSE_INFO'); ?></h3>
        <span class="tpd-badge tpd-badge--success"><?php echo Text::_('COM_TZ_PORTFOLIO_PRO'); ?></span>
    </header>
    <dl class="tpd-license">
        <?php if(!empty($license -> title)){ ?>
        <div>
            <dt><?php echo Text::_('JGLOBAL_TITLE'); ?></dt>
            <dd><?php echo htmlspecialchars((string) $license -> title, ENT_COMPAT, 'UTF-8'); ?></dd>
        </div>
        <?php } ?>
        <div>
            <dt><?php echo Text::_('COM_TZ_PORTFOLIO_LICENSE'); ?></dt>
            <dd><?php echo htmlspecialchars((string) $license -> reference, ENT_COMPAT, 'UTF-8'); ?></dd>
        </div>
        <div>
            <dt><?php echo Text::_('COM_TZ_PORTFOLIO_DATE_EXPIRY'); ?></dt>
            <dd><?php echo htmlspecialchars((string) ($license -> expire ?: Text::_('COM_TZ_PORTFOLIO_LICENSE_NO_END')), ENT_COMPAT, 'UTF-8'); ?><?php
                if($license -> isExpired){
                    ?> <span class="tpd-badge tpd-badge--danger"><?php echo Text::_('COM_TZ_PORTFOLIO_EXPIRED'); ?></span><?php
                } ?></dd>
        </div>
        <?php if(!empty($license -> support_expire)){ ?>
        <div>
            <dt><?php echo Text::_('COM_TZ_PORTFOLIO_SUPPORT_VALID'); ?></dt>
            <dd><?php echo htmlspecialchars((string) $license -> support_expire, ENT_COMPAT, 'UTF-8'); ?><?php
                if($license -> isSupportExpired){
                    ?> <span class="tpd-badge tpd-badge--danger"><?php echo Text::_('COM_TZ_PORTFOLIO_EXPIRED'); ?></span><?php
                } ?></dd>
        </div>
        <?php } ?>
    </dl>
    <div class="tpd-card__footer">
        <button type="button" class="btn btn-outline-danger btn-sm" data-tp-license-delete><span class="fa-solid fa-trash" aria-hidden="true"></span> <?php
            echo Text::_('JACTION_DELETE'); ?></button>
    </div>
</section>
<?php } ?>
