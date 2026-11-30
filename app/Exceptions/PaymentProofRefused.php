<?php

namespace App\Exceptions;

use RuntimeException;

/** A proof of transfer was not saved (the payment is no longer waiting for one); nothing changed. */
class PaymentProofRefused extends RuntimeException {}
