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

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \TemPlaza\Component\TZ_Portfolio\Administrator\View\Migrate\HtmlView $this */
?>
<div class="tp-migrate">
    <p class="lead"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_DESC'); ?></p>

    <?php if (count($this -> report)) : ?>
        <div class="card mb-4">
            <div class="card-header"><h2 class="h5 mb-0"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_REPORT'); ?></h2></div>
            <ul class="list-group list-group-flush">
                <?php foreach ($this -> report as $line) : ?>
                    <li class="list-group-item"><?php echo $this -> escape($line); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!$this -> hasSource) : ?>
        <div class="alert alert-info"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_NO_SOURCE'); ?></div>
    <?php else : ?>
        <div class="card mb-4">
            <div class="card-body">
                <table class="table table-sm mb-4">
                    <thead>
                        <tr>
                            <th scope="col"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_DATA'); ?></th>
                            <th scope="col" class="text-end"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_IN_PLUS'); ?></th>
                            <th scope="col" class="text-end"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_IN_TZ_PORTFOLIO'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($this -> summary as $row) : ?>
                            <tr>
                                <th scope="row"><?php echo $this -> escape($row -> label); ?></th>
                                <td class="text-end"><?php echo (int) $row -> plus; ?></td>
                                <td class="text-end"><?php echo (int) $row -> tp; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <form action="<?php echo Route::_('index.php?option=com_tz_portfolio&task=migrate.run'); ?>" method="post"
                      onsubmit="return confirm(<?php echo $this -> escape(json_encode(Text::_('COM_TZ_PORTFOLIO_MIGRATE_CONFIRM'))); ?>);">
                    <p class="text-muted"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_BACKUP_NOTE'); ?></p>

                    <?php if ($this -> hasTargetData) : ?>
                        <div class="alert alert-warning"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_TARGET_NOT_EMPTY'); ?></div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="replace" value="1" id="tp-migrate-replace" required>
                            <label class="form-check-label" for="tp-migrate-replace"><?php
                                echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_REPLACE_LABEL'); ?></label>
                        </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_BUTTON'); ?></button>
                    <?php echo HTMLHelper::_('form.token'); ?>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header"><h2 class="h5 mb-0"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_MENUS'); ?></h2></div>
        <div class="card-body">
            <p><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_MENUS_DESC'); ?></p>
            <?php if (!count($this -> menuItems)) : ?>
                <p class="mb-0 text-muted"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_NONE'); ?></p>
            <?php else : ?>
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th scope="col"><?php echo Text::_('JGLOBAL_TITLE'); ?></th>
                            <th scope="col"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_MENU'); ?></th>
                            <th scope="col"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_VIEW'); ?></th>
                            <th scope="col"><?php echo Text::_('JSTATUS'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($this -> menuItems as $item) : ?>
                            <tr>
                                <th scope="row">
                                    <a href="<?php echo Route::_('index.php?option=com_menus&task=item.edit&id=' . (int) $item -> id); ?>"><?php
                                        echo $this -> escape($item -> title); ?></a>
                                </th>
                                <td><?php echo $this -> escape($item -> menutype); ?></td>
                                <td><?php echo $this -> escape($item -> view); ?></td>
                                <td><?php echo Text::_((int) $item -> published ? 'JPUBLISHED' : 'JUNPUBLISHED'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <?php if ($this -> hasTargetData) : ?>
                    <form action="<?php echo Route::_('index.php?option=com_tz_portfolio&task=migrate.menus'); ?>" method="post"
                          class="mt-3" onsubmit="return confirm(<?php echo $this -> escape(json_encode(Text::_('COM_TZ_PORTFOLIO_MIGRATE_MENUS_CONFIRM'))); ?>);">
                        <p class="text-muted"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_MENUS_BUTTON_DESC'); ?></p>
                        <button type="submit" class="btn btn-primary"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_MENUS_BUTTON'); ?></button>
                        <?php echo HTMLHelper::_('form.token'); ?>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h2 class="h5 mb-0"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_MODULES'); ?></h2></div>
        <div class="card-body">
            <p><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_MODULES_DESC'); ?></p>
            <?php if (!count($this -> modules)) : ?>
                <p class="mb-0 text-muted"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_NONE'); ?></p>
            <?php else : ?>
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th scope="col"><?php echo Text::_('JGLOBAL_TITLE'); ?></th>
                            <th scope="col"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_MODULE'); ?></th>
                            <th scope="col"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_REPLACE_WITH'); ?></th>
                            <th scope="col"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_POSITION'); ?></th>
                            <th scope="col"><?php echo Text::_('JSTATUS'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($this -> modules as $module) : ?>
                            <tr>
                                <th scope="row">
                                    <a href="<?php echo Route::_('index.php?option=com_modules&task=module.edit&id=' . (int) $module -> id); ?>"><?php
                                        echo $this -> escape($module -> title); ?></a>
                                </th>
                                <td><?php echo $this -> escape($module -> module); ?></td>
                                <td><?php echo $this -> escape($module -> replacement);
                                    if (!$module -> replacement_installed) : ?>
                                        <span class="badge bg-warning text-dark"><?php echo Text::_('COM_TZ_PORTFOLIO_MIGRATE_NOT_INSTALLED'); ?></span>
                                    <?php endif; ?></td>
                                <td><?php echo $this -> escape($module -> position); ?></td>
                                <td><?php echo Text::_((int) $module -> published ? 'JPUBLISHED' : 'JUNPUBLISHED'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
