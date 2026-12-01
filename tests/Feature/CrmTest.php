<?php

namespace Tests\Feature;

use App\Livewire\Crm\Artists\Edit;
use App\Livewire\Crm\Artists\Index;
use App\Livewire\Crm\Settings\Index as Settings;
use App\Livewire\Crm\Users\Index as Users;
use App\Models\Artist;
use App\Models\Closure;
use App\Models\Setting;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

class CrmTest extends TestCase
{
    public function test_crm_pages_render(): void
    {
        $this->actingAs($this->admin());
        $artist = Artist::factory()->working()->create();

        foreach (['/dashboard', '/artists', '/artists/'.$artist->slug, '/users', '/settings'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_adding_an_artist_gives_them_a_unique_booking_link_name(): void
    {
        $this->actingAs($this->admin());
        Livewire::test(Index::class)->set('name', 'Sam Needle')->call('create')->assertHasNoErrors();
        Livewire::test(Index::class)->set('name', 'Sam Needle')->call('create');

        $this->assertSame(['sam-needle', 'sam-needle-2'], Artist::orderBy('id')->pluck('slug')->all());
    }

    public function test_editing_an_artists_rules_and_weekly_hours(): void
    {
        $this->actingAs($this->admin());
        $artist = Artist::factory()->create();
        $login = User::factory()->artist()->create();

        Livewire::test(Edit::class, ['artist' => $artist])
            ->set('form.styles', 'Realism,  Fine line')
            ->set('form.deposit', '75.50')
            ->set('form.consultation_minutes', '45')
            ->set('form.user_id', (string) $login->id)
            ->call('save')->assertHasNoErrors()
            ->set('hours.2', ['on' => true, 'start' => '11:00', 'end' => '19:00'])
            ->set('hours.3', ['on' => true, 'start' => '18:00', 'end' => '10:00'])
            ->call('saveHours')->assertHasErrors('hours.3.end')
            ->set('hours.3.on', false)
            ->call('saveHours')->assertHasNoErrors();

        $artist->refresh();
        $this->assertSame(['Realism', 'Fine line'], $artist->styles);
        $this->assertSame(7550, $artist->deposit_pence);
        $this->assertSame(45, $artist->consultationMinutes());
        $this->assertTrue($login->fresh()->canUsePortal());
        $this->assertSame([[2, '11:00', '19:00']], $artist->workingHours->map(fn ($h) => [$h->weekday, substr($h->start_time, 0, 5), substr($h->end_time, 0, 5)])->all());
    }

    public function test_archiving_an_artist_keeps_the_record(): void
    {
        $this->actingAs($this->admin());
        $artist = Artist::factory()->create();

        Livewire::test(Edit::class, ['artist' => $artist])->call('archive');

        $this->assertSoftDeleted($artist);
        Livewire::test(Index::class)->set('showArchived', true)->call('restore', $artist->id);
        $this->assertNotSoftDeleted($artist);
    }

    public function test_admin_changes_booking_rules_and_closures(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Settings::class)
            ->assertSet('form.deposit', '50.00')
            ->set('form.deposit', '40')->set('form.min_notice_hours', 48)
            ->call('save')->assertHasNoErrors()
            ->set('closure', ['starts_on' => '2027-12-25', 'ends_on' => '2027-12-24', 'reason' => 'Christmas'])
            ->call('addClosure')->assertHasErrors('closure.ends_on')
            ->set('closure.ends_on', '2027-12-26')
            ->call('addClosure')->assertHasNoErrors();

        $this->assertSame(4000, Setting::int('deposit_pence'));
        $this->assertSame(48, Setting::int('min_notice_hours'));
        $this->assertSame(1, Closure::count());
    }

    public function test_admin_manages_users_but_cannot_lock_themselves_out(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        Livewire::test(Users::class)->call('create')
            ->set('form.first_name', 'Dee')->set('form.last_name', 'Desk')->set('form.email', 'Dee@Example.test')->set('form.password', 'a-long-password')
            ->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'dee@example.test', 'role' => 'front_desk']);

        Livewire::test(Users::class)->call('edit', $admin->id)->set('form.active', false)->call('save')->assertHasErrors('form.active');
        $this->assertTrue($admin->fresh()->active);
    }
}
