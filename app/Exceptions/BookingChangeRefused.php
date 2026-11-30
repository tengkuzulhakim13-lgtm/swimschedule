<?php

namespace App\Exceptions;

use RuntimeException;

/** A member's reschedule request or cancellation (H7) was refused; nothing changed and the message says why. */
class BookingChangeRefused extends RuntimeException {}
