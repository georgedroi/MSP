<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * An order the To ship page will not ship, with a message the admin can read and act on.
 */
class ShipmentRefusedException extends RuntimeException {}
