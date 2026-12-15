<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    DuongTVTemPlaza

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Quote\Site\View\Portfolio;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

/**
 * Shows the quote of an article.
 */
class HtmlView extends BaseHtmlView
{
    protected $item     = null;
    protected $params   = null;
    protected $quote    = null;

    public function display($tpl = null){
        $model  = $this -> getModel();

        $this -> params = $model -> getState('params');
        $this -> item   = $model -> getItem();

        if($this -> item && isset($this -> item -> media -> quote)){
            $this -> quote  = $this -> item -> media -> quote;

            $wa = Factory::getApplication() -> getDocument() -> getWebAssetManager();
            if(!$wa -> assetExists('style', 'tzportfolio.mediatype.quote')){
                $wa -> registerStyle('tzportfolio.mediatype.quote', TZ_PortfolioUri::root()
                    . '/add-ons/mediatype/quote/css/quote.css', array('version' => 'auto'));
            }
            $wa -> useStyle('tzportfolio.mediatype.quote');
        }

        parent::display($tpl);
    }
}
