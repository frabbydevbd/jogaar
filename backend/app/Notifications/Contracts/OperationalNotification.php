<?php

namespace App\Notifications\Contracts;

/**
 * Marker for notifications that are part of running the site (e.g. a new
 * submission waiting for an admin), not updates about the recipient's own
 * content. SafeNotifier sends their e-mail even when the recipient has
 * turned notification e-mails off, and they carry no unsubscribe link.
 */
interface OperationalNotification {}
