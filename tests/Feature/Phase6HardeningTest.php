<?php

namespace Tests\Feature;

use App\Mail\GroupInvitationMail;
use App\Models\User;
use App\Services\GroupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase6HardeningTest extends TestCase
{
    use RefreshDatabase;

    private const VALID_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

    private const VALID_WEBP_BASE64 = 'UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASoBAAEAAwA0JaQAA3AA/vuUAAA=';

    private GroupService $groupService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->groupService = app(GroupService::class);
    }

    private function fakePng(string $name = 'avatar.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, (string) base64_decode(self::VALID_PNG_BASE64, true));
    }

    private function fakeWebp(string $name = 'avatar.webp'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, (string) base64_decode(self::VALID_WEBP_BASE64, true));
    }

    public function test_health_db_endpoint_is_hidden_when_unconfigured_and_requires_valid_token_header(): void
    {
        config()->set('services.health_check.token', '');

        $this->getJson(route('health.db'))->assertNotFound();

        config()->set('services.health_check.token', 'token-secreto-keepalive-2026');

        $this->getJson(route('health.db'))->assertUnauthorized();

        $this->getJson(route('health.db'), [
            'X-Health-Token' => 'token-incorreto',
        ])->assertUnauthorized();

        $this->getJson(route('health.db'), [
            'X-Health-Token' => 'token-secreto-keepalive-2026',
        ])
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'database' => 'connected',
            ]);
    }

    public function test_security_headers_are_applied_to_web_responses(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_user_can_upload_replace_access_via_signed_url_and_remove_private_avatar_rf_aut_007(): void
    {
        Storage::fake('photos');

        $user = User::factory()->create(['name' => 'João Silva']);
        $otherUser = User::factory()->create(['name' => 'Outro Usuário']);
        $this->groupService->createPersonalGroup($user);
        $this->groupService->createPersonalGroup($otherUser);

        // Bloqueia arquivo malicioso disfarçado com extensão de imagem
        $disguised = UploadedFile::fake()->createWithContent('falso.webp', '<?php echo "hack";');
        $this->actingAs($user)
            ->postJson(route('profile.avatar.update'), ['avatar' => $disguised])
            ->assertStatus(422)
            ->assertJsonValidationErrors('avatar');

        // Envia primeiro avatar PNG privado (disk + path)
        $this->actingAs($user)
            ->postJson(route('profile.avatar.update'), ['avatar' => $this->fakePng('foto1.png')])
            ->assertOk();

        $user->refresh();
        $firstPath = $user->avatar_path;
        $this->assertSame('photos', $user->avatar_disk);
        $this->assertNotNull($firstPath);
        $this->assertStringStartsWith("users/{$user->id}/avatars/", $firstPath);
        Storage::disk('photos')->assertExists($firstPath);

        // URL assinada funciona para o próprio usuário e bloqueia terceiros (uid assinado)
        $this->actingAs($user);
        $signedUrl = $user->avatarUrl();
        $this->assertNotNull($signedUrl);

        $this->actingAs($user)->get($signedUrl)->assertOk();
        $this->actingAs($otherUser)->get($signedUrl)->assertForbidden();

        // Substitui o avatar por WebP: remove o arquivo anterior pós-commit
        $this->actingAs($user)
            ->postJson(route('profile.avatar.update'), ['avatar' => $this->fakeWebp('foto2.webp')])
            ->assertOk();

        $user->refresh();
        $secondPath = $user->avatar_path;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('photos')->assertMissing($firstPath);
        Storage::disk('photos')->assertExists($secondPath);

        // Remove o avatar mantendo coerência ck_users_avatar_storage (disk=null e path=null)
        $this->actingAs($user)
            ->deleteJson(route('profile.avatar.destroy'))
            ->assertOk();

        $user->refresh();
        $this->assertNull($user->avatar_disk);
        $this->assertNull($user->avatar_path);
        Storage::disk('photos')->assertMissing($secondPath);
    }

    public function test_brevo_https_api_mail_transport_dispatches_transactional_email_over_port_443(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => '<test-123@brevo>'], 201),
        ]);

        config()->set('mail.default', 'brevo');
        config()->set('services.brevo.key', 'xkeysib-fake-test-key-999');
        config()->set('mail.from.address', 'diario@example.com');
        config()->set('mail.from.name', 'Diário Gastronômico');

        $inviter = User::factory()->create(['name' => 'João Silva', 'email' => 'joao@example.com']);
        $group = $this->groupService->createPersonalGroup($inviter);
        $invite = $this->groupService->invite($group, $inviter, 'maria@example.com');

        Mail::mailer('brevo')
            ->to('maria@example.com')
            ->send(new GroupInvitationMail($invite['invitation'], $invite['token']));

        Http::assertSent(function (HttpClientRequest $request): bool {
            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request->hasHeader('api-key', 'xkeysib-fake-test-key-999')
                && ($request['sender']['email'] ?? null) === 'diario@example.com'
                && ($request['to'][0]['email'] ?? null) === 'maria@example.com'
                && isset($request['htmlContent']);
        });
    }
}
