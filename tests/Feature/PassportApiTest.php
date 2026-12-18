<?php

namespace Tests\Feature;

use App\Models\Laureate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use Tests\TestCase;

class PassportApiTest extends TestCase
{
    use RefreshDatabase;

    private function laureate(User $owner, string $name = 'Тестовый лауреат'): Laureate
    {
        return $owner->laureates()->create([
            'name' => $name,
            'birth_date' => '1955-05-21',
            'citizenship' => 'Франция',
            'award_year' => 2012,
            'works' => ['Книга'],
        ]);
    }

    private function payload(): array
    {
        return [
            'name' => 'Новый лауреат',
            'birth_date' => '1960-05-21',
            'citizenship' => 'Россия',
            'award_year' => 2010,
            'works' => ['Роман', 'Повесть'],
        ];
    }

    public function test_oauth2_authentication_required_but_web_catalog_still_works(): void
    {
        $this->getJson('/api/laureates')->assertUnauthorized();
        $this->postJson('/api/comments', ['laureate_id' => 1, 'body' => 'Проверка'])->assertUnauthorized();
        $this->get('/laureates')->assertOk();
        $this->get('/profile/api')->assertRedirect(route('login'));
    }

    public function test_get_laureates_returns_friend_flag_for_owner_of_bearer_token(): void
    {
        $viewer = User::factory()->create();
        $friend = User::factory()->create();
        $stranger = User::factory()->create();
        $viewer->addFriend($friend);
        $laureate = $this->laureate($friend, 'Запись друга');
        $this->laureate($stranger, 'Чужая запись');

        Passport::actingAs($viewer);

        $this->getJson('/api/laureates')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonFragment(['name' => 'Запись друга', 'is_friend' => true])
            ->assertJsonFragment(['name' => 'Чужая запись', 'is_friend' => false]);
        $this->getJson('/api/laureates/'.$laureate->id)->assertOk()
            ->assertJsonPath('data.owner.username', $friend->username)
            ->assertJsonPath('data.is_friend', true);
    }

    public function test_post_and_put_laureates_validate_owner_and_permissions(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        Passport::actingAs($owner);

        $this->postJson('/api/laureates', ['name' => 'X'])->assertUnprocessable()
            ->assertJsonValidationErrors(['birth_date', 'citizenship', 'award_year', 'works']);
        $data = $this->payload();
        $data['user_id'] = $outsider->id;
        $id = $this->postJson('/api/laureates', $data)->assertCreated()
            ->assertJsonPath('data.user_id', $owner->id)->json('data.id');
        $this->assertDatabaseHas('laureates', ['id' => $id, 'user_id' => $owner->id]);

        $this->putJson('/api/laureates/'.$id, ['name' => 'Правка владельца'])
            ->assertOk()->assertJsonPath('data.name', 'Правка владельца');

        Passport::actingAs($outsider);
        $this->putJson('/api/laureates/'.$id, ['name' => 'Чужая правка'])->assertForbidden();

        Passport::actingAs($admin);
        $this->putJson('/api/laureates/'.$id, ['name' => 'Правка админа'])
            ->assertOk()->assertJsonPath('data.name', 'Правка админа');
    }

    public function test_comment_resource_includes_laureate_and_friend_flags(): void
    {
        $viewer = User::factory()->create();
        $friend = User::factory()->create();
        $viewer->addFriend($friend);
        $laureate = $this->laureate($friend);
        $comment = $laureate->comments()->create(['user_id' => $friend->id, 'body' => 'Текст друга']);

        Passport::actingAs($viewer);
        $this->getJson('/api/comments')->assertOk()
            ->assertJsonPath('data.0.is_friend', true)
            ->assertJsonPath('data.0.laureate.id', $laureate->id)
            ->assertJsonPath('data.0.laureate.is_friend', true)
            ->assertJsonPath('data.0.laureate.owner.username', $friend->username);
        $this->getJson('/api/comments/'.$comment->id)->assertOk()
            ->assertJsonPath('data.body', 'Текст друга')
            ->assertJsonPath('data.laureate.name', $laureate->name);
    }

    public function test_post_and_put_comment_respect_author_and_admin(): void
    {
        $owner = User::factory()->create();
        $author = User::factory()->create();
        $outsider = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $laureate = $this->laureate($owner);

        Passport::actingAs($author);
        $id = $this->postJson('/api/comments', [
            'laureate_id' => $laureate->id, 'body' => 'Первый текст',
        ])->assertCreated()
            ->assertJsonPath('data.laureate.id', $laureate->id)
            ->assertJsonPath('data.user_id', $author->id)->json('data.id');

        $this->putJson('/api/comments/'.$id, ['body' => 'Текст автора'])
            ->assertOk()->assertJsonPath('data.body', 'Текст автора');

        Passport::actingAs($outsider);
        $this->putJson('/api/comments/'.$id, ['body' => 'Чужой текст'])->assertForbidden();

        Passport::actingAs($admin);
        $this->putJson('/api/comments/'.$id, ['body' => 'Правка админа'])
            ->assertOk()->assertJsonPath('data.body', 'Правка админа');
    }

    public function test_web_profile_issues_a_real_passport_token_and_revokes_it(): void
    {
        $user = User::factory()->create();
        app(ClientRepository::class)->createPersonalAccessGrantClient('ЛР6-тест', 'users');

        $this->actingAs($user)->get('/profile/api')->assertOk()->assertSee('OAuth2');
        $this->post('/profile/api/tokens', ['name' => 'Postman test'])
            ->assertRedirect(route('profile.api'))->assertSessionHas('new_api_token');

        $token = session('new_api_token');
        $this->assertNotEmpty($token);
        $this->withToken($token)->getJson('/api/laureates')->assertOk();

        $record = $user->tokens()->where('revoked', false)->firstOrFail();
        $this->delete(route('profile.api.tokens.destroy', $record->id))
            ->assertRedirect(route('profile.api'));
        $this->assertTrue((bool) $record->fresh()->revoked);
    }
}
