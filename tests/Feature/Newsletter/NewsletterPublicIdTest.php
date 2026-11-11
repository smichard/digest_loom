<?php

namespace Tests\Feature\Newsletter;

use App\Models\Newsletter;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class NewsletterPublicIdTest extends TestCase
{
    use RefreshDatabase;

    protected function newsletter(string $name = 'Running On Clouds'): Newsletter
    {
        return User::factory()->create()->newsletter()->create(['name' => $name, 'introduction' => '']);
    }

    public function test_the_id_is_12_lowercase_letters_and_digits(): void
    {
        $this->assertMatchesRegularExpression('/^[a-z0-9]{12}$/', $this->newsletter()->public_id);
    }

    public function test_two_newsletters_with_one_name_have_different_ids(): void
    {
        $first = $this->newsletter('Weekly Links');
        $second = $this->newsletter('Weekly Links');

        $this->assertNotSame($first->public_id, $second->public_id);
    }

    public function test_the_id_never_changes(): void
    {
        $newsletter = $this->newsletter();
        $id = $newsletter->public_id;

        $newsletter->update(['name' => 'Cloud Notes']);
        $newsletter->public_id = 'aaaaaaaaaaaa';
        $newsletter->save();

        $this->assertSame($id, $newsletter->fresh()->public_id);
        $this->assertSame('Cloud Notes', $newsletter->fresh()->name);
    }

    public function test_the_database_refuses_the_same_id_twice(): void
    {
        $first = $this->newsletter();
        $second = $this->newsletter();

        $this->expectException(QueryException::class);
        Newsletter::query()->whereKey($second->id)->update(['public_id' => $first->public_id]);
    }

    public function test_deleting_the_user_removes_the_newsletter(): void
    {
        $newsletter = $this->newsletter();

        $newsletter->user->delete();

        $this->assertSame(0, Newsletter::query()->count());
    }
}
