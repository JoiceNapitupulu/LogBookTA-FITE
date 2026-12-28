@php
  $calEvents = array_values($calendarEvents ?? []);
  $calUnscheduled = (int) ($unscheduledCount ?? 0);
  $calTitle = $calendarTitle ?? 'Kalender Seminar & Sidang TA';
  $calToday = now()->format('Y-m-d');
  $calScriptId = 'exam-cal-data-' . uniqid();
@endphp

@once
  <script>
    window.ujianExamCalendar = function (scriptId, todayStr, defaultYear, defaultMonth) {
      let parsedEvents = [];
      try {
        const el = document.getElementById(scriptId);
        parsedEvents = el ? JSON.parse(el.textContent || '[]') : [];
      } catch (err) {
        parsedEvents = [];
      }

      return {
        events: Array.isArray(parsedEvents) ? parsedEvents : [],
        todayStr: todayStr,
        activeYear: Number(defaultYear),
        activeMonth: Number(defaultMonth),
        filterStage: 'all',
        onlyScheduledDays: false,
        filterOpen: false,
        detailEvent: null,
        monthNames: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
        stageOptions: [
          { value: 'seminar_proposal', label: 'Sempro', color: '#8ba8f5' },
          { value: 'seminar_ta_1', label: 'TA 1', color: '#eab84c' },
          { value: 'seminar_hasil', label: 'Semhas', color: '#e58875' },
          { value: 'seminar_skripsi', label: 'Sidang Akhir', color: '#58c492' }
        ],
        init() {
          if (this.events.length === 0) return;
          const upcoming = this.events.find(e => e.date >= this.todayStr);
          const target = upcoming || this.events[this.events.length - 1];
          if (target) {
            this.activeYear = Number(target.year);
            this.activeMonth = Number(target.month);
          }
        },
        get activeFilterCount() {
          let count = 0;
          if (this.filterStage !== 'all') count++;
          if (this.onlyScheduledDays) count++;
          return count;
        },
        get filteredEvents() {
          return this.events.filter(e => {
            if (this.filterStage !== 'all' && e.jenis_ujian !== this.filterStage) return false;
            return true;
          });
        },
        monthHasEvents(monthNum) {
          return this.filteredEvents.some(e => Number(e.year) === Number(this.activeYear) && Number(e.month) === Number(monthNum));
        },
        get dayRows() {
          const daysInMonth = new Date(this.activeYear, this.activeMonth, 0).getDate();
          const rows = [];
          for (let d = 1; d <= daysInMonth; d++) {
            const mm = String(this.activeMonth).padStart(2, '0');
            const dd = String(d).padStart(2, '0');
            const dateStr = `${this.activeYear}-${mm}-${dd}`;
            const dayEvents = this.filteredEvents.filter(e => e.date === dateStr);
            if (this.onlyScheduledDays && dayEvents.length === 0) continue;
            const jsDay = new Date(this.activeYear, this.activeMonth - 1, d).getDay();
            rows.push({
              day: d,
              dateStr: dateStr,
              isToday: dateStr === this.todayStr,
              isWeekend: jsDay === 0 || jsDay === 6,
              events: dayEvents
            });
          }
          return rows;
        },
        get monthEventCount() {
          return this.filteredEvents.filter(e => Number(e.year) === Number(this.activeYear) && Number(e.month) === Number(this.activeMonth)).length;
        },
        toggleStageFilter(val) {
          this.filterStage = (this.filterStage === val) ? 'all' : val;
        },
        shiftYear(delta) {
          this.activeYear = Number(this.activeYear) + delta;
        },
        statusIcon(status) {
          if (status === 'lulus' || status === 'terjadwal') return 'bi-check-circle-fill text-success';
          if (status === 'revisi') return 'bi-exclamation-circle-fill text-warning';
          if (status === 'tidak_lulus') return 'bi-x-circle-fill text-danger';
          return 'bi-clock-fill text-secondary';
        },
        stageIcon(theme) {
          if (theme === 'blue') return 'bi-file-earmark-text';
          if (theme === 'amber') return 'bi-easel2';
          if (theme === 'coral') return 'bi-clipboard-data';
          return 'bi-mortarboard';
        },
        formatDateIndo(dateStr) {
          if (!dateStr) return '-';
          const parts = dateStr.split('-');
          const idx = Math.max(0, Math.min(11, Number(parts[1]) - 1));
          return `${Number(parts[2])} ${this.monthNames[idx]} ${parts[0]}`;
        },
        triggerParentAction(ev) {
          this.detailEvent = null;
          this.$dispatch('ujian-calendar-action', ev);
        }
      };
    };
  </script>
