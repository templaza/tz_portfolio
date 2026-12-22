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

namespace TemPlaza\Component\TZ_Portfolio\Site\View\Portfolio;

// No direct access.
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

defined('_JEXEC') or die;

/**
 * Json Portfolio View class for the TZ Portfolio component.
 */
class JsonView extends HtmlView {

    public function display($tpl = null)
    {
//        $this -> items  = $this -> get('Items');
//        $this -> params  = $this -> get('Items');
//        $state          = $this -> get('State');
//        $this -> state  = $state;
//        $this -> params = $state -> get('params');

        parent::display($tpl);

        $html   = $this -> loadTemplate($this -> getLayout());

        echo json_encode(array('html' => $html));
    }
}