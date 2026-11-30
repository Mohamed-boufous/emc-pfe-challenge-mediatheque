<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Isbn;
use App\Entity\Contribution;
use App\Entity\Edition;
use App\Entity\Work;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\Persistence\ManagerRegistry;

final class BookImport
{
    public const MAX_BATCH = 20;

    public function __construct(private ManagerRegistry $doctrine, private OpenLibrary $source)
    {
    }

    /** @param list<string> $inputs */
    public function import(array $inputs, ?int $workId = null): array
    {
        if ($inputs === [] || count($inputs) > self::MAX_BATCH) {
            throw new RuleViolation('Fournissez entre 1 et '.self::MAX_BATCH.' ISBN.');
        }
        if ($workId !== null && (count($inputs) !== 1 || $this->doctrine->getManager()->find(Work::class, $workId) === null)) {
            throw new RuleViolation('Le rattachement exige un ISBN unique et une œuvre existante.');
        }

        $normalized = array_map(Isbn::normalize(...), $inputs);
        $isbns = array_values(array_unique(array_filter($normalized)));
        $known = [];
        if ($isbns !== []) {
            foreach ($this->doctrine->getRepository(Edition::class)->findBy(['isbn' => $isbns]) as $edition) {
                $known[$edition->isbn] = $edition->work->getId();
            }
        }
        $missing = array_values(array_diff($isbns, array_keys($known)));
        $books = [];
        $offline = false;
        if ($missing !== []) {
            try {
                $books = $this->source->lookup($missing);
            } catch (RuleViolation) {
                $offline = true;
            }
        }

        $results = [];
        foreach ($inputs as $index => $input) {
            $isbn = $normalized[$index];
            $id = null;
            if ($isbn === null) {
                $status = 'invalid';
            } elseif (isset($known[$isbn])) {
                $status = 'existing';
                $id = $known[$isbn];
            } elseif (!isset($books[$isbn])) {
                $status = $offline ? 'unavailable' : 'missing';
            } else {
                [$status, $id] = $this->save($isbn, $books[$isbn], $workId);
                $known[$isbn] = $id;
            }
            $results[] = ['input' => $input, 'isbn' => $isbn, 'status' => $status, 'workId' => $id];
        }

        return $results;
    }

    private function save(string $isbn, array $book, ?int $workId): array
    {
        $em = $this->doctrine->getManager();
        $edition = new Edition();
        if ($workId !== null) {
            $work = $em->find(Work::class, $workId);
        } else {
            $work = new Work();
            $work->title = $book['title'];
            $em->persist($work);
        }
        $edition->work = $work;
        $edition->isbn = $isbn;
        $edition->publisher = $book['publisher'];
        $edition->coverUrl = $book['cover'];
        foreach ($book['authors'] as $name) {
            $author = new Contribution();
            $author->name = $name;
            $edition->addContribution($author);
        }
        $em->persist($edition);

        try {
            $em->flush();
        } catch (UniqueConstraintViolationException $failure) {
            // Doctrine rolls back the complete flush; another import may have acquired the ISBN first.
            $em = $this->doctrine->resetManager();
            $existing = $em->getRepository(Edition::class)->findOneBy(['isbn' => $isbn]);
            if ($existing === null) {
                throw $failure;
            }

            return ['existing', $existing->work->getId()];
        }

        return ['created', $work->getId()];
    }
}
