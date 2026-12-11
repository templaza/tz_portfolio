<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    Sonny

# Copyright: Copyright (C) 2011-2026 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://tzportfolio.com

# Technical Support:  Forum - https://github.com/templaza/tz_portfolio/issues/

# Family website: http://templaza.com

# Family Support: Forum - https://templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Application\ApplicationHelper;

/**
 * Article layout schema v2: reading, migrating from v1, cleaning and the classes used to render it.
 *
 * v2 = ['version' => 2, 'rows' => Row[]]
 * Row     = [id, type => 'row', name, settings, columns => Column[]]
 * Column  = [id, type => 'column', width => [xs, s, m, l, xl], settings, items => (Element|Row)[]]
 * Element = [id, type => 'element', element => 'title' | 'addon[:layout]', settings]
 *
 * The JavaScript builder (dev/layout-builder/src/schema.js) holds the same migration; keep both in step.
 */
class LayoutBuilderHelper
{
    public const VERSION = 2;

    public const BREAKPOINTS = ['xs', 's', 'm', 'l', 'xl'];

    /** Lower and upper bound (px) of each breakpoint, as in UIkit. */
    protected const RANGES = ['xs' => [0, 639], 's' => [640, 959], 'm' => [960, 1199], 'l' => [1200, 1599], 'xl' => [1600, 0]];

    protected const WIDTHS = ['1-1', '1-2', '1-3', '2-3', '1-4', '3-4', '1-5', '2-5', '3-5', '4-5', '1-6', '5-6',
        'auto', 'expand', 'small', 'medium', 'large', 'xlarge', '2xlarge'];

    protected const BOOT_TO_UK = [1 => '1-6', 2 => '1-5', 3 => '1-4', 4 => '1-3', 5 => '2-5', 6 => '1-2',
        7 => '3-5', 8 => '2-3', 9 => '3-4', 10 => '4-5', 11 => '5-6', 12 => '1-1'];

    protected const V1_BP = ['xs' => 'xs', 'sm' => 's', 'md' => 'm', 'lg' => 'l', 'xl' => 'xl'];

    protected static $seq = 0;

    /**
     * Read a stored layout (JSON string, decoded objects/arrays, v1 or v2) and return a clean v2 array.
     * Returns null when there is nothing to read.
     */
    public static function normalize($layout): ?array
    {
        if (is_string($layout)) {
            $layout = trim($layout) === '' ? null : json_decode($layout, true);
        } elseif (is_object($layout) || is_array($layout)) {
            $layout = json_decode(json_encode($layout), true);
        }

        if (!is_array($layout)) {
            return null;
        }

        if (isset($layout['version'], $layout['rows']) && (int) $layout['version'] === self::VERSION && is_array($layout['rows'])) {
            $rows = $layout['rows'];
        } elseif (array_is_list($layout)) {
            $rows = array_map([static::class, 'migrateRowV1'], array_filter($layout, 'is_array'));
        } else {
            return null;
        }

        return ['version' => self::VERSION, 'rows' => array_values(array_filter(array_map([static::class, 'cleanRow'], $rows)))];
    }

    /** Whether a stored value is in the old (v1) format. */
    public static function isV1($layout): bool
    {
        if (is_string($layout)) {
            $layout = json_decode($layout, true);
        }

        return is_array($layout) && $layout && array_is_list($layout);
    }

    /* ------------------------------------------------------------------ */
    /* Migration v1 → v2                                                   */
    /* ------------------------------------------------------------------ */

    protected static function migrateRowV1(array $r): array
    {
        $vis = self::parseVisibility($r['responsive'] ?? '');
        $containers = ['container' => 'default', 'container-fluid' => 'expand'];

        $row = self::newRow((string) ($r['name'] ?? ''));
        $row['settings'] = array_merge($row['settings'], [
            'container' => $containers[$r['containertype'] ?? ''] ?? '',
            'class'     => trim(implode(' ', array_filter([$r['class'] ?? '', $vis['classes']]))),
            'hidden'    => $vis['hidden'],
            'background' => self::transparent($r['backgroundcolor'] ?? '') ? '' : $r['backgroundcolor'],
            'color'     => self::transparent($r['textcolor'] ?? '') ? '' : $r['textcolor'],
            'link'      => self::transparent($r['linkcolor'] ?? '') ? '' : $r['linkcolor'],
            'linkHover' => self::transparent($r['linkhovercolor'] ?? '') ? '' : $r['linkhovercolor'],
            'margin'    => (string) ($r['margin'] ?? ''),
            'padding'   => (string) ($r['padding'] ?? ''),
        ]);

        $columns = [];
        foreach ($r['children'] ?? [] as $c) {
            if (is_array($c)) {
                $columns[] = self::migrateColumnV1($c);
            }
        }
        $row['columns'] = self::mergeStackedColumns($columns);

        return $row;
    }

