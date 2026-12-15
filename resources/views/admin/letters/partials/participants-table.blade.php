<div class="bg-white p-6 sm:p-8 rounded-[2.5rem] border border-gray-100 shadow-xl space-y-6 mt-6">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
        <div>
            <span class="text-[10px] font-black uppercase tracking-widest text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-100">LANGKAH 4</span>
            <h3 class="text-xl font-black text-sipega-navy mt-2">Daftar Pegawai &amp; Mitra Eksternal Ditugaskan</h3>
            <p class="text-xs text-gray-400 font-bold mt-0.5">Pilih pegawai BPMP (data otomatis terisi) atau tambahkan pegawai eksternal/mitra (mis. APTP Prov. Kaltim).</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <template x-if="selectedModel !== 'model_1'">
                <label class="inline-flex items-center gap-2 px-3.5 py-2 bg-amber-50 border border-amber-200 rounded-2xl text-[11px] font-black text-amber-900 cursor-pointer">
                    <input type="checkbox" x-model="hasDifferentParticipantDates" @change="if (!hasDifferentParticipantDates) { participants.forEach((_, i) => clearParticipantDates(i)); }" class="rounded text-sipega-orange focus:ring-sipega-orange">
                    <span>📅 Tanggal Berbeda per Pegawai</span>
                </label>
            </template>
            <template x-if="selectedModel !== 'model_1'">
                <button type="button" @click="addRow('internal')" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black uppercase tracking-wider rounded-2xl transition flex items-center gap-1.5 shadow-sm cursor-pointer">
                    <span>➕</span> Tambah Pegawai
                </button>
            </template>
            <template x-if="selectedModel !== 'model_1'">
                <button type="button" @click="addRow('external')" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black uppercase tracking-wider rounded-2xl transition flex items-center gap-1.5 shadow-sm cursor-pointer">
                    <span>🤝</span> Tambah Eksternal / Mitra
                </button>
            </template>
        </div>
    </div>

    <!-- Indikator Pengecekan Bentrok Jadwal (Internal BPMP) -->
    <div x-show="isLoadingConflicts" class="p-3.5 bg-blue-50 border border-blue-200 rounded-2xl text-xs text-blue-700 flex items-center gap-2.5">
        <span class="animate-spin text-base">🔄</span>
        <span class="font-bold">Memeriksa ketersediaan dan jadwal dinas pegawai untuk tanggal yang dipilih...</span>
    </div>

    <div x-show="!isLoadingConflicts && Object.keys(busyUsers).length > 0" class="p-3.5 bg-amber-50 border border-amber-200 rounded-2xl text-xs text-amber-900 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <span class="text-lg">🛡️</span>
            <div>
                <span class="font-black block">Sistem Ketat Penunjukan Pegawai Aktif</span>
                <span class="text-[11px] text-amber-700">Terdapat <b class="text-red-600" x-text="Object.keys(busyUsers).length"></b> pegawai BPMP yang sedang bertugas pada rentang tanggal ini. Pegawai tersebut otomatis dikunci.</span>
            </div>
        </div>
        <span class="px-2.5 py-1 bg-amber-200/80 text-amber-900 rounded-lg text-[10px] font-black uppercase tracking-wider">Terkunci Otomatis</span>
    </div>

    <div x-show="hasSelectedConflict()" class="p-3.5 bg-red-50 border border-red-300 rounded-2xl text-xs text-red-900 flex items-center gap-3">
        <span class="text-xl">⚠️</span>
        <div>
            <span class="font-black block">Peringatan Bentrok Jadwal Pegawai!</span>
            <span class="text-[11px] text-red-700">Terdapat pegawai BPMP terpilih yang memiliki jadwal tugas dinas lain pada tanggal ini. Mohon ganti pegawai pada baris yang ditandai merah.</span>
        </div>
    </div>

    <datalist id="externalInstitutionsList">
        <option value="APTP Provinsi Kalimantan Timur"></option>
        <option value="Dinas Pendidikan dan Kebudayaan Provinsi Kalimantan Timur"></option>
        <option value="Dinas Pendidikan Kabupaten/Kota"></option>
    </datalist>

    <datalist id="pangkatGolonganList">
        @foreach(\App\Models\User::PANGKAT_GOLONGAN as $full)
            <option value="{{ $full }}"></option>
        @endforeach
    </datalist>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-50 text-[10px] font-black uppercase tracking-wider text-gray-500 border-b border-gray-200">
                    <th class="py-3 px-4 w-12 text-center">No</th>
                    <th class="py-3 px-4 min-w-[250px]">Pegawai Internal / Eksternal (Mitra)</th>
                    <th class="py-3 px-4 min-w-[180px]">NIP &amp; Pangkat / Golongan</th>
                    <th class="py-3 px-4 min-w-[180px]">Jabatan</th>

                    <template x-if="selectedModel === 'model_1'">
                        <th class="py-3 px-4 min-w-[120px]">Peran</th>
                    </template>

                    <template x-if="selectedModel === 'model_4'">
                        <th class="py-3 px-4 min-w-[140px]">Kab / Kota</th>
                    </template>
                    <template x-if="selectedModel === 'model_4'">
                        <th class="py-3 px-4 min-w-[120px]">Peran (Narsum/Panitia)</th>
                    </template>
                    <template x-if="selectedModel === 'model_4'">
                        <th class="py-3 px-4 min-w-[160px]">Tempat Spesifik</th>
                    </template>
                    <template x-if="selectedModel === 'model_4' && hasDifferentParticipantDates">
                        <th class="py-3 px-4 min-w-[340px]">Tanggal</th>
                    </template>
                    <template x-if="selectedModel === 'model_4'">
                        <th class="py-3 px-4 min-w-[160px]">Penanggung Jawab</th>
                    </template>

                    <template x-if="selectedModel !== 'model_4' && hasDifferentParticipantDates">
                        <th class="py-3 px-4 min-w-[340px]">Tanggal Pelaksanaan Pegawai</th>
                    </template>

                    <template x-if="showKeterangan || selectedModel === 'model_5'">
                        <th class="py-3 px-4 min-w-[140px]">Keterangan</th>
                    </template>

                    <th class="py-3 px-4 w-16 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-xs">
                <template x-for="(row, index) in participants" :key="index">
                    <tr :class="(row.type !== 'external' && busyUsers[row.user_id]) ? 'bg-red-50/70 border-2 border-red-300' : (row.type === 'external' ? 'bg-indigo-50/30 hover:bg-indigo-50/50' : 'hover:bg-gray-50/50')">
                        <td class="py-3 px-4 text-center font-bold text-gray-400" x-text="index + 1"></td>

                        <!-- Pilih Pegawai Internal atau Eksternal -->
                        <td class="py-3 px-4 space-y-2">
                            <input type="hidden" :name="`participants[${index}][type]`" :value="row.type || 'internal'">

                            <!-- Switch Jenis Peserta -->
                            <div class="inline-flex rounded-lg bg-slate-100 p-0.5 border border-slate-200">
                                <button type="button"
                                        @click="switchRowType(index, 'internal')"
                                        :class="(row.type || 'internal') === 'internal' ? 'bg-sipega-navy text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                                        class="px-2 py-0.5 rounded-md text-[10px] font-black transition cursor-pointer">
                                    BPMP Internal
                                </button>
                                <button type="button"
                                        @click="switchRowType(index, 'external')"
                                        :class="row.type === 'external' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                                        class="px-2 py-0.5 rounded-md text-[10px] font-black transition cursor-pointer">
                                    Eksternal / Mitra
                                </button>
                            </div>

                            <!-- INTERNAL: Dropdown Pegawai BPMP -->
                            <template x-if="(row.type || 'internal') === 'internal'">
                                <div>
                                    <select :name="`participants[${index}][user_id]`"
                                            x-model="row.user_id"
                                            @change="onUserSelect(index)"
                                            :required="(row.type || 'internal') === 'internal'"
                                            :class="busyUsers[row.user_id] ? 'border-red-500 bg-red-50 text-red-700' : 'border-gray-200'"
                                            class="w-full text-xs font-bold rounded-xl focus:border-sipega-orange focus:ring-sipega-orange py-2">
                                        <option value="">-- Pilih Pegawai BPMP --</option>
                                        @foreach($users as $u)
                                        <option value="{{ $u->id }}"
                                                :disabled="busyUsers['{{ $u->id }}'] !== undefined"
                                                :class="busyUsers['{{ $u->id }}'] ? 'text-red-500 bg-red-50 font-bold' : ''">
                                            {{ $u->name }}
                                        </option>
                                        @endforeach
                                    </select>

                                    <template x-if="busyUsers[row.user_id]">
                                        <div class="mt-1.5 p-2 bg-red-100/70 border border-red-200 rounded-xl text-[10px] text-red-800 flex items-start gap-1">
                                            <span class="text-xs">🚫</span>
                                            <div>
                                                <b>Sedang Dinas:</b> <span x-text="busyUsers[row.user_id].title"></span>
                                                (<span x-text="busyUsers[row.user_id].date_range"></span>)
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            <!-- EKSTERNAL: Picker Mitra Tersimpan + Input Nama & Instansi -->
                            <template x-if="row.type === 'external'">
                                <div class="space-y-1.5">
                                    <template x-if="allPartnersData.length > 0">
                                        <select :name="`participants[${index}][external_partner_id]`"
                                                x-model="row.external_partner_id"
                                                @change="onPartnerSelect(index)"
                                                class="w-full text-[11px] font-semibold rounded-xl border-indigo-200 bg-white py-1.5 px-2.5 focus:border-indigo-500 focus:ring-indigo-500">
                                            <option value="">-- Pilih Mitra Tersimpan / Isi Baru --</option>
                                            <template x-for="pt in allPartnersData" :key="pt.id">
                                                <option :value="pt.id" x-text="`${pt.name}${pt.institution ? ' (' + pt.institution + ')' : ''}`"></option>
                                            </template>
                                        </select>
                                    </template>
                                    <template x-if="allPartnersData.length === 0">
                                        <input type="hidden" :name="`participants[${index}][external_partner_id]`" value="">
                                    </template>

                                    <div>
                                        <label class="text-[9px] font-black uppercase tracking-wider text-indigo-600 block mb-0.5">Nama Lengkap &amp; Gelar <span class="text-red-500">*</span></label>
                                        <input type="text"
                                               :name="`participants[${index}][external_name]`"
                                               x-model="row.external_name"
                                               :required="row.type === 'external'"
                                               placeholder="Contoh: Dr. Andi Wijaya, M.Pd."
                                               class="w-full text-xs font-bold rounded-xl border-indigo-200 py-1.5 px-2.5 focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>

                                    <div>
                                        <label class="text-[9px] font-black uppercase tracking-wider text-indigo-600 block mb-0.5">Asal Instansi / Lembaga Mitra</label>
                                        <input type="text"
                                               :name="`participants[${index}][external_institution]`"
                                               x-model="row.external_institution"
                                               list="externalInstitutionsList"
                                               placeholder="APTP Provinsi Kalimantan Timur"
                                               class="w-full text-[11px] font-semibold rounded-xl border-indigo-200 py-1.5 px-2.5 focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>

                                    <label class="inline-flex items-center gap-1.5 text-[10px] font-bold text-indigo-700 cursor-pointer">
                                        <input type="checkbox" :name="`participants[${index}][save_to_partners]`" value="1" x-model="row.save_to_partners" class="rounded border-indigo-300 text-indigo-600 focus:ring-0">
                                        <span>Simpan ke daftar mitra untuk ST berikutnya</span>
                                    </label>
                                </div>
                            </template>
                        </td>

                        <!-- NIP & Golongan -->
                        <td class="py-3 px-4">
                            <div class="space-y-1.5">
                                <div>
                                    <label class="text-[9px] font-black uppercase tracking-wider text-gray-400 block mb-0.5">
                                        <span x-text="row.type === 'external' ? 'NIP / Identitas (Opsional)' : 'NIP (Bisa diedit/diisi)'"></span>
                                    </label>
                                    <input type="text"
                                           :name="`participants[${index}][nip]`"
                                           x-model="row.nip"
                                           placeholder="Kosongkan jika non-ASN"
                                           class="w-full text-xs font-mono font-bold rounded-xl border-gray-200 py-1.5 px-2.5 focus:border-sipega-orange focus:ring-sipega-orange">
                                </div>
                                <div>
                                    <label class="text-[9px] font-black uppercase tracking-wider text-gray-400 block mb-0.5">
                                        <span x-text="row.type === 'external' ? 'Pangkat / Golongan (Opsional)' : 'Pangkat / Golongan'"></span>
                                    </label>
                                    <input type="text"
                                           :name="`participants[${index}][golongan]`"
                                           x-model="row.golongan"
                                           placeholder="Contoh: Pembina, IV/a"
                                           list="pangkatGolonganList"
                                           class="w-full text-[11px] font-medium rounded-xl border-gray-200 py-1 px-2.5 focus:border-sipega-orange focus:ring-sipega-orange">
                                </div>
                            </div>
                        </td>

                        <!-- Jabatan -->
                        <td class="py-3 px-4">
                            <label class="text-[9px] font-black uppercase tracking-wider text-gray-400 block mb-0.5" x-text="row.type === 'external' ? 'Jabatan / Peran di Mitra' : 'Jabatan Pegawai'"></label>
                            <input type="text"
                                   :name="`participants[${index}][position]`"
                                   x-model="row.position"
                                   :placeholder="row.type === 'external' ? 'Contoh: Ketua Tim / Tenaga Ahli APTP' : 'Contoh: Widyaprada Ahli Madya'"
                                   class="w-full text-xs font-semibold rounded-xl border-gray-200 py-1.5 px-2.5 focus:border-sipega-orange focus:ring-sipega-orange">
                        </td>

                        <!-- Khusus Model 1: Status Peran -->
                        <template x-if="selectedModel === 'model_1'">
                            <td class="py-3 px-4">
                                <span class="px-2.5 py-1 rounded-xl text-xs font-bold inline-flex items-center gap-1 border"
                                      :class="model1Role === 'Narasumber' ? 'bg-orange-50 text-sipega-orange border-orange-200' : 'bg-blue-50 text-blue-700 border-blue-200'"
                                      x-text="model1Role === 'Narasumber' ? 'Narasumber' : 'Mengikuti'">
                                </span>
                            </td>
                        </template>

                        <!-- Hidden custom_role bila bukan model_4 -->
                        <template x-if="selectedModel !== 'model_4'">
                            <input type="hidden" :name="`participants[${index}][custom_role]`" :value="selectedModel === 'model_1' ? model1Role : (row.custom_role || 'Petugas')">
                        </template>

                        <!-- Khusus Model 4 -->
                        <template x-if="selectedModel === 'model_4'">
                            <td class="py-3 px-4 min-w-[170px]">
                                <select :name="`participants[${index}][city_destination]`" x-model="row.city_destination" class="w-full text-xs font-semibold rounded-xl border-gray-200 py-2 focus:border-sipega-orange focus:ring-sipega-orange">
                                    <option value="">-- Pilih Kab/Kota/Prov --</option>
                                    <option value="Provinsi Kalimantan Timur">Provinsi Kalimantan Timur</option>
                                    <option value="Kab. Paser">Kab. Paser</option>
                                    <option value="Kab. Kutai Kartanegara">Kab. Kutai Kartanegara</option>
                                    <option value="Kab. Berau">Kab. Berau</option>
                                    <option value="Kab. Kutai Barat">Kab. Kutai Barat</option>
                                    <option value="Kab. Kutai Timur">Kab. Kutai Timur</option>
                                    <option value="Kab. Penajam Paser Utara">Kab. Penajam Paser Utara</option>
                                    <option value="Kab. Mahakam Ulu">Kab. Mahakam Ulu</option>
                                    <option value="Kota Balikpapan">Kota Balikpapan</option>
                                    <option value="Kota Bontang">Kota Bontang</option>
                                    <option value="Kota Samarinda">Kota Samarinda</option>
                                    <template x-if="row.city_destination && !['Provinsi Kalimantan Timur','Kab. Paser','Kab. Kutai Kartanegara','Kab. Berau','Kab. Kutai Barat','Kab. Kutai Timur','Kab. Penajam Paser Utara','Kab. Mahakam Ulu','Kota Balikpapan','Kota Bontang','Kota Samarinda'].includes(row.city_destination)">
                                        <option :value="row.city_destination" x-text="row.city_destination" selected></option>
                                    </template>
                                </select>
                            </td>
                        </template>
                        <template x-if="selectedModel === 'model_4'">
                            <td class="py-3 px-4 min-w-[140px]">
                                <select :name="`participants[${index}][custom_role]`" x-model="row.custom_role" class="w-full text-xs font-semibold rounded-xl border-gray-200 py-2 focus:border-sipega-orange focus:ring-sipega-orange">
                                    <option value="Petugas">Petugas</option>
                                    <option value="Narasumber">Narasumber</option>
                                    <option value="Panitia">Panitia</option>
                                    <option value="Fasilitator">Fasilitator</option>
                                    <option value="Pendamping">Pendamping</option>
                                </select>
                            </td>
                        </template>
                        <template x-if="selectedModel === 'model_4'">
                            <td class="py-3 px-4 min-w-[220px]">
                                <div class="space-y-1.5">
                                    <template x-for="(vItem, vIdx) in (row.venues || [''])" :key="vIdx">
                                        <div class="flex items-center gap-1.5">
                                            <input type="text"
                                                   x-model="row.venues[vIdx]"
                                                   @input="syncRowVenue(index)"
                                                   placeholder="Contoh: SMPN 2 Tanah Grogot"
                                                   class="w-full text-xs rounded-xl border-gray-200 py-1.5 px-2.5 focus:border-sipega-orange focus:ring-sipega-orange">
                                            <template x-if="row.venues && row.venues.length > 1">
                                                <button type="button"
                                                        @click="removeVenue(index, vIdx)"
                                                        class="text-red-400 hover:text-red-600 hover:bg-red-50 rounded-lg p-1 transition"
                                                        title="Hapus tempat ini">
                                                    ✕
                                                </button>
                                            </template>
                                        </div>
                                    </template>
                                    <button type="button"
                                            @click="addVenue(index)"
                                            class="inline-flex items-center gap-1 text-[11px] font-black text-sipega-orange hover:text-orange-700 bg-orange-50 hover:bg-orange-100 border border-orange-200 rounded-xl px-2.5 py-1 transition mt-1 shadow-sm">
                                        <span>➕</span> Tambah Tempat
                                    </button>
                                    <input type="hidden" :name="`participants[${index}][venue]`" :value="row.venue">
                                </div>
                            </td>
                        </template>
                        <template x-if="selectedModel === 'model_4' && hasDifferentParticipantDates">
                            @include('admin.letters.partials.participant-date-cell')
                        </template>
                        <template x-if="selectedModel === 'model_4'">
                            <td class="py-3 px-4 min-w-[160px]">
                                <input type="text" :name="`participants[${index}][person_in_charge]`" x-model="row.person_in_charge" placeholder="Dr. Jarwoko, M.Pd." class="w-full text-xs rounded-xl border-gray-200 py-2">
                            </td>
                        </template>
                        <template x-if="selectedModel !== 'model_4' && hasDifferentParticipantDates">
                            @include('admin.letters.partials.participant-date-cell')
                        </template>

                        <!-- Kolom Keterangan -->
                        <template x-if="showKeterangan || selectedModel === 'model_5'">
                            <td class="py-3 px-4">
                                <input type="text" :name="`participants[${index}][keterangan]`" x-model="row.keterangan" placeholder="SPMI / LITNUM / MITRA..." class="w-full text-xs font-bold rounded-xl border-gray-200 py-2">
                            </td>
                        </template>

                        <!-- Hapus Baris -->
                        <td class="py-3 px-4 text-center">
                            <template x-if="participants.length > 1 && selectedModel !== 'model_1'">
                                <button type="button" @click="removeRow(index)" class="text-red-500 hover:text-red-700 font-bold p-1 rounded-lg hover:bg-red-50" title="Hapus Baris">
                                    ✕
                                </button>
                            </template>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</div>
