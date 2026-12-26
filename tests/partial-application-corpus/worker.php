<?php

declare(strict_types=1);

use ByteKitsune\MagoDoctrineQueryBudget\QueryBudgetExtension;
use Mago\Sdk\Worker;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

(new Worker(QueryBudgetExtension::create(
    warningThreshold: 100,
    errorThreshold: 200,
    inspectEntrypoints: ['PartialApplication\\PartialController'],
)))->run();
