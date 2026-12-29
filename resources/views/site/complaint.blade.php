<x-site.layout title="Report a problem" description="Tell the owner about a problem in your room. No account needed.">
    {{-- Halaman ini hanya dibuka dari QR di area kos: tidak ditautkan dan tidak masuk mesin pencari. --}}
    <x-slot:head>
        <meta name="robots" content="noindex">
    </x-slot:head>

    <div class="report">
        @if (session('sent'))
            <section class="sent" role="status">
                <h1>Problem reported</h1>
                <p>The owner can now see your report for room {{ session('sent') }}.</p>
                <a class="button" href="{{ route('complaints.create') }}">Report another problem</a>
            </section>
        @else
            <h1>Report a problem</h1>
            <p class="lead">For tenants. Your room and phone number must match what the owner has on file.</p>

            @if (request()->boolean('too_large'))
                <p class="error" role="alert">The photos are too large together. Send fewer or smaller photos.</p>
            @endif

            <form method="post" action="{{ route('complaints.store') }}" enctype="multipart/form-data" id="complaint">
                @csrf
                <div class="pair">
                    <x-site.field name="room" label="Room number">
                        <input id="room" name="room" value="{{ old('room') }}" maxlength="20" autocomplete="off" autocapitalize="characters" required @error('room') aria-invalid="true" aria-describedby="room-error" @enderror>
                    </x-site.field>
                    <x-site.field name="phone" label="Phone number">
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="25" autocomplete="tel" placeholder="08xxxxxxxxxx" required @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                    </x-site.field>
                </div>
                <x-site.field name="title" label="What is the problem?">
                    <input id="title" name="title" value="{{ old('title') }}" maxlength="150" placeholder="Example: AC not cooling" required @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                </x-site.field>
                <x-site.field name="description" label="Details (optional)">
                    <textarea id="description" name="description" rows="4" maxlength="2000" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description') }}</textarea>
                </x-site.field>
                <x-site.field name="photos" label="Photos (optional, up to {{ $maxPhotos }})">
                    <input id="photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
                </x-site.field>
                <button class="button" type="submit">Send report</button>
            </form>
        @endif
    </div>

    <script>
        // Foto dari HP bisa lebih dari 4 MB. Perkecil dulu di browser supaya cepat terkirim
        // dan tidak melewati batas upload server. Jika gagal, foto aslinya yang dikirim.
        const form = document.getElementById('complaint');
        const MAX_SIDE = 1600;

        async function shrink(file) {
            try {
                const image = await createImageBitmap(file);
                const scale = Math.min(1, MAX_SIDE / Math.max(image.width, image.height));
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(image.width * scale);
                canvas.height = Math.round(image.height * scale);
                canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
                const blob = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', 0.82));

                return blob && blob.size < file.size
                    ? new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' })
                    : file;
            } catch {
                return file;
            }
        }

        form?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('button[type=submit]');
            button.disabled = true;
            button.textContent = 'Sending...';

            const files = new DataTransfer();
            for (const file of form.elements.photos.files) {
                files.items.add(await shrink(file));
            }
            form.elements.photos.files = files.files;
            form.submit();
        });

        // Tombol kembali di browser bisa memunculkan halaman ini dari cache dengan tombol nonaktif.
        addEventListener('pageshow', (event) => event.persisted && location.reload());
    </script>
</x-site.layout>
