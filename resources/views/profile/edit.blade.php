<x-layouts.app>
    <x-slot:header>Profil</x-slot:header>

    <div class="space-y-6">
        <div class="app-card max-w-xl">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="app-card max-w-xl">
            @include('profile.partials.update-password-form')
        </div>

        <div class="app-card max-w-xl">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-layouts.app>
