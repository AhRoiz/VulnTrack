<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vulnerability;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebAppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_and_logout_flow(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('VulnTrack');

        $this->post(route('login.attempt'), [
            'email' => 'admin@vulntrack.com',
            'password' => 'wrong-password',
        ])->assertRedirect();
        $this->assertGuest();

        $this->post(route('login.attempt'), [
            'email' => 'admin@vulntrack.com',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_all_primary_web_pages_render_for_admin(): void
    {
        $admin = User::where('email', 'admin@vulntrack.com')->firstOrFail();

        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Dashboard');
        $this->actingAs($admin)->get(route('vulnerabilities.index'))->assertOk()->assertSee('Kerentanan');
        $this->actingAs($admin)->get(route('vulnerabilities.create'))->assertOk()->assertSee('Kalkulator CVSS v3.1');
        $this->actingAs($admin)->get(route('vulnerabilities.show', 1))->assertOk()->assertSee('VT-0001');
        $this->actingAs($admin)->get(route('assets.index'))->assertOk()->assertSee('Manajemen Aset');
        $this->actingAs($admin)->get(route('audit-logs.index'))->assertOk()->assertSee('Audit Log');
        $this->actingAs($admin)->get(route('forum.index'))->assertOk()->assertSee('Forum Diskusi');
        $this->actingAs($admin)->get(route('forum.index', ['thread' => 1]))->assertOk()->assertSee('Topik #1');
        $this->actingAs($admin)->get(route('guide'))->assertOk()->assertSee('Bantuan & Panduan');
    }

    public function test_rbac_blocks_developer_from_assets_and_create_ticket(): void
    {
        $dev = User::where('email', 'dev@vulntrack.com')->firstOrFail();

        $this->actingAs($dev)->get(route('assets.index'))->assertForbidden();
        $this->actingAs($dev)->get(route('vulnerabilities.create'))->assertForbidden();
        $this->actingAs($dev)->get(route('dashboard'))->assertOk();
    }

    public function test_analyst_can_create_ticket_and_full_workflow_completes(): void
    {
        $analyst = User::where('email', 'analyst@vulntrack.com')->firstOrFail();
        $dev = User::where('email', 'dev@vulntrack.com')->firstOrFail();

        $this->actingAs($analyst)->post(route('vulnerabilities.store'), [
            'title' => 'CSRF bypass pada endpoint ubah email profil',
            'description' => 'Endpoint ubah email tidak memeriksa token CSRF pada metode POST.',
            'asset_id' => 1,
            'assignee_id' => $dev->id,
            'cvss' => [
                'AV' => 'N',
                'AC' => 'L',
                'PR' => 'N',
                'UI' => 'R',
                'S' => 'U',
                'C' => 'N',
                'I' => 'H',
                'A' => 'N',
            ],
        ])->assertRedirect(route('dashboard'));

        $ticket = Vulnerability::latest('id')->firstOrFail();
        $this->assertSame('Open', $ticket->status);
        $this->assertSame('Medium', $ticket->severity);

        $this->actingAs($analyst)->post(route('vulnerabilities.action', $ticket), [
            'action' => 'triage',
            'assignee_id' => $dev->id,
        ])->assertRedirect(route('vulnerabilities.show', $ticket));
        $this->assertSame('Triaged', $ticket->fresh()->status);

        $this->actingAs($dev)->post(route('vulnerabilities.action', $ticket), [
            'action' => 'start_remediation',
        ])->assertRedirect(route('vulnerabilities.show', $ticket));
        $this->assertSame('In Remediation', $ticket->fresh()->status);

        $this->actingAs($dev)->post(route('vulnerabilities.action', $ticket), [
            'action' => 'submit_patch',
            'patch_summary' => 'Menambahkan middleware verifikasi CSRF pada seluruh route perubahan profil.',
            'commit_url' => 'https://github.com/example/customer-portal/pull/99',
        ])->assertRedirect(route('vulnerabilities.show', $ticket));
        $this->assertSame('Re-test', $ticket->fresh()->status);

        $this->actingAs($analyst)->post(route('vulnerabilities.action', $ticket), [
            'action' => 'verify_pass',
        ])->assertRedirect(route('vulnerabilities.show', $ticket));
        $this->assertSame('Closed', $ticket->fresh()->status);
        $this->assertNotNull($ticket->fresh()->closed_at);
    }

    public function test_forum_create_reply_and_toggle_subscription(): void
    {
        $analyst = User::where('email', 'analyst@vulntrack.com')->firstOrFail();

        $res = $this->actingAs($analyst)->post(route('forum.threads.store'), [
            'category' => 'general-updates',
            'subject' => 'Rencana audit keamanan kuartal ini',
            'message' => 'Mohon tim developer menyiapkan dokumentasi endpoint terbaru sebelum pengujian.',
            'subscribe' => '1',
        ]);
        $res->assertRedirect();

        $this->actingAs($analyst)->post(route('forum.replies.store', 1), [
            'message' => 'Jadwal staging sudah dikonfirmasi oleh tim ops.',
        ])->assertRedirect(route('forum.index', ['thread' => 1]));

        $this->actingAs($analyst)->post(route('forum.subscribe.toggle', 1))
            ->assertRedirect(route('forum.index', ['thread' => 1]));
    }
}
