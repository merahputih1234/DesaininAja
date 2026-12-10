<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\BuildsOrders;
use Tests\TestCase;

class OrderFilesTest extends TestCase
{
    use BuildsOrders, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
    }

    private function orderFor(string $designerEmail, string $status = 'menunggu_pengerjaan'): Order
    {
        return $this->createOrder(['designer_id' => $this->user($designerEmail)->employee->id, 'status' => $status]);
    }

    public function test_designer_uploads_to_own_order_and_files_are_private(): void
    {
        Storage::fake('public');
        $order = $this->orderFor('fadila@desaininaja.test');

        $this->as('fadila@desaininaja.test')->post("/pesanan/{$order->id}/berkas", ['type' => 'design', 'file' => UploadedFile::fake()->image('desain-v1.png', 400, 400)])->assertSessionHasNoErrors();

        $file = DB::table('order_files')->where('order_id', $order->id)->sole();
        $this->assertSame('design', $file->type);
        $this->assertSame('desain-v1.png', $file->original_name);
        Storage::disk('local')->assertExists($file->path);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertDatabaseHas('audit_logs', ['action' => 'order_file.uploaded', 'entity_id' => $order->id]);

        $this->as('fadila@desaininaja.test')->get("/pesanan/{$order->id}/berkas/{$file->id}")->assertOk();
        $this->admin()->get("/pesanan/{$order->id}/berkas/{$file->id}")->assertOk();
        $this->as('ifan@desaininaja.test')->get("/pesanan/{$order->id}/berkas/{$file->id}")->assertOk();
        $this->as('della@desaininaja.test')->get("/pesanan/{$order->id}/berkas/{$file->id}")->assertNotFound();
        $this->as('fadila@desaininaja.test')->get("/pesanan/{$order->id}")->assertOk()->assertSee('desain-v1.png');
    }

    public function test_upload_permissions_and_validation(): void
    {
        $order = $this->orderFor('fadila@desaininaja.test');
        $upload = fn (string $as, array $o = []) => $this->as($as)->post("/pesanan/{$order->id}/berkas", $o + ['type' => 'design', 'file' => UploadedFile::fake()->image('a.jpg')]);

        $upload('della@desaininaja.test')->assertNotFound();                                    // pesanan orang lain
        $upload('ifan@desaininaja.test')->assertForbidden();                                    // bendahara hanya melihat
        $upload('fadila@desaininaja.test', ['type' => 'final'])->assertSessionHasErrors('type'); // desainer hanya jenis desain
        $upload('fadila@desaininaja.test', ['file' => UploadedFile::fake()->create('x.exe', 10, 'application/x-msdownload')])->assertSessionHasErrors('file');
        $upload('fadila@desaininaja.test', ['file' => UploadedFile::fake()->create('besar.pdf', 21000, 'application/pdf')])->assertSessionHasErrors('file');
        $this->assertSame(0, DB::table('order_files')->count());

        $upload('fakhriza@desaininaja.test', ['type' => 'final', 'file' => UploadedFile::fake()->create('final.zip', 100, 'application/zip')])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('order_files', ['order_id' => $order->id, 'type' => 'final']);
    }

    public function test_delete_rules_and_closed_orders(): void
    {
        $order = $this->orderFor('fadila@desaininaja.test');
        $this->as('fadila@desaininaja.test')->post("/pesanan/{$order->id}/berkas", ['type' => 'design', 'file' => UploadedFile::fake()->image('a.jpg')]);
        $this->admin()->post("/pesanan/{$order->id}/berkas", ['type' => 'brief', 'file' => UploadedFile::fake()->image('brief.jpg')]);
        $mine = DB::table('order_files')->where('type', 'design')->first();
        $adminsFile = DB::table('order_files')->where('type', 'brief')->first();

        $this->as('fadila@desaininaja.test')->delete("/pesanan/{$order->id}/berkas/{$adminsFile->id}")->assertForbidden();
        $this->as('fadila@desaininaja.test')->delete("/pesanan/{$order->id}/berkas/{$mine->id}")->assertRedirect();
        Storage::disk('local')->assertMissing($mine->path);
        $this->assertDatabaseMissing('order_files', ['id' => $mine->id]);

        $this->admin()->post("/pesanan/{$order->id}/status", ['status' => 'dibatalkan', 'reason' => 'batal']);
        $this->admin()->post("/pesanan/{$order->id}/berkas", ['type' => 'design', 'file' => UploadedFile::fake()->image('b.jpg')])->assertForbidden();
    }

    public function test_revision_notes_are_recorded_and_resolved(): void
    {
        $order = $this->orderFor('fadila@desaininaja.test');
        $go = fn (string $to, array $x = []) => $this->admin()->post("/pesanan/{$order->id}/status", ['status' => $to] + $x)->assertSessionHasNoErrors();

        $go('sedang_dikerjakan');
        $go('menunggu_qc');
        $go('menunggu_revisi', ['notes' => 'Ganti warna jadi hijau']);

        $rev = DB::table('order_revisions')->where('order_id', $order->id)->sole();
        $this->assertSame(1, (int) $rev->number);
        $this->assertSame('Ganti warna jadi hijau', $rev->notes);
        $this->assertNull($rev->resolved_at);
        $this->as('fadila@desaininaja.test')->get("/pesanan/{$order->id}")->assertOk()->assertSee('Ganti warna jadi hijau');

        $this->as('fadila@desaininaja.test')->post("/pesanan/{$order->id}/status", ['status' => 'sedang_dikerjakan'])->assertSessionHasNoErrors();
        $this->assertNotNull(DB::table('order_revisions')->where('id', $rev->id)->value('resolved_at'));
    }
}
