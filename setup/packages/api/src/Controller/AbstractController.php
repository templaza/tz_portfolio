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

namespace TemPlaza\Component\TZ_Portfolio\Api\Controller;

// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\MVC\Controller\ApiController;

/**
 * What the web services of TZ Portfolio have in common.
 */
abstract class AbstractController extends ApiController
{
    /**
     * The filters of the list: name in the request => [state of the model, type for the input filter].
     */
    protected $filters = [];

    /**
     * The columns that sort the list: name in the request => column of the model.
     */
    protected $orderings = [];

    public function displayList()
    {
        $filter  = InputFilter::getInstance();
        $request = $this->input->get('filter', [], 'array');
        $list    = $this->input->get('list', [], 'array');

        // Published and unpublished items, like the lists of the administrator
        $this->modelState->set('filter.published', '');

        foreach ($this->filters as $name => [$state, $type]) {
            if (isset($request[$name]) && is_scalar($request[$name]) && $request[$name] !== '') {
                $this->modelState->set($state, $filter->clean($request[$name], $type));
            }
        }

        $ordering = $list['ordering'] ?? '';

        if (is_string($ordering) && isset($this->orderings[$ordering])) {
            $this->modelState->set('list.ordering', $this->orderings[$ordering]);
            $this->modelState->set('list.direction', strtolower((string) ($list['direction'] ?? '')) === 'desc' ? 'desc' : 'asc');
        }

        return parent::displayList();
    }

    /**
     * An item has the same attributes, and is hidden by the same rules, as in the list: it comes from the model of the list.
     */
    public function displayItem($id = null)
    {
        $this->input->set('model', $this->contentType);

        // What the add-ons had to say about a request that was saved, for example about a video that was not found
        foreach ($this->app->getMessageQueue() as $message) {
            $messages[] = strip_tags((string) $message['message']);
        }

        if (!empty($messages)) {
            $this->app->getDocument()->addMeta('messages', $messages);
        }

        return parent::displayItem($id);
    }

    /**
     * The attributes that the request names.
     */
    protected function request(): array
    {
        return (array) $this->input->get('data', json_decode($this->input->json->getRaw(), true), 'array');
    }
}
