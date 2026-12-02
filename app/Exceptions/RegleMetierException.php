<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Violation d'une règle métier (délai dépassé, inventaire clos, etc.).
 * Le message est en français et destiné à être affiché tel quel.
 */
class RegleMetierException extends RuntimeException {}
