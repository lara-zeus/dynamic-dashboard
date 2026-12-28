<div class="my-4">
    @if(class_exists(\LaraZeus\WindPro\WindProServiceProvider::class))
        <livewire:wind-pro-contact-form :department-slug="$data['department_slug'] ?? null" />
    @else
        <livewire:contact-form :department-slug="$data['department_slug'] ?? null" />
    @endif

    @push('styles')
        @filamentStyles
    @endpush
</div>
