<?php

namespace App\Exceptions;

use RuntimeException;

/** A package with enrolments keeps its number of classes (enrolments read it from the package). */
class PackageClassCountLocked extends RuntimeException {}
