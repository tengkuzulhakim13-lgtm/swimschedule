<?php

namespace App\Exceptions;

use RuntimeException;

/** A class cannot be added to the booking wizard's selection; the message says why. */
class SessionSelectionRefused extends RuntimeException {}
