<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Models\Vulnerability;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RestApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_auth_login_me_and_logout(): void
    {
        $this->postJson('/api/login', [
            'email' => 'admin@vulntrack.com',
            'password' => 'wrong',
        ])->assertStatus(401);

        $login = $this->postJson('/api/login', [
            'email' => 'admin@vulntrack.com',
            'password' => 'password123',
            'device_name' => 'phpunit',
        ]);

        $login->assertOk()
            ->assertJsonStructure(['message', 'token_type', 'token', 'user' => ['id', 'name', 'email', 'role']]);

        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'admin@vulntrack.com');

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk();
    }

    public function test_unauthenticated_requests_return_401(): void
    {
        $this->getJson('/api/me')->assertStatus(401);
        $this->getJson('/api/assets')->assertStatus(401);
        $this->getJson('/api/vulnerabilities')->assertStatus(401);
        $this->getJson('/api/audit-logs')->assertStatus(401);
    }

    public function test_assets_crud_and_role_protection(): void
    {
        $dev = User::where('email', 'dev@vulntrack.com')->firstOrFail();
        Sanctum::actingAs($dev);

        $this->getJson('/api/assets')->assertOk();
        $this->postJson('/api/assets', [
            'asset_name' => 'Billing Worker',
            'environment' => 'production',
        ])->assertStatus(403);

        $admin = User::where('email', 'admin@vulntrack.com')->firstOrFail();
        Sanctum::actingAs($admin);

        $this->postJson('/api/assets', [
            'asset_name' => 'ab',
            'environment' => 'invalid',
        ])->assertStatus(422);

        $created = $this->postJson('/api/assets', [
            'asset_name' => 'Billing Worker',
            'environment' => 'staging',
            'description' => 'Service pemrosesan tagihan berkala.',
        ]);
        $created->assertStatus(201)->assertJsonPath('data.asset_name', 'Billing Worker');

        $assetId = $created->json('data.id');

        $this->getJson("/api/assets/{$assetId}")->assertOk();

        $this->putJson("/api/assets/{$assetId}", [
            'environment' => 'production',
        ])->assertOk()->assertJsonPath('data.environment', 'production');

        $this->deleteJson("/api/assets/{$assetId}")->assertOk();
        $this->assertDatabaseMissing('assets', ['id' => $assetId]);
        $this->getJson('/api/assets/99999')->assertStatus(404);
    }

    public function test_vulnerabilities_crud_remediations_and_audit_logs(): void
    {
        $analyst = User::where('email', 'analyst@vulntrack.com')->firstOrFail();
        $dev = User::where('email', 'dev@vulntrack.com')->firstOrFail();

        Sanctum::actingAs($analyst);

        $created = $this->postJson('/api/vulnerabilities', [
            'title' => 'Open Redirect pada callback OAuth login',
            'description' => 'Parameter redirect_uri tidak divalidasi terhadap domain internal.',
            'asset_id' => Asset::firstOrFail()->id,
            'assignee_id' => $dev->id,
            'cvss_vector' => 'CVSS:3.1/AV:N/AC:L/PR:N/UI:R/S:C/C:L/I:L/A:N',
        ]);

        $created->assertStatus(201)
            ->assertJsonPath('data.severity', 'Medium')
            ->assertJsonPath('data.cvss_score', 6.1)
            ->assertJsonPath('data.status', 'Open');

        $vulnId = $created->json('data.id');

        $this->patchJson("/api/vulnerabilities/{$vulnId}", [
            'status' => 'Triaged',
        ])->assertOk()->assertJsonPath('data.status', 'Triaged');

        Sanctum::actingAs($dev);

        $this->postJson("/api/vulnerabilities/{$vulnId}/remediations", [
            'patch_summary' => 'Menerapkan allowlist host redirect_uri berdasarkan konfigurasi APP_URL.',
            'commit_url' => 'https://github.com/example/customer-portal/pull/101',
        ])->assertStatus(201);

        $this->getJson("/api/vulnerabilities/{$vulnId}/remediations")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->assertSame('Re-test', Vulnerability::findOrFail($vulnId)->status);

        $this->getJson("/api/audit-logs?vulnerability_id={$vulnId}")
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }
}
