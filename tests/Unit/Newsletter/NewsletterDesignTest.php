<?php

namespace Tests\Unit\Newsletter;

use App\Models\User;
use App\Newsletter\NewsletterDesign;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class NewsletterDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_blocks(): void
    {
        $this->assertNull(NewsletterDesign::blocksError(['links']));
        $this->assertNull(NewsletterDesign::blocksError(['footer', 'links', 'title']));
        $this->assertNull(NewsletterDesign::blocksError(NewsletterDesign::BLOCKS));
    }

    public function test_invalid_blocks(): void
    {
        foreach ([
            'missing links' => ['title', 'body'],
            'empty' => [],
            'duplicate' => ['links', 'title', 'title'],
            'unknown key' => ['links', 'banner'],
            'not a string' => ['links', 3],
            'not a list' => ['a' => 'links'],
            'not an array' => 'links',
        ] as $case => $blocks) {
            $this->assertSame(NewsletterDesign::BLOCKS_MESSAGE, NewsletterDesign::blocksError($blocks), $case);
        }
    }

    public function test_defaults(): void
    {
        $this->assertSame([
            'template' => 'list',
            'blocks' => ['title', 'body', 'links', 'footer'],
            'tagline' => '',
            'footer' => '',
            'accent' => '#2563eb',
        ], NewsletterDesign::of(null));

        $user = User::factory()->create();
        $user->newsletter()->create(['name' => 'Weekly', 'introduction' => '']);
        $this->assertSame(NewsletterDesign::DEFAULT, NewsletterDesign::of($user->newsletter()->first()));
        $this->assertSame(NewsletterDesign::DEFAULT, NewsletterDesign::of($user->newsletter()->make()));
    }

    public function test_saved_design(): void
    {
        $user = User::factory()->create();
        $user->newsletter()->create(['name' => 'Weekly', 'introduction' => '', 'design_template' => 'grid', 'design_blocks' => ['links', 'closing'], 'design_accent' => '#cc3300']);

        $this->assertSame([
            'template' => 'grid',
            'blocks' => ['links', 'closing'],
            'tagline' => '',
            'footer' => '',
            'accent' => '#cc3300',
        ], NewsletterDesign::of($user->newsletter()->first()));
    }

    public function test_the_closing_text_is_not_part_of_the_design(): void
    {
        $this->assertArrayNotHasKey('closing', NewsletterDesign::rules());
        $this->assertArrayNotHasKey('closing', NewsletterDesign::DEFAULT);
    }

    public function test_rules(): void
    {
        $valid = ['template' => 'grid', 'blocks' => ['links'], 'tagline' => null, 'footer' => '', 'accent' => '#AABBCC'];
        $this->assertTrue(Validator::make($valid, NewsletterDesign::rules())->passes());

        foreach ([
            'template' => 'gallery',
            'blocks' => ['title'],
            'tagline' => str_repeat('t', 2001),
            'footer' => str_repeat('f', 2001),
            'accent' => 'red',
        ] as $field => $value) {
            $validator = Validator::make([...$valid, $field => $value], NewsletterDesign::rules(), NewsletterDesign::messages());
            $this->assertSame([$field], $validator->errors()->keys(), $field);
        }
        foreach (['#abc', '#abcdefg', 'abcdef', '#ab"def'] as $accent) {
            $this->assertTrue(Validator::make([...$valid, 'accent' => $accent], NewsletterDesign::rules())->fails(), $accent);
        }
    }
}
