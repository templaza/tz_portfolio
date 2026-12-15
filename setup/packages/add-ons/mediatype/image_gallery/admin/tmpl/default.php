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

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Filesystem\File;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Image_gallery\Site\Helper\GalleryHelper;

$image_gallery   = null;
if($this -> item && isset($this -> item -> media)){
	$image_gallery   = $this -> item -> media;
	if(isset($image_gallery[$this -> _name])) {
		$image_gallery   = $image_gallery[$this -> _name];
	}else{
		$image_gallery   = null;
	}
}
$esc    = static function($value){
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

// The component's upload task only accepts a folder named gallery_<id>
$image_gallery_tmp  = uniqid('gallery_');
$params             = $this -> params;
$file_types         = array_values(array_intersect(GalleryHelper::IMAGE_TYPES,
    array_map('trim', explode(',', strtolower((string) $params -> get('image_gallery_file_type', 'bmp,gif,jpg,jpeg,png'))))));
$article_id         = $this -> item && $this -> item -> id ? (int) $this -> item -> id : 0;
$root               = TZ_PortfolioUri::root() . '/add-ons/mediatype/image_gallery/admin';

$wa = Factory::getApplication() -> getDocument() -> getWebAssetManager();

$wa -> useStyle('com_tz_portfolio.dm-uploader');
$wa -> useScript('com_tz_portfolio.dm-uploader');
$wa -> registerAndUseStyle('tzportfolio.mediatype.image_gallery.admin', $root . '/css/style.css', array('version' => 'auto'));

// Uploads go through the component: it checks the token, the permissions and that the file is an image
$wa -> addInlineScript('
var ImageGallery = window.ImageGallery || {};
jQuery.extend(ImageGallery, ' . json_encode(array(
    'ajaxUrl'       => 'index.php?option=com_tz_portfolio&task=ajax.gallery_upload&type=' . $this -> _type
        . '&name=' . $this -> _name . '&folder=' . $image_gallery_tmp . '&' . Session::getFormToken() . '=1',
    'maxFileSize'   => max(1, min(100, (int) $params -> get('image_gallery_file_size', 10))),
    'extFilter'     => $file_types,
)) . ');
');
$wa -> registerAndUseScript('tzportfolio.mediatype.image_gallery.style_ui', $root . '/js/style-ui.js',
    array('version' => 'auto'), array(), array('jquery'));
$wa -> registerAndUseScript('tzportfolio.mediatype.image_gallery.uploader', $root . '/js/image_gallery_uploader.js',
    array('version' => 'auto'), array(), array('jquery', 'com_tz_portfolio.dm-uploader', 'tzportfolio.mediatype.image_gallery.style_ui'));
?>

<div id="tp-add-on__<?php echo $this -> _type.'-'.$this -> _name; ?>" class="addon-tab">
    <div class="container-addon">
        <div class="row-addon">
            <div class="col-addon">

                <!-- Our markup, the important part here! -->
                <div id="image_gallery_uploader" class="dm-uploader p-5">
                    <h3 class="mb-5 mt-5 text-muted"><?php echo Text::_('PLG_MEDIATYPE_IMAGE_GALLERY_DROP_DRAG'); ?></h3>

                    <div class="btn btn-primary btn-block mb-5">
                        <span><?php echo Text::_('PLG_MEDIATYPE_IMAGE_GALLERY_OPEN_FILE'); ?></span>
                        <input type="file" title='Click to add Files' />
                    </div>
                </div><!-- /uploader -->

            </div>
            <div class="col-addon">
                <div class="card h-100">
                    <div class="card-header">
						<?php echo Text::_('PLG_MEDIATYPE_IMAGE_GALLERY_FILE_LIST'); ?>
                    </div>

                    <ul class="list-unstyled p-2 d-flex flex-column col" id="image_gallery_files">
						<?php if (!empty($image_gallery['url']) && is_array($image_gallery['url'])) : ?>
							<?php foreach (array_values((array) $image_gallery['url']) as $i => $image_item) :
								if (GalleryHelper::cleanImage($image_item) === '') {
									continue;
								}
								$image_url      =   Uri::root() . GalleryHelper::path(GalleryHelper::cleanImage($image_item), $article_id);
								$image_title    =   $esc($image_gallery['caption'][$i] ?? '');
								$image_item     =   $esc($image_item);
								?>
                                <li class="media" data-name="<?php echo $image_item; ?>" data-source="server">
                                    <img class="mr-3 mb-2 preview-img" src="<?php echo $esc($image_url); ?>" alt="Generic placeholder image">
                                    <div class="media-body mb-1">
                                        <p class="mb-2">
                                            <strong class="filename"><?php echo $image_item;
                                            ?></strong> - Status: <span class="status text-success">Available</span> - <em class="grid_featured">
                                                <input type="radio" name="image_featured" class="image_featured" value="<?php
                                                echo $image_item; ?>"<?php if (isset($image_gallery['featured'])
                                                    && $esc($image_gallery['featured']) == $image_item) echo ' checked="checked"'; ?> /> <?php
                                                echo Text::_('JFEATURED'); ?></em> - <a href="#" class="delete_gallery_image"><?php
                                                echo Text::_('JACTION_DELETE'); ?></a>
                                        </p>
                                        <p class="mb-2">
                                            <input type="text" class="inputbox" name="image_gallery_image_title[]" placeholder="Title..." value="<?php echo $image_title; ?>" />
                                        </p>
                                        <div class="progress mb-2">
                                            <div class="progress-bar bg-primary bg-success"
                                                 role="progressbar"
                                                 style="width: 100%"
                                                 aria-valuenow="100" aria-valuemin="0" aria-valuemax="100">
                                            </div>
                                        </div>
                                        <hr class="mt-1 mb-1" />
                                    </div>
                                    <input type="hidden" name="image_gallery_image[]" class="image_gallery_url" value="<?php echo $image_item; ?>" />
                                    <input type="hidden" name="image_gallery_source[]" class="image_gallery_source" value="server" />
                                </li>
							<?php endforeach; ?>
						<?php endif; ?>
                        <li class="text-muted text-center empty"<?php if (!empty($image_gallery['url'])) echo ' style="display: none;"'; ?>><?php echo Text::_('PLG_MEDIATYPE_IMAGE_GALLERY_NO_FILE_UPLOADED'); ?></li>
                    </ul>
                </div>
            </div>
        </div><!-- /file list -->

        <div class="row-addon">
            <div class="col-addon">
                <div class="card h-100">
                    <div class="card-header">
						<?php echo Text::_('PLG_MEDIATYPE_IMAGE_GALLERY_DEBUG_MESSAGES'); ?>
                    </div>

                    <ul class="list-group list-group-flush" id="image_gallery_debug">
                        <li class="list-group-item text-muted empty"><?php echo Text::_('PLG_MEDIATYPE_IMAGE_GALLERY_LOADING_PLUGIN'); ?></li>
                    </ul>
                </div>
            </div>
        </div> <!-- /debug -->

    </div> <!-- /container -->
    <input type="hidden" name="image_gallery_folder" id="image_gallery_folder" value="<?php echo $image_gallery_tmp; ?>" />
    <!-- File item template -->
    <script type="text/html" id="image_gallery_files_template">
        <li class="media">
            <img class="mr-3 mb-2 preview-img" src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==" alt="Generic placeholder image">
            <div class="media-body mb-1">
                <p class="mb-2">
                    <strong class="filename">%%filename%%</strong> - Status: <span class="text-muted">Waiting</span> - <em class="grid_featured"><input type="radio" name="image_featured" class="image_featured" value="" /> <?php echo Text::_('JFEATURED'); ?></em> - <a href="#" class="delete_gallery_image"><?php echo Text::_('JACTION_DELETE'); ?></a>
                </p>
                <p class="mb-2">
                    <input type="text" class="inputbox form-control" name="image_gallery_image_title[]" placeholder="Title..." />
                </p>
                <div class="progress mb-2">
                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                         role="progressbar"
                         style="width: 0%"
                         aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
                    </div>
                </div>
                <hr class="mt-1 mb-1" />
            </div>
            <input type="hidden" name="image_gallery_image[]" class="image_gallery_url" value="" />
            <input type="hidden" name="image_gallery_source[]" class="image_gallery_source" value="client" />
        </li>
    </script>

    <!-- Debug item template -->
    <script type="text/html" id="image_gallery_debug_template">
        <li class="list-group-item text-%%color%%"><strong>%%date%%</strong>: %%message%%</li>
    </script>
</div>