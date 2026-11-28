<?php

use App\Filament\Resources\User\Users\Pages\EditUser;
use App\Mail\ResetPasswordMail;
use App\Models\User;
use App\Models\WebsiteHousekeepingPermission;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    installHotel();
    Mail::fake();

    foreach (['can_access_housekeeping' => 'Access housekeeping', 'edit_user' => 'Edit users'] as $permission => $description) {
        WebsiteHousekeepingPermission::query()->create([
            'permission' => $permission,
            'min_rank' => 5,
            'description' => $description,
        ]);
    }

    $this->actingAs(User::factory()->create(['rank' => 7]));
    Filament::setCurrentPanel(Filament::getPanel('housekeeping'));
});

test('staff can email a player a working password reset link', function () {
    $player = User::factory()->create(['rank' => 1, 'mail' => 'player@example.com']);

    Livewire::test(EditUser::class, ['record' => $player->getRouteKey()])
        ->assertActionVisible('sendPasswordReset')
        ->callAction('sendPasswordReset')
        ->assertNotified();

    $mail = Mail::queued(ResetPasswordMail::class)->sole();

    expect(array_column($mail->to, 'address'))->toBe(['player@example.com']);

    // The player follows the link, logged out.
    auth()->logout();

    $this->post(route('reset.password.post', $mail->token), [
        'password' => 'N3wPassword!',
        'password_confirmation' => 'N3wPassword!',
    ])->assertRedirect(route('login'));

    expect(Hash::check('N3wPassword!', $player->fresh()->password))->toBeTrue();
});

test('the link goes to the saved address, not an unsaved one typed into the form', function () {
    $player = User::factory()->create(['rank' => 1, 'mail' => 'player@example.com']);

    Livewire::test(EditUser::class, ['record' => $player->getRouteKey()])
        ->fillForm(['mail' => 'someone-else@example.com'])
        ->callAction('sendPasswordReset');

    expect(array_column(Mail::queued(ResetPasswordMail::class)->sole()->to, 'address'))->toBe(['player@example.com']);
});
