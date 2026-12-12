<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;

/**
 * Base controller yang menyediakan helper otorisasi dan resolusi event
 * untuk seluruh controller turunan.
 */
abstract class Controller
{
    /**
     * Mengambil model Event dari request yang sudah disisipkan oleh middleware subdomain (`event.subdomain`).
     * Mengembalikan 404 jika request tidak membawa instance Event yang valid.
     */
    protected function resolveEvent(Request $request): Event
    {
        $event = $request->attributes->get('event');

        abort_unless($event instanceof Event, 404);

        return $event;
    }

    /**
     * Memastikan pengguna yang sedang login memiliki akses untuk melihat event terkait.
     * Mengembalikan 401 jika belum login, atau 404 agar event tidak ter-ekspos ke pihak yang tidak berhak.
     */
    protected function ensureCanView(Event $event): void
    {
        $user = auth()->user();

        abort_if($user === null, 401);
        abort_unless($event->isAccessibleBy($user), 404);
    }

    /**
     * Memeriksa hak akses pengguna terhadap sebuah event berdasarkan aksi ($ability) tertentu.
     *
     * Alur pengecekan:
     * - 401 jika pengguna belum terautentikasi.
     * - 404 jika pengguna bukan pemilik/anggota event (menyembunyikan keberadaan event).
     * - 403 jika pengguna adalah anggota event tetapi perannya tidak mengizinkan $ability yang diminta.
     *
     * @param  string  $ability  Jenis izin: view, delete, manage, orders, checkin, atau members.
     */
    protected function authorizeEventAccess(Event $event, string $ability): void
    {
        $user = auth()->user();

        abort_if($user === null, 401);
        abort_unless($event->isAccessibleBy($user), 404);

        $allowed = match ($ability) {
            'view' => true,
            'delete' => $event->isOwnedBy($user) || $user->isSuperAdmin(),
            'manage' => $event->canBeManagedBy($user),
            'orders' => $event->canManageOrdersBy($user),
            'checkin' => $event->canCheckInBy($user),
            'members' => $event->canManageMembersBy($user),
            default => false,
        };

        abort_unless($allowed, 403);
    }

    /**
     * Menyimpan URL tujuan setelah autentikasi jika berasal dari domain aplikasi atau subdomain event yang sah.
     */
    protected function rememberSafeRedirect(Request $request): void
    {
        $redirect = $request->query('redirect');

        if (! is_string($redirect) || $redirect === '') {
            return;
        }

        if (str_starts_with($redirect, '/') && ! str_starts_with($redirect, '//')) {
            redirect()->setIntendedUrl($redirect);

            return;
        }

        $scheme = parse_url($redirect, PHP_URL_SCHEME);
        $host = parse_url($redirect, PHP_URL_HOST);

        if (! in_array($scheme, ['http', 'https'], true) || ! is_string($host) || $host === '') {
            return;
        }

        $baseDomain = strtolower((string) config('events.base_domain'));
        $normalizedHost = strtolower($host);
        $requestHost = strtolower($request->getHost());

        $isAllowedHost = $normalizedHost === $requestHost
            || ($baseDomain !== '' && ($normalizedHost === $baseDomain || str_ends_with($normalizedHost, '.'.$baseDomain)));

        if ($isAllowedHost) {
            redirect()->setIntendedUrl($redirect);
        }
    }
}
