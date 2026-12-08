<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A sentence could not be turned into speech: Piper or a voice is not installed, or Piper failed.
 */
class SpeechUnavailableException extends RuntimeException {}
