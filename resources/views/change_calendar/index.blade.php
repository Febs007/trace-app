@extends('layouts.app')

@section('content')
    <div class="section">
        <div class="section-header">
            <h1>Penjadwalan Pemeliharaan (Change Calendar)</h1>
        </div>
        <div class="section-body">

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <div class="row">
                <div class="col-md-9">
                    <div class="card">
                        <div class="card-header">
                            <h4>Calendar</h4>
                        </div>
                        <div class="card-body">
                            <div class="fc-overflow">
                                <div id="myEvent"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">


                    <div class="card">
                        <div class="card-body">
                            <h5>Buat Jadwal RFC</h5>
                            <p class="text-muted small mb-2">Pilih RFC (status <code>approved_final</code>) lalu isi tanggal
                                dan simpan.</p>
                            <form id="scheduleForm" method="POST" action="#">
                                @csrf
                                <div class="form-group">
                                    <label for="rfc_select">RFC</label>
                                    <select id="rfc_select" name="change_management_id" class="form-control" required>
                                        <option value="">-- Pilih RFC --</option>
                                        @php
                                            $approvedRfcs = \App\Models\ChangeManagement::where(
                                                'status',
                                                'approved_final',
                                            )
                                                ->orderBy('id', 'desc')
                                                ->get();
                                        @endphp
                                        @foreach ($approvedRfcs as $ar)
                                            <option value="{{ $ar->id }}">{{ $ar->nomor_rfc }} -
                                                {{ Str::limit($ar->judul_perubahan, 60) }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="jadwal_mulai">Jadwal Mulai</label>
                                    <input type="datetime-local" id="jadwal_mulai" name="jadwal_mulai" class="form-control"
                                        required>
                                </div>

                                <div class="form-group">
                                    <label for="jadwal_selesai">Jadwal Selesai</label>
                                    <input type="datetime-local" id="jadwal_selesai" name="jadwal_selesai"
                                        class="form-control" required>
                                </div>

                                <div class="d-flex">
                                    <button type="submit" class="btn btn-primary flex-fill">Simpan & Jadwalkan</button>
                                </div>
                            </form>
                            <small class="form-text text-muted mt-2">Catatan: Penjadwalan akan memeriksa konflik kalender
                                dan memastikan satu jadwal per RFC.</small>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <h5>Daftar Kegiatan Hari Ini</h5>
                            <ul id="events-list" class="list-group">
                                <li class="list-group-item">Pilih tanggal di kalender untuk melihat kegiatan.</li>
                            </ul>
                        </div>
                    </div>

                    {{-- optional: keep compact form commented out for future use --}}
                </div>
            </div>

        </div>
    </div>
@endsection

@push('css')
    <link href="{{ asset('vendor/fullcalendar/fullcalendar.min.css') }}" rel="stylesheet" />
    <style>
        #myEvent {
            min-height: 600px;
        }

        /* Highlight selected day cell in month view */
        td.fc-day.fc-day-selected {
            background-color: #fff3d6 !important;
        }
    </style>
@endpush

