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

namespace TemPlaza\Component\TZ_Portfolio\Module\Carousel\Site\Dispatcher;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;

/**
 * Dispatcher of mod_tz_portfolio_carousel.
 */
class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    /**
     * Returns the layout data, or false when there is nothing to show.
     *
     * @return  array|false
     */
    protected function getLayoutData()
    {
        if (!ComponentHelper::isEnabled('com_tz_portfolio')) {
            return false;
        }

        $app    = $this -> getApplication();

        // Defines the constants and namespaces of TZ Portfolio
        $app -> bootComponent('com_tz_portfolio');

        $data   = parent::getLayoutData();
        $params = $data['params'];
        $helper = $this -> getHelperFactory() -> getHelper('CarouselHelper', $data);

        $data['list']   = $helper -> getList($params, $app);

        if (!count($data['list'])) {
            return false;
        }

        $data['moduleclass_sfx']    = htmlspecialchars((string) $params -> get('moduleclass_sfx', ''), ENT_QUOTES, 'UTF-8');
        $data['carousel']           = $this -> getCarouselOptions($params);
        $data['categories']         = array();
        $data['tags']               = $params -> get('show_tag', 1) ? $helper -> getTagsByArticle($data['list'], $params) : array();

        $wa = $app -> getDocument() -> getWebAssetManager();
        $wa -> getRegistry() -> addExtensionRegistryFile('com_tz_portfolio');
        $wa -> getRegistry() -> addExtensionRegistryFile('mod_tz_portfolio_carousel');
        $wa -> useStyle('fontawesome');
        $wa -> useStyle('mod_tz_portfolio_carousel') -> useScript('mod_tz_portfolio_carousel');

        return $data;
    }

    /**
     * Options of the carousel script, from the module options.
     *
     * @return  array
     */
    protected function getCarouselOptions($params)
    {
        // Items per screen width: "{"width":992,"item":3},{"width":768,"item":2},..." (one object per row)
        $responsive = array();
        $rows       = $params -> get('cr_responsive', '{"width":992,"item":3},{"width":768,"item":2},{"width":0,"item":1}');

        if (is_string($rows) && preg_match_all('/\{.*?\}/', $rows, $match)) {
            $rows   = $match[0];
        }

        foreach ((array) $rows as $row) {
            $row    = is_string($row) ? json_decode($row) : (object) $row;

            if (isset($row -> width, $row -> item) && (int) $row -> item > 0) {
                $responsive[]   = array((int) $row -> width, (int) $row -> item);
            }
        }

        // Widest screen first
        usort($responsive, function ($a, $b) {
            return $b[0] - $a[0];
        });

        return array(
            'items'         => max(1, (int) $params -> get('cr_items', 1)),
            'responsive'    => $responsive,
            'margin'        => max(0, (int) $params -> get('cr_margin', 0)),
            'stagePadding'  => max(0, (int) $params -> get('cr_stagePadding', 0)),
            'loop'          => (bool) $params -> get('cr_loop', 0),
            'autoplay'      => (bool) $params -> get('cr_autoplay', 0),
            'timeout'       => max(1000, (int) $params -> get('cr_autoplayTimeout', 5000)),
            'hoverPause'    => (bool) $params -> get('cr_autoplayHoverPause', 0),
            'nav'           => (bool) $params -> get('cr_nav', 1),
            'dots'          => (bool) $params -> get('cr_dots', 1),
            'slideBy'       => max(1, (int) $params -> get('cr_slideBy', 1)),
            'center'        => (bool) $params -> get('cr_center', 0),
            'autoWidth'     => (bool) $params -> get('cr_autoWidth', 0),
            'autoHeight'    => (bool) $params -> get('cr_autoHeight', 0),
            'mouseDrag'     => (bool) $params -> get('cr_mouseDrag', 1),
            'touchDrag'     => (bool) $params -> get('cr_touchDrag', 1),
            'speed'         => max(0, (int) $params -> get('cr_smartSpeed', 250)),
            'rtl'           => (bool) $params -> get('cr_rtl', 0),
        );
    }
}
