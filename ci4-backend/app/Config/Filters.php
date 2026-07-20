<?php

namespace Config;

use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Router\RouteFilter;

class Filters extends BaseFilters
{
    /**
     * Configures aliases for Filter classes to
     * make reading things nicer and simpler.
     *
     * @var array<string, class-string|list<class-string>> [filter_name => classname]
     *                                                     or [filter_name => [classname1, classname2]]
     */
    public array $aliases = [
        'csrf'     => \CodeIgniter\Filters\CsrfFilter::class,
        'toolbar'  => \CodeIgniter\Filters\DebugToolbar::class,
        'honeypot' => \CodeIgniter\Filters\HoneypotFilter::class,
        'invalidchars' => \CodeIgniter\Filters\InvalidChars::class,
        'secureheaders' => \CodeIgniter\Filters\SecureHeaders::class,
        'forcehttps' => \CodeIgniter\Filters\ForceHTTPS::class,
        'pagecache' => \CodeIgniter\Filters\PageCache::class,
        'performanceoptimizer' => \CodeIgniter\Filters\PerformanceOptimizer::class,
        'cors'     => \App\Filters\CorsFilter::class,
        'jwt'      => \App\Filters\JwtFilter::class,
        'role'     => \App\Filters\RoleFilter::class,
    ];

    /**
     * List of special required filters.
     *
     * The filters listed here are special required filters that will be
     * always applied when the corresponding method is called.
     *
     * @var array<string, array<string, string>>
     */
    public array $required = [
        'before' => [
            'forcehttps' => ['except' => ['api/*']],
        ],
        'after' => [
            'pagecache',
            'performanceoptimizer',
        ],
    ];

    /**
     * List of filter aliases by ruleset.
     *
     * @var array<string, array<string, array<string, string>>>
     */
    public array $filtersets = [];

    /**
     * Returns the filter settings for the given route.
     *
     * @param string $route The route to get filter settings for
     *
     * @return array The filter settings for the route
     */
    public function getFilterSettings(string $route): array
    {
        return [];
    }
}
