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
            ->assertOk()->assertSee('Resep dari komunitas')->assertSee('Nasi Goreng Tetangga')
            ->assertSee('Untuk kamu')->assertSee('Populer')->assertDontSee('Resep saya')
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
        $this->assertSame('Habiskan tempe sebelum kedaluwarsa', $ranked->first()->rec_reason);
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

    public function test_points_are_listed_and_add_up_to_the_score(): void
    {
        $me = User::factory()->create();
        PantryItem::create(['user_id' => $me->id, 'name' => 'Tahu', 'expires_at' => now()->addDays(2)]);
        PantryItem::create(['user_id' => $me->id, 'name' => 'Telur', 'expires_at' => now()->addDays(20)]);
        PantryItem::create(['user_id' => $me->id, 'name' => 'Ayam', 'expires_at' => now()->subDay()]); // past its date

        $recipe = $this->communityRecipe(['ingredients' => [
            ['name' => 'Tahu Putih', 'estimated_price' => 3000],
            ['name' => 'Telur ayam', 'estimated_price' => 4000],
            ['name' => 'Dada ayam', 'estimated_price' => 9000],
        ], 'estimated_cost' => 16000]);
        Recipe::factory()->count(2)->create(['saved_from_id' => $recipe->id]);

        $ranked = app(CommunityRecommender::class)->recommend($me)->firstWhere('id', $recipe->id);

        $this->assertSame(2, $ranked->receipt->haveCount());
        $this->assertSame(9000, $ranked->receipt->toBuyCost());
        $this->assertEquals(
            ['Bahan yang kamu punya' => 6, 'Hampir kedaluwarsa' => 2, 'Banyak disimpan' => 2.2, 'Masih baru' => 2],
            $ranked->rec_points
        );
        $this->assertEqualsWithDelta(array_sum($ranked->rec_points), $ranked->rec_score, 0.001);
        $this->assertSame('Habiskan tahu sebelum kedaluwarsa', $ranked->rec_reason);
    }

    public function test_reason_follows_how_much_is_at_home(): void
    {
        $me = User::factory()->create();
        PantryItem::create(['user_id' => $me->id, 'name' => 'Telur']);
        PantryItem::create(['user_id' => $me->id, 'name' => 'Tomat']);
        $make = fn (string $title, array $names) => $this->communityRecipe(['title' => $title, 'ingredients' => array_map(fn ($name) => ['name' => $name], $names)]);
        $make('Lengkap', ['Telur', 'Tomat']);
        $make('Hampir', ['Telur', 'Tomat', 'Cabai']);
        $make('Setengah', ['Telur', 'Cabai']);
        $make('Kosong', []);

        $this->assertEquals(
            ['Hampir' => 'Sebagian besar bahannya sudah ada', 'Kosong' => null, 'Lengkap' => 'Semua bahannya sudah ada', 'Setengah' => null],
            app(CommunityRecommender::class)->recommend($me)->sortBy('title')->pluck('rec_reason', 'title')->all()
        );
    }

    public function test_cards_show_what_is_at_home_and_explain_only_the_personal_order(): void
    {
        $me = User::factory()->create();
        PantryItem::create(['user_id' => $me->id, 'name' => 'Telur']);
        $this->communityRecipe(['title' => 'Ramen Berfoto', 'image_path' => 'recipes/ramen.jpg', 'ingredients' => [
            ['name' => 'Telur', 'estimated_price' => 4000], ['name' => 'Mi', 'estimated_price' => 6000],
        ], 'estimated_cost' => 10000]);
        $this->communityRecipe(['title' => 'Tumis Tanpa Foto', 'ingredients' => ['Kangkung'], 'estimated_cost' => 5000]);

        foreach ([route('dashboard'), route('community.index')] as $url) {
            $this->actingAs($me)->get($url)->assertOk()
                ->assertSeeInOrder(['Ramen Berfoto', 'Punya 1 dari 2 bahan', 'Tinggal belanja', "Rp\u{00A0}6.000", 'Tumis Tanpa Foto', 'Butuh 1 bahan'])
                ->assertSee('Kenapa resep ini?')->assertSee('aria-controls="why-', false)
                ->assertSee('window.communityPost', false);
        }

        $this->actingAs($me)->get(route('community.index', ['feed' => 'latest']))->assertOk()
            ->assertSee('Dibuat ')->assertDontSee('aria-controls="why-', false);
        $this->actingAs($me)->get(route('community.index', ['type' => 'fbpb']))->assertOk();
    }

    public function test_feed_has_pages_and_an_empty_state_per_type(): void
    {
        $me = User::factory()->create();
        Recipe::factory()->count(11)->create(['type' => 'fcai', 'source_input' => ['is_ai_generated' => true]]);

        $this->actingAs($me)->get(route('community.index'))->assertSee('Halaman 1 dari 2')->assertSee('Berikutnya')->assertDontSee('Sebelumnya');
        $this->actingAs($me)->get(route('community.index', ['page' => 2]))->assertSee('Sebelumnya')->assertDontSee('Berikutnya');
        $this->actingAs($me)->get(route('community.index', ['type' => 'fbpb']))->assertSee('Belum ada resep dari foto')->assertDontSee('Halaman 1');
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
