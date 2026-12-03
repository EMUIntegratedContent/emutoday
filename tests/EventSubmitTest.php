<?php

use Emutoday\Event;
use Emutoday\Facades\Cas;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;

class EventSubmitTest extends TestCase
{
    use DatabaseTransactions;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Event submit test',
            'description' => 'Test',
            'on_campus' => 1,
            'building' => 'Halle Library',
            'location' => 'Halle Library',
            'all_day' => 0,
            'no_end_time' => 0,
            'free' => 1,
            'cost' => '0.00',
            'is_hidden' => 0,
            'start_date' => '2030-01-01',
            'end_date' => '2030-01-01',
            'start_time' => '12:00 PM',
            'end_time' => '1:00 PM',
            'categories' => [['value' => 6, 'category' => 'Lectures & Presentations']],
            'contact_person' => 'Test Person',
            'contact_phone' => '555-5555',
            'contact_email' => 'test@example.com',
        ], $overrides);
    }

    private function loggedInAs(?string $username): void
    {
        Cas::shouldReceive('isAuthenticated')->andReturn($username !== null);
        Cas::shouldReceive('user')->andReturn($username);
        Cas::shouldReceive('authenticate')->andReturnNull();
    }

    public function testEventIsSavedWithCategoriesWhenEmailFails(): void
    {
        $this->loggedInAs('zztestuser');
        Mail::shouldReceive('raw')->once()->andThrow(new RuntimeException('Mail server is down'));

        $response = $this->postJson('/api/event', $this->payload());

        $response->assertStatus(201);
        $event = Event::findOrFail($response->json('newdata.record_id'));
        $this->assertSame([6], $event->eventcategories()->pluck('category_id')->all());
    }

    public function testMalformedSenderAddressDoesNotBlockSubmission(): void
    {
        config(['mail.default' => 'array']);
        $this->loggedInAs('zztestuser@emich.edu');

        $response = $this->postJson('/api/event', $this->payload());

        $response->assertStatus(201);
    }

    public function testExpiredLoginReturnsUnauthorizedAndSavesNothing(): void
    {
        $this->loggedInAs(null);
        $before = Event::count();

        $response = $this->postJson('/api/event', $this->payload());

        $response->assertStatus(401);
        $this->assertSame($before, Event::count());
    }

    public function testMissingFieldsAreNamedInTheResponse(): void
    {
        $this->loggedInAs('zztestuser');

        $response = $this->postJson('/api/event', $this->payload(['location' => '', 'categories' => [], 'cost' => null]));

        $response->assertStatus(422);
        $this->assertEqualsCanonicalizing(['location', 'categories', 'cost'], array_keys($response->json('error.message')));
    }
}
