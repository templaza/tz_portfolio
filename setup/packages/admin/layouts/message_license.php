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

// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use TemPlaza\Component\TZ_Portfolio\Administrator\Helper\TZ_PortfolioHelper;

if(COM_TZ_PORTFOLIO_EDITION == 'free'){

    $xml    = TZ_PortfolioHelper::getXMLManifest();
    $doc    = Factory::getApplication() -> getDocument();
    $wa     = $doc -> getWebAssetManager();

    $wa -> addInlineScript('(function($, Joomla){
            $(document).ready(function(){
                $(".tpp-upgrade-pro [data-tp-license-active]").on("click", function(){

                    var $button     = $(this),
                        $loading    = $("[data-tp-license-loading]"),
                        failed      = function(message){
                            Joomla.renderMessages({"error": [message]});
                            $loading.addClass("hide");
                            $button.removeClass("hide");
                        };

                    $loading.removeClass("hide");
                    $button.addClass("hide");

                    $.ajax({
                        type: "POST",
                        url: "index.php?option=com_tz_portfolio",
                        data: {
                            "task": "license.activepro",
                            "'.Session::getFormToken().'": 1
                        }
                    }).done(function(result){
                        if (result.state === 200) {
                            window.location = "index.php?option=com_tz_portfolio";
                            return;
                        }
                        failed(result.message);
                    }).fail(function(){
                        failed('.json_encode(Text::_('COM_TZ_PORTFOLIO_SETUP_UNABLE_TO_VERIFY')).');
                    });
                });
            });
        })(jQuery, Joomla);');
?>

<div class="alert tp-widget tpp-upgrade-pro">
    <div class="content ps-0">
        <span class="fas fa-flag-checkered tpp-upgrade-pro__icon"></span>
        <div class="content__inner">
            <h4><?php echo Text::sprintf('COM_TZ_PORTFOLIO_IS_VERSION', Text::_('COM_TZ_PORTFOLIO_FREE')); ?></h4>
            <p><?php echo Text::sprintf('COM_TZ_PORTFOLIO_FREE_DESC', $xml -> pricingUrl, $xml -> tokenUrl);?></p>
        </div>

        <a href="javascript:" class="btn btn-danger btn-large" data-tp-license-active><?php echo Text::_('COM_TZ_PORTFOLIO_ACTIVE_NOW'); ?></a>
        <a href="javascript:void(0);" class="btn btn-danger btn-large loading hide disabled" data-tp-license-loading>
            <span><?php echo Text::_('COM_TZ_PORTFOLIO_SETUP_LOADING'); ?></span>
            <span class="progress progress-loading"></span>
        </a>
    </div>
</div>
<?php }
