<?php

namespace App\Console\Commands;

use App\Models\Sensor;
use App\Services\WebhookDispatcher;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class CheckOfflineSensors extends Command
{
    protected $signature = 'sensors:check-offline';
    protected $description = 'Mark silent sensors offline and send sensor.offline webhook (once per outage)';

    public function handle(): int
    {
        $count = 0;

        $this->silentSensors()
            ->with('tenant')
            ->chunkById(100, function ($sensors) use (&$count) {
                foreach ($sensors as $sensor) {
                    if ($this->markOffline($sensor)) {
                        $count++;
                    }
                }
            });

        $this->info("Sensors marked offline: {$count}");

        return self::SUCCESS;
    }

    /**
     * Scheduler-এ কোনো tenant বাঁধা থাকে না, তাই সব tenant-এর সেন্সর দেখতে scope বন্ধ।
     * last_seen_at null মানে সেন্সর এখনও একবারও ডাটা পাঠায়নি, তাদের offline ধরছি না।
     */
    private function silentSensors(): Builder
    {
        return Sensor::withoutGlobalScopes()
            ->where('is_offline', false)
            ->whereNotNull('last_seen_at')
            ->whereRaw(
                'last_seen_at < DATE_SUB(?, INTERVAL offline_after_minutes MINUTE)',
                [now()->toDateTimeString()]
            );
    }

    private function markOffline(Sensor $sensor): bool
    {
        // একই শর্তসহ update: দুটো scheduler একসাথে চললেও, বা এর মধ্যে নতুন রিডিং এলেও
        // শুধু একজনের কাছেই 1 ফেরত আসবে
        $changed = $this->silentSensors()
            ->where('id', $sensor->id)
            ->update(['is_offline' => true]);

        if ($changed === 0) {
            return false;
        }

        app()->instance('tenant', $sensor->tenant);

        try {
            WebhookDispatcher::dispatch('sensor.offline', [
                'sensor_uid'            => $sensor->sensor_uid,
                'sensor_name'           => $sensor->name,
                'last_seen_at'          => $sensor->last_seen_at->toIso8601String(),
                'offline_after_minutes' => $sensor->offline_after_minutes,
                'detected_at'           => now()->toIso8601String(),
            ]);
        } finally {
            app()->forgetInstance('tenant');
        }

        return true;
    }
}