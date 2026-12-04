<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $events = Event::query()
            ->where(function ($query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->orWhereHas('members', fn ($members) => $members->whereKey($user->id));
            })
            ->orderByDesc('tanggal_mulai')
            ->get();

        return view('events.index', compact('events'));
    }

    public function show(Event $event): View
    {
        $this->ensureCanView($event);

        return view('events.show', compact('event'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'subdomain' => Str::slug((string) $request->input('subdomain')),
        ]);

        $data = $request->validate($this->rules(), $this->validationMessages());

        $data['user_id'] = $request->user()->id;
        $data['timezone'] = $data['timezone'] ?? 'UTC';
        $data['status'] = $data['status'] ?? EventStatus::Draft->value;

        Event::create($data);

        return redirect()->route('events.index')
            ->with('success', 'Event berhasil ditambahkan');
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEventAccess($event, 'manage');

        $request->merge([
            'subdomain' => Str::slug((string) $request->input('subdomain')),
        ]);

        $data = $request->validate($this->rules($event), $this->validationMessages());

        $event->update($data);

        return redirect()->route('events.show', $event)
            ->with('success', 'Event berhasil diperbarui');
    }

    public function destroy(Event $event): RedirectResponse
    {
        $this->authorizeEventAccess($event, 'delete');

        $event->delete();

        return redirect()->route('events.index')
            ->with('success', 'Event berhasil dihapus');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(?Event $event = null): array
    {
        $startRules = ['required', 'date'];

        if ($event === null) {
            $startRules[] = 'after_or_equal:today';
        }

        return [
            'nama_event' => ['required', 'string', 'max:255'],
            'subdomain' => [
                'required',
                'string',
                'max:63',
                'regex:/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/',
                Rule::notIn(config('events.reserved_subdomains')),
                Rule::unique('events', 'subdomain')->ignore($event?->id),
            ],
            'deskripsi' => ['nullable', 'string'],
            'lokasi' => ['required', 'string', 'max:255'],
            'tanggal_mulai' => $startRules,
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'timezone' => ['nullable', 'timezone'],
            'status' => ['nullable', Rule::enum(EventStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'tanggal_mulai.after_or_equal' => 'Tanggal mulai tidak boleh di masa lalu.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ];
    }

    public function create()
    {
        return view('events.create');
    }

    public function edit(Event $event)
    {
        $this->authorizeEventAccess($event, 'manage');

        return view('events.edit', compact('event'));
    }
}
