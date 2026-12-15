<?php

declare(strict_types=1);

namespace ByteKitsune\MagoDoctrineQueryBudget\Analyzer;

use ByteKitsune\MagoNative\Engine;
use Mago\Sdk\Analyzer\Type\NamedObjectType;
use Mago\Sdk\Analyzer\Type\ScalarType;
use Mago\Sdk\Analyzer\Type\ScalarTypeKind;
use Mago\Sdk\Span;

/** Protocol adapter. Conservative query evaluation executes in Rust. */
final class NativeBudget
{
    private static ?Program $loaded = null;

    public static function estimate(Program $program, string $class, string $method, bool $assumeScalar, ?string $function = null): Estimate
    {
        if (!$program->native && self::$loaded !== $program) {
            Engine::initializeBudget([
                'properties' => (object) array_map(static fn (array $values): object => (object) $values, $program->properties),
                'parents' => (object) $program->parents,
                'interfaces' => (object) $program->interfaces,
                'constants' => (object) $program->constants,
                'property_hooks' => (object) $program->propertyHooks,
                'trait_uses' => (object) $program->traitUses,
                'trait_definitions' => (object) $program->traitDefinitions,
                'adapted_traits' => (object) $program->adaptedTraitUses,
                'ambiguous_functions' => (object) $program->ambiguousFunctions,
            ], $program->methods, $program->traitMethods, $program->functions);
            self::$loaded = $program;
        }
        $types = [];
        $callback = static function (array $query) use ($program, &$types): ?array {
            $file = $query['file']; $start = $query['start']; $end = $query['end'];
            if (!is_string($file) || !is_int($start) || !is_int($end) || $start < 0 || $end < $start) throw new \RuntimeException('Invalid native metadata request.');
            $key = $file . ':' . $start . ':' . $end;
            $prefetch = $query['prefetch'] ?? null;
            if (array_key_exists($key, $types) && !is_array($prefetch)) return $types[$key];
            $analysis = $program->analysis->getFile($file);
            if ($analysis === null) return $types[$key] = null;
            if (!is_array($prefetch) || count($prefetch) > 4096) {
                return $types[$key] = self::metadata($analysis->getExpressionType(new Span($start, $end)));
            }
            // One host request answers the requested span and every candidate of the file.
            $spans = [new Span($start, $end)];
            foreach ($prefetch as $candidate) {
                if (!is_array($candidate) || !is_int($candidate[0] ?? null) || !is_int($candidate[1] ?? null) || $candidate[0] < 0 || $candidate[1] < $candidate[0]) throw new \RuntimeException('Invalid native metadata request.');
                $spans[] = new Span($candidate[0], $candidate[1]);
            }
            $resolved = $analysis->getMultipleExpressionTypes($spans);
            $prefetched = [];
            foreach ($spans as $index => $span) {
                $metadata = self::metadata($resolved[$index]);
                $types[$file . ':' . $span->start . ':' . $span->end] = $metadata;
                if ($index > 0) $prefetched[] = [$span->start, $span->end, $metadata['object'] ?? null, $metadata['scalar'] ?? false];
            }
            return ($types[$key] ?? ['object' => null, 'scalar' => false]) + ['prefetched' => $prefetched];
        };
        $estimate = Engine::budget($class, $method, $assumeScalar, $callback, $function, $program->nativeSession);
        return new Estimate($estimate['lower'], $estimate['upper'], $estimate['unknown'], $estimate['cycles']);
    }

    /** @return array{object: ?string, scalar: bool}|null */
    private static function metadata(?\Mago\Sdk\Analyzer\Type $type): ?array
    {
        if ($type === null) return null;
        $object = count($type->atomicTypes) === 1 && $type->atomicTypes[0] instanceof NamedObjectType ? $type->atomicTypes[0]->name : null;
        $scalar = true;
        foreach ($type->atomicTypes as $atomic) {
            if (!$atomic instanceof ScalarType || !in_array($atomic->kind, [ScalarTypeKind::Boolean, ScalarTypeKind::Integer, ScalarTypeKind::Float, ScalarTypeKind::String], true)) $scalar = false;
        }
        return ['object' => $object, 'scalar' => $scalar];
    }
}
