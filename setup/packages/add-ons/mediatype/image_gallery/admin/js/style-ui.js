/**
 * Style UI for the Image Gallery uploader
 */
var ImageGallery = window.ImageGallery || {};
"use strict";
jQuery.extend(ImageGallery, {

    // File names and messages are printed into HTML templates
    escapeHtml: function (text) {
        return jQuery('<div>').text(text === undefined || text === null ? '' : String(text)).html();
    },

    //init uploader
    initUploader: function () {
        if(jQuery.sortable) {
            jQuery('#image_gallery_files').sortable();
        }
        jQuery('#image_gallery_files').find('li.media').each(function (i, el) {
            var uploader    =   jQuery(el);
            uploader.find('.delete_gallery_image').on('click', function (event) {
                event.preventDefault();
                if (confirm('Are you sure?')) {
                    uploader.remove();

                    if (jQuery('#image_gallery_files li.media').length <= 0) {
                        jQuery('#image_gallery_files').find('li.empty').fadeIn();
                    }
                    ImageGallery.ui_add_log('File \''+uploader.attr('data-name')+'\' deleted');
                }
            })
        })
    },

    // add the log
    ui_add_log: function (message, color) {
        var d = new Date();

        var dateString = (('0' + d.getHours())).slice(-2) + ':' +
            (('0' + d.getMinutes())).slice(-2) + ':' +
            (('0' + d.getSeconds())).slice(-2);

        color = (typeof color === 'undefined' ? 'muted' : color);

        var template = jQuery('#image_gallery_debug_template').text();
        template = template.replace('%%date%%', dateString);
        template = template.replace('%%message%%', ImageGallery.escapeHtml(message));
        template = template.replace('%%color%%', ImageGallery.escapeHtml(color));

        jQuery('#image_gallery_debug').find('li.empty').fadeOut(); // remove the 'no messages yet'
        jQuery('#image_gallery_debug').prepend(template);
    },

    // Creates a new file and add it to our list
    ui_multi_add_file: function (id, file) {
        var uploader = jQuery('#image_gallery_files_template').text();
        uploader = uploader.replace('%%filename%%', ImageGallery.escapeHtml(file.name));

        uploader = jQuery(uploader);
        uploader.prop('id', 'imageGalleryFile' + id);
        uploader.data('file-id', id);

        if (typeof FileReader !== 'undefined'){
            var reader      = new FileReader();

            reader.onload = function (e) {
                uploader.find('img').attr('src', e.target.result);
            };
            reader.readAsDataURL(file);
        }

        uploader.attr('data-source', 'client');
        jQuery('#image_gallery_files').prepend(uploader);
    },

    // Changes the status messages on our list
    ui_multi_update_file_status: function (id, status, message) {
        jQuery('#imageGalleryFile' + id).find('span').html(message).prop('class', 'status text-' + status);
    },

    // Updates a file progress, depending on the parameters it may animate it or change the color.
    ui_multi_update_file_progress: function (id, percent, color, active) {
        color = (typeof color === 'undefined' ? false : color);
        active = (typeof active === 'undefined' ? true : active);

        var bar = jQuery('#imageGalleryFile' + id).find('div.progress-bar');

        bar.width(percent + '%').attr('aria-valuenow', percent);
        bar.toggleClass('progress-bar-striped progress-bar-animated', active);

        if (percent === 0){
            bar.html('');
        } else {
            bar.html(percent + '%');
        }

        if (color !== false){
            bar.removeClass('bg-success bg-info bg-warning bg-danger');
            bar.addClass('bg-' + color);
        }
    },

    ui_multi_update_file_data: function (id, file) {
        var uploader    = jQuery('#imageGalleryFile' + id);
        jQuery('#image_gallery_files').find('li.media').filter(function () {
            return jQuery(this).attr('data-name') === file.name;
        }).remove();
        uploader.find('.filename').text(file.name);
        uploader.attr('data-name', file.name);
        uploader.find('.image_gallery_url').attr('value', file.name);
        uploader.find('.image_featured').attr('value', file.name);
        if (jQuery('#image_gallery_files').find('li.empty').is(':visible')) {
            uploader.find('.image_featured').attr('checked','checked');
        }

        jQuery('#image_gallery_files').find('li.empty').fadeOut(); // remove the 'no files yet'
        uploader.find('.delete_gallery_image').on('click', function (event) {
            event.preventDefault();
            if (confirm('Are you sure?')) {
                uploader.remove();

                if (jQuery('#image_gallery_files li.media').length <= 0) {
                    jQuery('#image_gallery_files').find('li.empty').fadeIn();
                }
                ImageGallery.ui_add_log('File \''+file.name+'\' deleted');
            }
        });
    }
});
