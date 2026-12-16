<?php
/*------------------------------------------------------------------------

# TZ Portfolio Plus Extension

# ------------------------------------------------------------------------

# author    DuongTVTemPlaza

# copyright Copyright (C) 2015 templaza.com. All Rights Reserved.

# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Websites: http://templaza.com

# Technical Support:  Forum - http://templaza.com/Forum

-------------------------------------------------------------------------*/

//no direct access
defined('_JEXEC') or die();

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;

$params = &$this -> params;
?>
<ul class="tp-pills">
    <?php if($letters = $params -> get('tz_letters','a,b,c,d,e,f,g,h,i,j,k,l,m,n,o,p,q,r,s,t,u,v,w,x,y,z')):
        $letters        = explode(',',$letters);
        $availLetter    = $this -> availLetter;
        ?>
        <?php foreach($letters as $i => &$letter):?>
        <?php
        $letter         = trim($letter);
        $linkClass      = null;
        $activeClass    = null;
        if($availLetter[$i] != true){
            $linkClass  = ' tp-disabled';
        }else{
            $linkClass  = '';
        }
        if($this -> char == $letter){
            $activeClass    = ' class="tp-active"';
        }

        $url    = '#';
        $pressed    = '';
        if($this -> char == $letter){
            // Clicking the active letter again removes the letter filter.
            $url        = Route::_(RouteHelper::getLetterRoute('portfolio', ''));
            $pressed    = ' aria-pressed="true" title="'
                .htmlspecialchars(Text::_('COM_TZ_PORTFOLIO_LETTER_CLEAR'), ENT_QUOTES, 'UTF-8').'"';
        }elseif($availLetter[$i] != false){
            $url    = Route::_(RouteHelper::getLetterRoute('portfolio',$letter));
        }
        ?>
        <li<?php echo $activeClass;?>>
            <a href="<?php echo $url; ?>" class="<?php echo $linkClass;?>"<?php echo $pressed;?>>
                <?php echo mb_strtoupper(trim($letter));?>
            </a>
        </li>
    <?php endforeach;?>
    <?php endif;?>
</ul>