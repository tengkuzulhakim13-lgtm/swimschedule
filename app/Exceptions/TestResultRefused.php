<?php

namespace App\Exceptions;

use RuntimeException;

/** Pass or Not passed cannot be ticked on this booking; the message says why. */
class TestResultRefused extends RuntimeException {}
