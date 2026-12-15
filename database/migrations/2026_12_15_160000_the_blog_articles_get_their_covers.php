<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * A cover for each of the seven articles, made from the shop's own designs.
 *
 * The files are put on the public disk under blog/, where the admin keeps
 * its own uploads: the cover field there drops a path it cannot find on that
 * disk, so a picture kept anywhere else would vanish on the next save.
 * A cover the owner has already chosen is left alone.
 */
return new class extends Migration
{
    private const COVERS = [
        'yeni-il-dizaynlari' => 'yeni-il.jpg',
        'qutuya-hansi-sekli-secmek' => 'hansi-sekil.jpg',
        'qutuya-ne-yazmaq' => 'ne-yazmaq.jpg',
        'sifaris-nece-hazirlanir' => 'nece-hazirlanir.jpg',
        'canli-sekil-nedir' => 'canli-sekil.jpg',
        'ulduz-xeritesi-ve-lokasiya' => 'ulduz-xeritesi.jpg',
        'uzaqdan-hediyye-gondermek' => 'uzaqdan.jpg',
    ];

    public function up(): void
    {
        foreach (self::COVERS as $slug => $file) {
            $id = DB::table('posts')->where('slug', $slug)->where('locale', 'az')->value('id');
            $source = database_path('data/blog-covers/' . $file);

            if (! $id || ! is_file($source)) {
                continue;
            }

            $path = 'blog/cover-' . $file;

            if (! Storage::disk('public')->put($path, file_get_contents($source))) {
                throw new RuntimeException("Could not write $path");
            }

            // The article and its Russian and English versions.
            DB::table('posts')
                ->where(fn ($q) => $q->where('id', $id)->orWhere('alt_of', $id))
                ->where(fn ($q) => $q->whereNull('cover')->orWhere('cover', ''))
                ->update(['cover' => $path]);
        }
    }

    public function down(): void
    {
        foreach (self::COVERS as $file) {
            DB::table('posts')->where('cover', 'blog/cover-' . $file)->update(['cover' => null]);
            Storage::disk('public')->delete('blog/cover-' . $file);
        }
    }
};
