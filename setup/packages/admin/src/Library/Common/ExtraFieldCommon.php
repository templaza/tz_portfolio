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

namespace TemPlaza\Component\TZ_Portfolio\Administrator\Library\Common;

use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\Filesystem\Path;
use Joomla\CMS\Router\Route;
use Joomla\Registry\Registry;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\Database\DatabaseInterface;
use Psr\Container\ContainerInterface;
use Joomla\CMS\MVC\Factory\MVCFactoryServiceTrait;
use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\MVC\Factory\MVCFactoryServiceInterface;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\ArticleHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\ExtraFieldsFrontHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;

// no direct access
defined('_JEXEC') or die;

class ExtraFieldCommon implements BootableExtensionInterface,
    MVCFactoryServiceInterface {

    use MVCFactoryServiceTrait;

    protected $id                   = null;
    protected $id_suffix            = null;
    protected $name                 = null;
    protected $value                = null;
    protected $field                = null;
    protected $fieldname            = null;
    protected $fieldtype            = null;
    protected $multiple             = false;
    protected $multiple_option      = false;
    protected $params               = null;
    private   $head                 = false;
    protected $attributes           = array();
    protected $formcontrol          = 'jform';
    protected $group                = 'extrafields';
    protected $vars                 = array();
    protected $article              = array();
    protected $plugin_params        = null;
    protected static $cache         = array();
    protected $fieldvalue_column    = null;
    protected $dataSearch           = array();

    public function __construct($field = null, $article = null, $option = array())
    {

//        if (!is_object($field) || ($field instanceof \Joomla\Event\Dispatcher))
//        {
//            return false;
//        }

        if(count($option)){
            if(isset($option['control'])){
                $this -> formcontrol    = $option['control'];
            }
            if(isset($option['group'])){
                $this -> group    = $option['group'];
            }
        }

        $app        = Factory::getApplication();

        if(!empty($field)){
            if(isset($field -> id)) {
                $this -> id = $field->id;
            }

            if($field -> type) {
                if($addon = AddonHelper::getAddOn('extrafields', $field->type)) {
                    $this->plugin_params = new Registry($addon->params);
                }
            }

            $this -> params = new Registry();
            if(isset($field -> params) && !empty($field -> params)) {
                $params         = new Registry($field->params);
                if($app -> isClient('site')) {
                    if($this -> plugin_params) {
                        $this->params = $this->plugin_params->merge($params);
                    }
                }else{
                    $this -> params = $params;
                }
            }else{
                if($app -> isClient('site')) {
                    $this->params   = $this->plugin_params;
                }else{
                    $this -> params = new Registry();
                }
            }

            $this -> fieldname = $field -> type;

            $this -> field  = $field;

            $this->loadLanguage($field -> type);
        }

        $this->name         = $this -> formcontrol.'['.$this -> group.'][' . $this->id . ']';

        if($this -> multiple){
            $this -> name   .= '[]';
        }

        // Create search field name
        $this->fieldvalue_column = "field_values_" . $this->id . ".value";

        // Create datasearch if it have
        $app    = Factory::getApplication();
        $input  = $app -> input;
        if($datasearch = $input -> get('fields', array(), 'array')){
            $this -> dataSearch = $datasearch;
        }


        return true;
    }

    /* @var Container $container */
    public function boot(ContainerInterface $container){
//        $container -> set()
    }

    public function setField($field){
        if(!empty($field)){
            $app    = Factory::getApplication();
            if(isset($field -> id)) {
                $this -> id = $field->id;
                $this->fieldvalue_column = 'field_values_' . (int) $this->id . '.value';
                $this -> name = $this -> formcontrol.'['.$this -> group.'][' . $this->id . ']';
                if($this -> multiple){
                    $this -> name   .= '[]';
                }
            }
            if($field -> type) {
                if($addon = AddonHelper::getAddOn('extrafields', $field->type)) {
                    $this->plugin_params = new Registry($addon->params);
                }
            }

            $this -> params = new Registry();
            if(isset($field -> params) && !empty($field -> params)) {
                $params         = new Registry($field->params);
                if($app -> isClient('site')) {
                    if($this -> plugin_params) {
                        $this->params = $this->plugin_params->merge($params);
                    }
                }else{
                    $this -> params = $params;
                }
            }else{
                if($app -> isClient('site')) {
                    $this->params   = $this->plugin_params;
                }else{
                    $this -> params = new Registry();
                }
            }

            $this -> fieldname = $field -> type;

//            $this -> field  = $field;

            $this->loadLanguage($field -> type);
        }

        $this -> field  = $field;
    }

    public function loadLanguage($fieldFolder){
        $storeId = md5(__METHOD__ . "::" . $fieldFolder);

        if (!isset(self::$cache[$storeId]))
        {
            $fieldXmlPath = COM_TZ_PORTFOLIO_ADDON_PATH.DIRECTORY_SEPARATOR.'extrafields'
                .DIRECTORY_SEPARATOR . $fieldFolder . DIRECTORY_SEPARATOR . $fieldFolder . '.xml';

            if (file_exists($fieldXmlPath))
            {
                $lang           = Factory::getApplication() -> getLanguage();
                $tag            = $lang -> getTag();

                $langPath   = COM_TZ_PORTFOLIO_ADDON_PATH.DIRECTORY_SEPARATOR.'extrafields'
                    .DIRECTORY_SEPARATOR . $fieldFolder;
                $prefix = 'tp_addon_extrafields_';

                if(!file_exists($langPath.'/language/'.$tag.'/'.$tag.'.'.$prefix.$fieldFolder.'.ini')){
                    $prefix = 'plg_extrafields_';
                }

                $lang -> load($prefix.$fieldFolder,$langPath);
            }

            self::$cache[$storeId] = true;

            return self::$cache[$storeId];
        }

        return self::$cache[$storeId];
    }

    // This function to display html in back-end (it will be add to field's form when edit article)
    public function getInputDefault($group = null){

        $this -> group  = $group?$group:$this -> group;

        $fieldValues    = $this -> getFieldValues();

        if ($this->getAttribute("type", "", "input") == "")
        {
            $this->setAttribute("type", "text", "input");
        }
        $this->setVariable('value', $fieldValues);

        if($html = $this -> loadTmplFile('input_default', __CLASS__)){
            return $html;
        }

        $input_def_path = COM_TZ_PORTFOLIO_ADDON_PATH.DIRECTORY_SEPARATOR.'extrafields'
            .DIRECTORY_SEPARATOR.$this -> fieldname.DIRECTORY_SEPARATOR.'tmpl'.DIRECTORY_SEPARATOR.'input_default.php';

        if(file_exists($input_def_path)){
            ob_start();
            require_once $input_def_path;
            $html   = ob_get_contents();
            ob_end_clean();
        }else{
            $html   = LayoutHelper::render('add-on.extrafield.input_default',
                array(
                    'head'              => $this -> head,
                    'group'             => $group,
                    'multiple'          => $this -> multiple,
                    'fieldValues'       => $fieldValues,
                    'formcontrol'       => $this -> formcontrol,
                    'defaultValues'     => $this -> getDefaultValues(),
                    'multiple_option'   => $this -> multiple_option,
                )
            );
        }

        return $html;
    }

    public function getFieldValues(){
        $storeId = md5(__METHOD__ . "::" . $this->id.'::'.serialize($this -> field));
        if (!isset(self::$cache[$storeId]))
        {
            $fieldValues    = null;
            if($this -> field && isset($this -> field -> value)) {
                $fieldValues = $this->field->value;
            }

            $fieldValues    = $this->parseDefaultValues($fieldValues);

            // An option saved without a value uses its text as value, else it can't be selected or stored
            if (is_array($fieldValues)) {
                foreach ($fieldValues as $option) {
                    if (is_object($option) && isset($option->text)
                        && (!isset($option->value) || $option->value === '')) {
                        $option->value = $option->text;
                    }
                }
            }

            self::$cache[$storeId] = $fieldValues;
        }

        $this -> checkValueInArticle(self::$cache[$storeId]);

        return self::$cache[$storeId];
    }

    public function getDefaultValues()
    {
        $options = $this -> getFieldValues();

        if($this -> multiple_option){
            $return  = null;
            if($this -> multiple){
                $return = array();
            }

            if ($options)
            {
                foreach ($options AS &$option)
                {
                    if (isset($option->default) && $option ->default == 1)
                    {
                        if($this -> multiple) {
                            $return[]   = htmlspecialchars($option -> value);
                        }else{
                            $return     = htmlspecialchars($option -> value);
                        }
                    }
                }
            }

            return $return;
        }

        return $options;
    }

    protected function checkValueInArticle(&$options)
    {
        $user   = Factory::getApplication()->getIdentity();
        if(!$user -> authorise('core.edit.value', 'com_tz_portfolio.field.'.(int) $this -> id)
            && (!$user -> authorise('core.edit.value.own', 'com_tz_portfolio.field.'.$this -> id)
                || ($user -> authorise('core.edit.value.own', 'com_tz_portfolio.field.'.$this -> id)
                    && $this -> field -> created_by != $user -> id))){
            if($this -> multiple_option) {
                if ($options && count($options))
                {
                    foreach ($options AS &$option)
                    {
                        $option -> disabled = '';
                        if (isset($option->disabled) && $option -> disabled)
                        {
                            $option -> disabled   = 'disabled';
                        }
                    }
                }
            }
            if(!$this -> multiple_option || !$this -> multiple ){
                $this->setAttribute('disabled', 'disabled', 'input');
            }
        }

        return $options;
    }

    public function __set($name, $value)
    {
        switch ($name)
        {
            case 'article_id':
                $this->article->id = (int) $value;
                break;
            case 'name':
            case 'field':
            case 'fieldname':
            case 'multiple':
            case 'multiple_option':
            case 'params':
            case 'head':
            case 'value':
            case 'attributes':
            case 'formcontrol':
            case 'group':
                $this->$name = $value;
                break;

            default:

                if (!is_object($this->field))
                {
                    $this->field = new \stdClass();
                }

                $this->field->$name = $value;
                break;
        }
    }

    public function __get($name)
    {
        switch ($name)
        {
            case 'article_id':
                if (isset($this->article->id))
                {
                    return $this->article->id;
                }
                else
                {
                    return null;
                }
                break;
            case 'name':
            case 'field':
            case 'fieldname':
            case 'multiple':
            case 'multiple_option':
            case 'params':
            case 'head':
            case 'attributes':
            case 'formcontrol':
            case 'group':
                return $this->$name;
                break;

            case 'value':

                $storeId = md5("FieldValue::" . $this->article_id.'::'.$this -> id);
                if (!isset(self::$cache[$storeId]))
                {
                    if ($this->article_id)
                    {
                        $value       = $this->getValue();
                        if(!$value){
                            $value  = $this->getDefaultValues();
                        }
                        $this->value = $this->parseDefaultValues($value);
                        unset($value);
                    }else {
                        $this->value = $this->getDefaultValues();
                    }
                    self::$cache[$storeId] = $this->value;
                }

                $this->value = self::$cache[$storeId];

                return $this -> value;
                break;

            default:
                if (isset($this->field->$name))
                {
                    return $this->field->$name;
                }
                break;
        }

        return null;
    }

    public function getLabel(){

        if(!$this -> isPublished()){
            return "";
        }

        $html   = '';
        if($this -> params -> get('show_label',1)) {
            $title = '';
            if ($desc = $this->description) {
                if(preg_match('/(<img\s[^>]*?src\s*=\s*[\'\"])([^\'\"]*?)([\'\"][^>]*?>)/',$desc, $match)){
                    if(count($match)) {
                        if(isset($match[2])){
                            $src    = $match[2];
                            if(!preg_match('/^^(http|https):\/\//',$src) && !preg_match('/^\//',$src)) {
                                $desc = preg_replace('/(<img\s[^>]*?src\s*=\s*[\'\"])([^\'\"]*?)([\'\"][^>]*?>)/'
                                    , '$1' . \Joomla\CMS\Uri\Uri::root() . '$2$3', $desc);
                            }
                        }
                    }
                }
                $desc   = htmlspecialchars($desc);
                $text   = htmlspecialchars(Text::_($this->getTitle()));
                $title  = ' title="' . HTMLHelper::tooltipText(trim($text, ':'), $desc, 0, 0) . '"';
            }

            $html = '<label for="' . $this->getId() . '" id="' . $this->getId() . '-lbl" class="hasTooltip"' . $title . '>' .
                $this->getTitle()
                . ($this->isRequired() ? '<span class="star">&#160;*</span>' : '') . '</label>';
        }
        return $html;
    }

    // Display form's control to put data
    public function getInput($fieldValue = null, $group = null)
    {

        if(!$this -> isPublished()){
            return "";
        }

        $this -> group  = $group?$group:$this -> group;


        if ($this->getAttribute("type", "", "input") == "")
        {
            $this->setAttribute("type", "text", "input");
        }

        $value = $this -> getVariable('value');
        if(!$value || ($value && empty($value))) {
            $value = !is_null($fieldValue) ? $fieldValue : $this->value;
            $this->setVariable('value', $value);
        }

        if($html = $this -> loadTmplFile('input')){
            return $html;
        }

        $this -> setAttribute('class', 'form-control', 'input');

        $html           = '<input name="'.$this -> name.'" id="'.$this -> getId().'" '
            .($this -> isRequired()?' required=""':''). $this->getAttribute(null, null, "input") .'/>';

        return $html;
    }

    public function getOutput($options = array()){

        if (!$this->isPublished())
        {
            return '';
        }

        $html   = '';

        $value = $this -> getVariable('value');
        if(!$value || ($value && empty($value))) {
            $this->setVariable('value', $this -> value);
        }
        $_options = $this -> getVariable('options');
        if(!$_options || ($_options && empty($_options))) {
            $_options   = $this -> getFieldValues();
            if(count($options)){
                $_options   = $options;
            }
            $this->setVariable('options', $_options);
        }

        if($html = $this -> loadTmplFile('output')){
            return $html;
        }

        $value = $this -> getVariable('value');
        if($this -> multiple_option) {
            if (count($_options)) {
                if($this->multiple) {
                    $html .= '<ul class="value-list">';
                }
                foreach ($_options as $option) {
                    $text   = $option -> text;
                    if($this -> isSearchLink()){
                        $text   = '<a href="'.Route::_(RouteHelper::getSearchRoute().'&fields['.
                                $this -> id.']='.urlencode($option -> value)).'">'.$option -> text.'</a>';
                    }
                    if ($this->multiple) {
                        if((is_array($value) && in_array($option->value, $value))
                            || (!is_array($value) && $option->value == $value)){
                            $html .= '<li ' . $this->getAttribute(null, null, "output") . '>'
                                . $text . '</li>';
                        }
                    }elseif(!$this->multiple && $option->value == $value){
                        $html   .= $text;
                    }
                }
                if($this->multiple) {
                    $html .= '</ul>';
                }
            }
        } else {
            $text   = $value;
            if($this -> isSearchLink()){
                $text   = '<a href="'.Route::_(RouteHelper::getSearchRoute().'&fields['.
                        $this -> id.']='.urlencode($value)).'">'.$value.'</a>';
            }
            $html .= '<div '. $this->getAttribute(null, null, "output") . '>'.$text.'</div>';
        }

        return $html;
    }

    public function getListing($options = array()){

        if (!$this->isPublished())
        {
            return '';
        }

        $html   = '';

        $value = $this -> getVariable('value');
        if(!$value || ($value && empty($value))) {
            $this->setVariable('value', $this -> value);
        }
        $_options = $this -> getVariable('options');
        if(!$_options || ($_options && empty($_options))) {
            $_options   = $this -> getFieldValues();
            if(count($options)){
                $_options   = $options;
            }
            $this->setVariable('options', $_options);
        }

        if($html = $this -> loadTmplFile('listing')){
            return $html;
        }

        $value = $this -> getVariable('value');
        if($this -> multiple_option) {
            if (count($_options)) {
                if($this->multiple) {
                    $html .= '<ul class="value-list">';
                }
                foreach ($_options as $option) {
                    $text   = $option -> text;
                    if($this -> isSearchLink()){
                        $text   = '<a href="'.Route::_(RouteHelper::getSearchRoute().'&fields['.
                                $this -> id.']='.urlencode($option -> value)).'">'.$option -> text.'</a>';
                    }

                    if ($this->multiple) {
                        if((is_array($value) && in_array($option->value, $value))
                            || (!is_array($value) && $option->value == $value)){
                            $html .= '<li ' . $this->getAttribute(null, null, "listing") . '>' . $text . '</li>';
                        }
                    }elseif(!$this->multiple && $option->value == $value){
                        $html   .= $text;
                    }
                }
                if($this->multiple) {
                    $html .= '</ul>';
                }
            }
        } else {
            $text   = $value;
            if($this -> isSearchLink()){
                $text   = '<a href="'.Route::_(RouteHelper::getSearchRoute().'&fields['.
                        $this -> id.']='.urlencode($value)).'">'.$value.'</a>';
            }
            $html .= '<div '. $this->getAttribute(null, null, "listing") . '>'.$text.'</div>';
        }

        return $html;
    }

    public function getInputClass()
    {
        $class = array();

        if ($this->isRequired())
        {
            $class[] = 'required';
        }

        if ($class)
        {
            return implode(' ', $class);
        }
        else
        {
            return "";
        }
    }

    public function getGroupName(){
        if($this -> group){
            if($this -> multiple_option){
                return $this -> formcontrol.'['.$this -> group.'][]';
            }
            return $this -> formcontrol.'['.$this -> group.']';
        }
        return null;
    }

    public function getName(){
        if($this -> name){
            return $this -> name;
        }
        return null;
    }

    public function hasTitle(){
        if($this -> params -> get('show_title',1)){
            return true;
        }
        return false;
    }

    public function getTitle(){
        if($this -> title){
            return $this -> title;
        }
        return null;
    }

    public function getId(){
        return $this -> formcontrol.'_'.$this -> group.'_'.$this -> id;
    }

    public function isSearchLink(){
        if($this -> params -> get('enable_search_link',0)){
            return true;
        }
        return false;
    }

    protected function getValue()
    {
        $value = null;

        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $query  = $db -> getQuery(true);
        $query -> select('value');
        $query -> from('#__tz_portfolio_field_content_map');
        $query -> where('contentid = '.(int) $this -> article -> id);
        $query -> where('fieldsid = '.(int) $this -> id);
        $db -> setQuery($query);

        if($fieldValue = $db->loadResult()) {
            $value = $fieldValue;
        }

        return $value;
    }

    protected function isRequired(){
        if($params = $this -> params){
            if($params -> get('required',0)){
                return true;
            }
        }
        return false;
    }

    protected function getTmplFile($file = 'output', $class = null)
    {
        $folder = null;

        $layoutPrefix       = 'ado_';
        $orgLayoutPrefix    = 'plg_';

        $client = Factory::getApplication() -> isClient('administrator')?'admin':'';

        if (!is_null($class))
        {
            $reflect = new \ReflectionClass($class);
            $folder = strtolower($reflect -> getShortName());

        }else{
            $folder = $this -> type;
        }

        if($folder) {
            if(stripos($file,'.') == false){
                $file   .= '.php';
            }

            $tmpPath    = '';
            if($client){
                $tmpPath    = Path::clean(COM_TZ_PORTFOLIO_ADDON_PATH . '/' . $this -> group
                    . '/' .$folder.'/'.$client.'/tmpl/'.$file);
            }

            if(!file_exists($tmpPath)){
                $tmpPath = Path::clean(COM_TZ_PORTFOLIO_ADDON_PATH . '/' . $this->group
                    . '/' . $folder . '/tmpl/core/' . $file);
            }

            if(!file_exists($tmpPath)){
                $tmpPath    = Path::clean(COM_TZ_PORTFOLIO_ADDON_PATH . '/' . $this -> group
                    . '/' .$folder.'/'.'tmpl/'.$file);
            }

            // Create template path of tz_portfolio
            $template = TZ_PortfolioTemplate::getTemplate(true);
            $tplparams = $template->params;

            // Create default template of tz_portfolio
            if(isset($template -> home_path) && $template -> home_path){
                $_tmpPath    = $template -> home_path. '/'
                    .$layoutPrefix.$this -> group.'_'. $this -> type. '/' . $file;
                if(!file_exists($_tmpPath)) {
                    $_tmpPath = $template->home_path . '/'
                        .$orgLayoutPrefix. $this->group . '_' . $this->type . '/' . $file;
                }
                if(file_exists($_tmpPath)){
                    $tmpPath    = $_tmpPath;
                }
            }
            if(isset($template -> base_path) && $template -> base_path){
                $_tmpPath    = $template -> base_path. '/'
                    .$layoutPrefix.$this -> group.'_'.$this -> type. '/' . $file;
                if(!file_exists($_tmpPath)) {
                    $_tmpPath = $template->base_path . '/'
                        .$orgLayoutPrefix . $this->group . '_' . $this->type . '/' . $file;
                }

                if(file_exists($_tmpPath)){
                    $tmpPath    = $_tmpPath;
                }
            }

            // Create template path from template site
            if ($tplparams->get('override_html_template_site', 0)) {
                $_template = Factory::getApplication()->getTemplate();
                $_tmpPath    = JPATH_SITE . '/templates/' . $_template . '/html/com_tz_portfolio/'
                    .$layoutPrefix.$this -> group.'_' . $this -> type. '/'.$file;
                if(!file_exists($_tmpPath)) {
                    $_tmpPath = JPATH_SITE . '/templates/' . $_template . '/html/com_tz_portfolio/'
                        .$orgLayoutPrefix. $this->group . '_' . $this->type . '/' . $file;
                }
                if(file_exists($_tmpPath)){
                    $tmpPath    = $_tmpPath;
                }
            }

            if (file_exists($tmpPath))
            {
                return Path::clean($tmpPath);
            }
        }
    }

    protected function loadTmplFile($file = 'output', $class = null){
        $html   = null;

        if(!file_exists($file)){
            $file   = $this -> getTmplFile($file, $class);
        }
        unset($class);

        if ($this->vars)
        {
            extract($this->vars);
        }

        ob_start();

        if (is_string($file) && file_exists($file))
        {
            include($file);
        }

        $html = ob_get_contents();
        ob_end_clean();

        return $html;
    }

    public function loadArticle($article, $resetCache = false)
    {

        if (is_numeric($article) && $article > 0)
        {
            $_article = ArticleHelper::getArticleById($article, $resetCache);
            if(is_object($_article)){
                $article    = clone $_article;
            }
        }

        if (is_object($article) || is_null($article))
        {
            $this->article = $article;
        }

        $this -> __initValue();
    }

    public function setAttribute($name, $value, $type = 'output'){
        $ignoredAttributes = array('id', 'name');

        if (in_array($name, $ignoredAttributes))
        {
            return false;
        }

        if (!isset($this->attributes[$type])){
            $this -> attributes[$type]  = new Registry();
        }

        if (is_null($value))
        {
            $attributeArray = $this->attributes[$type];
            $attributeArray = $attributeArray->toArray();
            unset($attributeArray[$name]);

            $this->attributes[$type] = new Registry($attributeArray);

            return true;
        }
        else
        {
            if(is_string($value)) {
                $value = trim($value);
            }
            return $this -> attributes[$type] -> set($name, $value);
        }
    }

    public function getAttribute($name = null, $default = null, $type = 'output', $returnType = 'string')
    {
        if (!isset($this->attributes[$type])){
            $this -> attributes[$type]  = new Registry();
        }

        $ignoredAttributes = array('id', 'name');

        if ($name)
        {
            $name = strtolower($name);

            if (in_array($name, $ignoredAttributes))
            {
                return null;
            }

            return $this -> attributes[$type]->get($name, $default);
        }
        else
        {
            if ($returnType == 'registry')
            {
                return $this -> attributes[$type];
            }
            elseif ($returnType == 'array')
            {
                return $this -> attributes[$type]->toArray();
            }
            else
            {
                return ' '.$this -> attributes[$type]->toString('ini');
            }
        }
    }

    public function setVariable($variable, $value)
    {
        $this->vars[$variable] = $value;
    }

    public function getVariable($variable)
    {
        if(isset($this -> vars[$variable]) && $value = $this -> vars[$variable]){
            return $value;
        }
        return false;
    }

    protected function parseDefaultValues($defaultValues)
    {
        if(!$this -> multiple_option) {
            return (string) $defaultValues;
        }

        if ($defaultValues === "")
        {
            return "";
        }
        elseif (is_numeric($defaultValues))
        {
            return $defaultValues;
        }
        elseif (is_string($defaultValues))
        {
            if (json_decode($defaultValues))
            {
                return json_decode($defaultValues);
            }
            elseif (strpos($defaultValues, "|"))
            {
                return explode("|", $defaultValues);
            }

            else
            {
                return $defaultValues;
            }
        }

        else
        {
            return $defaultValues;
        }
    }

    public function isPublished()
    {
        $storeId = md5(__METHOD__ . "::" . $this->id);
        if (!isset(self::$cache[$storeId]))
        {
            if (!$this->published)
            {
                self::$cache[$storeId] = false;

                return self::$cache[$storeId];
            }

            if($this -> groupid){
                if($fieldGroupObj = ExtraFieldsFrontHelper::getFieldGroupsById($this->groupid)){
                    self::$cache[$storeId] = false;
                    foreach($fieldGroupObj as $fieldgroup){
                        if($fieldgroup -> published){
                            self::$cache[$storeId] = true;
                            break;
                        }
                    }
                    return self::$cache[$storeId];
                }
            }

            self::$cache[$storeId] = true;

            return self::$cache[$storeId];
        }

        return self::$cache[$storeId];
    }

    public function onSave($data)
    {
        if($this -> multiple_option) {

            $value = $data['value'];
            if ($value) {
                if(!$this -> multiple) {
                    $default = $value['default'];
                    unset($value['default']);
                    if (isset($value[$default]['value'])) {
                        $value[$default]['default'] = 1;
                    } else {
                        $value[0]['default'] = 1;
                    }
                    $value = array_values($value);
                }

                $i = 0;
                foreach ($value AS $key => &$val) {

                    if(trim($val['text']) != '' && $val['value'] == ''){
                        $val['value']   = $val['text'];
                    }

                    if (($val["value"] == "" && $i > 0)) {
                        unset($val[$key]);
                    } else {
                        $value[$key]["value"] = str_replace(array("|", ","), "", trim($val["value"]));
                    }

                    $i++;
                }

                $data['value'] = !empty($value) ? array_values($value) : $data['value'];
            }
        }

        return $data;
    }

    protected function prepareFieldValue($value = '')
    {
        if (is_array($value))
        {
            $value = implode("|", $value);
        }

        if (is_object($value))
        {
            $value = json_encode($value);
        }

        return $value;
    }


    public function onSaveArticleFieldValue($value)
    {
        if (!$this -> article_id)
        {
            return false;
        }

        $_value = $value;

        // Set default value if the field can't edit value from article
        $user   = Factory::getApplication()->getIdentity();
        if(!$user -> authorise('core.edit.value', 'com_tz_portfolio.field.'.(int) $this -> id)
            && (!$user -> authorise('core.edit.value.own', 'com_tz_portfolio.field.'.$this -> id)
                || ($user -> authorise('core.edit.value.own', 'com_tz_portfolio.field.'.$this -> id)
                    && $this -> field -> created_by != $user -> id))){
            $_value = $this -> getDefaultValues();
        }

        $_value = $this -> prepareFieldValue($_value);

        // Store field value with the article
        $db         = Factory::getContainer()->get(DatabaseInterface::class);
        $query      = $db -> getQuery(true);
        $result     = true;
        $table_name = '#__tz_portfolio_field_content_map';
        $query      -> select('m.*');
        $query      -> from($table_name.' AS m');
        $query      -> where('m.fieldsid = '.$this -> id);
        $query      -> where('m.contentid = ' . $this -> article_id);

        $db         -> setQuery($query);

        $countData  = $db -> loadResult();
        if($countData > 0){

            if($groupid    = ExtraFieldsFrontHelper::getFieldGroupsByArticleId($this -> article_id)) {
                $groupid = ArrayHelper::getColumn($groupid, 'id');
                if(count($groupid)){
                    $query -> join('INNER', '#__tz_portfolio_field_fieldgroup_map AS fm ON fm.fieldsid = m.fieldsid');
                    $query -> where('fm.groupid IN('.implode(',', $groupid).')');
                }
            }

            $db         -> setQuery($query);

            $countGData  = $db -> loadResult();

            $query  -> clear();
            if($_value !== "" && !is_null($_value) && $countGData > 0) {
                $query->update($table_name);
                $query->set('value = ' . $db->quote($_value));
                $query->where('fieldsid = ' . $this -> id);
                $query->where('contentid = ' . $this -> article_id);
                $db->setQuery($query);
                $result = $db->execute();
            }else{
                $query -> delete($table_name);
                $query -> where('fieldsid = '.$this -> id);
                $query->where('contentid = ' . $this -> article_id);
                $db->setQuery($query);
                $result = $db->execute();
            }
        }else{
            if($_value !== "" && !is_null($_value)) {
                $query  -> clear();
                $query->insert($table_name);
                $query->columns('fieldsid, contentid, value, ordering');
                $query->values($this->id . ',' . $this -> article_id . ',' . $db -> quote($_value).', 0');
                $db->setQuery($query);
                $result = $db->execute();
            }
        }

        return $result;
    }

    protected function removeDefaultOption($options){
        if($options && is_array($options)){
            foreach($options as $i => &$option){
                if(isset($option ->default) && $option ->default){
                    unset($options[$i] ->default);
                }
            }
        }
        return $options;
    }

    public function getSearchName(){
        if($this -> multiple){
            return 'fields['.$this -> id.'][]';
        }
        return 'fields['.$this -> id.']';
    }

    public function getSearchId(){
        return 'fields_'.$this -> id;
    }

    public function getSearchInput($defaultValue = '')
    {
        if (!$this->isPublished())
        {
            return '';
        }

        if ($this->getAttribute('type', '', 'search') == '')
        {
            $this->setAttribute('type', 'text', 'search');
        }

        if ((int) $this->params->get('size', 32))
        {
            $this->setAttribute('size', (int) $this->params->get('size', 32), 'search');
        }

        if(isset($this -> dataSearch[$this -> id])){
            $defaultValue  = $this -> dataSearch[$this -> id];
        }

        $this->setVariable('defaultValue', $defaultValue);
        // The value comes from the request: escape it before it becomes an HTML attribute
        $this -> setAttribute('value', is_string($defaultValue)
            ? htmlspecialchars($defaultValue, ENT_COMPAT, 'UTF-8') : $defaultValue, 'search');

        $value      = !is_null($defaultValue) ? $defaultValue : $this->value;
        if($this -> multiple){
            $value  = (array) $value;
        }

        if($this -> multiple_option) {
            $options    = $this->getFieldValues();

            $this->setVariable('options', $options);
        }
        $this->setVariable('value', $value);

        if($html = $this -> loadTmplFile('searchinput')){
            return $html;
        }

        $html   = '<label class="form-label">'.htmlspecialchars((string) $this -> getTitle(), ENT_COMPAT, 'UTF-8').'</label>';

        $this -> setAttribute('class', 'form-control', 'search');

        $html  .= '<input name="'.$this -> getSearchName().'" id="'.$this -> getSearchId().'" '
            .($this -> isRequired()?' required=""':''). $this->getAttribute(null, null, 'search') .'/>';

        return $html;
    }

    public function onSearch(&$query, &$where, $search, $forceModifyQuery = false){
        if ($search === '' || empty($search) || !$this -> isPublished())
        {
            return '';
        }

        if ($search || $forceModifyQuery)
        {
            $query -> join('LEFT', '#__tz_portfolio_field_content_map AS field_values_'.$this -> id
                . ' ON (c.id = field_values_' . $this -> id . '.contentid AND field_values_' . $this -> id
                . '.fieldsid = ' . $this -> id . ')');
        }

        $db     = Factory::getContainer()->get(DatabaseInterface::class);

        if (is_string($search))
        {
            $where[] = $this->fieldvalue_column . ' LIKE ' . $db->quote('%' . $db->escape($search, true) . '%', false);
        }elseif(is_array($search) && count($search)){
            $_where = array();
            foreach ($search AS $value)
            {
                if ($value !== '')
                {
                    if($this -> multiple_option){
                        $_where[] = "( " . $this->fieldvalue_column . " = " . $db->quote($value) .
                            " OR " . $this->fieldvalue_column . " LIKE '" . $db->escape($value, true) . "|%'" .
                            " OR " . $this->fieldvalue_column . " LIKE '%|" . $db->escape($value, true) . "|%'" .
                            " OR " . $this->fieldvalue_column . " LIKE '%|" . $db->escape($value, true) . "' )";
                    }else {
                        $_where[] = $this->fieldvalue_column . ' = ' . $db->quote($value);
                    }
                }
            }

            if (!empty($_where))
            {


                $where[] = '(' . implode(" OR ", $_where) . ')';
            }
        }
    }

    /**
     * The texts of a stored value for the keyword search and Smart Search. A field that does not
     * store plain text returns what the visitor reads, or an empty array when there is nothing to find.
     *
     * @param   mixed  $value  The stored value
     *
     * @return  string[]|null  Null to use the stored value without markup
     */
    public function getSearchTexts($value)
    {
        return null;
    }

    /**
     * The SQL expression that holds the text of a stored value, for the keyword search.
     *
     * @param   string  $column  The column of the stored value
     *
     * @return  string  Empty when the field has no text to find
     */
    public function getSearchColumn(string $column)
    {
        return $column;
    }

    public function prepareForm(&$form, $data){
        $name       = $form -> getName();
        $path       = Path::clean(COM_TZ_PORTFOLIO_ADDON_PATH.'/'.$this -> group.'/'.$this -> type );
        $viewName   = str_replace('com_tz_portfolio.', '', $name);

        Form::addFormPath($path . '/admin/forms');
        Form::addFormPath($path . '/admin/models/forms');
        Form::addFormPath($path . '/admin/model/form');

        if($name == 'com_tz_portfolio.article' || $name == 'com_tz_portfolio.category') {
            // admin/forms/views/<view>.xml, like the other add-ons; the two older folders still work
            foreach(array('/admin/forms/views/', '/admin/models/forms/', '/admin/models/form/') as $folder){
                $file   = Path::clean($path.$folder.$viewName.'.xml');
                if(is_file($file)){
                    $form -> loadFile($file, false);
                    break;
                }
            }
        }
    }

    public function getImage($full_path = true){
        if($src = $this -> images){
            if(method_exists('Joomla\CMS\HTML\HTMLHelper', 'cleanImageURL')){
                if(($img = HTMLHelper::_('cleanImageURL', $src)) && isset($img -> url)){
                    if($full_path){
                        return Uri::root().$img -> url;
                    }else{
                        return $img -> url;
                    }
                }
            }

            if($full_path){
                $src    = Uri::root().$src;
            }

            return $src;
        }
        return null;
    }

    public function hasImage(){
        if(!empty($this -> getImage()) && $this -> params -> get('show_image',1)){
            return true;
        }
        return false;
    }

    protected function __initValue(){
        $value = $this->getDefaultValues();

        if ($this->article_id)
        {
            $value       = $this->getValue();
        }
        if(!empty($value)) {
            $value = $this->parseDefaultValues($value);
        }
        $this -> value  = $value;
    }
}