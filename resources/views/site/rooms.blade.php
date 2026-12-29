@use('App\Support\Money')
@use('App\Support\PhoneNumber')
<x-site.layout title="Vacant rooms" description="See photos, prices, facilities and house rules of the vacant rooms.">
    <h1>{{ $rooms->isEmpty() ? 'No rooms available' : $rooms->count().' '.Str::plural('room', $rooms->count()).' available' }}</h1>

    <div class="listing">
        <div>
            @if ($rooms->isEmpty())
                <div class="empty">
                    <p>Rooms appear here as soon as they are free. Check again later.</p>
                </div>
            @else
                <ul class="rooms">
                    @foreach ($rooms as $room)
                        <li class="room">
                            @if ($photos = $room->photoUrls())
                                <div class="gallery" data-room="{{ $room->number }}" data-count="{{ min(count($photos), 3) }}">
                                    @foreach ($photos as $url)
                                        {{-- Tiga foto tampil di kartu, sisanya dibuka lewat galeri. --}}
                                        @if ($loop->iteration <= 3)
                                            <a href="{{ $url }}">
                                                <img src="{{ $url }}?thumb=1" alt="Room {{ $room->number }}, photo {{ $loop->iteration }} of {{ $loop->count }}" loading="lazy">
                                                @if ($loop->count > 1 && ($loop->iteration === 3 || $loop->last))
                                                    <span>See all {{ $loop->count }}</span>
                                                @endif
                                            </a>
                                        @else
                                            <a href="{{ $url }}" hidden>Photo {{ $loop->iteration }}</a>
                                        @endif
                                    @endforeach
                                </div>
                            @else
                                <p class="no-photo">No photos yet</p>
                            @endif
                            <div class="room-info">
                                <h2>Room {{ $room->number }}</h2>
                                <p class="price"><strong>{{ Money::rupiah($room->monthly_price) }}</strong> per month</p>
                                @if ($room->facilities)
                                    <ul class="chips" aria-label="Room facilities">
                                        @foreach ($room->facilities as $facility)
                                            <li>{{ $facility }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                                @if ($setting->whatsapp_number)
                                    <a class="button" href="{{ PhoneNumber::whatsAppUrl($setting->whatsapp_number, "Hi, is room {$room->number} still available?") }}" target="_blank" rel="noopener">Ask about {{ $room->number }}</a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <aside class="aside">
            @if ($setting->facilities)
                <section>
                    <h2>Shared facilities</h2>
                    <ul>
                        @foreach ($setting->facilities as $facility)
                            <li>{{ $facility }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif
            <section>
                <h2>On top of the rent</h2>
                <dl>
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
                            <dd>{{ Money::rupiah($fee['monthly_amount']) }}/month</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
            @if ($setting->house_rules)
                <section>
                    <h2>House rules</h2>
                    <ul>
                        @foreach ($setting->house_rules as $rule)
                            <li>{{ $rule }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </aside>
    </div>

    @if ($setting->whatsapp_number || $setting->address)
        <div class="reach">
            <div>
                @if ($setting->whatsapp_number)
                    <section>
                        <h2>Contact the owner</h2>
                        <a class="phone" href="tel:+{{ PhoneNumber::international($setting->whatsapp_number) }}">{{ PhoneNumber::readable($setting->whatsapp_number) }}</a>
                        <a class="button" href="{{ PhoneNumber::whatsAppUrl($setting->whatsapp_number, 'Hi, I would like to ask about a vacant room.') }}" target="_blank" rel="noopener">Chat on WhatsApp</a>
                    </section>
                @endif
                @if ($setting->address)
                    <section>
                        <h2>Location</h2>
                        <address>{{ $setting->address }}</address>
                    </section>
                @endif
            </div>
            @if ($setting->address)
                <iframe class="map" src="https://maps.google.com/maps?q={{ rawurlencode($setting->address) }}&amp;z=15&amp;output=embed" title="Map of {{ $setting->address }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            @endif
        </div>
    @endif

    <x-site.photo-viewer />
</x-site.layout>
