<?php

use App\Services\SupportPrivacy;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_messages', fn (Blueprint $t) => $t->text('analytics_text')->nullable());
        DB::table('ai_messages')->whereIn('role', ['user', 'assistant'])->chunkById(250, function ($messages) {
            foreach ($messages as $row) {
                $text = json_decode($row->content, true);
                if (is_string($text)) {
                    DB::table('ai_messages')->where('id', $row->id)->update(['analytics_text' => SupportPrivacy::mask($text)]);
                }
            }
        });
        $page = DB::table('pages')->where('slug', 'privacy-policy')->first();
        if ($page && ! str_contains($page->body, SupportPrivacy::NOTICE)) {
            DB::table('pages')->where('id', $page->id)->update(['body' => $page->body.SupportPrivacy::NOTICE, 'needs_legal_review' => true, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::table('ai_messages', fn (Blueprint $t) => $t->dropColumn('analytics_text'));
        $page = DB::table('pages')->where('slug', 'privacy-policy')->first();
        if ($page) {
            DB::table('pages')->where('id', $page->id)->update(['body' => str_replace(SupportPrivacy::NOTICE, '', $page->body)]);
        }
    }
};
