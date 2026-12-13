<td class="py-3 px-4 min-w-[340px]">
    <div class="space-y-2">
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="block text-[9px] font-black uppercase tracking-wider text-gray-500 mb-0.5">Tgl Mulai</label>
                <input type="date"
                       :name="`participants[${index}][date_start]`"
                       x-model="row.date_start"
                       @change="applyParticipantRange(index)"
                       class="w-full text-[11px] font-bold rounded-xl border-gray-200 py-1.5 px-2 focus:border-sipega-orange focus:ring-sipega-orange">
            </div>
            <div>
                <label class="block text-[9px] font-black uppercase tracking-wider text-gray-500 mb-0.5">Tgl Berakhir</label>
                <input type="date"
                       :name="`participants[${index}][date_end]`"
                       x-model="row.date_end"
                       :min="row.date_start || ''"
                       @change="applyParticipantRange(index)"
                       class="w-full text-[11px] font-bold rounded-xl border-gray-200 py-1.5 px-2 focus:border-sipega-orange focus:ring-sipega-orange">
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between mb-0.5">
                <label class="text-[9px] font-black uppercase tracking-wider text-sipega-navy">Tertulis di Surat Tugas</label>
                <button type="button"
                        x-show="row.date_start || row.date_end || row.execution_dates || (row.execution_dates_list && row.execution_dates_list.length > 0)"
                        @click="clearParticipantDates(index)"
                        class="text-[9px] font-black text-rose-600 hover:underline cursor-pointer">
                    Reset
                </button>
            </div>
            <input type="text"
                   :name="`participants[${index}][execution_dates]`"
                   x-model="row.execution_dates"
                   placeholder="Contoh: 20 s.d 23 Desember 2026"
                   class="w-full text-xs font-bold rounded-xl border-gray-200 bg-orange-50/40 text-sipega-navy py-1.5 px-2.5 focus:border-sipega-orange focus:ring-sipega-orange">
        </div>

        <template x-for="pd in (row.execution_dates_list || [])" :key="pd">
            <input type="hidden" :name="`participants[${index}][execution_dates_list][]`" :value="pd">
        </template>
    </div>
</td>
