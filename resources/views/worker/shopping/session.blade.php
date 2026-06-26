@extends('worker.layout')
@section('title', 'Shopping — Order #' . $order->order_number)
@section('body-class', 'shopping-session')
@push('styles')
<style>
:root{--shop-bg:#060f1a;--shop-card:#0b1929;--shop-border:rgba(148,163,184,.12);--shop-green:#22c55e;--shop-yellow:#f59e0b;--shop-red:#ef4444;--shop-muted:#64748b;--shop-text:#e2e8f0}
body.shopping-session{background:var(--shop-bg);color:var(--shop-text)}
.shop-wrap{max-width:640px;margin:0 auto;padding:1rem .75rem 6rem}
.shop-header{background:var(--shop-card);border:1px solid var(--shop-border);border-radius:20px;padding:1rem 1.1rem .9rem;margin-bottom:1rem}
.shop-order-num{font-size:.68rem;font-weight:900;letter-spacing:.12em;text-transform:uppercase;color:var(--shop-muted);margin:0 0 .15rem}
.shop-title{font-size:1.15rem;font-weight:900;margin:0 0 .7rem}
.budget-labels{display:flex;justify-content:space-between;font-size:.72rem;margin-bottom:.3rem;color:var(--shop-muted)}
.budget-labels b{color:var(--shop-text)}
.budget-bar{height:8px;background:rgba(148,163,184,.1);border-radius:99px;overflow:hidden}
.budget-fill{height:100%;border-radius:99px;background:var(--shop-green);transition:width .4s}
.budget-fill.over{background:var(--shop-red)}
.scan-box{background:var(--shop-card);border:1px solid var(--shop-border);border-radius:20px;padding:.9rem 1rem;margin-bottom:1rem}
.scan-box-title{font-size:.7rem;font-weight:900;letter-spacing:.1em;text-transform:uppercase;color:var(--shop-muted);margin:0 0 .55rem}
.scan-row{display:flex;gap:.5rem}
.scan-input{flex:1;background:#071525;border:1px solid var(--shop-border);border-radius:12px;padding:.65rem .85rem;color:var(--shop-text);font-size:.95rem;font-weight:700;letter-spacing:.08em}
.scan-input:focus{outline:none;border-color:var(--shop-green)}
.scan-btn{background:var(--shop-green);color:#030e06;border:none;border-radius:12px;padding:.65rem 1.1rem;font-weight:900;font-size:.88rem;cursor:pointer}
.scan-btn:disabled{opacity:.45;cursor:not-allowed}
.scan-result{margin-top:.65rem;padding:.6rem .85rem;border-radius:12px;font-size:.8rem;display:none}
.camera-panel{display:none;margin-top:.7rem;border:1px solid rgba(34,197,94,.24);border-radius:16px;overflow:hidden;background:#020817}.camera-panel.active{display:block}.camera-video{width:100%;max-height:320px;object-fit:cover;background:#000}.camera-hint{padding:.55rem .75rem;color:#86efac;font-size:.76rem}.scan-btn.secondary{background:transparent;color:#86efac;border:1px solid rgba(34,197,94,.35)}
.scan-result.ok{background:rgba(34,197,94,.1);border:1px solid rgba(34,197,94,.2);color:#86efac}
.scan-result.err{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.2);color:#fca5a5}
.items-list{display:grid;gap:.55rem}
.item-card{background:var(--shop-card);border:1px solid var(--shop-border);border-radius:16px;padding:.8rem .9rem;transition:border-color .2s}
.item-card.status-found{border-color:rgba(34,197,94,.35)}
.item-card.status-missing{border-color:rgba(239,68,68,.3)}
.item-card.status-substituted{border-color:rgba(245,158,11,.3)}
.item-top{display:flex;align-items:flex-start;gap:.7rem}
.item-status-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;margin-top:.3rem;background:var(--shop-muted)}
.status-found .item-status-dot{background:var(--shop-green)}
.status-missing .item-status-dot{background:var(--shop-red)}
.status-substituted .item-status-dot{background:var(--shop-yellow)}
.item-info{flex:1;min-width:0}
.item-name{font-size:.9rem;font-weight:800;margin:0 0 .15rem;line-height:1.2}
.item-meta{font-size:.72rem;color:var(--shop-muted);margin:0}
.item-price{text-align:right;flex-shrink:0}
.item-price-expected{font-size:.8rem;color:var(--shop-muted)}
.item-price-scanned{font-size:.95rem;font-weight:900;color:var(--shop-green)}
.item-actions{display:flex;gap:.4rem;margin-top:.6rem;flex-wrap:wrap}
.ia-btn{border:1px solid var(--shop-border);background:transparent;border-radius:8px;padding:.3rem .65rem;font-size:.72rem;font-weight:800;color:var(--shop-muted);cursor:pointer}
.ia-btn.active-found{background:rgba(34,197,94,.12);border-color:rgba(34,197,94,.4);color:#86efac}
.ia-btn.active-missing{background:rgba(239,68,68,.1);border-color:rgba(239,68,68,.35);color:#fca5a5}
.ia-btn.active-sub{background:rgba(245,158,11,.1);border-color:rgba(245,158,11,.35);color:#fcd34d}
.ean-badge{display:inline-block;background:#071525;border:1px solid var(--shop-border);border-radius:6px;padding:.1rem .45rem;font-size:.65rem;font-family:monospace;color:var(--shop-muted);margin-top:.2rem}
.scanned-name{font-size:.72rem;color:#86efac;margin:.2rem 0 0}
.shop-footer{position:fixed;bottom:0;left:0;right:0;padding:.85rem 1rem calc(.85rem + env(safe-area-inset-bottom));background:rgba(6,15,26,.92);backdrop-filter:blur(16px);border-top:1px solid var(--shop-border);z-index:50}
.shop-footer-inner{max-width:640px;margin:0 auto;display:flex;gap:.6rem}
.shop-done-btn{flex:1;padding:.85rem;border:none;border-radius:14px;font-size:.95rem;font-weight:900;cursor:pointer;background:var(--shop-green);color:#030e06}
.shop-done-btn:disabled{opacity:.35;cursor:not-allowed}
.shop-back-btn{padding:.85rem 1.1rem;border:1px solid var(--shop-border);border-radius:14px;font-size:.85rem;font-weight:800;background:transparent;color:var(--shop-muted);cursor:pointer}
.no-items{text-align:center;padding:2.5rem 1rem;color:var(--shop-muted)}
.phase-note{background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.2);border-radius:12px;padding:.6rem .85rem;font-size:.73rem;color:#fcd34d;margin-bottom:.85rem}
.phase-note strong{display:block;margin-bottom:.1rem}
</style>
@endpush
@section('content')
<div class="shop-wrap">
  <div class="phase-note">
    <strong>Camera barcode scan required</strong>
    Open the camera, scan the product barcode, and BiKuBe confirms only if it matches the ordered item.
  </div>
  <div class="shop-header">
    <p class="shop-order-num">Order #{{ $order->order_number }}</p>
    <h1 class="shop-title">🛒 Grocery Shopping</h1>
    <div class="budget-labels">
      <span>Spent: <b id="spent-display">{{ number_format($spentSoFar, 2) }} NOK</b></span>
      <span>Limit: <b>{{ number_format($allowedSpend, 2) }} NOK</b></span>
    </div>
    <div class="budget-bar">
      <div class="budget-fill {{ $spentSoFar > $allowedSpend ? 'over' : '' }}" id="budget-fill"
           style="width:{{ $allowedSpend > 0 ? min(100, round($spentSoFar / $allowedSpend * 100)) : 0 }}%"></div>
    </div>
    <div class="budget-labels" style="margin-top:.3rem">
      <span>Remaining: <b id="remaining-display">{{ number_format($remainingBudget, 2) }} NOK</b></span>
      <span>{{ $items->count() }} items</span>
    </div>
  </div>
  <div class="scan-box">
    <p class="scan-box-title">📷 Scan product barcode</p>
    <div class="scan-row">
      <button class="scan-btn" id="camera-btn" onclick="startCameraScanner()" style="flex:1">Open camera scanner</button>
      <button class="scan-btn secondary" id="stop-camera-btn" onclick="stopCameraScanner()" style="display:none">Stop</button>
    </div>
    <div class="camera-panel" id="camera-panel">
      <video id="barcode-video" class="camera-video" playsinline muted></video>
      <div class="camera-hint" id="camera-hint">Choose item, then point camera at the barcode.</div>
    </div>
    <details style="margin-top:.65rem">
      <summary style="font-size:.76rem;color:var(--shop-muted);cursor:pointer">Manual fallback if camera is blocked</summary>
      <div class="scan-row" style="margin-top:.5rem">
        <input type="text" id="ean-input" class="scan-input" placeholder="EAN from barcode" inputmode="numeric" maxlength="14" autocomplete="off">
        <button class="scan-btn secondary" id="scan-btn" onclick="doScan('manual-fallback')">Check</button>
      </div>
    </details>
    <div id="scan-result" class="scan-result"></div>
  </div>
  @if($items->isEmpty())
    <div class="no-items">
      <div style="font-size:2.5rem">📋</div>
      <p>No items on this order yet.</p>
    </div>
  @else
    <div class="items-list" id="items-list">
      @foreach($items as $item)
        @php
          $meta = $item->metadata ?? [];
          $status = $meta['scan_status'] ?? 'pending';
          $ean = $meta['ean'] ?? null;
          $rawScannedPrice = $meta['scanned_price'] ?? null;
          // Defensive: Kassal's current_price is an object ({price, unit_price, date}).
          // Older records may still hold the raw object — unwrap it here so
          // number_format() never receives a non-numeric value.
          $scannedPrice = is_array($rawScannedPrice) ? ($rawScannedPrice['price'] ?? null) : $rawScannedPrice;
          $scannedPrice = is_numeric($scannedPrice) ? (float) $scannedPrice : null;
          $scannedName  = $meta['scanned_name'] ?? null;
        @endphp
        <div class="item-card status-{{ $status }}" id="item-{{ $item->id }}"
             data-item-id="{{ $item->id }}" data-expected-ean="{{ $ean }}" data-status="{{ $status }}">
          <div class="item-top">
            <div class="item-status-dot"></div>
            <div class="item-info">
              <p class="item-name">{{ $item->title }}</p>
              @if($item->description)<p class="item-meta">{{ $item->description }}</p>@endif
              @if($ean)<span class="ean-badge">EAN: {{ $ean }}</span>@endif
              @if($scannedName && $scannedName !== $item->title)<p class="scanned-name">✓ {{ $scannedName }}</p>@endif
            </div>
            <div class="item-price">
              @if($item->unit_price)<div class="item-price-expected">~{{ number_format($item->unit_price,2) }} NOK</div>@endif
              @if($scannedPrice)<div class="item-price-scanned">{{ number_format($scannedPrice,2) }} NOK</div>@endif
            </div>
          </div>
          <div class="item-actions">
            <button class="ia-btn {{ $status==='found'?'active-found':'' }}" onclick="scanForItem({{ $item->id }},'{{ $ean }}')">📷 Scan to confirm</button>
            <button class="ia-btn {{ $status==='missing'?'active-missing':'' }}" onclick="setStatus({{ $item->id }},'missing',this)">✕ Missing</button>
            <button class="ia-btn {{ $status==='substituted'?'active-sub':'' }}" onclick="setStatus({{ $item->id }},'substituted',this)">↔ Sub</button>
          </div>
        </div>
      @endforeach
    </div>
  @endif
</div>
<div class="shop-footer">
  <div class="shop-footer-inner">
    <button class="shop-back-btn" onclick="history.back()">← Back</button>
    <button class="shop-done-btn" id="done-btn" {{ $allFound?'':'disabled' }} onclick="finishShopping()">
      {{ $allFound ? 'All Done — Upload Receipt →' : 'Mark all items first' }}
    </button>
  </div>
</div>
@endsection
@push('scripts')
<script>
const SCAN_URL=@json(route('worker.shopping.scan',$order));
const UPDATE_BASE=@json(route('worker.shopping.update-item',[$order,'__ID__']));
const COMPLETE_URL=@json(route('worker.shopping.complete',$order));
const CSRF=document.querySelector('meta[name=csrf-token]')?.content;
let activeItemId=null;
let cameraStream=null;
let detector=null;
let scanLoop=false;
async function doScan(source='camera'){
  const inp=document.getElementById('ean-input'),res=document.getElementById('scan-result'),btn=document.getElementById('scan-btn');
  const ean=inp.value.trim(); if(!ean)return;
  btn.disabled=true;btn.textContent='...';res.style.display='none';
  try{
    const body={ean, scan_source: source};if(activeItemId)body.item_id=activeItemId;
    const r=await fetch(SCAN_URL,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},body:JSON.stringify(body)});
    const d=await r.json();
    res.style.display='block';
    if(r.ok && d.found && d.ean_match !== false){res.className='scan-result ok';res.innerHTML=`<b>✓ Correct barcode</b><br>${d.name} — ${d.price?d.price+' NOK':'price N/A'}${d.store?' · '+d.store:''}`;
      if(activeItemId){updateCardUI(activeItemId,'found',d.price,d.name);activeItemId=null;stopCameraScanner();}
    }else{res.className='scan-result err';res.textContent=d.message||'Wrong barcode or product not found';}
  }catch(e){res.style.display='block';res.className='scan-result err';res.textContent='Request failed.';}
  btn.disabled=false;btn.textContent='Lookup';inp.value='';inp.focus();
}
function scanForItem(id,ean){activeItemId=id;const inp=document.getElementById('ean-input');if(inp)inp.value='';document.getElementById('camera-hint').textContent='Scanning item #'+id+'. Expected EAN: '+(ean||'not configured');startCameraScanner();document.getElementById('camera-panel').scrollIntoView({behavior:'smooth',block:'center'});}
async function setStatus(id,status){
  const url=UPDATE_BASE.replace('__ID__',id);
  try{const r=await fetch(url,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},body:JSON.stringify({status})});if(r.ok)updateCardUI(id,status);}catch(e){}
}
function updateCardUI(id,status,price,name){
  const card=document.getElementById('item-'+id);if(!card)return;
  card.className='item-card status-'+status;card.dataset.status=status;
  if(price){let el=card.querySelector('.item-price-scanned');if(!el){el=document.createElement('div');el.className='item-price-scanned';card.querySelector('.item-price').appendChild(el);}el.textContent=parseFloat(price).toFixed(2)+' NOK';}
  if(name){let el=card.querySelector('.scanned-name');if(!el){el=document.createElement('p');el.className='scanned-name';card.querySelector('.item-info').appendChild(el);}el.textContent='✓ '+name;}
  const map={found:'active-found',missing:'active-missing',substituted:'active-sub'};
  card.querySelectorAll('.ia-btn').forEach(b=>b.classList.remove('active-found','active-missing','active-sub'));
  const idx={found:0,missing:1,substituted:2}[status];
  if(idx!==undefined&&map[status])card.querySelectorAll('.ia-btn')[idx]?.classList.add(map[status]);
  checkAllDone();
}

async function startCameraScanner(){
  const res=document.getElementById('scan-result');
  if(!activeItemId){res.style.display='block';res.className='scan-result err';res.textContent='Choose an item first, then scan its barcode.';return;}
  if(!('BarcodeDetector' in window)){res.style.display='block';res.className='scan-result err';res.textContent='Camera barcode detector is not available in this browser. Use manual fallback.';return;}
  try{
    detector = detector || new BarcodeDetector({formats:['ean_13','ean_8','upc_a','upc_e']});
    cameraStream = await navigator.mediaDevices.getUserMedia({video:{facingMode:{ideal:'environment'}}});
    const video=document.getElementById('barcode-video');
    video.srcObject=cameraStream; await video.play();
    document.getElementById('camera-panel').classList.add('active');
    document.getElementById('camera-btn').disabled=true;
    document.getElementById('stop-camera-btn').style.display='inline-block';
    scanLoop=true; scanFrame();
  }catch(e){res.style.display='block';res.className='scan-result err';res.textContent='Camera blocked or unavailable: '+e.message;}
}
async function scanFrame(){
  if(!scanLoop||!detector)return;
  const video=document.getElementById('barcode-video');
  try{
    const codes=await detector.detect(video);
    if(codes.length){document.getElementById('ean-input').value=codes[0].rawValue;await doScan('camera');return;}
  }catch(e){}
  requestAnimationFrame(scanFrame);
}
function stopCameraScanner(){
  scanLoop=false;
  if(cameraStream){cameraStream.getTracks().forEach(t=>t.stop());cameraStream=null;}
  document.getElementById('camera-panel')?.classList.remove('active');
  const b=document.getElementById('camera-btn'); if(b)b.disabled=false;
  const s=document.getElementById('stop-camera-btn'); if(s)s.style.display='none';
}

function checkAllDone(){
  const cards=[...document.querySelectorAll('.item-card[data-status]')];
  const done=cards.every(c=>['found','missing','substituted'].includes(c.dataset.status));
  const btn=document.getElementById('done-btn');if(btn){btn.disabled=!done;btn.textContent=done?'All Done — Upload Receipt →':'Mark all items first';}
}
function finishShopping(){
  const form=document.createElement('form');
  form.method='POST';
  form.action=@json(route('worker.shopping.complete',$order));
  const token=document.createElement('input');
  token.type='hidden'; token.name='_token'; token.value=@json(csrf_token());
  form.appendChild(token);
  document.body.appendChild(form);
  form.submit();
}
document.getElementById('ean-input')?.addEventListener('keydown',e=>{if(e.key==='Enter')doScan();});
</script>
@endpush
