<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Vidéo de démonstration, partagée par la page d'accueil et le guide.
 */
class VideoDemonstration
{
    /**
     * Adresse absolue de la vidéo (`WELCOME_VIDEO_URL`, fichier local ou URL externe).
     *
     * @return string
     */
    public static function url(): string
    {
        // Valeur de repli si le cache de configuration est obsolète (config:cache).
        $url = (string) (config('app.welcome_video_url') ?: 'videos/demo.mp4');

        return Str::startsWith($url, ['http://', 'https://']) ? $url : asset($url);
    }
}