    protected static function migrateColumnV1(array $c): array
    {
        $col = self::newColumn();
        foreach (['xs' => 'col-xs', 's' => 'col-sm', 'm' => 'col-md', 'l' => 'col-lg', 'xl' => 'col-xl'] as $bp => $key) {
            $col['width'][$bp] = self::mapWidth($c[$key] ?? '');
        }

        $vis = self::parseVisibility($c['responsiveclass'] ?? '');

        // UIkit has no offsets; v1 printed them as plain classes, so keep them as classes.
        $offsets = [];
        foreach (['xs', 'sm', 'md', 'lg'] as $k) {
            if (!empty($c['col-' . $k . '-offset'])) {
                $offsets[] = 'offset-' . $k . '-' . $c['col-' . $k . '-offset'];
            }
        }

        $col['settings']['class'] = trim(implode(' ', array_filter(array_merge([$c['customclass'] ?? '', $vis['classes']], $offsets))));
        $col['settings']['hidden'] = $vis['hidden'];

        if (!empty($c['type']) && $c['type'] !== 'none') {
            $col['items'][] = self::newElement((string) $c['type']);
        }
        foreach ($c['children'] ?? [] as $child) {
            if (is_array($child)) {
                $col['items'][] = self::migrateRowV1($child);
            }
        }

        return $col;
    }

    /**
     * v1 needed one full-width column per element to stack them (date, author, hits…).
     * Consecutive columns like that become one column that holds the elements in order.
     */
    protected static function mergeStackedColumns(array $cols): array
    {
        $plain = static function (array $c): bool {
            foreach (self::BREAKPOINTS as $bp) {
                if (($c['width'][$bp] !== '' && $c['width'][$bp] !== '1-1') || $c['settings']['hidden'][$bp]) {
                    return false;
                }
            }
            foreach ($c['items'] as $item) {
                if ($item['type'] !== 'element') {
                    return false;
                }
            }

            return $c['settings']['class'] === '';
        };

        $out = [];
        foreach ($cols as $c) {
            $last = count($out) - 1;
            if ($last >= 0 && $plain($out[$last]) && $plain($c)) {
                $out[$last]['items'] = array_merge($out[$last]['items'], $c['items']);
            } else {
                $out[] = $c;
            }
        }
        foreach ($out as &$c) {
            if ($plain($c)) {
                $c['width'] = array_merge(self::emptyWidths(), ['xs' => '1-1']);
            }
        }

        return $out;
    }

    /** "hidden-xs visible-lg …" → hidden flags; unknown tokens stay as classes. */
    protected static function parseVisibility(string $str): array
    {
        $hidden  = self::emptyHidden();
        $visible = [];
        $rest    = [];

        foreach (preg_split('/\s+/', trim($str)) ?: [] as $tok) {
            if ($tok === '') {
                continue;
            }
            if (preg_match('/^hidden-(xs|sm|md|lg|xl)$/', $tok, $m)) {
                $hidden[self::V1_BP[$m[1]]] = true;
            } elseif (preg_match('/^visible-(xs|sm|md|lg|xl)$/', $tok, $m)) {
                $visible[] = self::V1_BP[$m[1]];
            } else {
                $rest[] = $tok;
            }
        }

        // v1 "lg" meant "lg and up", so it covers xl too.
        if (in_array('l', $visible, true)) {
            $visible[] = 'xl';
        }
        if ($visible) {
            foreach (self::BREAKPOINTS as $bp) {
                if (!in_array($bp, $visible, true)) {
                    $hidden[$bp] = true;
                }
            }
        }

        // v1 "lg" meant "lg and up": carry a hidden lg on to xl.
        if ($hidden['l'] && !$visible) {
            $hidden['xl'] = true;
        }

        return ['hidden' => $hidden, 'classes' => implode(' ', $rest)];
    }

    protected static function mapWidth($v): string
    {
        if ($v === '' || $v === null) {
            return '';
        }

        $v = (string) $v;

        return ctype_digit($v) && isset(self::BOOT_TO_UK[(int) $v]) ? self::BOOT_TO_UK[(int) $v] : $v;
    }

    protected static function transparent($c): bool
    {
        return !$c || preg_match('/^rgba\(\s*\d+\s*,\s*\d+\s*,\s*\d+\s*,\s*0\s*\)$/i', trim((string) $c));
    }

