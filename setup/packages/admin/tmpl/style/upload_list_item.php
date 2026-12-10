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

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Helper\AddonDatasHelper;

if($itemsServer = $this -> itemsServer){
    $loading    = '<span class="loading"><span class="fas fa-sync-alt text-update tp-spin"></span> '
        .Text::_('COM_TZ_PORTFOLIO_INSTALLING').'</span>';
    $installed  = '<span class="installed"><span class="fas fa-check"></span> '
        .Text::_('COM_TZ_PORTFOLIO_INSTALLED').'</span>';
    ?>
    <?php
    foreach ($itemsServer as $i => $item) {
        $detailUrl  = $item -> link;

        $modal_id   = 'tpp-addon__modal-detail-'.$i;
        $addon      = null;
        $version    = $item -> installedVersion;
        ?>
        <div class="tpp-extension__col">
            <div class="tpp-extension__item">
                <div class="top">
                    <h3 class="title">
                        <a data-toggle="modal" data-bs-toggle="modal" href="#<?php echo $modal_id; ?>">
                            <?php echo $item -> produce_name; ?>
                            <?php if(isset($item -> image) && $item -> image){
                                $image = json_decode($item -> image);
                                ?>
                                <img src="<?php echo 'https://tzportfolio.com/' . $image -> imagefile;?>" alt="<?php echo $item -> produce_name; ?>">
                            <?php } ?>
                        </a>
                    </h3>
                    <div class="action-links">
                        <ul class="pl-0 ps-0">
                            <?php
                            $addOnButton = 'install';

                        if($version && $item -> version) {
                            if(version_compare($version, $item -> version, '>=')){
                                $addOnButton    = 'installed';
                            } elseif (version_compare($version, $item -> version, '<')){
                                $addOnButton    = 'update';
                            }
                        }
                        ?>
                            <?php
                        switch ($addOnButton){
                            default:
                            case 'install':
                        ?>
                            <li>
                                <a href="<?php echo AddonDatasHelper::getUrlFromServer('templateurl', false).'?task=download.fileUpdate&produce=' . $item -> produce_code;
                            ?>" class="install-now btn btn-outline-secondary"><span class="fas fa-download"></span> <?php
                                    echo Text::_('COM_TZ_PORTFOLIO_INSTALL_NOW'); ?></a>
                            </li>
                                <?php
                                break;
                            case 'update':
                            ?>
                            <li>
                                <a href="<?php echo AddonDatasHelper::getUrlFromServer('templateurl', false).'?task=download.fileUpdate&produce=' . $item -> produce_code;
                            ?>" class="install-now btn btn-outline-secondary"><span class="fas fa-sync-alt text-update"></span> <?php
                                echo Text::_('COM_TZ_PORTFOLIO_UPDATE_NOW'); ?></a>
                            </li>
                                <?php
                                break;
                            case 'installed':
                                ?>
                                    <li><button type="button" class="btn btn-outline-success disabled"><?php echo $installed; ?></li>
                            <?php
                                break;
                        }?>
                            <li>
                                <a target="_blank" href="<?php echo $detailUrl;
                                ?>"><?php
                                echo Text::_('COM_TZ_PORTFOLIO_MORE_DETAIL');?></a>
                            </li>
                        </ul>
                    </div>
                    <div class="desc">
                        <?php echo strip_tags($item -> description); ?>
                    </div>
                    <?php
                    $modalData  = array(
                        'title'      => $item -> produce_name,
                        'url'        => $detailUrl,
                        'width'      => '400px',
                        'height'     => '800px',
                        'modalWidth' => '70',
                        'bodyHeight' => '70',
                        'closeButton' => true,
                        'modal-dialog-scrollable' => true,
                        'footer'      => '<a class="btn" data-dismiss="modal" data-bs-dismiss="modal" aria-hidden="true">' . Text::_('JCANCEL') . '</a>',
                    );
                    echo HTMLHelper::_(
                        'bootstrap.renderModal',
                        $modal_id,
                        $modalData
                    );
                ?>
                </div>
                <div class="bottom">
                    <ul class="unstyled list-unstyled pull-left float-left float-md-start float-none mb-1 mb-md-3">
                        <li><?php echo Text::sprintf('COM_TZ_PORTFOLIO_LATEST_VERSION', '') ?><span><?php
                            echo $item -> version?$item -> version:Text::_('COM_TZ_PORTFOLIO_NA');
                            ?></span>
                        </li>
                        <li><?php echo Text::sprintf('COM_TZ_PORTFOLIO_INSTALLED_VERSION', ''); ?><span><?php
                            echo $item -> installedVersion?$item -> installedVersion:Text::_('COM_TZ_PORTFOLIO_NA');
                            ?></span>
                        </li>
                    </ul>
                    <ul class="unstyled list-unstyled pull-right float-right float-md-end float-none text-right">
                        <li><?php
                        $updated = '<span>'.HTMLHelper::_('date', $item -> modified, Text::_('DATE_FORMAT_LC4')).'</span>';
                        echo Text::sprintf('COM_TZ_PORTFOLIO_LAST_UPDATED', $updated);
                        ?></li>
                    </ul>
                </div>
            </div>
        </div>
        <?php }
    ?>
<?php
}