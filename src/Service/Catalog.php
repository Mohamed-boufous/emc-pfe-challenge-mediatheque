<?php

declare(strict_types=1);

namespace App\Service;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;

final class Catalog
{
    public const PAGE_SIZE = 12;

    public function __construct(private Connection $db, private ClockInterface $clock)
    {
    }

    /** @param list<string> $kinds */
    public function search(string $term, array $kinds, int $page): array
    {
        $filter = ['1 = 1'];
        $parameters = [];
        if ($term !== '') {
            $pattern = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $filter[] = <<<'SQL'
                (w.title LIKE :title ESCAPE '!' OR EXISTS (
                    SELECT 1 FROM edition e LEFT JOIN contribution a ON a.edition_id = e.id
                    WHERE e.work_id = w.id AND (e.isbn LIKE :isbn ESCAPE '!' OR a.name LIKE :name ESCAPE '!')
                ))
                SQL;
            $parameters += ['title' => $pattern, 'isbn' => $pattern, 'name' => $pattern];
        }
        if ($kinds !== []) {
            $filter[] = 'w.kind IN (:kinds)';
            $parameters['kinds'] = $kinds;
        }

        $where = implode(' AND ', $filter);
        $types = $kinds !== [] ? ['kinds' => ArrayParameterType::STRING] : [];
        $total = (int) $this->db->fetchOne('SELECT COUNT(*) FROM work w WHERE '.$where, $parameters, $types);
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * self::PAGE_SIZE;
        $works = $this->db->fetchAllAssociative(
            'SELECT w.id, w.title, w.kind, w.summary, (SELECT e.cover_url FROM edition e WHERE e.work_id = w.id AND e.cover_url IS NOT NULL ORDER BY e.id LIMIT 1) AS cover_url '
            .'FROM work w WHERE '.$where.' ORDER BY w.title, w.id LIMIT '.self::PAGE_SIZE.' OFFSET '.$offset,
            $parameters,
            $types,
        );

        if ($works !== []) {
            $available = $this->db->fetchAllKeyValue(
                'SELECT e.work_id, COUNT(*) FROM copy c JOIN edition e ON e.id = c.edition_id WHERE e.work_id IN (:ids) AND '.self::onShelf().' GROUP BY e.work_id',
                ['ids' => array_column($works, 'id'), 'instant' => $this->now()],
                ['ids' => ArrayParameterType::INTEGER],
            );
            foreach ($works as &$work) {
                $work['available'] = (int) ($available[$work['id']] ?? 0);
            }
            unset($work);
        }

        return ['works' => $works, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function detail(int $id): ?array
    {
        $work = $this->db->fetchAssociative('SELECT id, title, kind, summary FROM work WHERE id = ?', [$id]);
        if ($work === false) {
            return null;
        }
        $editions = $this->db->fetchAllAssociative('SELECT id, isbn, publisher, cover_url FROM edition WHERE work_id = ? ORDER BY id', [$id]);
        $contributors = $this->db->fetchAllAssociative('SELECT a.edition_id, a.name, a.role FROM contribution a JOIN edition e ON e.id = a.edition_id WHERE e.work_id = ? ORDER BY a.id', [$id]);
        $byEdition = [];
        foreach ($contributors as $contributor) {
            $byEdition[$contributor['edition_id']][] = $contributor;
        }
        foreach ($editions as &$edition) {
            $edition['contributors'] = $byEdition[$edition['id']] ?? [];
        }
        unset($edition);

        $sites = $this->db->fetchAllAssociative(
            'SELECT s.name, COUNT(*) AS copies, SUM(CASE WHEN '.self::onShelf().' THEN 1 ELSE 0 END) AS available '
            .'FROM copy c JOIN edition e ON e.id = c.edition_id JOIN site s ON s.id = c.site_id '
            .'WHERE e.work_id = :work GROUP BY s.id, s.name ORDER BY s.name',
            ['work' => $id, 'instant' => $this->now()],
        );

        return $work + ['editions' => $editions, 'sites' => $sites];
    }

    private static function onShelf(): string
    {
        return <<<'SQL'
            c.physical_state = 'good'
            AND NOT EXISTS (SELECT 1 FROM loan l WHERE l.copy_id = c.id AND l.closed_at IS NULL)
            AND NOT EXISTS (SELECT 1 FROM reservation r WHERE r.held_copy_id = c.id AND r.resolved_at IS NULL AND r.expires_at > :instant)
            SQL;
    }

    private function now(): string
    {
        return $this->clock->now()->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
