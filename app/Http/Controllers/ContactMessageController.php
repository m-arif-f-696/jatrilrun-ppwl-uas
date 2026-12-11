<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Jobs\StoreContactMessage;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    public function create(): View
    {
        return view('contact.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        StoreContactMessage::dispatch((string) Str::uuid(), $validated);

        return to_route('contact.create')
            ->with('status', 'Pesan sudah masuk antrean dan akan diproses. Terima kasih sudah menghubungi kami.');
    }

    public function index(Request $request): View
    {
        $totalMessages = ContactMessage::query()->count();
        $unreadMessages = ContactMessage::query()->whereNull('read_at')->count();
        $messages = ContactMessage::query()
            ->latest()
            ->orderByDesc('id')
            ->paginate(15);
        $readRoute = $request->user()?->role === UserRole::SuperAdmin->value
            ? 'superadmin.contact-messages.read'
            : 'admin.contact-messages.read';

        return view('admin.contact-messages', compact('messages', 'readRoute', 'totalMessages', 'unreadMessages'));
    }

    public function markAsRead(ContactMessage $contactMessage): JsonResponse
    {
        if ($contactMessage->read_at === null) {
            $contactMessage->read_at = now();
            $contactMessage->save();
        }

        return response()->json([
            'data' => [
                'id' => $contactMessage->id,
                'read_at' => $contactMessage->read_at?->toIso8601String(),
            ],
            'unread_count' => ContactMessage::query()->whereNull('read_at')->count(),
        ]);
    }
}