@push('scripts')
    <script src="{{ asset('vendor/fullcalendar/fullcalendar.min.js') }}"></script>
    <script>
        $(function() {
            // set moment locale to Indonesian for client-side formatting
            if (typeof moment === 'function') {
                moment.locale('id');
            }

            // initialize FullCalendar v3
            $('#myEvent').fullCalendar({
                locale: 'id',
                header: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'month,agendaWeek,agendaDay'
                },
                // localize button labels to Indonesian
                buttonText: {
                    today: 'Hari Ini',
                    month: 'Bulan',
                    week: 'Minggu',
                    day: 'Hari'
                },
                // change the "+n more" link to Indonesian: "+n kegiatan"
                eventLimitText: function(n) {
                    return '+' + n + ' kegiatan';
                },
                editable: false,
                eventLimit: true,
                // do not display the event time inside month/day cells (avoids "12a" showing)
                displayEventTime: false,
                events: {
                    url: '{{ route('change_calendar.events') }}',
                    error: function() {
                        alert('Gagal memuat events dari server. Cek network/console.');
                    }
                },
                dayClick: function(date, jsEvent, view) {
                    // visual selection: remove previous and mark the clicked cell
                    try {
                        $('.fc-day.fc-day-selected').removeClass('fc-day-selected');
                        $(this).addClass('fc-day-selected');
                    } catch (e) {
                        // ignore if DOM structure differs
                    }
                    // use plain date-time strings without timezone to match server-side DB comparisons
                    var start = date.format('YYYY-MM-DD') + ' 00:00:00';
                    var end = date.format('YYYY-MM-DD') + ' 23:59:59';

                    fetch('{{ route('change_calendar.events') }}?start=' + encodeURIComponent(start) +
                            '&end=' + encodeURIComponent(end))
                        .then(function(r) {
                            return r.json();
                        })
                        .then(function(data) {
                            var list = $('#events-list').empty();
                            if (!data.length) {
                                list.append(
                                    '<li class="list-group-item">Tidak ada kegiatan pada tanggal ini.</li>'
                                );
                                return;
                            }
                            data.forEach(function(ev) {
                                var li = $('<li class="list-group-item"></li>');
                                var startText = ev.start_display || ev.start || '';
                                var endText = ev.end_display || ev.end || '';
                                var html = '<a href="' + ev.url + '">' + ev.title +
                                    '</a><br/><small>' + startText + (endText ? (' - ' +
                                        endText) : '') + '</small>';

                                // If current user is admin dinas and this event belongs to an RFC,
                                // provide a quick 'Jadwalkan' button that will call jadwalkan().
                                // The server will validate role/status. We expose current role and CSRF token below.
                                if (window.__currentUserRole === 'diskominfo' && ev
                                    .change_management_id) {
                                    html +=
                                        '<div class="mt-2"><button class="btn btn-sm btn-primary schedule-btn" data-id="' +
                                        ev.change_management_id +
                                        '">Jadwalkan pada tanggal ini</button></div>';
                                }

                                li.html(html);
                                list.append(li);
                            });
                            // attach click handlers for newly created schedule buttons
                            $('.schedule-btn').off('click').on('click', function() {
                                var id = $(this).data('id');
                                var start = date.format('YYYY-MM-DD') + ' 00:00:00';
                                var end = date.format('YYYY-MM-DD') + ' 23:59:59';
                                if (!confirm('Jadwalkan RFC #' + id + ' pada tanggal ' +
                                        date.format('YYYY-MM-DD') + '?')) return;
                                var url = '{{ url('/change-managements') }}/' + id +
                                    '/jadwalkan';
                                fetch(url, {
                                    method: 'POST',
                                    headers: {
                                        'X-CSRF-TOKEN': window.__csrfToken,
                                        'Accept': 'application/json',
                                        'Content-Type': 'application/json'
                                    },
                                    body: JSON.stringify({
                                        jadwal_mulai: start,
                                        jadwal_selesai: end
                                    })
                                }).then(function(res) {
                                    return res.json().then(function(body) {
                                        if (!res.ok) throw body;
                                        return body;
                                    });
                                }).then(function(body) {
                                    alert(body.pesan ||
                                        'Jadwal berhasil disimpan.');
                                    // reload to refresh calendar and side list
                                    window.location.reload();
                                }).catch(function(err) {
                                    var msg = (err && err.message) ? err.message : (
                                        err.pesan || 'Gagal menyimpan jadwal.');
                                    alert(msg);
                                });
                            });
                        }).catch(function() {
                            // fallback: try client-side events (if calendar already loaded events)
                            console.warn('Fetch failed; using clientEvents fallback');
                            var client = $('#myEvent');
                            var events = client.fullCalendar('clientEvents', function(ev) {
                                // ev.start may be a moment or string; normalize via moment()
                                var s = moment(ev.start);
                                var e = ev.end ? moment(ev.end) : s;
                                return s.isSame(date, 'day') || e.isSame(date, 'day') || (s
                                    .isBefore(date, 'day') && e.isAfter(date, 'day'));
                            });
                            var list = $('#events-list').empty();
                            if (!events.length) {
                                list.append(
                                    '<li class="list-group-item">Tidak ada kegiatan pada tanggal ini.</li>'
                                );
                                return;
                            }
                            events.forEach(function(ev) {
                                var li = $('<li class="list-group-item"></li>');
                                var url = ev.url || '{{ url('/') }}';
                                var title = ev.title || ('RFC #' + (ev
                                    .change_management_id || ''));
                                var startText = ev.start_display || (ev.start ? moment(ev
                                    .start).format('D MMMM YYYY') : '');
                                var endText = ev.end_display || (ev.end ? moment(ev.end)
                                    .format('D MMMM YYYY') : '');
                                li.html('<a href="' + url + '">' + title +
                                    '</a><br/><small>' + startText + (endText ? (' - ' +
                                        endText) : '') + '</small>');
                                list.append(li);
                            });
                        });
                }
            });
            // helper to fetch & render events for a given moment date
            function fetchEventsForDate(mdate) {
                var start = mdate.format('YYYY-MM-DD') + ' 00:00:00';
                var end = mdate.format('YYYY-MM-DD') + ' 23:59:59';
                fetch('{{ route('change_calendar.events') }}?start=' + encodeURIComponent(start) + '&end=' +
                        encodeURIComponent(end))
                    .then(function(r) {
                        return r.json();
                    })
                    .then(function(data) {
                        var list = $('#events-list').empty();
                        if (!data.length) {
                            list.append(
                                '<li class="list-group-item">Tidak ada kegiatan pada tanggal ini.</li>');
                            return;
                        }
                        data.forEach(function(ev) {
                            var li = $('<li class="list-group-item"></li>');
                            var startText = ev.start_display || ev.start || '';
                            var endText = ev.end_display || ev.end || '';
                            li.html('<a href="' + ev.url + '">' + ev.title + '</a><br/><small>' +
                                startText + (endText ? (' - ' + endText) : '') + '</small>');
                            list.append(li);
                        });
                    }).catch(function() {
                        // ignore - fallback will be available when clicking
                        console.warn('Fetch failed for initial events; sidebar will populate on click.');
                    });
            }

            // populate sidebar for today on initial load
            fetchEventsForDate(moment());

            // Schedule form posts directly to {{ route('change_calendar.store') }} using
            // field `change_management_id`. No client-side action switching required.
            var scheduleForm = document.getElementById('scheduleForm');
            var rfcSelect = document.getElementById('rfc_select');
            var jadwalMulai = document.getElementById('jadwal_mulai');
            var jadwalSelesai = document.getElementById('jadwal_selesai');

            // When user clicks a day, prefill the datetime inputs
            // keep the earlier dayClick handler behavior — add prefill
            var originalDayClick = null;
            try {
                // fullCalendar v3 stores options; we can't grab the original easily here,
                // but we already call fetchEventsForDate inside dayClick. We'll also set
                // a delegated click handler on calendar cells to prefill form.
                $(document).on('click', 'td.fc-day', function(ev) {
                    var date = $(this).data('date');
                    if (!date) return;
                    // set default times: 09:00 - 17:00
                    var start = date + 'T09:00';
                    var end = date + 'T17:00';
                    if (jadwalMulai) jadwalMulai.value = start;
                    if (jadwalSelesai) jadwalSelesai.value = end;
                });
            } catch (e) {
                // ignore
            }

            // Ensure the schedule form submits to the ChangeManagementController@jadwalkan
            // endpoint which requires the RFC id in the URL: /change-managements/{id}/jadwalkan
            if (scheduleForm) {
                scheduleForm.addEventListener('submit', function(e) {
                    var selected = rfcSelect ? rfcSelect.value : null;
                    if (!selected) {
                        e.preventDefault();
                        alert('Pilih RFC terlebih dahulu.');
                        return false;
                    }

                    // build the jadwalkan URL using the selected RFC id
                    // use a base URL rendered by blade to avoid hardcoding host
                    var base = '{{ url('/change-managements') }}';
                    this.action = base + '/' + encodeURIComponent(selected) + '/jadwalkan';
                    // Let the form submit normally to that action (POST)
                });
            }

            // highlight today's cell in month view (if present)
            try {
                var todayDate = moment().format('YYYY-MM-DD');
                $('td.fc-day[data-date="' + todayDate + '"]').addClass('fc-day-selected');
            } catch (e) {
                // ignore
            }
        });
    </script>
@endpush

@push('scripts')
    <script>
        // expose current user role and csrf token for the calendar handlers
        window.__currentUserRole = {!! json_encode(Auth::user()->role ?? '') !!};
        window.__csrfToken = {!! json_encode(csrf_token()) !!};
    </script>
@endpush
