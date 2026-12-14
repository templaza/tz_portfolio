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

namespace TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper;
// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;

class ResponsiveBox{

    protected static $loaded = array();

    public static function generation($type, $name, $id, $value) {
        $type       = !empty($type)?$type:'margin';
        $document = Factory::getApplication() -> getDocument() -> getWebAssetManager();
        $document->useStyle('com_tz_portfolio.addon-admin.style');
        $document->useScript('com_tz_portfolio.addon-admin.script');
        // Add-on data is decoded into objects before it is bound to the form, so
        // normalize arrays/objects back to a JSON string; anything else is empty.
        if (is_array($value) || is_object($value)) {
            $value  = json_encode($value);
        }
        if (!is_string($value)) {
            $value  = '';
        }
        $val      = $value ? json_decode($value, true): null;
        if (empty($val) || !is_array($val)) {
            $val = json_decode('{"md": {"top": "", "right": "", "bottom": "", "left": ""}, "sm": {"top":"", "right":"", "bottom":"", "left":""}, "xs": {"top":"", "right":"", "bottom":"", "left":""}}', true);
        }
        $html   =   '<div class="tz'.preg_replace('/\s/','-',$type).'-container tzportfolio-box-responsive">';
        $html   .=  '<label class="clearfix d-block">';
        $html   .=  '<span class="tzportfolio-lock">';
        $html   .=  '<span class="md active"><i class="icon-locked"></i></span>';
        $html   .=  '<span class="sm"><i class="icon-locked"></i></span>';
        $html   .=  '<span class="xs"><i class="icon-locked"></i></span>';
        $html   .=  '</span>';
        $html   .=  '<ul class="tzportfolio-device-tab">';
        $html   .=  '<li class="tzportfolio-device md active"><i class="icon-screen"></i></li>';
        $html   .=  '<li class="tzportfolio-device sm"><i class="icon-tablet"></i></li>';
        $html   .=  '<li class="tzportfolio-device xs"><i class="icon-mobile"></i></li>';
        $html   .=  '</ul>';
        $html   .=  '</label>';
        $html   .=  '<div class="clearfix tzportfolio-tabcontent-container">';
        $html   .=  '<div class="tzportfolio-box md row-fluid active">';
        $html   .=  '<div class="tzportfolio-box-item col-md-3 span3"><input type="text" class="pm-top form-control" placeholder="Top" value="'.htmlspecialchars((string) ($val['md']['top'] ?? ''), ENT_QUOTES, 'UTF-8').'" /></div>';
        $html   .=  '<div class="tzportfolio-box-item col-md-3 span3"><input type="text" class="pm-right form-control" placeholder="Right" value="'.htmlspecialchars((string) ($val['md']['right'] ?? ''), ENT_QUOTES, 'UTF-8').'" /></div>';
        $html   .=  '<div class="tzportfolio-box-item col-md-3 span3"><input type="text" class="pm-bottom form-control" placeholder="Bottom" value="'.htmlspecialchars((string) ($val['md']['bottom'] ?? ''), ENT_QUOTES, 'UTF-8').'" /></div>';
        $html   .=  '<div class="tzportfolio-box-item col-md-3 span3"><input type="text" class="pm-left form-control" placeholder="Left" value="'.htmlspecialchars((string) ($val['md']['left'] ?? ''), ENT_QUOTES, 'UTF-8').'" /></div>';
        $html   .=  '</div>';
        $html   .=  '<div class="tzportfolio-box sm row-fluid">';
        $html   .=  '<div class="tzportfolio-box-item col-md-3 span3"><input type="text" class="pm-top form-control" placeholder="Top" value="'.htmlspecialchars((string) ($val['sm']['top'] ?? ''), ENT_QUOTES, 'UTF-8').'" /></div>';
        $html   .=  '<div class="tzportfolio-box-item col-md-3 span3"><input type="text" class="pm-right form-control" placeholder="Right" value="'.htmlspecialchars((string) ($val['sm']['right'] ?? ''), ENT_QUOTES, 'UTF-8').'" /></div>';
        $html   .=  '<div class="tzportfolio-box-item col-md-3 span3"><input type="text" class="pm-bottom form-control" placeholder="Bottom" value="'.htmlspecialchars((string) ($val['sm']['bottom'] ?? ''), ENT_QUOTES, 'UTF-8').'" /></div>';
        $html   .=  '<div class="tzportfolio-box-item col-md-3 span3"><input type="text" class="pm-left form-control" placeholder="Left" value="'.htmlspecialchars((string) ($val['sm']['left'] ?? ''), ENT_QUOTES, 'UTF-8').'" /></div>';
        $html   .=  '</div>';
        $html   .=  '<div class="tzportfolio-box xs row-fluid">';
        $html   .=  '<div class="tzportfolio-box-item col-md-3 span3"><input type="text" class="pm-top form-control" placeholder="Top" value="'.htmlspecialchars((string) ($val['xs']['top'] ?? ''), ENT_QUOTES, 'UTF-8').'" /></div>';
        $html   .=  '<div class="tzportfolio-box-item col-md-3 span3"><input type="text" class="pm-right form-control" placeholder="Right" value="'.htmlspecialchars((string) ($val['xs']['right'] ?? ''), ENT_QUOTES, 'UTF-8').'" /></div>';
        $html   .=  '<div class="tzportfolio-box-item col-md-3 span3"><input type="text" class="pm-bottom form-control" placeholder="Bottom" value="'.htmlspecialchars((string) ($val['xs']['bottom'] ?? ''), ENT_QUOTES, 'UTF-8').'" /></div>';
        $html   .=  '<div class="tzportfolio-box-item col-md-3 span3"><input type="text" class="pm-left form-control" placeholder="Left" value="'.htmlspecialchars((string) ($val['xs']['left'] ?? ''), ENT_QUOTES, 'UTF-8').'" /></div>';
        $html   .=  '</div>';
        $html   .=  '</div>';
        $html   .= '<input type="hidden" name="'.$name.'" id="'.$id.'" class="pm-data" value="' . htmlspecialchars((string) $value, ENT_COMPAT, 'UTF-8') . '" />';
        $html   .=  '</div>';
        return $html;
    }
}