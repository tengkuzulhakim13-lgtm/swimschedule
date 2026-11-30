<?php

namespace App\Exceptions;

use RuntimeException;

/** Confirming a booking (H5) was refused; the transaction rolled back and the message says why. */
class BookingRefused extends RuntimeException {}
