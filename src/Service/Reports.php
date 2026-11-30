<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Copy;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;

final class Reports
{
    public function __construct(private Connection $db, private ClockInterface $clock)
    {
    }

    public function circulation(int $days): array
    {
        $end = $this->clock->now()->setTimezone(new \DateTimeZone('UTC'));
        $start = $end->modify(sprintf('-%d days', $days));
        $window = ['start' => $start->format('Y-m-d H:i:s'), 'end' => $end->format('Y-m-d H:i:s')];
        $period = 'l.borrowed_at >= :start AND l.borrowed_at <= :end';
        $scope = ' FROM loan l JOIN copy c ON c.id = l.copy_id JOIN edition e ON e.id = c.edition_id JOIN work w ON w.id = e.work_id';
        $loans = (int) $this->db->fetchOne('SELECT COUNT(*) FROM loan l WHERE '.$period, $window);
        $copies = (int) $this->db->fetchOne('SELECT COUNT(*) FROM copy WHERE physical_state = ?', [Copy::GOOD]);
        $top = $this->db->fetchAllAssociative(
            'SELECT w.id, w.title, COUNT(*) AS loans'.$scope.' WHERE '.$period.' GROUP BY w.id, w.title ORDER BY loans DESC, w.title, w.id LIMIT 10',
            $window,
        );
        $never = <<<'SQL'
             FROM work w
             WHERE EXISTS (SELECT 1 FROM edition e JOIN copy c ON c.edition_id = e.id WHERE e.work_id = w.id)
               AND NOT EXISTS (
                   SELECT 1 FROM edition e JOIN copy c ON c.edition_id = e.id JOIN loan l ON l.copy_id = c.id
                   WHERE e.work_id = w.id
               )
            SQL;

        return [
            'days' => $days,
            'start' => $start,
            'end' => $end,
            'loans' => $loans,
            'copies' => $copies,
            'rotation' => $copies === 0 ? null : $loans / $copies,
            'top' => $top,
            'neverTotal' => (int) $this->db->fetchOne('SELECT COUNT(*)'.$never),
            'never' => $this->db->fetchAllAssociative('SELECT w.id, w.title'.$never.' ORDER BY w.title, w.id LIMIT 20'),
        ];
    }
}
