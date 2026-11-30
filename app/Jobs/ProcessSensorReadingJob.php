<?php

namespace App\Jobs;

use App\Models\Alert;
use App\Models\AlertRule;
use App\Models\Reading;
use App\Models\Sensor;
use App\Models\Tenant;
use App\Services\WebhookDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ProcessSensorReadingJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public int $tenantId,
        public string $sensorUid,
        public float $value,
        public string $recordedAt, 
    )
    {
        $this->onQueue('readings');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $tenant = Tenant::find($this->tenantId);

        if (! $tenant) {
            return;
        }

        app()->instance('tenant', $tenant);

        try {
            $this->process();
        } finally {
            app()->forgetInstance('tenant');
        }
    }

    private function process(): void
    {
        $sensor = Sensor::where('sensor_uid', $this->sensorUid)->first();

        if (! $sensor) {
            return;
        }

        $recordedAt = Carbon::parse($this->recordedAt)->utc();
        $sensor->update(['last_seen_at' => now(), 'is_offline' => false]);

        DB::transaction(function () use ($sensor, $recordedAt) {
            $inserted = Reading::insertOrIgnore([[
                'tenant_id'   => $this->tenantId,
                'sensor_id'   => $sensor->id,
                'value'       => $this->value,
                'recorded_at' => $recordedAt->format('Y-m-d H:i:s'),
                'created_at'  => now()->format('Y-m-d H:i:s'),
            ]]);

            if ($inserted === 0) {
                return;
            }

            $rules = AlertRule::where('sensor_id', $sensor->id)
                ->lockForUpdate()
                ->get();

            foreach ($rules as $rule) {
                $this->evaluate($rule, $sensor, $recordedAt);
            }
        });
    }

    private function evaluate(AlertRule $rule, Sensor $sensor, Carbon $at): void
    {
        if ($rule->last_processed_at && $at->lte($rule->last_processed_at)) {
            return;
        }

        $breached = $rule->condition === '>'
            ? $this->value > $rule->threshold
            : $this->value < $rule->threshold;

        if ($breached) {
            if ($rule->breach_started_at === null) {
                $rule->breach_started_at = $at;
            }

            $elapsedSeconds = $at->timestamp - $rule->breach_started_at->timestamp;

            if ($rule->current_state !== 'ALERTING'
                && $elapsedSeconds >= $rule->duration_minutes * 60) {

                $rule->current_state = 'ALERTING';

                $alert = Alert::create([
                    'alert_rule_id'   => $rule->id,
                    'sensor_id'       => $sensor->id,
                    'triggered_value' => $this->value,
                    'started_at'      => $at,
                ]);

                WebhookDispatcher::dispatch('alert.triggered', [
                    'alert_id'          => $alert->id,
                    'sensor_uid'        => $sensor->sensor_uid,
                    'sensor_name'       => $sensor->name,
                    'condition'         => $rule->condition,
                    'threshold'         => $rule->threshold,
                    'duration_minutes'  => $rule->duration_minutes,
                    'triggered_value'   => $this->value,
                    'breach_started_at' => $rule->breach_started_at->toIso8601String(),
                    'triggered_at'      => $at->toIso8601String(),
                ]);
            }
        } else {
            $rule->breach_started_at = null;

            if ($rule->current_state === 'ALERTING') {
                $rule->current_state = 'RESOLVED';

                $alert = Alert::where('alert_rule_id', $rule->id)
                    ->whereNull('resolved_at')
                    ->latest('id')
                    ->first();

                $alert?->update(['resolved_at' => $at]);

                WebhookDispatcher::dispatch('alert.resolved', [
                    'alert_id'       => $alert?->id,
                    'sensor_uid'     => $sensor->sensor_uid,
                    'sensor_name'    => $sensor->name,
                    'current_value'  => $this->value,
                    'resolved_at'    => $at->toIso8601String(),
                ]);
            }
        }

        $rule->last_processed_at = $at;
        $rule->save();
    }
}
