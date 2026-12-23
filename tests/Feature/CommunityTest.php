<?php

namespace Tests\Feature;

use App\Models\PantryItem;
use App\Models\Recipe;
use App\Models\User;
use App\Services\CommunityRecommender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    use RefreshDatabase;

    private function communityRecipe(array $attrs = []): Recipe
    {
        return Recipe::factory()->create(array_merge([
            'source_input' => ['is_ai_generated' => true],
        ], $attrs));
    }

    public function test_feed_shows_other_users_recipes_but_not_mine_or_hidden_ones(): void
    {
        $me = User::factory()->create();
        $mine = $this->communityRecipe(['user_id' => $me->id, 'title' => 'Resep Milik Saya']);
        $other = $this->communityRecipe(['title' => 'Nasi Goreng Tetangga']);
        $hidden = $this->communityRecipe(['title' => 'Resep Rahasia', 'is_community' => false]);

        $this->actingAs($me)->get(route('community.index'))
            ->assertOk()->assertSee('Resep Komunitas')->assertSee('Nasi Goreng Tetangga')
            ->assertSee('Untuk Anda')->assertSee('Populer')->assertDontSee('Resep saya')
            ->assertDontSee('Resep Milik Saya')->assertDontSee('Resep Rahasia');

        $this->actingAs($me)->get(route('community.index'))
            ->assertOk()->assertSee('Nasi Goreng Tetangga')
            ->assertDontSee('Resep Milik Saya')->assertDontSee('Resep Rahasia');

        $this->actingAs($me)->get(route('community.show', $other->id))->assertOk()->assertSee($other->user->name);
        $this->actingAs($me)->get(route('community.show', $hidden->id))->assertNotFound();
        $this->actingAs($me)->get(route('community.show', $mine->id))->assertRedirect(route('recipes.show', $mine->id));
    }

    public function test_pantry_match_ranks_recipe_higher_with_reason(): void
    {
        $me = User::factory()->create();
        PantryItem::create(['user_id' => $me->id, 'name' => 'Tempe', 'expires_at' => now()->addDay()]);

        $plain = $this->communityRecipe(['title' => 'Biasa']);
        $match = $this->communityRecipe([
            'title' => 'Orek Tempe',
            'ingredients' => [['name' => 'Tempe Papan', 'amount' => '1 papan']],
            'created_at' => now()->subDays(10),
        ]);

        $ranked = app(CommunityRecommender::class)->recommend($me);

        $this->assertSame($match->id, $ranked->first()->id);
        $this->assertStringContainsString('hampir kedaluwarsa', $ranked->first()->rec_reason);
        $this->assertTrue($ranked->contains('id', $plain->id));
    }

    public function test_latest_and_popular_feeds_never_include_my_own_recipes(): void
    {
        $me = User::factory()->create();
        $mine = $this->communityRecipe(['user_id' => $me->id]);
        $old = $this->communityRecipe(['created_at' => now()->subDays(20)]);
        $new = $this->communityRecipe();
        Recipe::factory()->create(['saved_from_id' => $old->id]);

        $recommender = app(CommunityRecommender::class);

        $this->assertSame([$new->id, $old->id], $recommender->recommend($me, 'latest')->pluck('id')->all());
        $this->assertSame($old->id, $recommender->recommend($me, 'popular')->first()->id);
        $this->assertNotContains($mine->id, $recommender->recommend($me)->pluck('id'));
    }

    public function test_photo_recipes_are_cards_and_others_are_compact_posts(): void
    {
        $me = User::factory()->create();
        $this->communityRecipe(['title' => 'Ramen Berfoto', 'image_path' => 'recipes/ramen.jpg']);
        $this->communityRecipe(['title' => 'Tumis Tanpa Foto']);

        $feeds = app(CommunityRecommender::class)->feeds($me, photoLimit: 6, textLimit: 4);
        $this->assertSame(['Ramen Berfoto'], $feeds['for_you']['photo']->pluck('title')->all());
        $this->assertSame(['Tumis Tanpa Foto'], $feeds['for_you']['text']->pluck('title')->all());

        foreach ([route('dashboard'), route('community.index')] as $url) {
            $this->actingAs($me)->get($url)->assertOk()
                ->assertSeeInOrder(['Ramen Berfoto', 'Tumis Tanpa Foto'])
                ->assertSee('window.communityPost', false);
        }
    }

    public function test_recipes_with_the_same_photo_are_spread_apart(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::disk('public')->put('a.jpg', 'same-bytes');
        \Illuminate\Support\Facades\Storage::disk('public')->put('b.jpg', 'same-bytes');
        \Illuminate\Support\Facades\Storage::disk('public')->put('c.jpg', 'other-bytes');

        $me = User::factory()->create();
        $first = $this->communityRecipe(['image_path' => 'a.jpg']);
        $repeat = $this->communityRecipe(['image_path' => 'b.jpg', 'created_at' => now()->subHour()]);
        $different = $this->communityRecipe(['image_path' => 'c.jpg', 'created_at' => now()->subDays(3)]);

        $ids = app(CommunityRecommender::class)->recommend($me)->pluck('id')->all();

        $this->assertSame([$first->id, $different->id, $repeat->id], $ids);
    }

    public function test_saving_copies_recipe_into_my_collection_and_toggles_off(): void
    {
        $me = User::factory()->create();
        $original = $this->communityRecipe(['rating' => 5, 'user_notes' => 'catatan pribadi']);

        $this->actingAs($me)->postJson(route('community.save', $original->id))
            ->assertOk()->assertJson(['is_saved' => true, 'saves' => 1]);

        $copy = Recipe::where('user_id', $me->id)->where('saved_from_id', $original->id)->firstOrFail();
        $this->assertTrue($copy->is_saved);
        $this->assertFalse($copy->is_community);
        $this->assertNull($copy->rating);
        $this->assertNull($copy->user_notes);
        $this->actingAs($me)->get(route('recipes.saved'))->assertSee($original->title);

        $this->actingAs($me)->postJson(route('community.save', $original->id))
            ->assertOk()->assertJson(['is_saved' => false, 'saves' => 0]);
        $this->assertDatabaseMissing('recipes', ['id' => $copy->id]);
    }

    public function test_owner_can_hide_recipe_from_community(): void
    {
        $owner = User::factory()->create();
        $recipe = $this->communityRecipe(['user_id' => $owner->id]);

        $this->actingAs($owner)->postJson(route('recipes.community', $recipe->id))
            ->assertOk()->assertJson(['is_community' => false]);

        $this->actingAs(User::factory()->create())->get(route('community.show', $recipe->id))->assertNotFound();
        $this->actingAs(User::factory()->create())->postJson(route('recipes.community', $recipe->id))->assertNotFound();
    }
}
