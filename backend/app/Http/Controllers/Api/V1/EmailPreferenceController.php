<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

/**
 * One-click unsubscribe from the signed link at the bottom of every
 * notification e-mail — works without logging in (the signature proves
 * the link came from us). Turns notification e-mails off and sends the
 * user to the frontend's confirmation page. See docs/NOTIFICATIONS_DESIGN.md.
 */
class EmailPreferenceController extends Controller
{
    public function unsubscribe(User $user): RedirectResponse
    {
        $user->forceFill(['email_notifications' => false])->save();

        return redirect()->away(config('app.frontend_url').'/email-unsubscribed');
    }
}
