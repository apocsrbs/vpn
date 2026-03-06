<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Services\WireGuard\ConfigGenerator;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientProfileController extends Controller
{
    public function __construct(private readonly ConfigGenerator $generator) {}

    public function download(Client $client): StreamedResponse
    {
        $config = $this->generator->generateClientConfig($client);
        $filename = str($client->name)->slug()->append('.conf')->toString();

        return response()->stream(function () use ($config): void {
            echo $config;
        }, 200, [
            'Content-Type' => 'text/plain',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function qr(Client $client): Response
    {
        $config = $this->generator->generateClientConfig($client);

        $renderer = new ImageRenderer(
            new RendererStyle(300, 2, null, null, Fill::uniformColor(
                new Rgb(255, 255, 255),
                new Rgb(0, 0, 0)
            )),
            new SvgImageBackEnd
        );

        $writer = new Writer($renderer);
        $svg = $writer->writeString($config);

        return response($svg, 200, ['Content-Type' => 'image/svg+xml']);
    }
}
