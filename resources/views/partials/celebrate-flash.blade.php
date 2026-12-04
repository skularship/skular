{{-- Celebration flashed by CelebratesSmallWins::celebrateNextPage() (e.g. a finished Try Out or Tes IQ): resources/js/celebrate.js
     reads the JSON from this hidden element once the page is ready. Never contains a score. --}}
@if (is_array(session('celebrate')))
    <div hidden data-celebrate-flash="{{ json_encode(session('celebrate')) }}"></div>
@endif
