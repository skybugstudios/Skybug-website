<?php

declare(strict_types=1);

namespace Skybug;

/** Someone else saved the same section after this editor was opened. */
final class Conflict extends \RuntimeException
{
}
