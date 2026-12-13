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


namespace TemPlaza\Component\TZ_Portfolio\AddOn\User\Profile\Site\Model;

// No direct access.
defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\AddOn\User\Profile\Helper\ProfileHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnItemModel;

class PortfolioModel extends AddOnItemModel {

    protected $authorId;

    public function __construct($config = [], $factory = null)
    {
        parent::__construct($config, $factory);

        if(isset($config['authorId'])){
            $this -> authorId   = (int) $config['authorId'];
        }
    }

    /**
     * Get the information of the article's author (or of the given user).
     */
    public function getAuthorAbout($authorId = null){
        $authorId   = $authorId ?: $this -> authorId;

        if(!$authorId && $this -> article){
            $authorId   = !empty($this -> article -> author_id) ? $this -> article -> author_id
                : ($this -> article -> created_by ?? 0);
        }

        return ProfileHelper::getAuthorAbout((int) $authorId);
    }
}