@endonce

<script type="application/json" id="{{ $calScriptId }}">@json($calEvents)</script>

<div class="exam-cal-shell"
     x-data="window.ujianExamCalendar('{{ $calScriptId }}', '{{ $calToday }}', {{ (int) now()->year }}, {{ (int) now()->month }})">

  <!-- Header Kalender + Year Switcher + Filter Popover -->
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 px-md-4 pt-3 pb-2">
    <div class="d-flex flex-wrap align-items-center gap-2.5">
      <h3 class="h6 fw-bold text-dark mb-0">{{ $calTitle }}</h3>
      <span class="badge bg-light text-secondary border fw-normal" x-text="`${monthEventCount} jadwal bulan ini`"></span>
      @if ($calUnscheduled > 0)
        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-normal">
          <i class="bi bi-calendar-x me-1"></i>{{ $calUnscheduled }} belum dijadwalkan (lihat mode Tabel)
        </span>
      @endif
    </div>

    <div class="d-flex align-items-center gap-2 position-relative">
      <div class="d-inline-flex align-items-center border rounded-pill bg-white px-1" style="height: 34px;">
        <button type="button" @click="shiftYear(-1)" class="btn btn-sm border-0 px-2 py-0 text-secondary" title="Tahun sebelumnya">
          <i class="bi bi-chevron-left"></i>
        </button>
        <span class="fw-semibold text-dark px-1" style="font-size: 0.8rem;" x-text="activeYear"></span>
        <button type="button" @click="shiftYear(1)" class="btn btn-sm border-0 px-2 py-0 text-secondary" title="Tahun berikutnya">
          <i class="bi bi-chevron-right"></i>
        </button>
      </div>

      <button type="button"
              @click="filterOpen = !filterOpen"
              class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1.5 rounded-pill px-3"
              style="height: 34px;">
        <i class="bi bi-sliders2"></i>
        <span>Filter</span>
        <span x-show="activeFilterCount > 0"
              x-cloak
              class="badge rounded-pill bg-dark text-white ms-0.5"
              style="font-size: 0.65rem; min-width: 18px;"
              x-text="activeFilterCount"></span>
      </button>

      <div x-show="filterOpen"
           x-cloak
           @click.away="filterOpen = false"
           class="position-absolute end-0 top-100 mt-2 bg-white border rounded-3 shadow-sm p-3"
           style="width: 260px; z-index: 40;">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="fw-bold text-dark small">Filter Kalender</span>
          <button type="button"
                  class="btn btn-link btn-sm p-0 text-decoration-none text-secondary"
                  @click="filterStage = 'all'; onlyScheduledDays = false;">Reset</button>
        </div>
        <div class="mb-2.5">
          <label class="form-label small fw-semibold text-secondary mb-1">Tahap Ujian</label>
          <select x-model="filterStage" class="form-select form-select-sm">
            <option value="all">Semua Tahap</option>
            <option value="seminar_proposal">Seminar Proposal</option>
            <option value="seminar_ta_1">Seminar TA 1</option>
            <option value="seminar_hasil">Seminar Hasil</option>
            <option value="seminar_skripsi">Sidang Akhir</option>
          </select>
        </div>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" id="calOnlyScheduled-{{ md5($calTitle) }}" x-model="onlyScheduledDays">
          <label class="form-check-label small text-secondary" for="calOnlyScheduled-{{ md5($calTitle) }}">
            Hanya tampilkan hari ada jadwal
          </label>
        </div>
      </div>
    </div>
  </div>

  <!-- Legend Tahap (Quick Filter) -->
  <div class="d-flex flex-wrap align-items-center gap-2 px-3 px-md-4 pb-2">
    <template x-for="st in stageOptions" :key="st.value">
      <button type="button"
              @click="toggleStageFilter(st.value)"
              class="btn btn-sm rounded-pill d-inline-flex align-items-center gap-1.5 border py-0 px-2.5"
              :class="filterStage === st.value ? 'border-dark bg-dark text-white' : 'border-light-subtle bg-light text-secondary'"
              style="height: 26px; font-size: 0.72rem;">
        <span class="rounded-circle d-inline-block" :style="`width: 8px; height: 8px; background: ${st.color};`"></span>
        <span x-text="st.label"></span>
      </button>
    </template>
  </div>

  <!-- Strip Pill Bulan Horizontal -->
  <div class="exam-cal-month-strip px-3 px-md-4 py-2 border-top border-bottom">
    <template x-for="(label, idx) in monthNames" :key="label">
      <button type="button"
              class="exam-cal-month-pill"
              :class="{
                'is-active': Number(activeMonth) === (idx + 1),
                'has-events': monthHasEvents(idx + 1)
              }"
              @click="activeMonth = idx + 1">
        <span x-text="label"></span>
        <span class="exam-cal-month-dot" x-show="monthHasEvents(idx + 1)"></span>
      </button>
    </template>
  </div>

  <!-- Agenda Harian Vertikal -->
  <div class="exam-cal-agenda">
    <template x-if="dayRows.length === 0">
      <div class="py-5 text-center text-secondary small">
        <i class="bi bi-calendar3 fs-3 d-block mb-2 text-secondary opacity-50"></i>
        Tidak ada jadwal seminar pada bulan dan filter yang dipilih.
      </div>
    </template>

    <template x-for="row in dayRows" :key="row.dateStr">
      <div class="exam-cal-day-row" :class="{ 'is-empty': row.events.length === 0 }">
        <div class="exam-cal-day-col">
          <span class="exam-cal-day-num" :class="{ 'is-today': row.isToday }" x-text="row.day"></span>
        </div>

        <div class="exam-cal-day-content">
          <template x-if="row.events.length === 0">
            <span class="exam-cal-empty-text" x-text="row.isWeekend ? 'Akhir pekan' : 'Tidak ada jadwal.'"></span>
          </template>

          <template x-if="row.events.length > 0">
            <div class="d-flex flex-wrap gap-2.5">
              <template x-for="ev in row.events" :key="ev.id">
                <div class="exam-cal-card"
                     :class="`exam-cal-card--${ev.theme}`"
                     role="button"
                     @click="detailEvent = ev">
                  <!-- Baris 1: Kode Ruangan + Nama Ruang & Jam -->
                  <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="exam-cal-room-badge" x-text="ev.ruang_kode"></span>
                    <div class="min-w-0 lh-sm">
                      <div class="fw-semibold text-dark text-truncate" style="font-size: 0.78rem;" x-text="ev.ruang_nama"></div>
                      <div class="text-secondary" style="font-size: 0.7rem;" x-text="ev.jam"></div>
                    </div>
                  </div>

                  <!-- Baris 2: Kartu Putih Jenis Ujian & Kelompok -->
                  <div class="exam-cal-inner d-flex align-items-center gap-2 mb-2">
                    <span class="exam-cal-stage-icon" :class="`exam-cal-stage-icon--${ev.theme}`">
                      <i class="bi" :class="stageIcon(ev.theme)"></i>
                    </span>
                    <div class="min-w-0 lh-sm">
                      <div class="fw-bold text-dark text-truncate" style="font-size: 0.78rem;" x-text="ev.jenis_label"></div>
                      <div class="text-secondary text-truncate" style="font-size: 0.7rem;" x-text="`${ev.mahasiswa_nama} · ${ev.prodi}`"></div>
                    </div>
                  </div>

                  <!-- Baris 3: Pill Status + Jumlah Anggota + Optional Cetak H-2 + Tombol Detail -->
                  <div class="d-flex align-items-center justify-content-between gap-1.5">
                    <div class="d-flex flex-wrap align-items-center gap-1 min-w-0">
                      <span class="exam-cal-pill d-inline-flex align-items-center gap-1">
                        <i class="bi" :class="statusIcon(ev.status_ujian)"></i>
                        <span x-text="ev.status_label"></span>
                      </span>
                      <span class="exam-cal-pill d-inline-flex align-items-center gap-1">
                        <i class="bi bi-people text-secondary"></i>
                        <span x-text="ev.anggota_count"></span>
                      </span>
                      <span x-show="ev.cetak_h2_status === 'diminta'"
                            x-cloak
                            class="exam-cal-pill text-warning-emphasis">
                        H-2
                      </span>
                    </div>

                    <button type="button"
                            class="exam-cal-more-btn"
                            title="Detail jadwal"
                            @click.stop="detailEvent = ev">
                      <i class="bi bi-three-dots"></i>
                    </button>
                  </div>
                </div>
              </template>
            </div>
          </template>
        </div>
      </div>
    </template>
  </div>

  <!-- Modal Detail Jadwal Seminar -->
  <div x-show="detailEvent !== null" x-cloak class="modal-backdrop-custom">
    <div class="modal-dialog modal-dialog-centered w-100 mx-3" style="max-width: 520px;" @click.away="detailEvent = null">
      <div class="modal-content bg-white shadow-lg border-0 rounded-3">
        <template x-if="detailEvent">
          <div>
            <div class="modal-header border-bottom py-3 px-4">
              <div>
                <h5 class="modal-title fs-6 fw-bold text-dark mb-0" x-text="detailEvent.jenis_label"></h5>
                <p class="text-secondary small mb-0" x-text="`${formatDateIndo(detailEvent.date)} · ${detailEvent.jam}`"></p>
              </div>
              <button type="button" class="btn-close" @click="detailEvent = null"></button>
            </div>

            <div class="modal-body p-4 d-flex flex-column gap-3" style="font-size: 0.83rem;">
              <div>
                <div class="small text-secondary mb-0.5">Judul Tugas Akhir</div>
                <div class="fw-semibold text-dark lh-sm" x-text="detailEvent.judul"></div>
              </div>

              <div class="row g-2">
                <div class="col-12 col-sm-6">
                  <div class="small text-secondary mb-0.5">Ruangan / Lokasi</div>
                  <div class="fw-medium text-dark" x-text="detailEvent.ruang_nama"></div>
                  <template x-if="detailEvent.link_zoom">
                    <a :href="detailEvent.link_zoom" target="_blank" rel="noopener noreferrer" class="small text-primary text-decoration-none">
                      <i class="bi bi-camera-video me-1"></i>Buka Zoom
                    </a>
                  </template>
                </div>
                <div class="col-12 col-sm-6">
                  <div class="small text-secondary mb-0.5">Status &amp; Nilai</div>
                  <div class="d-flex flex-wrap align-items-center gap-1.5">
                    <span class="badge bg-light text-dark border" x-text="detailEvent.status_label"></span>
                    <template x-if="detailEvent.nilai_text">
                      <span class="badge bg-dark text-white" x-text="`Nilai: ${detailEvent.nilai_text}`"></span>
                    </template>
                    <template x-if="detailEvent.is_hasil_terkunci">
                      <span class="badge bg-light text-secondary border"><i class="bi bi-lock-fill me-1"></i>Terkunci</span>
                    </template>
                  </div>
                </div>
              </div>

              <div>
                <div class="small text-secondary mb-1">Anggota Kelompok</div>
                <div class="d-flex flex-wrap gap-1">
                  <template x-for="m in detailEvent.anggota_list" :key="m">
                    <span class="badge bg-light text-dark border fw-normal" x-text="m"></span>
                  </template>
                </div>
              </div>

              <div class="row g-2">
                <div class="col-12 col-sm-6">
                  <div class="small text-secondary mb-0.5">Dosen Pembimbing</div>
                  <template x-for="p in detailEvent.pembimbing" :key="p">
                    <div class="text-dark small" x-text="p"></div>
                  </template>
                  <template x-if="detailEvent.pembimbing.length === 0">
                    <div class="text-secondary small">-</div>
                  </template>
                </div>
                <div class="col-12 col-sm-6">
                  <div class="small text-secondary mb-0.5">Dewan Penguji</div>
                  <template x-for="pg in detailEvent.penguji" :key="pg">
                    <div class="text-dark small" x-text="pg"></div>
                  </template>
                  <template x-if="detailEvent.penguji.length === 0">
                    <div class="text-secondary small">Belum ditetapkan</div>
                  </template>
                </div>
              </div>
            </div>

            <div class="modal-footer border-top py-2.5 px-4 d-flex justify-content-end gap-2">
              <button type="button" class="btn btn-outline-secondary btn-sm" style="height: 34px;" @click="detailEvent = null">Tutup</button>
              <template x-if="detailEvent.action && detailEvent.action.type !== 'none'">
                <button type="button"
                        class="btn btn-dark btn-sm"
                        style="height: 34px;"
                        @click="triggerParentAction(detailEvent)"
                        x-text="detailEvent.action.label"></button>
              </template>
            </div>
          </div>
        </template>
      </div>
    </div>
  </div>

</div>
