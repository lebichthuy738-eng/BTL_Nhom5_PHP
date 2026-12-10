<?php
/** A filtered read query shared by the list, its totals and its export. */
final class ListQuery
{
    private array $conditions = [];
    private array $params = [];

    public function __construct(private string $fields, private string $source, private string $order) {}

    public function where(string $predicate, ...$values): void
    {
        $this->conditions[] = '(' . $predicate . ')';
        array_push($this->params, ...$values);
    }

    private function source(): string
    {
        return ' FROM ' . $this->source . ($this->conditions ? ' WHERE ' . implode(' AND ', $this->conditions) : '');
    }

    public function rows(): Generator
    {
        $st = Database::pdo()->prepare('SELECT ' . $this->fields . $this->source() . ' ORDER BY ' . $this->order);
        $st->execute($this->params);
        while ($row = $st->fetch()) yield $row;
    }

    public function page(string $prefix = '', string $aggregates = ''): array
    {
        $pdo = Database::pdo();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();
        try {
            $page = $this->readPage($prefix, $aggregates);
            if ($ownsTransaction) $pdo->commit();
            return $page;
        } catch (Throwable $error) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    private function readPage(string $prefix, string $aggregates): array
    {
        $stats = Database::one('SELECT COUNT(*) AS total' . $aggregates . $this->source(), $this->params);
        $total = (int) $stats['total'];
        $sizeKey = $prefix . 'size';
        $pageKey = $prefix . 'page';
        $size = (int) get($sizeKey, 10);
        if (!in_array($size, [10, 20, 50], true)) $size = 10;
        $pages = max(1, (int) ceil($total / $size));
        $number = min($pages, max(1, (int) get($pageKey, 1)));
        $st = Database::pdo()->prepare('SELECT ' . $this->fields . $this->source() . ' ORDER BY ' . $this->order . ' LIMIT ? OFFSET ?');
        foreach ($this->params as $i => $value) $st->bindValue($i + 1, $value);
        $st->bindValue(count($this->params) + 1, $size, PDO::PARAM_INT);
        $st->bindValue(count($this->params) + 2, ($number - 1) * $size, PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll();
        return compact('rows', 'total', 'stats', 'size', 'number', 'pages', 'sizeKey', 'pageKey');
    }
}