    /* ------------------------------------------------------------------ */
    /* Cleaning (used on save and on read)                                  */
    /* ------------------------------------------------------------------ */

    protected static function cleanRow($r): ?array
    {
        if (!is_array($r) || ($r['type'] ?? 'row') !== 'row') {
            return null;
        }

        $s = (array) ($r['settings'] ?? []);

        $row = self::newRow(self::cleanText($r['name'] ?? ''), $r['id'] ?? null);
        $row['settings'] = [
            'container'  => self::oneOf($s['container'] ?? '', ['', 'small', 'default', 'large', 'xlarge', 'expand']),
            'gap'        => self::oneOf($s['gap'] ?? '', ['', 'small', 'medium', 'large', 'collapse']),
            'align'      => self::oneOf($s['align'] ?? '', ['', 'middle', 'bottom']),
            'match'      => !empty($s['match']),
            'htmlId'     => self::cleanHtmlId($s['htmlId'] ?? ''),
            'class'      => self::cleanClass($s['class'] ?? ''),
            'background' => self::cleanColor($s['background'] ?? ''),
            'color'      => self::cleanColor($s['color'] ?? ''),
            'link'       => self::cleanColor($s['link'] ?? ''),
            'linkHover'  => self::cleanColor($s['linkHover'] ?? ''),
            'margin'     => self::cleanSpacing($s['margin'] ?? ''),
            'padding'    => self::cleanSpacing($s['padding'] ?? ''),
            'hidden'     => self::cleanHidden($s['hidden'] ?? []),
        ];
        $row['columns'] = array_values(array_filter(array_map([static::class, 'cleanColumn'], (array) ($r['columns'] ?? []))));

        return $row;
    }

    protected static function cleanColumn($c): ?array
    {
        if (!is_array($c)) {
            return null;
        }

        $s   = (array) ($c['settings'] ?? []);
        $col = self::newColumn($c['id'] ?? null);

        foreach (self::BREAKPOINTS as $bp) {
            $col['width'][$bp] = self::oneOf((string) ($c['width'][$bp] ?? ''), array_merge([''], self::WIDTHS));
        }
        $col['settings'] = [
            'flow'   => self::oneOf($s['flow'] ?? 'stack', ['stack', 'inline']),
            'class'  => self::cleanClass($s['class'] ?? ''),
            'hidden' => self::cleanHidden($s['hidden'] ?? []),
        ];

        foreach ((array) ($c['items'] ?? []) as $item) {
            if (!is_array($item)) {
                continue;
            }
            if (($item['type'] ?? '') === 'row') {
                if ($row = self::cleanRow($item)) {
                    $col['items'][] = $row;
                }
            } elseif (($item['type'] ?? '') === 'element' && preg_match('/^[a-z0-9_\-]+(:[a-z0-9_\-]+)?$/i', (string) ($item['element'] ?? ''))) {
                $el = self::newElement($item['element'], $item['id'] ?? null);
                $el['settings'] = [
                    'class'  => self::cleanClass($item['settings']['class'] ?? ''),
                    'hidden' => self::cleanHidden($item['settings']['hidden'] ?? []),
                ];
                $col['items'][] = $el;
            }
        }

        return $col;
    }

    protected static function oneOf($v, array $allowed)
    {
        return in_array($v, $allowed, true) ? $v : $allowed[0];
    }

    protected static function cleanText($v): string
    {
        return mb_substr(trim(strip_tags((string) $v)), 0, 100);
    }

    public static function cleanClass($v): string
    {
        $v = preg_replace('/[^A-Za-z0-9_\-@:\/\s]/', '', (string) $v);

        return mb_substr(trim(preg_replace('/\s+/', ' ', $v)), 0, 255);
    }

    protected static function cleanHtmlId($v): string
    {
        $v = trim((string) $v);

        return preg_match('/^[A-Za-z][A-Za-z0-9_\-:.]{0,99}$/', $v) ? $v : '';
    }

    protected static function cleanColor($v): string
    {
        $v = trim((string) $v);

        return preg_match('/^(#[0-9a-f]{3,8}|(rgb|hsl)a?\(\s*[0-9.%\s,\/]+\)|[a-z]{3,20})$/i', $v) ? $v : '';
    }

    protected static function cleanSpacing($v): string
    {
        $v = trim((string) $v);

        return preg_match('/^[0-9a-z.%\s\-+()*\/,]{0,100}$/i', $v) ? $v : '';
    }

    protected static function cleanHidden($h): array
    {
        $out = self::emptyHidden();
        foreach (self::BREAKPOINTS as $bp) {
            $out[$bp] = !empty($h[$bp]);
        }

        return $out;
    }

