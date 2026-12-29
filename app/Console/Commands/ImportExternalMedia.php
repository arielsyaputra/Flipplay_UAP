<?php

namespace App\Console\Commands;

use App\Models\Media;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ImportExternalMedia extends Command
{
    protected $signature = 'flip:import
        {--only= : Batasi sumber: marvel, drakor, music (pisahkan dengan koma)}
        {--fresh : Hapus konten hasil import sebelumnya sebelum import ulang}';

    protected $description = 'Import katalog Film Marvel (Wikipedia + trailer YouTube), Series Drakor (TVMaze + trailer YouTube), dan Music (iTunes)';

    private const USER_AGENT = 'FlipPlayUAP/1.0 (Laravel student project)';

    private int $created = 0;

    private int $updated = 0;

    private int $skipped = 0;

    private array $marvelFilms = [
        ['Iron Man (2008 film)', 'Iron Man', 2008],
        ['The Incredible Hulk (film)', 'The Incredible Hulk', 2008],
        ['Iron Man 2', 'Iron Man 2', 2010],
        ['Thor (film)', 'Thor', 2011],
        ['Captain America: The First Avenger', 'Captain America: The First Avenger', 2011],
        ['The Avengers (2012 film)', 'The Avengers', 2012],
        ['Iron Man 3', 'Iron Man 3', 2013],
        ['Thor: The Dark World', 'Thor: The Dark World', 2013],
        ['Captain America: The Winter Soldier', 'Captain America: The Winter Soldier', 2014],
        ['Guardians of the Galaxy (film)', 'Guardians of the Galaxy', 2014],
        ['Avengers: Age of Ultron', 'Avengers: Age of Ultron', 2015],
        ['Ant-Man (film)', 'Ant-Man', 2015],
        ['Captain America: Civil War', 'Captain America: Civil War', 2016],
        ['Doctor Strange (2016 film)', 'Doctor Strange', 2016],
        ['Guardians of the Galaxy Vol. 2', 'Guardians of the Galaxy Vol. 2', 2017],
        ['Spider-Man: Homecoming', 'Spider-Man: Homecoming', 2017],
        ['Thor: Ragnarok', 'Thor: Ragnarok', 2017],
        ['Black Panther (film)', 'Black Panther', 2018],
        ['Avengers: Infinity War', 'Avengers: Infinity War', 2018],
        ['Ant-Man and the Wasp', 'Ant-Man and the Wasp', 2018],
        ['Captain Marvel (film)', 'Captain Marvel', 2019],
        ['Avengers: Endgame', 'Avengers: Endgame', 2019],
        ['Spider-Man: Far From Home', 'Spider-Man: Far From Home', 2019],
        ['Black Widow (2021 film)', 'Black Widow', 2021],
        ['Shang-Chi and the Legend of the Ten Rings', 'Shang-Chi and the Legend of the Ten Rings', 2021],
        ['Eternals (film)', 'Eternals', 2021],
        ['Spider-Man: No Way Home', 'Spider-Man: No Way Home', 2021],
        ['Doctor Strange in the Multiverse of Madness', 'Doctor Strange in the Multiverse of Madness', 2022],
        ['Thor: Love and Thunder', 'Thor: Love and Thunder', 2022],
        ['Black Panther: Wakanda Forever', 'Black Panther: Wakanda Forever', 2022],
        ['Ant-Man and the Wasp: Quantumania', 'Ant-Man and the Wasp: Quantumania', 2023],
        ['Guardians of the Galaxy Vol. 3', 'Guardians of the Galaxy Vol. 3', 2023],
        ['The Marvels', 'The Marvels', 2023],
        ['Deadpool & Wolverine', 'Deadpool & Wolverine', 2024],
        ['Captain America: Brave New World', 'Captain America: Brave New World', 2025],
        ['Thunderbolts*', 'Thunderbolts*', 2025],
        ['The Fantastic Four: First Steps', 'The Fantastic Four: First Steps', 2025],
        ['Spider-Man: Brand New Day', 'Spider-Man: Brand New Day', 2026],
    ];

    private array $kdramas = [
        'Squid Game',
        'Crash Landing on You',
        'Reply 1988',
        'Guardian: The Lonely and Great God',
        'Descendants of the Sun',
        'Itaewon Class',
        'Hospital Playlist',
        'Vincenzo',
        'Extraordinary Attorney Woo',
        'My Mister',
        'Signal',
        'Kingdom',
        'Sweet Home',
        'The Glory',
        'Alchemy of Souls',
        'Business Proposal',
        'Twenty-Five Twenty-One',
        'Moving',
        'Queen of Tears',
        'Lovely Runner',
        'Start-Up',
        "What's Wrong with Secretary Kim",
        "It's Okay to Not Be Okay",
        'Hometown Cha-Cha-Cha',
        'Our Beloved Summer',
        'Moon Lovers: Scarlet Heart Ryeo',
        'Mr. Sunshine',
        'SKY Castle',
        'All of Us Are Dead',
        'D.P.',
        'Weak Hero Class 1',
        'Twinkling Watermelon',
        'My Dearest',
        'Fight for My Way',
    ];

    private array $musicArtists = [
        'Taylor Swift', 'Bruno Mars', 'The Weeknd', 'Billie Eilish', 'BTS', 'NewJeans',
        'Coldplay', 'Ariana Grande', 'Ed Sheeran', 'Dua Lipa', 'BLACKPINK', 'Justin Bieber',
        'Rihanna', 'Adele', 'Harry Styles', 'Olivia Rodrigo', 'SZA', 'Kendrick Lamar',
        'Bad Bunny', 'Sabrina Carpenter', 'Laufey', 'Tulus', 'Nadin Amizah', 'Mahalini',
        'Rizky Febian', 'Tiara Andini', 'Bernadya', 'Rich Brian',
    ];

    public function handle(): int
    {
        $only = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('only')))));
        $sources = $only === [] ? ['marvel', 'drakor', 'music'] : $only;

        if ($this->option('fresh')) {
            $deleted = Media::query()->whereIn('source', ['wikipedia', 'tvmaze', 'itunes'])->delete();
            $this->info("Hapus konten hasil import sebelumnya: {$deleted} item.");
        }

        foreach ($sources as $source) {
            match ($source) {
                'marvel' => $this->importMarvelFilms(),
                'drakor' => $this->importKdramas(),
                'music' => $this->importMusic(),
                default => $this->warn("Sumber tidak dikenal: {$source}"),
            };
        }

        $this->newLine();
        $this->info("Import selesai. Baru: {$this->created}, diperbarui: {$this->updated}, dilewati: {$this->skipped}.");

        return self::SUCCESS;
    }

    private function importMarvelFilms(): void
    {
        $this->line('Import Film Marvel (Wikipedia + trailer YouTube)...');
        $bar = $this->output->createProgressBar(count($this->marvelFilms));
        $bar->start();

        foreach ($this->marvelFilms as [$page, $display, $year]) {
            try {
                $title = str_replace(' ', '_', $page);
                $summary = $this->httpJson('https://en.wikipedia.org/api/rest_v1/page/summary/' . rawurlencode($title));

                if (!$summary || empty($summary['extract'])) {
                    $this->skipped++;
                    $bar->advance();
                    continue;
                }

                $thumbnail = $summary['originalimage']['source'] ?? $summary['thumbnail']['source'] ?? null;
                $thumbnail = $thumbnail ? strtok($thumbnail, '?') : null;
                $embed = $this->youtubeEmbed($display . ' official trailer');

                $this->countResult($this->store('wikipedia', 'marvel:' . Str::slug($page), [
                    'title' => $display,
                    'type' => 'film',
                    'genre' => 'Action, Adventure, Sci-Fi',
                    'release_year' => $year,
                    'description' => Str::limit($this->cleanText($summary['extract']), 320),
                    'thumbnail_url' => $thumbnail,
                    'stream_url' => $embed,
                    'stream_type' => $embed ? 'iframe' : null,
                ]));
            } catch (\Throwable $e) {
                $this->skipped++;
                $this->line("\n  ! Gagal film {$display}: {$e->getMessage()}");
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
    }

    private function importKdramas(): void
    {
        $this->line('Import Series Drakor (TVMaze + trailer YouTube)...');
        $bar = $this->output->createProgressBar(count($this->kdramas));
        $bar->start();

        foreach ($this->kdramas as $query) {
            try {
                $this->pause();
                $results = $this->httpJson('https://api.tvmaze.com/search/shows?q=' . rawurlencode($query));
                $show = null;

                foreach ((array) $results as $item) {
                    $candidate = $item['show'] ?? null;
                    if ($candidate && strcasecmp((string) ($candidate['language'] ?? ''), 'Korean') === 0) {
                        $show = $candidate;
                        break;
                    }
                }

                if (!$show || empty($show['name'])) {
                    $this->skipped++;
                    $bar->advance();
                    continue;
                }

                $name = (string) $show['name'];
                $genres = implode(', ', array_slice((array) ($show['genres'] ?? []), 0, 3));
                $summary = $this->cleanText($show['summary'] ?? '');
                $embed = $this->youtubeEmbed($name . ' official trailer');

                $this->countResult($this->store('tvmaze', 'show:' . ($show['id'] ?? Str::slug($name)), [
                    'title' => $name,
                    'type' => 'series',
                    'genre' => Str::limit($genres !== '' ? $genres : 'Drama', 100, ''),
                    'release_year' => !empty($show['premiered']) ? (int) substr((string) $show['premiered'], 0, 4) : null,
                    'description' => $summary !== '' ? Str::limit($summary, 320) : null,
                    'thumbnail_url' => $show['image']['original'] ?? $show['image']['medium'] ?? null,
                    'stream_url' => $embed,
                    'stream_type' => $embed ? 'iframe' : null,
                ]));
            } catch (\Throwable $e) {
                $this->skipped++;
                $this->line("\n  ! Gagal drakor {$query}: {$e->getMessage()}");
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
    }

    private function importMusic(): void
    {
        $this->line('Import Music (iTunes Search API)...');
        $bar = $this->output->createProgressBar(count($this->musicArtists));
        $bar->start();

        foreach ($this->musicArtists as $artist) {
            try {
                $this->pause();
                $json = $this->httpJson('https://itunes.apple.com/search?term=' . rawurlencode($artist) . '&media=music&entity=song&limit=3&country=US');

                foreach ((array) ($json['results'] ?? []) as $track) {
                    if (empty($track['trackName']) || empty($track['previewUrl']) || empty($track['trackId'])) {
                        $this->skipped++;
                        continue;
                    }

                    $artwork = $track['artworkUrl100'] ?? null;
                    $artwork = $artwork ? str_replace('100x100bb', '600x600bb', $artwork) : null;
                    $artistName = (string) ($track['artistName'] ?? $artist);
                    $album = (string) ($track['collectionName'] ?? $artistName);

                    $this->countResult($this->store('itunes', 'song:' . $track['trackId'], [
                        'title' => trim($track['trackName'] . ' — ' . $artistName),
                        'type' => 'music',
                        'genre' => Str::limit((string) ($track['primaryGenreName'] ?? 'Music'), 100, ''),
                        'release_year' => !empty($track['releaseDate']) ? (int) substr((string) $track['releaseDate'], 0, 4) : null,
                        'description' => Str::limit($artistName . ' — ' . $album, 320),
                        'thumbnail_url' => $artwork,
                        'stream_url' => $track['previewUrl'],
                        'stream_type' => 'audio',
                    ]));
                }
            } catch (\Throwable $e) {
                $this->skipped++;
                $this->line("\n  ! Gagal music {$artist}: {$e->getMessage()}");
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
    }

    private function youtubeEmbed(string $query): ?string
    {
        $this->pause();
        $response = Http::withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
            'Accept-Language' => 'en-US,en;q=0.9',
        ])->timeout(25)->get('https://www.youtube.com/results?search_query=' . rawurlencode(trim($query)));

        if (!$response->successful()) {
            return null;
        }

        preg_match_all('/"videoId":"([A-Za-z0-9_-]{11})"/', $response->body(), $matches);
        $ids = array_values(array_unique($matches[1] ?? []));

        foreach (array_slice($ids, 0, 3) as $id) {
            $this->pause();
            $oembed = Http::timeout(15)->acceptJson()->get('https://www.youtube.com/oembed', [
                'url' => 'https://www.youtube.com/watch?v=' . $id,
                'format' => 'json',
            ]);

            if ($oembed->successful() && is_array($oembed->json())) {
                return 'https://www.youtube.com/embed/' . $id;
            }
        }

        return null;
    }

    private function store(string $source, string $externalId, array $data): string
    {
        $externalId = Str::limit($externalId, 100, '');
        $existing = Media::query()->where('source', $source)->where('external_id', $externalId)->first();

        $title = Str::limit(trim((string) $data['title']), 150, '');
        $conflict = Media::query()->where('title', $title)
            ->when($existing, fn ($query) => $query->whereKeyNot($existing->getKey()))
            ->exists();

        if ($conflict) {
            $base = Str::limit($title, 135, '');
            $number = 2;
            do {
                $candidate = $base . ' (' . $number . ')';
                $number++;
                $taken = Media::query()->where('title', $candidate)
                    ->when($existing, fn ($query) => $query->whereKeyNot($existing->getKey()))
                    ->exists();
            } while ($taken && $number < 100);
            $title = $candidate;
        }

        $data['title'] = $title;

        if ($existing) {
            $existing->update($data);

            return 'updated';
        }

        Media::create($data + ['source' => $source, 'external_id' => $externalId]);

        return 'created';
    }

    private function countResult(string $result): void
    {
        if ($result === 'created') {
            $this->created++;
        } else {
            $this->updated++;
        }
    }

    private function httpJson(string $url): ?array
    {
        $response = Http::withHeaders(['User-Agent' => self::USER_AGENT])
            ->acceptJson()
            ->timeout(20)
            ->get($url);

        if (!$response->successful()) {
            return null;
        }

        $json = $response->json();

        return is_array($json) ? $json : null;
    }

    private function cleanText(?string $html): string
    {
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    private function pause(): void
    {
        usleep(200000);
    }
}
