<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ManageSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function index(Request $request): View
    {
        ManageSession::ensureExtraColumns();
        $q = trim((string) $request->get('q'));

        $sessions = ManageSession::query()
            ->withCount('prompts')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', "%{$q}%")
                        ->orWhere('details', 'like', "%{$q}%");
                });
            })
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.sessions.index', compact('sessions'));
    }

    public function create(): View
    {
        ManageSession::ensureExtraColumns();

        return view('admin.sessions.form', ['sessionItem' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        ManageSession::ensureExtraColumns();
        $data = $this->validated($request);
        $session = ManageSession::create([
            'name' => $data['name'],
            'details' => $data['details'] ?? null,
        ]);
        $this->storePdf($request, $session);

        return redirect()->route('admin.sessions.index')
            ->with('success', 'Session created successfully.'.($session->hasPdf() ? ' PDF is ready for all members.' : ''));
    }

    public function show(ManageSession $session): View
    {
        ManageSession::ensureExtraColumns();
        $session->load(['prompts' => fn ($query) => $query->orderBy('id')]);

        return view('admin.sessions.show', ['sessionItem' => $session]);
    }

    public function edit(ManageSession $session): View
    {
        ManageSession::ensureExtraColumns();

        return view('admin.sessions.form', ['sessionItem' => $session]);
    }

    public function update(Request $request, ManageSession $session): RedirectResponse
    {
        ManageSession::ensureExtraColumns();
        $data = $this->validated($request);
        $session->update([
            'name' => $data['name'],
            'details' => $data['details'] ?? null,
        ]);

        if ($request->boolean('remove_pdf') && ! $request->hasFile('pdf')) {
            $this->deletePdfFile($session);
            $session->update([
                'pdf_path' => null,
                'pdf_original_name' => null,
            ]);
        }

        $this->storePdf($request, $session);

        return redirect()->route('admin.sessions.index')
            ->with('success', 'Session updated successfully.'.($session->fresh()->hasPdf() ? ' PDF is ready for all members.' : ''));
    }

    public function destroy(ManageSession $session): RedirectResponse
    {
        ManageSession::ensureExtraColumns();
        $this->deletePdfFile($session);
        $session->delete();

        return redirect()->route('admin.sessions.index')
            ->with('success', 'Session deleted successfully.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'details' => ['nullable', 'string'],
            'pdf' => ['nullable', 'file', 'mimes:pdf', 'max:51200'],
            'remove_pdf' => ['nullable', 'boolean'],
        ]);
    }

    private function storePdf(Request $request, ManageSession $session): void
    {
        if (! $request->hasFile('pdf')) {
            return;
        }

        $file = $request->file('pdf');
        $this->deletePdfFile($session);

        $path = $file->storeAs(
            'session-pdfs',
            'session-'.$session->id.'-'.time().'.pdf',
            'public'
        );

        $session->update([
            'pdf_path' => $path,
            'pdf_original_name' => $file->getClientOriginalName(),
        ]);

        $this->publishForAllMembers($session);
    }

    /**
     * Make sure ERP Master Sessions list can open this PDF for every member.
     */
    private function publishForAllMembers(ManageSession $session): void
    {
        if (! Schema::hasTable('master_sessions') || ! $session->hasPdf()) {
            return;
        }

        $name = trim((string) $session->name);
        if ($name === '') {
            return;
        }

        $code = 'BNS-PDF-'.str_pad((string) $session->id, 4, '0', STR_PAD_LEFT);
        $existing = DB::table('master_sessions')
            ->where(function ($q) use ($name, $code) {
                $q->where('subject', $name)->orWhere('session_code', $code);
            })
            ->first();

        $payload = [
            'subject' => $name,
            'tagline' => 'Session PDF',
            'status' => 'published',
            'updated_at' => now(),
        ];

        if ($existing) {
            DB::table('master_sessions')->where('id', $existing->id)->update($payload);

            return;
        }

        $payload['session_code'] = $code;
        $payload['created_at'] = now();
        if (Schema::hasColumn('master_sessions', 'theme_color')) {
            $payload['theme_color'] = '#e07a2f';
        }

        DB::table('master_sessions')->insert($payload);
    }

    private function deletePdfFile(ManageSession $session): void
    {
        if (! $session->pdf_path) {
            return;
        }

        if (Storage::disk('public')->exists($session->pdf_path)) {
            Storage::disk('public')->delete($session->pdf_path);
        }
    }
}
