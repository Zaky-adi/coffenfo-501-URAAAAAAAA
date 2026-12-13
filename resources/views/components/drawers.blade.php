@php
    $cart = [];

    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
@endphp

<style>
    /* ===== Laci Keranjang & Riwayat Pesanan (semua kelas diawali "cf-" agar tidak bentrok) ===== */
    .cf-dr,.cf-dr *{box-sizing:border-box}
    .cf-ov{position:fixed;inset:0;z-index:9990;background:rgba(59,38,32,.38);opacity:0;transition:opacity .25s}
    .cf-ov.show{opacity:1}
    .cf-ov[hidden]{display:none}

    .cf-dr{position:fixed;top:14px;right:14px;left:auto;bottom:auto;z-index:9999;display:flex;flex-direction:column;align-items:stretch;justify-content:flex-start;
           width:min(400px,calc(100vw - 28px));max-height:calc(100vh - 28px);margin:0;padding:0;border:0;border-radius:16px;overflow:hidden;
           background:#fffdf8;color:#3b2620;font-family:'Plus Jakarta Sans',system-ui,sans-serif;text-align:left;
           box-shadow:0 18px 50px rgba(59,38,32,.24);transform:translateX(125%);transition:transform .28s ease;visibility:hidden}
    .cf-dr.open{transform:none;visibility:visible}
    .cf-dr.tall{height:calc(100vh - 28px)}

    .cf-head{display:flex;justify-content:space-between;align-items:flex-start;width:100%;padding:24px 24px 14px}
    .cf-head small{display:block;font-size:9px;font-weight:700;letter-spacing:.06em;color:#cd7f3a;margin-bottom:6px}
    .cf-head h2{margin:0;font-family:'Lora',Georgia,serif;font-size:28px;font-weight:500;line-height:1.1;text-align:left}
    .cf-x{flex:none;width:30px;height:30px;border:1px solid #eae2d3;border-radius:50%;background:#fff;font-size:13px;line-height:1;color:#3b2620;cursor:pointer}
    .cf-x:hover{background:#f4ede2}
    .cf-line{height:0;margin:0 24px;border:0;border-top:1px solid #e3c9a8}
    .cf-body{flex:1 1 auto;min-height:0;width:100%;overflow-y:auto;padding:4px 24px 14px}
    .cf-foot{margin:0 24px;padding:16px 0 22px;border-top:1px solid #e3c9a8}
    .cf-tall-foot{margin:0;padding:16px 24px 22px;border-top:1px solid #eae2d3}
    .cf-btn{display:flex;align-items:center;justify-content:center;width:100%;height:42px;margin:0;border:1px solid #3b2620;border-radius:9px;background:#3b2620;color:#fff;font:600 12px 'Plus Jakarta Sans',sans-serif;text-decoration:none;cursor:pointer}
    .cf-btn:hover{background:#523830}
    .cf-btn.line{background:#fff;color:#3b2620;border-color:#d8cdb8}
    .cf-btn.line:hover{background:#f4ede2}
    .cf-btn[aria-disabled=true]{opacity:.4;pointer-events:none}
    .cf-btn[hidden]{display:none}

    /* keranjang */
    .cf-item{display:grid;grid-template-columns:84px minmax(0,1fr);gap:14px;align-items:start;padding:16px 0;border-bottom:1px solid #eae2d3}
    .cf-item:last-of-type{border-bottom:0}
    .cf-th{position:relative;display:grid;place-items:center;width:100%;aspect-ratio:1.1/1;border-radius:9px;background:#f4ede2;color:#cd7f3a;font-size:22px;overflow:hidden}
    .cf-th img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
    .cf-item b{display:block;font-size:12.5px;line-height:1.3}
    .cf-item small{display:block;margin-top:4px;font-size:9.5px;line-height:1.5;color:#8a7f74}
    .cf-row{display:flex;justify-content:space-between;align-items:center;margin-top:10px}
    .cf-step{display:inline-flex;align-items:center;gap:8px;font-size:10.5px}
    .cf-step button{width:21px;height:21px;padding:0;border:1px solid #d8cdb8;border-radius:5px;background:#fff;font-size:13px;line-height:1;color:#3b2620;cursor:pointer}
    .cf-step button:hover{background:#f4ede2}
    .cf-q{min-width:12px;text-align:center;font-weight:600}
    .cf-price{font-size:12.5px;font-weight:700;white-space:nowrap}
    .cf-empty{padding:40px 0;text-align:center;font-size:12px;color:#8a7f74}
    .cf-empty[hidden]{display:none}

    /* riwayat */
    .cf-pills{display:flex;flex-wrap:wrap;gap:7px;padding:4px 0 16px}
    .cf-pill{padding:6px 13px;border:1px solid #eae2d3;border-radius:99px;background:#fff;font:500 10px 'Plus Jakarta Sans',sans-serif;color:#3b2620;cursor:pointer}
    .cf-pill.on{background:#3b2620;border-color:#3b2620;color:#fff}
    .cf-order{margin-bottom:14px;padding:14px;border:1px solid #eae2d3;border-radius:12px;background:#fff}
    .cf-order[hidden]{display:none}
    .cf-top{display:flex;justify-content:space-between;gap:10px;margin-bottom:12px}
    .cf-top strong{display:block;font-size:11.5px}
    .cf-top small{display:block;margin-top:2px;font-size:8.5px;color:#8a7f74}
    .cf-st{align-self:flex-start;padding:3px 10px;border-radius:99px;font-size:8.5px;font-weight:700}
    .cf-st.proc{background:#fbe9d6;color:#b0602a}.cf-st.done{background:#dff0e3;color:#2f7d4f}.cf-st.cancel{background:#fde2e2;color:#b03a3a}
    .cf-oi{display:grid;grid-template-columns:36px minmax(0,1fr) auto;gap:10px;align-items:center;padding:7px 0}
    .cf-oi .cf-th{aspect-ratio:1/1;border-radius:7px;font-size:15px}
    .cf-oi b{display:block;font-size:10.5px}
    .cf-oi small{margin:0;font-size:9px;color:#8a7f74}
    .cf-oi span{font-size:10.5px;font-weight:700}
    .cf-total{display:flex;justify-content:space-between;align-items:center;margin:8px 0 12px;padding-top:10px;border-top:1px solid #eae2d3;font-size:9.5px;color:#8a7f74}
    .cf-total b{font-size:12.5px;color:#3b2620}
    .cf-acts{display:grid;gap:8px}.cf-acts.two{grid-template-columns:1fr 1fr}
    .cf-acts .cf-btn{height:34px;font-size:10.5px}
</style>

{{-- Latar gelap di belakang laci (klik untuk menutup) --}}
<div id="cf-ov" class="cf-ov" hidden data-close></div>

{{-- ===== Keranjang ===== --}}
<div id="cf-cart" class="cf-dr" role="dialog" aria-modal="true" aria-label="Keranjang" aria-hidden="true">
    <div class="cf-head"><div><small>PESANANMU</small><h2>Keranjang</h2></div><button type="button" class="cf-x" data-close aria-label="Tutup">✕</button></div>
    <hr class="cf-line">
    <div class="cf-body" id="cf-list">
        @foreach ($cart as [$name, $desc, $price, $qty, $slug])
            <div class="cf-item" data-price="{{ $price }}" data-qty="{{ $qty }}">
                <div class="cf-th">
                    @if (file_exists(public_path("images/menu/$slug.jpg")))<img src="{{ asset("images/menu/$slug.jpg") }}" alt="{{ $name }}">@else<svg class="icon"><use href="#i-cup"/></svg>@endif
                </div>
                <div>
                    <b>{{ $name }}</b>
                    @if ($desc)<small>{{ $desc }}</small>@endif
                    <div class="cf-row">
                        <div class="cf-step"><button type="button" data-step="-1" aria-label="Kurangi">−</button><span class="cf-q">{{ $qty }}</span><button type="button" data-step="1" aria-label="Tambah">+</button></div>
                        <span class="cf-price">{{ $rp($price * $qty) }}</span>
                    </div>
                </div>
            </div>
        @endforeach
        <p class="cf-empty" id="cf-empty" hidden>Keranjangmu masih kosong.</p>
    </div>
    <div class="cf-foot"><div class="cf-total"><span>Subtotal</span><b id="cf-subtotal">Rp 0</b></div><button type="button" class="cf-btn line" id="cf-clear" style="margin-bottom:8px">Kosongkan keranjang</button><a href="{{ route('checkout') }}" class="cf-btn" id="cf-go">Lanjut Checkout</a></div>
</div>

{{-- ===== Riwayat Pesanan ===== --}}
<div id="cf-orders" class="cf-dr tall" role="dialog" aria-modal="true" aria-label="Riwayat Pesanan" aria-hidden="true">
    <div class="cf-head"><div><small>PESANANMU</small><h2>Riwayat Pesanan</h2></div><button type="button" class="cf-x" data-close aria-label="Tutup">✕</button></div>
    <hr class="cf-line">
    <div class="cf-body">
        <div class="cf-pills" id="cf-filter" style="padding-top:14px">
            @foreach (['Semua', 'Diproses', 'Selesai', 'Dibatalkan'] as $f)<button type="button" class="cf-pill {{ $loop->first ? 'on' : '' }}" data-f="{{ $f }}">{{ $f }}</button>@endforeach
        </div>

        <p class="cf-empty" id="cf-orders-empty">Riwayat pesanan akan muncul di sini.</p>
        <div id="cf-orders-list"></div>
    </div>
    <div class="cf-tall-foot"><a href="{{ Route::has('orders') ? route('orders') : '#' }}" class="cf-btn">Lihat Semua Pesanan</a></div>
</div>

<script id="drawers-js">
    (function () {
        const overlay = document.getElementById('cf-ov');
        const drawers = { cart: document.getElementById('cf-cart'), orders: document.getElementById('cf-orders') };
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const rp = n => 'Rp ' + Number(n).toLocaleString('id-ID');
        let cart = { items: [] };
        let returnFocus = null;

        // Pindahkan ke <body> supaya posisinya selalu relatif ke layar, apa pun induknya
        document.body.append(overlay, drawers.cart, drawers.orders);

        function openDrawer(name) {
            if (name === 'cart') loadCart();
            if (name === 'orders') loadOrders();
            const target = drawers[name];
            if (!Object.values(drawers).some(el => el.classList.contains('open'))) returnFocus = document.activeElement;
            overlay.hidden = false;
            target.setAttribute('aria-hidden', 'false');
            target.classList.add('open');
            target.querySelector('button:not(:disabled), a[href], input:not(:disabled)')?.focus();
            Object.entries(drawers).forEach(([key, el]) => {
                if (key === name) return;
                el.classList.remove('open');
                el.setAttribute('aria-hidden', 'true');
            });
            document.body.style.overflow = 'hidden';
            requestAnimationFrame(() => overlay.classList.add('show'));
        }
        function closeDrawer() {
            const activeDrawer = Object.values(drawers).find(el => el.classList.contains('open'));
            if (!activeDrawer) return;
            if (returnFocus?.isConnected && typeof returnFocus.focus === 'function') returnFocus.focus();
            else document.activeElement?.blur?.();
            overlay.classList.remove('show');
            Object.values(drawers).forEach(el => { el.classList.remove('open'); el.setAttribute('aria-hidden', true); });
            document.body.style.overflow = '';
            returnFocus = null;
            setTimeout(() => { overlay.hidden = true; }, 260);
        }

        // Tombol apa pun dengan data-open="cart" / "orders" membuka laci; data-close menutup
        document.addEventListener('click', e => {
            const opener = e.target.closest('[data-open]');
            if (opener && drawers[opener.dataset.open]) { e.preventDefault(); openDrawer(opener.dataset.open); return; }
            if (e.target.closest('[data-close]')) closeDrawer();
        });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeDrawer(); });

        async function loadCart() {
            try {
                const response = await fetch('/api/v1/cart', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.error?.message || 'Keranjang tidak dapat dimuat.');
                cart = result.data; renderCart();
            } catch (error) {
                const empty = document.getElementById('cf-empty'); empty.hidden = false; empty.textContent = error.message;
                document.getElementById('cf-go').setAttribute('aria-disabled', 'true');
            }
        }
        async function loadOrders() {
            const list = document.getElementById('cf-orders-list'), empty = document.getElementById('cf-orders-empty');
            try {
                const response = await fetch('/api/v1/me/orders', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.error?.message || 'Riwayat tidak dapat dimuat.');
                list.replaceChildren(); const items = result.data.items || []; empty.hidden = items.length > 0;
                items.forEach(order => {
                    const card = document.createElement('article'); card.className = 'cf-order'; card.dataset.status = order.status;
                    const head = document.createElement('div'); head.className = 'cf-top'; const info = document.createElement('div');
                    const cafe = document.createElement('strong'); cafe.textContent = order.cafe_name || 'Pesanan kafe';
                    const code = document.createElement('small'); code.textContent = order.order_code;
                    const group = ['pending_payment', 'waiting_confirmation', 'processing', 'ready'].includes(order.status) ? 'Diproses' : order.status === 'completed' ? 'Selesai' : 'Dibatalkan';
                    card.dataset.status = group;
                    const state = document.createElement('small'); state.textContent = `${group} · ${new Date(order.created_at).toLocaleString('id-ID')}`;
                    info.append(cafe, code, state); head.append(info); card.append(head);
                    (order.items || []).forEach(item => { const line = document.createElement('div'); line.className = 'cf-oi'; const name = document.createElement('b'); name.textContent = `${item.item_name} × ${item.quantity}`; const blank = document.createElement('div'); const price = document.createElement('span'); price.textContent = rp(item.line_total); line.append(name, blank, price); card.append(line); });
                    const total = document.createElement('div'); total.className = 'cf-total'; const label = document.createElement('span'); label.textContent = 'Total'; const amount = document.createElement('b'); amount.textContent = rp(order.total_amount); total.append(label, amount); card.append(total); list.append(card);
                });
            } catch (error) { empty.hidden = false; empty.textContent = error.message; }
        }
        function renderCart() {
            const list = document.getElementById('cf-list'), empty = document.getElementById('cf-empty');
            list.querySelectorAll('.cf-item').forEach(row => row.remove());
            const items = cart.items || [];
            empty.hidden = items.length > 0;
            document.getElementById('cf-subtotal').textContent = rp(cart.subtotal || 0);
            document.getElementById('cf-clear').hidden = items.length === 0;
            document.getElementById('cf-go').setAttribute('aria-disabled', String(items.length === 0));
            items.forEach(item => {
                const row = document.createElement('article'); row.className = 'cf-item'; row.dataset.price = item.unit_price; row.dataset.qty = item.quantity; row.dataset.menuItemId = item.menu_item_id;
                const thumb = document.createElement('div'); thumb.className = 'cf-th';
                if (item.image_url) { const img = document.createElement('img'); img.src = item.image_url; img.alt = item.name; thumb.append(img); }
                const body = document.createElement('div'), name = document.createElement('b'); name.textContent = item.name;
                const controls = document.createElement('div'); controls.className = 'cf-row';
                const step = document.createElement('div'); step.className = 'cf-step';
                const minus = document.createElement('button'); minus.type = 'button'; minus.dataset.step = '-1'; minus.setAttribute('aria-label', 'Kurangi'); minus.textContent = '−';
                const qty = document.createElement('span'); qty.className = 'cf-q'; qty.textContent = item.quantity;
                const plus = document.createElement('button'); plus.type = 'button'; plus.dataset.step = '1'; plus.setAttribute('aria-label', 'Tambah'); plus.textContent = '+';
                step.append(minus, qty, plus);
                const price = document.createElement('span'); price.className = 'cf-price'; price.textContent = rp(item.line_total);
                controls.append(step, price); body.append(name, controls); row.append(thumb, body); list.insertBefore(row, empty);
            });
        }
        document.getElementById('cf-list').addEventListener('click', async event => {
            const button = event.target.closest('[data-step]'); if (!button) return;
            const row = button.closest('.cf-item'), itemId = row.dataset.menuItemId;
            const item = cart.items.find(entry => String(entry.menu_item_id) === itemId); if (!item) return;
            const quantity = item.quantity + Number(button.dataset.step);
            const response = await fetch(`/api/v1/cart/items/${itemId}`, {
                method: quantity > 0 ? 'PUT' : 'DELETE', credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                ...(quantity > 0 ? { body: JSON.stringify({ quantity }) } : {})
            });
            const result = await response.json();
            if (response.ok && result.success) { cart = result.data; renderCart(); }
        });
        document.getElementById('cf-clear').addEventListener('click', async () => {
            try {
                const response = await fetch('/api/v1/cart', { method: 'DELETE', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.error?.message || 'Keranjang tidak dapat dikosongkan.');
                cart = result.data; renderCart();
            } catch (error) { document.getElementById('cf-empty').textContent = error.message; }
        });
        // --- Riwayat: filter status ---
        const pills = document.querySelectorAll('#cf-filter .cf-pill');
        pills.forEach(p => p.addEventListener('click', () => {
            pills.forEach(x => x.classList.toggle('on', x === p));
            document.querySelectorAll('#cf-orders .cf-order').forEach(c => { c.hidden = p.dataset.f !== 'Semua' && c.dataset.status !== p.dataset.f; });
        }));
    })();
</script>
