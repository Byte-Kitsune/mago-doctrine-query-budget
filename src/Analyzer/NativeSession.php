<?php

declare(strict_types=1);

namespace ByteKitsune\MagoDoctrineQueryBudget\Analyzer;

use ByteKitsune\MagoNative\Engine;

/**
 * Owns one engine session. A language server analyzes the project again after every edit in the
 * same worker, so sessions must end with the analysis snapshot they were built from.
 */
final class NativeSession
{
    public function __construct(public readonly string $id) {}

    public function __destruct()
    {
        Engine::releaseBudget($this->id);
    }
}
