<?php

namespace App\Exceptions;

use RuntimeException;

/** An account cannot be deleted because classes, bookings, payments or certificates refer to it. */
class UserHasHistory extends RuntimeException {}
