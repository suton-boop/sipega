                hasSelectedConflict() {
                    return this.participants.some(p => (p.type || 'internal') !== 'external' && p.user_id && this.busyUsers[p.user_id]);
                },

                addRow(type = 'internal') {
                    this.participants.push({
                        type: type,
                        user_id: '',
                        external_partner_id: '',
                        external_name: '',
                        external_institution: type === 'external' ? 'APTP Provinsi Kalimantan Timur' : '',
                        save_to_partners: true,
                        nip: '',
                        golongan: '',
                        position: '',
                        custom_role: 'Petugas',
                        keterangan: '',
                        city_destination: '',
                        venue: '',
                        venues: [''],
                        execution_dates: '',
                        execution_dates_list: [],
                        date_start: '',
                        date_end: '',
                        new_date: '',
                        person_in_charge: 'Dr. Jarwoko, M.Pd.'
                    });
                },

                switchRowType(idx, newType) {
                    const row = this.participants[idx];
                    if (!row || row.type === newType) return;
                    row.type = newType;
                    if (newType === 'external') {
                        row.user_id = '';
                        if (!row.external_institution) {
                            row.external_institution = 'APTP Provinsi Kalimantan Timur';
                        }
                        if (row.save_to_partners === undefined) {
                            row.save_to_partners = true;
                        }
                    } else {
                        row.external_partner_id = '';
                        row.external_name = '';
                        row.external_institution = '';
                    }
                    row.nip = '';
                    row.golongan = '';
                    row.position = '';
                },

                onPartnerSelect(idx) {
                    const row = this.participants[idx];
                    const pid = row.external_partner_id;
                    if (!pid) {
                        return;
                    }
                    const partner = allPartnersData.find(pt => pt.id == pid);
                    if (partner) {
                        row.external_name = partner.name || '';
                        row.external_institution = partner.institution || '';
                        row.nip = partner.nip || '';
                        row.golongan = partner.golongan || '';
                        row.position = partner.position || '';
                    }
                },