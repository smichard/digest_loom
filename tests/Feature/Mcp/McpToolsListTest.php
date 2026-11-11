<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Failure;
use App\Mcp\Tokens;
use App\Mcp\Tools\AddToShareList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class McpToolsListTest extends TestCase
{
    use InteractsWithReader;
    use RefreshDatabase;

    /**
     * @return array<string, array<string, mixed>> The listed tools by name
     */
    protected function listed(User $user): array
    {
        $token = app(Tokens::class)->createFor($user);
        $response = $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list', 'params' => (object) []], ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json, text/event-stream'])->assertOk();

        return collect($response->json('result.tools'))->keyBy('name')->all();
    }

    public function test_every_tool_is_listed_for_starter_and_pro(): void
    {
        $this->enableBilling();
        $starter = $this->listed(User::factory()->create());
        $pro = $this->listed($this->pro());

        $this->assertEquals($starter, $pro);
        $this->assertEqualsCanonicalizing([
            'get_posts', 'search_posts', 'get_post', 'get_new_count', 'list_feeds', 'list_tags', 'mark_posts', 'add_to_share_list',
            'list_share_list', 'remove_from_share_list', 'create_digest', 'list_digests', 'delete_digest',
        ], array_keys($starter));
        foreach (array_keys($starter) as $name) {
            $this->assertArrayHasKey($name, $starter);
            $this->assertNotSame('', $starter[$name]['description']);
        }
    }

    public function test_annotations_say_which_tools_read_and_which_delete(): void
    {
        $tools = $this->listed(User::factory()->create());

        foreach (['get_posts', 'search_posts', 'get_post', 'get_new_count', 'list_feeds', 'list_tags', 'list_share_list', 'list_digests'] as $name) {
            $this->assertTrue($tools[$name]['annotations']['readOnlyHint'], $name);
        }
        foreach (['mark_posts', 'add_to_share_list', 'create_digest', 'remove_from_share_list', 'delete_digest'] as $name) {
            $this->assertFalse($tools[$name]['annotations']['readOnlyHint'] ?? false, $name);
        }
        foreach (['remove_from_share_list', 'delete_digest'] as $name) {
            $this->assertTrue($tools[$name]['annotations']['destructiveHint'], $name);
        }
        $this->assertTrue($tools['mark_posts']['annotations']['destructiveHint']);
        $this->assertTrue($tools['mark_posts']['annotations']['idempotentHint']);
        $this->assertFalse($tools['add_to_share_list']['annotations']['destructiveHint']);
    }

    public function test_a_wrong_action_says_which_are_accepted(): void
    {
        $user = User::factory()->create();

        $this->callTool($user, \App\Mcp\Tools\MarkPosts::class, ['ids' => [1], 'action' => 'read'])->assertHasErrors(['The accepted actions are star and unstar.']);
    }

    public function test_inputs_are_typed(): void
    {
        $tools = $this->listed(User::factory()->create());

        $mark = $tools['mark_posts']['inputSchema'];
        $this->assertSame('array', $mark['properties']['ids']['type']);
        $this->assertSame(50, $mark['properties']['ids']['maxItems']);
        $this->assertSame(['star', 'unstar'], $mark['properties']['action']['enum']);
        $this->assertEqualsCanonicalizing(['ids', 'action'], $mark['required']);
        $this->assertSame(50, $tools['get_posts']['inputSchema']['properties']['limit']['maximum']);
    }

    public function test_a_refusal_carries_its_code_in_text_and_structure(): void
    {
        $this->enableBilling();
        $user = User::factory()->create();

        $this->callTool($user, AddToShareList::class, ['ids' => [1]])
            ->assertHasErrors([Failure::PLAN_UPGRADE_REQUIRED . ': The share list is part of Pro.'])
            ->assertStructuredContentPaths(['error.code' => 'PLAN_UPGRADE_REQUIRED', 'error.message' => 'The share list is part of Pro.']);
    }
}
