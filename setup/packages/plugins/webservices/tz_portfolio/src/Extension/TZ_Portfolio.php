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

namespace TemPlaza\Component\TZ_Portfolio\Plugin\WebServices\TZ_Portfolio\Extension;

// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Event\Application\BeforeApiRouteEvent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;
use Joomla\Router\Route;

/**
 * Adds TZ Portfolio to the web services of Joomla.
 */
final class TZ_Portfolio extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return ['onBeforeApiRoute' => 'onBeforeApiRoute'];
    }

    /**
     * Articles, categories and tags can be read and changed. Extra fields and field groups can only be read: they
     * tell which values an article takes.
     */
    public function onBeforeApiRoute(BeforeApiRouteEvent $event): void
    {
        $router   = $event->getRouter();
        $defaults = ['component' => 'com_tz_portfolio'];

        foreach (['articles', 'categories', 'tags'] as $type) {
            $router->createCRUDRoutes('v1/tz_portfolio/' . $type, $type, $defaults);
        }

        foreach (['fields', 'fieldgroups'] as $type) {
            $router->addRoutes([
                new Route(['GET'], 'v1/tz_portfolio/' . $type, $type . '.displayList', [], $defaults + ['public' => false]),
                new Route(['GET'], 'v1/tz_portfolio/' . $type . '/:id', $type . '.displayItem', ['id' => '(\d+)'], $defaults + ['public' => false]),
            ]);
        }
    }
}
