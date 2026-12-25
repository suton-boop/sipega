<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div class="space-y-2">
            <x-input-label for="profile_photo" :value="__('Pas Foto Kerja (Wall of Fame)')" />
            <div class="flex items-center gap-4 py-2">
                @if($user->profile_photo_url)
                    <img src="{{ $user->profile_photo_url }}" class="h-16 w-16 rounded-full object-cover border-2 border-sipega-navy">
                @else
                    <div class="h-16 w-16 rounded-full bg-gray-100 flex items-center justify-center text-gray-400 border-2 border-dashed border-gray-300">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                    </div>
                @endif
                <input id="profile_photo" name="profile_photo" type="file" class="block w-full text-xs text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-[10px] file:font-black file:bg-sipega-navy file:text-white file:uppercase file:tracking-widest cursor-pointer" accept="image/*" />
            </div>
            <x-input-error class="mt-2" :messages="$errors->get('profile_photo')" />
        </div>

        <!-- Upload Tanda Tangan Digital Pegawai -->
        <div class="space-y-2 pt-2 border-t border-gray-100">
            <x-input-label for="signature_image" :value="__('Tanda Tangan Digital Pegawai (TTD)')" />
            <p class="text-xs text-gray-500">Unggah gambar tanda tangan (disarankan PNG latar transparan). TTD ini bisa langsung dipakai lewat centang checkbox di Laporan Perjadin, Pengajuan Cuti, dan Laporan SKP.</p>
            <div class="flex flex-col sm:flex-row sm:items-center gap-4 py-2">
                <div class="shrink-0">
                    @if($user->signature_url)
                        <div class="p-2 rounded-xl border border-gray-200 bg-slate-50 inline-flex flex-col items-center gap-1.5">
                            <img id="profile_sig_preview" src="{{ $user->signature_url }}" alt="TTD {{ $user->name }}" style="height: 56px; max-width: 160px; object-fit: contain;">
                            <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-rose-600 cursor-pointer">
                                <input type="checkbox" name="remove_signature" value="1" class="rounded border-gray-300 text-rose-600 focus:ring-rose-500">
                                <span>Hapus TTD tersimpan</span>
                            </label>
                        </div>
                    @else
                        <div id="profile_sig_empty" class="h-16 px-4 rounded-xl bg-gray-50 flex items-center justify-center text-gray-400 border-2 border-dashed border-gray-200 text-xs font-medium">
                            Belum ada TTD
                        </div>
                        <img id="profile_sig_preview" src="" alt="Preview TTD" style="display:none; height: 56px; max-width: 160px; object-fit: contain; border: 1px solid #e2e8f0; border-radius: 10px; padding: 4px; background: #fff;">
                    @endif
                </div>
                <input id="signature_image" name="signature_image" type="file"
                    onchange="if(this.files && this.files[0]){ const r=new FileReader(); r.onload=function(e){ const img=document.getElementById('profile_sig_preview'); const empty=document.getElementById('profile_sig_empty'); if(img){ img.src=e.target.result; img.style.display='block'; } if(empty){ empty.style.display='none'; } }; r.readAsDataURL(this.files[0]); }"
                    class="block w-full text-xs text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-[10px] file:font-black file:bg-sipega-navy file:text-white file:uppercase file:tracking-widest cursor-pointer" accept="image/png,image/jpeg,image/webp" />
            </div>
            <x-input-error class="mt-2" :messages="$errors->get('signature_image')" />
        </div>

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="telegram_id" :value="__('Telegram Chat ID (Opsional - Notifikasi Pribadi)')" />
            <x-text-input id="telegram_id" name="telegram_id" type="text" class="mt-1 block w-full" :value="old('telegram_id', $user->telegram_id)" placeholder="Contoh: 123456789 (cek via @userinfobot di Telegram)" />
            <p class="mt-1 text-xs text-gray-500">Digunakan untuk menerima notifikasi undangan rapat dan status kehadiran langsung di Telegram Anda.</p>
            <x-input-error class="mt-2" :messages="$errors->get('telegram_id')" />
        </div>

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-gray-800">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
