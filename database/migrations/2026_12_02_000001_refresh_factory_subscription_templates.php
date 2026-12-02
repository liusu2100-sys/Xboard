<?php

use App\Models\SubscribeTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Match only the exact old factory profiles, including admin-trimmed copies.
        $factoryHashes = [
            'surge' => 'ccb5faa979bd151079355c1e308d100b857dac4ab89b6c5e039aa24839ae129b',
            'surfboard' => 'f57e3309c026693519d28688e8ed1271ddab3dc085b35b083ecc60f6c001e474',
        ];
        foreach ($factoryHashes as $name => $hash) {
            DB::transaction(function () use ($name, $hash) {
                $template = SubscribeTemplate::where('name', $name)->lockForUpdate()->first();
                $content = $template?->content ?? '';
                if (hash('sha256', rtrim($content, "\r\n")) !== $hash) {
                    return;
                }
                $content = str_replace("DOMAIN-SUFFIX,edgekey.net,Proxy\n", '', $content);
                if ($name === 'surge') {
                    $content = preg_replace('/^external-controller-access = .*\n/m', '', $content);
                }
                $template->update(['content' => $content]);
            });
            SubscribeTemplate::flushCache($name);
        }
    }

    public function down(): void
    {
        // The revised profiles also work with the older application.
    }
};
