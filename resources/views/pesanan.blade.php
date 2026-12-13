@extends('layouts.app')

@section('title', 'Semua Pesanan')

@section('content')
<style>
    /* ===== Halaman Semua Pesanan (kelas diawali "ord-") ===== */
    .ord-head{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;margin:10px 0 22px}
    .ord-head small{display:block;font-size:9px;font-weight:700;letter-spacing:.06em;color:#cd7f3a;margin-bottom:6px}
    .ord-head h1{font-family:'Lora',Georgia,serif;font-size:32px;font-weight:500;line-height:1.1}
    .ord-head p{margin-top:6px;font-size:11.5px;color:#8a7f74}
    .ord-pills{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:20px}
    .ord-pill{display:inline-flex;align-items:center;gap:7px;padding:7px 15px;border:1px solid #eae2d3;border-radius:99px;background:#fff;font:500 11px 'Plus Jakarta Sans',sans-serif;color:#3b2620;cursor:pointer}
    .ord-pill i{font-style:normal;font-size:9px;padding:1px 7px;border-radius:99px;background:#f4ede2}
    .ord-pill.on{background:#3b2620;border-color:#3b2620;color:#fff}
    .ord-pill.on i{background:rgba(255,255,255,.2)}
    .ord-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;align-items:start}
    .ord-card{padding:18px;border:1px solid #eae2d3;border-radius:14px;background:#fff}
    .ord-card[hidden]{display:none}
    .ord-top{display:flex;justify-content:space-between;gap:10px;margin-bottom:12px}
    .ord-top strong{display:block;font-size:13px}
    .ord-top small{display:block;margin-top:3px;font-size:9.5px;color:#8a7f74}
    .ord-st{align-self:flex-start;padding:4px 11px;border-radius:99px;font-size:9.5px;font-weight:700}
    .ord-st.proc{background:#fbe9d6;color:#b0602a}.ord-st.done{background:#dff0e3;color:#2f7d4f}.ord-st.cancel{background:#fde2e2;color:#b03a3a}
    .ord-item{display:grid;grid-template-columns:40px minmax(0,1fr) auto;gap:12px;align-items:center;padding:8px 0}
    .ord-th{position:relative;display:grid;place-items:center;width:40px;height:40px;border-radius:8px;background:#f4ede2;color:#cd7f3a;font-size:16px;overflow:hidden}
    .ord-th img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
    .ord-item b{display:block;font-size:12px}
    .ord-item small{font-size:10px;color:#8a7f74}
    .ord-item span{font-size:12px;font-weight:700}
    .ord-total{display:flex;justify-content:space-between;align-items:center;margin:8px 0 14px;padding-top:12px;border-top:1px solid #eae2d3;font-size:11px;color:#8a7f74}
    .ord-total b{font-size:15px;color:#3b2620}
    .ord-acts{display:grid;gap:8px}.ord-acts.two{grid-template-columns:1fr 1fr}
    .ord-btn{display:flex;align-items:center;justify-content:center;height:38px;border:1px solid #3b2620;border-radius:9px;background:#3b2620;color:#fff;font:600 11.5px 'Plus Jakarta Sans',sans-serif;text-decoration:none}
    .ord-btn:hover{background:#523830}
    .ord-btn.line{background:#fff;color:#3b2620;border-color:#d8cdb8}
    .ord-btn.line:hover{background:#f4ede2}
    .ord-empty{padding:60px 0;text-align:center;font-size:13px;color:#8a7f74}
    .ord-empty[hidden]{display:none}
    @media(max-width:760px){.ord-grid{grid-template-columns:1fr}.ord-head{flex-direction:column;align-items:flex-start}}
</style>

<nav class="crumb"><a href="{{ url('/') }}">Beranda</a> › <b>Semua Pesanan</b></nav>

<div class="ord-head">
    <div>
        <small>PESANANMU</small>
        <h1>Semua Pesanan</h1>
        <p>Riwayat lengkap pesananmu di Coffenfo.</p>
    </div>
    <a href="{{ route('explore') }}" class="ord-btn" style="padding:0 20px">Pesan lagi</a>
</div>

<div class="ord-pills" id="ord-filter">
    <button type="button" class="ord-pill on" data-f="Semua">Semua<i>0</i></button>
    <button type="button" class="ord-pill" data-f="Diproses">Diproses<i>0</i></button>
    <button type="button" class="ord-pill" data-f="Selesai">Selesai<i>0</i></button>
    <button type="button" class="ord-pill" data-f="Dibatalkan">Dibatalkan<i>0</i></button>
</div>

<div class="ord-grid" id="ord-grid"><p class="ord-empty">Memuat riwayat pesanan...</p></div>
<p class="ord-empty" id="ord-empty" hidden></p>

<script id="orders-js">
    (() => {
        const grid = document.getElementById('ord-grid'), empty = document.getElementById('ord-empty');
        const pills = [...document.querySelectorAll('#ord-filter .ord-pill')];
        const statusInfo = {
            pending_payment: ['Menunggu Pembayaran', 'proc', 'Diproses'], waiting_confirmation: ['Menunggu Konfirmasi', 'proc', 'Diproses'],
            processing: ['Diproses', 'proc', 'Diproses'], ready: ['Siap Diambil', 'proc', 'Diproses'],
            completed: ['Selesai', 'done', 'Selesai'], cancelled: ['Dibatalkan', 'cancel', 'Dibatalkan']
        };
        let orders = [], filter = 'Semua';
        const money = value => `Rp ${Number(value || 0).toLocaleString('id-ID')}`;
        const date = value => value ? new Date(value).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' }) : '';
        async function request(url) {
            const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            let result = {}; try { result = await response.json(); } catch (_) {}
            if (!response.ok || result.success === false) throw Object.assign(new Error(result.error?.message || 'Riwayat pesanan gagal dimuat.'), { status: response.status });
            return result.data;
        }
        function make(tag, className, text) {
            const element = document.createElement(tag); if (className) element.className = className;
            if (text !== undefined) element.textContent = text; return element;
        }
        function card(order) {
            const article = make('article', 'ord-card');
            const top = make('div', 'ord-top'), info = make('div'), cafe = make('strong', '', order.cafe_name || 'Kafe');
            info.append(cafe, make('small', '', order.order_code || ''), make('small', '', date(order.created_at)));
            const [label, statusClass, group] = statusInfo[order.status] || [order.status, 'proc', 'Diproses'];
            const badge = make('span', `ord-st ${statusClass}`, label); top.append(info, badge); article.append(top);
            (order.items || []).forEach(item => {
                const row = make('div', 'ord-item'), thumb = make('div', 'ord-th');
                thumb.innerHTML = '<svg class="icon"><use href="#i-cup"></use></svg>';
                const detail = make('div'); detail.append(make('b', '', item.item_name), make('small', '', `Qty ${item.quantity}`));
                row.append(thumb, detail, make('span', '', money(item.unit_price))); article.append(row);
            });
            const total = make('div', 'ord-total'); total.append(make('span', '', 'Total'), make('b', '', money(order.total_amount))); article.append(total);
            const actions = make('div', `ord-acts${group === 'Selesai' ? ' two' : ''}`);
            if (group === 'Diproses') {
                const track = make('button', 'ord-btn', 'Lacak Pesanan'); track.type = 'button'; track.dataset.track = order.public_id; actions.append(track);
            } else {
                const again = make('a', 'ord-btn line', 'Pesan Lagi'); again.href = @json(route('explore')); actions.append(again);
                if (group === 'Selesai' && order.cafe_slug) { const review = make('a', 'ord-btn', 'Tulis Review'); review.href = `/cafes/${encodeURIComponent(order.cafe_slug)}/reviews`; actions.append(review); }
            }
            article.dataset.group = group; article.append(actions); return article;
        }
        function render() {
            const visible = orders.filter(order => filter === 'Semua' || (statusInfo[order.status]?.[2] || 'Diproses') === filter);
            grid.replaceChildren(...visible.map(card));
            empty.hidden = visible.length > 0;
            empty.textContent = orders.length ? 'Belum ada pesanan dengan status ini.' : 'Belum ada riwayat pesanan.';
            pills.forEach(pill => {
                const group = pill.dataset.f;
                pill.querySelector('i').textContent = orders.filter(order => group === 'Semua' || (statusInfo[order.status]?.[2] || 'Diproses') === group).length;
            });
        }
        pills.forEach(pill => pill.addEventListener('click', () => {
            filter = pill.dataset.f; pills.forEach(item => item.classList.toggle('on', item === pill)); render();
        }));
        grid.addEventListener('click', async event => {
            const button = event.target.closest('[data-track]'); if (!button) return;
            button.disabled = true;
            try {
                const updated = await request(`/api/v1/orders/${encodeURIComponent(button.dataset.track)}`);
                orders = orders.map(order => order.public_id === updated.public_id ? { ...order, ...updated } : order); render();
            } catch (error) { button.textContent = error.message; }
        });
        (async () => {
            try {
                const pageSize = 50; let page = 1, total = Infinity;
                while (orders.length < total) {
                    const result = await request(`/api/v1/me/orders?page=${page}&per_page=${pageSize}`);
                    orders.push(...(result.items || [])); total = Number(result.meta?.total || 0); page++;
                }
                render();
            } catch (error) {
                grid.replaceChildren(); empty.hidden = false;
                empty.replaceChildren(document.createTextNode(error.status === 401 ? 'Masuk untuk melihat riwayat pesanan. ' : error.message));
                if (error.status === 401) { const login = make('a', '', 'Masuk'); login.href = '/login'; empty.append(login); }
            }
        })();
    })();
</script>
@endsection
