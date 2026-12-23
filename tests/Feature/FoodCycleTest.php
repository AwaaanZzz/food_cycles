<?php

namespace Tests\Feature;

use App\Models\PantryItem;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class FoodCycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_landing_page_and_user_goes_to_dashboard(): void
    {
        $this->get('/')->assertOk()->assertSee('tanpa sisa', false)->assertSee('Masak enak dari bahan yang ada di rumah')->assertSee('Daftar gratis')
            ->assertSee('<meta property="og:title"', false);

        $this->actingAs(User::factory()->create())->get('/')->assertRedirect(route('dashboard'));
    }

    public function test_protected_pages_redirect_guests_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_custom_404_page_is_in_indonesian(): void
    {
        $this->get('/halaman-yang-tidak-ada')->assertNotFound()->assertSee('Halaman Tidak Ditemukan');
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get(route('login'));
        $response->assertStatus(200);
        $response->assertSee('FoodCycle');
    }

    public function test_register_screen_can_be_rendered(): void
    {
        $response = $this->get(route('register'));
        $response->assertStatus(200);
        $response->assertSee('Daftar gratis')->assertSee('Ulangi kata sandi');
    }

    public function test_new_users_can_register_with_preferences(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'dietary_preferences' => ['Halal', 'Rendah Gula'],
            'available_tools' => ['Kompor Gas/Listrik', 'Rice Cooker'],
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard'));

        $user = User::where('email', 'budi@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasDietaryPreference('Halal'));
        $this->assertTrue($user->hasCookingTool('Rice Cooker'));
    }

    public function test_user_can_login_with_correct_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'test@foodcycle.id',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post(route('login'), [
            'email' => 'test@foodcycle.id',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));
    }

    public function test_user_can_update_kitchen_and_dietary_preferences(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('preferences.update'), [
            'dietary_preferences' => ['Vegetarian', 'Bebas Gluten'],
            'available_tools' => ['Air Fryer', 'Blender'],
        ]);

        $response->assertSessionHas('success');
        $user->refresh();
        $this->assertTrue($user->hasDietaryPreference('Vegetarian'));
        $this->assertTrue($user->hasCookingTool('Air Fryer'));
    }

    public function test_new_accounts_start_with_tools_that_are_on_the_list(): void
    {
        $this->post(route('register'), ['name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123']);
        $user = User::where('email', 'budi@example.com')->first();
        $basic = ['Kompor Gas/Listrik', 'Wajan / Kuali', 'Rice Cooker'];
        $this->assertSame($basic, $user->available_tools);

        // Accounts from before had short names, and one tool that was never on the list
        $this->assertSame($basic, \App\Support\KitchenSetup::tools(['Kompor', 'Wajan', 'Spatula', 'Rice Cooker']));
        $this->assertSame([], \App\Support\KitchenSetup::tools([]));

        foreach ([...\App\Support\KitchenSetup::TOOLS, ...\App\Support\KitchenSetup::DIETS] as $name => $item) {
            $this->assertFileExists(resource_path('views/components/' . str_replace('.', '/', $item['art']) . '.blade.php'), $name);
        }
    }

    public function test_guide_and_preferences_are_on_every_page_after_login(): void
    {
        $user = User::factory()->create(['available_tools' => ['Wajan'], 'dietary_preferences' => ['Rendah Gula']]);

        foreach (['dashboard', 'pantry.index', 'profile'] as $page) {
            $this->actingAs($user)->get(route($page))->assertOk()->assertSee('Catat isi dapurmu')->assertSee('Alat di dapurmu')
                ->assertSee('value="Wajan / Kuali" x-model="tools" checked', false)->assertSee('value="Rendah Gula" x-model="diets" checked', false)
                ->assertDontSee('value="Halal" x-model="diets" checked', false);
        }

        // The guide leads to one of the three forms
        $this->actingAs($user)->get(route('dashboard', ['cara' => 'foto']))->assertOk()->assertSee('id="tab-FBPB" class="cook-tab" aria-controls="form-FBPB" :disabled="busy" @click="mode = \'FBPB\'; problem = \'\'"', false)->assertSeeInOrder(["mode = 'FBPB'", 'aria-selected="true"'], false);
        $this->actingAs($user)->get(route('dashboard', ['cara' => 'apa saja']))->assertOk();
    }

    public function test_authenticated_user_can_access_dashboard(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Buat resep baru');
        $response->assertSee('FCAI');
        $response->assertSee('FCBB');
        $response->assertSee('FBPB');
    }

    public function test_fcai_generates_recipe_based_on_ingredients_and_tools(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('assistant.fcai'), [
            'ingredients' => 'telur, tempe, buncis, bawang putih',
            'tools' => ['Kompor Gas/Listrik', 'Wajan / Kuali'],
            'servings' => '2 porsi',
            'difficulty' => 'Mudah Rumahan',
            'notes' => 'pedas manis',
        ]);

        $recipe = Recipe::where('user_id', $user->id)->first();
        $this->assertNotNull($recipe);
        $this->assertEquals('fcai', $recipe->type);
        $response->assertRedirect(route('recipes.show', $recipe->id));
        $this->assertNotEmpty($recipe->ingredients);
        $this->assertNotEmpty($recipe->steps);
    }

    public function test_fcbb_generates_recipe_within_budget_constraint(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('assistant.fcbb'), [
            'budget' => 20000,
            'meal_type' => 'Makan Siang Hemat',
            'servings' => '2 porsi',
            'notes' => 'anak kos tanpa kulkas',
        ]);

        $recipe = Recipe::where('user_id', $user->id)->first();
        $this->assertNotNull($recipe);
        $this->assertEquals('fcbb', $recipe->type);
        $this->assertLessThanOrEqual(20000, $recipe->estimated_cost);
        $response->assertRedirect(route('recipes.show', $recipe->id));
    }

    public function test_fbpb_generates_recipe_from_uploaded_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $photo = UploadedFile::fake()->create('makanan.jpg', 100, 'image/jpeg');

        $response = $this->actingAs($user)->post(route('assistant.fbpb'), [
            'photo' => $photo,
            'notes' => 'buat versi teflon rumahan',
        ]);

        $recipe = Recipe::where('user_id', $user->id)->first();
        $this->assertNotNull($recipe);
        $this->assertEquals('fbpb', $recipe->type);
        $this->assertNotNull($recipe->image_path);
        Storage::disk('public')->assertExists($recipe->image_path);
        $response->assertRedirect(route('recipes.show', $recipe->id));
    }

    public function test_user_can_view_recipe_details(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::create([
            'user_id' => $user->id,
            'title' => 'Resep Uji Coba FoodCycle',
            'description' => 'Deskripsi resep uji coba.',
            'type' => 'fcai',
            'cooking_time' => '20 menit',
            'servings' => '2 porsi',
            'difficulty' => 'Mudah',
            'estimated_cost' => 15000,
            'cooking_tools' => ['Kompor', 'Wajan'],
            'ingredients' => [
                ['name' => 'Bahan A', 'amount' => '100g', 'estimated_price' => 5000],
            ],
            'steps' => ['Langkah 1 memasak.'],
            'nutrition' => ['calories' => '200 kkal'],
            'tips' => 'Tips koki uji coba.',
            'is_saved' => false,
        ]);

        $response = $this->actingAs($user)->get(route('recipes.show', $recipe->id));
        $response->assertStatus(200);
        $response->assertSee('Resep Uji Coba FoodCycle');
        $response->assertSee('Rp 15.000');
        $response->assertSee('Cara memasak')->assertSee('Langkah 1 memasak.')->assertSee('Lain-lain');
    }

    public function test_user_can_toggle_save_recipe(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::create([
            'user_id' => $user->id,
            'title' => 'Resep Favorit Uji Coba',
            'type' => 'fcai',
            'estimated_cost' => 10000,
            'ingredients' => [['name' => 'Item', 'amount' => '1', 'estimated_price' => 10000]],
            'cooking_tools' => ['Wajan'],
            'steps' => ['Step 1'],
            'is_saved' => false,
        ]);

        // Toggle to saved
        $response = $this->actingAs($user)->postJson(route('recipes.toggle-save', $recipe->id));
        $response->assertJson([
            'success' => true,
            'is_saved' => true,
        ]);
        $this->assertTrue($recipe->fresh()->is_saved);

        // Toggle back to unsaved
        $response2 = $this->actingAs($user)->postJson(route('recipes.toggle-save', $recipe->id));
        $response2->assertJson([
            'success' => true,
            'is_saved' => false,
        ]);
        $this->assertFalse($recipe->fresh()->is_saved);
    }

    public function test_user_can_delete_recipe(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::create([
            'user_id' => $user->id,
            'title' => 'Resep Dihapus',
            'type' => 'fcai',
            'estimated_cost' => 5000,
            'ingredients' => [['name' => 'Item', 'amount' => '1', 'estimated_price' => 5000]],
            'cooking_tools' => ['Wajan'],
            'steps' => ['Step 1'],
            'is_saved' => false,
        ]);

        $response = $this->actingAs($user)->delete(route('recipes.destroy', $recipe->id));
        $response->assertRedirect(route('dashboard'));
        $this->assertNull(Recipe::find($recipe->id));
    }

    public function test_uploaded_image_can_be_served(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('recipes/sample.jpg', 'fake-image-bytes');

        $user = User::factory()->create();
        Recipe::factory()->for($user)->create(['image_path' => 'recipes/sample.jpg']);

        $response = $this->actingAs($user)->get('/recipe-media/recipes/sample.jpg');
        $response->assertStatus(200);
        $this->assertEquals('fake-image-bytes', $response->getContent());
    }

    public function test_recipe_image_is_hidden_from_guests_and_other_users(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('recipes/sample.jpg', 'fake-image-bytes');

        $owner = User::factory()->create();
        Recipe::factory()->for($owner)->create(['image_path' => 'recipes/sample.jpg']);

        $this->get('/recipe-media/recipes/sample.jpg')->assertRedirect(route('login'));

        $otherUser = User::factory()->create();
        $this->actingAs($otherUser)->get('/recipe-media/recipes/sample.jpg')->assertNotFound();
    }

    public function test_assistant_routes_are_rate_limited(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($user)->post(route('assistant.fcbb'), []);
        }

        $this->actingAs($user)->post(route('assistant.fcbb'), [])->assertStatus(429);
    }

    public function test_authenticated_user_can_access_customer_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Awan Kurnia',
            'email' => 'awan@foodcycle.id',
            'dietary_preferences' => ['Halal', 'Tinggi Protein'],
        ]);

        $response = $this->actingAs($user)->get(route('profile'));
        $response->assertStatus(200);
        $response->assertSee('Awan Kurnia');
        $response->assertSee('awan@foodcycle.id');
        $response->assertSee('Halal');
        $response->assertSee('Nama dan email')->assertSee('Halal, tinggi protein')->assertSee('Keluar dari akun');
    }

    public function test_customer_can_update_profile_information(): void
    {
        $user = User::factory()->create([
            'name' => 'Awan',
            'email' => 'awan@example.com',
            'dietary_preferences' => ['Vegetarian'],
        ]);

        $response = $this->actingAs($user)->post(route('profile.update'), [
            'name' => 'Awan New Name',
            'email' => 'awan.new@example.com',
        ]);

        $response->assertSessionHas('success');
        $user->refresh();
        $this->assertEquals('Awan New Name', $user->name);
        $this->assertEquals('awan.new@example.com', $user->email);
        $this->assertTrue($user->hasDietaryPreference('Vegetarian')); // not in this form, so it stays
    }

    public function test_user_can_choose_a_food_character(): void
    {
        $user = User::factory()->create(['name' => 'awan']);
        $first = \App\Support\Character::of($user);
        $this->assertArrayHasKey($first, \App\Support\Character::ALL);
        $this->assertSame($first, \App\Support\Character::of($user->fresh()));

        $this->actingAs($user)->patch(route('profile.character'), ['character' => 'terong'])->assertSessionHas('success');
        $this->assertSame('terong', \App\Support\Character::of($user->fresh()));
        $this->actingAs($user->fresh())->get(route('profile'))->assertOk()->assertSee('value="terong" checked', false);

        $this->actingAs($user)->patch(route('profile.character'), ['character' => 'huruf'])->assertSessionHas('success');
        $this->actingAs($user->fresh())->get(route('dashboard'))->assertOk()->assertSee('<span class="avatar is-letter">A</span>', false);

        $this->actingAs($user)->patchJson(route('profile.character'), ['character' => '../rahasia'])->assertUnprocessable();
        foreach (\App\Support\Character::ALL as $key => $who) {
            $this->assertFileExists(resource_path("views/components/character/{$key}.blade.php"));
        }
    }

    public function test_customer_can_update_password(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('oldpassword123'),
        ]);

        $response = $this->actingAs($user)->post(route('profile.password'), [
            'current_password' => 'oldpassword123',
            'password' => 'newsecret456',
            'password_confirmation' => 'newsecret456',
        ]);

        $response->assertSessionHas('success');
        $user->refresh();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('newsecret456', $user->password));
    }

    /**
     * Build a fake Gemini generateContent response whose answer text is the given JSON value.
     */
    private function geminiReply(mixed $json): array
    {
        return ['candidates' => [[
            'finishReason' => 'STOP',
            'content' => ['parts' => [['text' => json_encode($json)]]],
        ]]];
    }

    private function sampleRecipe(): array
    {
        return [
            'title' => 'Rendang Daging Sapi',
            'description' => 'Daging sapi bumbu rempah.',
            'cooking_time' => '3 jam',
            'servings' => '4 porsi',
            'difficulty' => 'Sedang',
            'estimated_cost' => 0,
            'cooking_tools' => ['Wajan', 'Kompor'],
            'ingredients' => [
                ['name' => 'Daging sapi', 'amount' => '500 gram', 'estimated_price' => 70000],
                ['name' => 'Santan', 'amount' => '1 liter', 'estimated_price' => 15000],
            ],
            'steps' => ['Haluskan bumbu.', 'Masak daging dengan santan hingga kering.'],
            'nutrition' => ['calories' => '450 kkal', 'protein' => '30g', 'carbs' => '10g', 'fat' => '32g'],
            'tips' => 'Aduk terus agar tidak gosong.',
        ];
    }

    public function test_fcai_uses_real_ai_recipe_even_when_wrapped_in_a_list(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->geminiReply([$this->sampleRecipe()]))]);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('assistant.fcai'), ['ingredients' => 'daging sapi, santan']);

        $recipe = Recipe::latest('id')->first();
        $this->assertSame('Rendang Daging Sapi', $recipe->title);
        $this->assertSame('Daging sapi', $recipe->ingredients[0]['name']);
        $this->assertCount(2, $recipe->steps);
        // estimated_cost 0 from the AI is replaced by the sum of ingredient prices
        $this->assertSame(85000, $recipe->estimated_cost);
        Http::assertSent(fn ($req) => isset($req['generationConfig']['responseSchema'])
            && $req->hasHeader('x-goog-api-key', 'test-key')
            && !str_contains($req->url(), 'key='));
    }

    public function test_incomplete_ai_reply_is_not_saved_as_a_generic_recipe(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->geminiReply(['foo' => 'bar']))]);
        $user = User::factory()->create();

        $response = $this->actingAs($user)->from(route('dashboard'))
            ->post(route('assistant.fcai'), ['ingredients' => 'telur, tempe']);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('error');
        $this->assertSame(0, Recipe::count());
    }

    public function test_overloaded_gemini_is_asked_once_more_after_a_pause(): void
    {
        Sleep::fake();
        config(['services.gemini.api_key' => 'test-key']);
        $busy = Http::response(['error' => ['message' => 'This model is currently experiencing high demand.']], 503);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence([$busy, $busy, $busy, Http::response($this->geminiReply($this->sampleRecipe()))])]);

        $this->actingAs(User::factory()->create())->post(route('assistant.fcai'), ['ingredients' => 'telur, tempe'])->assertSessionHas('success');

        Http::assertSentCount(4);
        Sleep::assertSleptTimes(1);
        $this->assertSame(1, Recipe::count());
    }

    public function test_gemini_that_stays_overloaded_gets_a_clear_message(): void
    {
        Sleep::fake();
        config(['services.gemini.api_key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'This model is currently experiencing high demand.']], 503)]);

        $this->actingAs(User::factory()->create())->from(route('dashboard'))->post(route('assistant.fcai'), ['ingredients' => 'telur, tempe'])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', fn ($message) => str_contains($message, 'Server Gemini sedang ramai'));

        Http::assertSentCount(6);
        $this->assertSame(0, Recipe::count());
    }

    public function test_other_gemini_errors_are_not_repeated(): void
    {
        Sleep::fake();
        config(['services.gemini.api_key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Quota exceeded']], 429)]);

        $this->actingAs(User::factory()->create())->from(route('dashboard'))->post(route('assistant.fcai'), ['ingredients' => 'telur, tempe'])
            ->assertSessionHas('error', fn ($message) => str_contains($message, 'Kuota Gemini'));

        Http::assertSentCount(3);
        Sleep::assertNeverSlept();
    }

    public function test_fbpb_failure_shows_error_and_does_not_keep_photo(): void
    {
        Storage::fake('public');
        config(['services.gemini.api_key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(
            ['error' => ['message' => 'Unable to process input image.']], 400
        )]);
        $user = User::factory()->create();

        $response = $this->actingAs($user)->from(route('dashboard'))->post(route('assistant.fbpb'), [
            'photo' => UploadedFile::fake()->create('rendang.jpg', 100, 'image/jpeg'),
        ]);

        $response->assertSessionHas('error', fn ($msg) => str_contains($msg, 'Foto tidak dapat dibaca'));
        $this->assertSame(0, Recipe::count());
        $this->assertEmpty(Storage::disk('public')->allFiles('recipes'));
    }

    public function test_login_is_locked_after_five_failed_attempts(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), ['email' => $user->email, 'password' => 'salah']);
        }

        // Even the correct password is refused while locked out
        $response = $this->post(route('login'), ['email' => $user->email, 'password' => 'rahasia123']);
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_user_can_reset_forgotten_password(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $user = User::factory()->create();

        $this->get(route('password.request'))->assertOk()->assertSee('Lupa Kata Sandi');
        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status');

        $token = null;
        \Illuminate\Support\Facades\Notification::assertSentTo($user, \Illuminate\Auth\Notifications\ResetPassword::class,
            function ($notification) use (&$token, $user) {
                $token = $notification->token;
                $mail = $notification->toMail($user);
                return $mail->subject === 'Atur Ulang Kata Sandi FoodCycle';
            });

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk();

        // The same minimum as on sign up: 6 characters
        $this->post(route('password.update'), ['token' => $token, 'email' => $user->email, 'password' => 'lima5', 'password_confirmation' => 'lima5'])->assertSessionHasErrors('password');
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'sandi6',
            'password_confirmation' => 'sandi6',
        ])->assertRedirect(route('login'));

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('sandi6', $user->fresh()->password));
    }

    public function test_forgot_password_does_not_reveal_unknown_emails(): void
    {
        $this->post(route('password.email'), ['email' => 'tidakada@example.com'])
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();
    }

    public function test_history_page_lists_all_recipes_including_unsaved(): void
    {
        $user = User::factory()->create();
        Recipe::factory()->for($user)->create(['title' => 'Resep Disimpan', 'is_saved' => true]);
        Recipe::factory()->for($user)->create(['title' => 'Resep Biasa', 'is_saved' => false]);
        Recipe::factory()->create(['title' => 'Resep Orang Lain']);

        $this->actingAs($user)->get(route('recipes.index'))
            ->assertOk()->assertSee('Riwayat Resep')
            ->assertSee('Resep Disimpan')->assertSee('Resep Biasa')->assertDontSee('Resep Orang Lain');

        $this->actingAs($user)->get(route('recipes.saved'))
            ->assertOk()->assertSee('Resep Disimpan')->assertDontSee('Resep Biasa');
    }

    public function test_history_search_matches_ingredients(): void
    {
        $user = User::factory()->create();
        Recipe::factory()->for($user)->create([
            'title' => 'Sup Hangat',
            'ingredients' => [['name' => 'Kangkung', 'amount' => '1 ikat', 'estimated_price' => 3000]],
        ]);
        Recipe::factory()->for($user)->create(['title' => 'Nasi Goreng']);

        $this->actingAs($user)->get(route('recipes.index', ['q' => 'Kangkung']))
            ->assertSee('Sup Hangat')->assertDontSee('Nasi Goreng');
    }

    public function test_history_is_grouped_by_period(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-23 12:00', 'Asia/Jakarta'));
        $user = User::factory()->create();
        foreach (['Baru' => 0, 'Kemarin' => 1, 'Awal bulan' => 15, 'Bulan lalu' => 40, 'Tahun lalu' => 400] as $title => $days) {
            Recipe::factory()->for($user)->create(['title' => $title, 'created_at' => now()->subDays($days), 'ingredients' => [['name' => 'Telur ayam'], ['name' => 'Tahu putih'], ['name' => 'Bawang merah']]]);
        }

        $this->actingAs($user)->get(route('recipes.index'))->assertOk()
            ->assertSee('5 resep sejak 18 November 2025. Telur dan tahu paling sering kamu pakai.')
            ->assertSeeInOrder(['Hari ini', 'Baru', '7 hari terakhir', 'Kemarin', 'Desember', 'Awal bulan', 'November', 'Bulan lalu', 'November 2025', 'Tahun lalu']);

        $this->actingAs(User::factory()->create())->get(route('recipes.index'))->assertOk()->assertSee('Raknya kosong');
    }

    public function test_saved_recipes_can_be_filtered_by_what_is_at_home(): void
    {
        $user = User::factory()->create();
        PantryItem::create(['user_id' => $user->id, 'name' => 'Telur']);
        PantryItem::create(['user_id' => $user->id, 'name' => 'Tahu', 'expires_at' => now()->subDay()]); // past its date
        $make = fn (string $title, array $names) => Recipe::factory()->for($user)->create(['title' => $title, 'is_saved' => true, 'source_input' => [], 'ingredients' => array_map(fn ($name) => ['name' => $name], $names)]);
        $make('Telur Rebus', ['Telur ayam']);
        $make('Orak-arik Tahu', ['Telur', 'Tahu']);

        $this->actingAs($user)->get(route('recipes.saved'))->assertOk()
            ->assertSee('2 resep yang ingin kamu masak lagi. Bahan untuk 1 di antaranya sudah ada di dapur.')
            ->assertSeeInOrder(['Orak-arik Tahu', 'Kurang 1 bahan', 'Telur Rebus', 'Bahan lengkap']);

        $this->actingAs($user)->get(route('recipes.saved', ['ready' => 1]))->assertOk()
            ->assertSee('Telur Rebus')->assertDontSee('Orak-arik Tahu');
    }

    public function test_typed_ingredients_count_as_at_home_only_on_the_day_itself(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->for($user)->create(['source_input' => ['ingredients' => 'tempe'], 'ingredients' => [['name' => 'Tempe'], ['name' => 'Cabai']]]);
        $this->assertSame(1, (new \App\Support\ShoppingReceipt($recipe, $user))->haveCount());

        $this->travel(1)->days();
        $this->assertSame(0, (new \App\Support\ShoppingReceipt($recipe, $user))->haveCount());
    }

    public function test_dish_drawing_follows_the_title(): void
    {
        $vessel = fn (string $title) => \App\Support\FoodArt::dish($title, [])['vessel'];

        foreach (['Oseng Tahu' => 'wajan', 'Tumis Sawi Kuah Gurih' => 'wajan', 'Ayam Telur Kukus' => 'panci', 'Nasi Timur Rice Cooker' => 'panci',
            'Nasi Goreng Telur' => 'mangkuk', 'Mie Kuah' => 'mangkuk', 'Ikan Bakar' => 'piring', 'Pasukan Buncis' => 'piring'] as $title => $expected) {
            $this->assertSame($expected, $vessel($title), $title);
        }

        // Bottles and bags stay in the cupboard
        $this->assertSame(['ayam', 'telur'], \App\Support\FoodArt::dish('Ayam Kecap', [
            ['name' => 'Kecap manis', 'amount' => ''], ['name' => 'Dada ayam', 'amount' => ''], ['name' => 'Telur', 'amount' => ''],
        ])['foods']);
    }

    public function test_recipe_can_be_shared_publicly_and_unshared(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->for($user)->create(['title' => 'Rendang Bagikan']);

        $url = $this->actingAs($user)->postJson(route('recipes.share', $recipe->id), ['action' => 'enable'])
            ->assertOk()->json('url');
        $this->assertNotNull($recipe->fresh()->share_token);

        // A guest can open the public link, read-only (no delete/save buttons)
        auth()->logout();
        $this->get($url)->assertOk()->assertSee('Rendang Bagikan')->assertSee('Buat resepmu sendiri')
            ->assertDontSee('Hapus resep');

        $this->actingAs($user)->postJson(route('recipes.share', $recipe->id), ['action' => 'disable'])->assertOk();
        auth()->logout();
        $this->get($url)->assertNotFound();
    }

    public function test_other_users_cannot_share_my_recipe(): void
    {
        $recipe = Recipe::factory()->create();
        $this->actingAs(User::factory()->create())
            ->postJson(route('recipes.share', $recipe->id), ['action' => 'enable'])->assertNotFound();
        $this->assertNull($recipe->fresh()->share_token);
    }

    public function test_regenerate_creates_a_new_recipe_from_the_same_input(): void
    {
        $user = User::factory()->create();
        $original = Recipe::factory()->for($user)->create([
            'type' => 'fcai',
            'source_input' => ['ingredients' => 'telur, tempe', 'tools' => ['Wajan'], 'servings' => '2 porsi'],
        ]);

        $response = $this->actingAs($user)->post(route('recipes.regenerate', $original->id));

        $new = Recipe::latest('id')->first();
        $this->assertNotSame($original->id, $new->id);
        $response->assertRedirect(route('recipes.show', $new->id));
        $this->assertSame('fcai', $new->type);
        $this->assertSame('telur, tempe', $new->source_input['ingredients']);
        $this->assertNull($new->source_input['notes']);
    }

    public function test_regenerate_photo_recipe_gets_its_own_photo_copy(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('recipes/asli.jpg', 'img');
        $user = User::factory()->create();
        $original = Recipe::factory()->for($user)->create([
            'type' => 'fbpb', 'image_path' => 'recipes/asli.jpg', 'source_input' => ['notes' => null],
        ]);

        $this->actingAs($user)->post(route('recipes.regenerate', $original->id));

        $new = Recipe::latest('id')->first();
        $this->assertNotSame($original->image_path, $new->image_path);
        Storage::disk('public')->assertExists([$original->image_path, $new->image_path]);
    }

    public function test_registration_sends_verification_email_and_link_verifies(): void
    {
        \Illuminate\Support\Facades\Notification::fake();

        $this->post(route('register'), [
            'name' => 'Sari', 'email' => 'sari@example.com',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ]);
        $user = User::where('email', 'sari@example.com')->first();
        $this->assertFalse($user->hasVerifiedEmail());
        \Illuminate\Support\Facades\Notification::assertSentTo($user, \Illuminate\Auth\Notifications\VerifyEmail::class);

        // Unverified users can still use the app, they just see a reminder
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('Emailmu belum diverifikasi');

        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute('verification.verify', now()->addHour(),
            ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->actingAs($user)->get($url)->assertRedirect(route('dashboard'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_user_can_delete_account_with_all_data(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('recipes/foto.jpg', 'img');
        $user = User::factory()->create(['password' => 'rahasia123']);
        Recipe::factory()->for($user)->create(['image_path' => 'recipes/foto.jpg']);
        $user->pantryItems()->create(['name' => 'Bayam']);

        // Wrong confirmation word: nothing deleted
        $this->actingAs($user)->delete(route('profile.destroy'), ['delete_password' => 'rahasia123', 'delete_confirm' => 'hapus'])
            ->assertSessionHasErrors('delete_confirm');
        $this->assertNotNull($user->fresh());

        $this->actingAs($user)->delete(route('profile.destroy'), ['delete_password' => 'rahasia123', 'delete_confirm' => 'HAPUS'])
            ->assertRedirect(route('home'));
        $this->assertNull($user->fresh());
        $this->assertSame(0, Recipe::count());
        $this->assertSame(0, \App\Models\PantryItem::count());
        Storage::disk('public')->assertMissing('recipes/foto.jpg');
        $this->assertGuest();
    }

    public function test_owner_can_rate_and_note_a_recipe(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->for($user)->create();

        $this->actingAs($user)->post(route('recipes.review', $recipe->id), ['rating' => 4, 'user_notes' => 'Kurangi garam'])
            ->assertSessionHas('success');
        $recipe->refresh();
        $this->assertSame(4, (int) $recipe->rating);
        $this->assertSame('Kurangi garam', $recipe->user_notes);

        $this->actingAs($user)->get(route('recipes.show', $recipe->id))->assertSee('Kurangi garam')->assertSee('Kirim ke WhatsApp');

        // Notes stay private on the public share page
        $recipe->update(['share_token' => \Illuminate\Support\Str::random(32)]);
        auth()->logout();
        $this->get(route('recipes.public', $recipe->share_token))->assertOk()->assertDontSee('Kurangi garam');
    }

    public function test_pantry_items_expiring_soon_show_on_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('pantry.store'), ['name' => 'Bayam', 'quantity' => '1 ikat', 'expires_at' => now()->addDay()->toDateString()])
            ->assertSessionHas('success');
        $this->actingAs($user)->post(route('pantry.store'), ['name' => 'Beras', 'expires_at' => now()->addMonth()->toDateString()]);

        $this->actingAs($user)->get(route('pantry.index'))->assertOk()->assertSeeInOrder(['Masak dulu', 'Bayam', '1 ikat', 'besok', 'Lemari', 'Beras']);
        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('Bayam harus dimasak hari ini.')->assertSee('Pakai yang hampir kedaluwarsa');
    }

    public function test_kitchen_keeps_expired_items_out_of_the_pot(): void
    {
        $user = User::factory()->create();
        $user->pantryItems()->create(['name' => 'Ayam', 'expires_at' => today()->addDays(3)]);
        $user->pantryItems()->create(['name' => 'Susu', 'expires_at' => today()->subDay()]);
        $user->pantryItems()->create(['name' => 'Garam']);
        $user->pantryItems()->create(['name' => 'Tomat', 'expires_at' => today()->addMonth()]);

        $pantry = new \App\Support\PantryRacks($user);
        $this->assertSame([['Masak dulu', ['Ayam']], [null, ['Tomat']], ['Lewat tanggal', ['Susu']]], $pantry->fridge()->map(fn ($shelf) => [$shelf['title'], $shelf['items']->pluck('name')->all()])->all());
        $this->assertSame(['Garam'], $pantry->cupboard()->pluck('name')->all());
        $this->assertSame(['Ayam'], $pantry->soon()->pluck('name')->all());

        $this->actingAs($user)->get(route('pantry.index'))->assertOk()
            ->assertSee('Ayam sebaiknya dimasak dalam 3 hari ini. Susu sudah lewat tanggal, cek dulu sebelum dipakai.')
            ->assertSeeInOrder(['Masak dulu', 'Lewat tanggal', 'Ayam hampir habis masanya.', 'Lemari', 'Masak 1 bahan']);

        $this->actingAs(User::factory()->create())->get(route('pantry.index'))->assertOk()->assertSee('Kulkas dan lemarimu masih kosong.')->assertSee('Ketuk yang baru kamu beli.')->assertSee('+ Beras');

        // The empty places of the first row suggest what is not in stock yet
        $this->assertSame(['Beras', 'Kecap', 'Bawang', 'Kentang'], $pantry->missingFromCupboard()->all());
    }

    public function test_dry_food_goes_in_the_cupboard(): void
    {
        foreach (['Beras', 'Garam', 'Kecap manis', 'Bawang merah', 'Kentang', 'Mie telur', 'Susu bubuk', 'Susu UHT', 'Sarden kaleng', 'nori', 'Santan'] as $name) {
            $this->assertTrue(\App\Support\PantryRacks::isDry($name), $name);
        }
        foreach (['Ayam', 'Daun bawang', 'Susu', 'Yogurt', 'Kacang panjang', 'Sisa rendang', 'Bawang kupas', 'Keju'] as $name) {
            $this->assertFalse(\App\Support\PantryRacks::isDry($name), $name);
        }
    }

    public function test_a_pantry_item_can_get_a_date_later(): void
    {
        $user = User::factory()->create();
        $item = $user->pantryItems()->create(['name' => 'Telur', 'quantity' => '4']);

        $this->actingAs($user)->patch(route('pantry.update', $item->id), ['expires_at' => today()->addWeek()->toDateString()])->assertSessionHas('success');
        $this->assertSame(7, $item->fresh()->days_left);
        $this->assertSame('4', $item->fresh()->quantity);

        $this->actingAs($user)->patch(route('pantry.update', $item->id), ['expires_at' => 'kapan-kapan'])->assertSessionHasErrorsIn('kitchen', 'expires_at');
        $this->actingAs($user)->patch(route('pantry.update', $item->id), [])->assertSessionHasErrorsIn('kitchen', 'expires_at');
        $this->actingAs($user)->patch(route('pantry.update', $item->id), ['expires_at' => ''])->assertSessionHas('success');
        $this->assertNull($item->fresh()->expires_at);
    }

    public function test_adding_an_ingredient_twice_offers_to_merge(): void
    {
        $user = User::factory()->create();
        $user->pantryItems()->create(['name' => 'Telur', 'quantity' => '2 butir', 'expires_at' => today()->addDays(9)]);
        $user->pantryItems()->create(['name' => 'Telur', 'quantity' => '1 butir', 'expires_at' => today()->subDay()]); // past its date: left alone
        $new = ['name' => ' telur', 'quantity' => '3 Butir', 'expires_at' => today()->addDays(20)->toDateString()];

        $this->actingAs($user)->from(route('pantry.index'))->followingRedirects()->post(route('pantry.store'), $new)
            ->assertSee('Telur sudah ada di dapur')->assertSee('jumlahnya 2 butir, 9 hari lagi')->assertSee('jumlahnya 5 butir, 9 hari lagi');
        $this->assertSame(2, $user->pantryItems()->count());

        $this->actingAs($user)->post(route('pantry.store'), $new + ['merge' => '1'])->assertSessionHas('success', '"Telur" digabung, sekarang jumlahnya 5 butir, 9 hari lagi.');
        $this->assertSame(['1 butir', '5 butir'], $user->pantryItems()->pluck('quantity')->all());

        $this->actingAs($user)->post(route('pantry.store'), $new + ['merge' => '0'])->assertSessionHas('success');
        $this->assertSame(3, $user->pantryItems()->count());

        // Two that are already in the fridge
        $this->actingAs($user)->get(route('pantry.index'))->assertSee('Telur tercatat 2 kali.');
        $this->actingAs($user)->patch(route('pantry.merge'), ['name' => 'Telur'])->assertSessionHas('success');
        $this->assertSame(['1 butir', '8 butir'], $user->pantryItems()->pluck('quantity')->all());
        $this->actingAs($user)->get(route('pantry.index'))->assertDontSee('tercatat');
    }

    public function test_merged_quantities_are_only_added_up_in_the_same_unit(): void
    {
        $add = \App\Support\PantryMerge::add(...);

        $this->assertNull($add(null, ''));
        $this->assertSame('2', $add(null, '2'));
        $this->assertSame('5', $add('2', '3'));
        $this->assertSame('2 kg', $add('0,5 kg', '1.5 kg'));
        $this->assertSame('2000 gram', $add('1.500 gram', '500 gram'));
        $this->assertSame('1 kg + 2 potong', $add('1 kg', '2 potong'));
        $this->assertSame('2 + 3 butir', $add('2', '3 butir'));
        $this->assertSame('1/2 kg + 1/2 kg', $add('1/2 kg', '1/2 kg'));
        $this->assertLessThanOrEqual(50, mb_strlen($add(str_repeat('a', 40), str_repeat('b', 40))));
    }

    public function test_pantry_of_someone_else_is_out_of_reach(): void
    {
        $owner = User::factory()->create();
        $item = $owner->pantryItems()->create(['name' => 'Telur']);
        $owner->pantryItems()->create(['name' => 'Telur']);

        $this->actingAs(User::factory()->create())->delete(route('pantry.destroy-many'), ['ids' => [$item->id]]);
        $this->patch(route('pantry.merge'), ['name' => 'Telur']);
        $this->assertSame(2, $owner->pantryItems()->count());
    }

    public function test_dashboard_shelf_stays_small_with_a_lot_of_stock(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 20) as $i) {
            $user->pantryItems()->create(['name' => "Bahan {$i}", 'expires_at' => $i <= 15 ? today()->addDays(21 - $i) : null]);
        }
        $user->pantryItems()->create(['name' => 'Susu lama', 'expires_at' => today()->subDays(2)]);

        $shelf = new \App\Support\PantryShelf($user);
        $names = $shelf->items()->pluck('name');

        $this->assertCount(8, $names);
        $this->assertSame('Bahan 15', $names->first());
        $this->assertSame(13, $shelf->hiddenCount());
        $this->assertCount(21, $shelf->suggestions());
        $this->assertStringContainsString('Susu lama sudah lewat tanggal', $shelf->summary());

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('Lihat 13 bahan lain');
    }

    public function test_expired_stock_is_never_picked_automatically(): void
    {
        $user = User::factory()->create();
        $user->pantryItems()->create(['name' => 'Tahu', 'expires_at' => today()->subDay()]);
        $user->pantryItems()->create(['name' => 'Sawi', 'expires_at' => today()]);
        $user->pantryItems()->create(['name' => 'Ayam', 'expires_at' => today()->addDays(3)]);

        $shelf = new \App\Support\PantryShelf($user);

        $this->assertSame(['Sawi', 'Ayam'], $shelf->soonNames());
        $this->assertSame('Sawi harus dimasak hari ini, ayam menyusul. Tahu sudah lewat tanggal, cek dulu sebelum dipakai.', $shelf->summary());
        // Free places are filled with common ingredients that are not in stock yet
        $this->assertSame(['Sawi', 'Ayam', 'Tahu', 'Telur', 'Tempe', 'Kangkung', 'Bawang', 'Wortel'], $shelf->items()->pluck('name')->all());
        $this->assertSame([true, true, true, false, false, false, false, false], $shelf->items()->pluck('owned')->all());
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('belum punya')->assertSee('stock-item is-missing', false);

        // Before anything is recorded they are just what may be at home
        $new = User::factory()->create();
        $this->assertNotContains(false, (new \App\Support\PantryShelf($new))->items()->pluck('owned')->all());
        $this->actingAs($new)->get(route('dashboard'))->assertOk()->assertDontSee('belum punya');
    }

    public function test_ingredient_names_get_a_fitting_drawing(): void
    {
        $expected = [
            'Kecap manis' => 'botol', 'Daun bawang' => 'sawi', 'Bawang merah' => 'bawang', 'Tepung terigu' => 'kantong', 'Mie telur' => 'kantong',
            'Telur 6 butir' => 'telur', 'Sisa rendang' => 'wadah', 'Ikan asin' => 'ikan', 'Dada ayam' => 'ayam', 'Buah naga' => 'wadah',
        ];
        foreach ($expected as $name => $art) {
            $this->assertSame($art, \App\Support\FoodArt::for($name), $name);
            $this->assertFileExists(resource_path("views/components/food/{$art}.blade.php"));
        }

        $shelf = \App\Support\FoodArt::shelf(array_map(fn ($name) => ['name' => $name, 'amount' => ''], [
            'Kecap manis', 'Daging Ayam (bagian dada/fillet)', 'Bawang merah', 'Bawang putih', 'Daun bawang', 'Buah naga',
        ]), 3);
        $this->assertSame(['Ayam', 'Bawang', 'Daun bawang'], array_column($shelf, 'name'));
    }

    public function test_ingredients_are_matched_by_what_they_are(): void
    {
        $has = \App\Support\IngredientMatcher::has(...);

        $this->assertTrue($has('Daging Ayam (bagian dada/fillet)', ['ayam']));
        $this->assertTrue($has('Tahu Putih', ['2 buah tahu']));
        $this->assertTrue($has('Cabai Merah Keriting', ['Cabe']));
        $this->assertTrue($has('Minyak', ['Minyak goreng']));
        $this->assertTrue($has('Kecap Manis, Garam, dan Minyak', ['garam', 'kecap', 'minyak goreng']));
        $this->assertTrue($has('Ayam atau tahu', ['tahu']));

        // Meat without an animal is beef; other cuts are chicken
        $this->assertTrue($has('Daging Sapi Cincang', ['daging']));
        $this->assertTrue($has('Daging giling', ['Daging sapi']));
        $this->assertTrue($has('Daging', ['daging cincang']));
        $this->assertTrue($has('Dada fillet', ['ayam']));
        $this->assertTrue($has('Sisa daging', ['daging sapi']));
        $this->assertFalse($has('Daging Ayam', ['daging']));
        $this->assertFalse($has('Daging Kambing', ['Daging']));

        $this->assertFalse($has('Telur Ayam', ['ayam'])); // an egg is not chicken
        $this->assertFalse($has('Daging Sapi', ['daging ayam']));
        $this->assertFalse($has('Bawang Putih', ['Bawang merah']));
        $this->assertFalse($has('Kecap Manis, Garam, dan Minyak', ['kecap manis']));
        $this->assertFalse($has('Tempe', []));
    }

    public function test_receipt_ticks_what_the_viewer_has_at_home(): void
    {
        $owner = User::factory()->create();
        $owner->pantryItems()->create(['name' => 'Bawang merah', 'expires_at' => today()->addWeek()]);
        $owner->pantryItems()->create(['name' => 'Tahu', 'expires_at' => today()->subDay()]); // past its date: not counted
        $recipe = Recipe::factory()->for($owner)->create([
            'type' => 'fcai', 'is_community' => true, 'estimated_cost' => 20000,
            'source_input' => ['ingredients' => 'tempe, telur', 'is_ai_generated' => true],
            'ingredients' => [
                ['name' => 'Tempe', 'amount' => '1 papan', 'estimated_price' => 5000],
                ['name' => 'Tahu Putih', 'amount' => '2 buah', 'estimated_price' => 4000],
                ['name' => 'Bawang Merah', 'amount' => '4 siung', 'estimated_price' => 2000],
                ['name' => 'Cabai', 'amount' => '3 buah', 'estimated_price' => 6000],
            ],
        ]);

        $receipt = new \App\Support\ShoppingReceipt($recipe, $owner);
        $this->assertSame([false, false, true, false], array_column($receipt->items, 'have'));
        $this->assertSame(20000, $receipt->total);
        $this->assertSame(3000, $receipt->other);
        $this->assertSame(18000, $receipt->toBuyCost());
        $this->assertTrue($receipt->fromStock); // so what was only typed (tempe) still has to be bought

        // Another user and a guest never see what the owner typed or keeps at home
        foreach ([User::factory()->create(), null] as $viewer) {
            $this->assertSame([], array_filter(array_column((new \App\Support\ShoppingReceipt($recipe, $viewer))->items, 'have')));
        }

        $this->actingAs($owner)->get(route('recipes.show', $recipe->id))->assertOk()->assertSee('Beli 3 bahan')->assertSee('Rp 18.000')->assertSee('Yang ada di stok dapurmu sudah dicentang');

        // Without a pantry, what was typed is what there is
        $owner->pantryItems()->delete();
        $this->actingAs($owner)->get(route('recipes.show', $recipe->id))->assertOk()->assertSee('Beli 3 bahan')->assertSee('Rp 15.000')->assertSee('Bahan yang kamu tulis sudah dicentang');
        $this->actingAs(User::factory()->create())->get(route('community.show', $recipe->id))->assertOk()
            ->assertSee('Beli 4 bahan')->assertDontSee('Catatan pribadi')->assertDontSee('Hapus resep');
    }

    public function test_dashboard_greets_in_indonesian_time(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-23 07:44', 'UTC')); // 14.44 WIB

        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()->assertSee('Selamat siang');
    }

    public function test_failed_request_opens_the_same_form_again(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from(route('dashboard'))->followingRedirects()
            ->post(route('assistant.fcbb'), ['mode' => 'FCBB', 'budget' => 100, 'meal_type' => 'Sarapan', 'notes' => 'tanpa pedas'])
            ->assertOk()->assertSee('Batas anggaran minimal adalah Rp 5.000.')->assertSee('tanpa pedas');
    }

    public function test_pantry_items_are_private_and_can_be_removed(): void
    {
        $owner = User::factory()->create();
        $item = $owner->pantryItems()->create(['name' => 'Tahu']);

        $this->actingAs(User::factory()->create())->patch(route('pantry.update', $item->id), ['expires_at' => null])->assertNotFound();
        $this->actingAs($owner)->delete(route('pantry.destroy-many'), ['ids' => [$item->id]])->assertSessionHas('success');
        $this->assertSame(0, \App\Models\PantryItem::count());
    }

    public function test_the_same_request_sent_twice_uses_the_ai_once(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->geminiReply($this->sampleRecipe()))]);
        $user = User::factory()->create();
        $send = fn (string $ingredients, ?User $as = null) => $this->actingAs($as ?? $user)->post(route('assistant.fcai'), ['ingredients' => $ingredients]);

        $first = $send('daging sapi, santan')->headers->get('Location');
        $send('daging sapi, santan')->assertRedirect($first)->assertSessionHas('success');
        Http::assertSentCount(1);

        // Something else, someone else, or the same a little later is a new recipe
        $send('daging sapi, tahu');
        $send('daging sapi, santan', User::factory()->create());
        $this->travel(11)->seconds();
        $this->assertNotSame($first, $send('daging sapi, santan')->headers->get('Location'));
        Http::assertSentCount(4);
    }

    public function test_only_one_recipe_is_cooked_at_a_time(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence(array_fill(0, 3, Http::response(['error' => ['message' => 'Quota exceeded']], 429)))->whenEmpty(Http::response($this->geminiReply($this->sampleRecipe())))]);
        $user = User::factory()->create();
        $input = ['ingredients' => 'telur, tempe'];

        $busy = \Illuminate\Support\Facades\Cache::lock("cook:{$user->id}", 60);
        $busy->get();
        $this->actingAs($user)->from(route('dashboard'))->post(route('assistant.fcai'), $input)
            ->assertRedirect(route('dashboard'))->assertSessionHas('warning')->assertSessionHasInput('ingredients', 'telur, tempe');
        $this->actingAs($user)->post(route('meal-plans.store'), ['budget' => 100000, 'servings' => '2 porsi', 'meals' => 'Makan malam saja'])->assertSessionHas('warning');
        Http::assertNothingSent();
        $busy->release();

        // A failed attempt lets go of the lock, whatever went wrong
        $this->actingAs($user)->from(route('dashboard'))->post(route('assistant.fcai'), ['ingredients' => ''])->assertSessionHasErrors('ingredients');
        $this->actingAs($user)->from(route('dashboard'))->post(route('assistant.fcai'), $input)->assertSessionHas('error');
        $this->actingAs($user)->from(route('dashboard'))->post(route('assistant.fcai'), $input)->assertRedirect(route('recipes.show', $user->recipes()->sole()->id));
    }

    public function test_pages_that_cook_have_the_pot(): void
    {
        $user = User::factory()->create();
        $user->pantryItems()->create(['name' => 'Telur']);
        $this->weekFor($user);

        foreach (['dashboard', 'pantry.index', 'meal-plans.index'] as $page) {
            $this->actingAs($user)->get(route($page))->assertOk()->assertSee('cook-stage', false)->assertSee('data-art="telur"', false);
        }
        $this->actingAs($user)->post(route('assistant.fcai'), ['ingredients' => 'telur']);
        $this->actingAs($user)->get(route('recipes.show', $user->recipes()->first()->id))->assertOk()->assertSee('cook-dialog', false)->assertSee('data-foods="[&quot;', false);
    }

    private function weekFor(User $user, array $extra = []): \App\Models\MealPlan
    {
        return $user->mealPlans()->create($extra + [
            'title' => 'Menu Rumahan', 'budget' => 100000, 'estimated_cost' => 60000, 'servings' => '2 porsi', 'tips' => 'Belanja pagi.',
            'days' => collect(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'])->map(fn ($day) => ['day' => $day, 'menu' => "Tumis Tahu $day", 'description' => 'Enak', 'estimated_cost' => 9000, 'main_ingredients' => ['Tahu', 'Cabai']])->all(),
            'shopping_list' => [['name' => 'Tahu', 'amount' => '10 potong', 'estimated_price' => 20000], ['name' => 'Cabai', 'amount' => '', 'estimated_price' => 40000]],
        ]);
    }

    public function test_weekly_menu_opens_on_today_and_knows_what_is_at_home(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-23 12:00', 'Asia/Jakarta')); // Wednesday
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('meal-plans.index'))->assertOk()->assertSee('Masak apa seminggu ini?');

        $user->pantryItems()->create(['name' => 'Tahu putih']);
        $old = $this->weekFor($user, ['title' => 'Menu Lama']);
        $old->forceFill(['created_at' => now()->subDays(20)])->save();
        $plan = $this->weekFor($user);

        $week = new \App\Support\WeekMenu($plan, $user);
        $this->assertSame(2, $week->today());
        $this->assertSame('wajan', $week->days[2]['dish']['vessel']);
        $this->assertSame([true, false], array_column($week->shopping, 'have'));
        $this->assertNull((new \App\Support\WeekMenu($old->fresh(), $user))->today());

        $this->actingAs($user)->get(route('meal-plans.index'))->assertOk()
            ->assertSee('Menu minggu ini')->assertSee("masih sisa Rp\u{a0}40.000 dari anggaran Rp\u{a0}100.000.")->assertSee('Rabu, hari ini')
            ->assertSee('Punya 1 dari 2 bahan utama')->assertSee('Tinggal 1 bahan')->assertSee('Menu Lama');
        $this->actingAs($user)->get(route('meal-plans.show', $old->id))->assertOk()->assertSee('Menu 3 Desember')->assertDontSee('hari ini');
    }

    public function test_bought_groceries_go_into_the_pantry_once(): void
    {
        $user = User::factory()->create();
        $plan = $this->weekFor($user);

        $this->actingAs($user)->patchJson(route('meal-plans.shop', $plan->id), ['bought' => [1]])->assertNoContent();
        $this->assertSame([false, true], array_column($plan->fresh()->shopping_list, 'bought'));

        $this->actingAs($user)->post(route('meal-plans.stock', $plan->id), ['bought' => [0]])->assertSessionHas('success');
        $this->assertSame(['Tahu' => '10 potong'], $user->pantryItems()->pluck('quantity', 'name')->all());

        // The same basket again adds nothing twice
        $this->actingAs($user)->post(route('meal-plans.stock', $plan->id), ['bought' => [0]])->assertSessionHas('warning');
        $this->actingAs($user)->post(route('meal-plans.stock', $plan->id), ['bought' => [1]])->assertSessionHas('success');
        $this->assertSame(2, $user->pantryItems()->count());

        $this->actingAs(User::factory()->create())->post(route('meal-plans.stock', $plan->id), ['bought' => [0]])->assertNotFound();
    }

    public function test_weekly_menu_can_start_from_the_pantry(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response('', 500)]);
        $user = User::factory()->create();
        $user->pantryItems()->create(['name' => 'Tempe mendoan']);
        $user->pantryItems()->create(['name' => 'Susu basi', 'expires_at' => today()->subDay()]);
        $input = ['budget' => 150000, 'servings' => '2 porsi', 'meals' => 'Makan malam saja'];

        $this->actingAs($user)->post(route('meal-plans.store'), $input + ['use_stock' => '1']);
        Http::assertSent(fn ($request) => str_contains($request->body(), 'Tempe mendoan') && !str_contains($request->body(), 'Susu basi'));

        Http::fake(['generativelanguage.googleapis.com/*' => Http::response('', 500)]);
        $before = count(Http::recorded(fn ($request) => str_contains($request->body(), 'Tempe mendoan')));
        $this->actingAs($user)->post(route('meal-plans.store'), $input);
        $this->assertCount($before, Http::recorded(fn ($request) => str_contains($request->body(), 'Tempe mendoan')));
    }

    public function test_weekly_meal_plan_is_generated_and_saved(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        $days = collect(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'])->map(fn ($d) => [
            'day' => $d, 'menu' => "Menu $d", 'description' => 'Enak', 'estimated_cost' => 15000, 'main_ingredients' => ['Telur'],
        ])->all();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->geminiReply([
            'title' => 'Menu Hemat Minggu Ini', 'estimated_cost' => 1,
            'days' => $days,
            'shopping_list' => [['name' => 'Telur', 'amount' => '1 kg', 'estimated_price' => 30000], ['name' => 'Beras', 'amount' => '2 kg', 'estimated_price' => 28000]],
            'tips' => 'Belanja di pasar pagi.',
        ]))]);
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('meal-plans.store'), ['budget' => 150000, 'servings' => '2 porsi', 'meals' => 'Makan malam saja']);

        $plan = \App\Models\MealPlan::first();
        $response->assertRedirect(route('meal-plans.show', $plan->id));
        $this->assertCount(7, $plan->days);
        $this->assertSame(58000, $plan->estimated_cost); // total = sum of the shopping list
        $this->actingAs($user)->get(route('meal-plans.show', $plan->id))->assertOk()->assertSee('Menu Rabu')->assertSee('Kirim ke WhatsApp');
        $this->actingAs(User::factory()->create())->get(route('meal-plans.show', $plan->id))->assertNotFound();
    }

    public function test_incomplete_weekly_plan_is_not_saved(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->geminiReply(['title' => 'x', 'days' => []]))]);

        $this->actingAs(User::factory()->create())->from(route('meal-plans.index'))
            ->post(route('meal-plans.store'), ['budget' => 150000, 'servings' => '2 porsi', 'meals' => 'Makan malam saja'])
            ->assertRedirect(route('meal-plans.index'))->assertSessionHas('error');
        $this->assertSame(0, \App\Models\MealPlan::count());
    }

    public function test_new_pages_render_for_logged_in_user(): void
    {
        $user = User::factory()->create();
        foreach (['pantry.index', 'meal-plans.index', 'recipes.index', 'profile', 'dashboard'] as $page) {
            $this->actingAs($user)->get(route($page))->assertOk();
        }
        $this->actingAs($user)->get(route('profile'))->assertSee('Hapus akun');
    }
}
