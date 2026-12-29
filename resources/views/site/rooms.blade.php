@use('App\Support\Money')
@use('App\Support\PhoneNumber')
<x-site.layout title="Vacant rooms" description="See which rooms are vacant and what they cost.">
    <section class="intro">
        <h1>
            @if ($rooms->isEmpty())
                Every room is taken
            @else
                {{ $rooms->count() }} {{ Str::plural('room', $rooms->count()) }} ready to move into
            @endif
        </h1>
        <p>See the price and ask the owner directly. You do not need an account.</p>
    </section>

    @if ($rooms->isEmpty())
        <div class="empty">
            <h2>No vacant rooms right now</h2>
            <p>Rooms appear here as soon as they are free. Check again later.</p>
        </div>
    @else
        <ul class="rack">
            @foreach ($rooms as $room)
                <li>
                    <article class="tag">
                        <h2>{{ $room->number }}</h2>
                        <p><strong>{{ Money::rupiah($room->monthly_price) }}</strong> per month</p>
                        @if ($setting->whatsapp_number)
                            <a class="button" href="{{ PhoneNumber::whatsAppUrl($setting->whatsapp_number, "Hi, is room {$room->number} still available?") }}" target="_blank" rel="noopener" aria-label="Ask about room {{ $room->number }} on WhatsApp">WhatsApp</a>
                        @endif
                    </article>
                </li>
            @endforeach
        </ul>
    @endif

    <div class="details">
        <section>
            <h2>How it works</h2>
            <ol>
                <li>Ask the owner about a room.</li>
                <li>Agree on a move-in date and visit the room.</li>
                <li>The owner records your lease and sends your invoices on WhatsApp.</li>
            </ol>
        </section>
        <section>
            <h2>On top of the rent</h2>
            <dl class="costs">
                <div>
                    <dt>Water</dt>
                    <dd>{{ $setting->default_water_included ? 'Included' : 'Not included' }}</dd>
                </div>
                <div>
                    <dt>Electricity</dt>
                    <dd>{{ $setting->default_electricity_included ? 'Included' : 'Not included' }}</dd>
                </div>
                @foreach ($setting->extra_fees as $fee)
                    <div>
                        <dt>{{ $fee['name'] }}</dt>
                        <dd>{{ Money::rupiah($fee['monthly_amount']) }} per month</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    </div>
</x-site.layout>
