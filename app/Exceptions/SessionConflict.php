<?php

namespace App\Exceptions;

use RuntimeException;

/** A class session was not saved because it overlaps another for the same instructor or pool (K1); the message names it. */
class SessionConflict extends RuntimeException {}
