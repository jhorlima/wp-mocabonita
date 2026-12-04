<?php

namespace MocaBonita\tools;

use MocaBonita\MocaBonita;

/**
 *
 * Collection of CSS and JavaScript files to enqueue in WordPress.
 *
 * Assets can belong to WordPress as a whole, to the plugin (only on its pages), to a page or to a shortcode.
 *
 * @author    Jhordan Lima <jhorlima@icloud.com>
 * @category  WordPress
 * @package   \MocaBonita\tools
 *
 * @copyright Jhordan Lima 2017
 * @copyright Divisão de Projetos e Desenvolvimento - DPD
 * @copyright Núcleo de Tecnologia da Informação - NTI
 * @copyright Universidade Estadual do Maranhão - UEMA
 *
 */
class MbAsset
{
    /**
     * CSS array
     *
     * @var string[]
     */
    protected $css = [];

    /**
     * Javascript array
     *
     * @var array[]
     */
    protected $js = [];

    /**
     * Stored hook enqueue
     *
     * @var string
     */
    protected $actionEnqueue;

    /**
     * Get css
     *
     * @return string[]
     */
    public function getCss()
    {
        return $this->css;
    }

    /**
     * Set css
     *
     * @param string $cssPath
     *
     * @return MbAsset
     */
    public function setCss($cssPath)
    {
        $this->css[] = $cssPath;

        return $this;
    }

    /**
     * Get Js
     *
     * @return array[]
     */
    public function getJs()
    {
        return $this->js;
    }

    /**
     * Merge MbAsset
     *
     * @param MbAsset $mbAsset
     * @param boolean $priory
     */
    public function mergeAsset(MbAsset $mbAsset, $priory = false)
    {
        if($priory) {
            $this->css = $mbAsset->getCss() + $this->css;
            $this->js = $mbAsset->getJs() + $this->js;
        } else {
            $this->css = $this->css + $mbAsset->getCss();
            $this->js = $this->js + $mbAsset->getJs();
        }
    }

    /**
     * Set Javascript
     *
     * @param string      $jsPath
     * @param bool        $inTheFooter
     * @param double|bool $version
     *
     * @return MbAsset
     */
    public function setJs($jsPath, $inTheFooter = true, $version = false)
    {
        $this->js[] = [
            'path'    => $jsPath,
            'footer'  => (bool)$inTheFooter,
            'version' => $version,
        ];

        return $this;
    }

    /**
     * Send assets to wordpress
     *
     * @param string $pageSlug
     * @param bool   $isShortcode
     *
     * @return void
     */
    public function runAssets($pageSlug, $isShortcode = false)
    {
        $cssList = $this->css;
        $jsList = $this->js;

        MbWPActionHook::addActionCallback($this->getActionEnqueue(), function () use ($pageSlug, $cssList, $jsList) {
            foreach ($cssList as $i => $css) {
                wp_enqueue_style("style_mb_{$pageSlug}_{$i}", $css);
            }

            foreach ($jsList as $i => $js) {
                wp_enqueue_script("script_mb_{$pageSlug}_{$i}", $js['path'], [], $js['version'], $js['footer']);
            }
        });

        if ($isShortcode) {
            MbWPActionHook::doAction($this->getActionEnqueue());
        }
    }

    /**
     * Get action enqueue
     *
     * @return string
     */
    public function getActionEnqueue()
    {
        if (is_null($this->actionEnqueue)) {
            $this->autoEnqueue();
        }

        return $this->actionEnqueue;
    }

    /**
     * Auto Enqueue to wordpress
     *
     * @return void
     */
    protected function autoEnqueue()
    {
        $request = MocaBonita::getInstance()->getMbRequest();

        if ($request->isLoginPage()) {
            $this->actionEnqueue = "login_enqueue_scripts";
        } elseif ($request->isAdmin()) {
            $this->actionEnqueue = "admin_enqueue_scripts";
        } else {
            $this->actionEnqueue = "wp_enqueue_scripts";
        }
    }

    /**
     * Set a type of enqueue
     *
     * @param $typePage
     *
     * @return $this
     */
    public function setActionEnqueue($typePage)
    {
        switch ($typePage) {
            case 'admin' :
                $this->actionEnqueue = "admin_enqueue_scripts";
                break;
            case 'login' :
                $this->actionEnqueue = "login_enqueue_scripts";
                break;
            default :
                $this->actionEnqueue = "wp_enqueue_scripts";
                break;
        }

        return $this;
    }
}