    /* ------------------------------------------------------------------ */
    /* Factories                                                           */
    /* ------------------------------------------------------------------ */

    protected static function uid(string $p, $keep = null): string
    {
        if (is_string($keep) && preg_match('/^[a-z]_[A-Za-z0-9]{1,32}$/', $keep)) {
            return $keep;
        }

        return $p . '_' . base_convert((string) (++self::$seq), 10, 36) . bin2hex(random_bytes(3));
    }

    protected static function emptyHidden(): array
    {
        return array_fill_keys(self::BREAKPOINTS, false);
    }

    protected static function emptyWidths(): array
    {
        return array_fill_keys(self::BREAKPOINTS, '');
    }

    protected static function newRow(string $name, $id = null): array
    {
        return [
            'id' => self::uid('r', $id), 'type' => 'row', 'name' => $name,
            'settings' => [
                'container' => '', 'gap' => '', 'align' => '', 'match' => false, 'htmlId' => '', 'class' => '',
                'background' => '', 'color' => '', 'link' => '', 'linkHover' => '', 'margin' => '', 'padding' => '',
                'hidden' => self::emptyHidden(),
            ],
            'columns' => [],
        ];
    }

    protected static function newColumn($id = null): array
    {
        return ['id' => self::uid('c', $id), 'type' => 'column', 'width' => self::emptyWidths(),
            'settings' => ['flow' => 'stack', 'class' => '', 'hidden' => self::emptyHidden()], 'items' => []];
    }

    protected static function newElement(string $element, $id = null): array
    {
        return ['id' => self::uid('e', $id), 'type' => 'element', 'element' => $element,
            'settings' => ['class' => '', 'hidden' => self::emptyHidden()]];
    }

    /* ------------------------------------------------------------------ */
    /* Rendering helpers                                                   */
    /* ------------------------------------------------------------------ */

    /** UIkit width classes of a column, mobile first. A column always gets a base width. */
    public static function widthClasses(array $width): string
    {
        $classes = [];
        foreach (self::BREAKPOINTS as $bp) {
            $v = $width[$bp] ?? '';
            if ($v === '' || !in_array($v, self::WIDTHS, true)) {
                continue;
            }
            $classes[] = 'uk-width-' . $v . ($bp === 'xs' ? '' : '@' . $bp);
        }
        if (empty($width['xs'])) {
            array_unshift($classes, 'uk-width-1-1');
        }

        return implode(' ', $classes);
    }

    public static function hiddenClasses(array $hidden): string
    {
        $classes = [];
        foreach (self::BREAKPOINTS as $bp) {
            if (!empty($hidden[$bp])) {
                $classes[] = 'tpp-hidden-' . $bp;
            }
        }

        return implode(' ', $classes);
    }

    /** CSS behind the tpp-hidden-* classes and the in-line column flow. */
    public static function baseCss(): string
    {
        $css = '.tpp-flow-inline{display:flex;flex-wrap:wrap;align-items:center;gap:.25em 1.25em}';
        foreach (self::RANGES as $bp => [$min, $max]) {
            $q = [];
            if ($min) {
                $q[] = '(min-width:' . $min . 'px)';
            }
            if ($max) {
                $q[] = '(max-width:' . $max . '.98px)';
            }
            $css .= '@media ' . implode(' and ', $q) . '{.tpp-hidden-' . $bp . '{display:none!important}}';
        }

        return $css;
    }

    public static function containerClass(string $container): string
    {
        return [
            'default' => 'uk-container',
            'small'   => 'uk-container uk-container-small',
            'large'   => 'uk-container uk-container-large',
            'xlarge'  => 'uk-container uk-container-xlarge',
            'expand'  => 'uk-container uk-container-expand',
        ][$container] ?? '';
    }

    public static function gridClasses(array $settings): string
    {
        $classes = [];
        if (!empty($settings['gap'])) {
            $classes[] = 'uk-grid-' . $settings['gap'];
        }
        if (!empty($settings['align'])) {
            $classes[] = 'uk-flex-' . $settings['align'];
        }
        if (!empty($settings['match'])) {
            $classes[] = 'uk-grid-match';
        }

        return implode(' ', $classes);
    }

    /** The row's HTML id: the one set in the builder, or the v1 default built from the row name. */
    public static function rowHtmlId(array $row): string
    {
        if (!empty($row['settings']['htmlId'])) {
            return $row['settings']['htmlId'];
        }

        return 'tp-portfolio-template-' . ($row['name'] !== '' ? ApplicationHelper::stringURLSafe($row['name']) : '');
    }
}
