<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    TemPlaza

# Copyright: Copyright (C) 2011-2026 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://tzportfolio.com

# Technical Support:  Forum - https://github.com/templaza/tz_portfolio/issues/

# Family website: http://templaza.com

# Family Support: Forum - https://templaza.com/Forums.html

-------------------------------------------------------------------------*/

defined('_JEXEC') or die;

use Joomla\CMS\Extension\Service\Provider\HelperFactory;
use Joomla\CMS\Extension\Service\Provider\Module;
use Joomla\CMS\Extension\Service\Provider\ModuleDispatcherFactory;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

/**
 * Service provider of mod_tz_portfolio_infinite_carousel.
 */
return new class () implements ServiceProviderInterface {
    public function register(Container $container)
    {
        $container -> registerServiceProvider(new ModuleDispatcherFactory('\\TemPlaza\\Component\\TZ_Portfolio\\Module\\InfiniteCarousel'));
        $container -> registerServiceProvider(new HelperFactory('\\TemPlaza\\Component\\TZ_Portfolio\\Module\\InfiniteCarousel\\Site\\Helper'));

        $container -> registerServiceProvider(new Module());
    }
};
