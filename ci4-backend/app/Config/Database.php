<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Database extends BaseConfig
{
    public function __construct()
    {
        parent::__construct();

        // Ensure we have the correct database settings
        if (empty($this->default['database'])) {
            $this->default = [
                'DSN'          => '',
                'hostname'     => env('database.default.hostname', 'localhost'),
                'username'     => env('database.default.username', 'root'),
                'password'     => env('database.default.password', ''),
                'database'     => env('database.default.database', 'reservas_db'),
                'DBDriver'     => env('database.default.DBDriver', 'MySQLi'),
                'DBPrefix'     => env('database.default.DBPrefix', ''),
                'pConnect'     => env('database.default.pConnect', false),
                'DBDebug'      => env('database.default.DBDebug', true),
                'charset'      => env('database.default.charset', 'utf8mb4'),
                'DBCollat'     => env('database.default.DBCollat', 'utf8mb4_unicode_ci'),
                'swapPre'      => '',
                'encrypt'      => env('database.default.encrypt', false),
                'compress'     => false,
                'strictOn'     => false,
                'failover'     => [],
                'port'         => env('database.default.port', 3306),
                'numberConnect' => null,
            ];
        }
    }

    /**
     * This database connection is used when running PHPUnit database tests.
     */
    public array $tests = [
        'DSN'         => '',
        'hostname'    => '127.0.0.1',
        'username'    => '',
        'password'    => '',
        'database'    => ':memory:',
        'DBDriver'    => 'SQLite3',
        'DBPrefix'    => 'db_',
        'pConnect'    => false,
        'DBDebug'     => true,
        'charset'     => 'utf8',
        'DBCollat'    => 'utf8_general_ci',
        'swapPre'     => '',
        'encrypt'     => false,
        'compress'    => false,
        'strictOn'    => false,
        'failover'    => [],
        'port'        => 3306,
        'foreignKeys' => true,
        'busyTimeout' => 1000,
    ];

    public function __get(string $key)
    {
        return $this->{$key} ?? null;
    }
}
