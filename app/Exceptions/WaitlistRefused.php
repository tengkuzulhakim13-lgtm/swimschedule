<?php

namespace App\Exceptions;

use RuntimeException;

/** Joining a waitlist was refused (K2); the message says why. */
class WaitlistRefused extends RuntimeException {}
