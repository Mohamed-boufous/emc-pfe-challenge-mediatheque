<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Edition;
use App\Entity\Work;
use App\Service\BookImport;
use App\Service\OpenLibrary;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class BookImportTest extends DatabaseTestCase
{
    public function testBatchImportsValidRowsAndReportsDuplicatesInvalidAndMissingEntries(): void
    {
        $http = new MockHttpClient([
            new MockResponse(json_encode(['ISBN:9780140328721' => [
                'title' => 'Une histoire',
                'authors' => [['name' => 'Première autrice'], ['name' => 'Deuxième auteur']],
                'publishers' => [['name' => 'Maison fictive']],
                'cover' => ['medium' => 'http://covers.openlibrary.org/b/id/123-M.jpg'],
            ]], JSON_THROW_ON_ERROR)),
        ]);
        $import = new BookImport(self::getContainer()->get('doctrine'), new OpenLibrary($http, 'EMC-Mediatheques/test'));
        $result = $import->import(['0-140-32872-6', '9780140328721', '000', '9780804429573']);
        self::assertSame(['created', 'existing', 'invalid', 'missing'], array_column($result, 'status'));
        self::assertSame($result[0]['workId'], $result[1]['workId']);
        $edition = $this->em->getRepository(Edition::class)->findOneBy(['isbn' => '9780140328721']);
        self::assertSame('Maison fictive', $edition->publisher);
        self::assertSame('https://covers.openlibrary.org/b/id/123-M.jpg', $edition->coverUrl);
        self::assertCount(2, $edition->getContributions());

        $edition->publisher = 'Éditeur corrigé localement';
        $this->em->flush();
        self::assertSame('existing', $import->import(['9780140328721'])[0]['status']);
        self::assertSame('Éditeur corrigé localement', $edition->publisher);
        self::assertSame(1, $http->getRequestsCount());
    }

    public function testPartialMetadataCanEnrichAnExistingWorkWithoutReplacingItsTitle(): void
    {
        $work = new Work();
        $work->title = 'Titre local';
        $this->em->persist($work);
        $this->em->flush();
        $http = new MockHttpClient(new MockResponse('{"ISBN:9780804429573":{"title":"Autre titre","cover":{"medium":"https://example.test/non-verifie.jpg"}}}'));
        $import = new BookImport(self::getContainer()->get('doctrine'), new OpenLibrary($http, 'EMC-Mediatheques/test'));

        $result = $import->import(['9780804429573'], $work->getId());
        $edition = $this->em->getRepository(Edition::class)->findOneBy(['isbn' => '9780804429573']);
        self::assertSame('created', $result[0]['status']);
        self::assertSame('Titre local', $edition->work->title);
        self::assertNull($edition->publisher);
        self::assertNull($edition->coverUrl);
    }

    public function testUnavailableSourceDoesNotInsertEmptyWorks(): void
    {
        $http = new MockHttpClient(new MockResponse('', ['http_code' => 503]));
        $import = new BookImport(self::getContainer()->get('doctrine'), new OpenLibrary($http, 'EMC-Mediatheques/test'));

        self::assertSame('unavailable', $import->import(['9780140328721'])[0]['status']);
        self::assertSame(0, $this->em->getRepository(Work::class)->count());
    }
}
