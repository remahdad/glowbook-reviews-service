<?php

namespace Tests\Feature;

use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * يختبر خدمة Reviews مع Users و Bookings وهميتين (Http::fake)،
 * بنفس شكل الـ responses الحقيقية في مستودعي هنان وسارة.
 */
class ReviewFlowTest extends TestCase
{
    use RefreshDatabase;

    private const CUSTOMER = ['id' => 2, 'name' => 'Sara', 'email' => 'c@glowbook.test', 'role' => 'customer', 'is_active' => true, 'beautician_id' => null];
    private const ADMIN    = ['id' => 1, 'name' => 'Admin', 'email' => 'admin@glowbook.test', 'role' => 'admin', 'is_active' => true, 'beautician_id' => null];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.users.url' => 'http://users.test', 'services.bookings.url' => 'http://bookings.test/api']);
    }

    private function fakeServices(array $booking = null, array $me = self::CUSTOMER): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory()); // نبدأ من جديد عشان الـ fake القديم ما يغطي الجديد
        $fakes = [
            'users.test/api/me' => Http::response($me),
            'users.test/api/login' => Http::response(['message' => 'Login successful', 'token' => 'tok-123', 'token_type' => 'Bearer', 'user' => $me]),
            'users.test/api/logout' => Http::response(['message' => 'Logged out successfully']),
        ];
        if ($booking) {
            $fakes['bookings.test/api/bookings/' . $booking['id']] = Http::response($booking);
            $fakes['bookings.test/api/bookings*'] = Http::response([$booking]);
        }
        Http::fake($fakes);
    }

    private function booking(string $status = 'completed', int $customerId = 2): array
    {
        return ['id' => 10, 'customer_id' => $customerId, 'beautician_id' => 3, 'service_id' => 1, 'status' => $status,
            'start_time' => '2026-12-12T07:00:00.000000Z', 'service' => ['id' => 1, 'name' => 'Facial']];
    }

    private function auth(): array
    {
        return ['Authorization' => 'Bearer tok-123', 'Accept' => 'application/json'];
    }

    public function test_web_page_without_login_redirects_to_login_page_which_exists(): void
    {
        $this->get('/reviews/my')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('name="password"', false);
        $this->get('/')->assertRedirect('/reviews/my');
    }

    public function test_login_stores_token_and_customer_can_open_my_reviews(): void
    {
        $this->fakeServices($this->booking());

        $this->post('/login', ['email' => 'c@glowbook.test', 'password' => 'GlowBook123'])
            ->assertRedirect('/reviews/my');

        $this->assertSame('tok-123', session('api_token'));

        $this->get('/reviews/my')->assertOk()->assertSee('Facial')->assertSee('2026-12-12 10:00');
    }

    public function test_token_handed_over_from_users_service_opens_page_without_login(): void
    {
        $this->fakeServices($this->booking());

        // نفس اللي يسويه رابط Users: /reviews/my?token=...
        $this->get('/reviews/my?token=handoff-1')->assertRedirect('/reviews/my'); // التوكن انحذف من الرابط
        $this->assertSame('handoff-1', session('api_token'));

        $this->get('/reviews/my')->assertOk()->assertSee('Facial');
    }

    public function test_invalid_handed_over_token_goes_to_login(): void
    {
        Http::fake(['users.test/api/me' => Http::response(['message' => 'Unauthenticated.'], 401)]);

        $this->get('/reviews/my?token=bad')->assertRedirect('/login');
        $this->assertNull(session('api_token'));
    }

    public function test_admin_login_goes_to_admin_dashboard(): void
    {
        $this->fakeServices(me: self::ADMIN);

        $this->post('/login', ['email' => 'admin@glowbook.test', 'password' => 'x'])->assertRedirect('/admin/reviews');
        $this->get('/admin/reviews')->assertOk();
    }

    public function test_beautician_cannot_log_in(): void
    {
        $this->fakeServices(me: ['id' => 3, 'role' => 'beautician', 'is_active' => true] + self::CUSTOMER);

        $this->post('/login', ['email' => 'b@glowbook.test', 'password' => 'x'])->assertSessionHasErrors('email');
        $this->assertNull(session('api_token'));
    }

    public function test_wrong_password_shows_error(): void
    {
        Http::fake(['users.test/api/login' => Http::response(['message' => 'Invalid credentials'], 401)]);

        $this->post('/login', ['email' => 'c@glowbook.test', 'password' => 'bad'])->assertSessionHasErrors('email');
    }

    public function test_api_rejects_missing_token_with_401(): void
    {
        Http::fake(['users.test/api/me' => Http::response(['message' => 'Unauthenticated.'], 401)]);

        $this->getJson('/api/reviews')->assertStatus(401);
    }

    public function test_cannot_review_a_booking_that_is_not_completed(): void
    {
        $this->fakeServices($this->booking('confirmed'));

        $this->postJson('/api/reviews', ['booking_id' => 10, 'rating' => 5], $this->auth())->assertStatus(422);
        $this->assertSame(0, Review::count());
    }

    public function test_cannot_review_the_same_booking_twice(): void
    {
        $this->fakeServices($this->booking());

        $this->postJson('/api/reviews', ['booking_id' => 10, 'rating' => 5, 'comment' => 'great'], $this->auth())->assertCreated();
        $this->postJson('/api/reviews', ['booking_id' => 10, 'rating' => 4], $this->auth())->assertStatus(422);
        $this->assertSame(1, Review::count());
    }

    public function test_rating_must_be_between_1_and_5(): void
    {
        $this->fakeServices($this->booking());

        $this->postJson('/api/reviews', ['booking_id' => 10, 'rating' => 6], $this->auth())->assertStatus(422);
        $this->postJson('/api/reviews', ['booking_id' => 10, 'rating' => 0], $this->auth())->assertStatus(422);
    }

    public function test_customer_cannot_review_someone_elses_booking(): void
    {
        $this->fakeServices($this->booking('completed', customerId: 99));

        $this->postJson('/api/reviews', ['booking_id' => 10, 'rating' => 5], $this->auth())->assertStatus(403);
    }

    public function test_customer_cannot_use_admin_endpoint(): void
    {
        $this->fakeServices($this->booking());
        $review = Review::create(['booking_id' => 10, 'customer_id' => 2, 'rating' => 5]);

        $this->patchJson("/api/reviews/{$review->id}/toggle-hidden", [], $this->auth())->assertStatus(403);
    }

    public function test_customer_cannot_edit_another_customers_review(): void
    {
        $this->fakeServices($this->booking());
        $review = Review::create(['booking_id' => 11, 'customer_id' => 50, 'rating' => 3]);

        $this->patchJson("/api/reviews/{$review->id}", ['rating' => 1], $this->auth())->assertStatus(403);
    }

    public function test_admin_can_hide_and_hidden_review_is_not_listed_for_customers(): void
    {
        $review = Review::create(['booking_id' => 11, 'customer_id' => 50, 'rating' => 3]);

        $this->fakeServices(me: self::ADMIN);
        $this->patchJson("/api/reviews/{$review->id}/toggle-hidden", [], $this->auth())->assertOk()->assertJsonPath('is_hidden', true);

        $this->fakeServices();
        $this->getJson('/api/reviews', $this->auth())->assertOk()->assertJsonPath('count', 0);
    }
}
