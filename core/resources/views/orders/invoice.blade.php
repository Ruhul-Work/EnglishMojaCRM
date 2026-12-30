@extends('layouts.app')
@section('title', 'ইনভয়েস ' . $o->order_no)
@php
    $p = $o->partner;
    $paid = $o->paidAmount();
    $czQty = $o->courtesyCopies();
    $mail =
        'mailto:' .
        rawurlencode((string) $p->email) .
        '?subject=' .
        rawurlencode('English Moja ইনভয়েস ' . $o->order_no) .
        '&body=' .
        rawurlencode(
            "প্রিয় {$p->name},\n\nআপনার অর্ডার {$o->order_no} এর মোট পরিশোধযোগ্য " .
                number_format((float) $o->total) .
                " টাকা।\n\nধন্যবাদ,\nEnglish Moja",
        );
@endphp
@section('content')
    <a class="back-link" href="{{ route('orders.show', $o) }}">
        {!! icon('prev') !!}{{ $o->order_no }}</a>
    <x-page-head title="ইনভয়েস" :sub="$o->order_no . ' · ' . $p->name">
        <a class="btn btn-line" href="{{ $mail }}">{!! icon('mail') !!}ইমেইল</a>
        <button type="button" class="btn btn-line" data-inv-share hidden>{!! icon('chat') !!}শেয়ার</button>
        <button type="button" class="btn btn-line" data-print>{!! icon('printer') !!}প্রিন্ট</button>
        <button type="button" class="btn btn-line" data-inv-png>{!! icon('image') !!}ছবি (PNG)</button>
        <button type="button" class="btn btn-dark" data-inv-pdf>{!! icon('download') !!}PDF ডাউনলোড</button>
    </x-page-head>

    <div class="inv-page">
        <div class="invoice" id="invoiceBox" data-no="{{ $o->order_no }}" data-who="{{ $p->name }}">
            <div class="inv-top">
                <div class="inv-brand">
                    <div><img class="inv-logo" src="{{ asset('images/logo.png') }}" alt="English Moja" width="377"
                            height="86">
                        <div class="muted" style="font-size:12.5px">englishmoja.com · বই অর্ডার ইনভয়েস</div>
                    </div>
                </div>
                <div style="text-align:right">
                    <div class="muted" style="font-size:12.5px">ইনভয়েস নম্বর</div><b class="en"
                        style="font-size:18px">{{ $o->order_no }}</b>
                    <div class="muted" style="font-size:12.5px">{{ bdate($o->created_at) }}</div>
                    @if ($o->revision)
                        <div style="font-size:12px;color:#C8661F;font-weight:600">সংশোধিত ({{ bn($o->revision) }}) ·
                            {{ bdate($o->revisions->last()?->created_at) }}</div>
                        @endif @if ($o->parent)
                            <div class="muted" style="font-size:12px">{{ $o->parent->order_no }}-এর সাথে অতিরিক্ত</div>
                        @endif
                </div>
            </div>
            <div class="inv-grid">
                {{-- <div>
                    <h4>প্রেরক</h4><b>English Moja</b>
                    <div>REW Publications</div>
                    <div class="en">01737875218</div>
                    <div>130, EM Villa Raninagar, Rajshahi-6100</div>
                    <div class="en">englishmoja.com</div>
                </div> --}}
                <div>
                    <h4>বিল প্রাপক</h4><b>{{ $p->name }}</b>
                    <div>{{ $p->institution }}</div>
                    <div class="en">{{ $o->phone ?: $p->phone }}</div>
                    <div>{{ $o->address }}</div>
                    <div>{{ geo_line($o, true) }}</div>
                </div>
                <div style="text-align:right">
                    <h4>পেমেন্ট ও ডেলিভারি</h4>
                    <div>{{ label('payment', $o->payment_method) }}</div>
                    <div>{{ label('delivery', $o->delivery_type) }}</div>
                    <div>অবস্থা: {{ label('order', $o->status) }}</div>
                </div>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>বই</th>
                        <th class="r">দর</th>
                        <th class="r">কেনা কপি</th>
                        <th class="r">সৌজন্য</th>
                        <th class="r">মোট</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($o->items as $i)
                        <tr>
                            <td>{{ $i->book->title ?? '?' }}</td>
                            <td class="r">{{ money($i->unit_price) }}</td>
                            <td class="r">{{ bn($i->qty) }}</td>
                            <td class="r">{{ bn($i->courtesy_qty) }}</td>
                            <td class="r">{{ money($i->line_total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="inv-sum">
                <div><span>বইয়ের মোট দাম</span><span>{{ money($o->subtotal) }}</span></div>
                @if ($czQty)
                    <div><span>সৌজন্য কপি ({{ bn($czQty) }}টি)</span><span>বিনামূল্যে</span></div>
                @endif
                @if ((float) $o->extra_discount)
                    <div><span>অতিরিক্ত ছাড়</span><span>− {{ money($o->extra_discount) }}</span></div>
                @endif
                <div class="tot"><span>পরিশোধযোগ্য</span><span>{{ money($o->total) }}</span></div>
                @if ($paid)
                    <div><span>পরিশোধিত</span><span>{{ money($paid) }}</span></div>
                    <div style="font-weight:600"><span>বকেয়া</span><span>{{ money($o->dueAmount()) }}</span></div>
                @endif
            </div>
            @if ($o->note)
                <p style="margin-top:14px;font-size:13px"><b>নোট:</b> {{ $o->note }}</p>
            @endif
            <div class="inv-foot">English Moja-এর সাথে থাকার জন্য ধন্যবাদ। প্রশ্ন থাকলে যোগাযোগ করুন।</div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js" defer></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js" defer></script>
    <script>
        (() => {
            const no = document.getElementById('invoiceBox').dataset.no,
                who = document.getElementById('invoiceBox').dataset.who;
            const box = () => document.getElementById('invoiceBox');
            // Print only the invoice: copy it into a top-level #printArea (the print CSS hides everything else).
            const print = () => {
                let a = document.getElementById('printArea');
                if (!a) {
                    a = document.createElement('div');
                    a.id = 'printArea';
                    document.body.appendChild(a);
                }
                a.innerHTML = box().outerHTML.replace('id="invoiceBox"', '');
                window.print();
            };
            // Render off-screen at A4 width (794px) so the file looks the same on phone and desktop.
            const canvas = async () => {
                if (typeof html2canvas === 'undefined') throw new Error('html2canvas');
                const stage = document.createElement('div');
                stage.style.cssText =
                    'position:fixed;left:-12000px;top:0;width:794px;background:#fff;z-index:-1';
                const copy = box().cloneNode(true);
                copy.removeAttribute('id');
                copy.classList.add('export');
                stage.appendChild(copy);
                document.body.appendChild(stage);
                try {
                    if (document.fonts && document.fonts.ready) await document.fonts.ready;
                    return await html2canvas(copy, {
                        scale: 2,
                        backgroundColor: '#ffffff',
                        useCORS: true,
                        logging: false
                    });
                } finally {
                    stage.remove();
                }
            };
            const busy = (btn, on, label) => {
                if (on) {
                    btn.dataset.html = btn.innerHTML;
                    btn.disabled = true;
                    btn.textContent = label;
                } else {
                    btn.disabled = false;
                    btn.innerHTML = btn.dataset.html;
                }
            };
            const save = (url, name) => {
                const a = document.createElement('a');
                a.href = url;
                a.download = name;
                document.body.appendChild(a);
                a.click();
                a.remove();
            };
            const png = async (btn) => {
                busy(btn, true, 'ছবি তৈরি হচ্ছে…');
                try {
                    save((await canvas()).toDataURL('image/png'), `invoice-${no}.png`);
                    toast('ইনভয়েসের ছবি ডাউনলোড হচ্ছে');
                } catch (e) {
                    toast('ছবি তৈরি করা যায়নি — ইন্টারনেট সংযোগ দেখে আবার চেষ্টা করুন', true);
                } finally {
                    busy(btn, false);
                }
            };
            const pdf = async (btn) => {
                if (!window.jspdf || !window.jspdf.jsPDF) {
                    toast('PDF লাইব্রেরি লোড হয়নি — ইন্টারনেট দেখে পেজ রিলোড করুন, অথবা “প্রিন্ট” থেকে PDF হিসেবে সেভ করুন',
                        true);
                    return;
                }
                busy(btn, true, 'PDF তৈরি হচ্ছে…');
                try {
                    const c = await canvas();
                    const doc = new window.jspdf.jsPDF({
                        unit: 'mm',
                        format: 'a4',
                        orientation: 'portrait'
                    });
                    const M = 10,
                        W = 210 - 2 * M,
                        H = 297 - 2 * M,
                        pagePx = Math.floor(H * c.width / W);
                    for (let y = 0, pg = 0; y < c.height; y += pagePx, pg++) {
                        const h = Math.min(pagePx, c.height - y),
                            part = document.createElement('canvas');
                        part.width = c.width;
                        part.height = h;
                        const ctx = part.getContext('2d');
                        ctx.fillStyle = '#fff';
                        ctx.fillRect(0, 0, c.width, h);
                        ctx.drawImage(c, 0, y, c.width, h, 0, 0, c.width, h);
                        if (pg) doc.addPage();
                        doc.addImage(part.toDataURL('image/jpeg', 0.95), 'JPEG', M, M, W, h * W / c.width);
                    }
                    doc.setProperties({
                        title: `English Moja Invoice ${no}`
                    });
                    doc.save(`invoice-${no}.pdf`);
                    toast('PDF ডাউনলোড হচ্ছে');
                } catch (e) {
                    toast('PDF তৈরি করা যায়নি — “প্রিন্ট” থেকে PDF হিসেবে সেভ করতে পারেন', true);
                } finally {
                    busy(btn, false);
                }
            };
            const canShare = () => {
                try {
                    return !!(navigator.canShare && navigator.canShare({
                        files: [new File([''], 'x.png', {
                            type: 'image/png'
                        })]
                    }));
                } catch (e) {
                    return false;
                }
            };
            const share = async (btn) => {
                busy(btn, true, 'তৈরি হচ্ছে…');
                try {
                    const c = await canvas();
                    const blob = await new Promise(r => c.toBlob(r, 'image/png'));
                    await navigator.share({
                        files: [new File([blob], `invoice-${no}.png`, {
                            type: 'image/png'
                        })],
                        title: `English Moja ইনভয়েস ${no}`,
                        text: `${who} — ইনভয়েস ${no}`
                    });
                } catch (e) {
                    if (!e || e.name !== 'AbortError') toast('শেয়ার করা যায়নি — ছবি ডাউনলোড করে পাঠান', true);
                } finally {
                    busy(btn, false);
                }
            };
            const sh = document.querySelector('[data-inv-share]');
            if (canShare()) {
                sh.hidden = false;
                sh.addEventListener('click', () => share(sh));
            }
            document.querySelector('[data-print]').addEventListener('click', print);
            document.querySelector('[data-inv-png]').addEventListener('click', e => png(e.currentTarget));
            document.querySelector('[data-inv-pdf]').addEventListener('click', e => pdf(e.currentTarget));
            if (new URLSearchParams(location.search).get('print') === '1') setTimeout(print, 400);
        })();
    </script>
@endpush
