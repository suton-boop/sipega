@php
    $initialParticipants = old('participants', $note->participants ?: [['name' => $note->notulis_name ?? auth()->user()->name, 'role' => 'Notulis']]);
    $initialFollowUps = old('follow_ups', $note->follow_ups ?: []);
    $meetingsJson = $meetings->map(fn ($m) => [
        'id' => $m->id,
        'title' => $m->title,
        'date' => $m->date ? \Carbon\Carbon::parse($m->date)->format('Y-m-d') : '',
        'start_time' => $m->start_time ?? '',
        'location' => $m->location_name ?? '',
        'agenda' => $m->agenda ?? '',
    ])->values();
@endphp

<div x-data="notulenFormApp()" class="space-y-6">
    @if($errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 rounded-2xl text-xs text-rose-800 font-bold space-y-1">
            <div>Mohon periksa kembali isian formulir:</div>
            <ul class="list-disc ps-5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Bagian 1: Identitas Rapat -->
    <div class="bg-white p-6 sm:p-8 rounded-[2rem] border border-gray-100 shadow-sm space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-gray-100 pb-4">
            <div>
                <span class="text-[10px] font-black uppercase tracking-widest text-violet-600 bg-violet-50 px-3 py-1 rounded-full">BAGIAN 1</span>
                <h3 class="text-lg font-black text-sipega-navy mt-1">Identitas &amp; Informasi Rapat / Kegiatan</h3>
            </div>
            @if($meetings->isNotEmpty())
                <div class="sm:w-72">
                    <label class="block text-[10px] font-black uppercase tracking-wider text-gray-500 mb-1">Tarik dari Presensi Rapat (Opsional)</label>
                    <select name="meeting_id" x-model="meetingId" @change="applyMeetingTemplate()" class="w-full text-xs font-bold rounded-xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange">
                        <option value="">-- Tidak ditautkan (Manual) --</option>
                        @foreach($meetings as $m)
                            <option value="{{ $m->id }}">{{ $m->title }} ({{ $m->date ? \Carbon\Carbon::parse($m->date)->format('d/m/Y') : '-' }})</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2">
                <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-1.5">Judul / Topik Rapat <span class="text-red-500">*</span></label>
                <input type="text" name="title" x-model="title" required placeholder="Contoh: Rapat Koordinasi Evaluasi Kinerja Triwulan IV" class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
            </div>
            <div>
                <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-1.5">Nomor Notulen (Opsional)</label>
                <input type="text" name="number" value="{{ old('number', $note->number) }}" placeholder="Contoh: NOT-012/BPMP/2026" class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
            </div>

            <div>
                <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-1.5">Tanggal Rapat <span class="text-red-500">*</span></label>
                <input type="date" name="meeting_date" x-model="meetingDate" required class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
            </div>
            <div>
                <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-1.5">Waktu Mulai</label>
                <input type="text" name="start_time" x-model="startTime" placeholder="09:00 WITA" class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
            </div>
            <div>
                <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-1.5">Waktu Selesai</label>
                <input type="text" name="end_time" value="{{ old('end_time', $note->end_time) }}" placeholder="12:00 WITA / Selesai" class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
            </div>

            <div>
                <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-1.5">Tempat / Ruang / Tautan</label>
                <input type="text" name="location" x-model="location" placeholder="Contoh: Aula Merah Putih / Zoom Meeting" class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
            </div>
            <div>
                <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-1.5">Pimpinan Rapat</label>
                <input type="text" name="chairperson" list="sipegaUsersDatalist" value="{{ old('chairperson', $note->chairperson) }}" placeholder="Nama Pimpinan Rapat" class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-1.5">Nama Notulis</label>
                    <input type="text" name="notulis_name" value="{{ old('notulis_name', $note->notulis_name) }}" placeholder="Nama Notulis" class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-3 py-3">
                </div>
                <div>
                    <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-1.5">NIP Notulis</label>
                    <input type="text" name="notulis_nip" value="{{ old('notulis_nip', $note->notulis_nip) }}" placeholder="NIP" class="w-full text-xs font-mono font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-3 py-3">
                </div>
            </div>
        </div>

        <datalist id="sipegaUsersDatalist">
            @foreach($users as $u)
                <option value="{{ $u->name }}"></option>
            @endforeach
        </datalist>
    </div>

    <!-- Bagian 2: Daftar Peserta Rapat -->
    <div class="bg-white p-6 sm:p-8 rounded-[2rem] border border-gray-100 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <span class="text-[10px] font-black uppercase tracking-widest text-blue-600 bg-blue-50 px-3 py-1 rounded-full">BAGIAN 2</span>
                <h3 class="text-lg font-black text-sipega-navy mt-1">Daftar Peserta Rapat</h3>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select x-model="quickUserName" @change="addQuickParticipant()" class="text-xs font-bold rounded-xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange">
                    <option value="">+ Pilih Cepat Pegawai SIPEGA...</option>
                    @foreach($users as $u)
                        <option value="{{ $u->name }}">{{ $u->name }}</option>
                    @endforeach
                </select>
                <button type="button" @click="addParticipant()" class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-black rounded-xl transition cursor-pointer">
                    ➕ Tambah Baris Peserta
                </button>
            </div>
        </div>

        <div class="space-y-2">
            <template x-for="(p, idx) in participants" :key="idx">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center bg-slate-50 p-2.5 rounded-2xl border border-gray-100">
                    <div class="sm:col-span-1 text-center text-xs font-black text-gray-400" x-text="idx + 1"></div>
                    <div class="sm:col-span-6">
                        <input type="text" :name="`participants[${idx}][name]`" x-model="p.name" list="sipegaUsersDatalist" placeholder="Nama peserta / instansi" class="w-full text-xs font-bold rounded-xl border-gray-200 py-2 px-3">
                    </div>
                    <div class="sm:col-span-4">
                        <input type="text" :name="`participants[${idx}][role]`" x-model="p.role" placeholder="Jabatan / Peran (mis. Peserta / Narasumber)" class="w-full text-xs font-medium rounded-xl border-gray-200 py-2 px-3">
                    </div>
                    <div class="sm:col-span-1 text-right">
                        <button type="button" @click="removeParticipant(idx)" class="text-rose-600 hover:text-rose-800 font-black px-2 py-1 rounded-lg hover:bg-rose-50 cursor-pointer">✕</button>
                    </div>
                </div>
            </template>
            <template x-if="participants.length === 0">
                <div class="text-xs text-gray-400 font-medium italic">Belum ada peserta ditambahkan.</div>
            </template>
        </div>
    </div>

    <!-- Bagian 3: Rekam Suara, Generate Cerdas & Isi Notulen -->
    <div class="bg-white p-6 sm:p-8 rounded-[2rem] border border-gray-100 shadow-sm space-y-5">
        <div>
            <span class="text-[10px] font-black uppercase tracking-widest text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full">BAGIAN 3</span>
            <h3 class="text-lg font-black text-sipega-navy mt-1">Rekam Suara, Generate Cerdas &amp; Isi Notulen</h3>
        </div>

        <!-- Studio Rekam Suara & Transkrip Otomatis -->
        <div class="p-5 rounded-3xl bg-gradient-to-br from-slate-900 via-sipega-navy to-indigo-950 text-white space-y-4 shadow-lg">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-lg">🎙️</span>
                        <h4 class="text-sm font-black uppercase tracking-wider">Asisten Rekam Suara &amp; Penyusun Notulen</h4>
                        <span x-show="isRecording" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-rose-500 text-white text-[10px] font-black animate-pulse">
                            ● MEREKAM <span x-text="formattedTimer"></span>
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-300 mt-0.5">Rekam jalannya rapat secara langsung (Bahasa Indonesia) lalu klik <b>Generate &amp; Rapikan</b> agar isi tertata rapi dan kata pengisi (seperti <i>"eee", "anu", "gitu lho", "ya kan"</i>) otomatis dibuang.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button type="button" x-show="!isRecording" @click="startRecording()" class="px-4 py-2.5 bg-rose-500 hover:bg-rose-600 text-white text-xs font-black rounded-2xl shadow transition flex items-center gap-2 cursor-pointer">
                        <span>🎙️</span> Mulai Rekam Suara
                    </button>
                    <button type="button" x-show="isRecording" @click="stopRecording()" class="px-4 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 text-xs font-black rounded-2xl shadow transition flex items-center gap-2 cursor-pointer">
                        <span>⏹️</span> Hentikan Rekaman
                    </button>
                    <button type="button" @click="generateNotulen()" :disabled="isGenerating" class="px-4 py-2.5 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 disabled:opacity-60 text-white text-xs font-black rounded-2xl shadow transition flex items-center gap-2 cursor-pointer">
                        <span x-text="isGenerating ? '⏳ Memproses...' : '✨ Generate &amp; Rapikan Notulen'"></span>
                    </button>
                </div>
            </div>

            <template x-if="voiceStatusMsg">
                <div class="px-3.5 py-2 rounded-xl text-[11px] font-bold bg-white/10 border border-white/15 text-emerald-200" x-text="voiceStatusMsg"></div>
            </template>

            <template x-if="interimTranscript">
                <div class="px-3.5 py-2 rounded-xl text-[11px] italic bg-indigo-500/20 border border-indigo-400/30 text-indigo-100">
                    <span class="font-black not-italic text-indigo-300">Mendengar langsung:</span> <span x-text="interimTranscript"></span>
                </div>
            </template>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="text-[10px] font-black uppercase tracking-wider text-slate-300">Transkrip Suara / Catatan Mentah Rapat (Sumber Generate)</label>
                    <button type="button" x-show="rawTranscript" @click="rawTranscript = ''" class="text-[10px] font-bold text-rose-300 hover:underline cursor-pointer">Bersihkan Transkrip</button>
                </div>
                <textarea name="raw_transcript" x-model="rawTranscript" rows="4" placeholder="Klik 'Mulai Rekam Suara' untuk mendikte langsung, atau tempel catatan rapat mentah di sini lalu tekan '✨ Generate &amp; Rapikan Notulen'..." class="w-full text-xs font-medium rounded-2xl bg-white/95 text-slate-900 border-0 focus:ring-2 focus:ring-emerald-400 p-3.5"></textarea>
            </div>

            <!-- Pemutar Rekaman Audio -->
            <div x-show="audioUrl || hasExistingAudio" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 bg-white/10 rounded-2xl border border-white/15">
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    <span class="text-xs font-black text-slate-200 shrink-0">🔊 Rekaman Audio:</span>
                    <audio controls :src="audioUrl || existingAudioUrl" class="h-9 w-full max-w-md"></audio>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a x-show="audioUrl" :href="audioUrl" download="rekaman-notulen.webm" class="px-3 py-1.5 bg-white/15 hover:bg-white/25 rounded-xl text-[11px] font-black text-white transition">Unduh Audio</a>
                    <button type="button" @click="clearAudio()" class="px-3 py-1.5 bg-rose-500/30 hover:bg-rose-500/50 rounded-xl text-[11px] font-black text-rose-100 transition cursor-pointer">Hapus Audio</button>
                </div>
            </div>

            <input type="file" name="audio_file" x-ref="audioFileInput" accept="audio/*" class="hidden">
            <input type="hidden" name="remove_audio" :value="removeExistingAudio ? '1' : '0'">
        </div>

        <div>
            <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-1.5">Susunan Acara / Agenda Rapat</label>
            <textarea name="agenda" x-model="agenda" rows="3" placeholder="1. Pembukaan&#10;2. Pemaparan Materi&#10;3. Diskusi &amp; Penutup" class="w-full text-xs font-medium rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange p-4"></textarea>
        </div>

        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label class="block text-xs font-black text-gray-700 uppercase tracking-wider">Uraian Pembahasan / Jalannya Rapat <span class="text-red-500">*</span></label>
                <button type="button" @click="generateNotulen(true)" :disabled="isGenerating" class="text-[11px] font-black text-emerald-700 hover:text-emerald-900 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 px-3 py-1 rounded-xl transition cursor-pointer">
                    ✨ Rapikan Teks Pembahasan Ini
                </button>
            </div>
            <textarea name="discussion" x-model="discussion" rows="7" required placeholder="Catat poin-poin penting pembahasan, masukan peserta, atau hasil generate dari rekaman suara..." class="w-full text-xs font-medium rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange p-4"></textarea>
        </div>

        <div>
            <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-1.5">Kesimpulan / Keputusan Rapat</label>
            <textarea name="decisions" x-model="decisions" rows="4" placeholder="1. Disepakati bahwa ...&#10;2. Penetapan jadwal ... " class="w-full text-xs font-medium rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange p-4"></textarea>
        </div>
    </div>

    <!-- Bagian 4: Rencana Tindak Lanjut -->
    <div class="bg-white p-6 sm:p-8 rounded-[2rem] border border-gray-100 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <span class="text-[10px] font-black uppercase tracking-widest text-amber-600 bg-amber-50 px-3 py-1 rounded-full">BAGIAN 4</span>
                <h3 class="text-lg font-black text-sipega-navy mt-1">Rencana Tindak Lanjut (Action Items)</h3>
            </div>
            <button type="button" @click="addFollowUp()" class="px-3.5 py-2 bg-amber-500 hover:bg-amber-600 text-white text-xs font-black rounded-xl transition cursor-pointer">
                ➕ Tambah Tindak Lanjut
            </button>
        </div>

        <div class="space-y-2.5">
            <template x-for="(f, fIdx) in followUps" :key="fIdx">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center bg-amber-50/40 p-3 rounded-2xl border border-amber-100">
                    <div class="md:col-span-5">
                        <label class="block text-[9px] font-black uppercase text-gray-500 mb-0.5">Tugas / Langkah Tindak Lanjut</label>
                        <input type="text" :name="`follow_ups[${fIdx}][task]`" x-model="f.task" placeholder="Contoh: Finalisasi bahan paparan &amp; kirim undangan" class="w-full text-xs font-bold rounded-xl border-gray-200 py-2 px-3">
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-[9px] font-black uppercase text-gray-500 mb-0.5">Penanggung Jawab (PIC)</label>
                        <input type="text" :name="`follow_ups[${fIdx}][pic]`" x-model="f.pic" list="sipegaUsersDatalist" placeholder="Nama PIC / Tim" class="w-full text-xs font-bold rounded-xl border-gray-200 py-2 px-3">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[9px] font-black uppercase text-gray-500 mb-0.5">Batas Waktu</label>
                        <input type="text" :name="`follow_ups[${fIdx}][deadline]`" x-model="f.deadline" placeholder="Mis. 20 Des 2026" class="w-full text-xs font-bold rounded-xl border-gray-200 py-2 px-3">
                    </div>
                    <div class="md:col-span-2 flex items-end gap-1.5">
                        <div class="flex-1">
                            <label class="block text-[9px] font-black uppercase text-gray-500 mb-0.5">Status</label>
                            <select :name="`follow_ups[${fIdx}][status]`" x-model="f.status" class="w-full text-xs font-bold rounded-xl border-gray-200 py-2">
                                <option value="Belum">Belum</option>
                                <option value="Proses">Proses</option>
                                <option value="Selesai">Selesai</option>
                            </select>
                        </div>
                        <button type="button" @click="removeFollowUp(fIdx)" class="mb-1 text-rose-600 hover:text-rose-800 font-black p-2 rounded-lg hover:bg-rose-50 cursor-pointer">✕</button>
                    </div>
                </div>
            </template>
            <template x-if="followUps.length === 0">
                <div class="text-xs text-gray-400 font-medium italic">Klik "Tambah Tindak Lanjut" apabila terdapat penugasan/tindak lanjut pascarapat.</div>
            </template>
        </div>
    </div>

    <!-- Bagian 5: Visibilitas & Simpan -->
    <div class="bg-white p-6 sm:p-8 rounded-[2rem] border border-gray-100 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <label class="inline-flex items-start gap-3 cursor-pointer">
            <input type="checkbox" name="is_shared" value="1" {{ old('is_shared', $note->is_shared) ? 'checked' : '' }} class="mt-0.5 rounded text-violet-600 focus:ring-violet-600">
            <div>
                <span class="block text-xs font-black text-sipega-navy uppercase tracking-wider">Bagikan ke Seluruh Pegawai Satker</span>
                <span class="block text-[11px] text-gray-500">Jika dicentang, seluruh pegawai dapat membaca dan mengunduh PDF notulen ini dari menu Tools Digital &rarr; Notulen.</span>
            </div>
        </label>

        <div class="flex flex-wrap items-center gap-3 w-full md:w-auto justify-end">
            <a href="{{ route('tools.notulen.index') }}" class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-black uppercase tracking-wider rounded-2xl transition">Batal</a>
            <button type="submit" name="submit_action" value="draft" class="px-5 py-2.5 bg-sipega-navy hover:bg-slate-800 text-white text-xs font-black uppercase tracking-wider rounded-2xl transition cursor-pointer">
                💾 Simpan Draft
            </button>
            <button type="submit" name="submit_action" value="final" class="px-6 py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-xs font-black uppercase tracking-wider rounded-2xl shadow-lg shadow-emerald-600/20 transition cursor-pointer">
                ✅ Simpan &amp; Finalkan
            </button>
        </div>
    </div>
</div>

<script>
    const sipegaMeetingsData = @json($meetingsJson);

    function notulenFormApp() {
        return {
            meetingId: '{{ old('meeting_id', $note->meeting_id ?? '') }}',
            title: @json(old('title', $note->title ?? '')),
            meetingDate: '{{ old('meeting_date', $note->meeting_date ? $note->meeting_date->format('Y-m-d') : date('Y-m-d')) }}',
            startTime: @json(old('start_time', $note->start_time ?? '')),
            location: @json(old('location', $note->location ?? '')),
            agenda: @json(old('agenda', $note->agenda ?? '')),
            rawTranscript: @json(old('raw_transcript', $note->raw_transcript ?? '')),
            discussion: @json(old('discussion', $note->discussion ?? '')),
            decisions: @json(old('decisions', $note->decisions ?? '')),
            quickUserName: '',
            participants: @json($initialParticipants),
            followUps: @json($initialFollowUps),
            isRecording: false,
            isGenerating: false,
            recordingSeconds: 0,
            recordingTimer: null,
            mediaRecorder: null,
            audioChunks: [],
            audioUrl: null,
            hasExistingAudio: {{ !empty($note->audio_path) ? 'true' : 'false' }},
            existingAudioUrl: '{{ !empty($note->audio_path) && $note->exists ? route('tools.notulen.audio', $note) : '' }}',
            removeExistingAudio: false,
            recognition: null,
            interimTranscript: '',
            voiceStatusMsg: '',

            get formattedTimer() {
                const m = String(Math.floor(this.recordingSeconds / 60)).padStart(2, '0');
                const s = String(this.recordingSeconds % 60).padStart(2, '0');
                return `${m}:${s}`;
            },

            applyMeetingTemplate() {
                if (!this.meetingId) return;
                const m = sipegaMeetingsData.find(item => String(item.id) === String(this.meetingId));
                if (!m) return;
                if (!this.title) this.title = m.title || '';
                if (m.date) this.meetingDate = m.date;
                if (m.start_time) this.startTime = m.start_time;
                if (m.location && !this.location) this.location = m.location;
                if (m.agenda && !this.agenda) this.agenda = m.agenda;
            },

            addQuickParticipant() {
                if (!this.quickUserName) return;
                const exists = this.participants.some(p => (p.name || '').toLowerCase() === this.quickUserName.toLowerCase());
                if (!exists) {
                    this.participants.push({ name: this.quickUserName, role: 'Peserta' });
                }
                this.quickUserName = '';
            },

            addParticipant() {
                this.participants.push({ name: '', role: 'Peserta' });
            },

            removeParticipant(idx) {
                this.participants.splice(idx, 1);
            },

            addFollowUp() {
                this.followUps.push({ task: '', pic: '', deadline: '', status: 'Belum' });
            },

            removeFollowUp(idx) {
                this.followUps.splice(idx, 1);
            },

            async startRecording() {
                this.voiceStatusMsg = '';
                this.interimTranscript = '';

                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    this.voiceStatusMsg = 'Browser tidak mendukung akses mikrofon. Gunakan Chrome/Edge pada localhost/HTTPS, atau tempel teks mentah lalu klik Generate.';
                    return;
                }

                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    this.audioChunks = [];
                    this.mediaRecorder = new MediaRecorder(stream);

                    this.mediaRecorder.ondataavailable = (e) => {
                        if (e.data && e.data.size > 0) this.audioChunks.push(e.data);
                    };

                    this.mediaRecorder.onstop = () => {
                        stream.getTracks().forEach(t => t.stop());
                        if (this.audioChunks.length > 0) {
                            const mime = this.mediaRecorder.mimeType || 'audio/webm';
                            const blob = new Blob(this.audioChunks, { type: mime });
                            if (this.audioUrl) URL.revokeObjectURL(this.audioUrl);
                            this.audioUrl = URL.createObjectURL(blob);
                            this.removeExistingAudio = false;

                            try {
                                const dt = new DataTransfer();
                                dt.items.add(new File([blob], `notulen-${Date.now()}.webm`, { type: mime }));
                                if (this.$refs.audioFileInput) {
                                    this.$refs.audioFileInput.files = dt.files;
                                }
                            } catch (err) {
                                console.warn('File attachment skipped:', err);
                            }
                        }
                    };

                    this.mediaRecorder.start(500);
                    this.isRecording = true;
                    this.recordingSeconds = 0;
                    this.recordingTimer = setInterval(() => { this.recordingSeconds++; }, 1000);

                    const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
                    if (SpeechRec) {
                        this.recognition = new SpeechRec();
                        this.recognition.lang = 'id-ID';
                        this.recognition.continuous = true;
                        this.recognition.interimResults = true;

                        this.recognition.onresult = (event) => {
                            let interim = '';
                            for (let i = event.resultIndex; i < event.results.length; i++) {
                                const text = event.results[i][0].transcript;
                                if (event.results[i].isFinal) {
                                    this.rawTranscript = (this.rawTranscript ? this.rawTranscript.trim() + ' ' : '') + text.trim();
                                } else {
                                    interim += text;
                                }
                            }
                            this.interimTranscript = interim;
                        };

                        this.recognition.onend = () => {
                            this.interimTranscript = '';
                            if (this.isRecording) {
                                try { this.recognition.start(); } catch (_) {}
                            }
                        };

                        this.recognition.onerror = (ev) => {
                            if (ev.error === 'not-allowed') {
                                this.voiceStatusMsg = 'Izin mikrofon ditolak browser.';
                            }
                        };

                        this.recognition.start();
                        this.voiceStatusMsg = 'Mikrofon aktif: suara sedang direkam & ditranskrip otomatis ke Bahasa Indonesia.';
                    } else {
                        this.voiceStatusMsg = 'Audio sedang direkam (transkrip otomatis langsung tersedia di Chrome/Edge; di browser ini audio tetap tersimpan).';
                    }
                } catch (err) {
                    this.voiceStatusMsg = 'Gagal mengakses mikrofon: ' + (err.message || 'pastikan izin mikrofon diberikan.');
                }
            },

            stopRecording() {
                this.isRecording = false;
                this.interimTranscript = '';
                if (this.recordingTimer) {
                    clearInterval(this.recordingTimer);
                    this.recordingTimer = null;
                }
                if (this.recognition) {
                    try { this.recognition.stop(); } catch (_) {}
                    this.recognition = null;
                }
                if (this.mediaRecorder && this.mediaRecorder.state !== 'inactive') {
                    this.mediaRecorder.stop();
                }
                this.voiceStatusMsg = 'Rekaman selesai. Klik "✨ Generate & Rapikan Notulen" untuk menyusun isi dan menghapus kata yang tidak perlu.';
            },

            clearAudio() {
                if (this.audioUrl) {
                    URL.revokeObjectURL(this.audioUrl);
                    this.audioUrl = null;
                }
                if (this.$refs.audioFileInput) {
                    this.$refs.audioFileInput.value = '';
                }
                this.hasExistingAudio = false;
                this.removeExistingAudio = true;
            },

            async generateNotulen(fromDiscussion = false) {
                const sourceText = fromDiscussion
                    ? (this.discussion || this.rawTranscript || '').trim()
                    : (this.rawTranscript || this.discussion || '').trim();

                if (sourceText.length < 3) {
                    this.voiceStatusMsg = 'Belum ada teks transkrip atau pembahasan untuk di-generate. Silakan rekam suara atau ketik catatan terlebih dahulu.';
                    return;
                }

                this.isGenerating = true;
                this.voiceStatusMsg = 'Sedang menyusun struktur notulen dan membersihkan kata pengisi...';

                try {
                    const res = await fetch('{{ route('tools.notulen.generate') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({
                            raw_text: sourceText,
                            title: this.title || '',
                            participants: this.participants || [],
                        }),
                    });

                    const json = await res.json();
                    if (!res.ok || !json.success) {
                        throw new Error(json.message || 'Gagal memproses notulen.');
                    }

                    const d = json.data;
                    if (d.agenda && (!this.agenda || !fromDiscussion)) {
                        this.agenda = d.agenda;
                    }
                    if (d.discussion) {
                        this.discussion = d.discussion;
                    }
                    if (d.decisions) {
                        this.decisions = d.decisions;
                    }
                    if (Array.isArray(d.follow_ups) && d.follow_ups.length > 0) {
                        const existingTasks = new Set(this.followUps.map(f => (f.task || '').toLowerCase().trim()));
                        d.follow_ups.forEach(item => {
                            if (item.task && !existingTasks.has(item.task.toLowerCase().trim())) {
                                this.followUps.push(item);
                            }
                        });
                    }

                    const removed = d.removed_fillers_count || 0;
                    this.voiceStatusMsg = `✨ Notulen berhasil disusun rapi (${removed} kata pengisi/tidak perlu otomatis dibersihkan). Silakan tinjau sebelum menyimpan.`;
                } catch (err) {
                    this.voiceStatusMsg = 'Terjadi kendala saat generate: ' + (err.message || 'Silakan coba lagi.');
                } finally {
                    this.isGenerating = false;
                }
            },
        };
    }
</script>
