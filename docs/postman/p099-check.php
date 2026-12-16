<?php

// TASK-P099: memeriksa lampiran tanpa Postman (berkas dibuat di memori). Dijalankan DI DALAM tinker, setelah
// `php artisan migrate`: include 'docs/postman/p099-check.php';
// Memakai akun p099-check-* (@example.test, RULE-008) yang dibuat dan dihapus di sini. Menulis ke disk privat
// `relaxplan/attachments/{user_id}` lalu membersihkannya. Cetak "OK"/"GAGAL" per butir.

use App\Actions\Relaxplan\ApplySyncMutations;
use App\Actions\Relaxplan\ManageAttachments;
use App\Actions\Relaxplan\PruneSyncData;
use App\Exceptions\AttachmentRejectedException;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

$ok = true;
$check = function (string $label, bool $pass) use (&$ok): void {
    $ok = $ok && $pass;
    echo ($pass ? 'OK     ' : 'GAGAL  ').$label."\n";
};
$rejects = function (callable $fn, string $code) {
    try {
        $fn();
    } catch (AttachmentRejectedException $e) {
        return $e->errorCode === $code;
    }

    return false;
};
$make = function (string $name, string $bytes): UploadedFile {
    $path = tempnam(sys_get_temp_dir(), 'p099');
    file_put_contents($path, $bytes);

    return new UploadedFile($path, $name, null, null, true);
};
$office = function (string $name, string $main) use ($make): UploadedFile {
    $zipPath = tempnam(sys_get_temp_dir(), 'p099z');
    $zip = new ZipArchive;
    $zip->open($zipPath, ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', '<Types/>');
    $zip->addFromString($main, '<x/>');
    $zip->close();

    return $make($name, (string) file_get_contents($zipPath));
};
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
$pdf = "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";

$old = User::where('email', 'like', 'p099-check-%@example.test')->pluck('id');
foreach ($old as $oldId) {
    app(ManageAttachments::class)->purgeUserFiles((int) $oldId);
}
User::whereIn('id', $old)->delete();

$a = User::factory()->create(['email' => 'p099-check-a@example.test']);
$b = User::factory()->create(['email' => 'p099-check-b@example.test']);
$svc = app(ManageAttachments::class);
$sync = app(ApplySyncMutations::class);

$task = (string) Str::uuid();
$push = fn (User $u, string $entity, string $op, string $id, array $data = []) => $sync->handle($u, [[
    'mutation_id' => (string) Str::uuid(), 'entity' => $entity, 'op' => $op, 'id' => $id, 'data' => $data,
]])[0] ?? null;
$push($a, 'task', 'upsert', $task, ['title' => 'Laporan']);

// 1. Tipe: terima png, pdf, xlsx; tolak teks dan zip yang bukan Office; batas jumlah per pemilik.
$r1 = $svc->store($a, (string) Str::uuid(), 'task', $task, $make('foto.png', $png));
$check('png diterima (201 = created)', $r1['created'] === true && $r1['attachment']['mime'] === 'image/png');
$id2 = (string) Str::uuid();
$svc->store($a, $id2, 'task', $task, $make('catatan.pdf', $pdf));
$check('pdf diterima', true);
$id3 = (string) Str::uuid();
$x = $svc->store($a, $id3, 'task', $task, $office('data_praktikum.xlsx', 'xl/workbook.xml'));
$check('xlsx diterima (zip dengan xl/workbook.xml)', $x['attachment']['mime'] === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
$check('lampiran ke-4 ditolak attachments_limit', $rejects(fn () => $svc->store($a, (string) Str::uuid(), 'task', $task, $make('f.png', $png)), 'attachments_limit'));

$task2 = (string) Str::uuid();
$push($a, 'task', 'upsert', $task2, ['title' => 'Lain']);
$check('teks .txt ditolak unsupported_type', $rejects(fn () => $svc->store($a, (string) Str::uuid(), 'task', $task2, $make('a.txt', 'halo')), 'unsupported_type'));
$check('zip biasa berekstensi docx ditolak', $rejects(fn () => $svc->store($a, (string) Str::uuid(), 'task', $task2, $office('x.docx', 'sembarang.xml')), 'unsupported_type'));
$check('di atas 5 MB ditolak file_too_large', $rejects(fn () => $svc->store($a, (string) Str::uuid(), 'task', $task2, $make('besar.pdf', $pdf.str_repeat('0', 5242880))), 'file_too_large'));
$check('pemilik tidak ada ditolak owner_not_found', $rejects(fn () => $svc->store($a, (string) Str::uuid(), 'task', (string) Str::uuid(), $make('f.png', $png)), 'owner_not_found'));
$check('pemilik milik orang lain ditolak owner_not_found', $rejects(fn () => $svc->store($b, (string) Str::uuid(), 'task', $task, $make('f.png', $png)), 'owner_not_found'));

// 2. Idempoten: ID sama, pemilik sama -> objek sama, bukan baris baru.
$again = $svc->store($a, $id2, 'task', $task, $make('catatan.pdf', $pdf));
$check('unggah ulang ID sama: created=false', $again['created'] === false);
$check('baris tetap 3', DB::table('relaxplan_attachments')->where('user_id', $a->id)->whereNull('deleted_at')->count() === 3);

// 3. Kuota: turunkan batas sementara.
config(['relaxboss.relaxplan.attachments_quota_bytes' => $svc->quota($a)['used_bytes'] + 10]);
$check('kuota penuh ditolak quota_exceeded', $rejects(fn () => $svc->store($a, (string) Str::uuid(), 'task', $task2, $make('f.png', $png)), 'quota_exceeded'));
config(['relaxboss.relaxplan.attachments_quota_bytes' => 52428800]);

// 4. Hapus: tombstone, berkas hilang, kuota turun, idempoten, orang lain tidak bisa menghapus.
$path = (string) DB::table('relaxplan_attachments')->where('id', $id2)->value('storage_path');
$before = $svc->quota($a)['used_bytes'];
$svc->delete($b, $id2);
$check('orang lain tidak bisa menghapus', DB::table('relaxplan_attachments')->where('id', $id2)->whereNull('deleted_at')->exists());
$svc->delete($a, $id2);
$svc->delete($a, $id2);
$check('hapus: tombstone', DB::table('relaxplan_attachments')->where('id', $id2)->whereNotNull('deleted_at')->exists());
$check('hapus: berkas dibuang dari disk', ! Storage::disk('local')->exists($path));
$check('hapus: kuota turun', $svc->quota($a)['used_bytes'] < $before);
$check('lampiran terhapus tidak bisa diunduh (find null)', $svc->find($a, $id2) === null);

// 5. Tautan lewat sinkron.
$link = (string) Str::uuid();
$res = $push($a, 'link', 'upsert', $link, ['owner_type' => 'task', 'owner_id' => $task, 'url' => 'https://drive.example.test/x', 'description' => 'Data mentah']);
$check('tautan https diterima', ($res['status'] ?? '') === 'applied');
$bad = $push($a, 'link', 'upsert', (string) Str::uuid(), ['owner_type' => 'task', 'owner_id' => $task, 'url' => 'javascript:alert(1)', 'description' => 'x']);
$check('tautan non-http ditolak', ($bad['status'] ?? '') === 'rejected');
$ghost = $push($a, 'link', 'upsert', (string) Str::uuid(), ['owner_type' => 'task', 'owner_id' => (string) Str::uuid(), 'url' => 'https://a.test', 'description' => 'x']);
$check('tautan ke pemilik yang tidak ada ditolak', ($ghost['status'] ?? '') === 'rejected');
$ro = $push($a, 'attachment', 'upsert', (string) Str::uuid(), ['owner_type' => 'task']);
$check('mutasi attachment lewat sinkron ditolak', ($ro['status'] ?? '') === 'rejected');
for ($i = 0; $i < 9; $i++) {
    $push($a, 'link', 'upsert', (string) Str::uuid(), ['owner_type' => 'task', 'owner_id' => $task, 'url' => 'https://a.test/'.$i, 'description' => 'n'.$i]);
}
$over = $push($a, 'link', 'upsert', (string) Str::uuid(), ['owner_type' => 'task', 'owner_id' => $task, 'url' => 'https://a.test/z', 'description' => 'z']);
$check('tautan ke-11 ditolak (batas 10)', ($over['status'] ?? '') === 'rejected');

// 6. Hapus tugas: tautan dan lampiran ikut tombstone, berkas dibuang.
$path1 = (string) DB::table('relaxplan_attachments')->where('id', $r1['attachment']['id'])->value('storage_path');
$push($a, 'task', 'delete', $task);
$check('hapus tugas: semua tautan tombstone', DB::table('relaxplan_links')->where('owner_id', $task)->whereNull('deleted_at')->count() === 0);
$check('hapus tugas: semua lampiran tombstone', DB::table('relaxplan_attachments')->where('owner_id', $task)->whereNull('deleted_at')->count() === 0);
$check('hapus tugas: berkas dibuang dari disk', ! Storage::disk('local')->exists($path1));

// 7. Prune: tombstone lewat 90 hari dibuang.
DB::table('relaxplan_attachments')->where('owner_id', $task)->update(['deleted_at' => now()->subDays(100)]);
DB::table('relaxplan_links')->where('owner_id', $task)->update(['deleted_at' => now()->subDays(100)]);
$pruned = app(PruneSyncData::class)->handle();
$check('prune membuang tombstone lampiran dan tautan', $pruned['attachments'] >= 3 && $pruned['links'] >= 10);

// 8. Hapus akun: berkas ikut dibuang.
$svc->store($a, (string) Str::uuid(), 'task', $task2, $make('sisa.png', $png));
$dir = 'relaxplan/attachments/'.$a->id;
$check('berkas ada sebelum hapus akun', count(Storage::disk('local')->files($dir)) === 1);
$svc->purgeUserFiles((int) $a->id);
$check('purgeUserFiles membuang folder', ! Storage::disk('local')->exists($dir));

User::whereIn('id', [$a->id, $b->id])->delete();
echo $ok ? "\nSemua OK.\n" : "\nAda yang GAGAL.\n";
