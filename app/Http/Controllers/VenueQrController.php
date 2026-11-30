<?php

namespace App\Http\Controllers;

use App\Models\Event;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class VenueQrController extends Controller
{
    public static function payload(Event $event): string
    {
        $expiresAt = now()->addSeconds(config('events.venue_qr_ttl'))->getTimestamp();

        return implode('|', [
            $event->id,
            $expiresAt,
            hash_hmac('sha256', $event->id.'|'.$expiresAt, config('app.key')),
        ]);
    }

    public function show(Request $request): Response
    {
        $data = $request->validate([
            'event_id' => ['required', 'uuid', 'exists:events,id'],
        ]);

        $event = Event::query()->findOrFail($data['event_id']);

        $this->authorizeEventAccess($event, 'checkin');

        $writer = new Writer(new ImageRenderer(new RendererStyle(300), new SvgImageBackEnd));

        return response($writer->writeString(self::payload($event)), 200, [
            'Content-Type' => 'image/svg+xml',
        ]);
    }
}
