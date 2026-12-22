<?php

namespace Tests\Feature\Berita;

use Tests\BeritaTestCase;

/**
 * BUG-15: filter "Tidak Ditayangkan" di Kelola Berita memakai nilai enum
 * yang benar ("tidak ditayangkan"), bukan "tidak tayang".
 */
class TC_BRT_009_FilterStatusBeritaAdminTest extends BeritaTestCase
{
    public function test_brt_009_filter_tidak_ditayangkan_admin_dan_superadmin(): void
    {
        $admin = $this->buatAdmin();
        $this->buatBerita([
            'judul' => 'Berita Tayang Filter',
            'status' => 'tayang',
            'user_id' => $admin->id,
        ]);
        $this->buatBerita([
            'judul' => 'Berita Draf Filter',
            'status' => 'tidak ditayangkan',
            'user_id' => $admin->id,
        ]);

        $responseAdmin = $this->actingAs($admin)
            ->get(route('admin.kelola-berita', ['status' => ['tidak ditayangkan']]))
            ->assertOk();

        $this->assertSame(
            ['Berita Draf Filter'],
            $responseAdmin->viewData('beritas')->pluck('judul')->all()
        );
        $responseAdmin->assertSee('value="tidak ditayangkan"', false);
        $responseAdmin->assertDontSee('value="tidak tayang"', false);

        $superadmin = $this->buatSuperadmin();
        $this->keluarSebagaiPengunjung();
        $responseSuperadmin = $this->actingAs($superadmin)
            ->get(route('superadmin.kelola-berita', ['status' => ['tidak ditayangkan']]))
            ->assertOk();

        $this->assertSame(
            ['Berita Draf Filter'],
            $responseSuperadmin->viewData('beritas')->pluck('judul')->all()
        );
        $responseSuperadmin->assertSee('value="tidak ditayangkan"', false);
        $responseSuperadmin->assertDontSee('value="tidak tayang"', false);
    }
}
