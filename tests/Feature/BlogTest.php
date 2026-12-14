<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\BlogReaction;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed();

        return User::factory()->create([
            'role_id' => Role::where('slug', Role::ADMIN)->value('id'),
            'email_verified_at' => now(),
        ]);
    }

    private function member(): User
    {
        $this->seed();

        return User::factory()->create(['email_verified_at' => now()]);
    }

    public function test_guests_only_see_published_posts_on_the_blog_index(): void
    {
        BlogPost::factory()->create(['title' => 'Yayindaki yazi']);
        BlogPost::factory()->draft()->create(['title' => 'Taslak yazi']);

        $this->get(route('blog.index'))
            ->assertOk()
            ->assertSee('Yayindaki yazi')
            ->assertDontSee('Taslak yazi');
    }

    public function test_drafts_are_hidden_from_other_members_but_visible_to_their_author(): void
    {
        $author = $this->member();
        $draft = BlogPost::factory()->draft()->create(['user_id' => $author->id]);

        $this->actingAs($this->member())->get(route('blog.show', $draft))->assertNotFound();
        $this->actingAs($author)->get(route('blog.show', $draft))->assertOk();
    }

    public function test_guests_cannot_comment(): void
    {
        $post = BlogPost::factory()->create();

        $this->post(route('blog.comments.store', $post), ['body' => 'Selam'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('blog_comments', 0);
    }

    public function test_member_comment_is_stored_against_the_post(): void
    {
        $post = BlogPost::factory()->create();
        $member = $this->member();

        $this->actingAs($member)
            ->post(route('blog.comments.store', $post), ['body' => 'Harika analiz'])
            ->assertRedirect();

        $this->assertDatabaseHas('blog_comments', [
            'blog_post_id' => $post->id,
            'user_id' => $member->id,
            'body' => 'Harika analiz',
        ]);
    }

    public function test_reacting_again_removes_the_reaction_and_a_different_one_switches_it(): void
    {
        $post = BlogPost::factory()->create();
        $member = $this->member();

        $this->actingAs($member)->post(route('blog.reactions.store', [$post, 'like']));
        $this->assertDatabaseHas('blog_reactions', ['blog_post_id' => $post->id, 'user_id' => $member->id, 'type' => 'like']);

        $this->actingAs($member)->post(route('blog.reactions.store', [$post, 'dislike']));
        $this->assertDatabaseHas('blog_reactions', ['blog_post_id' => $post->id, 'user_id' => $member->id, 'type' => 'dislike']);
        $this->assertSame(1, BlogReaction::where('blog_post_id', $post->id)->count());

        $this->actingAs($member)->post(route('blog.reactions.store', [$post, 'dislike']));
        $this->assertDatabaseCount('blog_reactions', 0);
    }

    public function test_members_cannot_edit_posts_they_do_not_own(): void
    {
        $post = BlogPost::factory()->create();

        $this->actingAs($this->member())
            ->get(route('dashboard.posts.edit', $post))
            ->assertForbidden();
    }

    public function test_admin_can_publish_a_post_from_the_admin_panel(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.posts.store'), [
            'title' => 'Hafta sonu analizi',
            'excerpt' => 'Kisa ozet',
            'body' => '## Baslik\n\nIcerik',
            'status' => 'published',
        ])->assertRedirect();

        $this->assertDatabaseHas('blog_posts', [
            'title' => 'Hafta sonu analizi',
            'status' => 'published',
            'user_id' => $admin->id,
        ]);
    }
}
