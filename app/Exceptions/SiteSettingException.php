<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a Pengaturan Situs change is refused; the message is shown to the admin as is.
 */
class SiteSettingException extends RuntimeException {}
