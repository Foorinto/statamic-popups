<?php

namespace Foorintodev\Popups\Tests;

use Foorintodev\Popups\Support\Video;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;

class VideoTest extends PHPUnitTestCase
{
    public static function youtubeLinks(): array
    {
        return [
            'page de la vidéo' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ'],
            'lien court' => ['https://youtu.be/dQw4w9WgXcQ'],
            'sans https' => ['youtube.com/watch?v=dQw4w9WgXcQ&list=PL123'],
            'mobile' => ['https://m.youtube.com/watch?v=dQw4w9WgXcQ'],
            'short' => ['https://www.youtube.com/shorts/dQw4w9WgXcQ'],
            'lecteur' => ['https://www.youtube.com/embed/dQw4w9WgXcQ'],
            'déjà sans cookie' => ['https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
        ];
    }

    #[DataProvider('youtubeLinks')]
    public function test_un_lien_youtube_donne_le_lecteur_sans_cookie(string $url): void
    {
        $embed = Video::embed($url);

        $this->assertSame('youtube', $embed['provider']);
        $this->assertSame('dQw4w9WgXcQ', $embed['id']);
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0', $embed['src']);
    }

    public function test_le_debut_de_la_video_est_repris(): void
    {
        $this->assertStringEndsWith('&start=90', Video::embed('https://youtu.be/dQw4w9WgXcQ?t=90')['src']);
        $this->assertStringEndsWith('&start=90', Video::embed('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=1m30s')['src']);
        $this->assertStringEndsWith('&start=3723', Video::embed('https://www.youtube.com/watch?v=dQw4w9WgXcQ#t=1h2m3s')['src']);
    }

    public function test_seul_l_identifiant_du_lien_arrive_dans_la_page(): void
    {
        $embed = Video::embed('https://www.youtube.com/watch?v=dQw4w9WgXcQ&onload="alert(1)"&feature=share');

        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0', $embed['src']);
    }

    public static function vimeoLinks(): array
    {
        return [
            'page de la vidéo' => ['https://vimeo.com/76979871', null],
            'chaîne' => ['https://vimeo.com/channels/staffpicks/76979871', null],
            'lecteur' => ['https://player.vimeo.com/video/76979871', null],
            'non répertoriée' => ['https://vimeo.com/76979871/abc123def', 'abc123def'],
            'non répertoriée, lecteur' => ['https://player.vimeo.com/video/76979871?h=abc123def', 'abc123def'],
        ];
    }

    #[DataProvider('vimeoLinks')]
    public function test_un_lien_vimeo_donne_le_lecteur_sans_suivi(string $url, ?string $hash): void
    {
        $embed = Video::embed($url);

        $this->assertSame('vimeo', $embed['provider']);
        $this->assertSame('76979871', $embed['id']);
        $this->assertSame(
            'https://player.vimeo.com/video/76979871?'.($hash ? "h={$hash}&" : '').'dnt=1&autoplay=1',
            $embed['src'],
        );
    }

    public static function refusedLinks(): array
    {
        return [
            'vide' => [''],
            'autre site' => ['https://www.dailymotion.com/video/x7tgad0'],
            'faux youtube' => ['https://youtube.com.example.org/watch?v=dQw4w9WgXcQ'],
            'identifiant invalide' => ['https://www.youtube.com/watch?v=abc'],
            'sans identifiant' => ['https://www.youtube.com/'],
            'vimeo sans numéro' => ['https://vimeo.com/channels/staffpicks'],
            'javascript' => ['javascript:alert(1)'],
        ];
    }

    #[DataProvider('refusedLinks')]
    public function test_un_lien_qui_n_est_pas_une_video_youtube_ou_vimeo_est_ignore(string $url): void
    {
        $this->assertNull(Video::embed($url));
    }
}
