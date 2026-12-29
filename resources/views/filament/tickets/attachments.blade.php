<ul class="kos-attachments">
    @foreach ($urls as $url)
        <li>
            <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="Open full-size photo {{ $loop->iteration }}">
                <img src="{{ $url }}" alt="Photo evidence {{ $loop->iteration }}" loading="lazy" />
            </a>
        </li>
    @endforeach
</ul>
