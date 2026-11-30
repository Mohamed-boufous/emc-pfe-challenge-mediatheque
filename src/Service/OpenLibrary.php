<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class OpenLibrary
{
    public function __construct(
        private HttpClientInterface $http,
        #[Autowire('%env(OPEN_LIBRARY_USER_AGENT)%')] private string $userAgent,
    ) {
    }

    /** @param list<string> $isbns @return array<string, array{title: string, authors: list<string>, publisher: ?string, cover: ?string}> */
    public function lookup(array $isbns): array
    {
        try {
            $data = $this->http->request('GET', 'https://openlibrary.org/api/books', [
                'query' => [
                    'bibkeys' => implode(',', array_map(static fn (string $isbn): string => 'ISBN:'.$isbn, $isbns)),
                    'format' => 'json',
                    'jscmd' => 'data',
                ],
                'headers' => ['User-Agent' => $this->userAgent, 'Accept' => 'application/json'],
                'timeout' => 5,
                'max_duration' => 10,
                'max_redirects' => 0,
            ])->toArray();
        } catch (ExceptionInterface $exception) {
            throw new RuleViolation('Open Library est indisponible. Réessayez plus tard.', previous: $exception);
        }

        $books = [];
        foreach ($isbns as $isbn) {
            $book = $data['ISBN:'.$isbn] ?? null;
            if (!is_array($book) || ($title = self::text($book['title'] ?? null, 180)) === null) {
                continue;
            }
            $books[$isbn] = [
                'title' => $title,
                'authors' => self::names($book['authors'] ?? null),
                'publisher' => self::names($book['publishers'] ?? null)[0] ?? null,
                'cover' => self::cover($book['cover'] ?? null),
            ];
        }

        return $books;
    }

    private static function text(mixed $value, int $max): ?string
    {
        return is_string($value) && trim($value) !== '' ? mb_substr(trim($value), 0, $max) : null;
    }

    /** @return list<string> */
    private static function names(mixed $value): array
    {
        $names = [];
        foreach (is_array($value) ? array_slice($value, 0, 30) : [] as $person) {
            if (is_array($person) && ($name = self::text($person['name'] ?? null, 140)) !== null) {
                $names[] = $name;
            }
        }

        return array_values(array_unique($names));
    }

    private static function cover(mixed $value): ?string
    {
        if (!is_array($value)) {
            return null;
        }
        foreach (['medium', 'large', 'small'] as $size) {
            $url = isset($value[$size]) && is_string($value[$size]) ? parse_url($value[$size]) : false;
            if ($url && ($url['host'] ?? '') === 'covers.openlibrary.org' && preg_match('~^/b/(?:id|isbn)/[0-9X-]+-[SML]\.jpg$~D', $url['path'] ?? '')) {
                return 'https://covers.openlibrary.org'.$url['path'];
            }
        }

        return null;
    }
}
