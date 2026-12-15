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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Quote\Administrator\Model;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnAdminModel;

class QuoteModel extends AddOnAdminModel
{
    // Saves the quote with the media of the article
    public function save($data)
    {
        $form   = Factory::getApplication() -> getInput() -> get('jform', array(), 'array');
        $quote  = isset($form['media'][$this -> getName()]) && is_array($form['media'][$this -> getName()])
            ? $form['media'][$this -> getName()] : array();

        // The author is plain text; the text goes through the text filters of the user's groups, like an article
        $this -> __save($data, array(
            'author'    => trim(strip_tags(is_scalar($quote['author'] ?? '') ? (string) $quote['author'] : '')),
            'text'      => ComponentHelper::filterText(is_scalar($quote['text'] ?? '') ? (string) $quote['text'] : ''),
        ));
    }
}
