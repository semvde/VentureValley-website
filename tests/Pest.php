<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Maakt een gebruiker met de rol admin aan.
 */
function admin(): User
{
    return User::factory()->admin()->create();
}

/**
 * Geldige formulierdata voor de velden die attracties, parkshows, restaurants en souvenirs delen.
 */
function contentFormData(array $overrides = []): array
{
    return [
        'name' => 'De Vliegende Draak',
        'type' => 'Testtype',
        'subtitle' => 'Een testsubtitel',
        'tagline' => 'Een testtagline',
        'description' => 'Een testbeschrijving',
        'list_image' => UploadedFile::fake()->image('lijst.webp', 600, 800),
        'background_image' => UploadedFile::fake()->image('header.webp', 1200, 600),
        'public' => '1',
        ...$overrides,
    ];
}

/**
 * Zoals contentFormData(), maar zonder nieuwe afbeeldingen. Dit is wat een bewerkformulier standaard verstuurt.
 */
function contentUpdateData(array $overrides = []): array
{
    return [
        ...collect(contentFormData())->except(['list_image', 'background_image'])->all(),
        ...$overrides,
    ];
}
