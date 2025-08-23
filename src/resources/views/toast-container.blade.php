{{--
    Todolog Toast Container
    Include this component in your main layout
--}}

<div id="todolog-toast-container"
     class="todolog-toast-container todolog-toast-{{ config('todolog.toast.position', 'bottom-left') }}"
     data-position="{{ config('todolog.toast.position', 'bottom-left') }}"
     data-duration="{{ config('todolog.toast.duration', 5000) }}">
</div>

@pushOnce('scripts')
<script>
    // Configuration globale pour Todolog
    window.todologConfig = {
        enabled: {{ config('todolog.broadcasting.enabled', true) ? 'true' : 'false' }},
        streamUrl: '{{ route('todolog.stream') }}',
        currentUserId: {{ auth()->id() ?? 'null' }},
        toast: {
            position: '{{ config('todolog.toast.position', 'bottom-left') }}',
            duration: {{ config('todolog.toast.duration', 5000) }},
            styles: @json(config('todolog.toast.styles', []))
        },
        broadcasting: {
            mode: '{{ config('todolog.broadcasting.mode', 'exclude_actor') }}',
            excludedModels: @json(config('todolog.broadcasting.excluded_models', [])),
            excludedActions: @json(config('todolog.broadcasting.excluded_actions', []))
        }
    };
</script>
@endPushOnce

@pushOnce('styles')
<link rel="stylesheet" href="{{ asset('vendor/todolog/css/toast-styles.css') }}">
@endPushOnce
