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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Quote\Extension;

use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;

defined('_JEXEC') or die;

/**
 * Field Image Add-On
 */
class Quote extends AddOn
{
    protected $autoloadLanguage = true;
    protected $special          = true;

    public function onContentDisplayMediaType($context, &$article, $params, $page = 0, $layout = null){
        if(isset($article) && $article){
            if($media = $article -> media){
                if(isset($media -> quote)){
                    $this -> setVariable('quote', $media -> quote);
                }
            }
            $this -> setVariable('item', $article);
            return parent::onContentDisplayMediaType($context, $article, $params, $page, $layout);
        }
    }
}