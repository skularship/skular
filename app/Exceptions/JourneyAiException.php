<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a Kenali Diri, essay or track AI request is refused or fails; the message is safe to show.
 */
class JourneyAiException extends RuntimeException {}
