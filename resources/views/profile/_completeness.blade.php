@php
    $missingFields = $user->missingProfileFields();
@endphp
<div class="card profile-completeness rounded-4 mb-4">
    <div class="card-body p-4">
        <h2 class="h5">Kelengkapan profil</h2>
        <span class="badge {{ $missingFields === [] ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis' }}" role="status" dusk="profile-completeness">{{ $missingFields === [] ? 'Profil lengkap' : 'Profil belum lengkap' }}</span>
        @if ($missingFields !== [])
            <p class="mt-3 mb-1">Informasi yang masih perlu dilengkapi:</p>
            <ul class="mb-0" dusk="profile-missing-fields">
                @foreach ($missingFields as $label)
                    <li>{{ $label }}</li>
                @endforeach
            </ul>
            @unless (request()->routeIs('profile.edit'))
                <a class="btn btn-secondary mt-3" href="{{ route('profile.edit') }}" dusk="profile-complete">Lengkapi profil</a>
            @endunless
        @endif
    </div>
</div>
