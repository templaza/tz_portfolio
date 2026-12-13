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

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

$params = $this -> params;
$author = $this -> authorAbout;
$prefix = 'cat_'; // Options of the portfolio view

if($author && $params -> get('show_'.$prefix.'about_author', 1)){
    $initials   = '';
    foreach (preg_split('/\s+/u', trim($author -> name)) as $word){
        if($word !== ''){
            $initials   .= mb_substr($word, 0, 1);
        }
    }
    $initials   = mb_strtoupper(mb_substr($initials, 0, 2));

    $avatar = '';
    if($author -> avatar){
        $avatar = HTMLHelper::_('cleanImageURL', $author -> avatar) -> url;
        if(!preg_match('#^(https?:)?//#i', $avatar)){
            $avatar = Uri::root() . ltrim($avatar, '/');
        }
    }

    $showEmail  = $params -> get('show_'.$prefix.'email_user', 1) && $author -> email;
    $showGender = $params -> get('show_'.$prefix.'gender_user', 1) && $author -> gender;
    $showUrl    = $params -> get('show_'.$prefix.'url_user', 1) && !empty($author -> url);

    $socials    = [];
    if($params -> get('show_'.$prefix.'social_link_user', 1)){
        foreach (['twitter', 'facebook', 'instagram', 'googleplus'] as $network){
            if(!empty($author -> $network)){
                $socials[$network]  = $author -> $network;
            }
        }
    }
    ?>
    <div class="tpp-author-about">
        <div class="media">
            <div class="avatar<?php echo $avatar ? '' : ' tpp-avatar__bg-' . (($author -> id % 5) + 1); ?>">
                <?php if($avatar){ ?>
                    <img src="<?php echo $this -> escape($avatar); ?>" alt="<?php echo $this -> escape($author -> name); ?>" loading="lazy"/>
                <?php }else{ ?>
                    <span class="symbol" aria-hidden="true"><?php echo $this -> escape($initials); ?></span>
                <?php } ?>
            </div>
            <div class="media-body">
                <h2 class="h3 title"><?php echo $this -> escape($author -> name); ?></h2>

                <?php if($showEmail || $showGender || $showUrl){ ?>
                    <ul class="list-inline muted text-muted small">
                        <?php if($showEmail){ ?>
                            <li class="list-inline-item email"><?php echo Text::_('COM_TZ_PORTFOLIO_EMAIL'); ?>
                                <?php echo HTMLHelper::_('email.cloak', $author -> email); ?></li>
                        <?php } ?>
                        <?php if($showGender){ ?>
                            <li class="list-inline-item"><?php echo Text::_('COM_TZ_PORTFOLIO_GENDER'); ?>
                                <?php echo Text::_($author -> gender == 'm' ? 'COM_TZ_PORTFOLIO_MALE' : 'COM_TZ_PORTFOLIO_FEMALE'); ?></li>
                        <?php } ?>
                        <?php if($showUrl){ ?>
                            <li class="list-inline-item"><?php echo Text::_('COM_TZ_PORTFOLIO_WEBSITE'); ?>
                                <a href="<?php echo $this -> escape($author -> url); ?>" target="_blank" rel="noopener"><?php
                                    echo $this -> escape($author -> url); ?></a>
                            </li>
                        <?php } ?>
                    </ul>
                <?php } ?>

                <?php if(count($socials)){ ?>
                    <ul class="list-inline social small">
                        <?php foreach ($socials as $network => $link){ ?>
                            <li class="list-inline-item">
                                <a href="<?php echo $this -> escape($link); ?>" target="_blank" rel="noopener"><?php
                                    echo Text::_('PLG_USER_PROFILE_' . strtoupper($network)); ?></a>
                            </li>
                        <?php } ?>
                    </ul>
                <?php } ?>
            </div>
        </div>
        <?php if($params -> get('show_'.$prefix.'description_user', 1) && !empty($author -> description)){ ?>
            <div class="description">
                <?php echo HTMLHelper::_('content.prepare', $author -> description); ?>
            </div>
        <?php } ?>
    </div>
    <?php
}
