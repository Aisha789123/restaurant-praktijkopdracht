{{-- Geen toegang. De tekst komt uit abort(403, '...'), bijvoorbeeld "Hier mag je niet komen." --}}
<x-error-page
    code="403"
    title="Geen toegang"
    :message="$exception->getMessage() ?: 'Hier mag je niet komen.'" />
