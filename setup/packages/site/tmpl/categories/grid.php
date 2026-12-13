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


// no direct access
defined('_JEXEC') or die;

/*
 * Backward compatibility: menu items created with the old "List All Categories - Grid" layout.
 * The categories view now has one layout with a "Layout" option (List / Grid).
 */
$this -> params -> set('categories_layout', 'grid');
$this -> setLayout('default');

echo $this -> loadTemplate();
