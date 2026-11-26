<?php

namespace App\Services;

use App\Mail\ErrorAlertMail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Free error monitoring: e-mails ERROR_ALERT_EMAIL when the app reports an
 * unhandled error (404s, validation errors etc. are never reported, so
 * never alerted). Off unless ERROR_ALERT_EMAIL is set. The same error
 * (class + file + line) is sent at most once per 15 minutes, and at most
 * 20 alerts go out per hour, so a broken page can't flood the inbox.
 * Throttling uses the file cache on purpose: if the default cache lives in
 * the database and the database is the thing that broke, the alert must
 * still go out. Sending can never throw — the normal log entry is written
 * regardless.
 * See docs/DEPLOYMENT.md §8.
 */
class ErrorAlertService
{
    protected const PER_ERROR_MINUTES = 15;

    protected const MAX_PER_HOUR = 20;

    protected static bool $sending = false;

    public function report(Throwable $e): void
    {
        $to = config('app.error_alert_to');

        if (empty($to) || self::$sending) {
            return;
        }

        self::$sending = true;

        try {
            $fingerprint = md5(get_class($e).'|'.$e->getFile().'|'.$e->getLine());

            $cache = Cache::store('file');

            if (! $cache->add("error-alert:{$fingerprint}", true, now()->addMinutes(self::PER_ERROR_MINUTES))) {
                return;
            }

            $hourKey = 'error-alerts:'.now()->format('YmdH');
            $cache->add($hourKey, 0, now()->addHours(2));
            if ($cache->increment($hourKey) > self::MAX_PER_HOUR) {
                return;
            }

            $subject = '[Jogaar '.app()->environment().'] '.class_basename($e).': '.Str::limit($e->getMessage(), 90);

            Mail::to($to)->send(new ErrorAlertMail($subject, $this->body($e)));
        } catch (Throwable) {
            // Alerting must never cause a second failure.
        } finally {
            self::$sending = false;
        }
    }

    protected function body(Throwable $e): string
    {
        // A routed request means a web/API call; console commands and queue
        // jobs have a request object without a route.
        $request = app()->bound('request') && request()->route() ? request() : null;
        $trace = implode("\n", array_slice(explode("\n", $e->getTraceAsString()), 0, 15));

        return implode("\n", array_filter([
            'Error:   '.get_class($e),
            'Message: '.$e->getMessage(),
            'Where:   '.$e->getFile().':'.$e->getLine(),
            $request ? 'Request: '.$request->method().' '.$request->fullUrl() : 'Context: console',
            $request?->user() ? 'User id: '.$request->user()->id : null,
            'Time:    '.now()->toDateTimeString().' ('.config('app.timezone').')',
            '',
            "Trace (first 15 frames):\n".$trace,
            '',
            'Same error is not e-mailed again for '.self::PER_ERROR_MINUTES.' minutes. Full details are in the application log.',
        ], fn ($line) => $line !== null));
    }
}
