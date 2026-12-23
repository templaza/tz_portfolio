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

namespace TemPlaza\Component\TZ_Portfolio\Api\Model;

// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Model\ArticleModel as AdministratorModel;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\ExtraFieldsFrontHelper;

/**
 * Saves and deletes an article for the web services.
 */
class ArticleModel extends AdministratorModel
{
    public function save($data)
    {
        $id    = (int) ($data['id'] ?? 0);
        $catid = (int) ($data['catid'] ?? 0);
        $table = $this->getTable();

        $this->importAddOns();

        if ($id) {
            $table->load($id);

            // The request may name some of the options, and the form drops the options of add-ons
            foreach (['attribs', 'metadata'] as $column) {
                if (isset($data[$column]) && \is_array($data[$column])) {
                    $data[$column] = array_replace((new Registry($table->$column))->toArray(), $data[$column]);
                }
            }
        }

        $alias = ApplicationHelper::stringURLSafe((string) ($data['alias'] ?? ''));

        if ($alias === '' && !$id) {
            [, $alias] = $this->generateNewTitle($catid, ApplicationHelper::stringURLSafe($data['title']), $data['title']);
        }

        $alias = $alias ?: (string) $table->alias;

        if (!$this->verifyAlias($id, $alias, $catid)) {
            $this->setError(Text::_('JLIB_DATABASE_ERROR_ARTICLE_UNIQUE_ALIAS'));

            return false;
        }

        $data['alias']          = $alias;
        $data['associations'] ??= [];

        return parent::save($data);
    }

    /**
     * Saves the extra fields that the request names. A new article gets the default values of the other ones.
     */
    public function saveArticleFields($fieldsData, $table, $isNew = true)
    {
        $isNew = (bool) $this->getState($this->getName() . '.new');

        foreach (ExtraFieldsFrontHelper::getExtraFields($table, null, true) ?: [] as $field) {
            if (!$isNew && !\array_key_exists($field->id, $fieldsData)) {
                continue;
            }

            $value = $fieldsData[$field->id] ?? '';

            if ($isNew && ($value === '' || $value === [])) {
                $value = $field->getDefaultValues() ?? '';
            }

            ExtraFieldsFrontHelper::getExtraField($field, $table)->onSaveArticleFieldValue($value);
        }

        return true;
    }

    public function delete(&$pks)
    {
        $this->importAddOns();

        return parent::delete($pks);
    }

    /**
     * The system plugin loads the add-ons on the pages of the site and the administrator only.
     */
    private function importAddOns(): void
    {
        foreach (glob(COM_TZ_PORTFOLIO_ADDON_PATH . '/*', GLOB_ONLYDIR) ?: [] as $folder) {
            if (!\in_array(basename($folder), ['extrafields', 'user'], true)) {
                AddonHelper::importPlugin(basename($folder));
            }
        }
    }
}
