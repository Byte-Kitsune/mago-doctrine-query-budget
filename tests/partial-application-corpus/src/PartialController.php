<?php
namespace PartialApplication;
use Doctrine\DBAL\Connection;
function lookup(Connection $db, int $id): void { $db->executeQuery('SELECT 1'); }
function identity(int $id, int $offset): int { return $id; }
final class Repository {
    public function __construct(private Connection $db) {}
    public function find(int $id, bool $lock): void { $this->db->executeQuery('SELECT 1'); }
    public function count(): int { $this->db->executeQuery('SELECT 1'); return 1; }
}
final class PartialController {
    public function __construct(private Connection $db, private Repository $repository) {}
    private static function load(Connection $db, int $id): void { $db->executeQuery('SELECT 1'); }
    public function plain(): void { $this->db->executeQuery('SELECT 1'); }
    public function created(): void { $find = $this->repository->find(?, true); }
    public function createdWithVariadic(): void { $find = $this->repository->find(1, ...); }
    public function creationArguments(): void { $find = $this->repository->find($this->repository->count(), ?); }
    public function invoked(): void { $find = $this->repository->find(?, true); $find(1); $find(2); }
    public function argumentsRunOnce(): void { $find = $this->repository->find($this->repository->count(), ?); $find(true); $find(false); }
    public function pipeMethod(): void { 1 |> $this->repository->find(?, false); }
    public function pipeFunction(): void { $this->db |> lookup(?, 1); }
    public function pipeStatic(): void { $this->db |> self::load(?, 1); }
    public function pipeNamed(): void { $this->db |> lookup(id: 1, db: ?); }
    public function pipeChain(): void { 1 |> identity(?, 2) |> $this->repository->find(?, true); }
    public function pipeSource(): void { $this->repository->count() |> $this->repository->find(?, true); }
    public function mapped(): void { \array_map($this->repository->find(?, true), [1, 2, 3]); }
    public function variadicInvoked(): void { $find = $this->repository->find(1, ...); $find(true); }
}
