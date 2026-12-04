<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->json('contact_details')->nullable();
        });

        // The layout now shows availability per channel. Only remove the stock notice.
        $contact = DB::table('pages')->where('slug', 'contact')->first(['id', 'body']);
        $body = str_replace("\r\n", "\n", (string) $contact?->body);

        if (hash('sha256', $body) === '4b9ce18a7fb3339caae614cb50e6e154b42df73abc1ef08bb28d5d96dd1ca36d') {
            DB::table('pages')->where('id', $contact->id)->where('body', $contact->body)
                ->update(['body' => substr($body, strpos($body, "\n\n") + 2), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn('contact_details');
        });
    }
};
