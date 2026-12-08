<?php

namespace App\Console\Commands;

use App\Support\IpLookup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/** Checks from the server that the IP location service is reachable: php artisan it2000:ip-lookup 5.160.10.20 */
class IpLookupCommand extends Command
{
    protected $signature = 'it2000:ip-lookup {ip : a public IP address}';

    protected $description = 'Looks up the approximate location and ISP of an IP (tests the services used on the admin order page)';

    public function handle(): int
    {
        $ip = (string) $this->argument('ip');
        if (! IpLookup::isPublic($ip)) {
            $this->error('Not a public IP address.');

            return self::FAILURE;
        }
        Cache::forget('ip_lookup_failed:'.$ip);
        $geo = IpLookup::lookup($ip);
        if (! $geo) {
            $this->error('No provider answered ('.implode(', ', (array) config('it2000.ip_lookup.providers')).'). See storage/logs/laravel.log for the reason.');

            return self::FAILURE;
        }
        foreach ($geo as $k => $v) {
            $this->line(str_pad($k, 14).$v);
        }

        return self::SUCCESS;
    }
}
