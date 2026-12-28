<?php

namespace App\Exceptions;

use RuntimeException;

/** Claude didn't write a reply. */
class NoEmailReply extends RuntimeException {}
