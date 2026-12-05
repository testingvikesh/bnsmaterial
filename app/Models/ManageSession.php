<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ManageSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'details',
        'pdf_path',
        'pdf_original_name',
    ];

    public function prompts(): HasMany
    {
        return $this->hasMany(SessionPrompt::class, 'manage_session_id');
    }

    public function activePrompt(): HasOne
    {
        return $this->hasOne(SessionPrompt::class, 'manage_session_id')->where('is_active', true);
    }

    public static function ensureExtraColumns(): void
    {
        if (! Schema::hasTable('manage_sessions')) {
            return;
        }

        if (! Schema::hasColumn('manage_sessions', 'pdf_path')) {
            Schema::table('manage_sessions', function ($table) {
                $table->string('pdf_path')->nullable()->after('details');
            });
        }

        if (! Schema::hasColumn('manage_sessions', 'pdf_original_name')) {
            Schema::table('manage_sessions', function ($table) {
                $table->string('pdf_original_name')->nullable()->after('pdf_path');
            });
        }
    }

    public function hasPdf(): bool
    {
        return filled($this->pdf_path);
    }

    public function pdfAbsolutePath(): ?string
    {
        if (! $this->hasPdf()) {
            return null;
        }

        $path = (string) $this->pdf_path;
        if (is_file($path)) {
            return $path;
        }

        $diskPath = Storage::disk('public')->path($path);
        if (is_file($diskPath)) {
            return $diskPath;
        }

        $local = storage_path('app/public/'.$path);
        if (is_file($local)) {
            return $local;
        }

        return null;
    }

    public function pdfPublicUrl(): ?string
    {
        if (! $this->hasPdf()) {
            return null;
        }

        return route('session.pdf', $this);
    }

    /**
     * Publish this PDF session into master_sessions so every member can open it (no generate).
     */
    public function publishPdfToMembers(): void
    {
        if (! Schema::hasTable('master_sessions') || ! $this->hasPdf()) {
            return;
        }

        $name = trim((string) $this->name);
        if ($name === '') {
            return;
        }

        $code = 'BNS-PDF-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
        $existing = DB::table('master_sessions')
            ->where('session_code', $code)
            ->first();

        if (! $existing) {
            $existing = DB::table('master_sessions')
                ->where('subject', $name)
                ->orderBy('id')
                ->first();
        }

        $payload = [
            'subject' => $name,
            'session_code' => $code,
            'tagline' => 'Session PDF',
            'status' => 'published',
            'updated_at' => now(),
        ];

        if ($existing) {
            DB::table('master_sessions')->where('id', $existing->id)->update($payload);

            return;
        }

        $payload['created_at'] = now();
        if (Schema::hasColumn('master_sessions', 'theme_color')) {
            $payload['theme_color'] = '#e07a2f';
        }

        DB::table('master_sessions')->insert($payload);
    }
}
