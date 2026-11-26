<?php

namespace App\Exceptions;

use RuntimeException;

/** A booking cannot move to the chosen class (cancelled, full, missing, or the swimmer is already on it). The message says why. */
class BookingMoveRefused extends RuntimeException {}
