<?php

namespace MocaBonita\tools\eloquent;

use Illuminate\Support\Facades\Facade;

/**
 * Static facade for the $wpdb based connection (MbDatabaseManager).
 *
 * Example: MbDatabase::table('wp_options')->where('option_name', 'siteurl')->first();
 *
 * @author    Jhordan Lima <jhorlima@icloud.com>
 * @category  WordPress
 * @package   \MocaBonita\tools\eloquent
 *
 * @copyright Jhordan Lima 2017
 * @copyright Divisão de Projetos e Desenvolvimento - DPD
 * @copyright Núcleo de Tecnologia da Informação - NTI
 * @copyright Universidade Estadual do Maranhão - UEMA
 *
 *
 * @see       \Illuminate\Database\DatabaseManager
 * @see       \Illuminate\Database\Connection
 */
class MbDatabase extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return MbDatabaseManager
     */
    protected static function getFacadeAccessor()
    {
        return MbDatabaseManager::getInstance();
    }
}