{{-- `message` diisi nama state Alpine, mis. message="message" --}}
@props(['message'])

<p x-cloak x-show="{{ $message }}" x-text="{{ $message }}" role="alert"
   class="rounded-control bg-error-bg px-4 py-3 text-body-sm text-error-text"></p>
